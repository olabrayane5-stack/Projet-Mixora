<?php

namespace App\Support;

use App\Models\Order;

/**
 * Référence de commande du jour : CMD-AAAAMMJJ-XXXX (séquence quotidienne à 4 chiffres).
 * Partagée entre les commandes en ligne et les ventes au comptoir.
 */
final class OrderReference
{
    public static function next(): string
    {
        $prefix = 'CMD-'.now()->format('Ymd').'-';
        $last = Order::query()
            ->where('reference', 'like', $prefix.'%')
            ->orderByDesc('reference')
            ->value('reference');

        $sequence = $last === null ? 1 : ((int) substr((string) $last, -4)) + 1;

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }
}
