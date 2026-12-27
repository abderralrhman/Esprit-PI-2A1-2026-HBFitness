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
$profileAction = $isAdmin ? 'admin_profile' : 'profile';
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
            <details class="bo-nav-group" name="bo-sidebar-modules"<?= $boGroupOpen([
                'admin_events', 'admin_create_event', 'admin_update_event', 'admin_event_registrations',
                'admin_sponsors', 'admin_create_sponsor', 'admin_update_sponsor', 'admin_sponsor_qr',
                'admin_sponsor_qr_image',
            ]) ?>>
                <summary class="bo-nav-label" data-tour-target="admin-events">
                    <i class="fa-solid fa-calendar-days bo-nav-section-icon" aria-hidden="true"></i>
                    <span><?= tr('Events & Sponsors') ?></span>
                    <i class="fa-solid fa-chevron-down bo-nav-chevron" aria-hidden="true"></i>
                </summary>
                <a href="index.php?action=admin_events" class="bo-nav-link <?= in_array(
                    $currentPage, ['admin_events', 'admin_create_event', 'admin_update_event', 'admin_event_registrations'], true
                ) ? 'active' : '' ?>">
                    <i class="fa-solid fa-calendar-days"></i> <?= tr('Events') ?>
                </a>
                <a href="index.php?action=admin_sponsors" class="bo-nav-link <?= in_array(
                    $currentPage, [
                        'admin_sponsors', 'admin_create_sponsor', 'admin_update_sponsor',
                        'admin_sponsor_qr', 'admin_sponsor_qr_image',
                    ], true
                ) ? 'active' : '' ?>">
                    <i class="fa-solid fa-handshake"></i> <?= tr('Sponsors') ?>
                </a>
            </details>
        <?php endif; ?>

        <?php if (in_array($sideUserRole, ['admin', 'coach'], true)): ?>
            <details class="bo-nav-group" name="bo-sidebar-modules"<?= $boGroupOpen(['admin_sessions', 'coach_sessions']) ?>>
                <summary class="bo-nav-label" data-tour-target="coach-sessions">
                    <i class="fa-solid fa-user-group bo-nav-section-icon" aria-hidden="true"></i>
                    <span><?= tr('Coaching Sessions') ?></span>
                    <i class="fa-solid fa-chevron-down bo-nav-chevron" aria-hidden="true"></i>
                </summary>
                <a href="index.php?action=<?= $isAdmin ? 'admin_sessions' : 'coach_sessions' ?>" class="bo-nav-link <?= in_array($currentPage, ['admin_sessions', 'coach_sessions'], true) ? 'active' : '' ?>" data-tour-target="coach-manage-sessions">
                    <i class="fa-solid fa-calendar-plus"></i> <?= tr('Manage Sessions') ?>
                </a>
            </details>
        <?php endif; ?>
        
        <?php if (!$isAdmin): ?>
                <a href="index.php?action=coach_recipes" class="bo-nav-link <?= $boActive('admin_recipes') ?>" data-tour-target="coach-manage-recipes">
                    <i class="fa-solid fa-utensils"></i> <?= tr('Manage Recipes') ?>
                </a>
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
