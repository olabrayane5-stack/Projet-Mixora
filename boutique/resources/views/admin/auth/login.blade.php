@php
    $brand = config('app.name', 'MIXORA');
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Connexion — {{ $brand }} Admin</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='14' fill='%230f6b5c'/%3E%3Ctext x='32' y='44' font-family='Georgia,serif' font-size='34' font-weight='700' fill='%23f3e8c6' text-anchor='middle'%3EM%3C/text%3E%3C/svg%3E">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="relative min-h-screen overflow-x-hidden bg-cream text-ink antialiased">
    <div class="pointer-events-none absolute inset-x-0 top-0 h-64 overflow-hidden bg-gradient-to-br from-emerald-brand to-[#14806d]" aria-hidden="true">
        <span class="absolute -top-16 -right-12 h-56 w-56 rounded-full bg-gold/30"></span>
        <span class="absolute -bottom-20 left-10 h-44 w-44 rounded-full bg-white/10"></span>
    </div>

    <div class="relative flex min-h-screen flex-col">
        <main class="flex flex-1 items-center justify-center px-4 py-10">
            <div class="w-full max-w-sm">
                <div class="mb-6 text-center text-white">
                    <p class="font-serif text-3xl font-bold tracking-[6px]">{{ $brand }}</p>
                    <p class="mt-1.5 text-xs font-semibold tracking-[2.5px] text-gold-soft uppercase">Administration</p>
                </div>

                <div class="rounded-card border border-line bg-white p-6 shadow-soft">
                    @if ($errors->any())
                        <x-ui.alert type="error" class="mb-4">
                            {{ $errors->first() }}
                        </x-ui.alert>
                    @endif

                    @if (session('status'))
                        <x-ui.alert type="success" class="mb-4">
                            {{ session('status') }}
                        </x-ui.alert>
                    @endif

                    <form method="POST" action="{{ route('admin.login.submit') }}" class="space-y-4" novalidate>
                        @csrf

                        <x-ui.input
                            name="email"
                            label="Adresse email"
                            type="email"
                            placeholder="vous@mixora.bj"
                            autocomplete="username"
                            autofocus
                            required
                        />

                        <div>
                            <x-ui.input
                                name="password"
                                label="Mot de passe"
                                type="password"
                                placeholder="Votre mot de passe"
                                autocomplete="current-password"
                                required
                            />
                            <label class="mt-2 inline-flex min-h-[44px] items-center gap-2 text-xs text-muted">
                                <input type="checkbox" name="remember" value="1" class="h-6 w-6 rounded border-line accent-emerald-brand" @checked(old('remember'))>
                                Se souvenir de moi sur cet appareil
                            </label>
                        </div>

                        <x-ui.button type="submit" class="w-full">
                            Se connecter
                        </x-ui.button>
                    </form>

                    <p class="mt-4 text-center text-xs leading-relaxed text-muted">
                        Mot de passe oublié ? Contactez le prestataire ou un compte propriétaire.
                    </p>
                </div>

                <p class="mt-5 text-center text-xs text-muted">
                    <a href="{{ route('home') }}" class="inline-flex min-h-[44px] items-center hover:text-emerald-brand">← Retour à la boutique</a>
                </p>
            </div>
        </main>

        <footer class="relative px-4 pb-5 text-center text-xs text-muted">
            {{ $brand }} Admin — v1.0 · Accès réservé à l'équipe du magasin
        </footer>
    </div>
</body>
</html>
