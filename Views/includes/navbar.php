<?php
/**
 * Views/includes/navbar.php
 * Clean Frontoffice Header + Accessible Expandable Navigation Drawer
 * Expects: $currentPage (string), $currentUser (?User|?array)
 */
$currentPage = $currentPage ?? 'home';
$currentUser = $currentUser ?? null;

$navUserRole = null;
$navUserName = null;
if (is_object($currentUser) && method_exists($currentUser, 'getRoleName')) {
    $navUserRole = (string)$currentUser->getRoleName();
    $navUserName = (string)$currentUser->getFullName();
} elseif (is_array($currentUser) && !empty($currentUser['role'])) {
    $navUserRole = (string)$currentUser['role'];
    $navUserName = (string)($currentUser['full_name'] ?? 'User');
}

$isAuthenticated = $currentUser !== null;
$isActive        = static fn(string $page): string => $currentPage === $page ? 'active' : '';
$isBlogActive    = in_array($currentPage, ['blog', 'articles', 'my_comments', 'saved_articles', 'create_article'], true) ? 'active' : '';
$navDisplayName  = $navUserName !== null ? tr_name($navUserName) : '';
$navInitial      = $navDisplayName !== '' ? mb_strtoupper(mb_substr($navDisplayName, 0, 1, 'UTF-8'), 'UTF-8') : 'H';
$navProfileHref  = $navUserRole === 'admin' ? 'index.php?action=admin_profile' : 'index.php?action=profile';
$navLogoutCsrf   = (string)($csrfToken ?? (function_exists('hb_csrf_token') ? hb_csrf_token() : ''));
?>
<header class="fo-navbar sticky-top">
    <div class="container-fluid px-3 px-xl-4">
        <div class="hb-header-bar">
            <a class="navbar-brand d-flex align-items-center gap-2 text-white font-heading m-0" href="index.php?action=home">
                <img src="Views/assets/images/hb-monogram.svg" alt="HB FITNESS" class="fo-brand-img">
                <div>
                    <span class="text-silver">HB</span> <span class="text-coral">FITNESS</span>
                    <small class="d-block eyebrow d-none d-sm-block hb-fs-62"><?= tr('Train smart. Reuse more.') ?></small>
                </div>
            </a>

            <div class="hb-header-slogan" aria-label="<?= htmlspecialchars(tr('YOUR FITNESS. YOUR FUTURE.'), ENT_QUOTES, 'UTF-8') ?>">
                <span class="hb-slogan-primary"><?= htmlspecialchars(tr('YOUR FITNESS.'), ENT_QUOTES, 'UTF-8') ?></span>
                <span class="hb-slogan-accent"><?= htmlspecialchars(tr('YOUR FUTURE.'), ENT_QUOTES, 'UTF-8') ?></span>
            </div>

            <div class="hb-header-actions">
                <button type="button"
                        id="hbDrawerOpenBtn"
                        class="hb-drawer-toggle"
                        aria-controls="hbNavDrawer"
                        aria-expanded="false"
                        aria-label="<?= htmlspecialchars(tr('Open navigation menu'), ENT_QUOTES, 'UTF-8') ?>">
                    <i class="fa-solid fa-bars" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </div>
</header>

<div id="hbDrawerBackdrop" class="hb-drawer-backdrop" hidden></div>

