<?php

namespace App\Http\Controllers\Client;

use App\Enums\OrderMode;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\Zone;
use App\Support\Cart;
use App\Support\Format;
use App\Support\Store;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Tunnel de commande — interface J5 : étape 1 (informations), étape 2 (paiement)
 * et aperçu de confirmation. Les informations sont conservées en session ;
 * l'enregistrement réel de la commande (base, stock, emails) arrive à J6.
 */
class CheckoutController extends Controller
{
    public const SESSION_KEY = 'checkout';

    /**
     * Étape 1 — informations de la cliente, mode de réception, zone et adresse.
     */
    public function index(): View|RedirectResponse
    {
        $lines = $this->payableLines();

        if ($lines === []) {
            return redirect()->route('cart.index')->with('warning', 'Votre panier est vide.');
        }

        $checkout = $this->checkoutData();
        $zones = $this->zones();

        $mode = (string) old('mode', $checkout['mode']);

        if (! in_array($mode, [OrderMode::Delivery->value, OrderMode::Pickup->value], true)) {
            $mode = OrderMode::Delivery->value;
        }

        $zoneId = (int) old('zone_id', $checkout['zone_id'] ?? 0);
        $selectedZone = $zones->firstWhere('id', $zoneId);
        $summary = $this->summary($lines, $mode, $selectedZone);

        $values = [
            'name' => (string) old('name', $checkout['name']),
            'phone' => (string) old('phone', $checkout['phone']),
            'email' => (string) old('email', $checkout['email'] ?? ''),
            'address' => (string) old('address', $checkout['address'] ?? ''),
            'landmark' => (string) old('landmark', $checkout['landmark'] ?? ''),
            'notes' => (string) old('notes', $checkout['notes'] ?? ''),
        ];

        $formConfig = [
            'mode' => $mode,
            'zoneId' => $selectedZone?->id,
            'zones' => $zones->map(fn (Zone $zone) => [
                'id' => $zone->id,
                'name' => $zone->name,
                'fee' => $zone->fee,
            ])->values()->all(),
            'threshold' => $summary['threshold'],
            'subtotal' => $summary['subtotal'],
            'values' => $values,
        ];

        return view('client.checkout.info', [
            'lines' => $lines,
            'zones' => $zones,
            'selectedZone' => $selectedZone,
            'mode' => $mode,
            'values' => $values,
            'summary' => $summary,
            'formConfig' => $formConfig,
        ]);
    }

    /**
     * Étape 1 (POST) — valide les informations et les conserve en session.
     */
    public function storeInfo(Request $request): RedirectResponse
    {
        if ($this->payableLines() === []) {
            return redirect()->route('cart.index')->with('warning', 'Votre panier est vide.');
        }

        $rawPhone = (string) $request->input('phone', '');
        $normalizedPhone = Format::normalizePhone($rawPhone);
        $request->merge(['phone' => $normalizedPhone ?? trim($rawPhone)]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'phone' => ['required', 'string', 'regex:/^[0-9]{8,10}$/'],
            'email' => ['nullable', 'string', 'email', 'max:190'],
            'mode' => ['required', Rule::in([OrderMode::Delivery->value, OrderMode::Pickup->value])],
            'zone_id' => ['nullable', 'required_if:mode,delivery', 'integer', Rule::exists('zones', 'id')->where('is_active', true)],
            'address' => ['nullable', 'required_if:mode,delivery', 'string', 'min:3', 'max:190'],
            'landmark' => ['nullable', 'required_if:mode,delivery', 'string', 'min:2', 'max:190'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'name.required' => 'Indiquez votre nom complet.',
            'name.min' => 'Le nom complet doit contenir au moins 3 caractères.',
            'name.max' => 'Le nom complet est trop long (120 caractères maximum).',
            'phone.required' => 'Indiquez votre numéro de téléphone / WhatsApp.',
            'phone.regex' => 'Numéro de téléphone invalide. Exemple : 01 97 00 00 00.',
            'email.email' => 'Adresse email invalide.',
            'email.max' => 'L\'adresse email est trop longue.',
            'mode.required' => 'Choisissez un mode de réception.',
            'mode.in' => 'Mode de réception invalide.',
            'zone_id.required_if' => 'Choisissez votre zone de livraison.',
            'zone_id.integer' => 'Zone de livraison invalide.',
            'zone_id.exists' => 'Cette zone de livraison n\'est pas disponible.',
            'address.required_if' => 'Indiquez votre quartier et votre adresse.',
            'address.min' => 'L\'adresse est trop courte.',
            'address.max' => 'L\'adresse est trop longue (190 caractères maximum).',
            'landmark.required_if' => 'Indiquez un repère pour le livreur.',
            'landmark.min' => 'Le repère est trop court.',
            'landmark.max' => 'Le repère est trop long (190 caractères maximum).',
            'notes.max' => 'Les notes ne doivent pas dépasser 500 caractères.',
        ], [
            'name' => 'nom complet',
            'phone' => 'téléphone',
            'email' => 'email',
            'mode' => 'mode de réception',
            'zone_id' => 'zone de livraison',
            'address' => 'adresse',
            'landmark' => 'repère',
            'notes' => 'notes',
        ]);

        $isDelivery = $validated['mode'] === OrderMode::Delivery->value;

        Session::put(self::SESSION_KEY, [
            'name' => trim($validated['name']),
            'phone' => $validated['phone'],
            'email' => filled($validated['email'] ?? null) ? mb_strtolower(trim((string) $validated['email'])) : null,
            'mode' => $validated['mode'],
            'zone_id' => $isDelivery ? (int) $validated['zone_id'] : null,
            'address' => $isDelivery ? trim((string) $validated['address']) : null,
            'landmark' => $isDelivery ? trim((string) $validated['landmark']) : null,
            'notes' => filled($validated['notes'] ?? null) ? trim((string) $validated['notes']) : null,
        ]);

        return redirect()->route('checkout.payment');
    }

