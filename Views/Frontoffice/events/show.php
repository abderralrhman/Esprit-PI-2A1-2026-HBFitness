<?php
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$closed = $event->hasStarted();
$remaining = max(0, $event->getCapacity() - $details['registrationsCount']);
ob_start();
?>
<div class="container py-5">
    <a class="btn btn-hb-dark mb-3" href="index.php?action=events"><?= tr('Back to events') ?></a>
    <article class="hb-card">
        <h1><?= $escape(tr_content($event->getTitle())) ?></h1>
        <p class="mb-1">
            <time datetime="<?= $escape(str_replace(' ', 'T', $event->getEventDate())) ?>">
                <?= $escape($event->getEventDate()) ?> <?= tr('(Tunis)') ?>
            </time>
        </p>
        <p><?= $escape(tr_content($event->getLocation(), false)) ?></p>
        <p class="hb-pre-wrap"><?= $escape(tr_content($event->getDescription())) ?></p>

        <?php if ($details['sponsorName'] !== null): ?>
            <div class="border-top border-secondary pt-3 mb-4">
                <h2 class="h5"><?= tr('Event sponsor') ?></h2>
                <?php if ($sponsorLogo !== null): ?>
                    <img src="<?= $escape($sponsorLogo) ?>" alt="" height="48" class="mb-2">
                <?php endif; ?>
                <div>
                    <?php if ($sponsorWebsite !== null): ?>
                        <a href="<?= $escape($sponsorWebsite) ?>"><?= $escape(tr_content($details['sponsorName'], false)) ?></a>
                    <?php else: ?>
                        <?= $escape(tr_content($details['sponsorName'], false)) ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <section aria-labelledby="registration-heading">
            <h2 id="registration-heading" class="h5"><?= tr('Registration') ?></h2>
            <?php if ($registered): ?>
                <p class="mb-2"><?= tr('You are registered for this event.') ?></p>
                <div class="mb-3">
                    <a class="btn btn-hb-outline btn-sm" href="index.php?action=my_qr_ticket&amp;scope=event&amp;id=<?= $event->getId() ?>">
                        <i class="fa-solid fa-qrcode me-1"></i><?= tr('My QR Pass') ?>
                    </a>
                </div>
            <?php endif; ?>

            <?php if ($closed): ?>
                <p class="mb-0"><?= tr('Registration and cancellation are closed.') ?></p>
            <?php elseif ($registered): ?>
                <form method="post" action="index.php?action=event_cancel&amp;id=<?= $event->getId() ?>">
                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                    <button class="btn btn-hb-dark" type="submit"><?= tr('Cancel my registration') ?></button>
                </form>
            <?php elseif ($remaining === 0): ?>
                <p class="mb-0"><?= tr('This event is full.') ?></p>
            <?php elseif ($currentUser === null): ?>
                <a class="btn btn-hb-primary" href="index.php?action=login"><?= tr('Log in to register') ?></a>
            <?php else: ?>
                <p><?= $remaining ?> <?= tr($remaining === 1 ? 'place' : 'places') ?> <?= tr('available') ?></p>
                <form method="post" action="index.php?action=event_register&amp;id=<?= $event->getId() ?>">
                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                    <button class="btn btn-hb-primary" type="submit"><?= tr('Register') ?></button>
                </form>
            <?php endif; ?>
        </section>

        <?php if ($currentUser !== null && $currentUser->getRoleName() === 'admin'): ?>
            <hr class="border-secondary my-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <button class="btn btn-hb-outline btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#foEventEditPanel">
                    <i class="fa-solid fa-pen me-1"></i><?= tr('Edit event') ?>
                </button>
                <form method="post" action="index.php?action=fo_delete_event&amp;id=<?= $event->getId() ?>" data-confirm="Are you sure you want to delete this event?">
                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                    <button class="btn btn-hb-danger btn-sm" type="submit"><i class="fa-solid fa-trash me-1"></i><?= tr('Delete') ?></button>
                </form>
            </div>
            <div class="collapse" id="foEventEditPanel">
                <form method="post" action="index.php?action=fo_update_event&amp;id=<?= $event->getId() ?>" class="row g-2" data-validate-form="event" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                    <div class="col-md-6"><input class="form-control form-control-sm" name="title" value="<?= $escape($event->getTitle()) ?>" maxlength="180" required></div>
                    <div class="col-md-6"><input class="form-control form-control-sm" name="location" value="<?= $escape($event->getLocation()) ?>" maxlength="180" required></div>
                    <div class="col-md-4"><input class="form-control form-control-sm" type="datetime-local" name="event_date" value="<?= $escape(substr(str_replace(' ', 'T', $event->getEventDate()), 0, 16)) ?>" required></div>
                    <div class="col-md-3"><input class="form-control form-control-sm" type="number" name="capacity" min="1" max="10000" value="<?= $event->getCapacity() ?>" required></div>
                    <div class="col-md-5">
                        <select class="form-select form-select-sm" name="sponsor_id">
                            <option value=""><?= tr('No sponsor') ?></option>
                            <?php foreach ($sponsors ?? [] as $sp): ?>
                                <option value="<?= (int)$sp['id'] ?>" <?= $event->getSponsorId() === (int)$sp['id'] ? 'selected' : '' ?>><?= $escape($sp['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12"><textarea class="form-control form-control-sm" name="description" rows="2" required><?= $escape($event->getDescription()) ?></textarea></div>
                    <div class="col-12"><button class="btn btn-hb-primary btn-sm" type="submit"><?= tr('Save Changes') ?></button></div>
                </form>
            </div>
        <?php endif; ?>
    </article>
</div>
<?php
$content = (string) ob_get_clean();
$title = tr_content($event->getTitle()) . ' — ' . tr('HB FITNESS');
require __DIR__ . '/../../layout.php';
