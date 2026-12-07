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
<nav class="navbar navbar-expand-lg fo-navbar sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2 text-white font-heading" href="index.php?action=home">
            <img src="Views/assets/images/hb-monogram.svg" alt="HB FITNESS" class="fo-brand-img">
            <div>
                <span class="text-silver">HB</span> <span class="text-coral">FITNESS</span>
                <small class="d-block eyebrow" style="font-size:0.62rem;"><?= tr('Train smart. Reuse more.') ?></small>
            </div>
        </a>

        <button class="navbar-toggler border-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#foNavMenu">
            <i class="fa-solid fa-bars text-white"></i>
        </button>

        <div class="collapse navbar-collapse" id="foNavMenu">
            <ul class="navbar-nav mx-auto gap-1">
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
                <?php if ($navUserRole === 'coach'): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $isActive('admin_sessions') ?>" href="index.php?action=coach_sessions" data-tour-target="front-coach-sessions">
                            <i class="fa-solid fa-calendar-check me-1"></i> <?= tr('Manage Sessions') ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $isActive('admin_recipes') ?>" href="index.php?action=coach_recipes" data-tour-target="front-coach-recipes">
                            <i class="fa-solid fa-carrot me-1"></i> <?= tr('Manage Recipes') ?>
                        </a>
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

            <div class="d-flex align-items-center gap-2 mt-3 mt-lg-0">
                <?php if ($navUserRole !== null): ?>
                    <span class="hb-badge <?= $navUserRole === 'admin' ? 'hb-badge-admin' : 'hb-badge-user' ?>">
                        <i class="fa-solid fa-user-check"></i>
                        <?= htmlspecialchars((string)$navUserName, ENT_QUOTES, 'UTF-8') ?>
                        <?php if ($navUserRole === 'admin'): ?>
                            (<?= htmlspecialchars(tr('Admin'), ENT_QUOTES, 'UTF-8') ?>)
                        <?php endif; ?>
                    </span>
                <?php endif; ?>
                <?php if ($isAuthenticated): ?>
                    <a href="index.php?action=logout" class="btn btn-hb-outline btn-sm">
                        <i class="fa-solid fa-right-from-bracket me-1"></i> <?= tr('Logout') ?>
                    </a>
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
