/* Views/assets/js/marketplace-store.js — Frontoffice E06 Gallery & E07 Quantity Checkout */
document.addEventListener('DOMContentLoaded', () => {
    // 1. E06 Equipment Gallery Thumbnail Switcher (mouse + keyboard accessible)
    const mainImg = document.querySelector('[data-gallery-main]');
    const thumbs = Array.from(document.querySelectorAll('[data-gallery-thumb]'));
    if (mainImg && thumbs.length > 0) {
        const activateThumb = (btn) => {
            const src = btn.getAttribute('data-gallery-src');
            if (!src) return;
            mainImg.setAttribute('src', src);
            thumbs.forEach((b) => {
                const isCurrent = b === btn;
                b.classList.toggle('is-active', isCurrent);
                b.setAttribute('aria-pressed', isCurrent ? 'true' : 'false');
            });
        };

        thumbs.forEach((btn, idx) => {
            btn.addEventListener('click', () => activateThumb(btn));
            btn.addEventListener('keydown', (e) => {
                if (e.key === 'ArrowRight' || e.key === 'ArrowDown') {
                    e.preventDefault();
                    const next = thumbs[(idx + 1) % thumbs.length];
                    next.focus();
                    activateThumb(next);
                } else if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') {
                    e.preventDefault();
                    const prev = thumbs[(idx - 1 + thumbs.length) % thumbs.length];
                    prev.focus();
                    activateThumb(prev);
                }
            });
        });
    }

    // 2. E07 Quantity Selector, Informational Total & Custom JS Validation
    const qtyInput = document.querySelector('[data-qty-input]');
    const totalOut = document.querySelector('[data-checkout-total]');
    if (qtyInput && totalOut) {
        const unitPrice = Number(qtyInput.getAttribute('data-unit-price') || '0');
        const maxQty = Math.min(10, Math.max(1, Number(qtyInput.getAttribute('max') || '10')));
        const updateTotal = () => {
            const raw = String(qtyInput.value || '').trim();
            let q = /^\d+$/.test(raw) ? parseInt(raw, 10) : 1;
            if (q < 1) q = 1;
            if (q > maxQty) q = maxQty;
            const totalCents = Math.round(unitPrice * 100) * q;
            totalOut.textContent = '€' + (totalCents / 100).toFixed(2);
        };
        qtyInput.addEventListener('input', updateTotal);
        qtyInput.addEventListener('change', updateTotal);
        updateTotal();

        const checkoutForm = qtyInput.closest('form');
        if (checkoutForm) {
            checkoutForm.addEventListener('submit', (e) => {
                const raw = String(qtyInput.value || '').trim();
                const isWhole = /^\d+$/.test(raw);
                const parsed = isWhole ? parseInt(raw, 10) : NaN;
                let errEl = checkoutForm.querySelector('[data-qty-error]');
                if (!isWhole || !Number.isInteger(parsed) || parsed < 1 || parsed > maxQty) {
                    e.preventDefault();
                    e.stopImmediatePropagation();
                    if (!errEl) {
                        errEl = document.createElement('div');
                        errEl.className = 'hb-field-error text-danger small mt-1';
                        errEl.setAttribute('role', 'alert');
                        errEl.setAttribute('data-qty-error', '1');
                        qtyInput.parentElement?.appendChild(errEl);
                    }
                    const t = (k) => (window.HBFitnessI18n && window.HBFitnessI18n[k]) || k;
                    errEl.textContent = t('Order quantity must be a whole number between 1 and 10.') + ` (max: ${maxQty})`;
                    qtyInput.focus();
                } else if (errEl) {
                    errEl.remove();
                }
            }, true);
        }
    }

    // 3. E06 Client-side Image Upload Pre-Validation (MIME, 5 MB, max 5 files)
    document.querySelectorAll('form[data-market-upload-form]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            const fileInput = form.querySelector('input[type="file"]');
            if (!fileInput || !fileInput.files || fileInput.files.length === 0) return;
            const maxAdd = Number(fileInput.getAttribute('data-max-files') || '5');
            const allowed = ['image/jpeg', 'image/png', 'image/webp'];
            if (fileInput.files.length > maxAdd) {
                e.preventDefault();
                alert(`You can upload at most ${maxAdd} image(s) for this listing.`);
                return;
            }
            for (const f of fileInput.files) {
                if (!allowed.includes(f.type)) {
                    e.preventDefault();
                    alert('Only JPEG, PNG, and WebP images are allowed.');
                    return;
                }
                if (f.size > 5242880) {
                    e.preventDefault();
                    alert('Each image must be 5 MB or smaller.');
                    return;
                }
            }
        });
    });
});
