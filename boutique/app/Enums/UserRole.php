<?php

namespace App\Enums;

enum UserRole: string
{
    case Client = 'client';
    case Proprietaire = 'proprietaire';
    case Gestionnaire = 'gestionnaire';
    case Lecteur = 'lecteur';

    public function label(): string
    {
        return match ($this) {
            self::Client => 'Cliente',
            self::Proprietaire => 'Propriétaire',
            self::Gestionnaire => 'Gestionnaire boutique',
            self::Lecteur => 'Lecteur',
        };
    }

    /**
     * Un compte d'administration est tout compte qui n'est pas une simple cliente.
     */
    public function isAdmin(): bool
    {
        return $this !== self::Client;
    }

    /**
     * Permissions par rôle (cahier des charges §20).
     */
    public function can(string $ability): bool
    {
        return match ($ability) {
            'view-orders' => $this->isAdmin(),
            'manage-categories',
            'manage-products',
            'manage-orders',
            'manage-zones',
            'view-customers',
            'export' => $this === self::Proprietaire || $this === self::Gestionnaire,
            'manage-settings',
            'manage-admins' => $this === self::Proprietaire,
            default => false,
        };
    }

    /**
     * @return list<self>
     */
    public static function admins(): array
    {
        return [self::Proprietaire, self::Gestionnaire, self::Lecteur];
    }
}
