<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\StockMoveType;
use App\Http\Controllers\Controller;
use App\Mail\OrderStatusMail;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockMove;
use App\Support\Format;
use App\Support\SafeMail;
use App\Support\Store;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.orders.index', [
            'orders' => $this->filteredQuery($request)->paginate(20)->withQueryString(),
            'statuses' => OrderStatus::cases(),
            'search' => trim((string) $request->query('q', '')),
            'status' => $this->validStatus($request->query('statut')),
            'from' => $this->parseDate($request->query('du')),
            'to' => $this->parseDate($request->query('au')),
        ]);
    }

    public function show(Order $order): View
    {
        $order->load(['items', 'zone', 'statusHistories.user', 'user']);

        $transitions = array_values(array_filter(
            $order->status->allowedTransitions(),
            fn (OrderStatus $status) => $status !== OrderStatus::Annulee
        ));

        return view('admin.orders.show', [
            'order' => $order,
            'transitions' => $transitions,
            'canCancel' => $order->status->canTransitionTo(OrderStatus::Annulee),
            'whatsappUrl' => Format::whatsapp(
                $order->phone,
                'Bonjour '.$order->customer_name.', c\'est MIXORA au sujet de votre commande '.$order->reference.'.'
            ),
        ]);
    }

    /**
     * Change le statut (hors annulation, qui remet le stock et passe par cancel()).
     */
    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $allowed = array_values(array_filter(
            $order->status->allowedTransitions(),
            fn (OrderStatus $status) => $status !== OrderStatus::Annulee
        ));

        $validated = $request->validate([
            'status' => ['required', Rule::in(array_map(fn (OrderStatus $status) => $status->value, $allowed))],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'status.required' => 'Choisissez le nouveau statut.',
            'status.in' => 'Ce changement de statut n\'est pas autorisé.',
            'note.max' => 'La note ne doit pas dépasser 500 caractères.',
        ], [
            'status' => 'statut',
            'note' => 'note',
        ]);

        $to = OrderStatus::from($validated['status']);
        $note = filled($validated['note'] ?? null) ? trim((string) $validated['note']) : null;
        $from = null;
        $paymentBlocked = false;

        // Le statut est relu et la transition revérifiée sous verrou : deux
        // changements concurrents ne peuvent pas s'appliquer tous les deux.
        $updated = DB::transaction(function () use ($order, $request, $to, $note, &$from, &$paymentBlocked): bool {
            $locked = Order::query()->whereKey($order->getKey())->lockForUpdate()->first();

            if ($locked === null || ! $locked->status->canTransitionTo($to)) {
                return false;
            }

            // Pratique e-commerce standard : une commande payée à distance
            // (MoMo, Celtis, PayPal) n'est préparée/livrée qu'une fois le
            // paiement marqué « Reçu ». Les moyens payés à la remise du colis
            // (espèces à la livraison, paiement au retrait, vente au comptoir
            // à retirer plus tard) peuvent avancer jusqu'à la remise, mais
            // ne passent à « Livrée » qu'après encaissement.
            $paidAtHandover = $locked->payment_method->requiresDelivery()
                || $locked->payment_method->requiresPickup()
                || $locked->channel === 'counter';

            $blockedByPayment = $locked->payment_status !== PaymentStatus::Recu && ($paidAtHandover
                ? $to === OrderStatus::Livree
                : in_array($to, [OrderStatus::Preparation, OrderStatus::Pret, OrderStatus::Livree], true));

            if ($blockedByPayment) {
                $paymentBlocked = true;

                return false;
            }

            $from = $locked->status;
            $locked->update(['status' => $to->value]);
            $locked->statusHistories()->create([
                'user_id' => $request->user()?->id,
                'from_status' => $from->value,
                'to_status' => $to->value,
                'note' => $note,
            ]);

            return true;
        });

        if ($paymentBlocked) {
            return back()->with('error', $to === OrderStatus::Livree && ($order->payment_method->requiresDelivery() || $order->payment_method->requiresPickup() || $order->channel === 'counter')
                ? 'Paiement non reçu : encaissez-le à la remise du colis, marquez-le « Reçu », puis passez la commande à « Livrée / retirée ».'
                : 'Paiement non reçu : vérifiez l\'argent sur le compte de la boutique (WhatsApp / MoMo), marquez-le « Reçu », puis seulement préparez ou livrez la commande.');
        }

        if (! $updated || $from === null) {
            return back()->with('error', 'Ce changement de statut n\'est plus autorisé : rechargez la page.');
        }

        $order->refresh();
        $this->sendStatusMail($order, $from, $to, $note);

        return back()->with('success', 'Statut mis à jour : '.$to->label().'.');
    }

    /**
     * Annule la commande : stock remis, mouvement de stock tracé et historique.
     */
    public function cancel(Request $request, Order $order): RedirectResponse
    {
        if (! $order->status->canTransitionTo(OrderStatus::Annulee)) {
            return back()->with('error', 'Cette commande ne peut plus être annulée.');
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'reason.required' => 'Indiquez le motif de l\'annulation.',
            'reason.min' => 'Le motif est trop court.',
            'reason.max' => 'Le motif ne doit pas dépasser 500 caractères.',
        ], [
            'reason' => 'motif',
        ]);

        $reason = trim($validated['reason']);
        $from = null;

        // Verrou + revérification du statut : deux annulations simultanées
        // (double clic) ne peuvent pas remettre le stock deux fois.
        $cancelled = DB::transaction(function () use ($order, $request, $reason, &$from): bool {
            $locked = Order::query()->whereKey($order->getKey())->lockForUpdate()->first();

            if ($locked === null || ! $locked->status->canTransitionTo(OrderStatus::Annulee)) {
                return false;
            }

            $from = $locked->status;
            $locked->load('items');

            foreach ($locked->items as $item) {
                if ($item->product_id === null) {
                    continue;
                }

                $product = Product::query()->whereKey($item->product_id)->lockForUpdate()->first();

                if ($product === null) {
                    continue;
                }

                $product->increment('stock', $item->qty);

                StockMove::query()->create([
                    'product_id' => $product->id,
                    'qty' => $item->qty,
                    'type' => StockMoveType::Annulation->value,
                    'ref_order_id' => $locked->id,
                    'note' => 'Annulation '.$locked->reference,
                ]);
            }

            $locked->update(['status' => OrderStatus::Annulee->value]);
            $locked->statusHistories()->create([
                'user_id' => $request->user()?->id,
                'from_status' => $from->value,
                'to_status' => OrderStatus::Annulee->value,
                'note' => $reason,
            ]);

            return true;
        });

        if (! $cancelled || $from === null) {
            return back()->with('error', 'Cette commande ne peut plus être annulée : rechargez la page.');
        }

        $order->refresh();
        $this->sendStatusMail($order, $from, OrderStatus::Annulee, $reason);

        $message = 'Commande annulée, stock remis.';

        if ($order->payment_status === PaymentStatus::Recu) {
            $message .= ' Le paiement était marqué reçu : pensez au remboursement de la cliente.';
        }

        return back()->with('success', $message);
    }

    /**
     * Statut de paiement d'une commande, marqué manuellement par l'admin.
     */
    public function updatePayment(Request $request, Order $order): RedirectResponse
    {
        if ($order->status === OrderStatus::Annulee) {
            return back()->with('error', 'Commande annulée : gérez le remboursement manuellement.');
        }

        $validated = $request->validate([
            'payment_status' => ['required', Rule::in([
                PaymentStatus::EnAttente->value,
                PaymentStatus::Recu->value,
                PaymentStatus::Echoue->value,
            ])],
        ], [
            'payment_status.required' => 'Choisissez le statut du paiement.',
            'payment_status.in' => 'Ce statut de paiement n\'est pas valide.',
        ], [
            'payment_status' => 'statut de paiement',
        ]);

        if ($order->payment_status->value === $validated['payment_status']) {
            return back()->with('info', 'Le paiement est déjà à ce statut.');
        }

        $order->update(['payment_status' => $validated['payment_status']]);

        return back()->with('success', 'Paiement mis à jour : '.$order->payment_status->label().'.');
    }

    public function saveNote(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'internal_note' => ['nullable', 'string', 'max:2000'],
        ], [
            'internal_note.max' => 'La note interne ne doit pas dépasser 2 000 caractères.',
        ]);

        $order->update([
            'internal_note' => filled($validated['internal_note'] ?? null) ? trim((string) $validated['internal_note']) : null,
        ]);

        return back()->with('success', 'Note interne enregistrée.');
    }

    /**
     * Reçu PDF du côté administration (pas besoin d'URL signée : session connectée).
     */
    public function receipt(Order $order): Response
    {
        $order->load(['items', 'zone']);

        return Pdf::loadView('pdf.receipt', [
            'order' => $order,
            'store' => Store::info(),
        ])->setPaper('a4')->stream('recu-'.$order->reference.'.pdf');
    }

    /**
     * Export CSV des commandes filtrées (format du cahier des charges §21).
     */
    public function export(Request $request): StreamedResponse
    {
        return response()->streamDownload(function () use ($request): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['référence', 'date', 'cliente', 'téléphone', 'email', 'mode', 'zone', 'adresse', 'articles', 'sous_total', 'livraison', 'total', 'paiement', 'statut'], ',', '"', '\\');

            $this->filteredQuery($request)->with(['items', 'zone'])->chunk(200, function ($orders) use ($handle): void {
                foreach ($orders as $order) {
                    $articles = $order->items
                        ->map(fn ($item) => $item->qty.' × '.$item->product_name)
                        ->implode(' ; ');

                    $address = trim(implode(' - ', array_filter([$order->address, $order->landmark])));

                    fputcsv($handle, [
                        $order->reference,
                        $order->created_at?->format('Y-m-d H:i'),
                        $order->customer_name,
                        $order->phone,
                        $order->email,
                        $order->mode->label(),
                        $order->zone?->name,
                        $address,
                        $articles,
                        $order->subtotal,
                        $order->delivery_fee,
                        $order->total,
                        $order->payment_method->label().' ('.$order->payment_status->label().')',
                        $order->status->label(),
                    ], ',', '"', '\\');
                }
            });

            fclose($handle);
        }, 'commandes-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return Builder<Order>
     */
    private function filteredQuery(Request $request): Builder
    {
        $search = trim((string) $request->query('q', ''));
        $status = $this->validStatus($request->query('statut'));
        $from = $this->parseDate($request->query('du'));
        $to = $this->parseDate($request->query('au'));

        return Order::query()
            ->when($search !== '', function (Builder $query) use ($search): void {
                $digits = preg_replace('/\D+/', '', $search) ?? '';

                $query->where(function (Builder $sub) use ($search, $digits): void {
                    $sub->where('reference', 'like', '%'.$search.'%')
                        ->orWhere('customer_name', 'like', '%'.$search.'%');

                    if ($digits !== '') {
                        $sub->orWhere('phone', 'like', '%'.$digits.'%');
                    }
                });
            })
            ->when($status !== '', fn (Builder $query) => $query->where('status', $status))
            ->when($from !== null, fn (Builder $query) => $query->whereDate('created_at', '>=', $from))
            ->when($to !== null, fn (Builder $query) => $query->whereDate('created_at', '<=', $to))
            ->orderByDesc('id');
    }

    private function validStatus(mixed $status): string
    {
        $values = array_map(fn (OrderStatus $case) => $case->value, OrderStatus::cases());

        return is_string($status) && in_array($status, $values, true) ? $status : '';
    }

    private function parseDate(mixed $value): ?string
    {
        if (! is_string($value) || ! Carbon::hasFormat($value, 'Y-m-d')) {
            return null;
        }

        return Carbon::createFromFormat('Y-m-d', $value)->toDateString();
    }

    private function sendStatusMail(Order $order, OrderStatus $from, OrderStatus $to, ?string $note): bool
    {
        if (! $order->email) {
            return false;
        }

        return SafeMail::send(
            $order->email,
            new OrderStatusMail($order, $from, $to, $note),
            'changement de statut '.$order->reference
        );
    }
}
