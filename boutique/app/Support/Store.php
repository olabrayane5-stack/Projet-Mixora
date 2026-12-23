<?php

namespace App\Support;

use App\Enums\PaymentMethod;
use App\Models\Setting;

/**
 * Informations du magasin issues de la table settings (avec valeurs par défaut sûres).
 */
final class Store
{
    /**
     * @return array{
     *     name: string,
     *     tagline: string,
     *     email: string,
     *     phone: string,
     *     whatsapp: string,
     *     address: string,
     *     hours: string,
     *     currency: string,
     *     free_shipping_threshold: int,
     *     low_stock_threshold: int,
     *     is_open: bool,
     *     payment_methods: list<string>,
     *     social_instagram: string,
     *     social_facebook: string,
     *     social_tiktok: string,
     * }
     */
    public static function info(): array
    {
        $settings = Setting::allValues();

        $payments = $settings['payment_methods'] ?? [
            PaymentMethod::MtnMomo->value,
            PaymentMethod::CeltisMoney->value,
            PaymentMethod::CashOnDelivery->value,
            PaymentMethod::InStore->value,
        ];

        return [
            'name' => (string) ($settings['store_name'] ?? 'MIXORA'),
            'tagline' => (string) ($settings['store_tagline'] ?? 'Mille envies, une seule adresse.'),
            'email' => (string) ($settings['store_email'] ?? 'contact@mixora.bj'),
            'phone' => (string) ($settings['store_phone'] ?? ''),
            'whatsapp' => (string) ($settings['store_whatsapp'] ?? ''),
            'address' => (string) ($settings['store_address'] ?? 'Porto-Novo, Bénin'),
            'hours' => (string) ($settings['store_hours'] ?? '08h - 21h'),
            'currency' => (string) ($settings['currency'] ?? 'FCFA'),
            'free_shipping_threshold' => (int) ($settings['free_shipping_threshold'] ?? 25000),
            'low_stock_threshold' => (int) ($settings['low_stock_threshold'] ?? 5),
            'is_open' => (bool) ($settings['shop_is_open'] ?? true),
            'payment_methods' => is_array($payments) ? array_values($payments) : [],
            'social_instagram' => (string) ($settings['social_instagram'] ?? ''),
            'social_facebook' => (string) ($settings['social_facebook'] ?? ''),
            'social_tiktok' => (string) ($settings['social_tiktok'] ?? ''),
        ];
    }

    /**
     * Lien WhatsApp vers le magasin avec un message pré-rempli.
     */
    public static function whatsappLink(string $message = ''): string
    {
        return Format::whatsapp(self::info()['whatsapp'], $message);
    }
}
