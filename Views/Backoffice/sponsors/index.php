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

<style>

/* =========================================================
   SPONSOR INTELLIGENCE CENTER
========================================================= */

.sic {
    --sic-bg: #19191d;
    --sic-card: #202024;
    --sic-card-light: #28282e;
    --sic-border: rgba(255,255,255,.09);
    --sic-pink: #c52b60;
    --sic-pink-light: #e8b5cb;
    --sic-muted: #9999a5;
    color: #fff;
}

.sic * {
    box-sizing: border-box;
}

.sic button,
.sic input,
.sic select {
    font: inherit;
}

.sic button:focus-visible,
.sic input:focus-visible,
.sic select:focus-visible {
    outline: 2px solid var(--sic-pink-light);
    outline-offset: 3px;
}

/* =========================================================
   HERO
========================================================= */

.sic-hero {
    position: relative;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    flex-wrap: wrap;

    padding: 28px 30px;
    margin-bottom: 23px;

    border: 1px solid rgba(232,181,203,.15);
    border-radius: 17px;

    background:
        radial-gradient(
            circle at 90% 15%,
            rgba(197,43,96,.2),
            transparent 35%
        ),
        linear-gradient(120deg,#211b21,#19191d);
}

.sic-hero-copy {
    min-width: 0;
}

.sic-eyebrow {
    display: flex;
    align-items: center;
    gap: 9px;

    margin-bottom: 9px;

    color: var(--sic-pink-light);
    font-size: 10px;
    font-weight: 900;
    letter-spacing: 2px;
}

.sic-eyebrow-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: #e64d7b;
    box-shadow: 0 0 12px rgba(230,77,123,.7);
}

.sic-hero h1 {
    margin: 0;
    font-size: clamp(23px,3vw,32px);
    font-weight: 900;
    letter-spacing: -.7px;
}

.sic-hero p {
    margin: 9px 0 0;
    color: #aaa;
    font-size: 13px;
}

.sic-hero-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px;
}

.sic-primary-action {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;

    min-height: 45px;
    padding: 11px 19px;

    border: 0;
    border-radius: 10px;

    background: linear-gradient(110deg,#a70b43,#e13b68);
    color: white;
    font-size: 13px;
    font-weight: 800;
    text-decoration: none;

    transition: transform .2s, filter .2s;
}

.sic-primary-action:hover {
    color: white;
    filter: brightness(1.14);
    transform: translateY(-2px);
}

/* =========================================================
   STATISTICS
========================================================= */

.sic-stats {
    display: grid;
    grid-template-columns: repeat(4,minmax(0,1fr));
    gap: 15px;
    margin-bottom: 25px;
}

.sic-stat {
    position: relative;
    overflow: hidden;
    min-width: 0;

    padding: 19px;

    border: 1px solid var(--sic-border);
    border-radius: 14px;

    background: var(--sic-card);

    transition: transform .2s, border-color .2s;
}

.sic-stat:hover {
    transform: translateY(-3px);
    border-color: rgba(232,181,203,.3);
}

.sic-stat-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}

.sic-stat-label {
    color: #aaa;
    font-size: 11px;
    font-weight: 700;
}

.sic-stat-icon {
    display: grid;
    place-items: center;
    flex-shrink: 0;

    width: 37px;
    height: 37px;

    border: 1px solid rgba(232,181,203,.15);
    border-radius: 11px;

    background: rgba(143,36,87,.17);
    color: var(--sic-pink-light);
    font-size: 17px;
}

.sic-stat-value {
    margin-top: 12px;
    font-size: 29px;
    font-weight: 900;
    line-height: 1.1;
}

.sic-stat-description {
    margin-top: 8px;
    color: #83838e;
    font-size: 10px;
}

/* =========================================================
   NETWORK OVERVIEW
========================================================= */

.sic-overview {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    flex-wrap: wrap;

    padding: 17px 21px;
    margin-bottom: 26px;

    border: 1px solid var(--sic-border);
    border-radius: 13px;
    background: #1d1d21;
}

.sic-overview-info h3 {
    margin: 0;
    font-size: 13px;
    font-weight: 800;
}

.sic-overview-info p {
    margin: 5px 0 0;
    color: #999;
    font-size: 11px;
}

