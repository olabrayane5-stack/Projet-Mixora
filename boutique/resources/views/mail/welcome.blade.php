@php
    $store = \App\Support\Store::info();
    $firstName = \Illuminate\Support\Str::before(trim($user->name), ' ');
    $whatsapp = \App\Support\Format::whatsapp($store['whatsapp'], 'Bonjour '.$store['name'].', je viens de créer mon compte.');
@endphp

<div style="margin:0;padding:24px 12px;background:#f7f5ef;font-family:Arial,Helvetica,sans-serif;color:#1e2a26;line-height:1.5">
    <div style="max-width:560px;margin:0 auto;background:#ffffff;border:1px solid #e4e0d6;border-radius:14px;overflow:hidden">
        <div style="background:#0f6b5c;padding:20px 24px;color:#ffffff">
            <p style="margin:0;font-size:20px;font-weight:bold;letter-spacing:4px">MIXORA</p>
            <p style="margin:4px 0 0;font-size:12px;color:#f3e8c6">{{ $store['tagline'] }}</p>
        </div>

        <div style="padding:24px">
            <p style="margin:0;font-size:16px;font-weight:bold">Bienvenue {{ $firstName }} !</p>
            <p style="margin:8px 0 0;font-size:14px;color:#6b7b75">
                Votre compte {{ $store['name'] }} est créé. Vous pouvez maintenant y retrouver vos commandes et enregistrer vos adresses de livraison.
                Le compte reste facultatif : vous pouvez aussi commander en invitée.
            </p>

            <ul style="margin:14px 0 0;padding-left:18px;font-size:13px;color:#1e2a26">
                <li style="margin-bottom:6px">Suivez vos commandes et téléchargez vos reçus.</li>
                <li style="margin-bottom:6px">Gardez vos adresses pour commander plus vite.</li>
                <li>Échangez avec le magasin sur WhatsApp.</li>
            </ul>

            <p style="margin:18px 0 0">
                <a href="{{ route('shop.index') }}" style="display:inline-block;background:#0f6b5c;color:#ffffff;text-decoration:none;font-weight:bold;font-size:13px;padding:11px 18px;border-radius:10px">
                    Découvrir la boutique
                </a>
            </p>

            <p style="margin:14px 0 0;font-size:12px;color:#6b7b75">
                Une question ? <a href="{{ $whatsapp }}" style="color:#0f6b5c">Écrivez-nous sur WhatsApp</a> ou
                <a href="{{ route('contact') }}" style="color:#0f6b5c">contactez le magasin</a>.
            </p>
        </div>

        <div style="border-top:1px solid #e4e0d6;padding:14px 24px;font-size:11px;color:#6b7b75;text-align:center">
            {{ $store['name'] }} - {{ $store['address'] }} - ouvert {{ $store['hours'] }}<br>
            {{ $store['phone'] }} · {{ $store['email'] }}
        </div>
    </div>
</div>
