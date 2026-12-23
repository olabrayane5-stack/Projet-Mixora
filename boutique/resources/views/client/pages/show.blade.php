@extends('layouts.client')

@section('title', $page->title.' — '.$store['name'])

@section('content')
    <div class="mx-auto max-w-3xl px-4">
        <nav class="mt-4 flex items-center gap-1.5 text-xs text-muted" aria-label="Fil d'Ariane">
            <a href="{{ route('home') }}" class="hover:text-emerald-brand">Accueil</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span class="text-ink">{{ $page->title }}</span>
        </nav>

        <h1 class="mt-3 font-serif text-2xl text-ink sm:text-3xl">{{ $page->title }}</h1>

        @if ($isLegal)
            <p class="mt-3 flex items-start gap-2 rounded-[10px] border border-[#e6d39a] bg-gold-soft px-3 py-2 text-xs text-[#7a6114]">
                <x-icon name="clock" class="mt-0.5 h-4 w-4 flex-none" />
                <span>Document de travail : ce texte doit être relu et validé par la cliente avant la mise en ligne (les mentions « [À compléter] » seront remplacées).</span>
            </p>
        @endif

        <article class="mt-4 rounded-card border border-line bg-white p-5 text-sm leading-relaxed text-ink sm:p-7">
            <div class="space-y-4 whitespace-pre-line">{{ $page->content }}</div>
        </article>

        <div class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-card border border-[#cfe6dd] bg-[#e2f3ec] p-4">
            <p class="text-sm text-emerald-deep">
                Une question à propos de cette page ?
            </p>
            <x-ui.button href="{{ $whatsappUrl }}" target="_blank" rel="noopener" size="sm">
                <x-icon name="whatsapp" class="h-4 w-4" />
                Écrire sur WhatsApp
            </x-ui.button>
        </div>

        @if ($isLegal)
            <nav class="mt-6 flex flex-wrap gap-2 text-xs" aria-label="Autres informations légales">
                @foreach (['mentions-legales' => 'Mentions légales', 'cgv' => 'CGV', 'politique-confidentialite' => 'Confidentialité', 'retours-remboursements' => 'Retours et remboursements'] as $slug => $label)
                    <a
                        href="{{ route('pages.show', $slug) }}"
                        class="rounded-full border px-3 py-1.5 font-semibold {{ $page->slug === $slug ? 'border-emerald-brand bg-emerald-brand text-white' : 'border-line bg-white text-muted hover:border-emerald-brand hover:text-emerald-brand' }}"
                    >
                        {{ $label }}
                    </a>
                @endforeach
            </nav>
        @endif
    </div>
@endsection
