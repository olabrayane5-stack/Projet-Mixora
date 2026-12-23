<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderMode;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\StockMoveType;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockMove;
use App\Support\Format;
use App\Support\OrderReference;
use App\Support\Store;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Vente au comptoir : la cliente achète directement au magasin.
 * Crée une commande réelle (canal « counter »), décrémente le stock et
 * permet d'imprimer le reçu immédiatement.
 */
class CounterSaleController extends Controller
{
    public function create(): View
    {
        $products = Product::query()
            ->where('stock', '>', 0)
            ->orderBy('name')
            ->get(['id', 'name', 'price', 'stock', 'unit']);

        return view('admin.sales.create', [
            'productsJson' => $products->map(fn (Product $product) => [
                'id' => $product->id,
                'name' => $product->name,
                'price' => $product->price,
                'stock' => $product->stock,
                'unit' => $product->unit,
            ])->values(),
            'paymentMethods' => $this->paymentMethods(),
            'productsCount' => $products->count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $allowedMethods = array_map(fn (PaymentMethod $method) => $method->value, $this->paymentMethods());

        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => ['required', 'integer', Rule::exists('products', 'id')],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:9999'],
            'customer_name' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:24'],
            'payment_method' => ['required', Rule::in($allowedMethods)],
        ], [
            'items.required' => 'Ajoutez au moins un article à la vente.',
            'items.min' => 'Ajoutez au moins un article à la vente.',
            'items.max' => 'Trop d\'articles pour une seule vente (50 maximum).',
            'items.*.product_id.required' => 'Un article est invalide.',
            'items.*.product_id.exists' => 'Un article n\'existe plus.',
            'items.*.qty.required' => 'Indiquez la quantité.',
            'items.*.qty.integer' => 'La quantité doit être un nombre entier.',
            'items.*.qty.min' => 'La quantité doit être au moins 1.',
            'customer_name.max' => 'Le nom ne doit pas dépasser 120 caractères.',
            'payment_method.required' => 'Choisissez le moyen de paiement.',
            'payment_method.in' => 'Ce moyen de paiement n\'est pas disponible au comptoir.',
        ], [
            'items' => 'articles',
            'customer_name' => 'nom',
            'phone' => 'téléphone',
            'payment_method' => 'moyen de paiement',
        ]);

        $phone = filled($validated['phone'] ?? null)
            ? (Format::normalizePhone((string) $validated['phone']) ?? trim((string) $validated['phone']))
            : null;

        $order = DB::transaction(function () use ($validated, $phone): Order {
            // Lignes en double éventuelles : on additionne les quantités.
            $requested = [];

            foreach ($validated['items'] as $item) {
                $id = (int) $item['product_id'];
                $requested[$id] = ($requested[$id] ?? 0) + (int) $item['qty'];
            }

            $products = Product::query()
                ->whereIn('id', array_keys($requested))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $errors = [];
            $lines = [];

            foreach ($requested as $id => $qty) {
                $product = $products->get($id);

                if ($product === null) {
                    $errors[] = 'Un article n\'existe plus.';

                    continue;
                }

                if ($product->stock < $qty) {
                    $errors[] = 'Stock insuffisant pour « '.$product->name.' » : '.$product->stock.' disponible(s).';

                    continue;
                }

                $lines[] = [
                    'product' => $product,
                    'qty' => $qty,
                    'line_total' => $product->price * $qty,
                ];
            }

            if ($errors !== []) {
                throw ValidationException::withMessages(['items' => $errors]);
            }

            $subtotal = array_sum(array_column($lines, 'line_total'));

            $order = Order::query()->create([
                'reference' => OrderReference::next(),
                'channel' => 'counter',
                'user_id' => null,
                'customer_name' => filled($validated['customer_name'] ?? null) ? trim($validated['customer_name']) : 'Client magasin',
                'phone' => $phone,
                'email' => null,
                'mode' => OrderMode::Pickup->value,
                'zone_id' => null,
                'address' => null,
                'landmark' => null,
                'notes' => null,
                'subtotal' => $subtotal,
                'delivery_fee' => 0,
                'total' => $subtotal,
                'payment_method' => $validated['payment_method'],
                'payment_status' => PaymentStatus::Recu->value,
                'status' => OrderStatus::Livree->value,
            ]);

            foreach ($lines as $line) {
                /** @var Product $product */
                $product = $line['product'];

                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_price' => $product->price,
                    'qty' => $line['qty'],
                    'line_total' => $line['line_total'],
                ]);

                $product->decrement('stock', $line['qty']);

                StockMove::query()->create([
                    'product_id' => $product->id,
                    'qty' => -$line['qty'],
                    'type' => StockMoveType::SortieCommande->value,
                    'ref_order_id' => $order->id,
                    'note' => 'Vente au comptoir '.$order->reference,
                ]);
            }

            $order->statusHistories()->create([
                'user_id' => auth()->id(),
                'from_status' => null,
                'to_status' => OrderStatus::Livree->value,
                'note' => 'Vente au comptoir enregistrée par '.(auth()->user()?->name ?? 'un administrateur'),
            ]);

            return $order;
        });

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('success', 'Vente '.$order->reference.' enregistrée ('.Format::fcfa($order->total).'). Vous pouvez imprimer le reçu.');
    }

    /**
     * Moyens de paiement actifs utilisables au comptoir (hors paiement à la livraison).
     *
     * @return list<PaymentMethod>
     */
    private function paymentMethods(): array
    {
        $active = Store::info()['payment_methods'];

        return array_values(array_filter(
            PaymentMethod::cases(),
            fn (PaymentMethod $method) => in_array($method->value, $active, true) && ! $method->requiresDelivery()
        ));
    }
}
