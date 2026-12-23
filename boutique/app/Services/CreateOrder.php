<?php

namespace App\Services;

use App\Enums\OrderMode;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\StockMoveType;
use App\Exceptions\OrderNotCreatedException;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockMove;
use App\Models\Zone;
use App\Support\Cart;
use App\Support\Store;
use Illuminate\Support\Facades\DB;

/**
 * Enregistre une commande réelle depuis le panier et les informations du tunnel.
 *
 * Tout est fait dans une transaction : vérification du stock avec verrou,
 * création de la commande + lignes (prix figés), référence CMD-AAAAMMJJ-XXXX,
 * décrément du stock et mouvements de stock. Le panier et la session de
 * commande ne sont vidés qu'après le succès de la transaction (contrôleur).
 */
final class CreateOrder
{
    /**
     * @param  array{name: string, phone: string, email: ?string, mode: string, zone_id: ?int, address: ?string, landmark: ?string, notes: ?string}  $checkout
     * @return array{order: Order, adjustments: list<string>}
     *
     * @throws OrderNotCreatedException
     */
    public function handle(array $checkout, PaymentMethod $method, ?int $userId = null): array
    {
        return DB::transaction(function () use ($checkout, $method, $userId): array {
            $mode = OrderMode::tryFrom((string) $checkout['mode']);

            if ($mode === null) {
                throw new OrderNotCreatedException('Le mode de réception n\'est plus valide. Merci de recommencer votre commande.');
            }

            $zone = $this->resolveZone($mode, $checkout['zone_id'] ?? null);

            [$lines, $adjustments] = $this->resolveLines();

            if ($lines === []) {
                throw new OrderNotCreatedException('Aucun produit de votre panier n\'est disponible pour le moment.');
            }

            $store = Store::info();
            $subtotal = array_sum(array_column($lines, 'line_total'));
            $threshold = max(0, (int) $store['free_shipping_threshold']);
            $freeShipping = $threshold === 0 || $subtotal >= $threshold;
            $deliveryFee = ($mode === OrderMode::Delivery && $zone !== null && ! $freeShipping) ? $zone->fee : 0;
            $total = $subtotal + $deliveryFee;

            $order = Order::query()->create([
                'reference' => $this->nextReference(),
                'user_id' => $userId,
                'customer_name' => $checkout['name'],
                'phone' => $checkout['phone'],
                'email' => $checkout['email'] ?? null,
                'mode' => $mode->value,
                'zone_id' => $mode === OrderMode::Delivery ? $zone?->id : null,
                'address' => $mode === OrderMode::Delivery ? ($checkout['address'] ?? null) : null,
                'landmark' => $mode === OrderMode::Delivery ? ($checkout['landmark'] ?? null) : null,
                'notes' => $checkout['notes'] ?? null,
                'subtotal' => $subtotal,
                'delivery_fee' => $deliveryFee,
                'total' => $total,
                'payment_method' => $method->value,
                'payment_status' => PaymentStatus::EnAttente->value,
                'status' => OrderStatus::Nouvelle->value,
            ]);

            foreach ($lines as $line) {
                /** @var Product $product */
                $product = $line['product'];

                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_price' => $line['unit_price'],
                    'qty' => $line['qty'],
                    'line_total' => $line['line_total'],
                ]);

                $product->decrement('stock', $line['qty']);

                StockMove::query()->create([
                    'product_id' => $product->id,
                    'qty' => -$line['qty'],
                    'type' => StockMoveType::SortieCommande->value,
                    'ref_order_id' => $order->id,
                    'note' => 'Commande '.$order->reference,
                ]);
            }

            $order->statusHistories()->create([
                'user_id' => null,
                'from_status' => null,
                'to_status' => OrderStatus::Nouvelle->value,
                'note' => 'Commande créée depuis le site',
            ]);

            return [
                'order' => $order->load(['items', 'zone']),
                'adjustments' => $adjustments,
            ];
        });
    }

    /**
     * Zone de livraison active (null pour un retrait en magasin).
     */
    private function resolveZone(OrderMode $mode, mixed $zoneId): ?Zone
    {
        if ($mode === OrderMode::Pickup) {
            return null;
        }

        $zone = Zone::query()
            ->whereKey((int) $zoneId)
            ->active()
            ->first();

        if ($zone === null) {
            throw new OrderNotCreatedException('Votre zone de livraison n\'est plus disponible. Merci de la choisir à nouveau.');
        }

        return $zone;
    }

    /**
     * Relit le panier avec verrou sur les produits et plafonne chaque ligne au stock réel.
     * Les lignes devenues indisponibles sont écartées avec un message.
     *
     * @return array{0: list<array{product: Product, qty: int, unit_price: int, line_total: int}>, 1: list<string>}
     */
    private function resolveLines(): array
    {
        $items = Cart::items();
        $adjustments = [];

        if ($items === []) {
            return [[], []];
        }

        $products = Product::query()
            ->with('category')
            ->whereIn('id', array_map(fn (array $line) => $line['product']->id, $items))
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $lines = [];

        foreach ($items as $item) {
            $product = $products->get($item['product']->id);

            if ($product === null || ! $product->is_visible || $product->category === null || ! $product->category->is_visible) {
                $adjustments[] = '« '.$item['product']->name.' » n\'est plus en vente et a été retiré de votre commande.';

                continue;
            }

            $stock = max(0, (int) $product->stock);

            if ($stock === 0) {
                $adjustments[] = '« '.$product->name.' » est épuisé et a été retiré de votre commande.';

                continue;
            }

            // Quantité demandée à l'ajout (Cart::items() plafonne déjà « quantity » au stock).
            $requested = (int) ($item['requested_quantity'] ?? $item['quantity']);
            $qty = min($requested, $stock);

            if ($qty < $requested) {
                $adjustments[] = '« '.$product->name.' » : quantité ajustée à '.$qty.' (stock disponible).';
            }

            $lines[] = [
                'product' => $product,
                'qty' => $qty,
                'unit_price' => $product->price,
                'line_total' => $product->price * $qty,
            ];
        }

        return [$lines, $adjustments];
    }

    /**
     * Référence du jour : CMD-AAAAMMJJ-XXXX (séquence quotidienne à 4 chiffres).
     */
    private function nextReference(): string
    {
        $prefix = 'CMD-'.now()->format('Ymd').'-';
        $last = Order::query()
            ->where('reference', 'like', $prefix.'%')
            ->orderByDesc('reference')
            ->value('reference');

        $sequence = $last === null ? 1 : ((int) substr((string) $last, -4)) + 1;

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }
}
