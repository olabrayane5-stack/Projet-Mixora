@php
    $store = \App\Support\Store::info();
    $fcfa = fn (int|float $amount) => \App\Support\Format::fcfa($amount);
    $isPickup = $order->isPickup();
    $whatsapp = \App\Support\Format::whatsapp($order->phone, 'Bonjour '.$order->customer_name.', c\'est '.$store['name'].' au sujet de votre commande '.$order->reference.'.');
@endphp

<div style="margin:0;padding:24px 12px;background:#f7f5ef;font-family:Arial,Helvetica,sans-serif;color:#1e2a26;line-height:1.5">
    <div style="max-width:560px;margin:0 auto;background:#ffffff;border:1px solid #e4e0d6;border-radius:14px;overflow:hidden">
        <div style="background:#0a4f44;padding:20px 24px;color:#ffffff">
            <p style="margin:0;font-size:18px;font-weight:bold">Nouvelle commande</p>
            <p style="margin:4px 0 0;font-size:13px;color:#f3e8c6">{{ $order->reference }} - {{ $fcfa($order->total) }}</p>
        </div>

        <div style="padding:24px">
            <table style="width:100%;border-collapse:collapse;font-size:13px">
                <tr>
                    <td style="padding:4px 0;color:#6b7b75;width:130px">Cliente</td>
                    <td style="padding:4px 0;font-weight:bold">{{ $order->customer_name }}</td>
                </tr>
                <tr>
                    <td style="padding:4px 0;color:#6b7b75">Téléphone</td>
                    <td style="padding:4px 0">
                        <a href="tel:{{ $order->phone }}" style="color:#0f6b5c">{{ \App\Support\Format::phoneDisplay($order->phone) }}</a>
                        · <a href="{{ $whatsapp }}" style="color:#0f6b5c">WhatsApp</a>
                    </td>
                </tr>
                @if ($order->email)
                    <tr>
                        <td style="padding:4px 0;color:#6b7b75">Email</td>
                        <td style="padding:4px 0">{{ $order->email }}</td>
                    </tr>
                @endif
                <tr>
                    <td style="padding:4px 0;color:#6b7b75">Mode</td>
                    <td style="padding:4px 0">{{ $isPickup ? 'Retrait en magasin' : 'Livraison'.($order->zone ? ' - '.$order->zone->name : '') }}</td>
                </tr>
                @if (! $isPickup)
                    <tr>
                        <td style="padding:4px 0;color:#6b7b75">Adresse</td>
                        <td style="padding:4px 0">{{ $order->address }}@if ($order->landmark)<br><span style="color:#6b7b75">Repère : {{ $order->landmark }}</span>@endif</td>
                    </tr>
                @endif
                <tr>
                    <td style="padding:4px 0;color:#6b7b75">Paiement</td>
                    <td style="padding:4px 0">{{ $order->payment_method->label() }} ({{ $order->payment_status->label() }})</td>
                </tr>
                @if ($order->notes)
                    <tr>
                        <td style="padding:4px 0;color:#6b7b75">Notes</td>
                        <td style="padding:4px 0">{{ $order->notes }}</td>
                    </tr>
                @endif
            </table>

            <table style="width:100%;margin-top:16px;border-collapse:collapse;font-size:13px">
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
                    <td style="padding:7px 0;color:#6b7b75">Livraison</td>
                    <td style="padding:7px 0;text-align:right">{{ $order->delivery_fee === 0 ? 'Offerte' : $fcfa($order->delivery_fee) }}</td>
                </tr>
                <tr>
                    <td style="padding:10px 0 0;border-top:1px dashed #e4e0d6;font-weight:bold">Total</td>
                    <td style="padding:10px 0 0;border-top:1px dashed #e4e0d6;text-align:right;font-weight:bold;color:#0f6b5c">{{ $fcfa($order->total) }}</td>
                </tr>
            </table>

            <p style="margin:16px 0 0;font-size:12px;color:#6b7b75">
                Commande enregistrée le {{ $order->created_at->format('d/m/Y à H:i') }}. Retrouvez-la dans l'administration.
            </p>
        </div>
    </div>
</div>
