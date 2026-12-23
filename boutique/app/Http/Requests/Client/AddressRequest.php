<?php

namespace App\Http\Requests\Client;

use App\Support\Format;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if (filled($this->input('phone'))) {
            $this->merge([
                'phone' => Format::normalizePhone((string) $this->input('phone')) ?? trim((string) $this->input('phone')),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:50'],
            'street' => ['required', 'string', 'max:255'],
            'landmark' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'zone_id' => ['nullable', 'integer', Rule::exists('zones', 'id')->where('is_active', true)],
            'phone' => ['nullable', 'string', 'max:30'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'label.required' => 'Donnez un nom à cette adresse (ex. : Maison, Bureau).',
            'label.max' => 'Le nom de l\'adresse ne doit pas dépasser 50 caractères.',
            'street.required' => 'Indiquez le quartier et la rue.',
            'street.max' => 'L\'adresse ne doit pas dépasser 255 caractères.',
            'zone_id.exists' => 'Cette zone de livraison n\'est plus disponible.',
        ];
    }

    /**
     * @return array{label: string, street: string, landmark: ?string, city: ?string, zone_id: ?int, phone: ?string}
     */
    public function addressData(): array
    {
        $validated = $this->validated();

        return [
            'label' => trim($validated['label']),
            'street' => trim($validated['street']),
            'landmark' => filled($validated['landmark'] ?? null) ? trim((string) $validated['landmark']) : null,
            'city' => filled($validated['city'] ?? null) ? trim((string) $validated['city']) : null,
            'zone_id' => filled($validated['zone_id'] ?? null) ? (int) $validated['zone_id'] : null,
            'phone' => filled($validated['phone'] ?? null) ? trim((string) $validated['phone']) : null,
        ];
    }
}
