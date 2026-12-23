@extends('layouts.client')

@section('title', $title.' — '.$store['name'])

@section('content')
    <div class="mx-auto max-w-xl px-4 py-10">
        <nav class="mb-4 flex items-center gap-1.5 text-xs text-muted" aria-label="Fil d'Ariane">
            <a href="{{ route('home') }}" class="hover:text-emerald-brand">Accueil</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span class="text-ink">{{ $title }}</span>
        </nav>

        <x-ui.empty-state icon="clock" :title="$title" :text="$message">
            <x-ui.button href="{{ route('home') }}" variant="outline" size="sm">
                <x-icon name="arrow-left" class="h-4 w-4" />
                Retour à l'accueil
            </x-ui.button>
            <x-ui.button href="{{ $whatsappUrl }}" target="_blank" rel="noopener" size="sm">
                <x-icon name="whatsapp" class="h-4 w-4" />
                WhatsApp
            </x-ui.button>
        </x-ui.empty-state>

        <p class="mt-4 text-center text-sm text-muted">
            En attendant, découvrez les
            <a href="{{ route('home') }}#rayons" class="link-emerald">six rayons MIXORA</a>.
        </p>
    </div>
@endsection
