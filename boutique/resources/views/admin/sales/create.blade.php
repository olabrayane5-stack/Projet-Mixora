@extends('layouts.admin')

@section('title', 'Vente en magasin')

@section('heading', 'Vente en magasin')

@section('subheading')
    Encaissez une vente au comptoir : le stock est décrémenté et le reçu peut être imprimé.
@endsection

@section('actions')
    <x-ui.button href="{{ route('admin.orders.index') }}" variant="ghost" size="sm">
        <x-icon name="arrow-left" class="h-4 w-4" />
        Retour aux commandes
    </x-ui.button>
@endsection

@section('content')
    <div x-data="counterSale(@js($productsJson))" class="max-w-3xl">
        @if ($errors->any())
            <x-ui.alert type="error" class="mb-4">
                <ul class="list-inside list-disc space-y-0.5 text-xs">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        <form method="POST" action="{{ route('admin.sales.store') }}" class="space-y-5" novalidate>
            @csrf

            {{-- Articles --}}
            <div class="rounded-card border border-line bg-white p-5">
                <h2 class="font-serif text-lg text-ink">Articles</h2>
                <p class="mt-0.5 text-xs text-muted">Ajoutez chaque produit vendu : la quantité est plafonnée au stock disponible.</p>

                @if ($productsCount === 0)
                    <x-ui.alert type="info" class="mt-3">
                        Aucun produit en stock pour le moment. Réapprovisionnez le catalogue avant d'enregistrer une vente.
                    </x-ui.alert>
                @else
                    <div class="mt-3 grid items-end gap-2 sm:grid-cols-[minmax(0,1fr)_90px_auto]">
                        <div>
                            <label for="sale-product" class="form-label">Produit</label>
                            <select id="sale-product" x-model="selected" class="form-input h-11 py-0 text-sm">
                                <template x-for="product in products" :key="product.id">
                                    <option
                                        :value="String(product.id)"
                                        x-text="product.name + ' - ' + format(product.price) + ' (' + product.stock + ' en stock)'"
                                    ></option>
                                </template>
                            </select>
                        </div>
                        <div>
                            <label for="sale-qty" class="form-label">Quantité</label>
                            <input
                                id="sale-qty"
                                type="number"
                                x-model.number="qty"
                                min="1"
                                :max="maxQty"
                                inputmode="numeric"
                                class="form-input h-11 py-0 text-sm"
                            >
                        </div>
                        <x-ui.button type="button" size="sm" class="h-11" x-on:click="add()" x-bind:disabled="! selectedProduct || maxQty <= 0">
                            <x-icon name="plus" class="h-4 w-4" />
                            Ajouter
                        </x-ui.button>
                    </div>

                    {{-- Lignes de la vente --}}
                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full text-sm" x-show="lines.length > 0" x-cloak>
                            <thead>
                                <tr class="border-b border-line text-[10px] font-bold tracking-[1px] text-muted uppercase">
                                    <th class="py-2 pr-3 text-left">Désignation</th>
                                    <th class="py-2 pr-3 text-left">Qté</th>
                                    <th class="py-2 text-right">Total</th>
                                    <th class="py-2 pl-2"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="(line, index) in lines" :key="line.id">
                                    <tr class="border-b border-line last:border-0">
                                        <td class="py-2 pr-3">
                                            <span class="font-semibold text-ink" x-text="line.name"></span>
                                            <span class="block text-[11px] text-muted" x-text="format(line.price) + ' / ' + line.unit"></span>
                                            <input type="hidden" :name="'items[' + index + '][product_id]'" :value="line.id">
                                            <input type="hidden" :name="'items[' + index + '][qty]'" :value="line.qty">
                                        </td>
                                        <td class="py-2 pr-3">
                                            <div class="inline-flex items-center rounded-[9px] border border-line bg-white">
                                                <button type="button" class="flex h-8 w-8 items-center justify-center text-emerald-brand" x-on:click="dec(index)" aria-label="Diminuer la quantité">
                                                    <x-icon name="minus" class="h-3 w-3" />
                                                </button>
                                                <span class="w-8 text-center text-xs font-bold" x-text="line.qty"></span>
                                                <button type="button" class="flex h-8 w-8 items-center justify-center text-emerald-brand disabled:opacity-35" x-on:click="inc(index)" x-bind:disabled="line.qty >= line.stock" aria-label="Augmenter la quantité">
                                                    <x-icon name="plus" class="h-3 w-3" />
                                                </button>
                                            </div>
                                        </td>
                                        <td class="py-2 text-right font-semibold whitespace-nowrap" x-text="format(line.price * line.qty)"></td>
                                        <td class="py-2 pl-2 text-right">
                                            <button type="button" class="text-[#a4462f] hover:underline" x-on:click="remove(index)" aria-label="Retirer la ligne">
                                                <x-icon name="trash" class="h-4 w-4" />
                                            </button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>

                        <p
                            x-show="lines.length === 0"
                            class="mt-3 rounded-[10px] border border-dashed border-line bg-cream/50 px-3 py-2 text-xs text-muted"
                        >
                            Aucun article pour l'instant : choisissez un produit puis « Ajouter ».
                        </p>
                    </div>

                    <div class="mt-3 flex items-center justify-between gap-3 border-t border-dashed border-line pt-3">
                        <span class="text-sm font-bold text-ink">Total à encaisser</span>
                        <span class="text-lg font-bold text-emerald-brand" x-text="format(total())">0 FCFA</span>
                    </div>
                @endif
            </div>

            {{-- Cliente et paiement --}}
            <div class="space-y-4 rounded-card border border-line bg-white p-5">
                <div>
                    <h2 class="font-serif text-lg text-ink">Cliente (facultatif)</h2>
                    <p class="mt-0.5 text-xs text-muted">Pour retrouver la vente plus tard et imprimer un reçu nominatif.</p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.input name="customer_name" label="Nom du client" hint="Vide : « Client magasin »." maxlength="120" />
                    <x-ui.input name="phone" label="Téléphone (facultatif)" maxlength="24" placeholder="01 97 00 00 00" />
                </div>

                <div>
                    <label for="sale-payment" class="form-label">Moyen de paiement <span class="text-[#a4462f]" aria-hidden="true">*</span></label>
                    <select id="sale-payment" name="payment_method" required class="form-input h-11 py-0 text-sm">
                        @foreach ($paymentMethods as $method)
                            <option value="{{ $method->value }}">{{ $method->label() }}</option>
                        @endforeach
                    </select>
                    @if ($paymentMethods === [])
                        <p class="form-error">
                            Aucun moyen de paiement utilisable au comptoir : activez-en un dans les réglages.
                        </p>
                    @endif
                </div>

                <div>
                    <label for="sale-handover" class="form-label">Remise de la marchandise <span class="text-[#a4462f]" aria-hidden="true">*</span></label>
                    <select id="sale-handover" name="handover" required class="form-input h-11 py-0 text-sm">
                        <option value="now" @selected(old('handover', 'now') === 'now')>Remis au client maintenant</option>
                        <option value="deferred_paid" @selected(old('handover') === 'deferred_paid')>Retrait plus tard - déjà payé</option>
                        <option value="deferred_unpaid" @selected(old('handover') === 'deferred_unpaid')>Retrait plus tard - à payer au retrait</option>
                    </select>
                    <p class="mt-1 text-xs text-muted">
                        Pour un retrait différé, notez le nom et le téléphone du client : c'est avec eux que vous vérifiez le reçu
                        avant de remettre la marchandise (puis passez la commande à « Livrée / retirée »).
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <x-ui.button type="submit" x-bind:disabled="lines.length === 0 || {{ $paymentMethods === [] ? 'true' : 'false' }}">
                    <x-icon name="check" class="h-4 w-4" />
                    Encaisser et enregistrer
                </x-ui.button>
                <x-ui.button href="{{ route('admin.orders.index') }}" variant="ghost">
                    Annuler
                </x-ui.button>
                <p class="text-xs text-muted">Le reçu s'imprime ensuite depuis la commande.</p>
            </div>
        </form>
    </div>
@endsection
