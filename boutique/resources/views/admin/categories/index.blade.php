@extends('layouts.admin')

@section('title', 'Rayons')

@section('heading', 'Rayons')

@section('subheading')
    Les univers de la boutique : Beauté, Maison, Cuisine, Électro, Kids et Mode.
@endsection

@section('actions')
    <x-ui.button href="{{ route('admin.categories.create') }}" size="sm">
        <x-icon name="plus" class="h-4 w-4" />
        Nouveau rayon
    </x-ui.button>
@endsection

@section('content')
    @if ($categories->isEmpty())
        <x-ui.empty-state
            icon="grid"
            title="Aucun rayon pour le moment"
            text="Créez votre premier rayon pour organiser les produits de la boutique (ex. Beauté, Maison, Cuisine...)."
        >
            <x-ui.button href="{{ route('admin.categories.create') }}" size="sm">
                <x-icon name="plus" class="h-4 w-4" />
                Créer un rayon
            </x-ui.button>
        </x-ui.empty-state>
    @else
        <div class="rounded-card border border-line bg-white">
            {{-- Tableau (bureau) --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-line bg-[#efece3] text-[10px] font-bold tracking-[1px] text-muted uppercase">
                            <th class="px-4 py-3">Rayon</th>
                            <th class="px-4 py-3">Ordre</th>
                            <th class="px-4 py-3">Produits</th>
                            <th class="px-4 py-3">Visibilité</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($categories as $category)
                            <tr class="border-b border-line last:border-0 hover:bg-[#fbfaf6]">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        @if ($category->image)
                                            <img
                                                src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($category->image) }}"
                                                alt=""
                                                class="h-10 w-10 flex-none rounded-full border border-line object-cover"
                                            >
                                        @else
                                            <span class="flex h-10 w-10 flex-none items-center justify-center rounded-full bg-gold-soft font-serif text-sm font-bold text-emerald-brand">
                                                {{ $category->monogram ?: 'R' }}
                                            </span>
                                        @endif
                                        <div class="min-w-0">
                                            <p class="font-semibold text-ink">{{ $category->name }}</p>
                                            <p class="text-[11px] text-muted">{{ $category->slug }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-muted">{{ $category->sort_order }}</td>
                                <td class="px-4 py-3">{{ $category->products_count }}</td>
                                <td class="px-4 py-3">
                                    <x-ui.badge :color="$category->is_visible ? 'emerald' : 'gray'">
                                        {{ $category->is_visible ? 'Visible' : 'Masqué' }}
                                    </x-ui.badge>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-end gap-2">
                                        <x-ui.button href="{{ route('admin.categories.edit', $category) }}" variant="ghost" size="sm">
                                            <x-icon name="edit" class="h-4 w-4" />
                                            Modifier
                                        </x-ui.button>
                                        <x-ui.button
                                            type="button"
                                            variant="danger"
                                            size="sm"
                                            x-on:click="$dispatch('open-modal', 'delete-category-{{ $category->id }}')"
                                        >
                                            <x-icon name="trash" class="h-4 w-4" />
                                            Supprimer
                                        </x-ui.button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Cartes (mobile) --}}
            <ul class="divide-y divide-line md:hidden">
                @foreach ($categories as $category)
                    <li class="p-4">
                        <div class="flex items-start gap-3">
                            @if ($category->image)
                                <img
                                    src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($category->image) }}"
                                    alt=""
                                    class="h-11 w-11 flex-none rounded-full border border-line object-cover"
                                >
                            @else
                                <span class="flex h-11 w-11 flex-none items-center justify-center rounded-full bg-gold-soft font-serif text-base font-bold text-emerald-brand">
                                    {{ $category->monogram ?: 'R' }}
                                </span>
                            @endif

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="font-semibold text-ink">{{ $category->name }}</p>
                                    <x-ui.badge :color="$category->is_visible ? 'emerald' : 'gray'">
                                        {{ $category->is_visible ? 'Visible' : 'Masqué' }}
                                    </x-ui.badge>
                                </div>
                                <p class="mt-0.5 text-[11px] text-muted">
                                    Ordre {{ $category->sort_order }} · {{ $category->products_count }} produit{{ $category->products_count > 1 ? 's' : '' }}
                                </p>

                                <div class="mt-3 flex flex-wrap gap-2">
                                    <x-ui.button href="{{ route('admin.categories.edit', $category) }}" variant="ghost" size="sm">
                                        <x-icon name="edit" class="h-4 w-4" />
                                        Modifier
                                    </x-ui.button>
                                    <x-ui.button
                                        type="button"
                                        variant="danger"
                                        size="sm"
                                        x-on:click="$dispatch('open-modal', 'delete-category-{{ $category->id }}')"
                                    >
                                        <x-icon name="trash" class="h-4 w-4" />
                                        Supprimer
                                    </x-ui.button>
                                </div>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>

        <x-ui.pagination :paginator="$categories" />

        {{-- Modales de suppression --}}
        @foreach ($categories as $category)
            <x-ui.modal name="delete-category-{{ $category->id }}" title="Supprimer le rayon ?">
                @if ($category->products_count > 0)
                    <p>
                        Le rayon « <strong class="text-ink">{{ $category->name }}</strong> » contient encore
                        {{ $category->products_count }} produit{{ $category->products_count > 1 ? 's' : '' }}.
                        Il ne peut pas être supprimé tant que des produits y sont rattachés.
                    </p>
                    <p class="mt-2 text-xs">Vous pouvez le masquer ou le renommer depuis sa fiche.</p>

                    <x-slot:footer>
                        <x-ui.button type="button" variant="ghost" size="sm" x-on:click="$dispatch('close-modal', 'delete-category-{{ $category->id }}')">
                            Fermer
                        </x-ui.button>
                        <x-ui.button href="{{ route('admin.categories.edit', $category) }}" size="sm">
                            Ouvrir le rayon
                        </x-ui.button>
                    </x-slot:footer>
                @else
                    <p>
                        Le rayon « <strong class="text-ink">{{ $category->name }}</strong> » sera définitivement supprimé.
                        Cette action est irréversible.
                    </p>

                    <x-slot:footer>
                        <x-ui.button type="button" variant="ghost" size="sm" x-on:click="$dispatch('close-modal', 'delete-category-{{ $category->id }}')">
                            Annuler
                        </x-ui.button>
                        <form method="POST" action="{{ route('admin.categories.destroy', $category) }}">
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
