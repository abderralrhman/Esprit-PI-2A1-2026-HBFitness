<?php
/**
 * Views/Frontoffice/profile.php
 * Authenticated User Profile View
 * Expects: $currentUser (User)
 */
ob_start();
?>
<div class="container py-4">
    <div class="hb-card mx-auto" style="max-width:780px;">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 pb-4 mb-4" style="border-bottom:1px solid var(--hb-border);">
            <div class="d-flex align-items-center gap-3">
                <div class="hb-avatar hb-avatar-lg"><?= htmlspecialchars($currentUser->getInitials(), ENT_QUOTES, 'UTF-8') ?></div>
                <div>
                    <div class="eyebrow mb-1"><?= tr('Personal Profile') ?></div>
                    <h1 class="h2 text-uppercase mb-1"><?= htmlspecialchars($currentUser->getFullName(), ENT_QUOTES, 'UTF-8') ?></h1>
                    <div class="d-flex gap-2 flex-wrap">
                        <?php if ($currentUser->getRoleName() === 'admin'): ?>
                            <span class="hb-badge hb-badge-admin">
                                <?= tr('Role:') ?> <?= htmlspecialchars(tr($currentUser->getRoleName()), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        <?php elseif ($currentUser->getRoleName() === 'coach' && !empty($verifiedCoachIds[$currentUser->getId()])): ?>
                            <span class="hb-badge hb-badge-active">
                                <i class="fa-solid fa-circle-check me-1"></i><?= tr('Verified Coach') ?>
                            </span>
                        <?php endif; ?>
                        <span class="hb-badge hb-badge-<?= htmlspecialchars($currentUser->getStatusName(), ENT_QUOTES, 'UTF-8') ?>">
                            <?= tr('Status:') ?> <?= htmlspecialchars(tr($currentUser->getStatusName()), ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>
                </div>
            </div>
            <a href="index.php?action=edit_profile" class="btn btn-hb-primary">
                <i class="fa-solid fa-user-pen me-1"></i> <?= tr('Edit Profile') ?>
            </a>
        </div>

        <div class="row g-3">
            <div class="col-md-6">
                <div class="p-3 rounded-3" style="background:#0D0D10;border:1px solid var(--hb-border);">
                    <div class="eyebrow mb-1"><?= tr('Email Address') ?></div>
                    <div class="fw-bold"><?= htmlspecialchars($currentUser->getEmail(), ENT_QUOTES, 'UTF-8') ?></div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3 rounded-3" style="background:#0D0D10;border:1px solid var(--hb-border);">
                    <div class="eyebrow mb-1"><?= tr('Phone Number') ?></div>
                    <div class="fw-bold"><?= htmlspecialchars($currentUser->getPhone() ?? 'Not provided', ENT_QUOTES, 'UTF-8') ?></div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3 rounded-3" style="background:#0D0D10;border:1px solid var(--hb-border);">
                    <div class="eyebrow mb-1"><?= tr('Created At') ?></div>
                    <div class="fw-bold"><?= htmlspecialchars($currentUser->getCreatedAt(), ENT_QUOTES, 'UTF-8') ?></div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3 rounded-3" style="background:#0D0D10;border:1px solid var(--hb-border);">
                    <div class="eyebrow mb-1"><?= tr('Last Updated') ?></div>
                    <div class="fw-bold"><?= htmlspecialchars($currentUser->getUpdatedAt(), ENT_QUOTES, 'UTF-8') ?></div>
                </div>
            </div>
        </div>

        <?php
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        $logoutCsrf = (string)$_SESSION['csrf_token'];
        ?>
        <div class="d-flex justify-content-between align-items-center mt-4 pt-3" style="border-top:1px solid var(--hb-border);">
            <form method="POST" action="index.php?action=logout" class="d-inline m-0">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($logoutCsrf, ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit" class="btn btn-hb-outline">
                    <i class="fa-solid fa-right-from-bracket me-1"></i> <?= tr('Logout') ?>
                </button>
            </form>
        </div>
        <?php require __DIR__ . '/../../includes/passkey-management.php'; ?>
    </div>
    <?php
    $profileAction = 'profile';
    require __DIR__ . '/../blog/profileActivity.php';
    ?>

    <!-- Cross-Module Personal Activity Summary (strictly authenticated user's own data) -->
    <div class="hb-card mt-4">
        <h2 class="h5 text-uppercase mb-3"><i class="fa-solid fa-compass text-coral me-2"></i><?= tr('My Activity Across HB FITNESS') ?></h2>
        <div class="row g-3">
            <div class="col-md-4">
                <div class="p-3 rounded-3 h-100" style="background:#0D0D10;border:1px solid var(--hb-border);">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="eyebrow"><?= tr('My Bookings') ?></span>
                        <a href="index.php?action=my_bookings" class="small text-coral text-decoration-none"><?= tr('View all') ?></a>
                    </div>
                    <?php if (empty($myBookings)): ?>
                        <p class="small text-silver mb-0"><?= tr('No upcoming bookings yet.') ?></p>
                    <?php else: ?>
                        <ul class="list-unstyled small mb-0">
                            <?php foreach (array_slice($myBookings, 0, 3) as $bk): ?>
                                <?php $bkTitle = is_object($bk) && method_exists($bk, 'getSessionTitle') ? $bk->getSessionTitle() : (string)($bk['title'] ?? ''); ?>
                                <li class="mb-1 text-white">• <?= htmlspecialchars($bkTitle, ENT_QUOTES, 'UTF-8') ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 rounded-3 h-100" style="background:#0D0D10;border:1px solid var(--hb-border);">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="eyebrow"><?= tr('My Event Registrations') ?></span>
                        <a href="index.php?action=events" class="small text-coral text-decoration-none"><?= tr('Events') ?></a>
                    </div>
                    <?php if (empty($myEventRegs)): ?>
                        <p class="small text-silver mb-0"><?= tr('No event registrations yet.') ?></p>
                    <?php else: ?>
                        <ul class="list-unstyled small mb-0">
                            <?php foreach (array_slice($myEventRegs, 0, 3) as $ev): ?>
                                <li class="mb-1"><a class="text-white text-decoration-none" href="index.php?action=event&amp;id=<?= (int)$ev['event_id'] ?>">• <?= htmlspecialchars((string)$ev['title'], ENT_QUOTES, 'UTF-8') ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 rounded-3 h-100" style="background:#0D0D10;border:1px solid var(--hb-border);">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="eyebrow"><?= tr('My Marketplace Orders') ?></span>
                        <a href="index.php?action=store" class="small text-coral text-decoration-none"><?= tr('Marketplace') ?></a>
                    </div>
                    <?php if (empty($myMarketOrders)): ?>
                        <p class="small text-silver mb-0"><?= tr('No marketplace orders yet.') ?></p>
                    <?php else: ?>
                        <ul class="list-unstyled small mb-0">
                            <?php foreach (array_slice($myMarketOrders, 0, 3) as $ord): ?>
                                <li class="mb-1 text-white">• <?= htmlspecialchars((string)$ord['item'], ENT_QUOTES, 'UTF-8') ?> <span class="text-silver">(<?= htmlspecialchars(tr((string)$ord['status']), ENT_QUOTES, 'UTF-8') ?>)</span></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php if ($currentUser->getRoleName() === 'coach'): ?>
            <div class="d-flex flex-wrap gap-2 mt-3 pt-3" style="border-top:1px solid var(--hb-border);">
                <a href="index.php?action=coach_recipes" class="btn btn-hb-outline btn-sm">
                    <i class="fa-solid fa-carrot me-1 text-coral"></i> <?= tr('My recipes') ?> (<?= (int)($myCoachRecipeCount ?? 0) ?>)
                </a>
                <a href="index.php?action=coach_sessions" class="btn btn-hb-outline btn-sm">
                    <i class="fa-solid fa-calendar-check me-1 text-coral"></i> <?= tr('Manage Sessions') ?> (<?= (int)($myCoachSessionCount ?? 0) ?>)
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php
$content = (string)ob_get_clean();
$title   = 'My Profile — HB FITNESS';
require __DIR__ . '/../../layout.php';
