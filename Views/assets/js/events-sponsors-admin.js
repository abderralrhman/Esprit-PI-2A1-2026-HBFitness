/* Views/assets/js/events-sponsors-admin.js — Extracted from Events & Sponsors Backoffice Views */

/* CSP-safe image fallback handler (replaces inline onerror attributes) */
document.addEventListener('error', function (e) {
    var img = e.target;
    if (img && img.tagName === 'IMG' && img.getAttribute('data-fallback-next') === '1') {
        img.hidden = true;
        if (img.nextElementSibling) {
            img.nextElementSibling.hidden = false;
        }
    }
}, true);

/* === Views/Backoffice/events/index.php === */
(function () {

    const grid = document.getElementById('eccGrid');

    if (!grid) return;


    const search = document.getElementById('eccSearch');

    const sponsorFilter = document.getElementById('eccSponsorFilter');

    const sort = document.getElementById('eccSort');

    const results = document.getElementById('eccResults');

    const noResults = document.getElementById('eccNoResults');


    const cards = Array.from(
        grid.querySelectorAll('[data-ecc-card]')
    );


    const filterButtons = Array.from(
        document.querySelectorAll('[data-ecc-filter]')
    );


    const gridButton = document.getElementById('eccGridView');

    const listButton = document.getElementById('eccListView');


    let activeFilter = 'all';

    let activeView = 'grid';



    /*
    |--------------------------------------------------------------------------
    | SEARCH AND FILTER
    |--------------------------------------------------------------------------
    */

    function updateEvents() {

        const query = search.value
            .trim()
            .toLocaleLowerCase();

        const selectedSponsor = sponsorFilter.value;

        let visibleCount = 0;


        cards.forEach(function (card) {

            const matchesSearch =
                card.dataset.search.includes(query);


            const matchesSponsor =
                selectedSponsor === 'all'
                || (
                    selectedSponsor === 'none'
                    && card.dataset.sponsor === ''
                )
                || card.dataset.sponsor === selectedSponsor;


            const matchesStatus =
                activeFilter === 'all'
                || (
                    activeFilter === 'upcoming'
                    && card.dataset.status === 'upcoming'
                )
                || (
                    activeFilter === 'started'
                    && card.dataset.status === 'started'
                )
                || (
                    activeFilter === 'full'
                    && card.dataset.full === '1'
                );


            const visible =
                matchesSearch
                && matchesSponsor
                && matchesStatus;


            card.hidden = !visible;

            if (visible) {
                visibleCount++;
            }

        });


        results.textContent =
            'Showing ' + visibleCount +
            ' of ' + cards.length + ' events';


        noResults.hidden = visibleCount !== 0;

    }


    search.addEventListener(
        'input',
        updateEvents
    );


    sponsorFilter.addEventListener(
        'change',
        updateEvents
    );



    /*
    |--------------------------------------------------------------------------
    | STATUS FILTER BUTTONS
    |--------------------------------------------------------------------------
    */

    filterButtons.forEach(function (button) {

        button.addEventListener('click', function () {

            activeFilter = button.dataset.eccFilter;


            filterButtons.forEach(function (item) {

                const active = item === button;

                item.classList.toggle('active', active);

                item.setAttribute(
                    'aria-pressed',
                    String(active)
                );

            });


            updateEvents();

        });

    });



    /*
    |--------------------------------------------------------------------------
    | SORT EVENTS
    |--------------------------------------------------------------------------
    */

    sort.addEventListener('change', function () {

        const mode = sort.value;


        cards.sort(function (a, b) {

            const dateA = Number(a.dataset.start);

            const dateB = Number(b.dataset.start);


            if (mode === 'date-asc') {
                return dateA - dateB;
            }

            if (mode === 'date-desc') {
                return dateB - dateA;
            }

            if (mode === 'registrations') {
                return Number(b.dataset.registrations)
                    - Number(a.dataset.registrations);
            }

            if (mode === 'capacity') {
                return Number(b.dataset.capacity)
                    - Number(a.dataset.capacity);
            }

            if (mode === 'fill') {
                return Number(b.dataset.fill)
                    - Number(a.dataset.fill);
            }

            return 0;

        });


        cards.forEach(function (card) {
            grid.appendChild(card);
        });


        updateEvents();

    });



    /*
    |--------------------------------------------------------------------------
    | GRID / LIST VIEW
    |--------------------------------------------------------------------------
    */

    function setView(view) {

        activeView = view;

        const list = view === 'list';

        grid.classList.toggle('list-view', list);

        gridButton.classList.toggle('active', !list);

        listButton.classList.toggle('active', list);


        gridButton.setAttribute(
            'aria-pressed',
            String(!list)
        );

        listButton.setAttribute(
            'aria-pressed',
            String(list)
        );

    }


    gridButton.addEventListener('click', function () {
        setView('grid');
    });


    listButton.addEventListener('click', function () {
        setView('list');
    });



    /*
    |--------------------------------------------------------------------------
    | LIVE EVENT COUNTDOWN
    |--------------------------------------------------------------------------
    */

    function updateCountdowns() {

        const now = Math.floor(Date.now() / 1000);


        document.querySelectorAll(
            '[data-ecc-countdown]'
        ).forEach(function (element) {

            const timestamp = Number(
                element.dataset.start
            );


            if (!timestamp) return;


            if (timestamp <= now) {

                element.classList.add('started');

                element.innerHTML =
                    '<span class="ecc-countdown-icon">◷</span>' +
                    '<span><strong>Event has started</strong></span>';

                return;
            }


            const difference = timestamp - now;

            const days = Math.floor(
                difference / 86400
            );

            const hours = Math.floor(
                (difference % 86400) / 3600
            );

            const minutes = Math.floor(
                (difference % 3600) / 60
            );

            const seconds = difference % 60;


            let text = '';


            if (days > 0) {

                text = days + 'd '
                    + String(hours).padStart(2,'0')
                    + 'h '
                    + String(minutes).padStart(2,'0')
                    + 'm';

            } else if (hours > 0) {

                text = hours + 'h '
                    + String(minutes).padStart(2,'0')
                    + 'm '
                    + String(seconds).padStart(2,'0')
                    + 's';

            } else {

                text = minutes + 'm '
                    + String(seconds).padStart(2,'0')
                    + 's';

            }


            element.innerHTML =
                '<span class="ecc-countdown-icon">◷</span>' +
                '<span>Starts in <strong>' +
                text +
                '</strong></span>';

        });

    }


    updateCountdowns();

    window.setInterval(
        updateCountdowns,
        1000
    );


    updateEvents();

})();

