{{-- Champs d'une adresse : $address (modèle ou null) et $zones --}}
<div class="grid gap-4 sm:grid-cols-2">
    <x-ui.input name="label" label="Nom de l'adresse" :value="$address?->label" placeholder="Maison, Bureau…" maxlength="50" required />
    <x-ui.input name="phone" label="Téléphone (facultatif)" :value="$address?->phone" maxlength="24" />
</div>

<x-ui.input name="street" label="Quartier, rue, numéro" :value="$address?->street" maxlength="255" required />

<div class="grid gap-4 sm:grid-cols-2">
    <x-ui.input name="landmark" label="Repère (facultatif)" :value="$address?->landmark" maxlength="255" placeholder="En face de la pharmacie…" />
    <x-ui.input name="city" label="Ville (facultatif)" :value="$address?->city" maxlength="100" />
</div>

<div>
    <label for="field-zone_id" class="form-label">Zone de livraison (facultatif)</label>
    <select id="field-zone_id" name="zone_id" class="form-input h-11 py-0 text-base sm:text-sm">
        <option value="">Choisir une zone…</option>
        @foreach ($zones as $zone)
            <option value="{{ $zone->id }}" @selected((int) old('zone_id', $address?->zone_id) === $zone->id)>
                {{ $zone->name }} - {{ \App\Support\Format::fcfa($zone->fee) }}
            </option>
        @endforeach
    </select>
    @error('zone_id')
        <p class="form-error">{{ $message }}</p>
    @enderror
</div>
