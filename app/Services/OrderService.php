<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Client;
use App\Models\Order;
use App\Models\PackageSize;
use App\Models\Refusal;
use App\Models\User;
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

    public function refuse(Order $order, User $courier, string $reason, ?string $note): Order
    {
        return DB::transaction(function () use ($order, $courier, $reason, $note) {
            $order = $this->moveTo($order, OrderStatus::Refused, $courier, Refusal::REASONS[$reason]);
            $order->refusals()->create(['courier_id' => $courier->id, 'reason' => $reason, 'note' => $note]);

            return $order;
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
            ]);
            $this->addEvent($order, $user, $note);

            return $order;
        });
    }

    public function addEvent(Order $order, User $user, ?string $note): void
    {
        $order->events()->create(['user_id' => $user->id, 'status' => $order->status, 'note' => $note]);
    }
}
