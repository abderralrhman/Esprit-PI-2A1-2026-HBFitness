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

<style>

/* =========================================================
   HB FITNESS EVENT COMMAND CENTER
========================================================= */

.ecc {
    --ecc-bg: #19191e;
    --ecc-card: #202026;
    --ecc-card-light: #282830;
    --ecc-border: rgba(255,255,255,.085);
    --ecc-pink: #c52b60;
    --ecc-pink-light: #e8b5cb;
    --ecc-muted: #9999a5;

    color: white;
}

.ecc * {
    box-sizing: border-box;
}

.ecc button,
.ecc input,
.ecc select {
    font: inherit;
}

.ecc button:focus-visible,
.ecc input:focus-visible,
.ecc select:focus-visible,
.ecc a:focus-visible {
    outline: 2px solid var(--ecc-pink-light);
    outline-offset: 3px;
}


/* =========================================================
   HERO
========================================================= */

.ecc-hero {
    position: relative;
    overflow: hidden;

    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 22px;

    padding: 29px 31px;
    margin-bottom: 23px;

    border: 1px solid rgba(232,181,203,.16);
    border-radius: 17px;

    background:
        radial-gradient(
            circle at 90% 15%,
            rgba(197,43,96,.22),
            transparent 38%
        ),
        linear-gradient(120deg,#231b22,#19191e);
}

.ecc-hero-copy {
    min-width: 0;
}

.ecc-eyebrow {
    display: flex;
    align-items: center;
    gap: 9px;

    margin-bottom: 10px;

    color: var(--ecc-pink-light);
    font-size: 10px;
    font-weight: 900;
    letter-spacing: 2px;
}

.ecc-eyebrow-dot {
    width: 7px;
    height: 7px;

    border-radius: 50%;

    background: #e64d7b;

    box-shadow: 0 0 13px rgba(230,77,123,.8);
}

.ecc-hero h1 {
    margin: 0;

    color: white;

    font-size: clamp(23px,3vw,32px);
    font-weight: 900;
    letter-spacing: -.7px;
}

.ecc-hero p {
    margin: 9px 0 0;

    color: #aaa;
    font-size: 13px;
}

.ecc-hero-actions {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}

.ecc-add-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;

    min-height: 46px;
    padding: 11px 19px;

    border: 0;
    border-radius: 10px;

    background: linear-gradient(110deg,#a70b43,#e13b68);

    color: white;
    font-size: 13px;
    font-weight: 800;
    text-decoration: none;

    transition: .2s;
}

.ecc-add-button:hover {
    color: white;
    filter: brightness(1.13);
    transform: translateY(-2px);
}


/* =========================================================
   KPI STATISTICS
========================================================= */

.ecc-kpi-grid {
    display: grid;
    grid-template-columns: repeat(4,minmax(0,1fr));
    gap: 14px;

    margin-bottom: 22px;
}

.ecc-kpi {
    position: relative;
    overflow: hidden;

    min-width: 0;
    padding: 20px;

    border: 1px solid var(--ecc-border);
    border-radius: 14px;

    background: var(--ecc-card);

    transition: transform .2s,border-color .2s;
}

.ecc-kpi:hover {
    transform: translateY(-3px);
    border-color: rgba(232,181,203,.3);
}

.ecc-kpi-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}

.ecc-kpi-label {
    color: #aaa;
    font-size: 11px;
    font-weight: 700;
}

.ecc-kpi-icon {
    display: grid;
    place-items: center;

    flex-shrink: 0;

    width: 38px;
    height: 38px;

    border: 1px solid rgba(232,181,203,.13);
    border-radius: 11px;

    background: rgba(143,36,87,.19);
    color: var(--ecc-pink-light);

    font-size: 18px;
}

.ecc-kpi-value {
    margin-top: 13px;

    color: white;

    font-size: 30px;
    font-weight: 900;
    line-height: 1.1;
}

.ecc-kpi-description {
    margin-top: 8px;

    color: #858590;
    font-size: 10px;
}


/* =========================================================
   CAPACITY OVERVIEW
========================================================= */

.ecc-overview {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 20px;

    padding: 19px 22px;
    margin-bottom: 27px;

    border: 1px solid var(--ecc-border);
    border-radius: 13px;

    background: #1d1d22;
}

