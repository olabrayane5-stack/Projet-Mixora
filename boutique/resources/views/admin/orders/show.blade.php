@extends('layouts.admin')

@php
    $fcfa = fn (int|float $amount) => \App\Support\Format::fcfa($amount);
    $isPickup = $order->isPickup();
    $cancelled = $order->status === \App\Enums\OrderStatus::Annulee;
@endphp

@section('title', 'Commande '.$order->reference)

@section('heading', 'Commande '.$order->reference)

@section('subheading')
    Passée le {{ $order->created_at->format('d/m/Y à H:i') }} par {{ $order->customer_name }}.
@endsection

@section('actions')
    <x-ui.button href="{{ route('admin.orders.index') }}" variant="ghost" size="sm">
        <x-icon name="arrow-left" class="h-4 w-4" />
        Toutes les commandes
    </x-ui.button>
@endsection

@section('content')
    <div class="flex flex-wrap items-center gap-2">
        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold {{ $order->status->badgeClass() }}">
            {{ $order->status->label() }}
        </span>
        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold {{ $order->payment_status->badgeClass() }}">
            Paiement : {{ $order->payment_status->label() }}
        </span>
        @if ($order->channel === 'counter')
            <span class="inline-flex rounded-full bg-gold-soft px-2.5 py-0.5 text-xs font-bold text-[#7a6114]">Vente en magasin</span>
        @endif
        <span class="text-xs text-muted">{{ $order->created_at->format('d/m/Y H:i') }}</span>
    </div>

    @if ($isPickup && $order->status === \App\Enums\OrderStatus::Pret)
        <x-ui.alert type="info" class="mt-3">
            <strong>Retrait en cours :</strong> vérifiez le nom et le téléphone de la cliente (ou du client) avant de remettre
            le colis, puis passez le statut à « Livrée / retirée ». Une fois livrée, le reçu ne peut plus resservir.
        </x-ui.alert>
    @endif

    <div class="mt-4 grid gap-4 lg:grid-cols-[minmax(0,1fr)_370px] lg:items-start">
        <div class="space-y-4">
            {{-- Cliente --}}
            <section class="rounded-card border border-line bg-white p-4 sm:p-5" aria-labelledby="order-customer">
                <h2 id="order-customer" class="font-serif text-lg text-ink">Cliente</h2>

                <div class="mt-2 space-y-1 text-sm">
                    <p class="font-semibold text-ink">{{ $order->customer_name }}</p>
                    <p class="flex flex-wrap items-center gap-x-2 gap-y-1 text-muted">
                        <a href="tel:{{ $order->phone }}" class="inline-flex min-h-[44px] items-center hover:text-emerald-brand">{{ \App\Support\Format::phoneDisplay($order->phone) }}</a>
                        @if ($order->email)
                            <span aria-hidden="true">·</span>
                            <a href="mailto:{{ $order->email }}" class="inline-flex min-h-[44px] items-center break-all hover:text-emerald-brand">{{ $order->email }}</a>
                        @endif
                    </p>
                    @if ($order->user)
                        <p class="text-xs text-muted">Compte cliente : {{ $order->user->email }}</p>
                    @endif
                    <p class="text-xs text-muted">
                        {{ $isPickup ? 'Retrait en magasin' : 'Livraison'.($order->zone ? ' - '.$order->zone->name : '') }}
                    </p>
                    @if (! $isPickup && $order->address)
                        <p class="text-xs text-muted">
                            {{ $order->address }}
                            @if ($order->landmark)
                                <span class="block">Repère : {{ $order->landmark }}</span>
                            @endif
                        </p>
                    @endif
                    @if ($order->notes)
                        <p class="mt-2 rounded-[10px] bg-cream px-3 py-2 text-xs text-ink">
                            <span class="font-semibold">Notes de la cliente :</span> {{ $order->notes }}
                        </p>
                    @endif
                </div>
            </section>

            {{-- Articles --}}
            <section class="rounded-card border border-line bg-white p-4 sm:p-5" aria-labelledby="order-items">
                <h2 id="order-items" class="font-serif text-lg text-ink">Articles</h2>

                <ul class="mt-2 divide-y divide-line text-sm">
                    @foreach ($order->items as $item)
                        <li class="flex items-start justify-between gap-3 py-2.5">
                            <div>
                                <p class="text-ink"><span class="font-semibold">{{ $item->qty }} ×</span> {{ $item->product_name }}</p>
                                <p class="text-xs text-muted">{{ $fcfa($item->unit_price) }} l'unité</p>
                            </div>
                            <p class="flex-none font-semibold text-ink">{{ $fcfa($item->line_total) }}</p>
                        </li>
                    @endforeach
                </ul>

                <dl class="mt-2 space-y-1.5 border-t border-dashed border-line pt-3 text-sm">
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-muted">Sous-total</dt>
                        <dd class="font-semibold text-ink">{{ $fcfa($order->subtotal) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-muted">{{ $isPickup ? 'Retrait en magasin' : 'Livraison' }}</dt>
                        <dd class="font-semibold {{ $order->delivery_fee === 0 ? 'text-emerald-brand' : 'text-ink' }}">
                            {{ $order->delivery_fee === 0 ? 'Offerte' : $fcfa($order->delivery_fee) }}
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 border-t border-dashed border-line pt-2.5">
                        <dt class="font-bold text-ink">Total</dt>
                        <dd class="text-base font-bold text-emerald-brand">{{ $fcfa($order->total) }}</dd>
                    </div>
                </dl>
            </section>

            {{-- Paiement --}}
            <section class="rounded-card border border-line bg-white p-4 sm:p-5" aria-labelledby="order-payment">
                <h2 id="order-payment" class="font-serif text-lg text-ink">Paiement</h2>

                <div class="mt-2 flex flex-wrap items-center justify-between gap-3 text-sm">
                    <div>
                        <p class="font-semibold text-ink">{{ $order->payment_method->label() }}</p>
                        <p class="text-xs text-muted">Confirmé hors ligne avec la cliente sur WhatsApp.</p>
                    </div>
                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold {{ $order->payment_status->badgeClass() }}">
                        {{ $order->payment_status->label() }}
                    </span>
                </div>

                @unless ($cancelled)
                    <form method="POST" action="{{ route('admin.orders.payment', $order) }}" class="mt-3 flex flex-col gap-2 sm:flex-row sm:items-end">
                        @csrf
                        <div class="flex-1">
                            <label for="order-payment-status" class="form-label">Statut du paiement</label>
                            <select id="order-payment-status" name="payment_status" class="form-input h-11 py-0 text-sm">
                                @foreach ([\App\Enums\PaymentStatus::EnAttente, \App\Enums\PaymentStatus::Recu, \App\Enums\PaymentStatus::Echoue] as $paymentStatus)
                                    <option value="{{ $paymentStatus->value }}" @selected($order->payment_status === $paymentStatus)>
                                        {{ $paymentStatus->label() }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <x-ui.button type="submit" variant="outline" size="sm">
                            <x-icon name="check" class="h-4 w-4" />
                            Enregistrer
                        </x-ui.button>
                    </form>
                    @error('payment_status')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                @else
                    <p class="mt-3 text-xs text-muted">
                        Commande annulée{{ $order->payment_status === \App\Enums\PaymentStatus::Recu ? ' : le paiement reçu doit être remboursé à la cliente.' : '.' }}
                    </p>
                @endunless
            </section>

            {{-- Historique --}}
            <section class="rounded-card border border-line bg-white p-4 sm:p-5" aria-labelledby="order-history">
                <h2 id="order-history" class="font-serif text-lg text-ink">Historique</h2>

                <ol class="mt-3 space-y-0">
                    @foreach ($order->statusHistories as $history)
                        <li class="relative flex gap-3 pb-5 last:pb-0">
                            @unless ($loop->last)
                                <span class="absolute top-6 bottom-0 left-[11px] w-0.5 bg-line" aria-hidden="true"></span>
                            @endunless
                            <span class="relative z-10 mt-0.5 flex h-6 w-6 flex-none items-center justify-center rounded-full border-2 border-emerald-brand bg-emerald-brand text-white">
                                <x-icon name="check" class="h-3 w-3" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-ink">
                                    {{ $history->to_status->label() }}
                                    @if ($history->from_status)
                                        <span class="font-normal text-muted">(depuis {{ $history->from_status->label() }})</span>
                                    @endif
                                </p>
                                <p class="text-xs text-muted">
                                    {{ $history->created_at->format('d/m/Y H:i') }} ·
                                    {{ $history->user?->name ?? 'Site / cliente' }}
                                </p>
                                @if ($history->note)
                                    <p class="mt-1 rounded-[8px] bg-cream px-2.5 py-1.5 text-xs text-ink">{{ $history->note }}</p>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>

        {{-- Colonne actions --}}
        <aside class="space-y-4 lg:sticky lg:top-20 lg:self-start">
            {{-- Changer le statut --}}
            <section class="rounded-card border border-line bg-white p-4 sm:p-5" aria-labelledby="order-status-title">
                <h2 id="order-status-title" class="font-serif text-lg text-ink">Changer le statut</h2>

                @if ($transitions === [])
                    <p class="mt-2 text-xs text-muted">
                        Cette commande est {{ $cancelled ? 'annulée' : 'terminée' }} : plus aucun changement de statut n'est possible.
                    </p>
                @else
                    <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="mt-3 space-y-3">
                        @csrf
                        <div>
                            <label for="order-new-status" class="form-label">Nouveau statut</label>
                            <select id="order-new-status" name="status" class="form-input h-11 py-0 text-sm" required>
                                @foreach ($transitions as $transition)
                                    <option value="{{ $transition->value }}" @selected(old('status') === $transition->value)>{{ $transition->label() }}</option>
                                @endforeach
                            </select>
                            @error('status')
                                <p class="form-error">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="order-status-note" class="form-label">Note (facultative)</label>
                            <input id="order-status-note" type="text" name="note" value="{{ old('note') }}" maxlength="500" class="form-input" placeholder="Ex. : appelée, livraison demain matin">
                            @error('note')
                                <p class="form-error">{{ $message }}</p>
                            @enderror
                        </div>
                        <x-ui.button type="submit" size="sm" class="w-full">
                            <x-icon name="check" class="h-4 w-4" />
                            Enregistrer le statut
                        </x-ui.button>
                    </form>
                @endif
            </section>

            {{-- Note interne --}}
            <section class="rounded-card border border-line bg-white p-4 sm:p-5" aria-labelledby="order-note-title">
                <h2 id="order-note-title" class="font-serif text-lg text-ink">Note interne</h2>
                <p class="mt-0.5 text-xs text-muted">Invisible pour la cliente.</p>

                <form method="POST" action="{{ route('admin.orders.note', $order) }}" class="mt-3 space-y-2">
                    @csrf
                    <label for="order-internal-note" class="sr-only">Note interne</label>
                    <textarea
                        id="order-internal-note"
                        name="internal_note"
                        rows="3"
                        maxlength="2000"
                        class="form-input"
                        placeholder="Ex. : cliente prévenue par téléphone, colis à préparer…"
                    >{{ old('internal_note', $order->internal_note) }}</textarea>
                    @error('internal_note')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                    <x-ui.button type="submit" variant="ghost" size="sm" class="w-full">
                        <x-icon name="check" class="h-4 w-4" />
                        Enregistrer la note
                    </x-ui.button>
                </form>
            </section>

            {{-- Actions --}}
            <section class="rounded-card border border-line bg-white p-4 sm:p-5" aria-labelledby="order-actions-title">
                <h2 id="order-actions-title" class="font-serif text-lg text-ink">Actions</h2>

                <div class="mt-3 space-y-2">
                    <x-ui.button href="{{ $whatsappUrl }}" target="_blank" rel="noopener" variant="whatsapp" size="sm" class="w-full">
                        <x-icon name="whatsapp" class="h-4 w-4" />
                        WhatsApp à la cliente
                    </x-ui.button>

                    <x-ui.button href="{{ route('admin.orders.receipt', $order) }}" target="_blank" variant="ghost" size="sm" class="w-full">
                        <x-icon name="box" class="h-4 w-4" />
                        Imprimer le reçu (PDF)
                    </x-ui.button>

                    @if ($canCancel)
                        <x-ui.button
                            type="button"
                            variant="danger"
                            size="sm"
                            class="w-full"
                            x-on:click="$dispatch('open-modal', 'cancel-order')"
                        >
                            <x-icon name="close" class="h-4 w-4" />
                            Annuler la commande
                        </x-ui.button>
                    @endif
                </div>
            </section>
        </aside>
    </div>

    {{-- Modale d'annulation --}}
    @if ($canCancel)
        <x-ui.modal name="cancel-order" title="Annuler la commande ?">
            <p>
                La commande « <strong class="text-ink">{{ $order->reference }}</strong> » passera au statut
                <strong class="text-ink">Annulée</strong> et les articles seront remis en stock.
            </p>
            @if ($order->payment_status === \App\Enums\PaymentStatus::Recu)
                <p class="mt-2 text-xs text-[#a4462f]">Le paiement est marqué reçu : pensez au remboursement de la cliente.</p>
            @endif

            <form id="cancel-order-form" method="POST" action="{{ route('admin.orders.cancel', $order) }}" class="mt-3">
                @csrf
                <label for="cancel-reason" class="form-label">Motif de l'annulation</label>
                <textarea id="cancel-reason" name="reason" rows="2" maxlength="500" required class="form-input" placeholder="Ex. : cliente injoignable, rupture de stock…">{{ old('reason') }}</textarea>
                @error('reason')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </form>

            <x-slot:footer>
                <x-ui.button type="button" variant="ghost" size="sm" x-on:click="$dispatch('close-modal', 'cancel-order')">
                    Retour
                </x-ui.button>
                <x-ui.button type="submit" form="cancel-order-form" variant="danger" size="sm">
                    <x-icon name="trash" class="h-4 w-4" />
                    Annuler la commande et remettre en stock
                </x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    @endif
@endsection
