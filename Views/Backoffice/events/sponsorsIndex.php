<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| HB FITNESS — SPONSOR INTELLIGENCE CENTER
|--------------------------------------------------------------------------
| Premium sponsor management dashboard.
| Includes:
| - Live statistics
| - Sponsor cards
| - Search and filters
| - Sorting
| - Registration performance
| - QR poster actions
| - Interactive sponsored events modal
|--------------------------------------------------------------------------
*/

$escape = static fn(string $value): string => htmlspecialchars(
    $value,
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);

$formatDate = static function (string $value): string {
    if ($value === '') {
        return '—';
    }

    try {
        return (new DateTimeImmutable(
            $value,
            new DateTimeZone('Africa/Tunis')
        ))->format('d M Y · H:i');
    } catch (Throwable $error) {
        return $value;
    }
};

/*
|--------------------------------------------------------------------------
| GLOBAL STATISTICS
|--------------------------------------------------------------------------
*/

$totalSponsors = count($sponsors);
$totalEvents = 0;
$totalRegistrations = 0;
$totalCapacity = 0;
$sponsorsWithEvents = 0;
$eventModalData = [];

foreach ($sponsors as $entry) {

    $sponsor = $entry['sponsor'];
    $events = $entry['events'] ?? [];

    $preparedEvents = [];

    if ($events !== []) {
        $sponsorsWithEvents++;
    }

    foreach ($events as $event) {

        $registrations = max(
            0,
            (int) ($event['registrationsCount'] ?? 0)
        );

        $capacity = max(
            0,
            (int) ($event['capacity'] ?? 0)
        );

        $percentage = $capacity > 0
            ? min(
                100,
                (int) round(($registrations / $capacity) * 100)
            )
            : 0;

        $totalEvents++;
        $totalRegistrations += $registrations;
        $totalCapacity += $capacity;

        $preparedEvents[] = [
            'id' => (int) $event['id'],
            'title' => (string) $event['title'],
            'location' => (string) $event['location'],
            'eventDate' => $formatDate(
                (string) $event['event_date']
            ),
            'registrations' => $registrations,
            'capacity' => $capacity,
            'percentage' => $percentage,
        ];
    }

    $eventModalData[(string) $sponsor->getId()] = [
        'name' => $sponsor->getName(),
        'events' => $preparedEvents,
    ];
}

$overallCapacityUsage = $totalCapacity > 0
    ? min(
        100,
        (int) round(($totalRegistrations / $totalCapacity) * 100)
    )
    : 0;

ob_start();

?>

<link rel="stylesheet" href="Views/assets/css/events-sponsors-admin.css?v=2">


<!-- =======================================================
     SPONSOR INTELLIGENCE CENTER
======================================================= -->

