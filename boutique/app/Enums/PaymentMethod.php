<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case MtnMomo = 'mtn_momo';
    case CeltisMoney = 'celtis_money';
    case Paypal = 'paypal';
    case CashOnDelivery = 'cash_on_delivery';
    case InStore = 'in_store';

    public function label(): string
    {
        return match ($this) {
            self::MtnMomo => 'MTN MoMo',
            self::CeltisMoney => 'Celtis Money',
            self::Paypal => 'PayPal',
            self::CashOnDelivery => 'À la livraison',
            self::InStore => 'En magasin',
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::MtnMomo, self::CeltisMoney => 'Après la commande, confirmez sur WhatsApp : le magasin vous donne son numéro pour payer, puis marque votre paiement « Reçu ».',
            self::Paypal => 'Après la commande, le magasin vous explique sur WhatsApp comment payer par PayPal, puis marque votre paiement « Reçu ».',
            self::CashOnDelivery => 'Vous réglez en espèces à la réception du colis.',
            self::InStore => 'Vous réglez au magasin quand vous venez chercher votre colis.',
        };
    }

    /**
     * Le paiement « en magasin » n'est proposé que pour un retrait.
     */
    public function requiresPickup(): bool
    {
        return $this === self::InStore;
    }

    public function requiresDelivery(): bool
    {
        return $this === self::CashOnDelivery;
    }

    /**
     * Paiement hors ligne en V1 : c'est l'admin qui le marque « reçu ».
     */
    public function isOffline(): bool
    {
        return true;
    }
}