.sic-overview-progress {
    width: min(280px,100%);
}

.sic-overview-progress-heading {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 8px;
    font-size: 11px;
}

.sic-overview-progress-heading span {
    color: #aaa;
}

.sic-overview-progress-heading strong {
    color: var(--sic-pink-light);
}

.sic-progress-track {
    height: 7px;
    overflow: hidden;
    border-radius: 20px;
    background: rgba(255,255,255,.11);
}

.sic-progress-fill {
    height: 100%;
    border-radius: inherit;
    background: linear-gradient(90deg,#8f2457,#ed477b);
    transition: width .6s ease;
}

/* =========================================================
   TOOLBAR
========================================================= */

.sic-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 17px;
}

.sic-toolbar-title {
    font-size: 17px;
    font-weight: 900;
}

.sic-toolbar-subtitle {
    margin-top: 5px;
    color: #92929c;
    font-size: 11px;
}

.sic-toolbar-controls {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 9px;
}

.sic-search-wrap {
    position: relative;
}

.sic-search-icon {
    position: absolute;
    left: 13px;
    top: 50%;
    transform: translateY(-50%);
    color: #9696a0;
    pointer-events: none;
}

.sic-search {
    width: 260px;
    min-height: 42px;
    padding: 9px 13px 9px 38px;

    border: 1px solid #3a3a43;
    border-radius: 9px;

    outline: none;
    background: #202024;
    color: white;
    font-size: 12px;
}

.sic-search:focus,
.sic-select:focus {
    border-color: var(--sic-pink);
    box-shadow: 0 0 0 3px rgba(197,43,96,.13);
}

.sic-search::placeholder {
    color: #777781;
}

.sic-select {
    min-height: 42px;
    padding: 9px 12px;
    border: 1px solid #3a3a43;
    border-radius: 9px;
    outline: none;
    background: #202024;
    color: #eee;
    font-size: 11px;
}

.sic-filter-row {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 17px;
}

.sic-filter {
    min-height: 34px;
    padding: 7px 13px;

    border: 1px solid #393941;
    border-radius: 25px;

    background: #202024;
    color: #aaa;
    font-size: 11px;
    font-weight: 800;

    cursor: pointer;
    transition: .2s;
}

.sic-filter:hover,
.sic-filter.is-active {
    border-color: var(--sic-pink);
    background: rgba(143,36,87,.28);
    color: white;
}

