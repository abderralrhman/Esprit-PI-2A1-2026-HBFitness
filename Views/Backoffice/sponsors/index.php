<?php

$escape = static fn(string $value): string => htmlspecialchars(
    $value,
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);

$formatEventDate = static function (string $value): string {
    if ($value === '') {
        return '—';
    }

    try {
        return (new DateTimeImmutable(
            $value,
            new DateTimeZone('Africa/Tunis')
        ))->format('d/m/Y H:i');
    } catch (Throwable $error) {
        return $value;
    }
};

/*
|--------------------------------------------------------------------------
| Prepare sponsor events data for the interactive modal
|--------------------------------------------------------------------------
*/

$sponsorEventsData = [];

foreach ($sponsors as $entry) {

    $sponsor = $entry['sponsor'];
    $events = $entry['events'] ?? [];

    $preparedEvents = [];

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
            ? min(100, (int) round(($registrations / $capacity) * 100))
            : 0;

        $preparedEvents[] = [
            'id' => (int) $event['id'],
            'title' => (string) $event['title'],
            'location' => (string) $event['location'],
            'eventDate' => $formatEventDate(
                (string) $event['event_date']
            ),
            'registrations' => $registrations,
            'capacity' => $capacity,
            'percentage' => $percentage,
        ];
    }

    $sponsorEventsData[(string) $sponsor->getId()] = [
        'name' => (string) $sponsor->getName(),
        'events' => $preparedEvents,
    ];
}

ob_start();

?>

