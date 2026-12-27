import Alpine from 'alpinejs';

// Le masquage initial de [data-reveal] n'est activé que lorsque le script est
// réellement chargé : si le bundle échoue ou tarde, tout le contenu reste visible.
document.documentElement.classList.add('js');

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

/**
 * Vente au comptoir (admin) : articles ajoutés, quantités plafonnées au stock, total en direct.
 * Les lignes sont envoyées via des champs cachés (items[i][product_id], items[i][qty]).
 */
Alpine.data('counterSale', (products) => ({
    products,
    selected: products.length ? String(products[0].id) : '',
    qty: 1,
    lines: [],

    get selectedProduct() {
        return this.products.find((product) => String(product.id) === String(this.selected)) ?? null;
    },

    get maxQty() {
        if (!this.selectedProduct) {
            return 1;
        }

        return Math.max(0, this.selectedProduct.stock - this.lineQty(this.selectedProduct.id));
    },

    lineQty(id) {
        const line = this.lines.find((item) => String(item.id) === String(id));

        return line ? line.qty : 0;
    },

    add() {
        const product = this.selectedProduct;

        if (!product) {
            return;
        }

        let qty = Math.max(1, parseInt(this.qty, 10) || 1);
        const existing = this.lines.find((line) => String(line.id) === String(product.id));
        const already = existing ? existing.qty : 0;
        qty = Math.min(qty, Math.max(0, product.stock - already));

        if (qty <= 0) {
            return;
        }

        if (existing) {
            existing.qty += qty;
        } else {
            this.lines.push({
                id: product.id,
                name: product.name,
                price: product.price,
                stock: product.stock,
                unit: product.unit,
                qty,
            });
        }

        this.qty = 1;
    },

    remove(index) {
        this.lines.splice(index, 1);
    },

    inc(index) {
        const line = this.lines[index];

        if (line.qty < line.stock) {
            line.qty++;
        }
    },

    dec(index) {
        const line = this.lines[index];

        if (line.qty > 1) {
            line.qty--;
        } else {
            this.remove(index);
        }
    },

    total() {
        return this.lines.reduce((sum, line) => sum + line.price * line.qty, 0);
    },

    format(amount) {
        return new Intl.NumberFormat('fr-FR').format(amount).replace(/[\u202f\u00a0]/g, ' ') + ' FCFA';
    },
}));

/**
 * Filet de sécurité : rend visibles tous les blocs encore masqués par [data-reveal].
 */
function revealAll() {
    document.querySelectorAll('[data-reveal]:not(.is-visible)').forEach((item) => item.classList.add('is-visible'));
}

/**
 * Apparition progressive des blocs marqués « data-reveal » au défilement.
 * Sans JavaScript (ou si les animations sont réduites), les blocs restent visibles.
 */
function initReveal() {
    try {
        const items = document.querySelectorAll('[data-reveal]');

        if (!items.length) {
            return;
        }

        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        if (reduceMotion || !('IntersectionObserver' in window)) {
            revealAll();

            return;
        }

        const observer = new IntersectionObserver(
            (entries, obs) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        obs.unobserve(entry.target);
                    }
                });
            },
            { rootMargin: '0px 0px -6% 0px', threshold: 0.05 }
        );

        items.forEach((item) => observer.observe(item));

        // Filet de sécurité : si l'observateur ne s'est jamais déclenché, tout réapparaît.
        window.setTimeout(revealAll, 6000);
    } catch {
        revealAll();
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initReveal);
} else {
    initReveal();
}

Alpine.start();
