<?php

namespace App\Enums;

enum StockMoveType: string
{
    case Entree = 'entree';
    case SortieCommande = 'sortie_commande';
    case Annulation = 'annulation';
    case Correction = 'correction';

    public function label(): string
    {
        return match ($this) {
            self::Entree => 'Entrée',
            self::SortieCommande => 'Sortie commande',
            self::Annulation => 'Annulation',
            self::Correction => 'Correction',
        };
    }
}
