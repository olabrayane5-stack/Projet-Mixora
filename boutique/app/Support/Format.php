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

        // Numéro local béninois (8 à 10 chiffres) : wa.me exige l'indicatif pays.
        if (strlen($digits) >= 8 && strlen($digits) <= 10) {
            $digits = '229'.$digits;
        }

        $url = 'https://wa.me/'.$digits;

        if ($message !== '') {
            $url .= '?text='.rawurlencode($message);
        }

        return $url;
    }

    /**
     * Normalise un numéro béninois saisi (+229, espaces, tirets…) en chiffres locaux (8 à 10 chiffres).
     * Retourne null si le numéro n'est pas exploitable.
     */
    public static function normalizePhone(?string $raw): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $raw) ?? '';

        // Préfixe international « 00 » saisi par la cliente (00229…).
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        // Indicatif Bénin saisi par la cliente : 229… (+ 8 ou 10 chiffres locaux).
        if ((strlen($digits) === 13 || strlen($digits) === 11) && str_starts_with($digits, '229')) {
            $digits = substr($digits, 3);
        }

        return preg_match('/^[0-9]{8,10}$/', $digits) === 1 ? $digits : null;
    }

    /**
     * Affiche un numéro local au format « +229 01 97 00 00 00 ».
     */
    public static function phoneDisplay(?string $digits): string
    {
        $digits = preg_replace('/\D+/', '', (string) $digits) ?? '';

        if ($digits === '') {
            return '';
        }

        return '+229 '.implode(' ', str_split($digits, 2));
    }
}