.sic-filter-count {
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
   SPONSOR GRID
========================================================= */

.sic-grid {
    display: grid;
    grid-template-columns: repeat(3,minmax(0,1fr));
    gap: 18px;
}

.sic-card {
    min-width: 0;
    overflow: hidden;

    border: 1px solid var(--sic-border);
    border-radius: 15px;

    background: var(--sic-card);

    transition:
        transform .22s ease,
        border-color .22s ease,
        box-shadow .22s ease;
}

.sic-card:hover {
    transform: translateY(-4px);
    border-color: rgba(232,181,203,.3);
    box-shadow: 0 15px 35px rgba(0,0,0,.2);
}

.sic-card[hidden] {
    display: none !important;
}

.sic-card-main {
    padding: 21px;
}

/* =========================================================
   SPONSOR IDENTITY
========================================================= */

.sic-identity {
    display: flex;
    align-items: center;
    gap: 14px;
    min-width: 0;
}

.sic-logo {
    display: grid;
    place-items: center;
    flex-shrink: 0;

    width: 67px;
    height: 67px;
    overflow: hidden;

    border: 1px solid rgba(232,181,203,.22);
    border-radius: 15px;

    background: linear-gradient(145deg,#29232a,#151519);
    color: #f1c5d5;

    font-size: 22px;
    font-weight: 900;
}

.sic-logo img {
    display: block;
    width: 100%;
    height: 100%;
    padding: 5px;
    object-fit: contain;
    background: white;
}

.sic-identity-info {
    flex: 1;
    min-width: 0;
}

.sic-identity-info h3 {
    overflow-wrap: anywhere;
    margin: 0;
    font-size: 16px;
    font-weight: 900;
}

.sic-email {
    overflow-wrap: anywhere;
    margin-top: 7px;
    color: #9c9ca5;
    font-size: 11px;
}

.sic-website {
    overflow-wrap: anywhere;
    display: inline-block;
    margin-top: 5px;
    color: var(--sic-pink-light);
    font-size: 10px;
    text-decoration: none;
}

.sic-website:hover {
    color: white;
}

.sic-status {
    display: inline-flex;
    flex-shrink: 0;
    align-items: center;
    gap: 6px;

    padding: 6px 9px;
    border-radius: 20px;

    background: rgba(39,174,96,.13);
    color: #76d7a0;
    font-size: 9px;
    font-weight: 900;
    letter-spacing: .4px;
}

.sic-status.no-events {
    background: rgba(255,255,255,.07);
    color: #aaa;
}

.sic-status-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: currentColor;
}

/* =========================================================
   CARD STATISTICS
========================================================= */

.sic-metrics {
    display: grid;
    grid-template-columns: repeat(3,minmax(0,1fr));
    gap: 9px;
    margin-top: 22px;
}

.sic-metric {
    min-width: 0;
    padding: 12px;

    border: 1px solid rgba(255,255,255,.055);
    border-radius: 10px;
    background: var(--sic-card-light);
}

.sic-metric-label {
    color: #9999a3;
    font-size: 9px;
    font-weight: 700;
}

.sic-metric-value {
    overflow-wrap: anywhere;
    margin-top: 7px;
    color: white;
    font-size: 20px;
    font-weight: 900;
}

.sic-metric-caption {
    margin-top: 3px;
    color: #7f7f89;
    font-size: 9px;
}

/* =========================================================
   CARD PERFORMANCE
========================================================= */

.sic-performance {
    margin-top: 18px;
}

.sic-performance-heading {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 8px;
    font-size: 10px;
}

.sic-performance-heading span {
    color: #a4a4ad;
}

.sic-performance-heading strong {
    color: var(--sic-pink-light);
}

.sic-performance-track {
    height: 7px;
    overflow: hidden;
    border-radius: 20px;
    background: rgba(255,255,255,.1);
}

.sic-performance-fill {
    height: 100%;
    border-radius: inherit;
    background: linear-gradient(90deg,#8f2457,#e74777);
}

/* =========================================================
   CARD FOOTER / ACTIONS
========================================================= */

.sic-card-footer {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;

    padding: 14px 19px;

    border-top: 1px solid rgba(255,255,255,.07);
    background: rgba(0,0,0,.12);
}

.sic-action {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;

    min-height: 35px;
    padding: 8px 12px;

    border: 1px solid #414149;
    border-radius: 8px;

    background: #29292e;
    color: #eee;

    font-size: 10px;
    font-weight: 800;
    text-decoration: none;
    cursor: pointer;

    transition: .2s;
}

.sic-action:hover {
    border-color: var(--sic-pink);
    background: #353038;
    color: white;
}

.sic-action.primary {
    border-color: transparent;
    background: linear-gradient(110deg,#a90b43,#df3868);
    color: white;
}

.sic-action.primary:hover {
    filter: brightness(1.13);
}

.sic-action.more {
    width: 35px;
    padding: 0;
    font-size: 19px;
}

.sic-card-menu {
    position: relative;
    margin-left: auto;
}

.sic-menu-panel {
    position: absolute;
    right: 0;
    bottom: 43px;
    z-index: 30;
    width: 215px;
    padding: 12px;

    border: 1px solid #44444c;
    border-radius: 11px;
    background: #25252a;

    box-shadow: 0 12px 30px rgba(0,0,0,.4);
}

.sic-menu-panel form {
    margin: 0;
}

.sic-delete {
    width: 100%;
    min-height: 36px;
    border: 1px solid rgba(255,70,90,.25);
    border-radius: 8px;
    background: rgba(180,30,50,.13);
    color: #ff8490;
    font-size: 11px;
    font-weight: 800;
    cursor: pointer;
}

.sic-delete:hover {
    background: rgba(180,30,50,.28);
}

.sic-delete-note {
    margin: 0;
    color: #aaa;
    font-size: 10px;
    line-height: 1.6;
}

/* =========================================================
   EMPTY STATES
========================================================= */

.sic-empty {
    padding: 38px 20px;
    border: 1px dashed #45454e;
    border-radius: 15px;
    background: rgba(255,255,255,.015);
    color: #aaa;
    text-align: center;
}

.sic-empty h3 {
    margin: 12px 0 6px;
    color: white;
    font-size: 16px;
}

.sic-empty p {
    margin: 0;
    font-size: 12px;
}

.sic-empty[hidden] {
    display: none !important;
}

.sic-empty-icon {
    display: inline-grid;
    place-items: center;
    width: 55px;
    height: 55px;
    border-radius: 16px;
    background: rgba(143,36,87,.19);
    color: var(--sic-pink-light);
    font-size: 23px;
}

/* =========================================================
   RESPONSIVE
========================================================= */

@media(max-width:1100px) {
    .sic-stats {
        grid-template-columns: repeat(2,minmax(0,1fr));
    }

    .sic-grid {
        grid-template-columns: repeat(2,minmax(0,1fr));
    }
}

@media(max-width:700px) {
    .sic-grid {
        grid-template-columns: minmax(0,1fr);
    }

    .sic-hero {
        padding: 21px;
    }

    .sic-toolbar {
        align-items: stretch;
    }

    .sic-toolbar-controls {
        width: 100%;
    }

    .sic-search-wrap {
        flex: 1;
        min-width: 0;
    }

    .sic-search {
        width: 100%;
    }

    .sic-select {
        max-width: 145px;
    }

    .sic-overview {
        align-items: stretch;
    }

    .sic-overview-progress {
        width: 100%;
    }
}

@media(max-width:440px) {
    .sic-stats {
        gap: 9px;
    }

    .sic-stat {
        padding: 13px;
    }

    .sic-stat-value {
        font-size: 23px;
    }

    .sic-stat-icon {
        width: 30px;
        height: 30px;
        font-size: 14px;
    }

    .sic-card-main {
        padding: 15px;
    }

    .sic-identity {
        flex-wrap: wrap;
    }

    .sic-status {
        margin-left: auto;
    }

    .sic-metrics {
        gap: 6px;
    }

    .sic-metric {
        padding: 9px;
    }

    .sic-metric-value {
        font-size: 17px;
    }

    .sic-card-footer {
        gap: 6px;
        padding: 12px;
    }

    .sic-action {
        padding: 8px 9px;
        font-size: 9px;
    }
}

@media(prefers-reduced-motion:reduce) {
    .sic *,
    .sic *::before,
    .sic *::after {
        transition: none !important;
        animation: none !important;
    }
}



/* =========================================================
   PREMIUM LAYOUT ENHANCEMENTS — 3-COLUMN GRID + LIST VIEW
========================================================= */

.sic-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
    align-items: stretch;
}

.sic-card {
    display: flex;
    flex-direction: column;
    min-height: 100%;
}

.sic-card-main {
    display: flex;
    flex: 1;
    flex-direction: column;
}

.sic-performance {
    margin-top: auto;
    padding-top: 18px;
}

.sic-view-toggle {
    display: inline-flex;
    align-items: center;
    gap: 3px;
    padding: 3px;
    border: 1px solid #3a3a43;
    border-radius: 10px;
    background: #17171b;
}

.sic-view-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    min-height: 34px;
    padding: 7px 10px;
    border: 0;
    border-radius: 7px;
    background: transparent;
    color: #a9a9b2;
    font-size: 10px;
    font-weight: 800;
    cursor: pointer;
    transition: background .18s ease, color .18s ease;
}

.sic-view-button:hover {
    color: #fff;
}

.sic-view-button.is-active {
    background: rgba(143,36,87,.42);
    color: #fff;
    box-shadow: inset 0 0 0 1px rgba(232,181,203,.18);
}

/* Compact horizontal list mode. */
.sic-grid.is-list {
    grid-template-columns: minmax(0, 1fr);
    gap: 12px;
}

.sic-grid.is-list .sic-card {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    align-items: stretch;
}

.sic-grid.is-list .sic-card-main {
    display: grid;
    grid-template-columns: minmax(190px, 1.15fr) minmax(270px, 1.1fr) minmax(150px, .75fr);
    align-items: center;
    gap: 18px;
    padding: 17px 20px;
}

.sic-grid.is-list .sic-metrics {
    margin-top: 0;
}

.sic-grid.is-list .sic-performance {
    margin-top: 0;
    padding-top: 0;
}

.sic-grid.is-list .sic-card-footer {
    flex-direction: column;
    justify-content: center;
    align-items: stretch;
    min-width: 142px;
    padding: 14px;
    border-top: 0;
    border-left: 1px solid rgba(255,255,255,.07);
}

.sic-grid.is-list .sic-card-menu {
    margin-left: 0;
}

.sic-grid.is-list .sic-menu-panel {
    right: 42px;
    bottom: 0;
}

.sic-grid.is-list .sic-action {
    width: 100%;
}

.sic-filter[data-sic-filter="highutil"] {
    border-color: rgba(232,181,203,.18);
}

.sic-filter[data-sic-filter="highutil"].is-active {
    border-color: #c52b60;
    background: rgba(143,36,87,.3);
}

@media (max-width: 1280px) {
    .sic-grid:not(.is-list) {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 900px) {
    .sic-grid.is-list .sic-card {
        grid-template-columns: minmax(0, 1fr);
    }

    .sic-grid.is-list .sic-card-main {
        grid-template-columns: minmax(0, 1fr);
        gap: 16px;
    }

    .sic-grid.is-list .sic-card-footer {
        flex-direction: row;
        align-items: center;
        border-left: 0;
        border-top: 1px solid rgba(255,255,255,.07);
    }

    .sic-grid.is-list .sic-action {
        width: auto;
    }

    .sic-grid.is-list .sic-card-menu {
        margin-left: auto;
    }
}

@media (max-width: 700px) {
    .sic-grid:not(.is-list) {
        grid-template-columns: minmax(0, 1fr);
    }

    .sic-toolbar-controls {
        align-items: stretch;
    }

    .sic-view-toggle {
        width: fit-content;
    }
}

@media (max-width: 440px) {
    .sic-view-button {
        padding-inline: 8px;
    }
}

/* =========================================================
   PREMIUM SPONSOR EVENTS MODAL
   The modal sits outside .sic, so these styles are global.
========================================================= */

.sponsor-modal-overlay {
    position: fixed !important;
    inset: 0;
    z-index: 10500;
    display: grid;
    place-items: center;
    padding: clamp(12px, 3vw, 28px);
    overflow-y: auto;
    background: rgba(5, 5, 8, .82);
    backdrop-filter: blur(9px);
    -webkit-backdrop-filter: blur(9px);
    animation: sponsorOverlayIn .22s ease;
}

.sponsor-modal-overlay[hidden] {
    display: none !important;
}

@keyframes sponsorOverlayIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.sponsor-modal {
    display: flex;
    flex-direction: column;
    width: min(980px, 100%);
    max-height: calc(100vh - 48px);
    overflow: hidden;
    border: 1px solid rgba(232,181,203,.22);
    border-radius: 20px;
    background: #19191e;
    color: #fff;
    box-shadow: 0 30px 100px rgba(0,0,0,.65), 0 0 45px rgba(143,36,87,.10);
    animation: sponsorModalIn .28s ease;
}

@keyframes sponsorModalIn {
    from { opacity: 0; transform: translateY(16px) scale(.985); }
    to { opacity: 1; transform: translateY(0) scale(1); }
}

.sponsor-modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
    padding: 23px 27px;
    border-bottom: 1px solid rgba(255,255,255,.08);
    background: radial-gradient(circle at 90% 0%, rgba(143,36,87,.24), transparent 43%), #202024;
}

.sponsor-modal-eyebrow {
    margin-bottom: 7px;
    color: #e8b5cb;
    font-size: 10px;
    font-weight: 900;
    letter-spacing: 1.8px;
}

.sponsor-modal-header h2 {
    margin: 0;
    color: #fff;
    font-size: 22px;
    font-weight: 900;
}

.sponsor-modal-header p {
    margin: 7px 0 0;
    color: #a1a1ab;
    font-size: 12px;
    line-height: 1.5;
}

.sponsor-modal-close {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 42px;
    height: 42px;
    flex: 0 0 42px;
    border: 1px solid rgba(255,255,255,.13);
    border-radius: 11px;
    background: #29292f;
    color: #fff;
    font-size: 25px;
    line-height: 1;
    cursor: pointer;
    transition: background .2s ease, transform .2s ease, border-color .2s ease;
}

.sponsor-modal-close:hover {
    border-color: #e83d70;
    background: #8f2457;
    transform: rotate(90deg);
}

.sponsor-modal-layout {
    display: grid;
    grid-template-columns: 285px minmax(0, 1fr);
    min-height: 390px;
    max-height: min(62vh, 560px);
    overflow: hidden;
}

.sponsor-modal-sidebar {
    min-width: 0;
    padding: 22px 17px;
    overflow-y: auto;
    border-right: 1px solid rgba(255,255,255,.08);
    background: #151519;
}

.sponsor-modal-section-title {
    margin-bottom: 14px;
    color: #92929c;
    font-size: 10px;
    font-weight: 900;
    letter-spacing: 1.4px;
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
    gap: 7px;
    width: 100%;
    min-height: 72px;
    padding: 13px;
    border: 1px solid rgba(255,255,255,.08);
    border-radius: 11px;
    background: #222227;
    color: #fff;
    text-align: left;
    cursor: pointer;
    transition: background .2s ease, border-color .2s ease, transform .2s ease;
}

.sponsor-modal-event-button:hover {
    border-color: rgba(232,181,203,.42);
    background: #2d252c;
    transform: translateX(2px);
}

.sponsor-modal-event-button.is-active {
    border-color: #c52b60;
    background: linear-gradient(110deg, rgba(143,36,87,.32), rgba(143,36,87,.08));
    box-shadow: inset 3px 0 #e83d70;
}

.sponsor-modal-event-title {
    color: #fff;
    font-size: 12px;
    font-weight: 800;
    line-height: 1.5;
}

.sponsor-modal-event-date {
    color: #a1a1ab;
    font-size: 10px;
}

.sponsor-modal-details {
    min-width: 0;
    padding: 27px;
    overflow-y: auto;
    background: radial-gradient(circle at 95% 0%, rgba(143,36,87,.08), transparent 42%), #1b1b20;
}

.sponsor-modal-empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    min-height: 310px;
    color: #999;
    text-align: center;
}

