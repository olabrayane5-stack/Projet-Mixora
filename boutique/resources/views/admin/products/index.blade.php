@extends('layouts.admin')

@section('title', 'Produits')

@section('heading', 'Produits')

@section('subheading')
    Le catalogue de la boutique : prix, stock, visibilité et photos de chaque produit.
@endsection

@section('actions')
    <x-ui.button href="{{ route('admin.products.export') }}" variant="ghost" size="sm">
        <x-icon name="box" class="h-4 w-4" />
        Export CSV
    </x-ui.button>
    <x-ui.button href="{{ route('admin.products.create') }}" size="sm">
        <x-icon name="plus" class="h-4 w-4" />
        Nouveau produit
    </x-ui.button>
@endsection

@section('content')
    @php
        $hasFilters = $search !== '' || $categoryId > 0 || $status !== '';
        $stockBadge = function (\App\Models\Product $product) use ($lowStock): array {
            if ($product->stock <= 0) {
                return ['Rupture', 'red'];
            }

            if ($product->stock <= $lowStock) {
                return ['Stock '.$product->stock, 'gold'];
            }

            return ['Stock '.$product->stock, 'emerald'];
        };
    @endphp

    {{-- Filtres --}}
    <form method="GET" action="{{ route('admin.products.index') }}" class="rounded-card border border-line bg-white p-3 sm:p-4">
        <div class="grid gap-2 sm:grid-cols-[minmax(0,1fr)_180px_180px_auto]">
            <div class="relative">
                <label for="product-search" class="sr-only">Rechercher un produit</label>
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted" />
                <input
                    id="product-search"
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Rechercher un produit…"
                    class="form-input pl-9"
                >
            </div>

            <div>
                <label for="product-category" class="sr-only">Rayon</label>
                <select id="product-category" name="rayon" class="form-input h-11 py-0">
                    <option value="">Tous les rayons</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected($categoryId === $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="product-status" class="sr-only">Statut</label>
                <select id="product-status" name="statut" class="form-input h-11 py-0">
                    <option value="">Tous les statuts</option>
                    <option value="visible" @selected($status === 'visible')>Visible</option>
                    <option value="masque" @selected($status === 'masque')>Masqué</option>
                    <option value="rupture" @selected($status === 'rupture')>En rupture</option>
                    <option value="stock_faible" @selected($status === 'stock_faible')>Stock faible</option>
                    <option value="nouveaute" @selected($status === 'nouveaute')>Nouveautés</option>
                </select>
            </div>

            <div class="flex gap-2">
                <x-ui.button type="submit" size="sm" class="flex-1 sm:flex-none">
                    <x-icon name="search" class="h-4 w-4" />
                    Filtrer
                </x-ui.button>
                @if ($hasFilters)
                    <x-ui.button href="{{ route('admin.products.index') }}" variant="ghost" size="sm">
                        <x-icon name="close" class="h-4 w-4" />
                        <span class="sr-only sm:not-sr-only">Réinitialiser</span>
                    </x-ui.button>
                @endif
            </div>
        </div>
    </form>

    @if ($products->isEmpty())
        <div class="mt-4">
            <x-ui.empty-state
                icon="box"
                :title="$hasFilters ? 'Aucun produit ne correspond' : 'Aucun produit pour le moment'"
                :text="$hasFilters ? 'Modifiez la recherche ou les filtres pour retrouver vos produits.' : 'Ajoutez votre premier produit au catalogue pour le voir apparaître sur la boutique.'"
            >
                @if ($hasFilters)
                    <x-ui.button href="{{ route('admin.products.index') }}" variant="ghost" size="sm">
                        <x-icon name="close" class="h-4 w-4" />
                        Réinitialiser les filtres
                    </x-ui.button>
                @else
                    <x-ui.button href="{{ route('admin.products.create') }}" size="sm">
                        <x-icon name="plus" class="h-4 w-4" />
                        Ajouter un produit
                    </x-ui.button>
                @endif
            </x-ui.empty-state>
        </div>
    @else
        <div class="mt-4 rounded-card border border-line bg-white">
            {{-- Tableau (bureau) --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-line bg-[#efece3] text-xs font-bold tracking-[1px] text-muted uppercase">
                            <th class="px-4 py-3">Produit</th>
                            <th class="px-4 py-3">Rayon</th>
                            <th class="px-4 py-3">Prix</th>
                            <th class="px-4 py-3">Stock</th>
                            <th class="px-4 py-3">Statut</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($products as $product)
                            @php
                                [$stockLabel, $stockColor] = $stockBadge($product);
                                $image = $product->images->first();
                            @endphp
                            <tr class="border-b border-line last:border-0 hover:bg-[#fbfaf6]">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        @if ($image)
                                            <img src="{{ $image->thumbUrl() }}" alt="" loading="lazy" decoding="async" class="h-10 w-10 flex-none rounded-[9px] border border-line object-cover">
                                        @else
                                            <span class="flex h-10 w-10 flex-none items-center justify-center rounded-[9px] bg-gold-soft text-emerald-brand">
                                                <x-icon name="box" class="h-5 w-5" />
                                            </span>
                                        @endif
                                        <div class="min-w-0">
                                            <p class="flex flex-wrap items-center gap-1.5 font-semibold text-ink">
                                                {{ $product->name }}
                                                @if ($product->is_new)
                                                    <x-ui.badge color="gold">Nouveau</x-ui.badge>
                                                @endif
                                            </p>
                                            <p class="text-xs text-muted">{{ $product->slug }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-muted">{{ $product->category?->name ?? '—' }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="font-semibold text-ink">{{ \App\Support\Format::fcfa($product->price) }}</span>
                                    @if ($product->hasPromotion())
                                        <span class="block text-xs text-muted line-through">{{ \App\Support\Format::fcfa($product->old_price) }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <x-ui.badge :color="$stockColor">{{ $stockLabel }}</x-ui.badge>
                                </td>
                                <td class="px-4 py-3">
                                    <x-ui.badge :color="$product->is_visible ? 'emerald' : 'gray'">
                                        {{ $product->is_visible ? 'Visible' : 'Masqué' }}
                                    </x-ui.badge>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap items-center justify-end gap-1.5">
                                        <x-ui.button href="{{ route('admin.products.edit', $product) }}" variant="ghost" size="sm">
                                            <x-icon name="edit" class="h-3.5 w-3.5" />
                                            Modifier
                                        </x-ui.button>

                                        <form method="POST" action="{{ route('admin.products.toggle', $product) }}">
                                            @csrf
                                            <x-ui.button type="submit" variant="ghost" size="sm">
                                                <x-icon :name="$product->is_visible ? 'close' : 'check'" class="h-3.5 w-3.5" />
                                                {{ $product->is_visible ? 'Masquer' : 'Afficher' }}
                                            </x-ui.button>
                                        </form>

                                        <form method="POST" action="{{ route('admin.products.duplicate', $product) }}">
                                            @csrf
                                            <x-ui.button type="submit" variant="ghost" size="sm" title="Dupliquer ce produit">
                                                <x-icon name="box" class="h-3.5 w-3.5" />
                                                Dupliquer
                                            </x-ui.button>
                                        </form>

                                        <x-ui.button
                                            type="button"
                                            variant="danger"
                                            size="sm"
                                            x-on:click="$dispatch('open-modal', 'delete-product-{{ $product->id }}')"
                                        >
                                            <x-icon name="trash" class="h-3.5 w-3.5" />
                                            Supprimer
                                        </x-ui.button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Cartes (mobile, maquette A5) --}}
            <ul class="divide-y divide-line md:hidden">
                @foreach ($products as $product)
                    @php
                        [$stockLabel, $stockColor] = $stockBadge($product);
                        $image = $product->images->first();
                    @endphp
                    <li class="p-4">
                        <div class="flex items-start gap-3">
                            @if ($image)
                                <img src="{{ $image->thumbUrl() }}" alt="" loading="lazy" decoding="async" class="h-14 w-14 flex-none rounded-[9px] border border-line object-cover">
                            @else
                                <span class="flex h-14 w-14 flex-none items-center justify-center rounded-[9px] bg-gold-soft text-emerald-brand">
                                    <x-icon name="box" class="h-6 w-6" />
                                </span>
                            @endif

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <p class="font-semibold text-ink">{{ $product->name }}</p>
                                    <x-ui.badge :color="$stockColor">{{ $stockLabel }}</x-ui.badge>
                                    @if ($product->is_new)
                                        <x-ui.badge color="gold">Nouveau</x-ui.badge>
                                    @endif
                                </div>
                                <p class="mt-0.5 text-xs text-muted">
                                    {{ $product->category?->name ?? 'Sans rayon' }} · {{ \App\Support\Format::fcfa($product->price) }}
                                </p>
                                <p class="mt-1 text-xs font-semibold {{ $product->is_visible ? 'text-emerald-brand' : 'text-muted' }}">
                                    {{ $product->is_visible ? 'Visible' : 'Masqué' }}
                                </p>
                            </div>
                        </div>

                        <div class="mt-3 flex flex-wrap gap-1.5">
                            <x-ui.button href="{{ route('admin.products.edit', $product) }}" variant="ghost" size="sm" class="flex-1">
                                <x-icon name="edit" class="h-3.5 w-3.5" />
                                Modifier
                            </x-ui.button>

                            <form method="POST" action="{{ route('admin.products.toggle', $product) }}" class="flex-1">
                                @csrf
                                <x-ui.button type="submit" variant="ghost" size="sm" class="w-full">
                                    <x-icon :name="$product->is_visible ? 'close' : 'check'" class="h-3.5 w-3.5" />
                                    {{ $product->is_visible ? 'Masquer' : 'Afficher' }}
                                </x-ui.button>
                            </form>

                            <form method="POST" action="{{ route('admin.products.duplicate', $product) }}">
                                @csrf
                                <x-ui.button type="submit" variant="ghost" size="sm" class="w-11 px-0" title="Dupliquer ce produit" aria-label="Dupliquer {{ $product->name }}">
                                    <x-icon name="box" class="h-3.5 w-3.5" />
                                </x-ui.button>
                            </form>

                            <x-ui.button
                                type="button"
                                variant="danger"
                                size="sm"
                                class="w-11 px-0"
                                x-on:click="$dispatch('open-modal', 'delete-product-{{ $product->id }}')"
                                title="Supprimer ce produit"
                                aria-label="Supprimer {{ $product->name }}"
                            >
                                <x-icon name="trash" class="h-3.5 w-3.5" />
                            </x-ui.button>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>

        <x-ui.pagination :paginator="$products" />

        {{-- Import CSV --}}
        <div class="mt-4 rounded-card border border-line bg-white p-4 sm:p-5">
            <h2 class="font-serif text-lg text-ink">Importer des produits (CSV)</h2>
            <p class="mt-0.5 text-xs text-muted">
                Utilisez le modèle fourni : colonnes
                <code class="rounded bg-cream px-1 py-0.5 break-all">{{ implode(',', \App\Http\Controllers\Admin\ProductController::IMPORT_HEADERS) }}</code>.
                Le rayon est reconnu par son nom ou son slug ; les produits dont le slug existe déjà sont ignorés.
            </p>

            <form id="products-import" method="POST" action="{{ route('admin.products.import') }}" enctype="multipart/form-data" class="mt-3 flex flex-col gap-2 sm:flex-row sm:items-center">
                @csrf
                <input
                    type="file"
                    name="file"
                    accept=".csv,.txt,text/csv,text/plain"
                    required
                    class="block min-h-[44px] w-full min-w-0 flex-1 text-xs text-muted file:mr-3 file:rounded-[9px] file:border file:border-line file:bg-white file:px-3 file:py-3.5 file:text-xs file:font-semibold file:text-ink hover:file:bg-cream"
                    aria-label="Fichier CSV des produits"
                >
                <div class="flex flex-none gap-2">
                    <x-ui.button href="{{ route('admin.products.template') }}" variant="ghost" size="sm">
                        Modèle CSV
                    </x-ui.button>
                    <x-ui.button type="submit" size="sm">
                        <x-icon name="box" class="h-4 w-4" />
                        Importer
                    </x-ui.button>
                </div>
            </form>
            @error('file')
                <p class="form-error">{{ $message }}</p>
            @enderror
            <label class="mt-3 inline-flex min-h-[44px] cursor-pointer items-center gap-2 text-xs font-semibold text-ink">
                <input type="checkbox" name="update_existing" value="1" class="h-5 w-5 rounded border-line accent-emerald-brand" form="products-import">
                Mettre à jour les produits existants (prix, stock, description) au lieu de les ignorer
            </label>
            <p class="text-xs text-muted">Astuce non-développeur : exportez le catalogue, modifiez prix et stocks dans un tableur (Excel), puis réimportez avec cette case cochée.</p>
        </div>

        {{-- Import de photos en masse : le nom du fichier rattache la photo au produit --}}
        <div class="mt-4 rounded-card border border-line bg-white p-4 sm:p-5">
            <h2 class="font-serif text-lg text-ink">Importer des photos en masse</h2>
            <p class="mt-0.5 text-xs text-muted">
                Téléchargez les photos depuis Internet, renommez chaque fichier avec le nom du produit
                (par exemple <span class="font-semibold text-ink">savon-dove-barre-de-savon-creme-90-g.jpg</span>),
                sélectionnez-les toutes ici : chaque photo sera rattachée automatiquement au produit qui porte ce nom.
                Les visuels provisoires sont remplacés.
            </p>

            <form method="POST" action="{{ route('admin.products.photos.import') }}" enctype="multipart/form-data" class="mt-3 flex flex-col gap-2 sm:flex-row sm:items-center">
                @csrf
                <input
                    type="file"
                    name="photos[]"
                    accept="image/jpeg,image/png,image/webp"
                    multiple
                    required
                    class="block min-h-[44px] w-full min-w-0 flex-1 text-xs text-muted file:mr-3 file:rounded-[9px] file:border file:border-line file:bg-white file:px-3 file:py-3.5 file:text-xs file:font-semibold file:text-ink hover:file:bg-cream"
                    aria-label="Photos des produits"
                >
                <x-ui.button type="submit" size="sm" class="flex-none">
                    <x-icon name="box" class="h-4 w-4" />
                    Importer les photos
                </x-ui.button>
            </form>
            @error('photos')
                <p class="form-error">{{ $message }}</p>
            @enderror
            @error('photos.*')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>

        {{-- Modales de suppression --}}
        @foreach ($products as $product)
            <x-ui.modal name="delete-product-{{ $product->id }}" title="Supprimer le produit ?">
                @if ($product->order_items_count > 0)
                    <p>
                        Le produit « <strong class="text-ink">{{ $product->name }}</strong> » figure dans
                        {{ $product->order_items_count }} ligne{{ $product->order_items_count > 1 ? 's' : '' }} de commande.
                        Il ne peut pas être supprimé pour préserver l'historique des ventes.
                    </p>
                    <p class="mt-2 text-xs">Masquez-le plutôt : il disparaîtra de la boutique sans perdre l'historique.</p>

                    <x-slot:footer>
                        <x-ui.button type="button" variant="ghost" size="sm" x-on:click="$dispatch('close-modal', 'delete-product-{{ $product->id }}')">
                            Fermer
                        </x-ui.button>
                        <form method="POST" action="{{ route('admin.products.toggle', $product) }}">
                            @csrf
                            <x-ui.button type="submit" size="sm">
                                <x-icon name="close" class="h-4 w-4" />
                                Masquer le produit
                            </x-ui.button>
                        </form>
                    </x-slot:footer>
                @else
                    <p>
                        Le produit « <strong class="text-ink">{{ $product->name }}</strong> » et ses photos seront définitivement supprimés.
                        Cette action est irréversible.
                    </p>

                    <x-slot:footer>
                        <x-ui.button type="button" variant="ghost" size="sm" x-on:click="$dispatch('close-modal', 'delete-product-{{ $product->id }}')">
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
        @endforeach
    @endif
@endsection