<div class="sic">

    <!-- HERO -->

    <section class="sic-hero">

        <div class="sic-hero-copy">

            <div class="sic-eyebrow">
                <span class="sic-eyebrow-dot"></span>
                HB FITNESS · PARTNER NETWORK
            </div>

            <h1>Sponsor Intelligence Center</h1>

            <p>
                Manage partnerships, monitor event engagement
                and grow your sponsor network.
            </p>

        </div>

        <div class="sic-hero-actions">

            <a
                href="index.php?action=admin_create_sponsor"
                class="sic-primary-action"
            >
                <span aria-hidden="true">＋</span>
                Add New Sponsor
            </a>

        </div>

    </section>


    <!-- KPI CARDS -->

    <section class="sic-stats">

        <article class="sic-stat">

            <div class="sic-stat-top">

                <span class="sic-stat-label">
                    Total Sponsors
                </span>

                <span class="sic-stat-icon" aria-hidden="true">
                    ♙
                </span>

            </div>

            <div class="sic-stat-value">
                <?= $totalSponsors ?>
            </div>

            <div class="sic-stat-description">
                Partners in your network
            </div>

        </article>


        <article class="sic-stat">

            <div class="sic-stat-top">

                <span class="sic-stat-label">
                    Sponsored Events
                </span>

                <span class="sic-stat-icon" aria-hidden="true">
                    ◎
                </span>

            </div>

            <div class="sic-stat-value">
                <?= $totalEvents ?>
            </div>

            <div class="sic-stat-description">
                Events linked to sponsors
            </div>

        </article>


        <article class="sic-stat">

            <div class="sic-stat-top">

                <span class="sic-stat-label">
                    Total Registrations
                </span>

                <span class="sic-stat-icon" aria-hidden="true">
                    ↗
                </span>

            </div>

            <div class="sic-stat-value">
                <?= number_format($totalRegistrations) ?>
            </div>

            <div class="sic-stat-description">
                Across sponsored events
            </div>

        </article>


        <article class="sic-stat">

            <div class="sic-stat-top">

                <span class="sic-stat-label">
                    Sponsors with Events
                </span>

                <span class="sic-stat-icon" aria-hidden="true">
                    ✓
                </span>

            </div>

            <div class="sic-stat-value">
                <?= $sponsorsWithEvents ?>
            </div>

            <div class="sic-stat-description">
                Partners linked to at least one event
            </div>

        </article>

    </section>


    <!-- NETWORK OVERVIEW -->

    <section class="sic-overview">

        <div class="sic-overview-info">

            <h3>Network Registration Overview</h3>

            <p>
                Total registrations compared with combined event capacity.
            </p>

        </div>

        <div class="sic-overview-progress">

            <div class="sic-overview-progress-heading">

                <span>
                    Overall capacity usage
                </span>

                <strong>
                    <?= $overallCapacityUsage ?>%
                </strong>

            </div>

            <div class="sic-progress-track">

                <div
                    class="sic-progress-fill"
                 data-hb-width="<?= $overallCapacityUsage ?>"></div>

            </div>

        </div>

    </section>


    <!-- SPONSOR TOOLBAR -->

    <section class="sic-toolbar">

        <div>

            <div class="sic-toolbar-title">
                Sponsor Directory
            </div>

            <div class="sic-toolbar-subtitle">
                Search, filter and manage your partners.
            </div>

        </div>


        <div class="sic-toolbar-controls">

            <div class="sic-search-wrap">

                <span class="sic-search-icon" aria-hidden="true">
                    ⌕
                </span>

                <input
                    type="search"
                    class="sic-search"
                    id="sicSearch"
                    placeholder="Search sponsors..."
                    aria-label="Search sponsors"
                >

            </div>


            <select
                class="sic-select"
                id="sicSort"
                aria-label="Sort sponsors"
            >

                <option value="name">
                    Name A–Z
                </option>

                <option value="events">
                    Most Events
                </option>

                <option value="registrations">
                    Most Registrations
                </option>

                <option value="utilization">
                    Highest Utilization
                </option>

            </select>

            <div class="sic-view-toggle" role="group" aria-label="Sponsor display layout">
                <button type="button" class="sic-view-button is-active" data-sic-view="grid" aria-pressed="true">
                    ▦ Grid
                </button>
                <button type="button" class="sic-view-button" data-sic-view="list" aria-pressed="false">
                    ☰ List
                </button>
            </div>

        </div>

    </section>


    <!-- FILTERS -->

    <div class="sic-filter-row">

        <button
            type="button"
            class="sic-filter is-active"
            data-sic-filter="all"
            aria-pressed="true"
        >
            All Sponsors
            <span class="sic-filter-count">
                <?= $totalSponsors ?>
            </span>
        </button>


        <button
            type="button"
            class="sic-filter"
            data-sic-filter="linked"
            aria-pressed="false"
        >
            With Events
        </button>


        <button
            type="button"
            class="sic-filter"
            data-sic-filter="unlinked"
            aria-pressed="false"
        >
            Without Events
        </button>

        <button
            type="button"
            class="sic-filter"
            data-sic-filter="highutil"
            aria-pressed="false"
            title="Sponsors with 75% or higher registration capacity usage"
        >
            High Utilization · 75%+
        </button>

    </div>


    <!-- RESULTS COUNT -->

    <div
        class="sic-toolbar-subtitle mb-3"
        id="sicResults"
        aria-live="polite"
    >
        Showing <?= $totalSponsors ?> sponsors
    </div>


    <!-- SPONSOR CARDS -->

    <?php if ($sponsors === []): ?>

        <div class="sic-empty">

            <div class="sic-empty-icon">
                ♙
            </div>

            <h3>No sponsors yet</h3>

            <p>
                Add your first partner to start building
                your HB FITNESS sponsor network.
            </p>

            <a
                href="index.php?action=admin_create_sponsor"
                class="sic-primary-action mt-3"
            >
                Add First Sponsor
            </a>

        </div>

    <?php else: ?>

        <section
            class="sic-grid"
            id="sicGrid"
        >

            <?php foreach ($sponsors as $entry): ?>

                <?php

                $sponsor = $entry['sponsor'];
                $events = $entry['events'] ?? [];

                $sponsorId = $sponsor->getId();

                $name = $sponsor->getName();
                $email = $sponsor->getContactEmail() ?? '';
                $website = $sponsor->getWebsite() ?? '';

                $logo = trim((string) ($sponsor->getLogo() ?? ''));

                $eventCount = count($events);
                $registrationCount = 0;
                $capacityTotal = 0;

                foreach ($events as $event) {

                    $registrationCount += max(
                        0,
                        (int) ($event['registrationsCount'] ?? 0)
                    );

                    $capacityTotal += max(
                        0,
                        (int) ($event['capacity'] ?? 0)
                    );
                }

                $utilization = $capacityTotal > 0
                    ? min(
                        100,
                        (int) round(
                            ($registrationCount / $capacityTotal) * 100
                        )
                    )
                    : 0;

                $initials = mb_strtoupper(
                    mb_substr(trim($name), 0, 2, 'UTF-8'),
                    'UTF-8'
                );

                $logoScheme = strtolower(
                    (string) parse_url($logo, PHP_URL_SCHEME)
                );

                $localLogo = (bool) preg_match(
                    '~\A(?:Views/assets/images/[A-Za-z0-9][A-Za-z0-9._-]*\.(?:png|jpe?g|webp|gif|svg)|(?:Views/assets/)?uploads/sponsors/[a-f0-9]{32}\.(?:png|jpg|webp))\z~i',
                    $logo
                );

                $remoteLogo = filter_var(
                    $logo,
                    FILTER_VALIDATE_URL
                ) !== false
                && in_array(
                    $logoScheme,
                    ['http', 'https'],
                    true
                );

                $logoAllowed = $localLogo || $remoteLogo;

                $searchValue = mb_strtolower(
                    $name . ' ' . $email . ' ' . $website,
                    'UTF-8'
                );

                ?>

                <article
                    class="sic-card"
                    data-sic-card
                    data-name="<?= $escape(mb_strtolower($name, 'UTF-8')) ?>"
                    data-search="<?= $escape($searchValue) ?>"
                    data-events="<?= $eventCount ?>"
                    data-registrations="<?= $registrationCount ?>"
                    data-utilization="<?= $utilization ?>"
                    data-linked="<?= $eventCount > 0 ? '1' : '0' ?>"
                >

                    <div class="sic-card-main">

                        <!-- IDENTITY -->

                        <div class="sic-identity">

                            <div class="sic-logo">

                                <?php if ($logoAllowed): ?>

                                    <img
                                        src="<?= $escape($logo) ?>"
                                        alt="<?= $escape($name) ?> logo"
                                        loading="lazy"
                                        data-fallback-next="1"
                                    >

                                <?php endif; ?>

                                <span <?= $logoAllowed ? 'hidden' : '' ?>>
                                    <?= $escape($initials) ?>
                                </span>

                            </div>


                            <div class="sic-identity-info">

                                <h3>
                                    <?= $escape($name) ?>
                                </h3>

                                <div class="sic-email">

                                    <?= $escape(
                                        $email !== ''
                                            ? $email
                                            : 'No contact email'
                                    ) ?>

                                </div>

                                <?php if (
                                    $website !== ''
                                    && filter_var($website, FILTER_VALIDATE_URL)
                                    && in_array(
                                        strtolower((string) parse_url($website, PHP_URL_SCHEME)),
                                        ['http', 'https'],
                                        true
                                    )
                                ): ?>

                                    <a
                                        class="sic-website"
                                        href="<?= $escape($website) ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        ↗ Visit website
                                    </a>

                                <?php endif; ?>

                            </div>


                            <span class="sic-status <?= $eventCount === 0 ? 'no-events' : '' ?>">

                                <span class="sic-status-dot"></span>

                                <?= $eventCount > 0
                                    ? 'PARTNER'
                                    : 'UNLINKED'
                                ?>

                            </span>

                        </div>


                        <!-- SPONSOR METRICS -->

                        <div class="sic-metrics">

                            <div class="sic-metric">

                                <div class="sic-metric-label">
                                    SPONSORED EVENTS
                                </div>

                                <div class="sic-metric-value">
                                    <?= $eventCount ?>
                                </div>

                                <div class="sic-metric-caption">
                                    Linked events
                                </div>

                            </div>


                            <div class="sic-metric">

                                <div class="sic-metric-label">
                                    REGISTRATIONS
                                </div>

                                <div class="sic-metric-value">
                                    <?= number_format($registrationCount) ?>
                                </div>

                                <div class="sic-metric-caption">
                                    Total sign-ups
                                </div>

                            </div>


                            <div class="sic-metric">

                                <div class="sic-metric-label">
                                    EVENT CAPACITY
                                </div>

                                <div class="sic-metric-value">
                                    <?= number_format($capacityTotal) ?>
                                </div>

                                <div class="sic-metric-caption">
                                    Combined capacity
                                </div>

                            </div>

                        </div>


                        <!-- CAPACITY PERFORMANCE -->

                        <div class="sic-performance">

                            <div class="sic-performance-heading">

                                <span>
                                    Registration capacity usage
                                </span>

                                <strong>
                                    <?= $utilization ?>%
                                </strong>

                            </div>

                            <div
                                class="sic-performance-track"
                                role="progressbar"
                                aria-valuemin="0"
                                aria-valuemax="100"
                                aria-valuenow="<?= $utilization ?>"
                                aria-label="Registration capacity usage"
                            >

                                <div
                                    class="sic-performance-fill"
                                 data-hb-width="<?= $utilization ?>"></div>

                            </div>

                        </div>

                    </div>


                    <!-- CARD ACTIONS -->

                    <footer class="sic-card-footer">

                        <button
                            type="button"
                            class="sic-action primary"
                            data-open-sponsor-events
                            data-sponsor-id="<?= $sponsorId ?>"
                            aria-haspopup="dialog"
                            aria-controls="sponsorEventsModal"
                        >
                            ◈ Events
                        </button>


                        <a
                            class="sic-action"
                            href="index.php?action=admin_sponsor_qr&amp;id=<?= $sponsorId ?>"
                        >
                            ▦ QR Poster
                        </a>


                        <a
                            class="sic-action"
                            href="index.php?action=admin_update_sponsor&amp;id=<?= $sponsorId ?>"
                        >
                            ✎ Edit
                        </a>


                        <details class="sic-card-menu">

                            <summary
                                class="sic-action more"
                                aria-label="More sponsor actions"
                            >
                                ⋯
                            </summary>

                            <div class="sic-menu-panel">

                                <?php if ($eventCount === 0): ?>

                                    <form
                                        method="post"
                                        action="index.php?action=admin_delete_sponsor&amp;id=<?= $sponsorId ?>"
                                        data-sic-delete-form
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= $escape($csrfToken) ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="sic-delete"
                                        >
                                            Delete Sponsor
                                        </button>

                                    </form>

                                <?php else: ?>

                                    <p class="sic-delete-note">
                                        This sponsor has linked events.
                                        Unlink the events before deleting.
                                    </p>

                                <?php endif; ?>

                            </div>

                        </details>

                    </footer>

                </article>

            <?php endforeach; ?>

        </section>


        <!-- NO SEARCH RESULTS -->

        <div class="sic-empty mt-3" id="sicNoResults" hidden>

            <div class="sic-empty-icon">
                ⌕
            </div>

            <h3>No matching sponsors</h3>

            <p>
                Try another search term or change your filters.
            </p>

        </div>

    <?php endif; ?>