.ecc-overview-title {
    margin: 0;

    color: white;

    font-size: 14px;
    font-weight: 900;
}

.ecc-overview-description {
    margin-top: 6px;

    color: #999;
    font-size: 11px;
}

.ecc-overview-bar {
    width: min(300px,100%);
}

.ecc-overview-bar-heading {
    display: flex;
    justify-content: space-between;
    gap: 12px;

    margin-bottom: 9px;

    font-size: 11px;
}

.ecc-overview-bar-heading span {
    color: #aaa;
}

.ecc-overview-bar-heading strong {
    color: var(--ecc-pink-light);
}

.ecc-progress-track {
    height: 8px;

    overflow: hidden;
    border-radius: 20px;

    background: rgba(255,255,255,.11);
}

.ecc-progress-fill {
    height: 100%;

    border-radius: inherit;

    background: linear-gradient(
        90deg,
        #8f2457,
        #e74777
    );

    transition: width .6s ease;
}


/* =========================================================
   FILTER AND SEARCH
========================================================= */

.ecc-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 15px;

    margin-bottom: 17px;
}

.ecc-toolbar-title {
    color: white;
    font-size: 18px;
    font-weight: 900;
}

.ecc-toolbar-description {
    margin-top: 5px;
    color: #999;
    font-size: 11px;
}

.ecc-controls {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 9px;
}

.ecc-search-wrap {
    position: relative;
}

.ecc-search-icon {
    position: absolute;
    left: 13px;
    top: 50%;

    transform: translateY(-50%);

    color: #92929c;
    pointer-events: none;
}

.ecc-search {
    width: 275px;
    min-height: 42px;

    padding: 9px 13px 9px 37px;

    border: 1px solid #3c3c44;
    border-radius: 9px;

    outline: none;

    background: #202026;
    color: white;

    font-size: 12px;
}

.ecc-search::placeholder {
    color: #797983;
}

.ecc-search:focus,
.ecc-select:focus {
    border-color: var(--ecc-pink);
    box-shadow: 0 0 0 3px rgba(197,43,96,.13);
}

.ecc-select {
    min-height: 42px;
    max-width: 185px;

    padding: 9px 12px;

    border: 1px solid #3c3c44;
    border-radius: 9px;

    outline: none;

    background: #202026;
    color: #eee;

    font-size: 11px;
}

.ecc-filter-row {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;

    margin-bottom: 17px;
}

.ecc-filter {
    min-height: 35px;

    padding: 8px 14px;

    border: 1px solid #3b3b43;
    border-radius: 25px;

    background: #202026;
    color: #aaa;

    font-size: 11px;
    font-weight: 800;

    cursor: pointer;
    transition: .2s;
}

.ecc-filter:hover,
.ecc-filter.active {
    border-color: var(--ecc-pink);
    background: rgba(143,36,87,.3);
    color: white;
}

.ecc-filter-count {
    display: inline-grid;
    place-items: center;

    min-width: 19px;
    height: 19px;

    margin-left: 5px;
    padding: 0 4px;

    border-radius: 20px;

    background: rgba(255,255,255,.1);

    font-size: 9px;
}


/* =========================================================
   GRID / LIST VIEW SWITCH
========================================================= */

.ecc-view-switch {
    display: flex;
    align-items: center;
    gap: 4px;

    padding: 4px;

    border: 1px solid #383840;
    border-radius: 9px;

    background: #202026;
}

.ecc-view-button {
    display: grid;
    place-items: center;

    width: 34px;
    height: 32px;

    border: 0;
    border-radius: 6px;

    background: transparent;
    color: #aaa;

    cursor: pointer;
    font-size: 16px;
}

.ecc-view-button.active {
    background: #8f2457;
    color: white;
}


/* =========================================================
   EVENT GRID
========================================================= */

.ecc-grid {
    display: grid;
    grid-template-columns: repeat(3,minmax(0,1fr));
    gap: 17px;
}

.ecc-grid.list-view {
    grid-template-columns: minmax(0,1fr);
}

.ecc-card {
    display: flex;
    flex-direction: column;

    min-width: 0;
    overflow: hidden;

    border: 1px solid var(--ecc-border);
    border-radius: 15px;

    background: var(--ecc-card);

    transition:
        transform .22s ease,
        border-color .22s ease,
        box-shadow .22s ease;
}