/* === Views/Backoffice/sponsors/form.php === */
(function () {

    const input = document.getElementById('sponsorLogoInput');

    const preview = document.getElementById('sponsorLogoPreview');

    const placeholder = document.getElementById('sponsorLogoPlaceholder');

    const removeButton = document.getElementById('removeSponsorLogoButton');

    const dropzone = document.getElementById('sponsorLogoDropzone');

    const status = document.getElementById('sponsorLogoStatus');

    const logoPath = document.getElementById('sponsorLogoPath');

    const removeFlag = document.getElementById('removeSponsorLogo');


    if (
        !input ||
        !preview ||
        !placeholder ||
        !removeButton ||
        !dropzone
    ) {
        return;
    }


    let currentPreviewUrl = null;


    function showImage(file) {

        if (!file) {
            return;
        }

        const allowedTypes = [
            'image/png',
            'image/jpeg',
            'image/webp'
        ];

        if (!allowedTypes.includes(file.type)) {

            status.textContent = 'Please select a PNG, JPG or WEBP image.';

            input.value = '';

            return;
        }

        if (file.size <= 0 || file.size > 3 * 1024 * 1024) {

            status.textContent = 'The image must not exceed 3 MB.';

            input.value = '';

            return;
        }


        if (currentPreviewUrl) {
            URL.revokeObjectURL(currentPreviewUrl);
        }


        currentPreviewUrl = URL.createObjectURL(file);

        preview.src = currentPreviewUrl;

        preview.hidden = false;

        placeholder.hidden = true;

        removeButton.hidden = false;

        removeFlag.value = '0';

        status.textContent = file.name + ' selected.';

    }


    input.addEventListener('change', function () {

        const file = input.files[0];

        showImage(file);

    });


    removeButton.addEventListener('click', function () {

        input.value = '';

        logoPath.value = '';

        removeFlag.value = '1';

        preview.removeAttribute('src');

        preview.hidden = true;

        placeholder.hidden = false;

        removeButton.hidden = true;

        status.textContent = 'Logo will be removed when you save.';

        if (currentPreviewUrl) {

            URL.revokeObjectURL(currentPreviewUrl);

            currentPreviewUrl = null;

        }

    });


    // Drag and drop support.

    dropzone.addEventListener('dragover', function (event) {

        event.preventDefault();

        dropzone.classList.add('is-dragging');

    });


    dropzone.addEventListener('dragleave', function () {

        dropzone.classList.remove('is-dragging');

    });


    dropzone.addEventListener('drop', function (event) {

        event.preventDefault();

        dropzone.classList.remove('is-dragging');

        const file = event.dataTransfer.files[0];

        if (!file) {
            return;
        }

        try {

            const transfer = new DataTransfer();

            transfer.items.add(file);

            input.files = transfer.files;

            showImage(file);

        } catch (error) {

            status.textContent = 'Please use the image selection button.';

        }

    });


    window.addEventListener('beforeunload', function () {

        if (currentPreviewUrl) {
            URL.revokeObjectURL(currentPreviewUrl);
        }

    });

})();

