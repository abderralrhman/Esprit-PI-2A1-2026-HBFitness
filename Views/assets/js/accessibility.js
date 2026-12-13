/**
 * Views/assets/js/accessibility.js
 * Persistent client-side Accessibility Settings (respects prefers-reduced-motion).
 */
(function () {
    'use strict';
    const STORAGE_KEY = 'hb_fitness_a11y_v1';
    const DEFAULTS = {
        textSize: 'normal',
        highContrast: false,
        reducedMotion: window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches,
        extraSpacing: false,
        strongFocus: false,
    };

    function loadPrefs() {
        try {
            const raw = window.localStorage.getItem(STORAGE_KEY);
            if (!raw) return { ...DEFAULTS };
            return { ...DEFAULTS, ...JSON.parse(raw) };
        } catch (e) {
            return { ...DEFAULTS };
        }
    }

    function savePrefs(prefs) {
        try {
            window.localStorage.setItem(STORAGE_KEY, JSON.stringify(prefs));
        } catch (e) { /* ignore storage quota errors */ }
    }

    function applyPrefs(prefs) {
        const root = document.documentElement;
        root.classList.remove('hb-a11y-text-large', 'hb-a11y-text-xlarge');
        if (prefs.textSize === 'large') root.classList.add('hb-a11y-text-large');
        if (prefs.textSize === 'xlarge') root.classList.add('hb-a11y-text-xlarge');
        root.classList.toggle('hb-a11y-high-contrast', Boolean(prefs.highContrast));
        root.classList.toggle('hb-a11y-reduced-motion', Boolean(prefs.reducedMotion));
        root.classList.toggle('hb-a11y-extra-spacing', Boolean(prefs.extraSpacing));
        root.classList.toggle('hb-a11y-strong-focus', Boolean(prefs.strongFocus));
    }

    const current = loadPrefs();
    applyPrefs(current);

    document.addEventListener('DOMContentLoaded', () => {
        const t = (text) => (window.HBFitnessI18n && window.HBFitnessI18n[text]) || text;
        const textSel = document.getElementById('a11y-text-size');
        const hcChk   = document.getElementById('a11y-high-contrast');
        const rmChk   = document.getElementById('a11y-reduced-motion');
        const spChk   = document.getElementById('a11y-extra-spacing');
        const sfChk   = document.getElementById('a11y-strong-focus');
        const resetBt = document.getElementById('a11y-reset-btn');
        const tourBt  = document.getElementById('hb-replay-tour-btn');
        const status  = document.getElementById('a11y-status');

        if (textSel) textSel.value = current.textSize;
        if (hcChk) hcChk.checked = Boolean(current.highContrast);
        if (rmChk) rmChk.checked = Boolean(current.reducedMotion);
        if (spChk) spChk.checked = Boolean(current.extraSpacing);
        if (sfChk) sfChk.checked = Boolean(current.strongFocus);

        function update() {
            const next = {
                textSize: textSel ? textSel.value : current.textSize,
                highContrast: hcChk ? hcChk.checked : current.highContrast,
                reducedMotion: rmChk ? rmChk.checked : current.reducedMotion,
                extraSpacing: spChk ? spChk.checked : current.extraSpacing,
                strongFocus: sfChk ? sfChk.checked : current.strongFocus,
            };
            savePrefs(next);
            applyPrefs(next);
            if (status) status.textContent = t('Accessibility preferences saved.');
        }

        [textSel, hcChk, rmChk, spChk, sfChk].forEach((el) => {
            if (el) el.addEventListener('change', update);
        });

        if (resetBt) {
            resetBt.addEventListener('click', () => {
                const fresh = { ...DEFAULTS, reducedMotion: false };
                savePrefs(fresh);
                applyPrefs(fresh);
                if (textSel) textSel.value = fresh.textSize;
                if (hcChk) hcChk.checked = false;
                if (rmChk) rmChk.checked = false;
                if (spChk) spChk.checked = false;
                if (sfChk) sfChk.checked = false;
                if (status) status.textContent = t('Accessibility preferences reset to defaults.');
            });
        }

        if (tourBt) {
            tourBt.addEventListener('click', () => {
                try {
                    Object.keys(window.localStorage).forEach((k) => {
                        if (k.toLowerCase().includes('tour')) window.localStorage.removeItem(k);
                    });
                } catch (e) {}
                window.location.href = 'index.php?action=home&tour=1';
            });
        }
    });
})();
