<?php
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$timezone = new DateTimeZone(Event::TIMEZONE);
$now = new DateTimeImmutable('now', $timezone);
$preparedEvents = [];
$sponsorStats = [];
$upcomingCount = 0;
$registrationCount = 0;
$sponsoredEventCount = 0;

foreach ($sponsors as $sponsorDetails) {
    $sponsor = $sponsorDetails['sponsor'];
    $sponsorStats[(string) $sponsor->getId()] = [
        'id' => $sponsor->getId(),
        'name' => $sponsor->getName(),
        'logo' => $sponsor->getLogo(),
        'eventCount' => (int) $sponsorDetails['eventsCount'],
    ];
    $sponsoredEventCount += (int) $sponsorDetails['eventsCount'];
}

foreach ($events as $details) {
    $event = $details['event'];
    $eventDate = new DateTimeImmutable($event->getEventDate(), $timezone);
    $isUpcoming = $eventDate > $now;
    $registrations = (int) $details['registrationsCount'];
    $capacity = $event->getCapacity();
    $remaining = max(0, $capacity - $registrations);
    $sponsorName = $details['sponsorName'];
    $sponsorLogo = $details['sponsorLogo'];

    $registrationCount += $registrations;
    if ($isUpcoming) {
        $upcomingCount++;
    }

    $preparedEvents[] = [
        'event' => $event,
        'date' => $eventDate,
        'isUpcoming' => $isUpcoming,
        'registrations' => $registrations,
        'capacity' => $capacity,
        'remaining' => $remaining,
        'sponsorName' => $sponsorName,
        'sponsorLogo' => $sponsorLogo,
    ];
}

uasort($sponsorStats, static function (array $left, array $right): int {
    $byEventCount = $right['eventCount'] <=> $left['eventCount'];
    return $byEventCount !== 0 ? $byEventCount : strcasecmp($left['name'], $right['name']);
});

