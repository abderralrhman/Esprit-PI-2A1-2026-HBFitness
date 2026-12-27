<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$sponsorName = (string) $sponsor->getName();
$sponsorLogo = trim((string) ($sponsor->getLogo() ?? ''));
$hasSponsorLogo = $sponsorLogo !== '' && EventModuleRequest::validLogo($sponsorLogo);
$sponsorInitial = function_exists('mb_substr')
    ? mb_strtoupper(mb_substr($sponsorName, 0, 1, 'UTF-8'), 'UTF-8')
    : strtoupper(substr($sponsorName, 0, 1));

$website = $sponsor->getWebsite();
if ($website !== null && !EventModuleRequest::validWebsite($website)) {
    $website = null;
}
$email = $sponsor->getContactEmail();
if ($email !== null && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
    $email = null;
}

$timezone = new DateTimeZone(Event::TIMEZONE);
$now = new DateTimeImmutable('now', $timezone);
$preparedEvents = [];
$upcomingEvents = 0;
$totalRegistrations = 0;
foreach ($events as $event) {
    $eventDate = new DateTimeImmutable($event['event_date'], $timezone);
    $capacity = max(0, (int) $event['capacity']);
    $registrations = max(0, (int) $event['registrationsCount']);
    $isUpcoming = $eventDate >= $now;

    $preparedEvents[] = [
        'id' => (int) $event['id'],
        'title' => (string) $event['title'],
        'location' => (string) $event['location'],
        'date' => $eventDate,
        'capacity' => $capacity,
        'registrations' => $registrations,
        'upcoming' => $isUpcoming,
    ];
    $totalRegistrations += $registrations;
    $upcomingEvents += $isUpcoming ? 1 : 0;
}
?>
<div class="sponsor-profile-page">
    <div class="container sponsor-profile-container">
        <nav class="sponsor-profile-breadcrumb" aria-label="Breadcrumb">
            <a href="index.php?action=events">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                <?= tr('Explore All Events') ?>
            </a>
            <span aria-hidden="true">/</span>
            <span aria-current="page"><?= $escape($sponsorName) ?></span>
        </nav>

        <header class="sponsor-profile-hero">
            <div class="sponsor-profile-hero-copy">
                <p class="sponsor-profile-eyebrow">
                    <i class="fa-solid fa-award" aria-hidden="true"></i>
                    <?= tr('Official Sponsor of HB FITNESS') ?>
                </p>
                <h1><?= $escape($sponsorName) ?></h1>
                <p class="sponsor-profile-intro"><?= tr('Supporting fitness events and the community.') ?></p>

                <div class="sponsor-profile-stats">
                    <div class="sponsor-profile-stat">
                        <strong><?= number_format(count($preparedEvents)) ?></strong>
                        <span><?= tr('Sponsored Events') ?></span>
                    </div>
                    <div class="sponsor-profile-stat">
                        <strong><?= number_format($upcomingEvents) ?></strong>
                        <span><?= tr('Upcoming events') ?></span>
                    </div>
                    <div class="sponsor-profile-stat">
                        <strong><?= number_format($totalRegistrations) ?></strong>
                        <span><?= tr('Event Registrations') ?></span>
                    </div>
                </div>
            </div>

            <div class="sponsor-profile-identity">
                <div class="sponsor-profile-logo">
                    <?php if ($hasSponsorLogo): ?>
                        <img src="<?= $escape($sponsorLogo) ?>" alt="<?= $escape($sponsorName) ?> logo">
                    <?php else: ?>
                        <span aria-hidden="true"><?= $escape($sponsorInitial) ?></span>
                    <?php endif; ?>
                </div>
                <span>HB FITNESS</span>
            </div>
        </header>

        <div class="sponsor-profile-layout">
            <main class="sponsor-profile-main">
                <section aria-labelledby="sponsor-events-title">
                    <div class="sponsor-profile-section-heading">
                        <div>
                            <p class="sponsor-profile-section-kicker"><?= tr('Official Sponsor of HB FITNESS') ?></p>
                            <h2 id="sponsor-events-title"><?= tr('Sponsored Events') ?></h2>
                        </div>
                        <span class="sponsor-profile-count"><?= number_format(count($preparedEvents)) ?></span>
                    </div>

                    <?php if ($preparedEvents === []): ?>
                        <div class="sponsor-profile-empty">
                            <span class="sponsor-profile-empty-icon"><i class="fa-regular fa-calendar" aria-hidden="true"></i></span>
                            <h3><?= tr('No sponsored events yet') ?></h3>
                            <p><?= tr('Check back soon for events supported by this sponsor.') ?></p>
                            <a class="btn btn-hb-primary" href="index.php?action=events"><?= tr('Explore All Events') ?></a>
                        </div>
                    <?php else: ?>
                        <div class="sponsor-profile-events-grid">
                            <?php foreach ($preparedEvents as $event): ?>
                                <?php
                                $eventDate = $event['date'];
                                $dateLabel = tr($eventDate->format('D')) . ', '
                                    . tr($eventDate->format('M')) . ' ' . $eventDate->format('j, Y');
                                ?>
                                <article class="sponsor-event-card">
                                    <div class="sponsor-event-card-top">
                                        <span class="sponsor-event-status<?= $event['upcoming'] ? ' is-upcoming' : ' is-past' ?>">
                                            <span aria-hidden="true"></span>
                                            <?= $event['upcoming'] ? tr('Upcoming') : tr('Past event') ?>
                                        </span>
                                        <div class="sponsor-event-date" aria-label="<?= $escape($dateLabel) ?>">
                                            <span><?= $escape(tr($eventDate->format('M'))) ?></span>
                                            <strong><?= $escape($eventDate->format('d')) ?></strong>
                                            <small><?= $escape($eventDate->format('Y')) ?></small>
                                        </div>
                                    </div>

                                    <h3><?= $escape(tr_content($event['title'], false)) ?></h3>

                                    <div class="sponsor-event-meta">
                                        <p>
                                            <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                                            <span><?= $escape(tr_content($event['location'], false)) ?></span>
                                        </p>
                                        <p>
                                            <i class="fa-regular fa-clock" aria-hidden="true"></i>
                                            <time datetime="<?= $escape($eventDate->format(DateTimeInterface::ATOM)) ?>">
                                                <?= $escape($dateLabel) ?> · <?= $escape($eventDate->format('H:i')) ?>
                                            </time>
                                        </p>
                                    </div>

                                    <div class="sponsor-event-capacity">
                                        <span><?= tr('Event capacity') ?></span>
                                        <strong><bdi><?= number_format($event['registrations']) ?> / <?= number_format($event['capacity']) ?></bdi></strong>
                                    </div>
                                    <?php if ($event['capacity'] > 0): ?>
                                        <progress
                                            class="sponsor-event-progress"
                                            aria-label="<?= $escape(tr('Registration progress')) ?>"
                                            max="<?= $event['capacity'] ?>"
                                            value="<?= min($event['capacity'], $event['registrations']) ?>"
                                        ></progress>
                                    <?php endif; ?>

                                    <a class="sponsor-event-link" href="index.php?action=event&id=<?= $event['id'] ?>">
                                        <?= tr('View event') ?>
                                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                    </a>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
            </main>

            <aside class="sponsor-profile-contact hb-card" aria-labelledby="sponsor-contact-title">
                <span class="sponsor-contact-icon"><i class="fa-regular fa-address-card" aria-hidden="true"></i></span>
                <h2 id="sponsor-contact-title"><?= tr('Contact Information') ?></h2>

                <?php if ($website !== null): ?>
                    <a class="sponsor-contact-link" href="<?= $escape($website) ?>" target="_blank" rel="noopener noreferrer">
                        <span class="sponsor-contact-link-icon"><i class="fa-solid fa-globe" aria-hidden="true"></i></span>
                        <span class="sponsor-contact-link-copy">
                            <small><?= tr('Website:') ?></small>
                            <strong><?= $escape($website) ?></strong>
                        </span>
                        <i class="fa-solid fa-arrow-up-right-from-square sponsor-contact-external" aria-hidden="true"></i>
                    </a>
                <?php endif; ?>

                <?php if ($email !== null): ?>
                    <a class="sponsor-contact-link" href="mailto:<?= $escape($email) ?>">
                        <span class="sponsor-contact-link-icon"><i class="fa-regular fa-envelope" aria-hidden="true"></i></span>
                        <span class="sponsor-contact-link-copy">
                            <small><?= tr('Email:') ?></small>
                            <strong><?= $escape($email) ?></strong>
                        </span>
                    </a>
                <?php endif; ?>

                <?php if ($website === null && $email === null): ?>
                    <p class="sponsor-contact-unavailable"><?= tr('Contact information is not available.') ?></p>
                <?php endif; ?>

                <a class="btn btn-hb-primary sponsor-contact-cta" href="index.php?action=events">
                    <?= tr('Explore All Events') ?>
                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </a>
            </aside>
        </div>
    </div>
</div>