    /**
     * Étape 2 — choix du moyen de paiement et récapitulatif.
     */
    public function payment(): View|RedirectResponse
    {
        $lines = $this->payableLines();

        if ($lines === []) {
            return redirect()->route('cart.index')->with('warning', 'Votre panier est vide.');
        }

        $checkout = $this->storedCheckout();

        if ($checkout === null) {
            return redirect()->route('checkout.index')
                ->with('warning', 'Merci de renseigner vos informations avant de choisir le paiement.');
        }

        $methods = $this->availablePaymentMethods($checkout['mode']);

        if ($methods === []) {
            return redirect()->route('checkout.index')
                ->with('warning', 'Aucun moyen de paiement n\'est disponible pour ce mode de réception. Choisissez un autre mode.');
        }

        $zone = $this->resolveZone($checkout);

        if ($checkout['mode'] === OrderMode::Delivery->value && $zone === null) {
            return redirect()->route('checkout.index')
                ->with('warning', 'Votre zone de livraison n\'est plus disponible. Merci de la choisir à nouveau.');
        }

        $summary = $this->summary($lines, $checkout['mode'], $zone);
        $allowed = array_map(fn (PaymentMethod $method) => $method->value, $methods);

        $selectedPayment = (string) old('payment_method', $checkout['payment_method'] ?? $allowed[0]);

        if (! in_array($selectedPayment, $allowed, true)) {
            $selectedPayment = $allowed[0];
        }

        return view('client.checkout.payment', [
            'lines' => $lines,
            'checkout' => $checkout,
            'zone' => $zone,
            'summary' => $summary,
            'methods' => $methods,
            'selectedPayment' => $selectedPayment,
        ]);
    }

    /**
     * Étape 2 (POST) — valide le moyen de paiement puis affiche l'aperçu de confirmation.
     */
    public function confirm(Request $request): RedirectResponse
    {
        $lines = $this->payableLines();

        if ($lines === []) {
            return redirect()->route('cart.index')->with('warning', 'Votre panier est vide.');
        }

        $checkout = $this->storedCheckout();

        if ($checkout === null) {
            return redirect()->route('checkout.index')
                ->with('warning', 'Merci de renseigner vos informations avant de choisir le paiement.');
        }

        $methods = $this->availablePaymentMethods($checkout['mode']);

        if ($methods === []) {
            return redirect()->route('checkout.index')
                ->with('warning', 'Aucun moyen de paiement n\'est disponible pour ce mode de réception. Choisissez un autre mode.');
        }

        $zone = $this->resolveZone($checkout);

        if ($checkout['mode'] === OrderMode::Delivery->value && $zone === null) {
            return redirect()->route('checkout.index')
                ->with('warning', 'Votre zone de livraison n\'est plus disponible. Merci de la choisir à nouveau.');
        }

        $allowed = array_map(fn (PaymentMethod $method) => $method->value, $methods);

        $validated = $request->validate([
            'payment_method' => ['required', Rule::in($allowed)],
        ], [
            'payment_method.required' => 'Choisissez un moyen de paiement.',
            'payment_method.in' => 'Ce moyen de paiement n\'est pas disponible pour cette commande.',
        ], [
            'payment_method' => 'moyen de paiement',
        ]);

        Session::put(self::SESSION_KEY, array_merge($checkout, [
            'payment_method' => $validated['payment_method'],
        ]));

        return redirect()->route('checkout.review');
    }

