@extends('layouts.admin')

@php
    $isEdit = $product->exists;
@endphp

@section('title', $isEdit ? 'Modifier un produit' : 'Nouveau produit')

@section('heading', $isEdit ? 'Modifier « '.$product->name.' »' : 'Nouveau produit')

@section('subheading')
    Photos, prix, stock et visibilité : tout ce qui s'affiche sur la fiche du produit.
@endsection

@section('actions')
    <x-ui.button href="{{ route('admin.products.index') }}" variant="ghost" size="sm">
        <x-icon name="arrow-left" class="h-4 w-4" />
        Retour aux produits
    </x-ui.button>
@endsection

@section('content')
    <form
        method="POST"
        action="{{ $isEdit ? route('admin.products.update', $product) : route('admin.products.store') }}"
        enctype="multipart/form-data"
        class="max-w-3xl space-y-5"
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

        {{-- Photos --}}
        <div class="space-y-4 rounded-card border border-line bg-white p-5" x-data="{ previews: [] }">
            <div>
                <p class="form-label">
                    Photos du produit
                    <span class="font-normal tracking-normal normal-case">(5 maximum)</span>
                </p>

                @if ($isEdit && $product->images->isNotEmpty())
                    <p class="mb-2 text-xs text-muted">Photos actuelles — cochez « Retirer » pour en supprimer une :</p>
                    <ul class="grid grid-cols-3 gap-2 sm:grid-cols-5">
                        @foreach ($product->images as $image)
                            <li class="rounded-[9px] border border-line bg-cream/40 p-1.5" x-data="{ removed: false }">
                                <img
                                    src="{{ $image->thumbUrl() }}"
                                    alt="Photo {{ $loop->iteration }} de {{ $product->name }}"
                                    loading="lazy"
                                    class="h-20 w-full rounded-[7px] object-cover transition-opacity"
                                    :class="removed ? 'opacity-30' : ''"
                                >
                                <label class="mt-1.5 flex min-h-[44px] cursor-pointer items-center justify-center gap-1.5 text-xs font-semibold text-[#a4462f]">
                                    <input type="checkbox" name="remove_images[]" value="{{ $image->id }}" x-model="removed" class="h-5 w-5 rounded border-line accent-[#c65b45]">
                                    Retirer
                                </label>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <div class="mt-3">
                    <input
                        type="file"
                        name="images[]"
                        multiple
                        accept="image/jpeg,image/png,image/webp"
                        class="block min-h-[44px] w-full text-xs text-muted file:mr-3 file:rounded-[9px] file:border file:border-line file:bg-white file:px-3 file:py-3.5 file:text-xs file:font-semibold file:text-ink hover:file:bg-cream"
                        aria-label="Ajouter des photos"
                        x-on:change="previews = Array.from($event.target.files).map((file) => ({ name: file.name, url: URL.createObjectURL(file) }))"
                    >
                    <p class="mt-1.5 text-xs text-muted">JPG, PNG ou WebP, 2 Mo maximum par photo. La première photo sert de vignette.</p>
                    @error('images')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                    @error('images.*')
                        <p class="form-error">{{ $message }}</p>
                    @enderror

                    <template x-if="previews.length > 0">
                        <ul class="mt-2 grid grid-cols-3 gap-2 sm:grid-cols-5">
                            <template x-for="(file, index) in previews" :key="index">
                                <li class="overflow-hidden rounded-[9px] border border-emerald-brand/40">
                                    <img :src="file.url" :alt="'Aperçu : ' + file.name" class="h-20 w-full object-cover">
                                </li>
                            </template>
                        </ul>
                    </template>
                </div>
            </div>
        </div>

        {{-- Informations --}}
        <div class="space-y-4 rounded-card border border-line bg-white p-5">
            <x-ui.input
                name="name"
                label="Nom du produit"
                :value="$product->name"
                placeholder="Ex. : Crème éclat visage"
                maxlength="120"
                hint="Le nom affiché sur la boutique et la fiche produit."
                required
            />

            <div>
                <label for="product-category" class="form-label">
                    Rayon <span class="text-[#a4462f]" aria-hidden="true">*</span>
                </label>
                <select id="product-category" name="category_id" required class="form-input h-11 py-0 text-sm">
                    <option value="">Choisir un rayon…</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((int) old('category_id', $product->category_id) === $category->id)>
                            {{ $category->name }}{{ $category->is_visible ? '' : ' (masqué)' }}
                        </option>
                    @endforeach
                </select>
                @error('category_id')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.input
                    name="price"
                    label="Prix (FCFA)"
                    type="number"
                    min="0"
                    max="99999999"
                    :value="$product->price"
                    placeholder="12000"
                    required
                />
                <x-ui.input
                    name="old_price"
                    label="Ancien prix (FCFA)"
                    type="number"
                    min="0"
                    max="99999999"
                    :value="$product->old_price"
                    placeholder="15000"
                    hint="Facultatif : prix barré si supérieur au prix actuel."
                />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.input
                    name="stock"
                    label="Stock"
                    type="number"
                    min="0"
                    max="999999"
                    :value="$product->stock"
                    hint="À 0, le produit disparaît automatiquement de la boutique ; il réapparaît dès qu'il est réapprovisionné."
                    required
                />
                <x-ui.input
                    name="unit"
                    label="Unité"
                    :value="$product->unit"
                    placeholder="pièce, flacon, paquet…"
                    maxlength="30"
                    list="unit-options"
                    required
                />
                <datalist id="unit-options">
                    <option value="pièce"></option>
                    <option value="flacon"></option>
                    <option value="paquet"></option>
                    <option value="boîte"></option>
                    <option value="sachet"></option>
                    <option value="kg"></option>
                    <option value="litre"></option>
                    <option value="service"></option>
                </datalist>
            </div>

            <x-ui.textarea
                name="description"
                label="Description"
                :value="$product->description"
                rows="5"
                hint="Ingrédients, contenance, conseils d'utilisation… Affichée sur la fiche produit."
            />

            <x-ui.input
                name="slug"
                label="Slug (adresse de la fiche)"
                :value="$product->slug"
                placeholder="creme-eclat-visage"
                maxlength="140"
                hint="Lettres minuscules, chiffres et tirets. Vide : généré depuis le nom (en modification, le slug actuel est conservé)."
            />
        </div>

        {{-- Options --}}
        <div class="space-y-3 rounded-card border border-line bg-white p-5">
            <p class="text-xs font-bold tracking-[1.2px] text-muted uppercase">Options</p>

            <div class="flex items-center justify-between gap-4 rounded-[10px] border border-line bg-cream/60 px-4 py-3">
                <div>
                    <p class="text-sm font-semibold text-ink">Visible en boutique</p>
                    <p class="mt-0.5 text-xs text-muted">Décoché, le produit est masqué côté cliente sans être supprimé.</p>
                </div>
                <label class="inline-flex min-h-[44px] flex-none cursor-pointer items-center gap-2">
                    <input type="hidden" name="is_visible" value="0">
                    <input type="checkbox" name="is_visible" value="1" class="peer sr-only" @checked(old('is_visible', $isEdit ? $product->is_visible : true))>
                    <span class="relative h-6 w-11 rounded-full bg-[#cfd6d3] transition-colors after:absolute after:top-1 after:left-1 after:h-4 after:w-4 after:rounded-full after:bg-white after:shadow after:transition-transform peer-checked:bg-emerald-brand peer-checked:after:translate-x-5 peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-brand/40"></span>
                    <span class="sr-only">Visible en boutique</span>
                </label>
            </div>

            <div class="flex items-center justify-between gap-4 rounded-[10px] border border-line bg-cream/60 px-4 py-3">
                <div>
                    <p class="text-sm font-semibold text-ink">Nouveauté</p>
                    <p class="mt-0.5 text-xs text-muted">Met en avant le produit sur l'accueil et sur sa fiche (badge « Nouveau »).</p>
                </div>
                <label class="inline-flex min-h-[44px] flex-none cursor-pointer items-center gap-2">
                    <input type="hidden" name="is_new" value="0">
                    <input type="checkbox" name="is_new" value="1" class="peer sr-only" @checked(old('is_new', $product->is_new))>
                    <span class="relative h-6 w-11 rounded-full bg-[#cfd6d3] transition-colors after:absolute after:top-1 after:left-1 after:h-4 after:w-4 after:rounded-full after:bg-white after:shadow after:transition-transform peer-checked:bg-emerald-brand peer-checked:after:translate-x-5 peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-brand/40"></span>
                    <span class="sr-only">Nouveauté</span>
                </label>
            </div>

            <div class="flex items-center justify-between gap-4 rounded-[10px] border border-dashed border-line px-4 py-3 text-sm text-muted">
                <span>Variantes (taille, couleur, parfum…)</span>
                <x-ui.badge color="gray">Plus tard (V2)</x-ui.badge>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <x-ui.button type="submit" class="w-full sm:w-auto">
                <x-icon name="check" class="h-4 w-4" />
                {{ $isEdit ? 'Enregistrer les modifications' : 'Créer le produit' }}
            </x-ui.button>
            <x-ui.button href="{{ route('admin.products.index') }}" variant="ghost">
                Annuler
            </x-ui.button>

            @if ($isEdit)
                <x-ui.button
                    type="button"
                    variant="danger"
                    class="sm:ml-auto"
                    x-on:click="$dispatch('open-modal', 'delete-product')"
                >
                    <x-icon name="trash" class="h-4 w-4" />
                    Supprimer ce produit
                </x-ui.button>
            @endif
        </div>
    </form>

    @if ($isEdit)
        <x-ui.modal name="delete-product" title="Supprimer le produit ?">
            @if ($hasOrders)
                <p>
                    Le produit « <strong class="text-ink">{{ $product->name }}</strong> » figure dans des commandes.
                    Il ne peut pas être supprimé pour préserver l'historique des ventes.
                </p>
                <p class="mt-2 text-xs">Masquez-le plutôt depuis la liste des produits.</p>

                <x-slot:footer>
                    <x-ui.button type="button" variant="ghost" size="sm" x-on:click="$dispatch('close-modal', 'delete-product')">
                        Fermer
                    </x-ui.button>
                </x-slot:footer>
            @else
                <p>
                    Le produit « <strong class="text-ink">{{ $product->name }}</strong> » et ses photos seront définitivement supprimés.
                    Cette action est irréversible.
                </p>

                <x-slot:footer>
                    <x-ui.button type="button" variant="ghost" size="sm" x-on:click="$dispatch('close-modal', 'delete-product')">
                        Annuler
                    </x-ui.button>
                    <form method="POST" action="{{ route('admin.products.destroy', $product) }}">
                        @csrf
                        @method('DELETE')
                        <x-ui.button type="submit" variant="danger" size="sm">
                            <x-icon name="trash" class="h-4 w-4" />
                            Supprimer définitivement
                        </x-ui.button>
                    </form>
                </x-slot:footer>
            @endif
        </x-ui.modal>
    @endif
@endsection
