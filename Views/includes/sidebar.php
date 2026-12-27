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
        <img class="hb-logo-48" src="Views/assets/images/hb-monogram.svg" alt="HB FITNESS">
        <div>
            <div class="font-heading fw-bold hb-fs-115-lh1">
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

            <details class="bo-nav-group" name="bo-sidebar-modules"<?= $boGroupOpen(['admin_users', 'admin_create_user', 'admin_roles', 'admin_verified_coaches'], true) ?>>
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
                <a href="index.php?action=admin_verified_coaches" class="bo-nav-link <?= $boActive('admin_verified_coaches') ?>">
                    <i class="fa-solid fa-certificate"></i> <?= tr('Verified Coaches') ?>
                </a>
                <a href="index.php?action=admin_email_queue" class="bo-nav-link <?= $boActive('admin_email_queue') ?>">
                    <i class="fa-solid fa-envelope-open-text"></i> <?= tr('Email Queue') ?>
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

            <details class="bo-nav-group" name="bo-sidebar-modules"<?= $boGroupOpen(['admin_recipes', 'recipes']) ?>>
                <summary class="bo-nav-label" data-tour-target="admin-recipes">
                    <i class="fa-solid fa-utensils bo-nav-section-icon" aria-hidden="true"></i>
                    <span><?= tr('Nutrition & Recipes') ?></span>
                    <i class="fa-solid fa-chevron-down bo-nav-chevron" aria-hidden="true"></i>
                </summary>
                <a href="index.php?action=admin_recipes" class="bo-nav-link <?= $boActive('admin_recipes') ?>">
                    <i class="fa-solid fa-utensils"></i> <?= tr('Manage Recipes') ?>
                </a>
                <a href="index.php?action=recipes" class="bo-nav-link">
                    <i class="fa-solid fa-book-open"></i> <?= tr('Browse Recipes') ?>
                </a>
            </details>

            <details class="bo-nav-group" name="bo-sidebar-modules"<?= $boGroupOpen(['market_admin', 'store']) ?>>
                <summary class="bo-nav-label" data-tour-target="admin-marketplace">
                    <i class="fa-solid fa-cart-shopping bo-nav-section-icon" aria-hidden="true"></i>
                    <span><?= tr('Marketplace') ?></span>
                    <i class="fa-solid fa-chevron-down bo-nav-chevron" aria-hidden="true"></i>
                </summary>
                <a href="index.php?action=market_admin" class="bo-nav-link <?= $boActive('market_admin') ?>">
                    <i class="fa-solid fa-shop"></i> <?= tr('Market Admin') ?>
                </a>
                <a href="index.php?action=store" class="bo-nav-link">
                    <i class="fa-solid fa-bag-shopping"></i> <?= tr('View Storefront') ?>
                </a>
            </details>

            <details class="bo-nav-group" name="bo-sidebar-modules"<?= $boGroupOpen(['admin_blog_dashboard', 'admin_articles', 'admin_article_details', 'admin_article_preview', 'admin_create_article', 'admin_comments', 'admin_comment_details', 'admin_blog_taxonomy', 'admin_blog_analytics', 'admin_blog_trash', 'blog']) ?>>
                <summary class="bo-nav-label" data-tour-target="admin-blog">
                    <i class="fa-solid fa-file-lines bo-nav-section-icon" aria-hidden="true"></i>
                    <span><?= tr('Blog Management') ?></span>
                    <i class="fa-solid fa-chevron-down bo-nav-chevron" aria-hidden="true"></i>
                </summary>
                <a href="index.php?action=admin_blog_dashboard" class="bo-nav-link <?= $boActive('admin_blog_dashboard') ?>">
                    <i class="fa-solid fa-gauge-high"></i> <?= tr('Blog Overview') ?>
                </a>
                <a href="index.php?action=admin_articles" class="bo-nav-link <?= in_array($currentPage, ['admin_articles', 'admin_article_details', 'admin_article_preview'], true) ? 'active' : '' ?>">
                    <i class="fa-solid fa-newspaper"></i> <?= tr('All Articles') ?>
                </a>
                <a href="index.php?action=create_article" class="bo-nav-link <?= $boActive('admin_create_article') ?>">
                    <i class="fa-solid fa-pen-nib"></i> <?= tr('New Article') ?>
                </a>
                <a href="index.php?action=admin_blog_taxonomy" class="bo-nav-link <?= $boActive('admin_blog_taxonomy') ?>">
                    <i class="fa-solid fa-tags"></i> <?= tr('Categories & Tags') ?>
                </a>
                <a href="index.php?action=admin_comments" class="bo-nav-link <?= in_array($currentPage, ['admin_comments', 'admin_comment_details'], true) ? 'active' : '' ?>">
                    <i class="fa-solid fa-comments"></i> <?= tr('Moderate Comments') ?>
                </a>
                <a href="index.php?action=admin_blog_analytics" class="bo-nav-link <?= $boActive('admin_blog_analytics') ?>">
                    <i class="fa-solid fa-chart-column"></i> <?= tr('Blog Analytics') ?>
                </a>
                <a href="index.php?action=admin_blog_trash" class="bo-nav-link <?= $boActive('admin_blog_trash') ?>">
                    <i class="fa-solid fa-trash-can-arrow-up"></i> <?= tr('Recycle Bin') ?>
                </a>
                <a href="index.php?action=blog" class="bo-nav-link">
                    <i class="fa-solid fa-globe"></i> <?= tr('View Public Blog') ?>
                </a>
            </details>

            <details class="bo-nav-group" name="bo-sidebar-modules"<?= $boGroupOpen([
                'admin_events', 'admin_create_event', 'admin_update_event', 'admin_event_registrations',
                'admin_event_qr_checkin',
                'admin_sponsors', 'admin_create_sponsor', 'admin_update_sponsor',
                'admin_sponsor_qr', 'admin_sponsor_qr_image',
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
                <a href="index.php?action=admin_event_qr_checkin" class="bo-nav-link <?= $boActive('admin_event_qr_checkin') ?>">
                    <i class="fa-solid fa-qrcode"></i> <?= tr('Event QR Check-in') ?>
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
            <details class="bo-nav-group" name="bo-sidebar-modules"<?= $boGroupOpen(['admin_sessions', 'coach_sessions', 'admin_session_bookings', 'coach_session_bookings', 'admin_coaching_qr_checkin']) ?>>
                <summary class="bo-nav-label" data-tour-target="coach-sessions">
                    <i class="fa-solid fa-user-group bo-nav-section-icon" aria-hidden="true"></i>
                    <span><?= tr('Coaching Sessions') ?></span>
                    <i class="fa-solid fa-chevron-down bo-nav-chevron" aria-hidden="true"></i>
                </summary>
                <a href="index.php?action=<?= $isAdmin ? 'admin_sessions' : 'coach_sessions' ?>" class="bo-nav-link <?= in_array($currentPage, ['admin_sessions', 'coach_sessions', 'admin_session_bookings', 'coach_session_bookings'], true) ? 'active' : '' ?>" data-tour-target="coach-manage-sessions">
                    <i class="fa-solid fa-calendar-plus"></i> <?= tr('Manage Sessions') ?>
                </a>
                <a href="index.php?action=admin_coaching_qr_checkin" class="bo-nav-link <?= $boActive('admin_coaching_qr_checkin') ?>">
                    <i class="fa-solid fa-qrcode"></i> <?= tr('Coaching QR Check-in') ?>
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
                <div class="hb-avatar hb-fs-85">
                    <?= htmlspecialchars($sideUserInitials, ENT_QUOTES, 'UTF-8') ?>
                </div>
                <span class="bo-sidebar-avatar-status" aria-hidden="true"></span>
            </div>
            <div class="overflow-hidden">
                <div class="fw-bold text-truncate hb-fs-86">
                    <?= htmlspecialchars($sideUserName, ENT_QUOTES, 'UTF-8') ?>
                </div>
                <div class="eyebrow hb-fs-65"><?= htmlspecialchars(tr(ucfirst($sideUserRole)), ENT_QUOTES, 'UTF-8') ?></div>
            </div>
        </a>
        <?php $sideLogoutCsrf = (string)($csrfToken ?? (function_exists('hb_csrf_token') ? hb_csrf_token() : '')); ?>
        <form method="POST" action="index.php?action=logout" class="m-0">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($sideLogoutCsrf, ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit" class="btn btn-hb-outline btn-sm w-100">
                <i class="fa-solid fa-right-from-bracket me-1"></i> <?= tr('Sign Out') ?>
            </button>
        </form>
    </div>
</aside>
