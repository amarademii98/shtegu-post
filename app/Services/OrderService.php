<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Client;
use App\Models\Order;
use App\Models\PackageSize;
use App\Models\Refusal;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Rregullat e porosisë: krijimi, kalimi i gjendjeve dhe ndryshimi i madhësisë. */
class OrderService
{
    public function __construct(private PricingService $pricing) {}

    public function create(Client $client, array $data, User $user): Order
    {
        $prices = $this->pricing->quote($client, $data['package_size_id'], $data['zone_id']);

        return DB::transaction(function () use ($client, $data, $prices, $user) {
            $order = $client->orders()->create([...$data, ...$prices, 'status' => OrderStatus::Registered]);
            // Kodi ndërtohet nga ID-ja, prandaj është gjithmonë unik
            $order->update(['code' => 'SP'.now()->format('y').str_pad($order->id, 6, '0', STR_PAD_LEFT)]);
            $this->addEvent($order, $user, 'Porosia u regjistrua');

            return $order;
        });
    }

    /** I vetmi vend ku ndryshon gjendja e porosisë. */
    public function moveTo(Order $order, OrderStatus $target, User $user, ?string $note = null, array $extra = []): Order
    {
        return DB::transaction(function () use ($order, $target, $user, $note, $extra) {
            // Rreshti bllokohet që dy përdorues të mos e ndryshojnë njëkohësisht
            $order = Order::lockForUpdate()->findOrFail($order->id);

            if (! $order->status->canMoveTo($target)) {
                throw ValidationException::withMessages([
                    'status' => "Porosia {$order->code} është \"{$order->status->label()}\" dhe nuk mund të kalojë në \"{$target->label()}\".",
                ]);
            }

            $order->update([...$extra, 'status' => $target]);
            $this->addEvent($order, $user, $note);

            return $order;
        });
    }

    /** Dorëzimi: ruan edhe sa fiton korrieri për këtë pako, sipas tarifës së sotme. */
    public function deliver(Order $order, User $courier): Order
    {
        return $this->moveTo($order, OrderStatus::Delivered, $courier, 'Iu dorëzua marrësit', [
            'delivered_at' => now(),
            'courier_fee' => $order->packageSize->courier_fee,
        ]);
    }

    public function refuse(Order $order, User $courier, string $reason, ?string $note): Order
    {
        return DB::transaction(function () use ($order, $courier, $reason, $note) {
            $order = $this->moveTo($order, OrderStatus::Refused, $courier, Refusal::REASONS[$reason]);
            $order->refusals()->create(['courier_id' => $courier->id, 'reason' => $reason, 'note' => $note]);

            return $order;
        });
    }

    /** Korrieri ia dorëzon pakot e refuzuara menaxherit të refuzimeve. */
    public function receiveRefusals(Collection $refusals, User $manager): void
    {
        DB::transaction(function () use ($refusals, $manager) {
            foreach ($refusals as $refusal) {
                $refusal->update(['received_by' => $manager->id, 'received_at' => now()]);
                $this->addEvent($refusal->order, $manager, "U pranua në depo nga korrieri {$refusal->courier->name}");
            }
        });
    }

    /** Vendimi merret vetëm pasi pakoja është në depo. */
    public function decideRefusal(Refusal $refusal, User $manager, string $decision, ?string $note = null): Refusal
    {
        return DB::transaction(function () use ($refusal, $manager, $decision, $note) {
            $refusal = Refusal::lockForUpdate()->findOrFail($refusal->id);

            if ($refusal->decision !== 'pending') {
                throw ValidationException::withMessages(['decision' => 'Ky refuzim është procesuar më parë.']);
            }
            if (! $refusal->received_at) {
                throw ValidationException::withMessages(['decision' => 'Pakoja është ende te korrieri. Pranoje në depo së pari.']);
            }

            if ($decision === 'redelivery') {
                $this->moveTo($refusal->order, OrderStatus::InWarehouse, $manager, 'Do të ridërgohet', ['courier_id' => null]);
            } else {
                $this->moveTo($refusal->order, OrderStatus::ReturnReady, $manager, 'Do të kthehet te klienti');
            }
            $refusal->update([
                'decision' => $decision, 'decision_note' => $note,
                'processed_by' => $manager->id, 'processed_at' => now(),
            ]);

            return $refusal;
        });
    }

    /** Ndryshon madhësinë e pakos dhe rillogarit koston sipas shabllonit të klientit. */
    public function changeSize(Order $order, PackageSize $size, User $user, string $reason): Order
    {
        return DB::transaction(function () use ($order, $size, $user, $reason) {
            $order = Order::with('client', 'packageSize')->lockForUpdate()->findOrFail($order->id);

            if ($order->settlement_id || in_array($order->status, [OrderStatus::Cancelled, OrderStatus::Returned], true)) {
                throw ValidationException::withMessages([
                    'package_size_id' => 'Madhësia nuk ndryshohet pasi porosia është barazuar, kthyer ose anuluar.',
                ]);
            }

            if ($order->return_request_id) {
                throw ValidationException::withMessages([
                    'package_size_id' => 'Porosia është në një kërkesë kthimi. Procesoje ose refuzoje kërkesën së pari.',
                ]);
            }

            if ($order->package_size_id === $size->id) {
                throw ValidationException::withMessages(['package_size_id' => 'Pakoja e ka tashmë këtë madhësi.']);
            }

            $note = "Madhësia u ndryshua nga {$order->packageSize->code} në {$size->code}: {$reason}";
            $order->update([
                'package_size_id' => $size->id,
                ...$this->pricing->quote($order->client, $size->id, $order->zone_id),
                // Fitimi i korrierit ndryshon vetëm nëse nuk i është paguar ende
                ...($order->status === OrderStatus::Delivered && ! $order->courier_payout_id ? ['courier_fee' => $size->courier_fee] : []),
            ]);
            $this->addEvent($order, $user, $note);

            return $order;
        });
    }

    /** Çmimi ndryshon vetëm para barazimit; pas dorëzimit paratë janë marrë, prandaj arkëtimi mbyllet. */
    public function changePrice(Order $order, User $user, array $data): Order
    {
        return DB::transaction(function () use ($order, $user, $data) {
            $order = Order::lockForUpdate()->findOrFail($order->id);

            if ($order->settlement_id || in_array($order->status, [OrderStatus::Cancelled, OrderStatus::Returned], true)) {
                throw ValidationException::withMessages(['delivery_cost' => 'Çmimi nuk ndryshohet pasi porosia është barazuar, kthyer ose anuluar.']);
            }
            if ($order->status === OrderStatus::Delivered && (float) $data['cod_amount'] !== (float) $order->cod_amount) {
                throw ValidationException::withMessages(['cod_amount' => 'Pakoja është dorëzuar dhe paratë janë arkëtuar. Ndrysho vetëm transportin.']);
            }

            $before = "{$order->cod_amount} € / {$order->delivery_cost} €";
            $order->update(['cod_amount' => $data['cod_amount'], 'delivery_cost' => $data['delivery_cost']]);
            if ($order->wasChanged()) {
                $this->addEvent($order, $user, "Çmimi (arkëtimi / transporti) nga {$before} në {$order->cod_amount} € / {$order->delivery_cost} €: {$data['reason']}");
            }

            return $order;
        });
    }

    public function addEvent(Order $order, User $user, ?string $note): void
    {
        $order->events()->create(['user_id' => $user->id, 'status' => $order->status, 'note' => $note]);
    }
}