.sponsor-modal-empty[hidden],
#sponsorEventDetails[hidden] {
    display: none !important;
}

.sponsor-modal-empty-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 64px;
    height: 64px;
    margin-bottom: 16px;
    border: 1px solid rgba(232,181,203,.2);
    border-radius: 17px;
    background: rgba(143,36,87,.17);
    color: #e8b5cb;
    font-size: 26px;
}

.sponsor-modal-empty h3 {
    margin: 0 0 8px;
    color: #fff;
    font-size: 17px;
    font-weight: 800;
}

.sponsor-modal-empty p {
    max-width: 260px;
    color: #999;
    font-size: 12px;
    line-height: 1.6;
}

.sponsor-event-status {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 7px 11px;
    border: 1px solid rgba(232,181,203,.19);
    border-radius: 20px;
    background: rgba(143,36,87,.17);
    color: #e8b5cb;
    font-size: 9px;
    font-weight: 900;
    letter-spacing: .9px;
}

.sponsor-event-detail-title {
    margin: 17px 0 21px;
    color: #fff;
    font-size: clamp(19px, 2.5vw, 25px);
    font-weight: 900;
    line-height: 1.4;
    overflow-wrap: anywhere;
}

.sponsor-event-info-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 11px;
    margin-bottom: 18px;
}

