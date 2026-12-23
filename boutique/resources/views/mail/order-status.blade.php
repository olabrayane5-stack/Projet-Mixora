@php
    $store = \App\Support\Store::info();
    $fcfa = fn (int|float $amount) => \App\Support\Format::fcfa($amount);
    $firstName = \Illuminate\Support\Str::before(trim($order->customer_name), ' ');
    $cancelled = $toStatus === \App\Enums\OrderStatus::Annulee;
    $whatsapp = \App\Support\Format::whatsapp(
        $store['whatsapp'],
        'Bonjour '.$store['name'].', au sujet de ma commande '.$order->reference.' : '.$toStatus->label().'.'
    );
@endphp

<div style="margin:0;padding:24px 12px;background:#f7f5ef;font-family:Arial,Helvetica,sans-serif;color:#1e2a26;line-height:1.5">
    <div style="max-width:560px;margin:0 auto;background:#ffffff;border:1px solid #e4e0d6;border-radius:14px;overflow:hidden">
        <div style="background:{{ $cancelled ? '#a4462f' : '#0f6b5c' }};padding:20px 24px;color:#ffffff">
            <p style="margin:0;font-size:20px;font-weight:bold;letter-spacing:4px">MIXORA</p>
            <p style="margin:4px 0 0;font-size:12px;color:#f3e8c6">{{ $store['tagline'] }}</p>
        </div>

        <div style="padding:24px">
            <p style="margin:0;font-size:16px;font-weight:bold">Bonjour {{ $firstName }},</p>
            <p style="margin:8px 0 0;font-size:14px;color:#6b7b75">
                Votre commande <strong style="color:#1e2a26">{{ $order->reference }}</strong>
                {{ $cancelled ? 'a été annulée.' : 'vient de passer au statut suivant :' }}
            </p>

            <p style="margin:14px 0 0;font-size:16px;font-weight:bold;color:{{ $cancelled ? '#a4462f' : '#0f6b5c' }}">
                {{ $toStatus->label() }}
            </p>

            @if ($note)
                <p style="margin:8px 0 0;font-size:13px;color:#6b7b75;background:#f7f5ef;border-radius:10px;padding:10px 14px">
                    {{ $note }}
                </p>
            @endif

            @if ($cancelled)
                <p style="margin:12px 0 0;font-size:13px;color:#6b7b75">
                    Si un paiement a déjà été effectué, contactez-nous sur WhatsApp pour le remboursement.
                </p>
            @endif

            <table style="width:100%;margin-top:18px;border-collapse:collapse;font-size:13px">
                <tr>
                    <td style="padding:4px 0;color:#6b7b75">Total de la commande</td>
                    <td style="padding:4px 0;text-align:right;font-weight:bold;color:#0f6b5c">{{ $fcfa($order->total) }}</td>
                </tr>
                <tr>
                    <td style="padding:4px 0;color:#6b7b75">Paiement</td>
                    <td style="padding:4px 0;text-align:right">{{ $order->payment_method->label() }} ({{ $order->payment_status->label() }})</td>
                </tr>
                <tr>
                    <td style="padding:4px 0;color:#6b7b75">Mode</td>
                    <td style="padding:4px 0;text-align:right">{{ $order->mode->label() }}{{ $order->zone ? ' - '.$order->zone->name : '' }}</td>
                </tr>
            </table>

            <p style="margin:18px 0 0">
                <a href="{{ $whatsapp }}" style="display:inline-block;background:#e2f3ec;color:#0f6b5c;text-decoration:none;font-weight:bold;font-size:13px;padding:11px 18px;border-radius:10px">
                    Écrire au magasin sur WhatsApp
                </a>
            </p>

            <p style="margin:14px 0 0;font-size:12px;color:#6b7b75">
                Suivre votre commande : <a href="{{ route('orders.track') }}" style="color:#0f6b5c">{{ route('orders.track') }}</a>
                (référence + téléphone).
            </p>
        </div>

        <div style="border-top:1px solid #e4e0d6;padding:14px 24px;font-size:11px;color:#6b7b75;text-align:center">
            {{ $store['name'] }} - {{ $store['address'] }} - ouvert {{ $store['hours'] }}<br>
            {{ $store['phone'] }} · {{ $store['email'] }}
        </div>
    </div>
</div>
