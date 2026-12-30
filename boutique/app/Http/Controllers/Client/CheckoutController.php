<?php

namespace App\Http\Controllers\Client;

use App\Enums\OrderMode;
use App\Enums\PaymentMethod;
use App\Exceptions\OrderNotCreatedException;
use App\Http\Controllers\Controller;
use App\Mail\NewOrderMail;
use App\Mail\OrderConfirmationMail;
use App\Models\Order;
use App\Models\Product;
use App\Models\Zone;
use App\Services\CreateOrder;
use App\Support\Cart;
use App\Support\Format;
use App\Support\SafeMail;
use App\Support\Store;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Tunnel de commande : étape 1 (informations), étape 2 (paiement),
 * puis enregistrement réel de la commande et page de confirmation.
 */
class CheckoutController extends Controller
{
    public const SESSION_KEY = 'checkout';

    public const LAST_ORDER_KEY = 'last_order_id';

    /**
     * Étape 1 — informations de la cliente, mode de réception, zone et adresse.
     */
    public function index(): View|RedirectResponse
    {
        if ($closed = $this->closedRedirect()) {
            return $closed;
        }

        $lines = $this->payableLines();

        if ($lines === []) {
            return $this->emptyCartRedirect();
        }

        $checkout = $this->checkoutData();
        $zones = $this->zones();

        $mode = (string) old('mode', $checkout['mode']);

        if (! in_array($mode, [OrderMode::Delivery->value, OrderMode::Pickup->value], true)) {
            // Retrait magasin par défaut : gratuit, sans frais ajoutés au total.
            $mode = OrderMode::Pickup->value;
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
        if ($closed = $this->closedRedirect()) {
            return $closed;
        }

        if ($this->payableLines() === []) {
            return $this->emptyCartRedirect();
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
        if ($closed = $this->closedRedirect()) {
            return $closed;
        }

        $lines = $this->payableLines();

        if ($lines === []) {
            return $this->emptyCartRedirect();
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
     * Étape 2 (POST) — valide le moyen de paiement puis enregistre réellement la commande.
     */
    public function confirm(Request $request, CreateOrder $createOrder): RedirectResponse
    {
        if ($closed = $this->closedRedirect()) {
            return $closed;
        }

        $lines = $this->payableLines();

        if ($lines === []) {
            return $this->emptyCartRedirect();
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

        $method = PaymentMethod::from($validated['payment_method']);

        try {
            $result = $createOrder->handle($checkout, $method, $request->user()?->id);
        } catch (OrderNotCreatedException $exception) {
            return redirect()->route('cart.index')->with('error', $exception->getMessage());
        }

        $order = $result['order'];

        // Panier et informations de commande consommés : la commande existe en base.
        Cart::clear();
        Session::forget(self::SESSION_KEY);
        Session::put(self::LAST_ORDER_KEY, $order->id);

        $store = Store::info();

        // Les emails ne doivent jamais remettre en cause une commande enregistrée.
        SafeMail::send($store['email'], new NewOrderMail($order), 'nouvelle commande '.$order->reference);

        $warnings = $result['adjustments'];

        if ($order->email && ! SafeMail::send($order->email, new OrderConfirmationMail($order), 'confirmation de la commande '.$order->reference)) {
            $warnings[] = 'Votre commande est bien enregistrée, mais l\'email de confirmation n\'a pas pu être envoyé : notez précieusement votre référence.';
        }

        $redirect = redirect()->route('checkout.confirmation')
            ->with('success', 'Votre commande '.$order->reference.' a été enregistrée.');

        if ($warnings !== []) {
            $redirect->with('warning', implode(' ', $warnings));
        }

        return $redirect;
    }

    /**
     * Étape 3 — confirmation (maquette 07) : référence, récapitulatif et bouton WhatsApp pré-rempli.
     */
    public function confirmation(): View|RedirectResponse
    {
        $orderId = (int) Session::get(self::LAST_ORDER_KEY);
        $order = $orderId > 0 ? Order::query()->with(['items', 'zone'])->find($orderId) : null;

        if ($order === null) {
            return redirect()->route('home')->with('warning', 'Aucune commande récente à afficher.');
        }

        $store = Store::info();

        $whatsappMessage = 'Bonjour '.$store['name'].', je viens de passer la commande '.$order->reference
            .' d\'un montant de '.Format::fcfa($order->total)
            .' ('.$order->payment_method->label().'). Je souhaite confirmer mon paiement. Merci !';

        return view('client.checkout.confirmation', [
            'order' => $order,
            'firstName' => Str::before(trim($order->customer_name), ' '),
            'whatsappConfirmUrl' => Format::whatsapp($store['whatsapp'], $whatsappMessage),
            'trackingUrl' => route('orders.track', ['reference' => $order->reference]),
            'receiptUrl' => URL::temporarySignedRoute('orders.receipt', now()->addDays(30), ['order' => $order->reference]),
        ]);
    }

    /**
     * Lignes du panier réellement commandables (produits visibles, rayon visible, en stock).
     *
     * @return list<array{product: Product, quantity: int, requested_quantity: int, line_total: int, available: bool}>
     */
    private function payableLines(): array
    {
        return array_values(array_filter(Cart::items(), fn (array $line) => $line['available']));
    }

    /**
     * Boutique fermée (réglage du magasin) : les commandes sont refusées, le panier est conservé.
     */
    private function closedRedirect(): ?RedirectResponse
    {
        $store = Store::info();

        if ($store['is_open']) {
            return null;
        }

        return redirect()->route('cart.index')
            ->with('warning', 'La boutique est fermée pour le moment : les commandes reprennent à l\'ouverture ('.$store['hours'].').');
    }

    /**
     * Retour au panier quand rien n'est commandable : message adapté si le panier
     * contient seulement des articles indisponibles.
     */
    private function emptyCartRedirect(): RedirectResponse
    {
        $message = Cart::raw() === []
            ? 'Votre panier est vide.'
            : 'Aucun produit de votre panier n\'est disponible pour le moment. Retirez les articles indisponibles avant de commander.';

        return redirect()->route('cart.index')->with('warning', $message);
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
            'mode' => OrderMode::Pickup->value,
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
     * @param  list<array{product: Product, quantity: int, line_total: int, available: bool}>  $lines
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
}