<aside id="hbNavDrawer"
       class="hb-nav-drawer"
       role="dialog"
       aria-modal="true"
       aria-labelledby="hbNavDrawerTitle"
       hidden>
    <div class="hb-drawer-header">
        <div class="d-flex align-items-center gap-2">
            <img src="Views/assets/images/hb-monogram.svg" alt="" class="hb-drawer-logo" aria-hidden="true">
            <span id="hbNavDrawerTitle" class="font-heading fw-bold text-white hb-drawer-brand">
                <span class="text-silver">HB</span> <span class="text-coral">FITNESS</span>
            </span>
        </div>
        <button type="button"
                id="hbDrawerCloseBtn"
                class="hb-drawer-close"
                aria-label="<?= htmlspecialchars(tr('Close navigation menu'), ENT_QUOTES, 'UTF-8') ?>">
            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
        </button>
    </div>

    <div class="hb-drawer-lang-bar">
        <span class="hb-drawer-lang-label">
            <i class="fa-solid fa-globe text-coral" aria-hidden="true"></i>
            <?= tr('Language') ?>
        </span>
        <div class="language-switch" role="group" aria-label="<?= htmlspecialchars(tr('Language'), ENT_QUOTES, 'UTF-8') ?>" data-tour-target="front-language">
            <a href="<?= htmlspecialchars(language_switch_url('en'), ENT_QUOTES, 'UTF-8') ?>"
               lang="en" hreflang="en"
               aria-label="<?= htmlspecialchars(tr('English'), ENT_QUOTES, 'UTF-8') ?>"
               class="<?= current_language() === 'en' ? 'active' : '' ?>"
               <?= current_language() === 'en' ? 'aria-current="page"' : '' ?>>EN</a>
            <a href="<?= htmlspecialchars(language_switch_url('ar'), ENT_QUOTES, 'UTF-8') ?>"
               lang="ar" hreflang="ar"
               aria-label="<?= htmlspecialchars(tr('Arabic'), ENT_QUOTES, 'UTF-8') ?>"
               class="<?= current_language() === 'ar' ? 'active' : '' ?>"
               <?= current_language() === 'ar' ? 'aria-current="page"' : '' ?>>AR</a>
        </div>
    </div>

    <?php if ($isAuthenticated && $navUserRole !== null): ?>
        <div class="hb-drawer-user">
            <span class="hb-avatar"><?= htmlspecialchars($navInitial, ENT_QUOTES, 'UTF-8') ?></span>
            <div class="hb-drawer-user-meta">
                <div class="hb-drawer-user-name"><?= htmlspecialchars($navDisplayName, ENT_QUOTES, 'UTF-8') ?></div>
                <span class="hb-badge <?= $navUserRole === 'admin' ? 'hb-badge-admin' : ($navUserRole === 'coach' ? 'hb-badge-coach' : 'hb-badge-user') ?>">
                    <?= htmlspecialchars(tr(ucfirst($navUserRole)), ENT_QUOTES, 'UTF-8') ?>
                </span>
            </div>
        </div>
    <?php endif; ?>

    <nav class="hb-drawer-body" aria-label="<?= htmlspecialchars(tr('Main Navigation'), ENT_QUOTES, 'UTF-8') ?>">
        <div class="hb-drawer-section">
            <div class="hb-drawer-section-title"><?= tr('Main Navigation') ?></div>
            <ul class="hb-drawer-list">
                <li>
                    <a class="hb-drawer-link <?= $isActive('home') ?>" href="index.php?action=home">
                        <i class="fa-solid fa-house" aria-hidden="true"></i>
                        <span><?= tr('Home') ?></span>
                    </a>
                </li>
                <li>
                    <a class="hb-drawer-link <?= $isActive('store') ?>" href="index.php?action=store" data-tour-target="front-marketplace">
                        <i class="fa-solid fa-shop" aria-hidden="true"></i>
                        <span><?= tr('Marketplace') ?></span>
                    </a>
                </li>
                <li>
                    <a class="hb-drawer-link <?= $isBlogActive ?>" href="index.php?action=blog" data-tour-target="front-blog">
                        <i class="fa-solid fa-newspaper" aria-hidden="true"></i>
                        <span><?= tr('Blog & Community') ?></span>
                    </a>
                </li>
                <li>
                    <a class="hb-drawer-link <?= $isActive('workouts') ?>" href="index.php?action=workouts" data-tour-target="front-workouts">
                        <i class="fa-solid fa-dumbbell" aria-hidden="true"></i>
                        <span><?= tr('Workout Programs') ?></span>
                    </a>
                </li>
                <li>
                    <a class="hb-drawer-link <?= $isActive('recipes') ?>" href="index.php?action=recipes" data-tour-target="front-recipes">
                        <i class="fa-solid fa-utensils" aria-hidden="true"></i>
                        <span><?= tr('Nutrition & Recipes') ?></span>
                    </a>
                </li>
                <li>
                    <a class="hb-drawer-link <?= $isActive('sessions') ?>" href="index.php?action=sessions" data-tour-target="front-sessions">
                        <i class="fa-solid fa-person-running" aria-hidden="true"></i>
                        <span><?= tr('Coaching Sessions') ?></span>
                    </a>
                </li>
                <li>
                    <a class="hb-drawer-link <?= in_array($currentPage, ['events', 'event'], true) ? 'active' : '' ?>" href="index.php?action=events" data-tour-target="front-events">
                        <i class="fa-solid fa-calendar-days" aria-hidden="true"></i>
                        <span><?= tr('Events') ?></span>
                    </a>
                </li>
            </ul>
        </div>

        <div class="hb-drawer-section">
            <div class="hb-drawer-section-title"><?= tr('HB FITNESS Hub') ?></div>
            <ul class="hb-drawer-list">
                <?php if ($isAuthenticated): ?>
                    <li>
                        <a class="hb-drawer-link <?= $isActive('smart_dashboard') ?>" href="index.php?action=smart_dashboard">
                            <i class="fa-solid fa-gauge text-coral" aria-hidden="true"></i>
                            <span><?= tr('HB Smart Dashboard') ?></span>
                        </a>
                    </li>
                <?php endif; ?>
                <li>
                    <a class="hb-drawer-link <?= $isActive('hb_life') ?>" href="index.php?action=hb_life">
                        <i class="fa-solid fa-heart-pulse text-coral" aria-hidden="true"></i>
                        <span><?= tr('HB LIFE') ?></span>
                    </a>
                </li>
                <li>
                    <a class="hb-drawer-link <?= $isActive('green_impact') ?>" href="index.php?action=green_impact">
                        <i class="fa-solid fa-leaf text-success" aria-hidden="true"></i>
                        <span><?= tr('HB Green Impact') ?></span>
                    </a>
                </li>
                <?php if ($isAuthenticated): ?>
                    <li>
                        <a class="hb-drawer-link <?= $isActive('hb_points') ?>" href="index.php?action=hb_points">
                            <i class="fa-solid fa-award text-warning" aria-hidden="true"></i>
                            <span><?= tr('HB Points') ?></span>
                        </a>
                    </li>
                    <li>
                        <a class="hb-drawer-link <?= $isActive('transformation_journey') ?>" href="index.php?action=transformation_journey">
                            <i class="fa-solid fa-flag-checkered text-coral" aria-hidden="true"></i>
                            <span><?= tr('My Journey') ?></span>
                        </a>
                    </li>
                    <li>
                        <a class="hb-drawer-link <?= $isActive('notifications') ?>" href="index.php?action=notifications">
                            <i class="fa-solid fa-bell text-coral" aria-hidden="true"></i>
                            <span><?= tr('Notifications') ?></span>
                        </a>
                    </li>
                <?php endif; ?>
                <li>
                    <a class="hb-drawer-link <?= $isActive('accessibility') ?>" href="index.php?action=accessibility">
                        <i class="fa-solid fa-universal-access text-silver" aria-hidden="true"></i>
                        <span><?= tr('Accessibility Settings') ?></span>
                    </a>
                </li>
            </ul>
        </div>

        <?php if ($navUserRole === 'coach'): ?>
            <div class="hb-drawer-section">
                <div class="hb-drawer-section-title" data-tour-target="front-coach-tools"><?= tr('Coach Tools') ?></div>
                <ul class="hb-drawer-list">
                    <li>
                        <a class="hb-drawer-link <?= $isActive('admin_sessions') ?>" href="index.php?action=coach_sessions" data-tour-target="front-coach-sessions">
                            <i class="fa-solid fa-calendar-check text-coral" aria-hidden="true"></i>
                            <span><?= tr('Manage Sessions') ?></span>
                        </a>
                    </li>
                    <li>
                        <a class="hb-drawer-link <?= $isActive('admin_recipes') ?>" href="index.php?action=coach_recipes" data-tour-target="front-coach-recipes">
                            <i class="fa-solid fa-carrot text-coral" aria-hidden="true"></i>
                            <span><?= tr('Manage Recipes') ?></span>
                        </a>
                    </li>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($navUserRole === 'admin'): ?>
            <div class="hb-drawer-section">
                <div class="hb-drawer-section-title"><?= tr('Administration') ?></div>
                <ul class="hb-drawer-list">
                    <li>
                        <a class="hb-drawer-link" href="index.php?action=admin_dashboard">
                            <i class="fa-solid fa-shield-halved text-coral" aria-hidden="true"></i>
                            <span><?= tr('Admin Backoffice') ?></span>
                        </a>
                    </li>
                </ul>
            </div>
        <?php endif; ?>

        <div class="hb-drawer-section">
            <div class="hb-drawer-section-title"><?= tr('Account') ?></div>
            <ul class="hb-drawer-list">
                <?php if ($isAuthenticated): ?>
                    <li>
                        <a class="hb-drawer-link <?= in_array($currentPage, ['profile', 'edit_profile'], true) ? 'active' : '' ?>"
                           href="<?= htmlspecialchars($navProfileHref, ENT_QUOTES, 'UTF-8') ?>"
                           data-tour-target="front-profile">
                            <i class="fa-solid fa-id-card" aria-hidden="true"></i>
                            <span><?= tr('My Profile') ?></span>
                        </a>
                    </li>
                    <li>
                        <form method="POST" action="index.php?action=logout" class="m-0">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($navLogoutCsrf, ENT_QUOTES, 'UTF-8') ?>">
                            <button type="submit" class="hb-drawer-link hb-drawer-logout w-100 text-start">
                                <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                                <span><?= tr('Logout') ?></span>
                            </button>
                        </form>
                    </li>
                <?php else: ?>
                    <li>
                        <a class="hb-drawer-link <?= $isActive('login') ?>" href="index.php?action=login">
                            <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>
                            <span><?= tr('Log In') ?></span>
                        </a>
                    </li>
                    <li>
                        <a class="hb-drawer-link hb-drawer-cta <?= $isActive('register') ?>" href="index.php?action=register">
                            <i class="fa-solid fa-user-plus" aria-hidden="true"></i>
                            <span><?= tr('Register') ?></span>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>
</aside>