<style>
    /* =========================================
       SPONSOR EVENTS BUTTON
    ========================================= */

    .sponsor-events-trigger {
        display: inline-flex;
        align-items: center;
        gap: 9px;
        padding: 7px 13px;
        border: 1px solid rgba(232, 181, 203, .4);
        border-radius: 30px;
        background: rgba(143, 36, 87, .15);
        color: white;
        font-weight: 600;
        cursor: pointer;
        transition: background .2s ease, border-color .2s ease;
    }

    .sponsor-events-trigger:hover {
        background: rgba(143, 36, 87, .35);
        border-color: #E8B5CB;
    }

    .sponsor-events-trigger__count {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 25px;
        height: 25px;
        padding: 0 6px;
        border-radius: 50%;
        background: #8F2457;
        color: white;
        font-size: 12px;
    }

    .sponsor-events-trigger__arrow {
        font-size: 13px;
        transition: transform .2s ease;
    }

    .sponsor-events-trigger:hover .sponsor-events-trigger__arrow {
        transform: translateY(2px);
    }


    /* =========================================
       MODAL OVERLAY
    ========================================= */

    .sponsor-modal-overlay {
        position: fixed;
        inset: 0;
        z-index: 10000;
        display: grid;
        place-items: center;
        padding: 24px;
        background: rgba(0, 0, 0, .78);
        backdrop-filter: blur(7px);
        animation: sponsorFadeIn .2s ease;
    }

    .sponsor-modal-overlay[hidden] {
        display: none !important;
    }

    @keyframes sponsorFadeIn {
        from {
            opacity: 0;
        }

        to {
            opacity: 1;
        }
    }


    /* =========================================
       MODAL CONTAINER
    ========================================= */

    .sponsor-modal {
        width: min(920px, 100%);
        max-height: calc(100vh - 48px);
        overflow: hidden;
        border: 1px solid rgba(232, 181, 203, .25);
        border-radius: 18px;
        background: #19191c;
        color: #fff;
        box-shadow: 0 25px 80px rgba(0, 0, 0, .55);
        animation: sponsorModalEnter .25s ease;
    }

    @keyframes sponsorModalEnter {
        from {
            opacity: 0;
            transform: translateY(15px) scale(.98);
        }

        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }


    /* =========================================
       MODAL HEADER
    ========================================= */

    .sponsor-modal-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 15px;
        padding: 23px 26px;
        border-bottom: 1px solid rgba(255, 255, 255, .1);
        background: #202024;
    }

    .sponsor-modal-eyebrow {
        margin-bottom: 6px;
        color: #E8B5CB;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 2px;
        text-transform: uppercase;
    }

    .sponsor-modal-header h2 {
        margin: 0;
        font-size: 22px;
        font-weight: 800;
    }

    .sponsor-modal-header p {
        margin: 6px 0 0;
        color: #aaa;
        font-size: 13px;
    }

    .sponsor-modal-close {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 38px;
        height: 38px;
        flex-shrink: 0;
        border: 1px solid rgba(255, 255, 255, .15);
        border-radius: 10px;
        background: #111;
        color: white;
        font-size: 23px;
        cursor: pointer;
        transition: background .2s ease;
    }

    .sponsor-modal-close:hover {
        background: #8F2457;
    }


    /* =========================================
       MODAL BODY
    ========================================= */

    .sponsor-modal-layout {
        display: grid;
        grid-template-columns: 290px minmax(0, 1fr);
        min-height: 390px;
        max-height: 62vh;
    }


    /* =========================================
       EVENTS SIDEBAR
    ========================================= */

    .sponsor-modal-sidebar {
        padding: 22px 16px;
        overflow-y: auto;
        border-right: 1px solid rgba(255, 255, 255, .1);
        background: #151518;
    }

    .sponsor-modal-section-title {
        margin-bottom: 13px;
        color: #999;
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 1.5px;
        text-transform: uppercase;
    }

    .sponsor-modal-events-list {
        display: flex;
        flex-direction: column;
        gap: 9px;
    }

    .sponsor-modal-event-button {
        display: flex;
        flex-direction: column;
        width: 100%;
        padding: 13px;
        border: 1px solid rgba(255, 255, 255, .1);
        border-radius: 11px;
        background: #202024;
        color: white;
        text-align: left;
        cursor: pointer;
        transition: background .2s ease, border-color .2s ease;
    }

    .sponsor-modal-event-button:hover {
        background: #292329;
        border-color: rgba(232, 181, 203, .45);
    }

    .sponsor-modal-event-button.is-active {
        border-color: #C52B60;
        background: rgba(143, 36, 87, .22);
    }

    .sponsor-modal-event-title {
        font-size: 13px;
        font-weight: 700;
        line-height: 1.5;
    }

    .sponsor-modal-event-date {
        margin-top: 6px;
        color: #aaa;
        font-size: 11px;
    }


    /* =========================================
       EVENT DETAILS
    ========================================= */

    .sponsor-modal-details {
        padding: 27px;
        overflow-y: auto;
    }

    .sponsor-modal-empty {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        min-height: 320px;
        color: #aaa;
        text-align: center;
    }

    .sponsor-modal-empty-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 65px;
        height: 65px;
        margin-bottom: 15px;
        border-radius: 18px;
        background: rgba(143, 36, 87, .18);
        color: #E8B5CB;
        font-size: 28px;
    }

    .sponsor-event-status {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 6px 11px;
        border-radius: 20px;
        background: rgba(143, 36, 87, .2);
        color: #E8B5CB;
        font-size: 11px;
        font-weight: 700;
    }

    .sponsor-event-detail-title {
        margin: 18px 0;
        font-size: 23px;
        font-weight: 800;
        line-height: 1.4;
    }


    /* =========================================
       EVENT INFORMATION CARDS
    ========================================= */

    .sponsor-event-info-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
        margin-bottom: 25px;
    }

    .sponsor-event-info-card {
        padding: 15px;
        border: 1px solid rgba(255, 255, 255, .1);
        border-radius: 12px;
        background: #222226;
        min-width: 0;
    }

    .sponsor-event-info-label {
        margin-bottom: 8px;
        color: #999;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
    }

    .sponsor-event-info-value {
        color: white;
        font-size: 13px;
        font-weight: 600;
        overflow-wrap: anywhere;
    }


    /* =========================================
       REGISTRATION STATISTICS
    ========================================= */

    .sponsor-event-stats {
        padding: 19px;
        border: 1px solid rgba(232, 181, 203, .2);
        border-radius: 13px;
        background: rgba(143, 36, 87, .1);
    }

    .sponsor-event-stats-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 15px;
    }

    .sponsor-event-stats-label {
        color: #bbb;
        font-size: 13px;
    }

    .sponsor-event-stats-number {
        font-size: 21px;
        font-weight: 800;
    }

    .sponsor-event-stats-number span {
        color: #999;
        font-size: 13px;
        font-weight: 500;
    }

    .sponsor-event-progress {
        height: 11px;
        overflow: hidden;
        border-radius: 20px;
        background: rgba(255, 255, 255, .13);
    }

    .sponsor-event-progress-bar {
        width: 0;
        height: 100%;
        border-radius: 20px;
        background: linear-gradient(90deg, #8F2457, #E94D7A);
        transition: width .55s ease;
    }

    .sponsor-event-progress-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-top: 11px;
        color: #aaa;
        font-size: 12px;
    }

    .sponsor-event-progress-percentage {
        color: #E8B5CB;
        font-weight: 800;
    }


    /* =========================================
       MODAL FOOTER
    ========================================= */

    .sponsor-modal-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        padding: 15px 26px;
        border-top: 1px solid rgba(255, 255, 255, .1);
        background: #202024;
    }

    .sponsor-modal-footer p {
        margin: 0;
        color: #999;
        font-size: 11px;
    }

    .sponsor-modal-footer button {
        padding: 8px 17px;
        border: none;
        border-radius: 8px;
        background: #8F2457;
        color: white;
        font-weight: 700;
        cursor: pointer;
    }

    .sponsor-modal-footer button:hover {
        background: #B92D68;
    }


    /* =========================================
       RESPONSIVE
    ========================================= */

    @media (max-width: 680px) {

        .sponsor-modal-overlay {
            padding: 12px;
        }

        .sponsor-modal {
            max-height: calc(100vh - 24px);
            border-radius: 14px;
        }

        .sponsor-modal-header {
            padding: 17px;
        }

        .sponsor-modal-header h2 {
            font-size: 18px;
        }

        .sponsor-modal-layout {
            grid-template-columns: minmax(0, 1fr);
            max-height: 75vh;
        }

        .sponsor-modal-sidebar {
            padding: 15px;
            border-right: none;
            border-bottom: 1px solid rgba(255, 255, 255, .1);
        }

        .sponsor-modal-events-list {
            flex-direction: row;
            overflow-x: auto;
            padding-bottom: 5px;
        }

        .sponsor-modal-event-button {
            flex: 0 0 220px;
        }

        .sponsor-modal-details {
            padding: 19px;
        }

        .sponsor-event-detail-title {
            font-size: 19px;
        }

        .sponsor-event-info-grid {
            grid-template-columns: minmax(0, 1fr);
        }

        .sponsor-modal-footer {
            padding: 13px 17px;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .sponsor-modal-overlay,
        .sponsor-modal,
        .sponsor-modal-event-button,
        .sponsor-modal-close,
        .sponsor-event-progress-bar {
            animation: none !important;
            transition: none !important;
        }
    }
</style>


<!-- =========================================
     SPONSORS PAGE
========================================= -->

<div class="hb-card">

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">

        <h1 class="h4 mb-0">
            <?= tr('Sponsors') ?>
        </h1>

        <a class="btn btn-hb-primary"
           href="index.php?action=admin_create_sponsor">

            <?= tr('Add sponsor') ?>

        </a>

    </div>


    <?php if ($sponsors === []): ?>

        <p class="mb-0">
            <?= tr('No sponsors have been added yet.') ?>
        </p>

    <?php else: ?>

        <div class="table-responsive">

            <table class="table table-dark align-middle">

                <thead>
                    <tr>

                        <th scope="col">
                            <?= tr('Name') ?>
                        </th>

                        <th scope="col">
                            <?= tr('Contact email') ?>
                        </th>

                        <th scope="col">
                            <?= tr('Events') ?>
                        </th>

                        <th scope="col">
                            <?= tr('Actions') ?>
                        </th>

                    </tr>
                </thead>


                <tbody>

                    <?php foreach ($sponsors as $entry): ?>

                        <?php
                        $sponsor = $entry['sponsor'];
                        $eventsCount = count($entry['events'] ?? []);
                        ?>

                        <tr>

                            <!-- SPONSOR NAME -->

                            <th scope="row">
                                <?= $escape($sponsor->getName()) ?>
                            </th>


                            <!-- CONTACT EMAIL -->

                            <td>
                                <?= $escape(
                                    $sponsor->getContactEmail() ?? '—'
                                ) ?>
                            </td>


                            <!-- INTERACTIVE EVENTS BUTTON -->

                            <td>

                                <button
                                    type="button"
                                    class="sponsor-events-trigger"
                                    data-open-sponsor-events
                                    data-sponsor-id="<?= $sponsor->getId() ?>"
                                    aria-haspopup="dialog"
                                    aria-controls="sponsorEventsModal"
                                >

                                    <span class="sponsor-events-trigger__count">
                                        <?= $eventsCount ?>
                                    </span>

                                    <span>
                                        <?= tr('Events') ?>
                                    </span>

                                    <span class="sponsor-events-trigger__arrow"
                                          aria-hidden="true">
                                        ↗
                                    </span>

                                </button>

                            </td>


                            <!-- ACTIONS -->

                            <td>

                                <div class="d-flex flex-wrap align-items-center gap-2">

                                    <!-- VIEW QR -->

                                    <a class="btn btn-hb-primary btn-sm"
                                       href="index.php?action=admin_sponsor_qr&amp;id=<?= $sponsor->getId() ?>">

                                        <?= tr('View QR') ?>

                                    </a>


                                    <!-- EDIT -->

                                    <a class="btn btn-hb-dark btn-sm"
                                       href="index.php?action=admin_update_sponsor&amp;id=<?= $sponsor->getId() ?>">

                                        <?= tr('Edit') ?>

                                    </a>


                                    <!-- DELETE -->

                                    <?php if ($entry['eventsCount'] === 0): ?>

                                        <details class="mt-2">

                                            <summary>
                                                <?= tr('Delete') ?>
                                            </summary>

                                            <form
                                                class="mt-2"
                                                method="post"
                                                action="index.php?action=admin_delete_sponsor&amp;id=<?= $sponsor->getId() ?>"
                                            >

                                                <p class="mb-1">

                                                    <?= tr('Delete') ?>

                                                    <?= $escape(
                                                        $sponsor->getName()
                                                    ) ?>?

                                                </p>

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= $escape($csrfToken) ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="btn btn-hb-dark btn-sm"
                                                >

                                                    <?= tr('Confirm deletion') ?>

                                                </button>

                                            </form>

                                        </details>

                                    <?php else: ?>

                                        <span class="d-block small text-silver mt-1">

                                            <?= tr('Unlink events before deleting.') ?>

                                        </span>

                                    <?php endif; ?>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php endif; ?>

</div>


<!-- =========================================
     INTERACTIVE SPONSOR EVENTS MODAL
========================================= -->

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

        <!-- HEADER -->

        <header class="sponsor-modal-header">

            <div>

                <div class="sponsor-modal-eyebrow">
                    HB FITNESS · SPONSOR OVERVIEW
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


        <!-- BODY -->

        <div class="sponsor-modal-layout">


            <!-- EVENTS LIST -->

            <aside class="sponsor-modal-sidebar">

                <div class="sponsor-modal-section-title">
                    Sponsored Events
                </div>

                <div
                    class="sponsor-modal-events-list"
                    id="sponsorModalEventsList"
                >
                </div>

            </aside>


            <!-- SELECTED EVENT DETAILS -->

            <section
                class="sponsor-modal-details"
                id="sponsorModalDetails"
                aria-live="polite"
            >

                <div class="sponsor-modal-empty"
                     id="sponsorModalEmpty">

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
                    >
                    </h3>


                    <!-- DATE AND LOCATION -->

                    <div class="sponsor-event-info-grid">

                        <div class="sponsor-event-info-card">

                            <div class="sponsor-event-info-label">
                                Event Date
                            </div>

                            <div
                                class="sponsor-event-info-value"
                                id="sponsorEventDate"
                            >
                            </div>

                        </div>


                        <div class="sponsor-event-info-card">

                            <div class="sponsor-event-info-label">
                                Location
                            </div>

                            <div
                                class="sponsor-event-info-value"
                                id="sponsorEventLocation"
                            >
                            </div>

                        </div>

                    </div>


                    <!-- REGISTRATIONS -->

                    <div class="sponsor-event-stats">

                        <div class="sponsor-event-stats-header">

                            <div>

                                <div class="sponsor-event-stats-label">
                                    Registered Participants
                                </div>

                                <div class="sponsor-event-stats-number">

                                    <span
                                        id="sponsorEventRegistrations"
                                    >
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


                        <!-- PROGRESS -->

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
                            >
                            </div>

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


        <!-- FOOTER -->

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


<!-- =========================================
     MODAL INTERACTION
========================================= -->

<script>
(function () {

    const sponsorData = <?= json_encode(
        $sponsorEventsData,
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


    /*
    |--------------------------------------------------------------------------
    | Select event and update its details
    |--------------------------------------------------------------------------
    */

    function selectEvent(event, button) {

        if (activeEventButton) {
            activeEventButton.classList.remove('is-active');
            activeEventButton.setAttribute('aria-pressed', 'false');
        }

        activeEventButton = button;

        if (activeEventButton) {
            activeEventButton.classList.add('is-active');
            activeEventButton.setAttribute('aria-pressed', 'true');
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

        detailRegistrations.textContent = registrations.toLocaleString();

        detailCapacity.textContent = capacity.toLocaleString();

        detailPercentage.textContent = percentage + '%';


        progress.setAttribute('aria-valuenow', percentage);

        progressBar.style.width = percentage + '%';


        emptyState.hidden = true;

        eventDetails.hidden = false;

    }


    /*
    |--------------------------------------------------------------------------
    | Build interactive event list
    |--------------------------------------------------------------------------
    */

    function renderEvents(events) {

        eventsList.replaceChildren();

        activeEventButton = null;


        if (!events.length) {

            const message = document.createElement('p');

            message.className = 'small text-silver';

            message.textContent = 'No events linked to this sponsor.';

            eventsList.appendChild(message);

            emptyState.hidden = false;

            eventDetails.hidden = true;

            return;
        }


        events.forEach(function (event, index) {

            const button = document.createElement('button');

            button.type = 'button';

            button.className = 'sponsor-modal-event-button';

            button.setAttribute('aria-pressed', 'false');


            const title = document.createElement('span');

            title.className = 'sponsor-modal-event-title';

            title.textContent = event.title;


            const date = document.createElement('span');

            date.className = 'sponsor-modal-event-date';

            date.textContent = event.eventDate;


            button.append(title, date);


            button.addEventListener('click', function () {

                selectEvent(event, button);

            });


            eventsList.appendChild(button);


            // Automatically select the first event.

            if (index === 0) {

                selectEvent(event, button);

            }

        });

    }


    /*
    |--------------------------------------------------------------------------
    | Open sponsor modal
    |--------------------------------------------------------------------------
    */

    function openModal(sponsorId, trigger) {

        const sponsor = sponsorData[String(sponsorId)];

        if (!sponsor) {
            return;
        }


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


    /*
    |--------------------------------------------------------------------------
    | Close sponsor modal
    |--------------------------------------------------------------------------
    */

    function closeModal() {

        if (overlay.hidden) {
            return;
        }


        overlay.hidden = true;

        document.body.style.overflow = previousBodyOverflow;


        if (previousFocus && document.contains(previousFocus)) {
            previousFocus.focus();
        }

    }


    /*
    |--------------------------------------------------------------------------
    | Attach opening buttons
    |--------------------------------------------------------------------------
    */

    document.querySelectorAll('[data-open-sponsor-events]').forEach(
        function (button) {

            button.addEventListener('click', function () {

                openModal(
                    button.dataset.sponsorId,
                    button
                );

            });

        }
    );


    /*
    |--------------------------------------------------------------------------
    | Close actions
    |--------------------------------------------------------------------------
    */

    closeButton.addEventListener('click', closeModal);

    footerCloseButton.addEventListener('click', closeModal);


    // Clicking outside the modal closes it.

    overlay.addEventListener('click', function (event) {

        if (event.target === overlay) {
            closeModal();
        }

    });


    // Escape key closes the modal.

    document.addEventListener('keydown', function (event) {

        if (!overlay.hidden && event.key === 'Escape') {

            event.preventDefault();

            closeModal();

        }

    });


    // Keep keyboard focus inside the open modal.

    modal.addEventListener('keydown', function (event) {

        if (event.key !== 'Tab') {
            return;
        }

        const focusable = modal.querySelectorAll(
            'button:not(:disabled), [href], [tabindex]:not([tabindex="-1"])'
        );

        if (!focusable.length) {
            return;
        }

        const first = focusable[0];

        const last = focusable[focusable.length - 1];


        if (event.shiftKey && document.activeElement === first) {

            event.preventDefault();

            last.focus();

        } else if (
            !event.shiftKey &&
            document.activeElement === last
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

$title = $pageHeading . ' — HB FITNESS';

require __DIR__ . '/../../layout_admin.php';