</div>


<!-- =======================================================
     INTERACTIVE EVENTS MODAL
======================================================= -->

<div
    class="sponsor-modal-overlay"
    id="sponsorEventsModal"
    hidden
>

    <section
        class="sponsor-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="sponsorModalTitle"
        aria-describedby="sponsorModalDescription"
        tabindex="-1"
    >

        <header class="sponsor-modal-header">

            <div>

                <div class="sponsor-modal-eyebrow">
                    HB FITNESS · PARTNER OVERVIEW
                </div>

                <h2 id="sponsorModalTitle">
                    Sponsor Events
                </h2>

                <p id="sponsorModalDescription">
                    Explore events sponsored by this partner.
                </p>

            </div>

            <button
                type="button"
                class="sponsor-modal-close"
                id="closeSponsorModal"
                aria-label="Close dialog"
            >
                &times;
            </button>

        </header>


        <div class="sponsor-modal-layout">

            <!-- SIDEBAR -->

            <aside class="sponsor-modal-sidebar">

                <div class="sponsor-modal-section-title">
                    Sponsored Events
                </div>

                <div
                    class="sponsor-modal-events-list"
                    id="sponsorModalEventsList"
                ></div>

            </aside>


            <!-- EVENT DETAILS -->

            <section
                class="sponsor-modal-details"
                id="sponsorModalDetails"
                aria-live="polite"
            >

                <div
                    class="sponsor-modal-empty"
                    id="sponsorModalEmpty"
                >

                    <div class="sponsor-modal-empty-icon">
                        ★
                    </div>

                    <h3 class="h5">
                        Select an event
                    </h3>

                    <p class="small mb-0">
                        Choose an event from the list to explore its details.
                    </p>

                </div>


                <div id="sponsorEventDetails" hidden>

                    <span class="sponsor-event-status">
                        ● SPONSORED EVENT
                    </span>

                    <h3
                        class="sponsor-event-detail-title"
                        id="sponsorEventTitle"
                    ></h3>


                    <div class="sponsor-event-info-grid">

                        <div class="sponsor-event-info-card">

                            <div class="sponsor-event-info-label">
                                Event Date
                            </div>

                            <div
                                class="sponsor-event-info-value"
                                id="sponsorEventDate"
                            ></div>

                        </div>


                        <div class="sponsor-event-info-card">

                            <div class="sponsor-event-info-label">
                                Location
                            </div>

                            <div
                                class="sponsor-event-info-value"
                                id="sponsorEventLocation"
                            ></div>

                        </div>

                    </div>


                    <div class="sponsor-event-stats">

                        <div class="sponsor-event-stats-header">

                            <div>

                                <div class="sponsor-event-stats-label">
                                    Registered Participants
                                </div>

                                <div class="sponsor-event-stats-number">

                                    <span id="sponsorEventRegistrations">
                                        0
                                    </span>

                                    <span>
                                        / <span id="sponsorEventCapacity">0</span>
                                    </span>

                                </div>

                            </div>

                            <div class="sponsor-event-status">
                                REGISTRATION
                            </div>

                        </div>


                        <div
                            class="sponsor-event-progress"
                            role="progressbar"
                            aria-label="Event registration capacity"
                            aria-valuemin="0"
                            aria-valuemax="100"
                            aria-valuenow="0"
                            id="sponsorEventProgress"
                        >

                            <div
                                class="sponsor-event-progress-bar"
                                id="sponsorEventProgressBar"
                            ></div>

                        </div>


                        <div class="sponsor-event-progress-footer">

                            <span>
                                Capacity reached
                            </span>

                            <strong
                                class="sponsor-event-progress-percentage"
                                id="sponsorEventPercentage"
                            >
                                0%
                            </strong>

                        </div>

                    </div>

                </div>

            </section>

        </div>


        <footer class="sponsor-modal-footer">

            <p>
                HB FITNESS · TRAIN SMART. REUSE MORE.
            </p>

            <button
                type="button"
                id="closeSponsorModalFooter"
            >
                Close
            </button>

        </footer>

    </section>

