/* ==========================================================================
   HB FITNESS — Accessible Expandable Navigation Drawer
   ========================================================================== */
document.addEventListener('DOMContentLoaded', () => {
    const openBtn = document.getElementById('hbDrawerOpenBtn');
    const closeBtn = document.getElementById('hbDrawerCloseBtn');
    const drawer = document.getElementById('hbNavDrawer');
    const backdrop = document.getElementById('hbDrawerBackdrop');

    if (!openBtn || !drawer || !backdrop) {
        return;
    }

    let isOpen = false;
    let lastFocused = null;
    let closeTimer = null;

    const getFocusable = () =>
        Array.from(
            drawer.querySelectorAll(
                'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
            )
        ).filter((el) => el.offsetParent !== null);

    function openDrawer() {
        if (isOpen) return;
        isOpen = true;
        if (closeTimer) {
            window.clearTimeout(closeTimer);
            closeTimer = null;
        }
        lastFocused = document.activeElement;
        drawer.hidden = false;
        backdrop.hidden = false;
        // Force reflow so CSS transition runs smoothly
        void drawer.offsetWidth;
        drawer.classList.add('is-open');
        backdrop.classList.add('is-open');
        document.body.classList.add('hb-drawer-open');
        openBtn.setAttribute('aria-expanded', 'true');

        window.requestAnimationFrame(() => {
            if (closeBtn) {
                closeBtn.focus();
            } else {
                const focusable = getFocusable();
                if (focusable.length > 0) focusable[0].focus();
            }
        });
    }

    function closeDrawer(restoreFocus = true) {
        if (!isOpen) return;
        isOpen = false;
        drawer.classList.remove('is-open');
        backdrop.classList.remove('is-open');
        document.body.classList.remove('hb-drawer-open');
        openBtn.setAttribute('aria-expanded', 'false');

        closeTimer = window.setTimeout(() => {
            if (!isOpen) {
                drawer.hidden = true;
                backdrop.hidden = true;
            }
        }, 260);

        if (restoreFocus && lastFocused instanceof HTMLElement) {
            lastFocused.focus();
        } else if (restoreFocus) {
            openBtn.focus();
        }
    }

    openBtn.addEventListener('click', () => {
        if (isOpen) {
            closeDrawer(true);
        } else {
            openDrawer();
        }
    });

    if (closeBtn) {
        closeBtn.addEventListener('click', () => closeDrawer(true));
    }

    backdrop.addEventListener('click', () => closeDrawer(true));

    // Close drawer when selecting a navigation link
    drawer.addEventListener('click', (event) => {
        const link = event.target instanceof Element ? event.target.closest('a[href]') : null;
        if (link) {
            closeDrawer(false);
        }
    });

    // Keyboard: Escape to close & Tab focus trap inside drawer
    document.addEventListener('keydown', (event) => {
        if (!isOpen) return;
        if (event.key === 'Escape') {
            event.preventDefault();
            closeDrawer(true);
            return;
        }
        if (event.key === 'Tab') {
            const focusable = getFocusable();
            if (focusable.length === 0) return;
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });
});
