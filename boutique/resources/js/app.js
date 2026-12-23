import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

/**
 * Formulaire de commande — étape 1 (informations).
 * Validation en direct sous chaque champ + récapitulatif et frais de livraison recalculés sans rechargement.
 * La validation serveur reste la référence (les règles miroir sont dans CheckoutController@storeInfo).
 */
Alpine.data('checkoutForm', (config) => ({
    mode: config.mode ?? 'delivery',
    zoneId: config.zoneId ? String(config.zoneId) : '',
    zones: config.zones ?? [],
    threshold: Number(config.threshold ?? 0),
    subtotal: Number(config.subtotal ?? 0),
    touched: {},
    fields: {
        name: config.values?.name ?? '',
        phone: config.values?.phone ?? '',
        email: config.values?.email ?? '',
        address: config.values?.address ?? '',
        landmark: config.values?.landmark ?? '',
        notes: config.values?.notes ?? '',
    },

    touch(field) {
        this.touched[field] = true;
    },

    normalizePhone(raw) {
        let digits = String(raw ?? '').replace(/\D+/g, '');

        if (digits.startsWith('00')) {
            digits = digits.slice(2);
        }

        if ((digits.length === 13 || digits.length === 11) && digits.startsWith('229')) {
            digits = digits.slice(3);
        }

        return digits;
    },

    get phoneDigits() {
        return this.normalizePhone(this.fields.phone);
    },

    get isDelivery() {
        return this.mode === 'delivery';
    },

    get selectedZone() {
        return this.zones.find((zone) => String(zone.id) === String(this.zoneId)) ?? null;
    },

    get freeShipping() {
        return this.subtotal > 0 && (this.threshold === 0 || this.subtotal >= this.threshold);
    },

    get deliveryFee() {
        if (!this.isDelivery || this.freeShipping || !this.selectedZone) {
            return 0;
        }

        return Number(this.selectedZone.fee);
    },

    get total() {
        return this.subtotal + this.deliveryFee;
    },

    get errors() {
        const errors = {};

        if (this.fields.name.trim().length < 3) {
            errors.name = 'Indiquez votre nom complet (3 caractères minimum).';
        }

        const digits = this.phoneDigits;

        if (digits.length < 8 || digits.length > 10) {
            errors.phone = 'Numéro invalide. Exemple : 01 97 00 00 00.';
        }

        const email = this.fields.email.trim();

        if (email !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            errors.email = 'Adresse email invalide.';
        }

        if (this.isDelivery) {
            if (!this.selectedZone) {
                errors.zone_id = 'Choisissez votre zone de livraison.';
            }

            if (this.fields.address.trim().length < 3) {
                errors.address = 'Indiquez votre quartier et votre adresse.';
            }

            if (this.fields.landmark.trim().length < 2) {
                errors.landmark = 'Indiquez un repère pour le livreur.';
            }
        }

        if (this.fields.notes.trim().length > 500) {
            errors.notes = '500 caractères maximum.';
        }

        return errors;
    },

    error(field) {
        return this.touched[field] ? (this.errors[field] ?? '') : '';
    },

    format(amount) {
        return new Intl.NumberFormat('fr-FR').format(amount).replace(/[\u202f\u00a0]/g, ' ') + ' FCFA';
    },
}));

Alpine.start();
