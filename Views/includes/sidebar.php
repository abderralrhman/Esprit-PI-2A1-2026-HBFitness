<?php
/**
 * Views/includes/sidebar.php
 * Reusable role-aware Backoffice Sidebar
 * Expects: $currentPage (string), $currentUser (User|array)
 */
$currentPage = $currentPage ?? 'admin_dashboard';
$boActive    = static fn(string $key): string => $currentPage === $key ? 'active' : '';
$boGroupOpen = static fn(array $pages, bool $default = false): string =>
    in_array($currentPage, $pages, true) || ($default && $currentPage === 'admin_dashboard') ? ' open' : '';

$sideUserName     = 'Administrator';
$sideUserRole     = 'admin';
$sideUserInitials = 'AD';
if (is_object($currentUser) && method_exists($currentUser, 'getFullName')) {
    $sideUserName = (string)$currentUser->getFullName();
    $sideUserRole = method_exists($currentUser, 'getRoleName')
        ? (string)$currentUser->getRoleName()
        : 'admin';
    $sideUserInitials = method_exists($currentUser, 'getInitials')
        ? (string)$currentUser->getInitials()
        : strtoupper(mb_substr($sideUserName, 0, 2));
} elseif (is_array($currentUser)) {
    $sideUserName = (string)($currentUser['full_name'] ?? 'Administrator');
    $sideUserRole = (string)($currentUser['role'] ?? 'admin');
    $parts        = preg_split('/\s+/', trim($sideUserName)) ?: [];
    $initials     = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $initials .= mb_strtoupper(mb_substr($part, 0, 1));
    }
    $sideUserInitials = $initials !== '' ? $initials : 'AD';
}

$isAdmin = $sideUserRole === 'admin';
$profileAction = 'profile';
?>
<aside class="bo-sidebar" id="boSidebar">
    <div class="bo-sidebar-brand">
        <img src="Views/assets/images/hb-monogram.svg" alt="HB FITNESS" style="height:48px;width:auto;">
        <div>
            <div class="font-heading fw-bold" style="font-size:1.15rem;line-height:1;">
                <span class="text-silver">HB</span> <span class="text-coral"><?= $isAdmin ? tr('ADMIN') : tr('COACH') ?></span>
            </div>
            <small class="eyebrow bo-sidebar-kicker"><?= $isAdmin ? tr('Access Panel') : tr('Coaching Console') ?></small>
        </div>
    </div>

    <nav class="bo-sidebar-nav">
        <?php if ($isAdmin): ?>
            <div class="bo-nav-label bo-nav-overview"><span aria-hidden="true"></span><?= tr('Overview') ?></div>
            <a href="index.php?action=admin_dashboard" class="bo-nav-link <?= $boActive('admin_dashboard') ?>" data-tour-target="admin-dashboard">
                <i class="fa-solid fa-chart-line"></i> <?= tr('Dashboard') ?>
            </a>

            <details class="bo-nav-group" name="bo-sidebar-modules"<?= $boGroupOpen(['admin_users', 'admin_create_user', 'admin_roles'], true) ?>>
                <summary class="bo-nav-label" data-tour-target="admin-users">
                    <i class="fa-solid fa-users bo-nav-section-icon" aria-hidden="true"></i>
                    <span><?= tr('User Management') ?></span>
                    <i class="fa-solid fa-chevron-down bo-nav-chevron" aria-hidden="true"></i>
                </summary>
                <a href="index.php?action=admin_users" class="bo-nav-link <?= $boActive('admin_users') ?>">
                    <i class="fa-solid fa-users"></i> <?= tr('All Users') ?>
                </a>
                <a href="index.php?action=admin_create_user" class="bo-nav-link <?= $boActive('admin_create_user') ?>">
                    <i class="fa-solid fa-user-plus"></i> <?= tr('Create User') ?>
                </a>
                <a href="index.php?action=admin_roles" class="bo-nav-link <?= $boActive('admin_roles') ?>">
                    <i class="fa-solid fa-user-shield"></i> <?= tr('Roles & Statuses') ?>
                </a>
            </details>

            <details class="bo-nav-group" name="bo-sidebar-modules"<?= $boGroupOpen(['admin_workouts', 'workouts']) ?>>
                <summary class="bo-nav-label" data-tour-target="admin-workouts">
                    <i class="fa-solid fa-dumbbell bo-nav-section-icon" aria-hidden="true"></i>
                    <span><?= tr('Workout Programs') ?></span>
                    <i class="fa-solid fa-chevron-down bo-nav-chevron" aria-hidden="true"></i>
                </summary>
                <a href="index.php?action=admin_workouts" class="bo-nav-link <?= $boActive('admin_workouts') ?>">
                    <i class="fa-solid fa-dumbbell"></i> <?= tr('Manage Workouts') ?>
                </a>
                <a href="index.php?action=workouts" class="bo-nav-link">
                    <i class="fa-solid fa-list"></i> <?= tr('Browse Plans') ?>
                </a>
            </details>

        <?php endif; ?>
    </nav>

    <div class="bo-sidebar-footer">
        <div class="language-switch bo-language-switch" role="group" aria-label="<?= htmlspecialchars(tr('Language'), ENT_QUOTES, 'UTF-8') ?>" data-tour-target="backoffice-language">
            <a href="<?= htmlspecialchars(language_switch_url('en'), ENT_QUOTES, 'UTF-8') ?>"
               lang="en" hreflang="en" class="<?= current_language() === 'en' ? 'active' : '' ?>"
               <?= current_language() === 'en' ? 'aria-current="page"' : '' ?>>EN</a>
            <a href="<?= htmlspecialchars(language_switch_url('ar'), ENT_QUOTES, 'UTF-8') ?>"
               lang="ar" hreflang="ar" class="<?= current_language() === 'ar' ? 'active' : '' ?>"
               <?= current_language() === 'ar' ? 'aria-current="page"' : '' ?>><?= tr('Arabic') ?></a>
        </div>
        <a href="index.php?action=<?= htmlspecialchars($profileAction, ENT_QUOTES, 'UTF-8') ?>" class="bo-sidebar-profile d-flex align-items-center gap-2 text-decoration-none text-white" data-tour-target="backoffice-profile">
            <div class="bo-sidebar-avatar">
                <div class="hb-avatar" style="font-size:0.85rem;">
                    <?= htmlspecialchars($sideUserInitials, ENT_QUOTES, 'UTF-8') ?>
                </div>
                <span class="bo-sidebar-avatar-status" aria-hidden="true"></span>
            </div>
            <div class="overflow-hidden">
                <div class="fw-bold text-truncate" style="font-size:0.86rem;">
                    <?= htmlspecialchars($sideUserName, ENT_QUOTES, 'UTF-8') ?>
                </div>
                <div class="eyebrow" style="font-size:0.65rem;"><?= htmlspecialchars(tr(ucfirst($sideUserRole)), ENT_QUOTES, 'UTF-8') ?></div>
            </div>
        </a>
        <a href="index.php?action=logout" class="btn btn-hb-outline btn-sm w-100">
            <i class="fa-solid fa-right-from-bracket me-1"></i> <?= tr('Sign Out') ?>
        </a>
    </div>
</aside>
