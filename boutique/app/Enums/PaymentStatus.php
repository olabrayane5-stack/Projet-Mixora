<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case EnAttente = 'en_attente';
    case Recu = 'recu';
    case Echoue = 'echoue';
    case Rembourse = 'rembourse';

    public function label(): string
    {
        return match ($this) {
            self::EnAttente => 'En attente',
            self::Recu => 'Reçu',
            self::Echoue => 'Échoué',
            self::Rembourse => 'Remboursé',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::EnAttente => 'bg-gold-soft text-[#7a6114]',
            self::Recu => 'bg-[#e2f3ec] text-emerald-brand',
            self::Echoue => 'bg-[#f6e7e4] text-[#a4462f]',
            self::Rembourse => 'bg-[#efe9da] text-[#6b5a1e]',
        };
    }
}
