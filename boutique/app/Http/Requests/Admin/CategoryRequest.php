<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('manage-categories') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var \App\Models\Category|null $category */
        $category = $this->route('category');

        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('categories', 'name')->ignore($category?->id)],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_visible' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Le nom du rayon est obligatoire.',
            'name.unique' => 'Un rayon porte déjà ce nom.',
            'name.max' => 'Le nom ne doit pas dépasser 100 caractères.',
            'sort_order.integer' => "L'ordre d'affichage doit être un nombre entier.",
            'image.image' => "Le fichier envoyé n'est pas une image valide.",
            'image.mimes' => "L'image doit être au format JPG, PNG ou WebP.",
            'image.max' => "L'image ne doit pas dépasser 2 Mo.",
        ];
    }

    /**
     * @return array{name: string, sort_order: int, is_visible: bool}
     */
    public function categoryData(): array
    {
        $validated = $this->validated();

        return [
            'name' => $validated['name'],
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_visible' => $this->boolean('is_visible'),
        ];
    }
}
