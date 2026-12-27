'use strict';

document.querySelectorAll('form[data-module4-validate]').forEach((form) => {
    const t = (text) => (window.HBFitnessI18n && window.HBFitnessI18n[text]) || text;
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    const inputs = [...form.querySelectorAll('input:not([type="hidden"]), textarea, select')];

    function validationMessage(input) {
        const value = input.value.trim();
        if (input.required && value === '') {
            return t('Fill in this field.');
        }
        const maxCharacters = Number(input.dataset.maxCharacters || input.getAttribute('maxlength') || 0);
        if (maxCharacters > 0 && [...value].length > maxCharacters) {
            return t('Input exceeds the maximum allowed length.');
        }
        if (input.name === 'description' && new TextEncoder().encode(value).length > 65535) {
            return t('Use at most 65,535 bytes.');
        }
        if (input.name === 'capacity' && (!/^\d{1,10}$/.test(value) || Number(value) < 0 || Number(value) > 4294967295)) {
            return t('Enter a whole number from 0 to 4294967295.');
        }
        if (input.name === 'event_date' && value !== '') {
            if (!/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}/.test(value)) {
                return t('Choose a valid start date and time.');
            }
            if (form.action.includes('admin_create_event') && new Date(value).getTime() <= Date.now()) {
                return t('The event must start in the future.');
            }
        }
        if (input.name === 'website' && value !== '' && !/^https?:\/\//i.test(value)) {
            return t('Enter an HTTP or HTTPS URL.');
        }
        if (input.name === 'contact_email' && value !== '' && !emailRegex.test(value)) {
            return t('Please enter a valid email address.');
        }
        if (input.name === 'logo' && value !== ''
            && !/^Views\/assets\/images\/[A-Za-z0-9][A-Za-z0-9._-]*\.(png|jpe?g|webp|gif|svg)$/i.test(value)) {
            return t('Enter a path to an image under Views/assets/images/.');
        }
        return '';
    }

    function applyError(input, msg) {
        const errEl = document.getElementById(input.id + '-error');
        const hasErr = Boolean(msg);
        if (errEl) {
            errEl.textContent = msg;
            errEl.style.display = hasErr ? 'block' : '';
        }
        input.classList.toggle('is-invalid', hasErr);
        if (hasErr) {
            input.setAttribute('aria-invalid', 'true');
        } else {
            input.removeAttribute('aria-invalid');
        }
        return !hasErr;
    }

    inputs.forEach((input) => {
        const evt = input.tagName === 'SELECT' ? 'change' : 'input';
        input.addEventListener(evt, () => {
            if (input.classList.contains('is-invalid')) {
                applyError(input, validationMessage(input));
            }
        });
    });

    form.setAttribute('novalidate', 'novalidate');
    form.addEventListener('submit', (event) => {
        let firstInvalid = null;
        inputs.forEach((input) => {
            const ok = applyError(input, validationMessage(input));
            if (!ok && !firstInvalid) firstInvalid = input;
        });
        if (firstInvalid) {
            event.preventDefault();
            firstInvalid.focus();
            return;
        }
        if (form.dataset.hbSubmitting === '1') {
            event.preventDefault();
            return;
        }
        form.dataset.hbSubmitting = '1';
        form.querySelectorAll('button[type="submit"]').forEach((b) => { b.disabled = true; });
    });
});

const eventsExplorer = document.querySelector('[data-events-explorer]');

if (eventsExplorer) {
    const eventCards = [...eventsExplorer.querySelectorAll('[data-event-card]')];
    const filterButtons = [...eventsExplorer.querySelectorAll('[data-event-filter]')];
    const searchInput = eventsExplorer.querySelector('[data-event-search]');
    const visibleCount = eventsExplorer.querySelector('[data-events-visible-count]');
    const emptyState = eventsExplorer.querySelector('[data-events-empty]');
    let activeFilter = 'all';

    function updateEvents() {
        const query = searchInput.value.trim().toLocaleLowerCase();
        let visible = 0;

        eventCards.forEach((card) => {
            const matchesFilter = activeFilter === 'all' || card.dataset.eventState === activeFilter;
            const matchesSearch = card.dataset.eventSearch.toLocaleLowerCase().includes(query);
            const showCard = matchesFilter && matchesSearch;

            card.hidden = !showCard;
            if (showCard) {
                visible += 1;
            }
        });

        visibleCount.textContent = String(visible);
        if (emptyState) {
            emptyState.hidden = visible > 0;
        }
    }

    filterButtons.forEach((button) => {
        button.addEventListener('click', () => {
            activeFilter = button.dataset.eventFilter;
            filterButtons.forEach((filterButton) => {
                const isActive = filterButton === button;
                filterButton.classList.toggle('is-active', isActive);
                filterButton.setAttribute('aria-pressed', String(isActive));
            });
            updateEvents();
        });
    });

    searchInput.addEventListener('input', updateEvents);
}
