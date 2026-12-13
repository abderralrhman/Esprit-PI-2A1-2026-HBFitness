<?php
/**
 * Views/includes/navbar.php
 * Reusable Frontoffice Navigation Bar (User + Marketplace + Blog + Events)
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
?>
<nav class="navbar navbar-expand-xl fo-navbar sticky-top">
    <div class="container-fluid px-3 px-xl-4">
        <a class="navbar-brand d-flex align-items-center gap-2 text-white font-heading me-2" href="index.php?action=home">
            <img src="Views/assets/images/hb-monogram.svg" alt="HB FITNESS" class="fo-brand-img">
            <div>
                <span class="text-silver">HB</span> <span class="text-coral">FITNESS</span>
                <small class="d-block eyebrow d-none d-xxl-block" style="font-size:0.62rem;"><?= tr('Train smart. Reuse more.') ?></small>
            </div>
        </a>

        <button class="navbar-toggler border-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#foNavMenu">
            <i class="fa-solid fa-bars text-white"></i>
        </button>

        <div class="collapse navbar-collapse" id="foNavMenu">
            <ul class="navbar-nav mx-auto gap-0 align-items-xl-center" style="font-size:0.82rem;">
                <?php if (!$isAuthenticated): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $isActive('home') ?>" href="index.php?action=home">
                            <i class="fa-solid fa-house me-1"></i> <?= tr('Home') ?>
                        </a>
                    </li>
                <?php endif; ?>
                <li class="nav-item">
                    <a class="nav-link <?= $isActive('store') ?>" href="index.php?action=store" data-tour-target="front-marketplace">
                        <i class="fa-solid fa-shop me-1"></i> <?= tr('Marketplace') ?>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $isBlogActive ?>" href="index.php?action=blog" data-tour-target="front-blog">
                        <i class="fa-solid fa-newspaper me-1"></i> <?= tr('Blog') ?>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $isActive('workouts') ?>" href="index.php?action=workouts" data-tour-target="front-workouts">
                        <i class="fa-solid fa-dumbbell me-1"></i> <?= tr('Workout Programs') ?>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $isActive('recipes') ?>" href="index.php?action=recipes" data-tour-target="front-recipes">
                        <i class="fa-solid fa-utensils me-1"></i> <?= tr('Nutrition & Recipes') ?>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $isActive('sessions') ?>" href="index.php?action=sessions" data-tour-target="front-sessions">
                        <i class="fa-solid fa-person-running me-1"></i> <?= tr('Coaching Sessions') ?>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= in_array($currentPage, ['events', 'event'], true) ? 'active' : '' ?>"
                       href="index.php?action=events" data-tour-target="front-events">
                        <i class="fa-solid fa-calendar-days me-1"></i> <?= tr('Events') ?>
                    </a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle <?= in_array($currentPage, ['smart_dashboard', 'hb_life', 'green_impact', 'hb_points', 'transformation_journey', 'notifications', 'accessibility'], true) ? 'active' : '' ?>"
                       href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fa-solid fa-compass me-1"></i> <?= tr('Hub') ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-dark">
                        <?php if ($isAuthenticated): ?>
                            <li><a class="dropdown-item <?= $isActive('smart_dashboard') ?>" href="index.php?action=smart_dashboard"><i class="fa-solid fa-gauge me-2 text-coral"></i> <?= tr('HB Smart Dashboard') ?></a></li>
                        <?php endif; ?>
                        <li><a class="dropdown-item <?= $isActive('hb_life') ?>" href="index.php?action=hb_life"><i class="fa-solid fa-heart-pulse me-2 text-coral"></i> <?= tr('HB LIFE') ?></a></li>
                        <li><a class="dropdown-item <?= $isActive('green_impact') ?>" href="index.php?action=green_impact"><i class="fa-solid fa-leaf me-2 text-success"></i> <?= tr('HB Green Impact') ?></a></li>
                        <?php if ($isAuthenticated): ?>
                            <li><a class="dropdown-item <?= $isActive('hb_points') ?>" href="index.php?action=hb_points"><i class="fa-solid fa-award me-2 text-warning"></i> <?= tr('HB Points') ?></a></li>
                            <li><a class="dropdown-item <?= $isActive('transformation_journey') ?>" href="index.php?action=transformation_journey"><i class="fa-solid fa-flag-checkered me-2 text-coral"></i> <?= tr('My Journey') ?></a></li>
                            <li><a class="dropdown-item <?= $isActive('notifications') ?>" href="index.php?action=notifications"><i class="fa-solid fa-bell me-2 text-coral"></i> <?= tr('Notifications') ?></a></li>
                        <?php endif; ?>
                        <li><hr class="dropdown-divider border-secondary"></li>
                        <li><a class="dropdown-item <?= $isActive('accessibility') ?>" href="index.php?action=accessibility"><i class="fa-solid fa-universal-access me-2 text-silver"></i> <?= tr('Accessibility Settings') ?></a></li>
                    </ul>
                </li>
                <?php if ($navUserRole === 'coach'): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle <?= in_array($currentPage, ['admin_sessions', 'admin_recipes'], true) ? 'active' : '' ?>"
                           href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false" data-tour-target="front-coach-tools">
                            <i class="fa-solid fa-sliders me-1"></i> <?= tr('Coach Tools') ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-dark">
                            <li>
                                <a class="dropdown-item <?= $isActive('admin_sessions') ?>" href="index.php?action=coach_sessions" data-tour-target="front-coach-sessions">
                                    <i class="fa-solid fa-calendar-check me-2 text-coral"></i> <?= tr('Manage Sessions') ?>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item <?= $isActive('admin_recipes') ?>" href="index.php?action=coach_recipes" data-tour-target="front-coach-recipes">
                                    <i class="fa-solid fa-carrot me-2 text-coral"></i> <?= tr('Manage Recipes') ?>
                                </a>
                            </li>
                        </ul>
                    </li>
                <?php endif; ?>

                
                <?php if ($isAuthenticated && $navUserRole !== 'admin'): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $isActive('profile') ?>" href="index.php?action=profile" data-tour-target="front-profile">
                            <i class="fa-solid fa-id-card me-1"></i> <?= tr('Profile') ?>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>

            <div class="d-flex align-items-center gap-2 mt-3 mt-xl-0 flex-shrink-0">
                <?php if ($navUserRole !== null): ?>
                    <span class="hb-badge <?= $navUserRole === 'admin' ? 'hb-badge-admin' : 'hb-badge-user' ?> d-none d-xxl-inline-flex">
                        <i class="fa-solid fa-user-check"></i>
                        <?= htmlspecialchars((string)$navUserName, ENT_QUOTES, 'UTF-8') ?>
                        <?php if ($navUserRole === 'admin'): ?>
                            (<?= htmlspecialchars(tr('Admin'), ENT_QUOTES, 'UTF-8') ?>)
                        <?php endif; ?>
                    </span>
                <?php endif; ?>
                <?php if ($isAuthenticated): ?>
                    <?php
                    if (empty($_SESSION['csrf_token'])) {
                        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                    }
                    $navLogoutCsrf = (string)$_SESSION['csrf_token'];
                    ?>
                    <form method="POST" action="index.php?action=logout" class="d-inline m-0">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($navLogoutCsrf, ENT_QUOTES, 'UTF-8') ?>">
                        <button type="submit" class="btn btn-hb-outline btn-sm">
                            <i class="fa-solid fa-right-from-bracket me-1"></i> <?= tr('Logout') ?>
                        </button>
                    </form>
                <?php else: ?>
                    <a href="index.php?action=login" class="btn btn-hb-outline btn-sm">
                        <i class="fa-solid fa-right-to-bracket me-1"></i> <?= tr('Login') ?>
                    </a>
                    <a href="index.php?action=register" class="btn btn-hb-primary btn-sm">
                        <i class="fa-solid fa-user-plus me-1"></i> <?= tr('Register') ?>
                    </a>
                <?php endif; ?>
                <div class="language-switch" role="group" aria-label="<?= htmlspecialchars(tr('Language'), ENT_QUOTES, 'UTF-8') ?>" data-tour-target="front-language">
                    <a href="<?= htmlspecialchars(language_switch_url('en'), ENT_QUOTES, 'UTF-8') ?>"
                       lang="en" hreflang="en" class="<?= current_language() === 'en' ? 'active' : '' ?>"
                       <?= current_language() === 'en' ? 'aria-current="page"' : '' ?>>EN</a>
                    <a href="<?= htmlspecialchars(language_switch_url('ar'), ENT_QUOTES, 'UTF-8') ?>"
                       lang="ar" hreflang="ar" class="<?= current_language() === 'ar' ? 'active' : '' ?>"
                       <?= current_language() === 'ar' ? 'aria-current="page"' : '' ?>><?= tr('Arabic') ?></a>
                </div>
            </div>
        </div>
    </div>
</nav>
