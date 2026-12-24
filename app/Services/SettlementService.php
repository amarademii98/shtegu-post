<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\CashHandover;
use App\Models\Client;
use App\Models\Order;
use App\Models\ReturnRequest;
use App\Models\Settlement;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Barazimi financiar, barazimi i refuzimeve dhe dorëzimi i parave në arkë. */
class SettlementService
{
    public function __construct(private OrderService $orders) {}

    /**
     * Llogaritja kryesore e projektit:
     * për pagesë = para të arkëtuara - kosto e transportit - kosto e kthimeve
     */
    public function calculate(Collection $orders): array
    {
        $delivered = $orders->where('status', OrderStatus::Delivered);
        $returned = $orders->where('status', OrderStatus::Returned);

        $cod = round((float) $delivered->sum('cod_amount'), 2);
        $delivery = round((float) $delivered->sum('delivery_cost'), 2);
        $return = round((float) $returned->sum('return_cost'), 2);

        return [
            'delivered_count' => $delivered->count(),
            'returned_count' => $returned->count(),
            'cod_total' => $cod,
            'delivery_total' => $delivery,
            'return_total' => $return,
            'net_amount' => round($cod - $delivery - $return, 2),
        ];
    }

    public function preview(Client $client): array
    {
        return $this->calculate($client->orders()->readyForSettlement()->get());
    }

    public function request(Client $client, User $user, ?string $note): Settlement
    {
        return DB::transaction(function () use ($client, $user, $note) {
            // Bllokimi pengon që e njëjta porosi të hyjë në dy barazime
            $orders = $client->orders()->readyForSettlement()->lockForUpdate()->get();
            $totals = $this->calculate($orders);

            if ($orders->isEmpty()) {
                throw ValidationException::withMessages(['settlement' => 'Nuk ka porosi gati për barazim financiar.']);
            }

            if ($totals['net_amount'] < 0) {
                throw ValidationException::withMessages([
                    'settlement' => 'Bilanci është negativ. Kostot do të zbriten nga dorëzimet e ardhshme.',
                ]);
            }

            $settlement = Settlement::create([
                ...$totals,
                'client_id' => $client->id,
                'client_note' => $note,
                'requested_by' => $user->id,
            ]);

            $orders->each->update(['settlement_id' => $settlement->id]);

            return $settlement;
        });
    }

    public function process(Settlement $settlement, User $user, array $data): Settlement
    {
        return DB::transaction(function () use ($settlement, $user, $data) {
            $settlement = Settlement::lockForUpdate()->findOrFail($settlement->id);
            $this->ensurePending($settlement->status);

            $settlement->update([
                'status' => $data['status'],
                'payment_method' => $data['status'] === 'paid' ? $data['payment_method'] : null,
                'staff_note' => $data['staff_note'] ?? null,
                'processed_by' => $user->id,
                'processed_at' => now(),
            ]);

            // Barazimi i refuzuar i liron porositë për një kërkesë tjetër
            if ($data['status'] === 'rejected') {
                $settlement->orders->each->update(['settlement_id' => null]);
            }

            return $settlement;
        });
    }

    public function requestReturn(Client $client, User $user, ?string $note): ReturnRequest
    {
        return DB::transaction(function () use ($client, $user, $note) {
            $orders = $client->orders()
                ->where('status', OrderStatus::ReturnReady)
                ->whereNull('return_request_id')
                ->lockForUpdate()->get();

            if ($orders->isEmpty()) {
                throw ValidationException::withMessages(['return' => 'Nuk ka pako të refuzuara gati për kthim.']);
            }

            $request = ReturnRequest::create([
                'client_id' => $client->id,
                'orders_count' => $orders->count(),
                'return_total' => round((float) $orders->sum('return_cost'), 2),
                'client_note' => $note,
                'requested_by' => $user->id,
            ]);

            $orders->each->update(['return_request_id' => $request->id]);

            return $request;
        });
    }

    public function processReturn(ReturnRequest $request, User $user, array $data): ReturnRequest
    {
        return DB::transaction(function () use ($request, $user, $data) {
            $request = ReturnRequest::lockForUpdate()->findOrFail($request->id);
            $this->ensurePending($request->status);

            foreach ($request->orders as $order) {
                if ($data['status'] === 'completed') {
                    $this->orders->moveTo($order, OrderStatus::Returned, $user, "Kthyer me kërkesën #{$request->id}", ['returned_at' => now()]);
                } else {
                    $order->update(['return_request_id' => null]);
                }
            }

            $request->update([
                'status' => $data['status'],
                'staff_note' => $data['staff_note'] ?? null,
                'processed_by' => $user->id,
                'processed_at' => now(),
            ]);

            return $request;
        });
    }

    public function receiveCash(User $courier, User $receiver): CashHandover
    {
        return DB::transaction(function () use ($courier, $receiver) {
            $orders = Order::where('courier_id', $courier->id)->cashWithCourier()->lockForUpdate()->get();

            if ($orders->isEmpty()) {
                throw ValidationException::withMessages(['courier_id' => 'Ky korrier nuk ka para për të dorëzuar.']);
            }

            $handover = CashHandover::create([
                'courier_id' => $courier->id,
                'received_by' => $receiver->id,
                'orders_count' => $orders->count(),
                'amount' => round((float) $orders->sum('cod_amount'), 2),
            ]);

            $orders->each->update(['cash_handover_id' => $handover->id]);

            return $handover;
        });
    }

    private function ensurePending(string $status): void
    {
        if ($status !== 'pending') {
            throw ValidationException::withMessages(['status' => 'Kjo kërkesë është procesuar më parë.']);
        }
    }
}
