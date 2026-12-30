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
    mode: config.mode ?? 'pickup',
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

/**
 * Ajout rapide au panier sans rechargement (bouton « + » des cartes et
 * bouton de la fiche) : requête silencieuse, compteur et confirmation
 * mis à jour sur place, comme sur les grandes boutiques. Sans JavaScript
 * (ou en cas d'échec réseau), le formulaire classique reste utilisé.
 */
function showQuickAddToast(message, type = 'success') {
    const styles = {
        success: ['#0F6B5C', '#e2f3ec'],
        warning: ['#8a6d1d', '#fdf3d3'],
        error: ['#a4462f', '#f6e7e4'],
        info: ['#2f5d8a', '#e3ecf6'],
    };
    const [color, bg] = styles[type] ?? styles.success;
    const toast = document.createElement('div');
    toast.setAttribute('role', type === 'error' ? 'alert' : 'status');
    toast.style.cssText = `position:fixed;left:50%;transform:translateX(-50%);bottom:96px;z-index:80;max-width:min(92vw,420px);background:${bg};color:${color};border:1px solid ${color};border-radius:12px;padding:10px 16px;font-size:14px;font-weight:600;box-shadow:0 10px 30px rgba(15,60,50,.15);text-align:center;`;
    toast.textContent = message;
    document.body.appendChild(toast);
    window.setTimeout(() => toast.remove(), 4500);
}

function updateCartBadges(data) {
    const count = Number(data.cartCount ?? 0);

    document.querySelectorAll('[data-cart-count]').forEach((badge) => {
        badge.textContent = count;
        badge.style.display = count > 0 ? '' : 'none';
    });

    document.querySelectorAll('[data-cart-subtotal]').forEach((element) => {
        element.textContent = data.cartSubtotal ?? '';
    });

    if (count <= 0) {
        return;
    }

    document.querySelectorAll('a[href$="/panier"]').forEach((link) => {
        if (link.querySelector('[data-cart-count]')) {
            return;
        }

        const badge = document.createElement('span');
        badge.dataset.cartCount = '';
        badge.className = 'absolute -top-1.5 -right-2.5 min-w-[18px] rounded-full bg-gold px-1.5 text-center text-xs leading-[18px] font-bold text-[#2b2408]';
        badge.textContent = count;
        (link.querySelector('span.relative') ?? link).appendChild(badge);
    });
}

document.addEventListener('submit', async (event) => {
    const form = event.target.closest?.('form[data-quick-add]');

    if (!form) {
        return;
    }

    event.preventDefault();
    const button = form.querySelector('button[type="submit"]');

    if (button) {
        button.disabled = true;
    }

    try {
        const response = await fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        });
        const data = await response.json().catch(() => null);

        if (!response.ok || !data) {
            form.submit();

            return;
        }

        updateCartBadges(data);
        showQuickAddToast(data.message || 'Ajouté au panier.', data.type || 'success');
    } catch {
        form.submit();
    } finally {
        if (button) {
            button.disabled = false;
        }
    }
});

/**
 * « Voir plus de produits » de la boutique : la page suivante est chargée
 * en arrière-plan et ses cartes sont ajoutées à la grille, sans rechargement
 * (comme sur les grandes boutiques). Sans JavaScript, le bouton reste un
 * lien classique vers la page suivante.
 */
document.addEventListener('click', async (event) => {
    const button = event.target.closest?.('[data-load-more-button]');

    if (!button) {
        return;
    }

    const container = document.querySelector('[data-load-more]');
    const grid = document.getElementById('product-grid');

    if (!container || !grid) {
        return;
    }

    event.preventDefault();
    const originalHtml = button.innerHTML;
    button.disabled = true;
    button.textContent = 'Chargement…';

    try {
        const response = await fetch(button.href, {
            headers: { Accept: 'text/html' },
            credentials: 'same-origin',
        });

        if (!response.ok) {
            throw new Error('Chargement impossible');
        }

        const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
        const nextGrid = doc.getElementById('product-grid');
        const nextButton = doc.querySelector('[data-load-more-button]');

        if (!nextGrid) {
            window.location.href = button.href;

            return;
        }

        [...nextGrid.children].forEach((child) => grid.appendChild(document.importNode(child, true)));

        const fetchedCount = doc.querySelector('[data-load-more-count]')?.textContent ?? '';
        const total = fetchedCount.match(/sur\s+(\d+)/)?.[1];
        const countElement = container.querySelector('[data-load-more-count]');

        if (countElement && total) {
            countElement.textContent = `${grid.querySelectorAll(':scope > article').length} sur ${total} produits`;
        }

        if (nextButton) {
            button.href = nextButton.href;
            window.history.pushState({}, '', nextButton.href);
            button.innerHTML = originalHtml;
        } else {
            container.remove();

            return;
        }
    } catch {
        window.location.href = button.href;

        return;
    } finally {
        if (document.body.contains(button)) {
            button.disabled = false;

            if (button.innerHTML === 'Chargement…') {
                button.innerHTML = originalHtml;
            }
        }
    }
});

Alpine.start();