$totalEvents = count($preparedEvents);
ob_start();
?>
<div class="events-page">
    <div class="container events-container py-5">
        <header class="events-hero">
            <div class="events-hero-copy">
                <p class="events-eyebrow"><span></span><?= tr('Move together') ?></p>
                <h1><?= tr('Events') ?><span><?= tr('that inspire you.') ?></span></h1>
                <p class="events-hero-description">
                    <?= tr('Discover fitness events, community challenges, and experiences made to keep you moving.') ?>
                </p>
                <div class="events-hero-note">
                    <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                    <span><?= tr('Tunis local time') ?></span>
                    <span class="events-note-divider" aria-hidden="true"></span>
                    <span><?= tr('New experiences, stronger community') ?></span>
                </div>
            </div>
            <div class="events-hero-art" aria-hidden="true">
                <div class="events-orbit events-orbit-one"></div>
                <div class="events-orbit events-orbit-two"></div>
                <div class="events-orbit events-orbit-three"></div>
                <div class="events-hero-mark"><i class="fa-solid fa-person-running"></i></div>
                <span class="events-hero-float events-float-top"><i class="fa-solid fa-bolt"></i> <?= tr('Show up') ?></span>
                <span class="events-hero-float events-float-bottom"><i class="fa-solid fa-heart-pulse"></i> <?= tr('Feel stronger') ?></span>
            </div>
        </header>

        <section class="events-metrics" aria-label="<?= $escape(tr('Event overview')) ?>">
            <article class="events-metric">
                <span class="events-metric-icon"><i class="fa-regular fa-calendar-check" aria-hidden="true"></i></span>
                <div><strong><?= $totalEvents ?></strong><span><?= tr('Total events') ?></span></div>
            </article>
            <article class="events-metric">
                <span class="events-metric-icon"><i class="fa-solid fa-arrow-trend-up" aria-hidden="true"></i></span>
                <div><strong><?= $upcomingCount ?></strong><span><?= tr('Upcoming events') ?></span></div>
            </article>
            <article class="events-metric">
                <span class="events-metric-icon"><i class="fa-solid fa-people-group" aria-hidden="true"></i></span>
                <div><strong><?= $registrationCount ?></strong><span><?= tr('Community registrations') ?></span></div>
            </article>
            <article class="events-metric">
                <span class="events-metric-icon"><i class="fa-solid fa-handshake" aria-hidden="true"></i></span>
                <div><strong><?= count($sponsorStats) ?></strong><span><?= tr('Event sponsors') ?></span></div>
            </article>
        </section>

        <section class="events-sponsors-section" aria-labelledby="events-sponsors-title">
            <div class="events-section-heading">
                <div>
                    <p class="events-eyebrow"><span></span><?= tr('Community partners') ?></p>
                    <h2 id="events-sponsors-title"><?= tr('Events by sponsor') ?></h2>
                </div>
                <?php if ($sponsorStats !== []): ?>
                    <span class="events-section-total">
                        <?= $sponsoredEventCount ?> <?= $sponsoredEventCount === 1 ? tr('sponsored event') : tr('sponsored events') ?>
                    </span>
                <?php endif; ?>
            </div>

            <?php if ($sponsorStats === []): ?>
                <div class="events-sponsors-empty">
                    <i class="fa-regular fa-handshake" aria-hidden="true"></i>
                    <span><?= tr('Sponsors will appear here when they are linked to events.') ?></span>
                </div>
            <?php else: ?>
                <div class="events-sponsor-grid">
                    <?php foreach ($sponsorStats as $sponsor): ?>
                        <?php
                        $logoIsValid = is_string($sponsor['logo'])
                            && $sponsor['logo'] !== ''
                            && EventModuleRequest::validLogo($sponsor['logo']);
                        $sponsorInitial = mb_strtoupper(mb_substr($sponsor['name'], 0, 1, 'UTF-8'), 'UTF-8');
                        ?>
                        <a class="events-sponsor-card"
                           href="index.php?action=sponsor&amp;id=<?= $sponsor['id'] ?>"
                           aria-label="<?= $escape(tr('Explore sponsor')) ?>: <?= $escape($sponsor['name']) ?>">
                            <span class="events-sponsor-avatar">
                                <?php if ($logoIsValid): ?>
                                    <img src="<?= $escape($sponsor['logo']) ?>" alt="">
                                <?php else: ?>
                                    <span><?= $escape($sponsorInitial) ?></span>
                                <?php endif; ?>
                            </span>
                            <span class="events-sponsor-name">
                                <strong><?= $escape($sponsor['name']) ?></strong>
                                <small><?= tr('Community partner') ?></small>
                            </span>
                            <span class="events-sponsor-count">
                                <strong><?= $sponsor['eventCount'] ?></strong>
                                <small><?= $sponsor['eventCount'] === 1 ? tr('event') : tr('events') ?></small>
                            </span>
                            <i class="fa-solid fa-arrow-up-right-from-square events-sponsor-arrow" aria-hidden="true"></i>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="events-listing" data-events-explorer aria-labelledby="events-list-title">
            <div class="events-listing-heading">
                <div>
                    <p class="events-eyebrow"><span></span><?= tr('Find your next challenge') ?></p>
                    <h2 id="events-list-title"><?= tr('Explore events') ?></h2>
                </div>
                <label class="events-search">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <span class="visually-hidden"><?= tr('Search events') ?></span>
                    <input type="search" data-event-search
                           placeholder="<?= $escape(tr('Search by event, location, or sponsor')) ?>"
                           autocomplete="off">
                </label>
            </div>

            <div class="events-toolbar">
                <div class="events-filter-group" role="group" aria-label="<?= $escape(tr('Filter events')) ?>">
                    <button type="button" class="events-filter is-active" data-event-filter="all" aria-pressed="true">
                        <?= tr('All events') ?><span><?= $totalEvents ?></span>
                    </button>
                    <button type="button" class="events-filter" data-event-filter="upcoming" aria-pressed="false">
                        <?= tr('Upcoming') ?><span><?= $upcomingCount ?></span>
                    </button>
                    <button type="button" class="events-filter" data-event-filter="past" aria-pressed="false">
                        <?= tr('Past events') ?><span><?= $totalEvents - $upcomingCount ?></span>
                    </button>
                </div>
                <p class="events-results-count" role="status" aria-live="polite">
                    <strong data-events-visible-count><?= $totalEvents ?></strong>
                    <?= tr('of') ?> <?= $totalEvents ?> <?= tr('events') ?>
                </p>
            </div>

            <?php if ($preparedEvents === []): ?>
                <div class="events-empty-state">
                    <span class="events-empty-icon"><i class="fa-regular fa-calendar" aria-hidden="true"></i></span>
                    <h3><?= tr('A new challenge is on the way') ?></h3>
                    <p><?= tr('There are no events to show right now. Check back soon for the next community experience.') ?></p>
                </div>
            <?php else: ?>
                <div class="events-grid" data-event-grid>
                    <?php foreach ($preparedEvents as $item): ?>
                        <?php
                        $event = $item['event'];
                        $description = trim($event->getDescription());
                        if (mb_strlen($description, 'UTF-8') > 126) {
                            $description = mb_substr($description, 0, 123, 'UTF-8') . '…';
                        }
                        $searchText = implode(' ', [
                            $event->getTitle(),
                            $event->getLocation(),
                            (string) ($item['sponsorName'] ?? ''),
                        ]);
                        $capacity = $item['capacity'];
                        $progress = $capacity > 0
                            ? min(100, (int) round($item['registrations'] / $capacity * 100))
                            : 0;
                        $canRegister = $item['isUpcoming'] && $capacity > 0 && $item['remaining'] > 0;
                        $logoIsValid = is_string($item['sponsorLogo'])
                            && $item['sponsorLogo'] !== ''
                            && EventModuleRequest::validLogo($item['sponsorLogo']);
                        $sponsorInitial = is_string($item['sponsorName']) && $item['sponsorName'] !== ''
                            ? mb_strtoupper(mb_substr($item['sponsorName'], 0, 1, 'UTF-8'), 'UTF-8')
                            : '';
                        ?>
                        <article class="events-card"
                                 data-event-card
                                 data-event-state="<?= $item['isUpcoming'] ? 'upcoming' : 'past' ?>"
                                 data-event-search="<?= $escape($searchText) ?>">
                            <div class="events-card-top">
                                <div class="events-date-tile">
                                    <span><?= $escape(tr($item['date']->format('M'))) ?></span>
                                    <strong><?= $escape($item['date']->format('d')) ?></strong>
                                    <small><?= $escape($item['date']->format('Y')) ?></small>
                                </div>
                                <span class="events-status <?= $item['isUpcoming'] ? 'is-upcoming' : 'is-past' ?>">
                                    <span aria-hidden="true"></span>
                                    <?= $item['isUpcoming'] ? tr('Upcoming') : tr('Past event') ?>
                                </span>
                            </div>

                            <div class="events-card-content">
                                <h3><?= $escape($event->getTitle()) ?></h3>
                                <?php if ($description !== ''): ?>
                                    <p class="events-card-description"><?= $escape($description) ?></p>
                                <?php endif; ?>

                                <div class="events-card-details">
                                    <span>
                                        <i class="fa-regular fa-clock" aria-hidden="true"></i>
                                        <time datetime="<?= $escape(str_replace(' ', 'T', $event->getEventDate())) ?>">
                                            <?= $escape(tr($item['date']->format('D'))) ?>،
                                            <?= $escape($item['date']->format('j')) ?>
                                            <?= $escape(tr($item['date']->format('M'))) ?>
                                            · <?= $escape($item['date']->format('H:i')) ?> <?= tr('(Tunis)') ?>
                                        </time>
                                    </span>
                                    <span>
                                        <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                                        <?= $escape($event->getLocation()) ?>
                                    </span>
                                </div>

                                <?php if ($item['sponsorName'] !== null): ?>
                                    <a class="events-card-sponsor"
                                       href="index.php?action=sponsor&amp;id=<?= $event->getSponsorId() ?>">
                                        <span class="events-card-sponsor-avatar">
                                            <?php if ($logoIsValid): ?>
                                                <img src="<?= $escape($item['sponsorLogo']) ?>" alt="">
                                            <?php else: ?>
                                                <?= $escape($sponsorInitial) ?>
                                            <?php endif; ?>
                                        </span>
                                        <span><small><?= tr('Presented with') ?></small><strong><?= $escape($item['sponsorName']) ?></strong></span>
                                    </a>
                                <?php endif; ?>
                            </div>

                            <div class="events-card-footer">
                                <div class="events-capacity">
                                    <div class="events-capacity-label">
                                        <span>
                                            <?php if (!$item['isUpcoming']): ?>
                                                <?= tr('Event ended') ?>
                                            <?php elseif ($capacity === 0): ?>
                                                <?= tr('Registration closed') ?>
                                            <?php elseif ($item['remaining'] === 0): ?>
                                                <?= tr('Full') ?>
                                            <?php else: ?>
                                                <?= $item['remaining'] ?> <?= tr('spots remaining') ?>
                                            <?php endif; ?>
                                        </span>
                                        <small><?= $item['registrations'] ?> / <?= $capacity > 0 ? $capacity : '—' ?> <?= tr('registered') ?></small>
                                    </div>
                                    <div class="events-capacity-track"
                                         role="progressbar"
                                         aria-label="<?= $escape(tr('Event registrations')) ?>"
                                         aria-valuemin="0"
                                         aria-valuemax="<?= max(1, $capacity) ?>"
                                         aria-valuenow="<?= min($item['registrations'], max(1, $capacity)) ?>">
                                        <span style="width: <?= $progress ?>%"></span>
                                    </div>
                                </div>
                                <a class="events-view-button" href="index.php?action=event&amp;id=<?= $event->getId() ?>"
                                   aria-label="<?= $escape(tr('View event')) ?>: <?= $escape($event->getTitle()) ?>">
                                    <?= tr('View event') ?>
                                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
                <div class="events-no-results" data-events-empty hidden>
                    <i class="fa-solid fa-filter-circle-xmark" aria-hidden="true"></i>
                    <strong><?= tr('No events match your filters.') ?></strong>
                    <span><?= tr('Try another search or choose a different time period.') ?></span>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>
<?php
$content = (string) ob_get_clean();
$title = 'Events — HB FITNESS';
require __DIR__ . '/../../layout.php';