.ecc-card:hover {
    transform: translateY(-4px);

    border-color: rgba(232,181,203,.3);

    box-shadow: 0 15px 35px rgba(0,0,0,.23);
}

.ecc-card[hidden] {
    display: none !important;
}


/* =========================================================
   EVENT VISUAL HEADER
========================================================= */

.ecc-card-banner {
    position: relative;
    overflow: hidden;

    display: flex;
    flex-direction: column;
    justify-content: space-between;

    min-height: 137px;

    padding: 17px 19px;

    background:
        radial-gradient(
            circle at 85% 20%,
            rgba(255,255,255,.13),
            transparent 28%
        ),
        linear-gradient(
            125deg,
            #54142f,
            #8f2457 55%,
            #bd3769
        );
}

.ecc-card-banner::before {
    content: '';

    position: absolute;

    width: 180px;
    height: 180px;

    right: -75px;
    bottom: -110px;

    border: 1px solid rgba(255,255,255,.17);
    border-radius: 50%;

    box-shadow:
        0 0 0 18px rgba(255,255,255,.035),
        0 0 0 38px rgba(255,255,255,.025);
}

.ecc-card-banner-top {
    position: relative;
    z-index: 1;

    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}

.ecc-event-reference {
    color: rgba(255,255,255,.78);

    font-size: 9px;
    font-weight: 900;
    letter-spacing: 1.7px;
}

.ecc-status {
    display: inline-flex;
    align-items: center;
    gap: 6px;

    padding: 7px 10px;

    border: 1px solid rgba(255,255,255,.23);
    border-radius: 25px;

    background: rgba(0,0,0,.16);
    color: white;

    font-size: 9px;
    font-weight: 900;
    letter-spacing: .6px;
}

.ecc-status-dot {
    width: 6px;
    height: 6px;

    border-radius: 50%;

    background: #8ff0ae;
}

.ecc-status.started .ecc-status-dot {
    background: #ffd166;
}

.ecc-banner-bottom {
    position: relative;
    z-index: 1;

    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 10px;
}

.ecc-banner-icon {
    color: rgba(255,255,255,.88);
    font-size: 34px;
    font-weight: 900;
    line-height: 1;
}

.ecc-banner-caption {
    color: rgba(255,255,255,.72);

    font-size: 9px;
    font-weight: 800;
    letter-spacing: 1px;
    text-align: right;
}


/* =========================================================
   EVENT CONTENT
========================================================= */

.ecc-card-content {
    display: flex;
    flex: 1;
    flex-direction: column;

    padding: 19px;
}

.ecc-event-title {
    margin: 0;

    color: white;

    font-size: 16px;
    font-weight: 900;
    line-height: 1.45;
}

.ecc-event-description {
    min-height: 34px;

    margin: 9px 0 16px;

    color: #9999a3;

    font-size: 11px;
    line-height: 1.6;
}


/* =========================================================
   SPONSOR BRANDING
========================================================= */

.ecc-sponsor-row {
    display: flex;
    align-items: center;
    gap: 10px;

    padding: 11px 12px;

    margin-bottom: 16px;

    border: 1px solid rgba(255,255,255,.06);
    border-radius: 10px;

    background: #27272d;
}

.ecc-sponsor-logo {
    display: grid;
    place-items: center;
    flex-shrink: 0;

    width: 37px;
    height: 37px;

    overflow: hidden;

    border: 1px solid rgba(232,181,203,.15);
    border-radius: 9px;

    background: #352832;
    color: var(--ecc-pink-light);

    font-size: 13px;
    font-weight: 900;
}

.ecc-sponsor-logo img {
    width: 100%;
    height: 100%;

    padding: 3px;

    object-fit: contain;
    background: white;
}

.ecc-sponsor-copy {
    flex: 1;
    min-width: 0;
}

.ecc-sponsor-label {
    color: #898994;

    font-size: 8px;
    font-weight: 900;
    letter-spacing: 1px;
}

.ecc-sponsor-name {
    overflow-wrap: anywhere;

    margin-top: 4px;

    color: white;

    font-size: 11px;
    font-weight: 800;
}

