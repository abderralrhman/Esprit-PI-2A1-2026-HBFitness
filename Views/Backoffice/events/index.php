<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| HB FITNESS — EVENT COMMAND CENTER
|--------------------------------------------------------------------------
| Premium event management dashboard.
|
| Features:
| - Live event statistics
| - Event cards and list view
| - Sponsor branding
| - Event countdown
| - Registration capacity analytics
| - Live search
| - Smart filters
| - Sponsor filters
| - Smart sorting
| - Edit / Participants / Delete
|--------------------------------------------------------------------------
*/

$escape = static fn(string $value): string => htmlspecialchars(
    $value,
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);

$timezone = new DateTimeZone(Event::TIMEZONE);

$now = new DateTimeImmutable('now', $timezone);

$formatDate = static function (string $value) use ($timezone): string {
    try {
        return (new DateTimeImmutable($value, $timezone))
            ->format('D, d M Y · H:i');
    } catch (Throwable $error) {
        return $value;
    }
};

$truncate = static function (string $value, int $length = 125): string {
    $value = trim($value);

    if (mb_strlen($value, 'UTF-8') <= $length) {
        return $value;
    }

    return mb_substr($value, 0, $length - 1, 'UTF-8') . '…';
};


/*
|--------------------------------------------------------------------------
| DASHBOARD DATA
|--------------------------------------------------------------------------
*/

$totalEvents = count($events);
$totalUpcoming = 0;
$totalStarted = 0;
$totalRegistrations = 0;
$totalCapacity = 0;
$totalFull = 0;
$totalSponsored = 0;

$sponsorOptions = [];
$preparedEvents = [];

foreach ($events as $details) {

    $event = $details['event'];

    $registrations = max(
        0,
        (int) ($details['registrationsCount'] ?? 0)
    );

    $capacity = max(
        0,
        $event->getCapacity()
    );

    $remaining = max(0, $capacity - $registrations);

    $percentage = $capacity > 0
        ? min(
            100,
            (int) round(($registrations / $capacity) * 100)
        )
        : 0;

    try {

        $eventDate = new DateTimeImmutable(
            $event->getEventDate(),
            $timezone
        );

        $startTimestamp = $eventDate->getTimestamp();

        $isUpcoming = $eventDate > $now;

    } catch (Throwable $error) {

        $eventDate = null;
        $startTimestamp = 0;
        $isUpcoming = false;

    }

    $isFull = $capacity > 0 && $registrations >= $capacity;

    $status = $isUpcoming ? 'upcoming' : 'started';

    if ($isUpcoming) {
        $totalUpcoming++;
    } else {
        $totalStarted++;
    }

    if ($isFull) {
        $totalFull++;
    }

    $sponsorName = (string) (
        $details['sponsorName'] ?? ''
    );

    $sponsorLogo = trim(
        (string) ($details['sponsorLogo'] ?? '')
    );

    if ($sponsorName !== '') {
        $totalSponsored++;
        $sponsorOptions[$sponsorName] = $sponsorName;
    }

    $totalRegistrations += $registrations;
    $totalCapacity += $capacity;

    $percentage = min(100, $percentage);

    $preparedEvents[] = [
        'details' => $details,
        'event' => $event,
        'registrations' => $registrations,
        'capacity' => $capacity,
        'remaining' => $remaining,
        'percentage' => $percentage,
        'isFull' => $isFull,
        'isUpcoming' => $isUpcoming,
        'status' => $status,
        'timestamp' => $startTimestamp,
        'sponsorName' => $sponsorName,
        'sponsorLogo' => $sponsorLogo,
    ];
}

$overallUsage = $totalCapacity > 0
    ? min(
        100,
        (int) round(($totalRegistrations / $totalCapacity) * 100)
    )
    : 0;

$totalSponsors = count($sponsorOptions);

$sponsorOptions = array_values($sponsorOptions);

natcasesort($sponsorOptions);

$sponsorOptions = array_values($sponsorOptions);

ob_start();

?>

<link rel="stylesheet" href="Views/assets/css/events-sponsors-admin.css">


<!-- =========================================================
     EVENT COMMAND CENTER
========================================================= -->