</div>


<!-- =======================================================
     DASHBOARD INTERACTIONS
======================================================= -->

<script nonce="<?= htmlspecialchars(function_exists('hb_csp_nonce') ? hb_csp_nonce() : '', ENT_QUOTES, 'UTF-8') ?>">
(function () {

    const grid = document.getElementById('sicGrid');

    const search = document.getElementById('sicSearch');

    const sort = document.getElementById('sicSort');

    const results = document.getElementById('sicResults');

    const empty = document.getElementById('sicNoResults');

    const filters = Array.from(
        document.querySelectorAll('[data-sic-filter]')
    );

    if (grid) {

        const cards = Array.from(
            grid.querySelectorAll('[data-sic-card]')
        );

        let activeFilter = 'all';


        function updateCards() {

            const query = search.value
                .trim()
                .toLocaleLowerCase();

            let visible = 0;

            cards.forEach(function (card) {

                const matchesSearch =
                    card.dataset.search.includes(query);

                const linked = card.dataset.linked === '1';

                const utilization = Number(card.dataset.utilization) || 0;

                const matchesFilter =
                    activeFilter === 'all'
                    || (
                        activeFilter === 'linked'
                        && linked
                    )
                    || (
                        activeFilter === 'unlinked'
                        && !linked
                    )
                    || (
                        activeFilter === 'highutil'
                        && linked
                        && utilization >= 75
                    );

                const show = matchesSearch && matchesFilter;

                card.hidden = !show;

                if (show) visible++;

            });


            results.textContent =
                'Showing ' + visible +
                ' of ' + cards.length + ' sponsors';

            empty.hidden = visible !== 0;

        }


        search.addEventListener('input', updateCards);


        filters.forEach(function (button) {

            button.addEventListener('click', function () {

                activeFilter = button.dataset.sicFilter;

                filters.forEach(function (item) {

                    const active = item === button;

                    item.classList.toggle('is-active', active);

                    item.setAttribute(
                        'aria-pressed',
                        String(active)
                    );

                });

                updateCards();

            });

        });


        const viewButtons = Array.from(
            document.querySelectorAll('[data-sic-view]')
        );

        viewButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                const isList = button.dataset.sicView === 'list';

                grid.classList.toggle('is-list', isList);

                viewButtons.forEach(function (item) {
                    const active = item === button;
                    item.classList.toggle('is-active', active);
                    item.setAttribute('aria-pressed', String(active));
                });
            });
        });


        sort.addEventListener('change', function () {

            const mode = sort.value;

            cards.sort(function (a, b) {

                if (mode === 'events') {
                    return Number(b.dataset.events)
                        - Number(a.dataset.events);
                }

                if (mode === 'registrations') {
                    return Number(b.dataset.registrations)
                        - Number(a.dataset.registrations);
                }

                if (mode === 'utilization') {
                    return Number(b.dataset.utilization)
                        - Number(a.dataset.utilization);
                }

                return a.dataset.name.localeCompare(
                    b.dataset.name
                );

            });


            cards.forEach(function (card) {
                grid.appendChild(card);
            });

            updateCards();

        });


        updateCards();

    }


    /*
    |--------------------------------------------------------------------------
    | DELETE CONFIRMATION
    |--------------------------------------------------------------------------
    */

    document.querySelectorAll('[data-sic-delete-form]').forEach(
        function (form) {

            form.addEventListener('submit', function (event) {

                if (!window.confirm(
                    'Are you sure you want to delete this sponsor?'
                )) {
                    event.preventDefault();
                }

            });

        }
    );


    /*
    |--------------------------------------------------------------------------
    | INTERACTIVE SPONSOR EVENTS
    |--------------------------------------------------------------------------
    */

    const sponsorData = <?= json_encode(
        $eventModalData,
        JSON_HEX_TAG |
        JSON_HEX_APOS |
        JSON_HEX_AMP |
        JSON_HEX_QUOT |
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES
    ) ?: '{}' ?>;


    const overlay = document.getElementById('sponsorEventsModal');

    const modal = overlay.querySelector('.sponsor-modal');

    const closeButton = document.getElementById('closeSponsorModal');

    const footerCloseButton = document.getElementById('closeSponsorModalFooter');

    const sponsorTitle = document.getElementById('sponsorModalTitle');

    const sponsorDescription = document.getElementById('sponsorModalDescription');

    const eventsList = document.getElementById('sponsorModalEventsList');

    const emptyState = document.getElementById('sponsorModalEmpty');

    const eventDetails = document.getElementById('sponsorEventDetails');


    const detailTitle = document.getElementById('sponsorEventTitle');

    const detailDate = document.getElementById('sponsorEventDate');

    const detailLocation = document.getElementById('sponsorEventLocation');

    const detailRegistrations = document.getElementById('sponsorEventRegistrations');

    const detailCapacity = document.getElementById('sponsorEventCapacity');

    const detailPercentage = document.getElementById('sponsorEventPercentage');

    const progress = document.getElementById('sponsorEventProgress');

    const progressBar = document.getElementById('sponsorEventProgressBar');


    let previousFocus = null;

    let previousBodyOverflow = '';

    let activeEventButton = null;


    function selectEvent(event, button) {

        if (activeEventButton) {

            activeEventButton.classList.remove('is-active');

            activeEventButton.setAttribute(
                'aria-pressed',
                'false'
            );

        }


        activeEventButton = button;

        if (button) {

            button.classList.add('is-active');

            button.setAttribute(
                'aria-pressed',
                'true'
            );

        }


        const registrations = Math.max(
            0,
            Number(event.registrations) || 0
        );

        const capacity = Math.max(
            0,
            Number(event.capacity) || 0
        );

        const percentage = capacity > 0
            ? Math.min(
                100,
                Math.round((registrations / capacity) * 100)
            )
            : 0;


        detailTitle.textContent = event.title;

        detailDate.textContent = event.eventDate;

        detailLocation.textContent = event.location;

        detailRegistrations.textContent =
            registrations.toLocaleString();

        detailCapacity.textContent =
            capacity.toLocaleString();

        detailPercentage.textContent =
            percentage + '%';

        progress.setAttribute(
            'aria-valuenow',
            String(percentage)
        );

        progressBar.style.width = percentage + '%';

        emptyState.hidden = true;

        eventDetails.hidden = false;

    }


    function renderEvents(events) {

        eventsList.replaceChildren();

        activeEventButton = null;

        emptyState.hidden = false;

        eventDetails.hidden = true;


        if (!events.length) {

            const message = document.createElement('p');

            message.className = 'small text-silver';

            message.textContent =
                'No events linked to this sponsor.';

            eventsList.appendChild(message);

            return;
        }


        events.forEach(function (event, index) {

            const button = document.createElement('button');

            button.type = 'button';

            button.className =
                'sponsor-modal-event-button';

            button.setAttribute(
                'aria-pressed',
                'false'
            );


            const title = document.createElement('span');

            title.className =
                'sponsor-modal-event-title';

            title.textContent = event.title;


            const date = document.createElement('span');

            date.className =
                'sponsor-modal-event-date';

            date.textContent = event.eventDate;


            button.append(title, date);


            button.addEventListener('click', function () {

                selectEvent(event, button);

            });


            eventsList.appendChild(button);


            if (index === 0) {

                selectEvent(event, button);

            }

        });

    }


    function openModal(sponsorId, trigger) {

        const sponsor = sponsorData[String(sponsorId)];

        if (!sponsor) return;

        previousFocus = trigger;

        previousBodyOverflow = document.body.style.overflow;


        sponsorTitle.textContent = sponsor.name;

        sponsorDescription.textContent =
            'Explore ' + sponsor.events.length +
            ' sponsored event(s) and their registration statistics.';


        renderEvents(sponsor.events);

        overlay.hidden = false;

        document.body.style.overflow = 'hidden';

        closeButton.focus();

    }


    function closeModal() {

        if (overlay.hidden) return;

        overlay.hidden = true;

        document.body.style.overflow =
            previousBodyOverflow;

        if (
            previousFocus
            && document.contains(previousFocus)
        ) {
            previousFocus.focus();
        }

    }


    document.querySelectorAll(
        '[data-open-sponsor-events]'
    ).forEach(function (button) {

        button.addEventListener('click', function () {

            openModal(
                button.dataset.sponsorId,
                button
            );

        });

    });


    closeButton.addEventListener(
        'click',
        closeModal
    );

    footerCloseButton.addEventListener(
        'click',
        closeModal
    );


    overlay.addEventListener('click', function (event) {

        if (event.target === overlay) {
            closeModal();
        }

    });


    document.addEventListener('keydown', function (event) {

        if (!overlay.hidden && event.key === 'Escape') {

            event.preventDefault();

            closeModal();

        }

    });


    modal.addEventListener('keydown', function (event) {

        if (event.key !== 'Tab') return;

        const focusable = modal.querySelectorAll(
            'button:not(:disabled), [href], input:not(:disabled), select:not(:disabled), [tabindex]:not([tabindex="-1"])'
        );

        if (!focusable.length) return;

        const first = focusable[0];

        const last = focusable[focusable.length - 1];


        if (
            event.shiftKey
            && document.activeElement === first
        ) {

            event.preventDefault();

            last.focus();

        } else if (
            !event.shiftKey
            && document.activeElement === last
        ) {

            event.preventDefault();

            first.focus();

        }

    });

})();
</script>


<?php

$content = (string) ob_get_clean();

$pageHeading = 'Sponsors';
$title = tr('Sponsor Intelligence Center') . ' — ' . tr('HB FITNESS');
require __DIR__ . '/../../layout_admin.php';
