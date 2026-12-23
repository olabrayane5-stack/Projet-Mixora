<?php

namespace Database\Seeders;

use App\Enums\PaymentMethod;
use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        Setting::setMany([
            'store_name' => 'MIXORA',
            'store_tagline' => 'Mille envies, une seule adresse.',
            'store_email' => 'contact@mixora.bj',
            'store_phone' => '+229 90 00 00 00',
            // Numéro WhatsApp au format international sans « + » ni espaces (à remplacer par le numéro réel).
            'store_whatsapp' => '22990000000',
            'store_address' => 'Porto-Novo, Bénin',
            'store_hours' => '08h - 21h',
            'free_shipping_threshold' => 25000,
            'low_stock_threshold' => 5,
            'currency' => 'FCFA',
            'shop_is_open' => true,
            // PayPal n'est activé qu'après confirmation de la cliente (contrainte bancaire locale).
            'payment_methods' => [
                PaymentMethod::MtnMomo->value,
                PaymentMethod::CeltisMoney->value,
                PaymentMethod::CashOnDelivery->value,
                PaymentMethod::InStore->value,
            ],
            'social_instagram' => '',
            'social_facebook' => '',
            'social_tiktok' => '',
        ]);
    }
}
