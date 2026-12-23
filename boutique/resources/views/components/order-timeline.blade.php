@props(['order'])

@php
    $pickup = $order->isPickup();
    $histories = $order->statusHistories->keyBy(fn ($history) => $history->to_status->value);

    $steps = [
        ['status' => \App\Enums\OrderStatus::Nouvelle, 'label' => 'Commande reçue'],
        ['status' => \App\Enums\OrderStatus::Confirmee, 'label' => 'Confirmée'],
        ['status' => \App\Enums\OrderStatus::Preparation, 'label' => 'En préparation'],
        ['status' => \App\Enums\OrderStatus::Pret, 'label' => $pickup ? 'Prête au retrait' : 'En livraison'],
        ['status' => \App\Enums\OrderStatus::Livree, 'label' => $pickup ? 'Retirée' : 'Livrée'],
    ];
@endphp

<ol {{ $attributes }}>
    @foreach ($steps as $step)
        @php
            $history = $histories->get($step['status']->value);
        @endphp
        <li class="relative flex gap-3 {{ $loop->last ? '' : 'pb-6' }}">
            @unless ($loop->last)
                <span
                    class="absolute top-6 bottom-0 left-[11px] w-0.5 {{ $history ? 'bg-emerald-brand/40' : 'bg-line' }}"
                    aria-hidden="true"
                ></span>
            @endunless

            <span class="relative z-10 flex h-6 w-6 flex-none items-center justify-center rounded-full border-2 {{ $history ? 'border-emerald-brand bg-emerald-brand text-white' : 'border-line bg-white' }}">
                @if ($history)
                    <x-icon name="check" class="h-3 w-3" />
                @else
                    <span class="h-1.5 w-1.5 rounded-full bg-line" aria-hidden="true"></span>
                @endif
            </span>

            <div class="pt-0.5">
                <p class="text-sm font-semibold {{ $history ? 'text-ink' : 'text-muted' }}">{{ $step['label'] }}</p>
                <p class="text-xs text-muted">{{ $history?->created_at?->format('d/m - H:i') ?? 'En attente' }}</p>
            </div>
        </li>
    @endforeach
</ol>
