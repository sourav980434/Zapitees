import './bootstrap';
import Alpine from 'alpinejs';

window.Alpine = Alpine;

/**
 * Shared Zapitees Storefront Store: Cart + Wishlist backed by Laravel Session APIs,
 * global bottom toast (3.2s), announcement bar & smooth badge syncing.
 */
window.ZapiteesStore = {
    cartCount: 0,
    wishlistIds: [],
    toastTimer: null,

    init(initialCartCount = 0, initialWishlist = []) {
        this.cartCount = Number(initialCartCount || 0);
        this.wishlistIds = Array.isArray(initialWishlist) ? initialWishlist.map(Number) : [];
        this.syncBadges();
    },

    csrf() {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    },

    async addToCart(payload, btnEl = null) {
        if (btnEl) {
            btnEl.classList.add('opacity-60', 'scale-95');
            setTimeout(() => btnEl.classList.remove('opacity-60', 'scale-95'), 280);
        }

        const res = await fetch('/api/cart/add', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': this.csrf(),
            },
            body: JSON.stringify(payload),
        });

        const data = await res.json();
        if (!res.ok || !data.ok) {
            this.showToast(data.message || 'Unable to add item to cart', false);
            return false;
        }

        this.cartCount = Number(data.total_qty || 0);
        this.syncBadges();
        this.showToast(data.message || 'Added to cart', true);
        return true;
    },

    async toggleWishlist(productId, btnEl = null) {
        const res = await fetch('/api/wishlist/toggle', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': this.csrf(),
            },
            body: JSON.stringify({ product_id: Number(productId) }),
        });

        const data = await res.json();
        if (!res.ok || !data.ok) return;

        this.wishlistIds = Array.isArray(data.wishlist_ids) ? data.wishlist_ids.map(Number) : [];
        this.syncBadges();
        if (btnEl) {
            const active = this.wishlistIds.includes(Number(productId));
            btnEl.dataset.active = active ? '1' : '0';
        }
        this.showToast(data.added ? 'Saved to wishlist' : 'Removed from wishlist', false);
    },

    isWishlisted(productId) {
        return this.wishlistIds.includes(Number(productId));
    },

    syncBadges() {
        document.querySelectorAll('[data-cart-badge]').forEach((el) => {
            el.textContent = String(this.cartCount);
            el.classList.toggle('hidden', this.cartCount <= 0);
        });
        document.querySelectorAll('[data-wishlist-badge]').forEach((el) => {
            const c = this.wishlistIds.length;
            el.textContent = String(c);
            el.classList.toggle('hidden', c <= 0);
        });
        document.querySelectorAll('[data-wishlist-btn]').forEach((btn) => {
            const id = Number(btn.getAttribute('data-product-id'));
            const active = this.isWishlisted(id);
            const icon = btn.querySelector('.material-symbols-outlined');
            if (icon) {
                icon.style.fontVariationSettings = active ? "'FILL' 1" : "'FILL' 0";
                icon.classList.toggle('text-[#FF0000]', active);
            }
        });
    },

    showToast(message, showCartLink = true) {
        const toast = document.getElementById('global-cart-toast');
        if (!toast) return;
        const msgEl = toast.querySelector('[data-toast-msg]');
        const linkEl = toast.querySelector('[data-toast-link]');
        if (msgEl) msgEl.textContent = message;
        if (linkEl) linkEl.classList.toggle('hidden', !showCartLink);

        toast.classList.remove('is-hidden');
        toast.classList.add('is-visible');
        clearTimeout(this.toastTimer);
        this.toastTimer = setTimeout(() => {
            toast.classList.remove('is-visible');
            toast.classList.add('is-hidden');
        }, 3200);
    },
};

Alpine.start();