.ecc-no-sponsor {
    color: #888;
    font-size: 10px;
}


/* =========================================================
   EVENT INFORMATION
========================================================= */

.ecc-info-grid {
    display: grid;
    grid-template-columns: repeat(2,minmax(0,1fr));
    gap: 9px;

    margin-bottom: 17px;
}

.ecc-info {
    min-width: 0;

    padding: 11px;

    border: 1px solid rgba(255,255,255,.055);
    border-radius: 9px;

    background: #25252b;
}

.ecc-info-label {
    margin-bottom: 7px;

    color: #888894;

    font-size: 8px;
    font-weight: 900;
    letter-spacing: .8px;
}

.ecc-info-value {
    overflow-wrap: anywhere;

    color: #eee;

    font-size: 11px;
    font-weight: 700;
    line-height: 1.5;
}


/* =========================================================
   REGISTRATION ANALYTICS
========================================================= */

.ecc-registration {
    padding: 15px;

    border: 1px solid rgba(232,181,203,.12);
    border-radius: 11px;

    background:
        linear-gradient(
            120deg,
            rgba(143,36,87,.13),
            rgba(143,36,87,.035)
        );
}

.ecc-registration-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;

    margin-bottom: 12px;
}

.ecc-registration-label {
    color: #aaa;

    font-size: 10px;
    font-weight: 700;
}

.ecc-registration-number {
    color: white;

    font-size: 17px;
    font-weight: 900;
}

.ecc-registration-number span {
    color: #999;
    font-size: 10px;
    font-weight: 600;
}

.ecc-registration-track {
    height: 8px;

    overflow: hidden;
    border-radius: 20px;

    background: rgba(255,255,255,.12);
}

.ecc-registration-fill {
    height: 100%;

    border-radius: inherit;

    background: linear-gradient(
        90deg,
        #8f2457,
        #e74777,
        #f28daa
    );

    transition: width .5s ease;
}

.ecc-registration-bottom {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;

    margin-top: 10px;

    color: #999;
    font-size: 9px;
}

.ecc-registration-percent {
    color: var(--ecc-pink-light);
    font-weight: 900;
}


/* =========================================================
   COUNTDOWN
========================================================= */

.ecc-countdown {
    display: flex;
    align-items: center;
    gap: 8px;

    min-height: 35px;

    margin-top: 13px;

    color: #bdbdc5;
    font-size: 10px;
}

.ecc-countdown-icon {
    display: grid;
    place-items: center;

    width: 26px;
    height: 26px;

    border-radius: 8px;

    background: rgba(143,36,87,.17);
    color: var(--ecc-pink-light);

    font-size: 13px;
}

.ecc-countdown strong {
    color: white;
    font-weight: 800;
}

.ecc-countdown.started {
    color: #ffd166;
}


/* =========================================================
   EVENT ACTIONS
========================================================= */

.ecc-card-footer {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 7px;

    padding: 13px 16px;

    border-top: 1px solid rgba(255,255,255,.065);

    background: rgba(0,0,0,.12);
}

.ecc-action {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 5px;

    min-height: 34px;
    padding: 8px 10px;

    border: 1px solid #414149;
    border-radius: 8px;

    background: #29292f;
    color: #eee;

    font-size: 10px;
    font-weight: 800;
    text-decoration: none;
    cursor: pointer;

    transition: .2s;
}

.ecc-action:hover {
    border-color: var(--ecc-pink);
    background: #383039;
    color: white;
}

