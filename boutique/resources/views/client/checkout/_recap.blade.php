{{-- Récapitulatif financier (étape paiement + aperçu de confirmation) : $lines, $checkout, $zone, $summary --}}
@php
    $recapFcfa = fn (int|float $amount) => \App\Support\Format::fcfa($amount);
    $recapPickup = $checkout['mode'] === \App\Enums\OrderMode::Pickup->value;
@endphp

<ul class="divide-y divide-line text-xs">
    @foreach ($lines as $line)
        <li class="flex items-start justify-between gap-3 py-2">
            <span class="text-ink">
                <span class="font-semibold">{{ $line['quantity'] }} ×</span> {{ $line['product']->name }}
            </span>
            <span class="flex-none font-semibold text-ink">{{ $recapFcfa($line['line_total']) }}</span>
        </li>
    @endforeach
</ul>

<dl class="mt-2 space-y-1.5 border-t border-dashed border-line pt-3 text-sm">
    <div class="flex items-center justify-between gap-3">
        <dt class="text-muted">
            Sous-total ({{ $summary['item_count'] }} {{ $summary['item_count'] > 1 ? 'articles' : 'article' }})
        </dt>
        <dd class="font-semibold text-ink">{{ $recapFcfa($summary['subtotal']) }}</dd>
    </div>
    <div class="flex items-center justify-between gap-3">
        <dt class="text-muted">
            @if ($recapPickup)
                Retrait en magasin
            @else
                Livraison{{ $zone ? ' — '.$zone->name : '' }}
            @endif
        </dt>
        <dd class="font-semibold {{ ($recapPickup || $summary['delivery_fee'] === 0) ? 'text-emerald-brand' : 'text-ink' }}">
            @if ($recapPickup)
                Gratuit
            @elseif ($summary['delivery_fee'] === 0)
                Offerte
            @else
                {{ $recapFcfa($summary['delivery_fee']) }}
            @endif
        </dd>
    </div>
    <div class="flex items-center justify-between gap-3 border-t border-dashed border-line pt-2.5">
        <dt class="font-bold text-ink">Total</dt>
        <dd class="text-base font-bold text-emerald-brand">{{ $recapFcfa($summary['total']) }}</dd>
    </div>
</dl>
