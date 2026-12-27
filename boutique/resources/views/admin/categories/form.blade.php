@extends('layouts.admin')

@php
    $isEdit = $category->exists;
@endphp

@section('title', $isEdit ? 'Modifier un rayon' : 'Nouveau rayon')

@section('heading', $isEdit ? 'Modifier « '.$category->name.' »' : 'Nouveau rayon')

@section('subheading')
    Un rayon regroupe les produits d'un même univers. Son ordre définit sa place sur la page d'accueil.
@endsection

@section('actions')
    <x-ui.button href="{{ route('admin.categories.index') }}" variant="ghost" size="sm">
        <x-icon name="arrow-left" class="h-4 w-4" />
        Retour aux rayons
    </x-ui.button>
@endsection

@section('content')
    <form
        method="POST"
        action="{{ $isEdit ? route('admin.categories.update', $category) : route('admin.categories.store') }}"
        enctype="multipart/form-data"
        class="max-w-2xl space-y-5"
        x-data="{ preview: null }"
        novalidate
    >
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        @if ($errors->any())
            <x-ui.alert type="error">
                Le formulaire contient {{ $errors->count() }} erreur{{ $errors->count() > 1 ? 's' : '' }}. Vérifiez les champs ci-dessous.
            </x-ui.alert>
        @endif

        <div class="space-y-5 rounded-card border border-line bg-white p-5">
            <x-ui.input
                name="name"
                label="Nom du rayon"
                :value="$category->name"
                placeholder="Ex. Beauté"
                maxlength="100"
                hint="Le nom tel qu'il apparaît sur la boutique."
                required
            />

            <x-ui.input
                name="sort_order"
                label="Ordre d'affichage"
                type="number"
                min="0"
                max="999"
                :value="$isEdit ? $category->sort_order : 0"
                hint="Plus le nombre est petit, plus le rayon apparaît tôt sur l'accueil."
            />

            <div class="flex items-center justify-between gap-4 rounded-[10px] border border-line bg-cream/60 px-4 py-3">
                <div>
                    <p class="text-sm font-semibold text-ink">Rayon visible sur la boutique</p>
                    <p class="mt-0.5 text-xs text-muted">Décoché, le rayon est masqué côté cliente sans être supprimé.</p>
                </div>

                <label class="inline-flex min-h-[44px] flex-none cursor-pointer items-center gap-2">
                    <input type="hidden" name="is_visible" value="0">
                    <input
                        type="checkbox"
                        name="is_visible"
                        value="1"
                        class="peer sr-only"
                        @checked(old('is_visible', $isEdit ? $category->is_visible : true))
                    >
                    <span class="relative h-6 w-11 rounded-full bg-[#cfd6d3] transition-colors after:absolute after:top-1 after:left-1 after:h-4 after:w-4 after:rounded-full after:bg-white after:shadow after:transition-transform peer-checked:bg-emerald-brand peer-checked:after:translate-x-5 peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-brand/40"></span>
                    <span class="sr-only">Visible sur la boutique</span>
                </label>
            </div>

            <div>
                <p class="form-label">
                    Image du rayon
                    <span class="font-normal tracking-normal normal-case">(facultative)</span>
                </p>

                <div class="flex items-start gap-4">
                    <template x-if="preview">
                        <img :src="preview" alt="Aperçu de la nouvelle image" class="h-16 w-16 flex-none rounded-full border border-line object-cover">
                    </template>

                    @if ($category->image)
                        <img
                            x-show="!preview"
                            src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($category->image) }}"
                            alt="Image actuelle du rayon"
                            class="h-16 w-16 flex-none rounded-full border border-line object-cover"
                        >
                    @else
                        <span x-show="!preview" class="flex h-16 w-16 flex-none items-center justify-center rounded-full bg-gold-soft font-serif text-lg font-bold text-emerald-brand">
                            {{ $category->monogram ?: 'R' }}
                        </span>
                    @endif

                    <div class="min-w-0 flex-1">
                        <input
                            type="file"
                            name="image"
                            accept="image/jpeg,image/png,image/webp"
                            class="block min-h-[44px] w-full text-xs text-muted file:mr-3 file:rounded-[9px] file:border file:border-line file:bg-white file:px-3 file:py-3.5 file:text-xs file:font-semibold file:text-ink hover:file:bg-cream"
                            x-on:change="
                                const file = $event.target.files[0];
                                preview = file ? URL.createObjectURL(file) : null;
                            "
                        >
                        <p class="mt-1.5 text-xs text-muted">
                            JPG, PNG ou WebP, 2 Mo maximum. Sans image, le monogramme du rayon est affiché sur l'accueil.
                        </p>
                        @error('image')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <x-ui.button type="submit" class="w-full sm:w-auto">
                <x-icon name="check" class="h-4 w-4" />
                {{ $isEdit ? 'Enregistrer les modifications' : 'Créer le rayon' }}
            </x-ui.button>
            <x-ui.button href="{{ route('admin.categories.index') }}" variant="ghost">
                Annuler
            </x-ui.button>
        </div>
    </form>
@endsection
