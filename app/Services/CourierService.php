<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\CourierPayout;
use App\Models\Order;
use App\Models\Refusal;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Shitja ditore, fitimi dhe pagesa e korrierit. */
class CourierService
{
    /** Shitja = paratë e arkëtuara; fitimi = tarifat e korrierit për pakot e dorëzuara. */
    public function totals(User $courier, Carbon $from, Carbon $to): array
    {
        $row = Order::where('courier_id', $courier->id)->where('status', OrderStatus::Delivered)
            ->whereBetween('delivered_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->selectRaw('COUNT(*) AS delivered, COALESCE(SUM(cod_amount), 0) AS sales, COALESCE(SUM(courier_fee), 0) AS earnings')
            ->toBase()->first();

        return [
            'delivered' => (int) $row->delivered,
            'sales' => round((float) $row->sales, 2),
            'earnings' => round((float) $row->earnings, 2),
        ];
    }

    /** Një rresht për çdo ditë pune në periudhën e zgjedhur. */
    public function daily(User $courier, Carbon $from, Carbon $to): array
    {
        $period = [$from->copy()->startOfDay(), $to->copy()->endOfDay()];

        $delivered = Order::where('courier_id', $courier->id)->where('status', OrderStatus::Delivered)
            ->whereBetween('delivered_at', $period)
            ->groupByRaw('DATE(delivered_at)')
            ->selectRaw('DATE(delivered_at) AS day, COUNT(*) AS delivered, SUM(cod_amount) AS sales, SUM(courier_fee) AS earnings')
            ->toBase()->get()->keyBy('day');

        $refused = Refusal::where('courier_id', $courier->id)->whereBetween('created_at', $period)
            ->groupByRaw('DATE(created_at)')
            ->selectRaw('DATE(created_at) AS day, COUNT(*) AS refused')
            ->toBase()->pluck('refused', 'day');

        return $delivered->keys()->merge($refused->keys())->unique()->sortDesc()->values()
            ->map(fn (string $day) => [
                'day' => $day,
                'delivered' => (int) ($delivered[$day]->delivered ?? 0),
                'refused' => (int) ($refused[$day] ?? 0),
                'sales' => round((float) ($delivered[$day]->sales ?? 0), 2),
                'earnings' => round((float) ($delivered[$day]->earnings ?? 0), 2),
            ])->all();
    }

    /** Paguan të gjitha pakot e dorëzuara që nuk i janë paguar ende korrierit. */
    public function pay(User $courier, User $payer): CourierPayout
    {
        return DB::transaction(function () use ($courier, $payer) {
            $orders = Order::where('courier_id', $courier->id)->courierUnpaid()->lockForUpdate()->get();

            if ($orders->isEmpty()) {
                throw ValidationException::withMessages(['courier_id' => 'Ky korrier nuk ka fitim të papaguar.']);
            }

            $payout = CourierPayout::create([
                'courier_id' => $courier->id,
                'paid_by' => $payer->id,
                'orders_count' => $orders->count(),
                'amount' => round((float) $orders->sum('courier_fee'), 2),
            ]);
            $orders->each->update(['courier_payout_id' => $payout->id]);

            return $payout;
        });
    }
}
