<?php

namespace App\Enums;

/** Gjendjet e një porosie dhe kalimet e lejuara ndërmjet tyre. */
enum OrderStatus: string
{
    case Registered = 'registered';
    case InWarehouse = 'in_warehouse';
    case OutForDelivery = 'out_for_delivery';
    case Delivered = 'delivered';
    case Refused = 'refused';
    case ReturnReady = 'return_ready';
    case Returned = 'returned';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Registered => 'E regjistruar',
            self::InWarehouse => 'Në depo',
            self::OutForDelivery => 'Në dërgesë',
            self::Delivered => 'E dorëzuar',
            self::Refused => 'E refuzuar',
            self::ReturnReady => 'Gati për kthim',
            self::Returned => 'E kthyer te klienti',
            self::Cancelled => 'E anuluar',
        };
    }

    /** @return array<self> Gjendjet ku mund të kalojë porosia nga gjendja aktuale. */
    public function next(): array
    {
        return match ($this) {
            self::Registered => [self::InWarehouse, self::Cancelled],
            self::InWarehouse => [self::OutForDelivery],
            self::OutForDelivery => [self::Delivered, self::Refused],
            self::Refused => [self::InWarehouse, self::ReturnReady],
            self::ReturnReady => [self::Returned],
            self::Delivered, self::Returned, self::Cancelled => [],
        };
    }

    public function canMoveTo(self $target): bool
    {
        return in_array($target, $this->next(), true);
    }
}
