<?php
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$timezone = new DateTimeZone(Event::TIMEZONE);
$now = new DateTimeImmutable('now', $timezone);
$preparedEvents = [];
$sponsorStats = [];
$upcomingCount = 0;
$registrationCount = 0;
$sponsoredEventCount = 0;

foreach ($sponsorDetailsList as $sponsorDetails) {
    $sponsor = $sponsorDetails['sponsor'];
    $sponsorStats[(string) $sponsor->getId()] = [
        'id' => $sponsor->getId(),
        'name' => $sponsor->getName(),
        'logo' => $sponsor->getLogo(),
        'website' => $sponsor->getWebsite(),
        'contactEmail' => $sponsor->getContactEmail(),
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

        <?php if (($currentUser ?? null) && $currentUser->getRoleName() === 'admin'): ?>
            <section class="events-admin-panel" aria-label="<?= $escape(tr('Events & Sponsors')) ?>">
                <div class="events-admin-actions">
                    <button class="btn btn-hb-primary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#foEventCreatePanel" aria-expanded="false">
                        <i class="fa-solid fa-plus me-1" aria-hidden="true"></i><?= tr('New event') ?>
                    </button>
                    <button class="btn btn-hb-outline btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#foSponsorManagePanel" aria-expanded="false">
                        <i class="fa-solid fa-handshake me-1" aria-hidden="true"></i><?= tr('Manage Sponsors') ?>
                    </button>
                </div>

                <section class="collapse events-admin-form" id="foEventCreatePanel">
                    <h2><?= tr('Create event') ?></h2>
                    <form method="post" action="index.php?action=fo_create_event" class="row g-3" data-validate-form="event" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken ?? '') ?>">
                        <div class="col-md-6">
                            <label class="form-label text-silver" for="fo-event-title"><?= tr('Title') ?></label>
                            <input class="form-control" id="fo-event-title" name="title" maxlength="180" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-silver" for="fo-event-location"><?= tr('Location') ?></label>
                            <input class="form-control" id="fo-event-location" name="location" maxlength="180" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-silver" for="fo-event-date"><?= tr('Date & Time') ?></label>
                            <input class="form-control" id="fo-event-date" type="datetime-local" name="event_date" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label text-silver" for="fo-event-capacity"><?= tr('Capacity') ?></label>
                            <input class="form-control" id="fo-event-capacity" type="number" name="capacity" min="1" max="10000" value="30" required>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label text-silver" for="fo-event-sponsor"><?= tr('Sponsor') ?></label>
                            <select class="form-select" id="fo-event-sponsor" name="sponsor_id">
                                <option value=""><?= tr('No sponsor') ?></option>
                                <?php foreach ($sponsors as $sponsorOption): ?>
                                    <option value="<?= (int) $sponsorOption['id'] ?>"><?= $escape($sponsorOption['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label text-silver" for="fo-event-description"><?= tr('Description') ?></label>
                            <textarea class="form-control" id="fo-event-description" name="description" rows="3" required></textarea>
                        </div>
                        <div class="col-12">
                            <button class="btn btn-hb-primary btn-sm" type="submit"><?= tr('Create event') ?></button>
                        </div>
                    </form>
                </section>

                <section class="collapse events-admin-form" id="foSponsorManagePanel">
                    <h2><?= tr('Manage Sponsors') ?></h2>
                    <form method="post" action="index.php?action=fo_create_sponsor" class="row g-2 mb-3" data-validate-form="sponsor" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken ?? '') ?>">
                        <div class="col-md-4"><input class="form-control form-control-sm" name="name" placeholder="<?= $escape(tr('Sponsor name')) ?>" maxlength="120" required></div>
                        <div class="col-md-3"><input class="form-control form-control-sm" name="contact_email" type="email" placeholder="<?= $escape(tr('Contact email')) ?>" maxlength="150"></div>
                        <div class="col-md-3"><input class="form-control form-control-sm" name="website" type="url" placeholder="https://..." maxlength="500"></div>
                        <div class="col-md-2"><button class="btn btn-hb-primary btn-sm w-100" type="submit"><?= tr('Add Sponsor') ?></button></div>
                    </form>
                    <?php if ($sponsors !== []): ?>
                        <div class="events-admin-sponsor-list">
                            <?php foreach ($sponsors as $sponsorOption): ?>
                                <?php $sponsorDetails = $sponsorStats[(string) $sponsorOption['id']] ?? []; ?>
                                <div class="events-admin-sponsor-row">
                                    <form method="post" action="index.php?action=fo_update_sponsor&amp;id=<?= (int) $sponsorOption['id'] ?>" class="events-admin-sponsor-edit" data-validate-form="sponsor" novalidate>
                                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken ?? '') ?>">
                                        <input type="hidden" name="logo" value="<?= $escape((string) ($sponsorDetails['logo'] ?? '')) ?>">
                                        <input type="hidden" name="website" value="<?= $escape((string) ($sponsorDetails['website'] ?? '')) ?>">
                                        <input type="hidden" name="contact_email" value="<?= $escape((string) ($sponsorDetails['contactEmail'] ?? '')) ?>">
                                        <input class="form-control form-control-sm" name="name" value="<?= $escape($sponsorOption['name']) ?>" maxlength="120" required aria-label="<?= $escape(tr('Sponsor name')) ?>">
                                        <button class="btn btn-hb-outline btn-sm" type="submit"><?= tr('Update') ?></button>
                                    </form>
                                    <form method="post" action="index.php?action=fo_delete_sponsor&amp;id=<?= (int) $sponsorOption['id'] ?>" data-confirm="<?= $escape(tr('Delete this sponsor?')) ?>">
                                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken ?? '') ?>">
                                        <button class="btn btn-hb-danger btn-sm" type="submit" aria-label="<?= $escape(tr('Delete')) ?> <?= $escape($sponsorOption['name']) ?>">
                                            <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
            </section>
        <?php endif; ?>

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
                                <h3><?= $escape(tr_content($event->getTitle())) ?></h3>
                                <?php if ($description !== ''): ?>
                                    <p class="events-card-description"><?= $escape(tr_content($description)) ?></p>
                                <?php endif; ?>

                                <div class="events-card-details">
                                    <span>
                                        <i class="fa-regular fa-clock" aria-hidden="true"></i>
                                        <time datetime="<?= $escape(str_replace(' ', 'T', $event->getEventDate())) ?>">
                                            <?= $escape(tr($item['date']->format('D'))) ?>,
                                            <?= $escape($item['date']->format('j')) ?>
                                            <?= $escape(tr($item['date']->format('M'))) ?>
                                            · <?= $escape($item['date']->format('H:i')) ?> <?= tr('(Tunis)') ?>
                                        </time>
                                    </span>
                                    <span>
                                        <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                                        <?= $escape(tr_content($event->getLocation(), false)) ?>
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
                                        <span><small><?= tr('Presented with') ?></small><strong><?= $escape(tr_content($item['sponsorName'], false)) ?></strong></span>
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
