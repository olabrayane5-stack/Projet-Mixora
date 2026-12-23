<?php

namespace App\Http\Requests\Admin;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('manage-products') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Product|null $product */
        $product = $this->route('product');

        return [
            'name' => ['required', 'string', 'max:120'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'slug' => [
                'nullable',
                'string',
                'max:140',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('products', 'slug')->ignore($product?->id),
            ],
            'price' => ['required', 'integer', 'min:0', 'max:99999999'],
            'old_price' => ['nullable', 'integer', 'min:0', 'max:99999999', 'gt:price'],
            'stock' => ['required', 'integer', 'min:0', 'max:999999'],
            'unit' => ['required', 'string', 'max:30'],
            'description' => ['nullable', 'string', 'max:5000'],
            'is_visible' => ['nullable', 'boolean'],
            'is_new' => ['nullable', 'boolean'],
            'images' => ['nullable', 'array', 'max:5'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Le nom du produit est obligatoire.',
            'name.max' => 'Le nom ne doit pas dépasser 120 caractères.',
            'category_id.required' => 'Choisissez le rayon du produit.',
            'category_id.exists' => 'Ce rayon n\'existe pas.',
            'slug.regex' => 'Le slug ne peut contenir que des lettres minuscules, chiffres et tirets (ex. : creme-eclat-visage).',
            'slug.unique' => 'Un produit utilise déjà ce slug.',
            'slug.max' => 'Le slug ne doit pas dépasser 140 caractères.',
            'price.required' => 'Le prix est obligatoire.',
            'price.integer' => 'Le prix doit être un nombre entier en FCFA.',
            'price.min' => 'Le prix ne peut pas être négatif.',
            'old_price.integer' => 'L\'ancien prix doit être un nombre entier en FCFA.',
            'old_price.min' => 'L\'ancien prix ne peut pas être négatif.',
            'old_price.gt' => 'L\'ancien prix (prix barré) doit être supérieur au prix actuel.',
            'stock.required' => 'Le stock est obligatoire.',
            'stock.integer' => 'Le stock doit être un nombre entier.',
            'stock.min' => 'Le stock ne peut pas être négatif.',
            'unit.required' => 'L\'unité est obligatoire (ex. : pièce, flacon, paquet).',
            'unit.max' => 'L\'unité ne doit pas dépasser 30 caractères.',
            'description.max' => 'La description ne doit pas dépasser 5 000 caractères.',
            'images.max' => 'Vous pouvez envoyer 5 photos maximum.',
            'images.*.image' => 'Chaque fichier doit être une image.',
            'images.*.mimes' => 'Les photos doivent être au format JPG, PNG ou WebP.',
            'images.*.max' => 'Chaque photo ne doit pas dépasser 2 Mo.',
        ];
    }

    /**
     * Données produit validées (sans les images ni le slug).
     *
     * @return array{name: string, category_id: int, price: int, old_price: ?int, stock: int, unit: string, description: ?string, is_visible: bool, is_new: bool}
     */
    public function productData(): array
    {
        $validated = $this->validated();
        $description = trim((string) ($validated['description'] ?? ''));

        return [
            'name' => trim($validated['name']),
            'category_id' => (int) $validated['category_id'],
            'price' => (int) $validated['price'],
            'old_price' => filled($validated['old_price'] ?? null) ? (int) $validated['old_price'] : null,
            'stock' => (int) $validated['stock'],
            'unit' => trim($validated['unit']),
            'description' => $description !== '' ? $description : null,
            'is_visible' => $this->boolean('is_visible'),
            'is_new' => $this->boolean('is_new'),
        ];
    }

    /**
     * Identifiants d'images à supprimer (nettoyés côté contrôleur).
     *
     * @return list<int>
     */
    public function removeImageIds(): array
    {
        return array_values(array_map('intval', $this->input('remove_images', [])));
    }
}
