<?php

namespace App\Http\Requests\Admin;

use App\Models\Zone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ZoneRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('manage-zones') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Zone|null $zone */
        $zone = $this->route('zone');

        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('zones', 'name')->ignore($zone?->id)],
            'fee' => ['required', 'integer', 'min:0', 'max:1000000'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Le nom de la zone est obligatoire.',
            'name.unique' => 'Une zone porte déjà ce nom.',
            'name.max' => 'Le nom ne doit pas dépasser 100 caractères.',
            'fee.required' => 'Les frais de livraison sont obligatoires.',
            'fee.integer' => 'Les frais doivent être un nombre entier en FCFA.',
            'fee.min' => 'Les frais ne peuvent pas être négatifs.',
            'fee.max' => 'Les frais sont trop élevés.',
        ];
    }

    /**
     * @return array{name: string, fee: int, is_active: bool}
     */
    public function zoneData(): array
    {
        $validated = $this->validated();

        return [
            'name' => trim($validated['name']),
            'fee' => (int) $validated['fee'],
            'is_active' => $this->boolean('is_active'),
        ];
    }
}
