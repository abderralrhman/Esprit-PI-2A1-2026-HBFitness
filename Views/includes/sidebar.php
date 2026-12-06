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
                <span class="text-silver">HB</span> <span class="text-coral"><?= $isAdmin ? 'ADMIN' : 'COACH' ?></span>
            </div>
            <small class="eyebrow bo-sidebar-kicker"><?= $isAdmin ? 'Access Panel' : 'Coaching Console' ?></small>
        </div>
    </div>

    <nav class="bo-sidebar-nav">
        <?php if ($isAdmin): ?>
            <div class="bo-nav-label bo-nav-overview"><span aria-hidden="true"></span>Overview</div>
            <a href="index.php?action=admin_dashboard" class="bo-nav-link <?= $boActive('admin_dashboard') ?>">
                <i class="fa-solid fa-chart-line"></i> Dashboard
            </a>

            <details class="bo-nav-group" name="bo-sidebar-modules"<?= $boGroupOpen(['admin_users', 'admin_create_user', 'admin_roles'], true) ?>>
                <summary class="bo-nav-label">
                    <i class="fa-solid fa-users bo-nav-section-icon" aria-hidden="true"></i>
                    <span>User Management</span>
                    <i class="fa-solid fa-chevron-down bo-nav-chevron" aria-hidden="true"></i>
                </summary>
                <a href="index.php?action=admin_users" class="bo-nav-link <?= $boActive('admin_users') ?>">
                    <i class="fa-solid fa-users"></i> All Users
                </a>
                <a href="index.php?action=admin_create_user" class="bo-nav-link <?= $boActive('admin_create_user') ?>">
                    <i class="fa-solid fa-user-plus"></i> Create User
                </a>
                <a href="index.php?action=admin_roles" class="bo-nav-link <?= $boActive('admin_roles') ?>">
                    <i class="fa-solid fa-user-shield"></i> Roles &amp; Statuses
                </a>
            </details>

            <details class="bo-nav-group" name="bo-sidebar-modules"<?= $boGroupOpen(['admin_workouts', 'workouts']) ?>>
                <summary class="bo-nav-label">
                    <i class="fa-solid fa-dumbbell bo-nav-section-icon" aria-hidden="true"></i>
                    <span>Workout Programs</span>
                    <i class="fa-solid fa-chevron-down bo-nav-chevron" aria-hidden="true"></i>
                </summary>
                <a href="index.php?action=admin_workouts" class="bo-nav-link <?= $boActive('admin_workouts') ?>">
                    <i class="fa-solid fa-dumbbell"></i> Manage Workouts
                </a>
                <a href="index.php?action=workouts" class="bo-nav-link">
                    <i class="fa-solid fa-list"></i> Browse Plans
                </a>
            </details>

            <details class="bo-nav-group" name="bo-sidebar-modules"<?= $boGroupOpen(['admin_recipes', 'recipes']) ?>>
                <summary class="bo-nav-label">
                    <i class="fa-solid fa-utensils bo-nav-section-icon" aria-hidden="true"></i>
                    <span>Nutrition &amp; Recipes</span>
                    <i class="fa-solid fa-chevron-down bo-nav-chevron" aria-hidden="true"></i>
                </summary>
                <a href="index.php?action=admin_recipes" class="bo-nav-link <?= $boActive('admin_recipes') ?>">
                    <i class="fa-solid fa-utensils"></i> Manage Recipes
                </a>
                <a href="index.php?action=recipes" class="bo-nav-link">
                    <i class="fa-solid fa-book-open"></i> Browse Recipes
                </a>
            </details>

            <details class="bo-nav-group" name="bo-sidebar-modules"<?= $boGroupOpen(['market_admin', 'store']) ?>>
                <summary class="bo-nav-label">
                    <i class="fa-solid fa-cart-shopping bo-nav-section-icon" aria-hidden="true"></i>
                    <span>Marketplace</span>
                    <i class="fa-solid fa-chevron-down bo-nav-chevron" aria-hidden="true"></i>
                </summary>
                <a href="index.php?action=market_admin" class="bo-nav-link <?= $boActive('market_admin') ?>">
                    <i class="fa-solid fa-shop"></i> Market Admin
                </a>
                <a href="index.php?action=store" class="bo-nav-link">
                    <i class="fa-solid fa-bag-shopping"></i> View Storefront
                </a>
            </details>

            <details class="bo-nav-group" name="bo-sidebar-modules"<?= $boGroupOpen(['admin_blog_dashboard', 'admin_articles', 'admin_create_article', 'admin_comments', 'blog']) ?>>
                <summary class="bo-nav-label">
                    <i class="fa-solid fa-file-lines bo-nav-section-icon" aria-hidden="true"></i>
                    <span>Blog Management</span>
                    <i class="fa-solid fa-chevron-down bo-nav-chevron" aria-hidden="true"></i>
                </summary>
                <a href="index.php?action=admin_blog_dashboard" class="bo-nav-link <?= $boActive('admin_blog_dashboard') ?>">
                    <i class="fa-solid fa-gauge-high"></i> Blog Overview
                </a>
                <a href="index.php?action=admin_articles" class="bo-nav-link <?= $boActive('admin_articles') ?>">
                    <i class="fa-solid fa-newspaper"></i> All Articles
                </a>
                <a href="index.php?action=create_article" class="bo-nav-link <?= $boActive('admin_create_article') ?>">
                    <i class="fa-solid fa-pen-nib"></i> New Article
                </a>
                <a href="index.php?action=admin_comments" class="bo-nav-link <?= $boActive('admin_comments') ?>">
                    <i class="fa-solid fa-comments"></i> Moderate Comments
                </a>
                <a href="index.php?action=blog" class="bo-nav-link">
                    <i class="fa-solid fa-globe"></i> View Public Blog
                </a>
            </details>

            <details class="bo-nav-group" name="bo-sidebar-modules"<?= $boGroupOpen([
                'admin_events', 'admin_create_event', 'admin_update_event', 'admin_event_registrations',
                'admin_sponsors', 'admin_create_sponsor', 'admin_update_sponsor',
            ]) ?>>
                <summary class="bo-nav-label">
                    <i class="fa-solid fa-calendar-days bo-nav-section-icon" aria-hidden="true"></i>
                    <span>Events &amp; Sponsors</span>
                    <i class="fa-solid fa-chevron-down bo-nav-chevron" aria-hidden="true"></i>
                </summary>
                <a href="index.php?action=admin_events" class="bo-nav-link <?= in_array(
                    $currentPage, ['admin_events', 'admin_create_event', 'admin_update_event', 'admin_event_registrations'], true
                ) ? 'active' : '' ?>">
                    <i class="fa-solid fa-calendar-days"></i> Events
                </a>
                <a href="index.php?action=admin_sponsors" class="bo-nav-link <?= in_array(
                    $currentPage, ['admin_sponsors', 'admin_create_sponsor', 'admin_update_sponsor'], true
                ) ? 'active' : '' ?>">
                    <i class="fa-solid fa-handshake"></i> Sponsors
                </a>
            </details>
        <?php endif; ?>

        <?php if (in_array($sideUserRole, ['admin', 'coach'], true)): ?>
            <details class="bo-nav-group" name="bo-sidebar-modules"<?= $boGroupOpen(['admin_sessions', 'coach_sessions']) ?>>
                <summary class="bo-nav-label">
                    <i class="fa-solid fa-user-group bo-nav-section-icon" aria-hidden="true"></i>
                    <span>Coaching Sessions</span>
                    <i class="fa-solid fa-chevron-down bo-nav-chevron" aria-hidden="true"></i>
                </summary>
                <a href="index.php?action=<?= $isAdmin ? 'admin_sessions' : 'coach_sessions' ?>" class="bo-nav-link <?= in_array($currentPage, ['admin_sessions', 'coach_sessions'], true) ? 'active' : '' ?>">
                    <i class="fa-solid fa-calendar-plus"></i> Manage Sessions
                </a>
            </details>
        <?php endif; ?>
        
        <?php if (!$isAdmin): ?>
                <a href="index.php?action=coach_recipes" class="bo-nav-link <?= $boActive('admin_recipes') ?>">
                    <i class="fa-solid fa-utensils"></i> Manage Recipes
                </a>
        <?php endif; ?>
    </nav>

    <div class="bo-sidebar-footer">
        <a href="index.php?action=<?= htmlspecialchars($profileAction, ENT_QUOTES, 'UTF-8') ?>" class="bo-sidebar-profile d-flex align-items-center gap-2 text-decoration-none text-white">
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
                <div class="eyebrow" style="font-size:0.65rem;"><?= htmlspecialchars(ucfirst($sideUserRole), ENT_QUOTES, 'UTF-8') ?></div>
            </div>
        </a>
        <a href="index.php?action=logout" class="btn btn-hb-outline btn-sm w-100">
            <i class="fa-solid fa-right-from-bracket me-1"></i> Sign Out
        </a>
    </div>
</aside>
