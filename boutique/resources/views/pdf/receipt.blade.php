@php
    $fcfa = fn (int|float $amount) => \App\Support\Format::fcfa($amount);
    $isPickup = $order->isPickup();
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Reçu {{ $order->reference }} - {{ $store['name'] }}</title>
    <style>
        @page { margin: 28px 32px; }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11px;
            line-height: 1.5;
            color: #1e2a26;
        }

        .header { width: 100%; border-collapse: collapse; }
        .header td { vertical-align: top; }
        .brand { font-family: 'DejaVu Serif', serif; font-size: 24px; font-weight: bold; letter-spacing: 6px; color: #0f6b5c; margin: 0; }
        .tagline { margin: 2px 0 0; font-size: 10px; color: #6b7b75; }
        .store-info { margin: 8px 0 0; font-size: 10px; color: #6b7b75; }
        .doc-title { text-align: right; font-family: 'DejaVu Serif', serif; font-size: 20px; font-weight: bold; color: #0f6b5c; margin: 0; }
        .doc-ref { text-align: right; font-size: 11px; font-weight: bold; margin: 4px 0 0; }
        .doc-date { text-align: right; font-size: 10px; color: #6b7b75; margin: 2px 0 0; }

        .rule { border: 0; border-top: 2px solid #0f6b5c; margin: 14px 0; }

        .boxes { width: 100%; border-collapse: separate; border-spacing: 10px 0; margin: 0 -10px; }
        .boxes td { width: 50%; vertical-align: top; border: 1px solid #e4e0d6; border-radius: 8px; padding: 9px 11px; }
        .box-title { margin: 0 0 4px; font-size: 9px; font-weight: bold; letter-spacing: 1px; text-transform: uppercase; color: #c9a227; }
        .box-line { margin: 0; font-size: 10.5px; }
        .box-muted { margin: 0; font-size: 9.5px; color: #6b7b75; }

        .items { width: 100%; border-collapse: collapse; margin-top: 16px; }
        .items th { background: #0f6b5c; color: #ffffff; font-size: 9.5px; letter-spacing: 0.5px; text-transform: uppercase; text-align: left; padding: 7px 8px; }
        .items td { border-bottom: 1px solid #e4e0d6; padding: 7px 8px; font-size: 10.5px; }
        .items .num { text-align: right; white-space: nowrap; }
        .items .qty { text-align: center; width: 34px; }

        .totals { width: 46%; margin-left: auto; border-collapse: collapse; margin-top: 10px; }
        .totals td { padding: 4px 8px; font-size: 10.5px; }
        .totals .label { color: #6b7b75; }
        .totals .value { text-align: right; white-space: nowrap; }
        .totals .grand td { border-top: 1px dashed #e4e0d6; padding-top: 8px; font-size: 13px; font-weight: bold; color: #0f6b5c; }

        .payment { margin-top: 16px; border: 1px dashed #e4e0d6; border-radius: 8px; padding: 9px 11px; background: #f7f5ef; font-size: 10.5px; }
        .payment strong { color: #0f6b5c; }

        .footer { margin-top: 22px; border-top: 1px solid #e4e0d6; padding-top: 10px; font-size: 9.5px; color: #6b7b75; text-align: center; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td>
                <p class="brand">{{ $store['name'] }}</p>
                <p class="tagline">{{ $store['tagline'] }}</p>
                <p class="store-info">
                    {{ $store['address'] }}<br>
                    {{ $store['phone'] }} - {{ $store['email'] }}<br>
                    Ouvert {{ $store['hours'] }}
                </p>
            </td>
            <td>
                <p class="doc-title">REÇU</p>
                <p class="doc-ref">{{ $order->reference }}</p>
                <p class="doc-date">{{ $order->created_at->format('d/m/Y à H:i') }}</p>
                @if ($order->channel === 'counter')
                    <p class="doc-date">Vente au comptoir</p>
                @endif
            </td>
        </tr>
    </table>

    <hr class="rule">

    <table class="boxes">
        <tr>
            <td>
                <p class="box-title">Cliente</p>
                <p class="box-line">{{ $order->customer_name }}</p>
                <p class="box-muted">{{ \App\Support\Format::phoneDisplay($order->phone) }}</p>
                @if ($order->email)
                    <p class="box-muted">{{ $order->email }}</p>
                @endif
            </td>
            <td>
                <p class="box-title">{{ $isPickup ? 'Retrait en magasin' : 'Livraison' }}</p>
                @if ($isPickup)
                    <p class="box-line">{{ $store['name'] }}, {{ $store['address'] }}</p>
                    <p class="box-muted">Ouvert {{ $store['hours'] }} - retrait gratuit</p>
                @else
                    <p class="box-line">{{ $order->address }}</p>
                    @if ($order->landmark)
                        <p class="box-muted">Repère : {{ $order->landmark }}</p>
                    @endif
                    <p class="box-muted">Zone : {{ $order->zone?->name ?? 'À préciser' }}</p>
                @endif
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>Désignation</th>
                <th class="qty">Qté</th>
                <th class="num">Prix unitaire</th>
                <th class="num">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->product_name }}</td>
                    <td class="qty">{{ $item->qty }}</td>
                    <td class="num">{{ $fcfa($item->unit_price) }}</td>
                    <td class="num">{{ $fcfa($item->line_total) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td class="label">Sous-total</td>
            <td class="value">{{ $fcfa($order->subtotal) }}</td>
        </tr>
        <tr>
            <td class="label">{{ $isPickup ? 'Retrait en magasin' : 'Livraison' }}</td>
            <td class="value">{{ $order->delivery_fee === 0 ? 'Offerte' : $fcfa($order->delivery_fee) }}</td>
        </tr>
        <tr class="grand">
            <td>Total</td>
            <td class="value">{{ $fcfa($order->total) }}</td>
        </tr>
    </table>

    <div class="payment">
        Paiement : <strong>{{ $order->payment_method->label() }}</strong> - statut : <strong>{{ $order->payment_status->label() }}</strong>.<br>
        En V1, le paiement est confirmé avec le magasin sur WhatsApp après la commande.
    </div>

    @if ($order->status === \App\Enums\OrderStatus::Pret)
        <div class="payment" style="border-color:#0f6b5c; background:#e2f3ec; color:#0a4f44;">
            <strong>À retirer en magasin</strong> : présentez ce reçu.
            @if ($order->payment_status === \App\Enums\PaymentStatus::EnAttente)
                Le paiement est à effectuer au retrait.
            @endif
            La remise sera enregistrée dans notre système.
        </div>
    @endif

    <div class="footer">
        Merci pour votre commande ! Conservez ce reçu avec votre référence {{ $order->reference }}.<br>
        Vérifier ce reçu en ligne : {{ route('orders.track') }} (référence + téléphone).<br>
        {{ $store['name'] }} - {{ $store['address'] }} - {{ $store['phone'] }}
    </div>
</body>
</html>
