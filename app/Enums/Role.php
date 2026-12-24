<?php

namespace App\Enums;

/** Rolet e sistemit. Vlera ruhet në databazë, etiketa shfaqet në ndërfaqe. */
enum Role: string
{
    case Admin = 'admin';
    case Manager = 'manager';
    case RefusalManager = 'refusal_manager';
    case Financier = 'financier';
    case Warehouse = 'warehouse';
    case Courier = 'courier';
    case Support = 'support';
    case Client = 'client';

    /** Ekrani që hapet pas kyçjes: puna kryesore e rolit. */
    public function homePage(): string
    {
        return match ($this) {
            self::Courier => '/dergesat',
            self::Warehouse => '/depo',
            self::RefusalManager => '/refuzimet',
            default => '/paneli',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Manager => 'Menaxher',
            self::RefusalManager => 'Menaxher i refuzimeve',
            self::Financier => 'Financier',
            self::Warehouse => 'Depoist',
            self::Courier => 'Korrier',
            self::Support => 'Support',
            self::Client => 'Klient',
        };
    }
}
