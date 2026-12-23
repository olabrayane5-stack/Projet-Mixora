<?php

namespace App\Http\Requests\Admin;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('manage-settings') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'store_name' => ['required', 'string', 'max:100'],
            'store_tagline' => ['nullable', 'string', 'max:160'],
            'store_email' => ['nullable', 'email', 'max:150'],
            'store_phone' => ['nullable', 'string', 'max:30'],
            'store_whatsapp' => ['required', 'string', 'regex:/^[0-9]{8,15}$/'],
            'store_address' => ['required', 'string', 'max:255'],
            'store_hours' => ['required', 'string', 'max:100'],
            'free_shipping_threshold' => ['required', 'integer', 'min:0', 'max:10000000'],
            'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:1000'],
            'shop_is_open' => ['nullable', 'boolean'],
            'payment_methods' => ['required', 'array', 'min:1'],
            'payment_methods.*' => ['string', Rule::in(array_column(PaymentMethod::cases(), 'value'))],
            'social_instagram' => ['nullable', 'url', 'max:255'],
            'social_facebook' => ['nullable', 'url', 'max:255'],
            'social_tiktok' => ['nullable', 'url', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'store_name.required' => 'Le nom du magasin est obligatoire.',
            'store_whatsapp.required' => 'Le numéro WhatsApp est obligatoire.',
            'store_whatsapp.regex' => 'Le numéro WhatsApp doit contenir 8 à 15 chiffres, sans espace ni « + » (ex. 22990000000).',
            'store_address.required' => "L'adresse du magasin est obligatoire.",
            'store_hours.required' => "Les horaires d'ouverture sont obligatoires.",
            'free_shipping_threshold.required' => 'Le seuil de livraison offerte est obligatoire.',
            'free_shipping_threshold.integer' => 'Le seuil de livraison offerte doit être un nombre entier (en FCFA).',
            'low_stock_threshold.integer' => 'Le seuil de stock faible doit être un nombre entier.',
            'payment_methods.required' => 'Activez au moins un moyen de paiement.',
            'payment_methods.min' => 'Activez au moins un moyen de paiement.',
            'social_instagram.url' => "Le lien Instagram doit être une adresse complète (https://...).",
            'social_facebook.url' => "Le lien Facebook doit être une adresse complète (https://...).",
            'social_tiktok.url' => "Le lien TikTok doit être une adresse complète (https://...).",
        ];
    }

    /**
     * Valeurs prêtes à être enregistrées dans la table settings.
     *
     * @return array<string, mixed>
     */
    public function settingsData(): array
    {
        $validated = $this->validated();

        return [
            'store_name' => $validated['store_name'],
            'store_tagline' => $validated['store_tagline'] ?? '',
            'store_email' => $validated['store_email'] ?? '',
            'store_phone' => $validated['store_phone'] ?? '',
            'store_whatsapp' => $validated['store_whatsapp'],
            'store_address' => $validated['store_address'],
            'store_hours' => $validated['store_hours'],
            'free_shipping_threshold' => (int) $validated['free_shipping_threshold'],
            'low_stock_threshold' => (int) $validated['low_stock_threshold'],
            'shop_is_open' => $this->boolean('shop_is_open'),
            'payment_methods' => array_values(array_unique($validated['payment_methods'])),
            'social_instagram' => $validated['social_instagram'] ?? '',
            'social_facebook' => $validated['social_facebook'] ?? '',
            'social_tiktok' => $validated['social_tiktok'] ?? '',
        ];
    }
}
