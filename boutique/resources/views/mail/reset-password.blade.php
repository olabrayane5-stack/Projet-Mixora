@php
    $store = \App\Support\Store::info();
    $firstName = \Illuminate\Support\Str::before(trim($user->name), ' ');
@endphp

<div style="margin:0;padding:24px 12px;background:#f7f5ef;font-family:Arial,Helvetica,sans-serif;color:#1e2a26;line-height:1.5">
    <div style="max-width:560px;margin:0 auto;background:#ffffff;border:1px solid #e4e0d6;border-radius:14px;overflow:hidden">
        <div style="background:#0f6b5c;padding:20px 24px;color:#ffffff">
            <p style="margin:0;font-size:20px;font-weight:bold;letter-spacing:4px">MIXORA</p>
            <p style="margin:4px 0 0;font-size:12px;color:#f3e8c6">{{ $store['tagline'] }}</p>
        </div>

        <div style="padding:24px">
            <p style="margin:0;font-size:16px;font-weight:bold">Bonjour {{ $firstName }} !</p>
            <p style="margin:8px 0 0;font-size:14px;color:#6b7b75">
                Vous avez demandé à réinitialiser le mot de passe de votre compte {{ $store['name'] }}.
                Choisissez un nouveau mot de passe en cliquant ci-dessous.
            </p>

            <p style="margin:18px 0 0">
                <a href="{{ $url }}" style="display:inline-block;background:#0f6b5c;color:#ffffff;text-decoration:none;font-weight:bold;font-size:13px;padding:11px 18px;border-radius:10px">
                    Choisir un nouveau mot de passe
                </a>
            </p>

            <p style="margin:14px 0 0;font-size:12px;color:#6b7b75">
                Ce lien expirera dans 60 minutes.<br>
                Si le bouton ne fonctionne pas, copiez ce lien dans votre navigateur :<br>
                <span style="word-break:break-all;color:#0f6b5c">{{ $url }}</span>
            </p>

            <p style="margin:14px 0 0;font-size:12px;color:#6b7b75">
                Si vous n'êtes pas à l'origine de cette demande, ignorez cet email : votre mot de passe reste inchangé.
            </p>
        </div>

        <div style="border-top:1px solid #e4e0d6;padding:14px 24px;font-size:11px;color:#6b7b75;text-align:center">
            {{ $store['name'] }} - {{ $store['address'] }} - ouvert {{ $store['hours'] }}<br>
            {{ $store['phone'] }} · {{ $store['email'] }}
        </div>
    </div>
</div>
