<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Setting;
use App\Support\Cart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopClosedTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function cartSession(): array
    {
        $product = Product::query()->where('slug', 'savon-karite')->firstOrFail();

        return [Cart::SESSION_KEY => [$product->id => 1]];
    }

    public function test_closed_shop_is_announced_on_the_site_and_blocks_ordering(): void
    {
        Setting::set('shop_is_open', false);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Boutique fermée pour le moment')
            ->assertSee('les commandes reprennent à l\'ouverture (08h - 21h)', false);

        $this->withSession($this->cartSession())
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Commander (boutique fermée)')
            ->assertDontSee(route('checkout.index'), false);

        $this->withSession($this->cartSession())
            ->get(route('checkout.index'))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('warning');

        $this->withSession($this->cartSession())
            ->post(route('checkout.info'), [
                'name' => 'Adjoa Sossou',
                'phone' => '0197000000',
                'mode' => 'pickup',
            ])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('warning');

        // Le panier est conservé.
        $this->assertNotSame([], Cart::raw());
    }

    public function test_open_shop_keeps_the_normal_flow(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Ouvert 08h - 21h')
            ->assertDontSee('Boutique fermée pour le moment');

        $this->withSession($this->cartSession())
            ->get(route('cart.index'))
            ->assertSee('Commander')
            ->assertSee(route('checkout.index'), false);
    }
}
