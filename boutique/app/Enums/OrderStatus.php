<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Nouvelle = 'nouvelle';
    case Confirmee = 'confirmee';
    case Preparation = 'preparation';
    case Pret = 'pret';
    case Livree = 'livree';
    case Annulee = 'annulee';

    public function label(): string
    {
        return match ($this) {
            self::Nouvelle => 'Nouvelle',
            self::Confirmee => 'Confirmée',
            self::Preparation => 'En préparation',
            self::Pret => 'Prête / en livraison',
            self::Livree => 'Livrée / retirée',
            self::Annulee => 'Annulée',
        };
    }

    /**
     * Explication courte d'un statut, affichée sur la page de suivi de commande.
     */
    public function explanation(): string
    {
        return match ($this) {
            self::Nouvelle => 'Votre commande est enregistrée ; le magasin la vérifie avant de la confirmer.',
            self::Confirmee => 'Le magasin a confirmé votre commande. Elle va être préparée.',
            self::Preparation => 'Vos articles sont en cours de préparation.',
            self::Pret => 'Commande prête : elle est en cours d\'acheminement ou vous attend au magasin pour le retrait.',
            self::Livree => 'Commande remise : livrée à votre adresse ou retirée au magasin.',
            self::Annulee => 'Commande annulée. Contactez le magasin sur WhatsApp pour toute question.',
        };
    }

    /**
     * Classes Tailwind du badge de statut.
     */
    public function badgeClass(): string
    {
        return match ($this) {
            self::Nouvelle => 'bg-gold-soft text-[#7a6114]',
            self::Confirmee => 'bg-[#e3ecf6] text-[#2f5d8a]',
            self::Preparation => 'bg-[#efe9da] text-[#6b5a1e]',
            self::Pret => 'bg-[#e0f0ff] text-[#1f5f99]',
            self::Livree => 'bg-[#e2f3ec] text-emerald-brand',
            self::Annulee => 'bg-[#f6e7e4] text-[#a4462f]',
        };
    }

    /**
     * Transitions autorisées (cahier des charges §18).
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Nouvelle => [self::Confirmee, self::Annulee],
            self::Confirmee => [self::Preparation, self::Annulee],
            self::Preparation => [self::Pret, self::Annulee],
            self::Pret => [self::Livree],
            self::Livree, self::Annulee => [],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }

    /**
     * Annuler une commande remet le stock réservé.
     */
    public function cancelsStock(): bool
    {
        return $this === self::Annulee;
    }
}