    /**
     * Étape 3 — aperçu de confirmation (enregistrement définitif à J6) + message WhatsApp pré-rempli.
     */
    public function review(): View|RedirectResponse
    {
        $lines = $this->payableLines();

        if ($lines === []) {
            return redirect()->route('cart.index')->with('warning', 'Votre panier est vide.');
        }

        $checkout = $this->storedCheckout();

        if ($checkout === null) {
            return redirect()->route('checkout.index')
                ->with('warning', 'Merci de renseigner vos informations avant de confirmer votre commande.');
        }

        $method = PaymentMethod::tryFrom((string) ($checkout['payment_method'] ?? ''));

        if ($method === null) {
            return redirect()->route('checkout.payment')->with('warning', 'Choisissez votre moyen de paiement.');
        }

        $zone = $this->resolveZone($checkout);

        if ($checkout['mode'] === OrderMode::Delivery->value && $zone === null) {
            return redirect()->route('checkout.index')
                ->with('warning', 'Votre zone de livraison n\'est plus disponible. Merci de la choisir à nouveau.');
        }

        $summary = $this->summary($lines, $checkout['mode'], $zone);
        $store = Store::info();

        $whatsappMessage = $this->buildWhatsappMessage($lines, $checkout, $zone, $summary, $method);

        return view('client.checkout.review', [
            'lines' => $lines,
            'checkout' => $checkout,
            'zone' => $zone,
            'summary' => $summary,
            'method' => $method,
            'firstName' => Str::before(trim($checkout['name']), ' '),
            'whatsappConfirmUrl' => Format::whatsapp($store['whatsapp'], $whatsappMessage),
        ]);
    }

    /**
     * Lignes du panier réellement commandables (produits visibles, rayon visible, en stock).
     *
     * @return list<array{product: \App\Models\Product, quantity: int, requested_quantity: int, line_total: int, available: bool}>
     */
    private function payableLines(): array
    {
        return array_values(array_filter(Cart::items(), fn (array $line) => $line['available']));
    }

    /**
     * @return Collection<int, Zone>
     */
    private function zones(): Collection
    {
        return Zone::query()->active()->orderBy('id')->get();
    }

    /**
     * Données de commande en session, complétées par les valeurs par défaut
     * (pré-remplissage depuis le compte connecté s'il y en a un).
     *
     * @return array{name: string, phone: string, email: ?string, mode: string, zone_id: ?int, address: ?string, landmark: ?string, notes: ?string, payment_method?: string}
     */
    private function checkoutData(): array
    {
        $user = auth()->user();

        $defaults = [
            'name' => (string) ($user?->name ?? ''),
            'phone' => Format::normalizePhone($user?->phone) ?? '',
            'email' => $user?->email,
            'mode' => OrderMode::Delivery->value,
            'zone_id' => null,
            'address' => null,
            'landmark' => null,
            'notes' => null,
        ];

        $stored = Session::get(self::SESSION_KEY);

        return array_merge($defaults, is_array($stored) ? $stored : []);
    }

    /**
     * Informations d'étape 1 déjà validées en session (null sinon).
     *
     * @return array{name: string, phone: string, email: ?string, mode: string, zone_id: ?int, address: ?string, landmark: ?string, notes: ?string, payment_method?: string}|null
     */
    private function storedCheckout(): ?array
    {
        $stored = Session::get(self::SESSION_KEY);

        if (! is_array($stored)) {
            return null;
        }

        foreach (['name', 'phone', 'mode'] as $key) {
            if (empty($stored[$key])) {
                return null;
            }
        }

        if (! in_array($stored['mode'], [OrderMode::Delivery->value, OrderMode::Pickup->value], true)) {
            return null;
        }

        return array_merge($this->checkoutData(), $stored);
    }

