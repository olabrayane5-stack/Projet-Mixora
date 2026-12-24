<?php

namespace App\Http\Controllers\Client;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\Zone;
use App\Support\Store;
use Illuminate\Contracts\View\View;

/**
 * Page Contact / magasin (maquette 11) : coordonnées, horaires, WhatsApp, réseaux,
 * zones de livraison et moyens de paiement actifs.
 */
class ContactController extends Controller
{
    public function index(): View
    {
        $activePayments = Store::info()['payment_methods'];

        // FAQ courte : quelques questions réellement renseignées dans la page FAQ.
        $faqPage = Page::query()->where('slug', 'faq')->first();
        $shortFaq = [];

        if ($faqPage !== null) {
            $items = collect($faqPage->faqSections())
                ->flatMap(fn (array $section): array => $section['items']);

            $wanted = [
                'Faut-il un compte pour commander ?',
                'La livraison est-elle offerte ?',
                'Comment suivre ma commande ?',
                'Comment se passe un retour ou un article endommagé ?',
            ];

            foreach ($wanted as $question) {
                $item = $items->firstWhere('question', $question);
                if ($item !== null && $item['answer'] !== '') {
                    $shortFaq[] = $item;
                }
            }
        }

        return view('client.contact', [
            'zones' => Zone::query()->active()->orderBy('fee')->get(),
            'shortFaq' => $shortFaq,
            'paymentMethods' => array_values(array_filter(
                PaymentMethod::cases(),
                fn (PaymentMethod $method) => in_array($method->value, $activePayments, true)
            )),
        ]);
    }
}