.ecc-action.primary {
    border-color: transparent;
    background: linear-gradient(110deg,#a70b43,#df3868);
    color: white;
}

.ecc-action.primary:hover {
    filter: brightness(1.14);
}


/* =========================================================
   DELETE MENU
========================================================= */

.ecc-delete-details {
    position: relative;
    margin-left: auto;
}

.ecc-delete-details summary {
    display: grid;
    place-items: center;

    width: 35px;
    height: 34px;

    border: 1px solid #414149;
    border-radius: 8px;

    background: #29292f;
    color: white;

    cursor: pointer;
    list-style: none;
}

.ecc-delete-details summary::-webkit-details-marker {
    display: none;
}

.ecc-delete-panel {
    position: absolute;
    right: 0;
    bottom: 42px;
    z-index: 30;

    width: 215px;
    padding: 12px;

    border: 1px solid #46464e;
    border-radius: 11px;

    background: #26262c;

    box-shadow: 0 12px 30px rgba(0,0,0,.4);
}

.ecc-delete-panel p {
    margin: 0 0 10px;
    color: #aaa;
    font-size: 10px;
    line-height: 1.5;
}

.ecc-delete-button {
    width: 100%;
    min-height: 35px;

    border: 1px solid rgba(255,80,90,.25);
    border-radius: 8px;

    background: rgba(180,30,50,.15);
    color: #ff929b;

    font-size: 10px;
    font-weight: 800;

    cursor: pointer;
}

.ecc-delete-button:hover {
    background: rgba(180,30,50,.3);
}


/* =========================================================
   LIST VIEW
========================================================= */

.ecc-grid.list-view .ecc-card {
    display: grid;
    grid-template-columns: 165px minmax(0,1fr);
}

.ecc-grid.list-view .ecc-card-banner {
    min-height: 100%;
}

.ecc-grid.list-view .ecc-banner-bottom {
    flex-direction: column;
    align-items: flex-start;
}

.ecc-grid.list-view .ecc-card-content {
    min-width: 0;
}

.ecc-grid.list-view .ecc-card-footer {
    grid-column: 1 / -1;
}

.ecc-grid.list-view .ecc-event-description {
    min-height: 0;
}


/* =========================================================
   EMPTY STATE
========================================================= */

.ecc-empty {
    padding: 40px 20px;

    border: 1px dashed #46464e;
    border-radius: 15px;

    background: rgba(255,255,255,.015);

    color: #aaa;
    text-align: center;
}

.ecc-empty[hidden] {
    display: none !important;
}

.ecc-empty-icon {
    display: inline-grid;
    place-items: center;

    width: 58px;
    height: 58px;

    border-radius: 17px;

    background: rgba(143,36,87,.19);
    color: var(--ecc-pink-light);

    font-size: 24px;
}

.ecc-empty h3 {
    margin: 14px 0 7px;

    color: white;
    font-size: 17px;
    font-weight: 900;
}

.ecc-empty p {
    margin: 0;
    font-size: 11px;
}


/* =========================================================
   RESPONSIVE
========================================================= */

@media(max-width:1200px) {

    .ecc-grid {
        grid-template-columns: repeat(2,minmax(0,1fr));
    }

}

@media(max-width:850px) {

    .ecc-kpi-grid {
        grid-template-columns: repeat(2,minmax(0,1fr));
    }

}

@media(max-width:650px) {

    .ecc-hero {
        padding: 21px;
    }

    .ecc-toolbar {
        align-items: stretch;
    }

    .ecc-controls {
        width: 100%;
    }

    .ecc-search-wrap {
        flex: 1;
        min-width: 0;
    }

    .ecc-search {
        width: 100%;
    }

    .ecc-select {
        max-width: 145px;
    }

    .ecc-overview {
        align-items: stretch;
    }

    .ecc-overview-bar {
        width: 100%;
    }

    .ecc-grid {
        grid-template-columns: minmax(0,1fr);
    }

    .ecc-grid.list-view .ecc-card {
        display: flex;
    }

    .ecc-grid.list-view .ecc-card-banner {
        min-height: 115px;
    }

}

@media(max-width:440px) {

    .ecc-kpi-grid {
        gap: 9px;
    }

    .ecc-kpi {
        padding: 13px;
    }

    .ecc-kpi-value {
        font-size: 23px;
    }

    .ecc-kpi-icon {
        width: 30px;
        height: 30px;
        font-size: 14px;
    }

    .ecc-card-content {
        padding: 15px;
    }

    .ecc-card-footer {
        gap: 6px;
        padding: 11px;
    }

    .ecc-action {
        padding: 8px;
        font-size: 9px;
    }

}

@media(prefers-reduced-motion:reduce) {

    .ecc *,
    .ecc *::before,
    .ecc *::after {
        animation: none !important;
        transition: none !important;
    }

}

</style>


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

<script>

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

</script>


<?php

$content = (string) ob_get_clean();

$pageHeading = 'Events';

$title = 'Event Command Center — HB FITNESS';

require __DIR__ . '/../../layout_admin.php';
