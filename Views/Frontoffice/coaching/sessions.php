<?php
ob_start();
?>
<div class="container py-4">
    <!-- Introductory banner and shortcut to the signed-in member's bookings. -->
    <div class="fo-banner d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <div class="eyebrow mb-1"><?= tr('Coaching schedule') ?></div>
            <h1 class="h2 text-uppercase mb-1"><?= tr('Training Sessions') ?></h1>
            <p class="text-silver mb-0"><?= tr('Browse upcoming coaching sessions and reserve your place.') ?></p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <?php if ($currentUser && in_array($currentUser->getRoleName(), ['admin', 'coach'], true)): ?>
                <button class="btn btn-hb-primary" type="button" data-bs-toggle="collapse" data-bs-target="#foSessionCreatePanel" aria-expanded="false">
                    <i class="fa-solid fa-plus me-1"></i> <?= tr('Create Session') ?>
                </button>
            <?php endif; ?>
            <?php if ($currentUser): ?>
                <a href="index.php?action=my_bookings" class="btn btn-hb-outline">
                    <i class="fa-solid fa-ticket me-1"></i> <?= tr('My Bookings') ?>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($currentUser && in_array($currentUser->getRoleName(), ['admin', 'coach'], true)): ?>
        <section class="collapse mb-4" id="foSessionCreatePanel">
            <div class="hb-card">
                <h2 class="h5 text-uppercase mb-3"><i class="fa-solid fa-plus text-coral me-2"></i><?= tr('Create Session') ?></h2>
                <form method="post" action="index.php?action=fo_create_session" class="row g-3" data-validate-form="coaching_session" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <div class="col-md-4"><label class="form-label text-silver"><?= tr('Title') ?></label><input class="form-control" name="title" maxlength="120" required></div>
                    <div class="col-md-2">
                        <label class="form-label text-silver"><?= tr('Mode') ?></label>
                        <select class="form-select" name="mode" required>
                            <option value="in-person"><?= tr('In person') ?></option>
                            <option value="online"><?= tr('Online') ?></option>
                        </select>
                    </div>
                    <div class="col-md-3"><label class="form-label text-silver"><?= tr('Start') ?></label><input class="form-control" type="datetime-local" name="start_at" required></div>
                    <div class="col-md-1"><label class="form-label text-silver"><?= tr('Min') ?></label><input class="form-control" type="number" name="duration_min" min="15" max="300" value="60" required></div>
                    <div class="col-md-2"><label class="form-label text-silver"><?= tr('Capacity') ?></label><input class="form-control" type="number" name="max_participants" min="1" max="100" value="15" required></div>
                    <div class="col-md-5"><label class="form-label text-silver"><?= tr('Location') ?></label><input class="form-control" name="location" maxlength="150" required></div>
                    <?php if ($currentUser->getRoleName() === 'admin'): ?>
                        <div class="col-md-4">
                            <label class="form-label text-silver"><?= tr('Coach') ?></label>
                            <select class="form-select" name="coach_id" required>
                                <?php foreach ($coaches ?? [] as $c): ?>
                                    <option value="<?= (int)$c['id'] ?>"><?= htmlspecialchars(tr_name($c['full_name']), ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php else: ?>
                        <input type="hidden" name="coach_id" value="<?= $currentUser->getId() ?>">
                    <?php endif; ?>
                    <div class="col-md-3 d-flex align-items-end"><button class="btn btn-hb-primary w-100" type="submit"><?= tr('Create Session') ?></button></div>
                </form>
            </div>
        </section>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Each card shows one upcoming session and its current booking availability. -->
        <?php foreach ($upcoming as $item): /** @var TrainingSession $session */ ?>
            <?php $session = $item['session']; $confirmed = $item['confirmed_count']; $full = $confirmed >= $session->getMaxParticipants(); ?>
            <div class="col-md-6 col-xl-4">
                <div class="hb-card h-100 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                        <span class="hb-badge hb-badge-user">
                            <i class="fa-solid <?= $session->getMode() === 'online' ? 'fa-video' : 'fa-location-dot' ?>"></i>
                            <?= htmlspecialchars(tr($session->getMode() === 'online' ? 'Online' : 'In person'), ENT_QUOTES, 'UTF-8') ?>
                        </span>
                        <span class="small text-silver"><?= $confirmed ?>/<?= $session->getMaxParticipants() ?> <?= tr('places') ?></span>
                    </div>
                    <h2 class="h4 text-uppercase"><?= htmlspecialchars(tr_content($session->getTitle()), ENT_QUOTES, 'UTF-8') ?></h2>
                    <p class="text-silver mb-2">
                        <i class="fa-solid fa-calendar me-2 text-coral"></i>
                        <?= htmlspecialchars(date('M j, Y \a\t H:i', strtotime($session->getStartAt())), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <p class="text-silver mb-2"><i class="fa-solid fa-clock me-2 text-coral"></i><?= $session->getDurationMin() ?> <?= tr('minutes') ?></p>
                    <p class="text-silver mb-2">
                        <i class="fa-solid fa-user-tie me-2 text-coral"></i><?= htmlspecialchars(tr_name($session->getCoachName()), ENT_QUOTES, 'UTF-8') ?>
                        <?php if (!empty($verifiedCoachIds[$session->getCoachId()])): ?>
                            <span class="hb-badge hb-badge-active ms-1 hb-fs-65"><i class="fa-solid fa-circle-check me-1"></i><?= tr('Verified Coach') ?></span>
                        <?php endif; ?>
                        <?php if (!empty($coachArticleCounts[$session->getCoachId()])): ?>
                            <a href="index.php?action=articles&amp;author_id=<?= $session->getCoachId() ?>" class="small text-coral text-decoration-none ms-2">
                                <i class="fa-solid fa-newspaper me-1"></i><?= (int)$coachArticleCounts[$session->getCoachId()] ?> <?= tr('articles') ?>
                            </a>
                        <?php endif; ?>
                    </p>
                    <p class="text-silver mb-4"><i class="fa-solid fa-map-pin me-2 text-coral"></i><?= htmlspecialchars(tr_content($session->getLocation(), false), ENT_QUOTES, 'UTF-8') ?></p>
                    <div class="mt-auto">
                        <!-- Booking is offered only to signed-in members while places remain. -->
                        <?php if (!$currentUser): ?>
                            <a href="index.php?action=login" class="btn btn-hb-primary w-100"><?= tr('Log in to Book') ?></a>
                        <?php elseif ($full): ?>
                            <button class="btn btn-hb-outline w-100" disabled><?= tr('Session Full') ?></button>
                        <?php else: ?>
                            <form method="post" action="index.php?action=book_session">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="session_id" value="<?= $session->getId() ?>">
                                <button type="submit" class="btn btn-hb-primary w-100">
                                    <i class="fa-solid fa-ticket me-1"></i> <?= tr('Book Place') ?>
                                </button>
                            </form>
                        <?php endif; ?>
                        <?php if ($currentUser && ($currentUser->getRoleName() === 'admin' || $session->getCoachId() === $currentUser->getId())): ?>
                            <div class="d-flex flex-wrap gap-1 mt-2 pt-2 border-top border-secondary">
                                <button class="btn btn-hb-outline btn-sm flex-fill" type="button" data-bs-toggle="collapse" data-bs-target="#foEditSess<?= $session->getId() ?>">
                                    <i class="fa-solid fa-pen me-1"></i><?= tr('Edit') ?>
                                </button>
                                <?php if ($currentUser->getRoleName() === 'admin'): ?>
                                    <form method="post" action="index.php?action=fo_delete_session" class="d-inline" data-confirm="Delete this session?">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="id" value="<?= $session->getId() ?>">
                                        <button type="submit" class="btn btn-hb-danger btn-sm"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                <?php endif; ?>
                            </div>
                            <div class="collapse mt-2" id="foEditSess<?= $session->getId() ?>">
                                <form method="post" action="index.php?action=fo_edit_session" class="d-flex flex-column gap-2" data-validate-form="coaching_session" novalidate>
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="id" value="<?= $session->getId() ?>">
                                    <input type="hidden" name="coach_id" value="<?= $session->getCoachId() ?>">
                                    <input class="form-control form-control-sm" name="title" value="<?= htmlspecialchars($session->getTitle(), ENT_QUOTES, 'UTF-8') ?>" maxlength="120" required>
                                    <div class="row g-1">
                                        <div class="col-6">
                                            <select class="form-select form-select-sm" name="mode" required>
                                                <option value="in-person" <?= $session->getMode() === 'in-person' ? 'selected' : '' ?>><?= tr('In person') ?></option>
                                                <option value="online" <?= $session->getMode() === 'online' ? 'selected' : '' ?>><?= tr('Online') ?></option>
                                            </select>
                                        </div>
                                        <div class="col-3"><input class="form-control form-control-sm" type="number" name="duration_min" min="15" max="300" value="<?= $session->getDurationMin() ?>" required></div>
                                        <div class="col-3"><input class="form-control form-control-sm" type="number" name="max_participants" min="1" max="100" value="<?= $session->getMaxParticipants() ?>" required></div>
                                    </div>
                                    <input class="form-control form-control-sm" type="datetime-local" name="start_at" value="<?= htmlspecialchars(date('Y-m-d\TH:i', strtotime($session->getStartAt())), ENT_QUOTES, 'UTF-8') ?>" required>
                                    <input class="form-control form-control-sm" name="location" value="<?= htmlspecialchars($session->getLocation(), ENT_QUOTES, 'UTF-8') ?>" maxlength="150" required>
                                    <button type="submit" class="btn btn-hb-primary btn-sm"><?= tr('Save Changes') ?></button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        <?php if (empty($upcoming)): ?>
            <div class="col-12"><div class="hb-card text-center text-silver py-5"><?= tr('No upcoming sessions are scheduled.') ?></div></div>
        <?php endif; ?>
    </div>
    <?php
        $relatedHeading = tr('Prepare Between Coaching Sessions');
        $relatedSubtitle = tr('Structured workout plans and high-protein nutrition recipes to complement your coaching.');
        require __DIR__ . '/../../includes/cross_module_panel.php';
    ?>
</div>
<?php
$content = (string)ob_get_clean();
$title = 'Training Sessions — HB FITNESS';
require __DIR__ . '/../../layout.php';
