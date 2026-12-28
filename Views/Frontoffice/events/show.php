<?php
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$closed = $event->hasStarted();
$capacity = max(0, $event->getCapacity());
$registrationsCount = (int) $details['registrationsCount'];
$remaining = max(0, $capacity - $registrationsCount);
$progress = $capacity > 0 ? min(100, (int) round($registrationsCount / $capacity * 100)) : 0;
$eventDate = new DateTimeImmutable($event->getEventDate(), new DateTimeZone(Event::TIMEZONE));
$description = trim(tr_content($event->getDescription()));
$sponsorName = $details['sponsorName'];
$sponsorId = $event->getSponsorId();
$sponsorInitial = is_string($sponsorName) && $sponsorName !== ''
    ? mb_strtoupper(mb_substr($sponsorName, 0, 1, 'UTF-8'), 'UTF-8')
    : '';
$registrationStatus = $closed
    ? tr('Registration closed')
    : ($remaining === 0 ? tr('Full') : tr('Registration open'));
ob_start();
?>
<div class="event-detail-page">
    <div class="container event-detail-container">
        <a class="event-back-link" href="index.php?action=events">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
            <span><?= tr('Back to events') ?></span>
        </a>

        <header class="event-detail-hero">
            <div class="event-detail-hero-copy">
                <p class="event-detail-eyebrow">
                    <span aria-hidden="true"></span>
                    <?= tr('Event details') ?>
                </p>
                <div class="event-detail-status <?= $closed ? 'is-closed' : ($remaining === 0 ? 'is-full' : 'is-open') ?>">
                    <span aria-hidden="true"></span>
                    <?= $escape($registrationStatus) ?>
                </div>
                <h1><?= $escape(tr_content($event->getTitle())) ?></h1>
                <div class="event-detail-highlights">
                    <div class="event-detail-highlight">
                        <span class="event-detail-highlight-icon"><i class="fa-regular fa-clock" aria-hidden="true"></i></span>
                        <span>
                            <small><?= tr('Date and time') ?></small>
                            <strong>
                                <bdi><?= $escape(tr($eventDate->format('D'))) ?></bdi>
                                · <bdi dir="ltr"><?= $escape($eventDate->format('j')) ?> <?= $escape(tr($eventDate->format('M'))) ?>
                                · <?= $escape($eventDate->format('H:i')) ?></bdi>
                                <?= tr('(Tunis)') ?>
                            </strong>
                        </span>
                    </div>
                    <div class="event-detail-highlight">
                        <span class="event-detail-highlight-icon"><i class="fa-solid fa-location-dot" aria-hidden="true"></i></span>
                        <span>
                            <small><?= tr('Location') ?></small>
                            <strong><?= $escape(tr_content($event->getLocation(), false)) ?></strong>
                        </span>
                    </div>
                </div>
            </div>

            <div class="event-detail-date-card" aria-label="<?= $escape(tr('Date and time')) ?>">
                <span class="event-detail-date-icon"><i class="fa-regular fa-calendar-check" aria-hidden="true"></i></span>
                <span class="event-detail-date-month"><?= $escape(tr($eventDate->format('M'))) ?></span>
                <strong class="event-detail-date-day"><?= $escape($eventDate->format('d')) ?></strong>
                <span class="event-detail-date-year"><?= $escape($eventDate->format('Y')) ?></span>
                <span class="event-detail-date-rule" aria-hidden="true"></span>
                <span class="event-detail-date-weekday"><?= $escape(tr($eventDate->format('D'))) ?></span>
            </div>
            <div class="event-detail-orbit event-detail-orbit-one" aria-hidden="true"></div>
            <div class="event-detail-orbit event-detail-orbit-two" aria-hidden="true"></div>
            <i class="fa-solid fa-person-running event-detail-runner" aria-hidden="true"></i>
        </header>

        <div class="event-detail-layout">
            <main class="event-detail-main">
                <section class="event-detail-panel" aria-labelledby="event-about-heading">
                    <div class="event-detail-panel-heading">
                        <span class="event-detail-panel-icon"><i class="fa-solid fa-bolt" aria-hidden="true"></i></span>
                        <div>
                            <p><?= tr('Event details') ?></p>
                            <h2 id="event-about-heading"><?= tr('About this event') ?></h2>
                        </div>
                    </div>
                    <?php if ($description !== ''): ?>
                        <p class="event-detail-description"><?= $escape($description) ?></p>
                    <?php else: ?>
                        <p class="event-detail-description is-muted"><?= tr('No event description provided.') ?></p>
                    <?php endif; ?>
                </section>

                <?php if ($sponsorName !== null): ?>
                    <section class="event-detail-panel event-detail-sponsor" aria-labelledby="event-sponsor-heading">
                        <div class="event-detail-panel-heading">
                            <span class="event-detail-panel-icon"><i class="fa-solid fa-handshake" aria-hidden="true"></i></span>
                            <div>
                                <p><?= tr('Community partner') ?></p>
                                <h2 id="event-sponsor-heading"><?= tr('Event sponsor') ?></h2>
                            </div>
                        </div>
                        <div class="event-detail-sponsor-content">
                            <span class="event-detail-sponsor-logo">
                                <?php if ($sponsorLogo !== null): ?>
                                    <img src="<?= $escape($sponsorLogo) ?>" alt="<?= $escape(tr_content($sponsorName, false)) ?>">
                                <?php else: ?>
                                    <span><?= $escape($sponsorInitial) ?></span>
                                <?php endif; ?>
                            </span>
                            <div class="event-detail-sponsor-info">
                                <strong><?= $escape(tr_content($sponsorName, false)) ?></strong>
                                <?php if ($sponsorId !== null): ?>
                                    <a href="index.php?action=sponsor&amp;id=<?= (int) $sponsorId ?>">
                                        <?= tr('Sponsor profile') ?>
                                        <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                            <?php if ($sponsorWebsite !== null): ?>
                                <a class="event-detail-sponsor-website" href="<?= $escape($sponsorWebsite) ?>"
                                   target="_blank" rel="noopener noreferrer">
                                    <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
                                    <span><?= tr('Visit sponsor website') ?></span>
                                </a>
                            <?php endif; ?>
                        </div>
                    </section>
                <?php endif; ?>
            </main>

            <aside class="event-registration-card" aria-labelledby="registration-heading">
                <div class="event-registration-heading">
                    <div>
                        <p><?= tr('Event capacity') ?></p>
                        <h2 id="registration-heading"><?= tr('Registration') ?></h2>
                    </div>
                    <span class="event-registration-icon"><i class="fa-solid fa-ticket" aria-hidden="true"></i></span>
                </div>

                <?php if ($registered): ?>
                    <div class="event-registration-confirmation">
                        <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                        <span><?= tr('You are registered for this event.') ?></span>
                    </div>
                    <a class="btn btn-hb-outline btn-sm w-100 mb-3"
                       href="index.php?action=my_qr_ticket&amp;scope=event&amp;id=<?= $event->getId() ?>">
                        <i class="fa-solid fa-qrcode me-1" aria-hidden="true"></i>
                        <?= tr('My QR Pass') ?>
                    </a>
                <?php endif; ?>

                <div class="event-capacity-summary">
                    <div class="event-capacity-labels">
                        <span><?= tr('Event capacity') ?></span>
                        <strong dir="ltr"><?= $registrationsCount ?> <span>/ <?= $capacity ?></span></strong>
                    </div>
                    <div class="event-capacity-track" role="progressbar"
                         aria-label="<?= $escape(tr('Registration progress')) ?>"
                         aria-valuemin="0" aria-valuemax="<?= max(1, $capacity) ?>"
                         aria-valuenow="<?= min($registrationsCount, max(1, $capacity)) ?>">
                        <span data-hb-width="<?= $progress ?>"></span>
                    </div>
                    <div class="event-capacity-foot">
                        <span><?= tr('registered') ?></span>
                        <?php if (!$closed && $remaining > 0): ?>
                            <strong><?= $remaining ?> <?= tr('spots remaining') ?></strong>
                        <?php else: ?>
                            <span><?= $escape($registrationStatus) ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="event-registration-action">
                    <?php if ($closed): ?>
                        <p class="event-registration-note">
                            <i class="fa-regular fa-circle-check" aria-hidden="true"></i>
                            <?= tr('Registration and cancellation are closed.') ?>
                        </p>
                    <?php elseif ($registered): ?>
                        <form method="post" action="index.php?action=event_cancel&amp;id=<?= $event->getId() ?>">
                            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                            <button class="btn btn-hb-dark w-100" type="submit">
                                <i class="fa-solid fa-arrow-rotate-left me-1" aria-hidden="true"></i>
                                <?= tr('Cancel my registration') ?>
                            </button>
                        </form>
                    <?php elseif ($remaining === 0): ?>
                        <p class="event-registration-note is-full">
                            <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                            <?= tr('This event is full.') ?>
                        </p>
                    <?php elseif ($currentUser === null): ?>
                        <a class="btn btn-hb-primary w-100" href="index.php?action=login">
                            <i class="fa-solid fa-right-to-bracket me-1" aria-hidden="true"></i>
                            <?= tr('Log in to register') ?>
                        </a>
                    <?php else: ?>
                        <form method="post" action="index.php?action=event_register&amp;id=<?= $event->getId() ?>">
                            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                            <button class="btn btn-hb-primary w-100" type="submit">
                                <i class="fa-solid fa-ticket me-1" aria-hidden="true"></i>
                                <?= tr('Reserve your place') ?>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>

                <?php if (($currentUser ?? null) && $currentUser->getRoleName() === 'admin'): ?>
                    <details class="event-admin-tools">
                        <summary><?= tr('Edit event') ?></summary>
                        <div class="event-admin-actions">
                            <form method="post" action="index.php?action=fo_delete_event&amp;id=<?= $event->getId() ?>"
                                  data-confirm="<?= $escape(tr('Are you sure you want to delete this event?')) ?>">
                                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                <button class="btn btn-hb-danger btn-sm" type="submit">
                                    <i class="fa-solid fa-trash me-1" aria-hidden="true"></i><?= tr('Delete') ?>
                                </button>
                            </form>
                        </div>
                        <form method="post" action="index.php?action=fo_update_event&amp;id=<?= $event->getId() ?>"
                              class="event-admin-edit-form" data-validate-form="event" novalidate>
                            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                            <label>
                                <span><?= tr('Title') ?></span>
                                <input class="form-control form-control-sm" name="title" value="<?= $escape($event->getTitle()) ?>" maxlength="180" required>
                            </label>
                            <label>
                                <span><?= tr('Location') ?></span>
                                <input class="form-control form-control-sm" name="location" value="<?= $escape($event->getLocation()) ?>" maxlength="180" required>
                            </label>
                            <label>
                                <span><?= tr('Date & Time') ?></span>
                                <input class="form-control form-control-sm" type="datetime-local" name="event_date"
                                       value="<?= $escape(substr(str_replace(' ', 'T', $event->getEventDate()), 0, 16)) ?>" required>
                            </label>
                            <label>
                                <span><?= tr('Capacity') ?></span>
                                <input class="form-control form-control-sm" type="number" name="capacity" min="0" max="10000" value="<?= $capacity ?>" required>
                            </label>
                            <label>
                                <span><?= tr('Sponsor') ?></span>
                                <select class="form-select form-select-sm" name="sponsor_id">
                                    <option value=""><?= tr('No sponsor') ?></option>
                                    <?php foreach ($sponsors as $sponsorOption): ?>
                                        <option value="<?= (int) $sponsorOption['id'] ?>" <?= $sponsorId === (int) $sponsorOption['id'] ? 'selected' : '' ?>>
                                            <?= $escape($sponsorOption['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label>
                                <span><?= tr('Description') ?></span>
                                <textarea class="form-control form-control-sm" name="description" rows="3" required><?= $escape($event->getDescription()) ?></textarea>
                            </label>
                            <button class="btn btn-hb-primary btn-sm w-100" type="submit"><?= tr('Save Changes') ?></button>
                        </form>
                    </details>
                <?php endif; ?>
            </aside>
        </div>
        <?php
            $relatedHeading = tr('Prepare For This Event');
            $relatedSubtitle = tr('Training plans, fuel recipes, available gear, and guides from across HB FITNESS.');
            require __DIR__ . '/../../includes/cross_module_panel.php';
        ?>
    </div>
</div>
<?php
$content = (string) ob_get_clean();
$title = tr_content($event->getTitle()) . ' — ' . tr('HB FITNESS');
require __DIR__ . '/../../layout.php';
