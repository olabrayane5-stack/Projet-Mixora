<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AdminUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('manage-admins') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User|null $adminUser */
        $adminUser = $this->route('adminUser');
        $isEdit = $adminUser instanceof User;

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($adminUser?->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in([
                UserRole::Proprietaire->value,
                UserRole::Gestionnaire->value,
                UserRole::Lecteur->value,
            ])],
            'is_active' => ['nullable', 'boolean'],
            'password' => $isEdit
                ? ['nullable', 'string', 'confirmed', Password::defaults()]
                : ['required', 'string', 'confirmed', Password::defaults()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Le nom est obligatoire.',
            'name.max' => 'Le nom ne doit pas dépasser 120 caractères.',
            'email.required' => 'L\'adresse email est obligatoire.',
            'email.email' => 'L\'adresse email est invalide.',
            'email.unique' => 'Un compte utilise déjà cette adresse email.',
            'role.required' => 'Choisissez un rôle.',
            'role.in' => 'Ce rôle n\'est pas valide.',
            'password.required' => 'Le mot de passe initial est obligatoire.',
            'password.confirmed' => 'La confirmation ne correspond pas au mot de passe.',
        ];
    }

    /**
     * @return array{name: string, email: string, phone: ?string, role: string, is_active: bool}
     */
    public function userData(): array
    {
        $validated = $this->validated();

        return [
            'name' => trim($validated['name']),
            'email' => mb_strtolower(trim($validated['email'])),
            'phone' => filled($validated['phone'] ?? null) ? trim((string) $validated['phone']) : null,
            'role' => $validated['role'],
            'is_active' => $this->boolean('is_active'),
        ];
    }
}