    private function resolveZone(array $checkout): ?Zone
    {
        if ($checkout['mode'] !== OrderMode::Delivery->value || empty($checkout['zone_id'])) {
            return null;
        }

        return $this->zones()->firstWhere('id', (int) $checkout['zone_id']);
    }

    /**
     * Moyens de paiement actifs dans les réglages, compatibles avec le mode de réception.
     *
     * @return list<PaymentMethod>
     */
    private function availablePaymentMethods(string $mode): array
    {
        $active = Store::info()['payment_methods'];

        return array_values(array_filter(
            PaymentMethod::cases(),
            function (PaymentMethod $method) use ($active, $mode): bool {
                if (! in_array($method->value, $active, true)) {
                    return false;
                }

                if ($method->requiresPickup() && $mode !== OrderMode::Pickup->value) {
                    return false;
                }

                if ($method->requiresDelivery() && $mode !== OrderMode::Delivery->value) {
                    return false;
                }

                return true;
            }
        ));
    }

    /**
     * @param  list<array{product: \App\Models\Product, quantity: int, line_total: int, available: bool}>  $lines
     * @return array{subtotal: int, item_count: int, delivery_fee: int, total: int, free_shipping: bool, threshold: int, remaining: int}
     */
    private function summary(array $lines, string $mode, ?Zone $zone): array
    {
        $store = Store::info();
        $subtotal = array_sum(array_column($lines, 'line_total'));
        $threshold = max(0, (int) $store['free_shipping_threshold']);
        $freeShipping = $subtotal > 0 && ($threshold === 0 || $subtotal >= $threshold);

        $deliveryFee = 0;

        if ($mode === OrderMode::Delivery->value && $zone !== null && ! $freeShipping) {
            $deliveryFee = $zone->fee;
        }

        return [
            'subtotal' => $subtotal,
            'item_count' => array_sum(array_column($lines, 'quantity')),
            'delivery_fee' => $deliveryFee,
            'total' => $subtotal + $deliveryFee,
            'free_shipping' => $freeShipping,
            'threshold' => $threshold,
            'remaining' => $threshold > 0 ? max(0, $threshold - $subtotal) : 0,
        ];
    }

    /**
     * @param  list<array{product: \App\Models\Product, quantity: int, line_total: int}>  $lines
     * @param  array{name: string, phone: string, mode: string, address?: ?string, landmark?: ?string, notes?: ?string}  $checkout
     * @param  array{subtotal: int, delivery_fee: int, total: int}  $summary
     */
    private function buildWhatsappMessage(array $lines, array $checkout, ?Zone $zone, array $summary, PaymentMethod $method): string
    {
        $store = Store::info();

        $text = 'Bonjour '.$store['name'].', je confirme ma commande :'."\n";

        foreach ($lines as $line) {
            $text .= '- '.$line['quantity'].' x '.$line['product']->name.' ('.Format::fcfa($line['line_total']).')'."\n";
        }

        $text .= 'Sous-total : '.Format::fcfa($summary['subtotal'])."\n";

        if ($checkout['mode'] === OrderMode::Delivery->value && $zone !== null) {
            $text .= 'Livraison ('.$zone->name.') : '.($summary['delivery_fee'] === 0 ? 'offerte' : Format::fcfa($summary['delivery_fee']))."\n";
            $text .= 'Mode : Livraison — '.$zone->name."\n";
            $text .= 'Adresse : '.trim((string) ($checkout['address'] ?? '')).' — repère : '.trim((string) ($checkout['landmark'] ?? ''))."\n";
        } else {
            $text .= 'Mode : Retrait en magasin ('.$store['address'].')'."\n";
        }

        $text .= 'Total : '.Format::fcfa($summary['total'])."\n";
        $text .= 'Paiement : '.$method->label()."\n";
        $text .= 'Nom : '.$checkout['name']."\n";
        $text .= 'Téléphone : '.Format::phoneDisplay($checkout['phone']);

        if (! empty($checkout['notes'])) {
            $text .= "\nNotes : ".$checkout['notes'];
        }

        return $text;
    }
}
