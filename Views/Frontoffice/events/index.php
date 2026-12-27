<?php
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
ob_start();
?>
<div class="container py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <h1 class="mb-0"><?= tr('Events') ?></h1>
        <?php if (($currentUser ?? null) && $currentUser->getRoleName() === 'admin'): ?>
            <div class="d-flex flex-wrap gap-2">
                <button class="btn btn-hb-primary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#foEventCreatePanel" aria-expanded="false">
                    <i class="fa-solid fa-plus me-1"></i><?= tr('New event') ?>
                </button>
                <button class="btn btn-hb-outline btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#foSponsorManagePanel" aria-expanded="false">
                    <i class="fa-solid fa-handshake me-1"></i><?= tr('Manage Sponsors') ?>
                </button>
            </div>
        <?php endif; ?>
    </div>
    <?php if (($currentUser ?? null) && $currentUser->getRoleName() === 'admin'): ?>
        <section class="collapse mb-4" id="foSponsorManagePanel">
            <div class="hb-card">
                <h2 class="h5 mb-3"><?= tr('Manage Sponsors') ?></h2>
                <form method="post" action="index.php?action=fo_create_sponsor" class="row g-2 mb-3" data-validate-form="sponsor" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken ?? '') ?>">
                    <div class="col-md-4"><input class="form-control form-control-sm" name="name" placeholder="<?= $escape(tr('Sponsor name')) ?>" maxlength="150" required></div>
                    <div class="col-md-3"><input class="form-control form-control-sm" name="contact_email" type="email" placeholder="<?= $escape(tr('Contact email')) ?>" maxlength="150"></div>
                    <div class="col-md-3"><input class="form-control form-control-sm" name="website" placeholder="https://..." maxlength="255"></div>
                    <div class="col-md-2"><button class="btn btn-hb-primary btn-sm w-100" type="submit"><?= tr('Add Sponsor') ?></button></div>
                </form>
                <?php if (!empty($sponsors)): ?>
                    <div class="d-flex flex-column gap-2">
                        <?php foreach ($sponsors as $sp): ?>
                            <div class="d-flex flex-wrap gap-2 align-items-center border-top border-secondary pt-2">
                                <form method="post" action="index.php?action=fo_update_sponsor&amp;id=<?= (int)$sp['id'] ?>" class="d-flex flex-wrap gap-2 align-items-center flex-fill" data-validate-form="sponsor" novalidate>
                                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken ?? '') ?>">
                                    <input class="form-control form-control-sm hb-mw-220" name="name" value="<?= $escape($sp['name']) ?>" maxlength="150" required>
                                    <button class="btn btn-hb-outline btn-sm" type="submit"><?= tr('Update') ?></button>
                                </form>
                                <form method="post" action="index.php?action=fo_delete_sponsor&amp;id=<?= (int)$sp['id'] ?>" data-confirm="Delete this sponsor?">
                                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken ?? '') ?>">
                                    <button class="btn btn-hb-danger btn-sm" type="submit"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>
    <?php if (($currentUser ?? null) && $currentUser->getRoleName() === 'admin'): ?>
        <section class="collapse mb-4" id="foEventCreatePanel">
            <div class="hb-card">
                <h2 class="h5 mb-3"><?= tr('Create event') ?></h2>
                <form method="post" action="index.php?action=fo_create_event" class="row g-3" data-validate-form="event" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken ?? '') ?>">
                    <div class="col-md-6"><label class="form-label text-silver"><?= tr('Title') ?></label><input class="form-control" name="title" maxlength="180" required></div>
                    <div class="col-md-6"><label class="form-label text-silver"><?= tr('Location') ?></label><input class="form-control" name="location" maxlength="180" required></div>
                    <div class="col-md-4"><label class="form-label text-silver"><?= tr('Date & Time') ?></label><input class="form-control" type="datetime-local" name="event_date" required></div>
                    <div class="col-md-3"><label class="form-label text-silver"><?= tr('Capacity') ?></label><input class="form-control" type="number" name="capacity" min="1" max="10000" value="30" required></div>
                    <div class="col-md-5">
                        <label class="form-label text-silver"><?= tr('Sponsor') ?></label>
                        <select class="form-select" name="sponsor_id">
                            <option value=""><?= tr('No sponsor') ?></option>
                            <?php foreach ($sponsors ?? [] as $sp): ?>
                                <option value="<?= (int)$sp['id'] ?>"><?= $escape($sp['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12"><label class="form-label text-silver"><?= tr('Description') ?></label><textarea class="form-control" name="description" rows="2" required></textarea></div>
                    <div class="col-12"><button class="btn btn-hb-primary btn-sm" type="submit"><?= tr('Create event') ?></button></div>
                </form>
            </div>
        </section>
    <?php endif; ?>
    <?php if ($events === []): ?>
        <p class="hb-card"><?= tr('No events have been added yet.') ?></p>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($events as $details): ?>
                <?php
                $event = $details['event'];
                $remaining = max(0, $event->getCapacity() - $details['registrationsCount']);
                ?>
                <div class="col-md-6 col-lg-4">
                    <article class="hb-card h-100 d-flex flex-column">
                        <h2 class="h5"><?= $escape(tr_content($event->getTitle())) ?></h2>
                        <p class="mb-1">
                            <time datetime="<?= $escape(str_replace(' ', 'T', $event->getEventDate())) ?>">
                                <?= $escape($event->getEventDate()) ?> <?= tr('(Tunis)') ?>
                            </time>
                        </p>
                        <p><?= $escape(tr_content($event->getLocation(), false)) ?></p>
                        <?php if ($details['sponsorName'] !== null): ?>
                            <p class="text-silver"><?= tr('Sponsored by') ?> <?= $escape(tr_content($details['sponsorName'], false)) ?></p>
                        <?php endif; ?>
                        <p class="text-silver">
                            <?php if ($event->hasStarted()): ?>
                                <?= tr('Registration closed') ?>
                            <?php elseif ($remaining === 0): ?>
                                <?= tr('Full') ?>
                            <?php else: ?>
                                <?= $remaining ?> <?= tr($remaining === 1 ? 'place' : 'places') ?> <?= tr('available') ?>
                            <?php endif; ?>
                        </p>
                        <a class="btn btn-hb-primary mt-auto align-self-start" href="index.php?action=event&amp;id=<?= $event->getId() ?>"
                           aria-label="<?= $escape(tr('View event')) ?> <?= $escape(tr_content($event->getTitle())) ?>"><?= tr('View event') ?></a>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?php
$content = (string) ob_get_clean();
$title = tr('Events') . ' — ' . tr('HB FITNESS');
require __DIR__ . '/../../layout.php';
