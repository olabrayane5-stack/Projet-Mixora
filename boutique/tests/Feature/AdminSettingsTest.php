<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function owner(): User
    {
        return User::query()->where('email', 'irene@mixora.bj')->firstOrFail();
    }

    /**
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'store_name' => 'MIXORA',
            'store_tagline' => 'Mille envies, une seule adresse.',
            'store_email' => 'contact@mixora.bj',
            'store_phone' => '+229 90 00 00 00',
            'store_whatsapp' => '22990000000',
            'store_address' => 'Porto-Novo, Bénin',
            'store_hours' => '08h - 21h',
            'free_shipping_threshold' => 25000,
            'low_stock_threshold' => 5,
            'shop_is_open' => '1',
            'payment_methods' => ['mtn_momo', 'celtis_money', 'cash_on_delivery', 'in_store'],
            'social_instagram' => '',
            'social_facebook' => '',
            'social_tiktok' => '',
        ], $overrides);
    }

    public function test_settings_page_displays_current_values(): void
    {
        $response = $this->actingAs($this->owner())->get(route('admin.settings.edit'));

        $response->assertOk();
        $response->assertSee('Réglages du magasin');
        $response->assertSee('22990000000');
        $response->assertSee('MTN MoMo');
        $response->assertSee('PayPal');
    }

    public function test_owner_can_update_store_settings(): void
    {
        $response = $this->actingAs($this->owner())->put(route('admin.settings.update'), $this->validPayload([
            'store_name' => 'MIXORA Porto-Novo',
            'store_whatsapp' => '22997112233',
            'store_address' => 'Avenue du Maréchal, Porto-Novo',
            'store_hours' => '09h - 20h',
            'free_shipping_threshold' => 30000,
            'low_stock_threshold' => 8,
            'shop_is_open' => '0',
            'payment_methods' => ['mtn_momo', 'in_store'],
        ]));

        $response->assertRedirect(route('admin.settings.edit'));
        $response->assertSessionHas('success');

        $this->assertSame('MIXORA Porto-Novo', Setting::get('store_name'));
        $this->assertSame('22997112233', Setting::get('store_whatsapp'));
        $this->assertSame('Avenue du Maréchal, Porto-Novo', Setting::get('store_address'));
        $this->assertSame('09h - 20h', Setting::get('store_hours'));
        $this->assertSame(30000, Setting::get('free_shipping_threshold'));
        $this->assertSame(8, Setting::get('low_stock_threshold'));
        $this->assertFalse(Setting::get('shop_is_open'));
        $this->assertSame(['mtn_momo', 'in_store'], Setting::get('payment_methods'));
    }

    public function test_settings_are_applied_to_the_home_page(): void
    {
        $this->actingAs($this->owner())->put(route('admin.settings.update'), $this->validPayload([
            'store_name' => 'MIXORA Test',
            'store_whatsapp' => '22997112233',
            'free_shipping_threshold' => 30000,
            'shop_is_open' => '0',
        ]));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('MIXORA Test')
            ->assertSee('Livraison offerte dès 30 000 FCFA')
            ->assertSee('https://wa.me/22997112233', false);
    }

    public function test_whatsapp_number_must_be_international_digits(): void
    {
        $this->actingAs($this->owner())
            ->put(route('admin.settings.update'), $this->validPayload(['store_whatsapp' => '+229 90 00']))
            ->assertSessionHasErrors('store_whatsapp');

        $this->assertSame('22990000000', Setting::get('store_whatsapp'));
    }

    public function test_at_least_one_payment_method_is_required(): void
    {
        $this->actingAs($this->owner())
            ->put(route('admin.settings.update'), $this->validPayload(['payment_methods' => []]))
            ->assertSessionHasErrors('payment_methods');

        $this->actingAs($this->owner())
            ->put(route('admin.settings.update'), $this->validPayload(['payment_methods' => ['cheque']]))
            ->assertSessionHasErrors('payment_methods.0');
    }

    public function test_invalid_email_and_free_shipping_threshold_are_rejected(): void
    {
        $this->actingAs($this->owner())
            ->put(route('admin.settings.update'), $this->validPayload([
                'store_email' => 'pas-un-email',
                'free_shipping_threshold' => 'beaucoup',
            ]))
            ->assertSessionHasErrors(['store_email', 'free_shipping_threshold']);
    }
}
