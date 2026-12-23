<?php

namespace App\Enums;

enum OrderMode: string
{
    case Delivery = 'delivery';
    case Pickup = 'pickup';

    public function label(): string
    {
        return match ($this) {
            self::Delivery => 'Livraison',
            self::Pickup => 'Retrait en magasin',
        };
    }
}