<div class="ecc">


    <!-- HERO -->

    <section class="ecc-hero">

        <div class="ecc-hero-copy">

            <div class="ecc-eyebrow">

                <span class="ecc-eyebrow-dot"></span>

                HB FITNESS · EVENT OPERATIONS

            </div>

            <h1>Event Command Center</h1>

            <p>
                Plan, monitor and manage your fitness events
                from one powerful workspace.
            </p>

        </div>


        <div class="ecc-hero-actions">

            <a
                href="index.php?action=admin_create_event"
                class="ecc-add-button"
            >

                <span aria-hidden="true">＋</span>

                Create New Event

            </a>

        </div>

    </section>



    <!-- KPI CARDS -->

    <section class="ecc-kpi-grid">


        <!-- TOTAL EVENTS -->

        <article class="ecc-kpi">

            <div class="ecc-kpi-header">

                <span class="ecc-kpi-label">
                    Total Events
                </span>

                <span class="ecc-kpi-icon">
                    ◈
                </span>

            </div>

            <div class="ecc-kpi-value">
                <?= $totalEvents ?>
            </div>

            <div class="ecc-kpi-description">
                Events in your system
            </div>

        </article>



        <!-- UPCOMING -->

        <article class="ecc-kpi">

            <div class="ecc-kpi-header">

                <span class="ecc-kpi-label">
                    Upcoming Events
                </span>

                <span class="ecc-kpi-icon">
                    ◷
                </span>

            </div>

            <div class="ecc-kpi-value">
                <?= $totalUpcoming ?>
            </div>

            <div class="ecc-kpi-description">
                Events scheduled in the future
            </div>

        </article>



        <!-- REGISTRATIONS -->

        <article class="ecc-kpi">

            <div class="ecc-kpi-header">

                <span class="ecc-kpi-label">
                    Total Registrations
                </span>

                <span class="ecc-kpi-icon">
                    ↗
                </span>

            </div>

            <div class="ecc-kpi-value">
                <?= number_format($totalRegistrations) ?>
            </div>

            <div class="ecc-kpi-description">
                Registered participants
            </div>

        </article>



        <!-- SPONSORS -->

        <article class="ecc-kpi">

            <div class="ecc-kpi-header">

                <span class="ecc-kpi-label">
                    Sponsored Events
                </span>

                <span class="ecc-kpi-icon">
                    ★
                </span>

            </div>

            <div class="ecc-kpi-value">
                <?= $totalSponsored ?>
            </div>

            <div class="ecc-kpi-description">
                Events linked to a sponsor
            </div>

        </article>


    </section>



    <!-- CAPACITY OVERVIEW -->

    <section class="ecc-overview">

        <div>

            <h3 class="ecc-overview-title">
                Overall Registration Capacity
            </h3>

            <div class="ecc-overview-description">

                <?= number_format($totalRegistrations) ?>

                registrations out of

                <?= number_format($totalCapacity) ?>

                available places

            </div>

        </div>


        <div class="ecc-overview-bar">

            <div class="ecc-overview-bar-heading">

                <span>
                    Overall capacity usage
                </span>

                <strong>
                    <?= $overallUsage ?>%
                </strong>

            </div>


            <div class="ecc-progress-track">

                <div
                    class="ecc-progress-fill"
                    style="width: <?= $overallUsage ?>%"
                ></div>

            </div>

        </div>

    </section>



    <!-- TOOLBAR -->

    <section class="ecc-toolbar">

        <div>

            <div class="ecc-toolbar-title">
                Event Directory
            </div>

            <div class="ecc-toolbar-description">
                Explore and manage all your fitness events.
            </div>

        </div>


        <div class="ecc-controls">


            <!-- SEARCH -->

            <div class="ecc-search-wrap">

                <span class="ecc-search-icon">
                    ⌕
                </span>

                <input
                    type="search"
                    id="eccSearch"
                    class="ecc-search"
                    placeholder="Search events, sponsors, locations..."
                    aria-label="Search events"
                >

            </div>


            <!-- SPONSOR FILTER -->

            <select
                class="ecc-select"
                id="eccSponsorFilter"
                aria-label="Filter by sponsor"
            >

                <option value="all">
                    All Sponsors
                </option>

                <option value="none">
                    No Sponsor
                </option>

                <?php foreach ($sponsorOptions as $sponsorOption): ?>

                    <option value="<?= $escape(mb_strtolower($sponsorOption, 'UTF-8')) ?>">

                        <?= $escape($sponsorOption) ?>

                    </option>

                <?php endforeach; ?>

            </select>


            <!-- SORT -->

            <select
                class="ecc-select"
                id="eccSort"
                aria-label="Sort events"
            >

                <option value="date-asc">
                    Soonest First
                </option>

                <option value="date-desc">
                    Latest First
                </option>

                <option value="registrations">
                    Most Registrations
                </option>

                <option value="capacity">
                    Highest Capacity
                </option>

                <option value="fill">
                    Highest Fill Rate
                </option>

            </select>


            <!-- VIEW SWITCH -->

            <div class="ecc-view-switch">

                <button
                    type="button"
                    class="ecc-view-button active"
                    id="eccGridView"
                    aria-label="Grid view"
                    aria-pressed="true"
                    title="Grid view"
                >
                    ▦
                </button>

                <button
                    type="button"
                    class="ecc-view-button"
                    id="eccListView"
                    aria-label="List view"
                    aria-pressed="false"
                    title="List view"
                >
                    ☰
                </button>

            </div>

        </div>

    </section>



    <!-- STATUS FILTERS -->

    <div class="ecc-filter-row">

        <button
            type="button"
            class="ecc-filter active"
            data-ecc-filter="all"
            aria-pressed="true"
        >

            All Events

            <span class="ecc-filter-count">
                <?= $totalEvents ?>
            </span>

        </button>


        <button
            type="button"
            class="ecc-filter"
            data-ecc-filter="upcoming"
            aria-pressed="false"
        >

            Upcoming

            <span class="ecc-filter-count">
                <?= $totalUpcoming ?>
            </span>

        </button>


        <button
            type="button"
            class="ecc-filter"
            data-ecc-filter="started"
            aria-pressed="false"
        >

            Started

            <span class="ecc-filter-count">
                <?= $totalStarted ?>
            </span>

        </button>


        <button
            type="button"
            class="ecc-filter"
            data-ecc-filter="full"
            aria-pressed="false"
        >

            Fully Booked

            <span class="ecc-filter-count">
                <?= $totalFull ?>
            </span>

        </button>

    </div>



    <!-- RESULTS -->

    <div
        class="ecc-toolbar-description mb-3"
        id="eccResults"
        aria-live="polite"
    >

        Showing <?= $totalEvents ?> events

    </div>



    <!-- EVENTS -->

    <?php if ($events === []): ?>

        <div class="ecc-empty">

            <div class="ecc-empty-icon">
                ◈
            </div>

            <h3>No events yet</h3>

            <p>
                Start building your fitness event calendar.
            </p>

            <a
                href="index.php?action=admin_create_event"
                class="ecc-add-button mt-3"
            >
                Create Your First Event
            </a>

        </div>

    <?php else: ?>


        <section
            class="ecc-grid"
            id="eccGrid"
        >


            <?php foreach ($preparedEvents as $item): ?>

                <?php

                $event = $item['event'];
                $details = $item['details'];

                $eventId = $event->getId();

                $title = $event->getTitle();

                $description = $event->getDescription();

                $location = $event->getLocation();

                $sponsorName = $item['sponsorName'];

                $sponsorLogo = $item['sponsorLogo'];

                $registrations = $item['registrations'];

                $capacity = $item['capacity'];

                $remaining = $item['remaining'];

                $percentage = $item['percentage'];

                $isFull = $item['isFull'];

                $isUpcoming = $item['isUpcoming'];

                $status = $item['status'];

                $timestamp = $item['timestamp'];

                $sponsorInitials = $sponsorName !== ''
                    ? mb_strtoupper(
                        mb_substr($sponsorName, 0, 2, 'UTF-8'),
                        'UTF-8'
                    )
                    : 'HB';

                $sponsorScheme = strtolower(
                    (string) parse_url(
                        $sponsorLogo,
                        PHP_URL_SCHEME
                    )
                );

                $validLocalLogo = (bool) preg_match(
                    '~\A(?:Views/assets/images/[A-Za-z0-9][A-Za-z0-9._-]*\.(?:png|jpe?g|webp|gif|svg)|uploads/sponsors/[a-f0-9]{32}\.(?:png|jpg|webp))\z~i',
                    $sponsorLogo
                );

                $validRemoteLogo = filter_var(
                    $sponsorLogo,
                    FILTER_VALIDATE_URL
                ) !== false
                && in_array(
                    $sponsorScheme,
                    ['http', 'https'],
                    true
                );

                $showSponsorLogo = $sponsorLogo !== ''
                    && (
                        $validLocalLogo
                        || $validRemoteLogo
                    );

                $searchText = mb_strtolower(
                    $title . ' ' .
                    $description . ' ' .
                    $location . ' ' .
                    $sponsorName,
                    'UTF-8'
                );

                $eventDateLabel = $formatDate(
                    $event->getEventDate()
                );

                ?>



                <article
                    class="ecc-card"

                    data-ecc-card

                    data-title="<?= $escape(mb_strtolower($title, 'UTF-8')) ?>"

                    data-search="<?= $escape($searchText) ?>"

                    data-sponsor="<?= $escape(mb_strtolower($sponsorName, 'UTF-8')) ?>"

                    data-status="<?= $status ?>"

                    data-full="<?= $isFull ? '1' : '0' ?>"

                    data-start="<?= $timestamp ?>"

                    data-registrations="<?= $registrations ?>"

                    data-capacity="<?= $capacity ?>"

                    data-fill="<?= $percentage ?>"
                >


                    <!-- EVENT BANNER -->

                    <div class="ecc-card-banner">


                        <div class="ecc-card-banner-top">

                            <span class="ecc-event-reference">

                                HB FITNESS · EVENT #<?= $eventId ?>

                            </span>


                            <span class="ecc-status <?= $status === 'started' ? 'started' : '' ?>">

                                <span class="ecc-status-dot"></span>

                                <?= $isUpcoming ? 'UPCOMING' : 'STARTED' ?>

                            </span>

                        </div>


                        <div class="ecc-banner-bottom">

                            <div class="ecc-banner-icon">
                                ◈
                            </div>

                            <div class="ecc-banner-caption">
                                FITNESS · COMMUNITY · PERFORMANCE
                            </div>

                        </div>

                    </div>



                    <!-- EVENT CONTENT -->

                    <div class="ecc-card-content">


                        <!-- TITLE -->

                        <h2 class="ecc-event-title">

                            <?= $escape($title) ?>

                        </h2>


                        <!-- DESCRIPTION -->

                        <p class="ecc-event-description">

                            <?= $escape(
                                $truncate(
                                    $description !== ''
                                        ? $description
                                        : 'Join HB FITNESS for this exciting community event.',
                                    125
                                )
                            ) ?>

                        </p>



                        <!-- SPONSOR -->

                        <div class="ecc-sponsor-row">


                            <div class="ecc-sponsor-logo">

                                <?php if ($showSponsorLogo): ?>

                                    <img
                                        src="<?= $escape($sponsorLogo) ?>"
                                        alt="<?= $escape($sponsorName) ?> logo"
                                        loading="lazy"
                                        onerror="this.hidden=true;this.nextElementSibling.hidden=false;"
                                    >

                                <?php endif; ?>


                                <span <?= $showSponsorLogo ? 'hidden' : '' ?>>

                                    <?= $escape($sponsorInitials) ?>

                                </span>

                            </div>


                            <div class="ecc-sponsor-copy">

                                <div class="ecc-sponsor-label">
                                    OFFICIAL EVENT SPONSOR
                                </div>

                                <div class="ecc-sponsor-name">

                                    <?= $escape(
                                        $sponsorName !== ''
                                            ? $sponsorName
                                            : 'No Sponsor Assigned'
                                    ) ?>

                                </div>

                            </div>

                        </div>



                        <!-- EVENT DETAILS -->

                        <div class="ecc-info-grid">


                            <div class="ecc-info">

                                <div class="ecc-info-label">
                                    EVENT DATE
                                </div>

                                <div class="ecc-info-value">
                                    <?= $escape($eventDateLabel) ?>
                                </div>

                            </div>


                            <div class="ecc-info">

                                <div class="ecc-info-label">
                                    LOCATION
                                </div>

                                <div class="ecc-info-value">
                                    <?= $escape($location) ?>
                                </div>

                            </div>


                        </div>



                        <!-- REGISTRATION ANALYTICS -->

                        <div class="ecc-registration">


                            <div class="ecc-registration-heading">

                                <span class="ecc-registration-label">
                                    Registered Participants
                                </span>

                                <strong class="ecc-registration-number">

                                    <?= number_format($registrations) ?>

                                    <span>
                                        / <?= number_format($capacity) ?>
                                    </span>

                                </strong>

                            </div>


                            <div
                                class="ecc-registration-track"

                                role="progressbar"

                                aria-label="Event registration capacity"

                                aria-valuemin="0"

                                aria-valuemax="100"

                                aria-valuenow="<?= $percentage ?>"
                            >

                                <div
                                    class="ecc-registration-fill"
                                    style="width: <?= $percentage ?>%"
                                ></div>

                            </div>


                            <div class="ecc-registration-bottom">

                                <span>

                                    <?php if ($isFull): ?>

                                        Fully booked

                                    <?php elseif ($capacity > 0): ?>

                                        <?= number_format($remaining) ?>
                                        places remaining

                                    <?php else: ?>

                                        Capacity not configured

                                    <?php endif; ?>

                                </span>


                                <strong class="ecc-registration-percent">

                                    <?= $percentage ?>%

                                </strong>

                            </div>

                        </div>



                        <!-- COUNTDOWN -->

                        <div class="ecc-countdown <?= $isUpcoming ? '' : 'started' ?>"

                            data-ecc-countdown

                            data-start="<?= $timestamp ?>"
                        >

                            <span class="ecc-countdown-icon">

                                ◷

                            </span>


                            <span>

                                <?php if ($isUpcoming): ?>

                                    Starts in

                                    <strong>
                                        Calculating...
                                    </strong>

                                <?php else: ?>

                                    <strong>
                                        Event has started
                                    </strong>

                                <?php endif; ?>

                            </span>

                        </div>


                    </div>



                    <!-- ACTIONS -->

                    <footer class="ecc-card-footer">


                        <a
                            class="ecc-action primary"

                            href="index.php?action=admin_update_event&amp;id=<?= $eventId ?>"
                        >

                            ✎ Edit

                        </a>


                        <a
                            class="ecc-action"

                            href="index.php?action=admin_event_registrations&amp;id=<?= $eventId ?>"
                        >

                            ♙ Participants (<?= $registrations ?>)

                        </a>

                        <a
                            class="ecc-action"
                            href="index.php?action=admin_event_qr_checkin&amp;event_id=<?= $eventId ?>"
                        >
                            <i class="fa-solid fa-qrcode" aria-hidden="true"></i> <?= tr('QR Check-in') ?>
                        </a>



                        <!-- DELETE -->

                        <?php if ($registrations === 0): ?>

                            <details class="ecc-delete-details">

                                <summary
                                    aria-label="More event actions"
                                    title="More actions"
                                >
                                    ⋯
                                </summary>


                                <div class="ecc-delete-panel">

                                    <p>
                                        Delete this event permanently?
                                    </p>


                                    <form
                                        method="post"

                                        action="index.php?action=admin_delete_event&amp;id=<?= $eventId ?>"

                                        onsubmit="return confirm('Are you sure you want to delete this event?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= $escape($csrfToken) ?>"
                                        >


                                        <button
                                            type="submit"
                                            class="ecc-delete-button"
                                        >

                                            Delete Event

                                        </button>

                                    </form>

                                </div>

                            </details>

                        <?php else: ?>

                            <span
                                class="small text-silver ms-auto"
                                title="Events with registrations cannot be deleted."
                            >

                                Registered event

                            </span>

                        <?php endif; ?>


                    </footer>


                </article>


            <?php endforeach; ?>


        </section>



        <!-- EMPTY SEARCH RESULT -->

        <div class="ecc-empty mt-3" id="eccNoResults" hidden>

            <div class="ecc-empty-icon">
                ⌕
            </div>

            <h3>No matching events</h3>

            <p>
                Try changing the search, sponsor or event filters.
            </p>

        </div>


    <?php endif; ?>


</div>



<!-- =========================================================
     EVENT INTERACTIONS
========================================================= -->

<script src="Views/assets/js/events-sponsors-admin.js" defer></script>


<?php

$content = (string) ob_get_clean();

$pageHeading = 'Events';

$title = 'Event Command Center — HB FITNESS';

require __DIR__ . '/../../layout_admin.php';
