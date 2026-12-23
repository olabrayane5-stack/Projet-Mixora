<?php

namespace App\Support;

final class Format
{
    /**
     * Formate un montant en FCFA : « 12 000 FCFA ».
     */
    public static function fcfa(int|float $amount, bool $withCurrency = true): string
    {
        $formatted = number_format((float) $amount, 0, ',', ' ');

        return $withCurrency ? $formatted.' FCFA' : $formatted;
    }

    /**
     * Construit un lien WhatsApp (wa.me) avec un message pré-rempli.
     */
    public static function whatsapp(?string $number, string $message = ''): string
    {
        $digits = preg_replace('/\D+/', '', (string) $number);
        $url = 'https://wa.me/'.$digits;

        if ($message !== '') {
            $url .= '?text='.rawurlencode($message);
        }

        return $url;
    }
}
