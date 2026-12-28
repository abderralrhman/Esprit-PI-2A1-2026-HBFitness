<?php
/**
 * Views/Backoffice/userDetails.php
 * Dedicated Backoffice User Details view (stays inside layout_admin.php).
 * Expects: $currentUser (User), $targetUser (User), $userSummary (array)
 */
declare(strict_types=1);

$e = static fn (mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$currentPage = 'admin_users';
$pageHeading = 'User Details';
$title       = $e($targetUser->getFullName()) . ' — ' . tr('HB FITNESS');

ob_start();
?>
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb small mb-0">
        <li class="breadcrumb-item"><a class="text-silver text-decoration-none" href="index.php?action=admin_dashboard"><?= tr('Dashboard') ?></a></li>
        <li class="breadcrumb-item"><a class="text-silver text-decoration-none" href="index.php?action=admin_users"><?= tr('Users') ?></a></li>
        <li class="breadcrumb-item active text-white" aria-current="page">#<?= $targetUser->getId() ?> — <?= $e($targetUser->getFullName()) ?></li>
    </ol>
</nav>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1"><?= $e($targetUser->getFullName()) ?></h1>
        <div class="d-flex flex-wrap gap-2">
            <span class="hb-badge <?= $targetUser->getRoleName() === 'admin' ? 'hb-badge-admin' : 'hb-badge-user' ?>">
                <?= $e(tr($targetUser->getRoleName())) ?>
            </span>
            <span class="hb-badge <?= $targetUser->getStatusName() === 'active' ? 'hb-badge-active' : 'hb-badge-suspended' ?>">
                <?= $e(tr($targetUser->getStatusName())) ?>
            </span>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-hb-outline btn-sm" href="index.php?action=admin_users">
            <i class="fa-solid fa-arrow-left me-1"></i> <?= tr('Back to Users') ?>
        </a>
        <a class="btn btn-hb-primary btn-sm" href="index.php?action=admin_update_user&amp;id=<?= $targetUser->getId() ?>">
            <i class="fa-solid fa-pen me-1"></i> <?= tr('Edit') ?>
        </a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="hb-card h-100">
            <h2 class="h5 mb-3"><i class="fa-solid fa-id-card text-coral me-2"></i><?= tr('Account Information') ?></h2>
            <dl class="row mb-0 small">
                <dt class="col-sm-4 text-silver"><?= tr('User ID') ?></dt>
                <dd class="col-sm-8">#<?= $targetUser->getId() ?></dd>
                <dt class="col-sm-4 text-silver"><?= tr('Full Name') ?></dt>
                <dd class="col-sm-8"><?= $e($targetUser->getFullName()) ?></dd>
                <dt class="col-sm-4 text-silver"><?= tr('Email') ?></dt>
                <dd class="col-sm-8"><?= $e($targetUser->getEmail()) ?></dd>
                <dt class="col-sm-4 text-silver"><?= tr('Phone') ?></dt>
                <dd class="col-sm-8"><?= $e($targetUser->getPhone() ?: '—') ?></dd>
                <dt class="col-sm-4 text-silver"><?= tr('Created') ?></dt>
                <dd class="col-sm-8"><?= $e($targetUser->getCreatedAt() ?? '—') ?></dd>
            </dl>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="hb-card h-100">
            <h2 class="h5 mb-3"><i class="fa-solid fa-chart-simple text-coral me-2"></i><?= tr('Cross-Module Activity') ?></h2>
            <div class="row g-3">
                <div class="col-6 col-md-4"><div class="p-3 rounded border border-secondary text-center"><small class="text-silver d-block"><?= tr('Articles') ?></small><strong class="h4 mb-0"><?= (int)($userSummary['articles'] ?? 0) ?></strong></div></div>
                <div class="col-6 col-md-4"><div class="p-3 rounded border border-secondary text-center"><small class="text-silver d-block"><?= tr('Recipes') ?></small><strong class="h4 mb-0"><?= (int)($userSummary['recipes'] ?? 0) ?></strong></div></div>
                <div class="col-6 col-md-4"><div class="p-3 rounded border border-secondary text-center"><small class="text-silver d-block"><?= tr('Bookings') ?></small><strong class="h4 mb-0"><?= (int)($userSummary['bookings'] ?? 0) ?></strong></div></div>
                <div class="col-6 col-md-4"><div class="p-3 rounded border border-secondary text-center"><small class="text-silver d-block"><?= tr('Event Registrations') ?></small><strong class="h4 mb-0"><?= (int)($userSummary['event_registrations'] ?? 0) ?></strong></div></div>
                <div class="col-6 col-md-4"><div class="p-3 rounded border border-secondary text-center"><small class="text-silver d-block"><?= tr('Marketplace Orders') ?></small><strong class="h4 mb-0"><?= (int)($userSummary['market_orders'] ?? 0) ?></strong></div></div>
                <div class="col-6 col-md-4"><div class="p-3 rounded border border-secondary text-center"><small class="text-silver d-block"><?= tr('HB Points') ?></small><strong class="h4 text-warning mb-0"><?= (int)($userSummary['hb_points'] ?? 0) ?></strong></div></div>
            </div>
        </div>
    </div>
</div>
<?php
$content = (string)ob_get_clean();
require __DIR__ . '/../../layout_admin.php';
