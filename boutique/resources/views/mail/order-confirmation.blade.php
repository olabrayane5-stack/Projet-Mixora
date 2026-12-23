@php
    $store = \App\Support\Store::info();
    $fcfa = fn (int|float $amount) => \App\Support\Format::fcfa($amount);
    $firstName = \Illuminate\Support\Str::before(trim($order->customer_name), ' ');
    $isPickup = $order->isPickup();
    $whatsapp = \App\Support\Format::whatsapp(
        $store['whatsapp'],
        'Bonjour '.$store['name'].', je viens de passer la commande '.$order->reference.' ('.$fcfa($order->total).'). Je souhaite confirmer mon paiement.'
    );
@endphp

<div style="margin:0;padding:24px 12px;background:#f7f5ef;font-family:Arial,Helvetica,sans-serif;color:#1e2a26;line-height:1.5">
    <div style="max-width:560px;margin:0 auto;background:#ffffff;border:1px solid #e4e0d6;border-radius:14px;overflow:hidden">
        <div style="background:#0f6b5c;padding:20px 24px;color:#ffffff">
            <p style="margin:0;font-size:20px;font-weight:bold;letter-spacing:4px">MIXORA</p>
            <p style="margin:4px 0 0;font-size:12px;color:#f3e8c6">{{ $store['tagline'] }}</p>
        </div>

        <div style="padding:24px">
            <p style="margin:0;font-size:16px;font-weight:bold">Merci {{ $firstName }} !</p>
            <p style="margin:8px 0 0;font-size:14px;color:#6b7b75">
                Votre commande est bien enregistrée. Nous vous contactons sur WhatsApp pour confirmer le paiement et la {{ $isPickup ? 'mise à disposition' : 'livraison' }}.
            </p>

            <div style="margin-top:18px;border:1px dashed #e4e0d6;border-radius:10px;padding:12px 16px;text-align:center;background:#f7f5ef">
                <p style="margin:0;font-size:11px;letter-spacing:1px;text-transform:uppercase;color:#6b7b75">Référence</p>
                <p style="margin:4px 0 0;font-family:Georgia,serif;font-size:18px;font-weight:bold;color:#0f6b5c">{{ $order->reference }}</p>
                <p style="margin:2px 0 0;font-size:11px;color:#6b7b75">Gardez cette référence pour le suivi.</p>
            </div>

            <table style="width:100%;margin-top:18px;border-collapse:collapse;font-size:13px">
                @foreach ($order->items as $item)
                    <tr>
                        <td style="padding:7px 0;border-bottom:1px solid #f0ede4">
                            <strong>{{ $item->qty }} ×</strong> {{ $item->product_name }}
                        </td>
                        <td style="padding:7px 0;border-bottom:1px solid #f0ede4;text-align:right;white-space:nowrap">{{ $fcfa($item->line_total) }}</td>
                    </tr>
                @endforeach
                <tr>
                    <td style="padding:7px 0;color:#6b7b75">Sous-total</td>
                    <td style="padding:7px 0;text-align:right">{{ $fcfa($order->subtotal) }}</td>
                </tr>
                <tr>
                    <td style="padding:7px 0;color:#6b7b75">{{ $isPickup ? 'Retrait en magasin' : 'Livraison'.($order->zone ? ' - '.$order->zone->name : '') }}</td>
                    <td style="padding:7px 0;text-align:right">{{ $isPickup || $order->delivery_fee === 0 ? 'Offerte' : $fcfa($order->delivery_fee) }}</td>
                </tr>
                <tr>
                    <td style="padding:10px 0 0;border-top:1px dashed #e4e0d6;font-weight:bold">Total</td>
                    <td style="padding:10px 0 0;border-top:1px dashed #e4e0d6;text-align:right;font-weight:bold;color:#0f6b5c">{{ $fcfa($order->total) }}</td>
                </tr>
            </table>

            <p style="margin:14px 0 0;font-size:12px;color:#6b7b75">
                Paiement : <strong style="color:#1e2a26">{{ $order->payment_method->label() }}</strong> (à confirmer avec le magasin)<br>
                @if ($isPickup)
                    Retrait : {{ $store['address'] }} - ouvert {{ $store['hours'] }}
                @else
                    Livraison : {{ $order->address }}@if ($order->landmark) - repère : {{ $order->landmark }}@endif
                @endif
            </p>

            <p style="margin:18px 0 0">
                <a href="{{ $whatsapp }}" style="display:inline-block;background:#e2f3ec;color:#0f6b5c;text-decoration:none;font-weight:bold;font-size:13px;padding:11px 18px;border-radius:10px">
                    Confirmer le paiement sur WhatsApp
                </a>
            </p>

            <p style="margin:14px 0 0;font-size:12px;color:#6b7b75">
                Suivre votre commande : <a href="{{ route('orders.track') }}" style="color:#0f6b5c">{{ route('orders.track') }}</a><br>
                Utilisez la référence {{ $order->reference }} et votre numéro de téléphone.
            </p>
        </div>

        <div style="border-top:1px solid #e4e0d6;padding:14px 24px;font-size:11px;color:#6b7b75;text-align:center">
            {{ $store['name'] }} - {{ $store['address'] }} - ouvert {{ $store['hours'] }}<br>
            {{ $store['phone'] }} · {{ $store['email'] }}
        </div>
    </div>
</div>