.sponsor-event-info-card {
    min-width: 0;
    padding: 15px;
    border: 1px solid rgba(255,255,255,.08);
    border-radius: 11px;
    background: #25252b;
}

.sponsor-event-info-label {
    margin-bottom: 8px;
    color: #92929c;
    font-size: 9px;
    font-weight: 900;
    letter-spacing: .8px;
    text-transform: uppercase;
}

.sponsor-event-info-value {
    color: #fff;
    font-size: 13px;
    font-weight: 700;
    line-height: 1.5;
    overflow-wrap: anywhere;
}

.sponsor-event-stats {
    padding: 19px;
    border: 1px solid rgba(232,181,203,.17);
    border-radius: 13px;
    background: linear-gradient(120deg, rgba(143,36,87,.17), rgba(143,36,87,.04));
}

.sponsor-event-stats-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 14px;
    margin-bottom: 17px;
}

.sponsor-event-stats-label {
    margin-bottom: 7px;
    color: #aaaab3;
    font-size: 11px;
    font-weight: 700;
}

.sponsor-event-stats-number {
    color: #fff;
    font-size: 27px;
    font-weight: 900;
}

.sponsor-event-stats-number span {
    color: #999;
    font-size: 14px;
    font-weight: 600;
}

.sponsor-event-progress {
    height: 10px;
    overflow: hidden;
    border-radius: 30px;
    background: rgba(255,255,255,.12);
}

