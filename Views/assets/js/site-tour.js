document.addEventListener('DOMContentLoaded', () => {
    const config = document.querySelector('[data-site-tour]');
    if (!config) return;

    const passkeyPrompt = document.querySelector('[data-passkey-onboarding]');
    if (passkeyPrompt && window.bootstrap?.Modal) {
        const waitForPasskeyPrompt = () => {
            passkeyPrompt.addEventListener('hidden.bs.modal', () => initializeSiteTour(config), { once: true });
        };

        if (passkeyPrompt.classList.contains('show')) {
            waitForPasskeyPrompt();
        } else {
            passkeyPrompt.addEventListener('show.bs.modal', waitForPasskeyPrompt, { once: true });
        }
        return;
    }

    initializeSiteTour(config);
});

function initializeSiteTour(config) {

    let rawSteps;
    try {
        rawSteps = JSON.parse(config.dataset.tourSteps || '[]');
    } catch (error) {
        console.error('Unable to read the website tour configuration.', error);
        return;
    }

    const storageKey = `hbfit-tour-${config.dataset.tourUserId}-${config.dataset.tourRole}`;
    try {
        if (window.localStorage.getItem(storageKey) === 'completed') return;
    } catch (error) {
        console.error('Unable to check website tour progress in local storage.', error);
        return;
    }

    const steps = rawSteps
        .filter((step) => step && typeof step.selector === 'string')
        .map((step) => ({ ...step, target: document.querySelector(step.selector) }))
        .filter((step) => step.target);
    if (!steps.length) return;

    const isMobile = window.matchMedia('(max-width: 991.98px)').matches;
    const navbar = document.querySelector('#foNavMenu');
    const sidebar = document.querySelector('#boSidebar');
    const openedNavbar = Boolean(isMobile && navbar && !navbar.classList.contains('show'));
    const openedSidebar = Boolean(isMobile && sidebar && !sidebar.classList.contains('open'));
    const sidebarDetailsState = new Map(
        Array.from(document.querySelectorAll('#boSidebar details'), (details) => [details, details.open])
    );
    const previousFocus = document.activeElement;

    if (openedNavbar) {
        window.bootstrap?.Collapse.getOrCreateInstance(navbar, { toggle: false }).show();
    }
    if (openedSidebar) sidebar.classList.add('open');

    const spotlight = document.createElement('div');
    spotlight.className = 'hb-tour-spotlight';
    spotlight.setAttribute('aria-hidden', 'true');

    const dialog = document.createElement('section');
    dialog.className = 'hb-tour-dialog';
    dialog.setAttribute('role', 'dialog');
    dialog.setAttribute('aria-modal', 'true');
    dialog.setAttribute('aria-label', config.dataset.tourTitle || 'Website tour');

    const heading = document.createElement('h2');
    heading.className = 'hb-tour-title';
    const progress = document.createElement('p');
    progress.className = 'hb-tour-progress';
    progress.setAttribute('aria-live', 'polite');
    const description = document.createElement('p');
    description.className = 'hb-tour-description';
    description.id = 'hb-tour-description';
    dialog.setAttribute('aria-describedby', description.id);
    const footer = document.createElement('div');
    footer.className = 'hb-tour-footer';
    const skipButton = createButton(config.dataset.tourSkip, 'hb-tour-skip');
    const controls = document.createElement('div');
    controls.className = 'hb-tour-controls';
    const backButton = createButton(config.dataset.tourBack, 'hb-tour-back');
    const nextButton = createButton(config.dataset.tourNext, 'hb-tour-next');

    controls.append(backButton, nextButton);
    footer.append(skipButton, controls);
    dialog.append(heading, progress, description, footer);
    document.body.append(spotlight, dialog);

    let index = 0;
    let isClosed = false;
    const activeTarget = () => steps[index].target;

    function positionTour() {
        const rect = activeTarget().getBoundingClientRect();
        const padding = 6;
        spotlight.style.left = `${Math.max(0, rect.left - padding)}px`;
        spotlight.style.top = `${Math.max(0, rect.top - padding)}px`;
        spotlight.style.width = `${rect.width + padding * 2}px`;
        spotlight.style.height = `${rect.height + padding * 2}px`;

        const panel = dialog.getBoundingClientRect();
        const margin = 16;
        const left = Math.max(margin, Math.min(
            rect.left + rect.width / 2 - panel.width / 2,
            window.innerWidth - panel.width - margin
        ));
        const below = rect.bottom + margin;
        const top = below + panel.height <= window.innerHeight - margin
            ? below
            : Math.max(margin, rect.top - panel.height - margin);
        dialog.style.left = `${left}px`;
        dialog.style.top = `${Math.min(top, Math.max(margin, window.innerHeight - panel.height - margin))}px`;
    }

    function showStep() {
        const step = steps[index];
        const detailsGroup = step.target.closest('details');
        if (detailsGroup) detailsGroup.open = true;
        heading.textContent = step.title;
        description.textContent = step.description;
        progress.textContent = `${config.dataset.tourStep || 'Step'} ${index + 1} ${config.dataset.tourOf || 'of'} ${steps.length}`;
        backButton.disabled = index === 0;
        nextButton.textContent = index === steps.length - 1
            ? (config.dataset.tourFinish || 'Finish')
            : (config.dataset.tourNext || 'Next');
        step.target.scrollIntoView({ block: 'nearest', inline: 'nearest', behavior: 'smooth' });
        window.requestAnimationFrame(positionTour);
    }

    function closeTour(completed) {
        if (isClosed) return;
        isClosed = true;
        if (completed) {
            try {
                window.localStorage.setItem(storageKey, 'completed');
            } catch (error) {
                console.error('Unable to save website tour progress in local storage.', error);
            }
        }
        window.removeEventListener('resize', positionTour);
        window.removeEventListener('scroll', positionTour, true);
        document.removeEventListener('keydown', onKeyDown);
        document.removeEventListener('click', blockBackgroundClick, true);
        activeTarget().classList.remove('hb-tour-highlight');
        spotlight.remove();
        dialog.remove();

        if (openedNavbar && navbar) {
            window.bootstrap?.Collapse.getOrCreateInstance(navbar, { toggle: false }).hide();
        }
        if (openedSidebar && sidebar) sidebar.classList.remove('open');
        sidebarDetailsState.forEach((wasOpen, details) => {
            details.open = wasOpen;
        });
        if (previousFocus instanceof HTMLElement && previousFocus.isConnected) previousFocus.focus();
    }

    function moveToStep(nextIndex) {
        activeTarget().classList.remove('hb-tour-highlight');
        index = nextIndex;
        activeTarget().classList.add('hb-tour-highlight');
        showStep();
    }

    function onKeyDown(event) {
        if (isClosed) return;
        if (event.key === 'Escape') {
            closeTour(true);
        } else if (event.key === 'ArrowRight' && index < steps.length - 1) {
            moveToStep(index + 1);
        } else if (event.key === 'ArrowLeft' && index > 0) {
            moveToStep(index - 1);
        } else if (event.key === 'Tab') {
            const enabledButtons = Array.from(dialog.querySelectorAll('button:not(:disabled)'));
            const firstButton = enabledButtons[0];
            const lastButton = enabledButtons[enabledButtons.length - 1];
            if (event.shiftKey && (document.activeElement === firstButton || !dialog.contains(document.activeElement))) {
                event.preventDefault();
                lastButton.focus();
            } else if (!event.shiftKey && (document.activeElement === lastButton || !dialog.contains(document.activeElement))) {
                event.preventDefault();
                firstButton.focus();
            }
        }
    }

    function blockBackgroundClick(event) {
        if (dialog.contains(event.target)) return;
        event.preventDefault();
        event.stopImmediatePropagation();
    }

    skipButton.addEventListener('click', () => closeTour(true));
    backButton.addEventListener('click', () => {
        if (index > 0) moveToStep(index - 1);
    });
    nextButton.addEventListener('click', () => {
        if (index === steps.length - 1) {
            closeTour(true);
        } else {
            moveToStep(index + 1);
        }
    });
    window.addEventListener('resize', positionTour);
    window.addEventListener('scroll', positionTour, true);
    document.addEventListener('keydown', onKeyDown);
    document.addEventListener('click', blockBackgroundClick, true);

    function startTour() {
        activeTarget().classList.add('hb-tour-highlight');
        showStep();
        skipButton.focus();
    }

    window.setTimeout(startTour, openedNavbar || openedSidebar ? 350 : 0);
}

function createButton(label, className) {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = className;
    button.textContent = label || '';
    return button;
}
