<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Page;
use App\Models\Setting;
use App\Models\Zone;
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

    public function test_tracking_page_is_simple_form_with_discreet_help(): void
    {
        $this->get(route('orders.track'))
            ->assertOk()
            ->assertSee('Référence de commande')
            ->assertSee('CMD-AAAAMMJJ-XXXX')
            ->assertSee('Écrire sur WhatsApp')
            ->assertSee(route('contact'), false)
            ->assertDontSee('Où trouver ma référence ?')
            ->assertDontSee('Comment suivre votre commande')
            ->assertDontSee('Que veut dire chaque statut ?');
    }

    public function test_header_and_footer_link_to_the_contact_page(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('contact'), false);
    }

    public function test_contact_page_shows_hours_and_a_short_faq(): void
    {
        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('id="contact-hours"', false)
            ->assertSee('Ouvert 08h - 21h')
            ->assertSee('id="contact-faq"', false)
            ->assertSee('Faut-il un compte pour commander ?')
            ->assertSee('La livraison est-elle offerte ?')
            ->assertSee('Comment suivre ma commande ?')
            ->assertSee('Comment se passe un retour ou un article endommagé ?')
            ->assertSee('<details', false)
            ->assertDontSee('PayPal');
    }

    public function test_contact_page_hides_the_short_faq_when_the_faq_has_no_answers(): void
    {
        Page::query()->where('slug', 'faq')->update(['content' => '']);

        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('id="contact-hours"', false)
            ->assertDontSee('id="contact-faq"', false)
            ->assertDontSee('Faut-il un compte pour commander ?');
    }

    public function test_about_page_shows_univers_delivery_and_shop_button(): void
    {
        $response = $this->get(route('pages.show', 'a-propos'));

        $response->assertOk();
        $response->assertSee('id="about-univers"', false);
        foreach (['Beauté', 'Maison', 'Cuisine', 'Électro', 'Kids', 'Mode'] as $name) {
            $response->assertSee($name);
        }
        $response->assertSee('id="about-livraison"', false);
        $response->assertSee('Livraison Porto-Novo');
        $response->assertSee('1 000 FCFA');
        $response->assertSee('Retrait en magasin');
        $response->assertSee('Gratuit');
        $response->assertSee('Découvrir la boutique');
        $response->assertSee(route('shop.index'), false);
    }

    public function test_about_page_hides_sections_without_real_content(): void
    {
        Category::query()->update(['is_visible' => false]);
        Zone::query()->update(['is_active' => false]);

        $this->get(route('pages.show', 'a-propos'))
            ->assertOk()
            ->assertSee('Mille envies, une seule adresse.')
            ->assertSee('Découvrir la boutique')
            ->assertDontSee('id="about-univers"', false)
            ->assertDontSee('id="about-livraison"', false);
    }

    public function test_faq_page_groups_questions_by_theme_in_collapsible_panels(): void
    {
        $response = $this->get(route('pages.show', 'faq'));

        $response->assertOk();
        $response->assertSee('faq-theme-0', false);
        $response->assertSee('>Commander</h2>', false);
        $response->assertSee('>Paiement</h2>', false);
        $response->assertSee('>Livraison</h2>', false);
        $response->assertSee('>Suivi</h2>', false);
        $response->assertSee('>Retours</h2>', false);
        $response->assertSee('<details', false);
        $response->assertSee('<summary', false);
        $response->assertSeeInOrder([
            'Faut-il un compte pour commander ?',
            'Quels moyens acceptez-vous ?',
            'La livraison est-elle offerte ?',
            'Comment suivre ma commande ?',
            'Comment se passe un retour ou un article endommagé ?',
        ]);
    }

    public function test_faq_page_hides_collapsible_sections_when_there_are_no_answered_questions(): void
    {
        Page::query()->where('slug', 'faq')->update(['content' => '[À compléter : questions à valider avec la cliente.]']);

        $this->get(route('pages.show', 'faq'))
            ->assertOk()
            ->assertSee('Questions fréquentes')
            ->assertDontSee('<details', false)
            ->assertDontSee('[À compléter', false);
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

    public function test_unfilled_placeholders_and_working_notes_are_hidden(): void
    {
        // À propos : le paragraphe de travail disparaît, le texte réel reste.
        $this->get(route('pages.show', 'a-propos'))
            ->assertOk()
            ->assertSee('Mille envies, une seule adresse.')
            ->assertDontSee('[À compléter', false);

        // FAQ : la question dont la réponse manque n'est pas affichée.
        $this->get(route('pages.show', 'faq'))
            ->assertOk()
            ->assertSee('Faut-il un compte pour commander ?')
            ->assertDontSee('Quel est le délai de livraison ?')
            ->assertDontSee('[À compléter', false);

        // Mentions légales : les champs vides et leurs titres de section sont masqués.
        $this->get(route('pages.show', 'mentions-legales'))
            ->assertOk()
            ->assertSee('ÉDITEUR DU SITE')
            ->assertSee('Email : contact@mixora.bj.')
            ->assertDontSee('Téléphone :')
            ->assertDontSee('IDENTIFICATION')
            ->assertDontSee('RCCM')
            ->assertDontSee('IFU')
            ->assertDontSee('HÉBERGEMENT')
            ->assertDontSee('[À compléter', false)
            ->assertDontSee('Ce document doit être relu', false);

        // CGV : la clause non rédigée et la phrase de travail sont masquées.
        $this->get(route('pages.show', 'cgv'))
            ->assertOk()
            ->assertSee('1. OBJET')
            ->assertDontSee('7. DROIT APPLICABLE')
            ->assertDontSee('[À compléter', false)
            ->assertDontSee('Ce document est un projet à relire', false);

        // Confidentialité : la phrase de travail est masquée.
        $this->get(route('pages.show', 'politique-confidentialite'))
            ->assertOk()
            ->assertSee('DONNÉES COLLECTÉES')
            ->assertDontSee('Ce document doit être relu', false);

        // Retours : sections vides masquées, l'email de contact reste affiché.
        $this->get(route('pages.show', 'retours-remboursements'))
            ->assertOk()
            ->assertSee('ARTICLE DÉFECTUEUX')
            ->assertSee('Email : contact@mixora.bj.')
            ->assertDontSee('RÉTRACTATION ET ÉCHANGES')
            ->assertDontSee('REMBOURSEMENT')
            ->assertDontSee('WhatsApp / téléphone')
            ->assertDontSee('[À compléter', false);
    }

    public function test_work_notice_is_hidden_in_production(): void
    {
        $this->app['env'] = 'production';

        foreach (['mentions-legales', 'cgv', 'politique-confidentialite', 'retours-remboursements'] as $slug) {
            $this->get(route('pages.show', $slug))
                ->assertOk()
                ->assertDontSee('Document de travail')
                ->assertDontSee('[À compléter', false);
        }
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
