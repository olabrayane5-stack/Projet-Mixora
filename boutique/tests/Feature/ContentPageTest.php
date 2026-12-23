<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_contact_page_shows_store_information_and_actions(): void
    {
        $response = $this->get(route('contact'));

        $response->assertOk();
        $response->assertSee('Nous contacter');
        $response->assertSee('Porto-Novo, Bénin');
        $response->assertSee('08h - 21h');
        $response->assertSee('+229 90 00 00 00');
        $response->assertSee('contact@mixora.bj');
        $response->assertSee('Écrire sur WhatsApp');
        $response->assertSee('wa.me/22990000000', false);
        $response->assertSee('Appeler');
        $response->assertSee('maps.google.com', false);
        // Réseaux non configurés : pas de section.
        $response->assertDontSee('Réseaux sociaux');
    }

    public function test_contact_page_shows_social_networks_when_configured(): void
    {
        Setting::set('social_instagram', 'https://instagram.com/mixora');
        Setting::set('social_facebook', 'https://facebook.com/mixora');

        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('Réseaux sociaux')
            ->assertSee('Instagram')
            ->assertSee('https://instagram.com/mixora', false)
            ->assertSee('Facebook')
            ->assertDontSee('TikTok');
    }

    public function test_contact_page_shows_delivery_payment_and_help_links(): void
    {
        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('Livraison')
            ->assertSee('Porto-Novo')
            ->assertSee('1 000 FCFA')
            ->assertSee('Retrait en magasin')
            ->assertSee('Paiement')
            ->assertSee('MTN MoMo')
            ->assertSee('Celtis Money')
            ->assertDontSee('PayPal')
            ->assertSee('Questions fréquentes')
            ->assertSee(route('orders.track'), false)
            ->assertSee(route('pages.show', 'faq'), false);
    }

    public function test_tracking_page_shows_help_content(): void
    {
        $this->get(route('orders.track'))
            ->assertOk()
            ->assertSee('Où trouver ma référence ?')
            ->assertSee('Comment suivre votre commande')
            ->assertSee('CMD-AAAAMMJJ-XXXX')
            ->assertSee('Écrire sur WhatsApp')
            ->assertSee(route('contact'), false);
    }

    public function test_header_and_footer_link_to_the_contact_page(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('contact'), false);
    }

    public function test_faq_and_about_pages_render_their_content(): void
    {
        $this->get(route('pages.show', 'faq'))
            ->assertOk()
            ->assertSee('Questions fréquentes')
            ->assertSee('Faut-il un compte pour commander ?')
            ->assertSee('Suivre ma commande');

        $this->get(route('pages.show', 'a-propos'))
            ->assertOk()
            ->assertSee('À propos de MIXORA')
            ->assertSee('Mille envies, une seule adresse.');
    }

    public function test_legal_pages_are_cross_linked_and_marked_as_drafts(): void
    {
        $response = $this->get(route('pages.show', 'mentions-legales'));

        $response->assertOk();
        $response->assertSee('Mentions légales');
        $response->assertSee('Document de travail');
        $response->assertSee('CGV');
        $response->assertSee('Confidentialité');
        $response->assertSee('Retours et remboursements');
        $response->assertSee(route('pages.show', 'cgv'), false);
        $response->assertSee(route('pages.show', 'politique-confidentialite'), false);
    }

    public function test_404_page_is_customized(): void
    {
        $response = $this->get('/une-page-qui-nexiste-pas');

        $response->assertNotFound();
        $response->assertSee('Cette envie est introuvable.');
        $response->assertSee('La page demandée n\'existe pas ou a été déplacée.');
        $response->assertSee('Retour à l\'accueil', false);
        $response->assertSee('Voir la boutique');
        $response->assertSee('Rechercher un produit');
        $response->assertSee(route('contact'), false);
    }
}