.sponsor-event-progress-bar {
    width: 0;
    height: 100%;
    border-radius: inherit;
    background: linear-gradient(90deg, #8f2457, #e83d70, #f28daa);
    box-shadow: 0 0 13px rgba(232,61,112,.28);
    transition: width .6s cubic-bezier(.2,.8,.2,1);
}

.sponsor-event-progress-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-top: 11px;
    color: #999;
    font-size: 11px;
}

.sponsor-event-progress-percentage {
    color: #f0a8c2;
    font-size: 13px;
    font-weight: 900;
}

.sponsor-modal-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    padding: 15px 25px;
    border-top: 1px solid rgba(255,255,255,.08);
    background: #202024;
}

.sponsor-modal-footer p {
    margin: 0;
    color: #888894;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: .5px;
}

.sponsor-modal-footer button {
    min-width: 96px;
    min-height: 38px;
    padding: 8px 16px;
    border: 0;
    border-radius: 9px;
    background: linear-gradient(110deg,#a70b43,#e13b68);
    color: #fff;
    font-size: 11px;
    font-weight: 800;
    cursor: pointer;
    transition: filter .2s ease, transform .2s ease;
}

.sponsor-modal-footer button:hover {
    filter: brightness(1.12);
    transform: translateY(-1px);
}

@media (max-width: 680px) {
    .sponsor-modal-overlay {
        padding: 10px;
    }

    .sponsor-modal {
        max-height: calc(100vh - 20px);
        border-radius: 15px;
    }

    .sponsor-modal-header {
        padding: 17px;
    }

    .sponsor-modal-header h2 {
        font-size: 19px;
    }

    .sponsor-modal-layout {
        grid-template-columns: minmax(0, 1fr);
        grid-template-rows: auto minmax(220px, 1fr);
        max-height: 72vh;
    }

    .sponsor-modal-sidebar {
        padding: 14px;
        border-right: 0;
        border-bottom: 1px solid rgba(255,255,255,.08);
    }

    .sponsor-modal-events-list {
        flex-direction: row;
        overflow-x: auto;
        padding-bottom: 5px;
    }

    .sponsor-modal-event-button {
        flex: 0 0 220px;
        min-height: 65px;
    }

    .sponsor-modal-details {
        padding: 18px;
    }

    .sponsor-modal-footer {
        padding: 12px 16px;
    }
}

@media (max-width: 390px) {
    .sponsor-event-info-grid {
        grid-template-columns: minmax(0, 1fr);
    }
}

@media (prefers-reduced-motion: reduce) {
    .sponsor-modal-overlay,
    .sponsor-modal,
    .sponsor-modal-close,
    .sponsor-modal-event-button,
    .sponsor-event-progress-bar,
    .sponsor-modal-footer button {
        animation: none !important;
        transition: none !important;
    }
}

</style>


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
                    style="width: <?= $overallCapacityUsage ?>%"
                ></div>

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
                    '~\A(?:Views/assets/images/[A-Za-z0-9][A-Za-z0-9._-]*\.(?:png|jpe?g|webp|gif|svg)|uploads/sponsors/[a-f0-9]{32}\.(?:png|jpg|webp))\z~i',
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
                                        onerror="this.hidden=true;this.nextElementSibling.hidden=false;"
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
                                    style="width: <?= $utilization ?>%"
                                ></div>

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

<script>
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
