<?php
/**
 * Views/Frontoffice/shared/home.php
 * Unified Frontoffice Homepage for Guests & Authenticated Users (Member / Coach / Admin)
 * Expects: $currentUser (?User), $stats (array), $needsSetup (bool),
 *          $homeLife (array), $homeMarket (array), $homeHubMeta (array)
 */
$e           = static fn(mixed $v): string => htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$homeLife    = is_array($homeLife ?? null) ? $homeLife : [];
$homeMarket  = is_array($homeMarket ?? null) ? $homeMarket : [];
$homeHubMeta = is_array($homeHubMeta ?? null) ? $homeHubMeta : ['points_balance' => null, 'unread_notifs' => 0];
$homeRecs    = is_array($homeLife['recommendations'] ?? null) ? $homeLife['recommendations'] : ['workouts' => [], 'recipes' => []];
$homeRole    = $currentUser ? $currentUser->getRoleName() : null;
$homeName    = $currentUser ? tr_name($currentUser->getFullName()) : '';

$moduleCards = [
    [
        'icon'  => 'fa-shop',
        'title' => 'Marketplace',
        'desc'  => 'Discover pre-loved sports equipment selected by the HB FITNESS community.',
        'href'  => 'index.php?action=store',
    ],
    [
        'icon'  => 'fa-newspaper',
        'title' => 'Blog & Community',
        'desc'  => 'Read science-backed training articles, interactive guides, and athlete discussions.',
        'href'  => 'index.php?action=blog',
    ],
    [
        'icon'  => 'fa-dumbbell',
        'title' => 'Workout Programs',
        'desc'  => 'Follow structured workout plans and exercise tables matched to your level and goal.',
        'href'  => 'index.php?action=workouts',
    ],
    [
        'icon'  => 'fa-utensils',
        'title' => 'Nutrition & Recipes',
        'desc'  => 'Browse healthy recipes with calories, macros, and step-by-step preparation.',
        'href'  => 'index.php?action=recipes',
    ],
    [
        'icon'  => 'fa-person-running',
        'title' => 'Coaching Sessions',
        'desc'  => 'Reserve in-person or online coaching sessions led by certified HB FITNESS coaches.',
        'href'  => 'index.php?action=sessions',
    ],
    [
        'icon'  => 'fa-calendar-days',
        'title' => 'Events & Sponsors',
        'desc'  => 'Join local community fitness events and explore official HB FITNESS sponsors.',
        'href'  => 'index.php?action=events',
    ],
];

ob_start();
?>
<!-- A. Welcome Hero -->
<section class="fo-hero">
    <div class="container">
        <div class="row align-items-center gy-5 gx-lg-5">
            <div class="col-lg-6 reveal">
                <span class="hb-badge hb-badge-admin mb-3">
                    <i class="fa-solid fa-fire-flame-curved"></i> <?= tr('HB FITNESS · TRAIN SMART. REUSE MORE.') ?>
                </span>

                <?php if ($currentUser): ?>
                    <h1 class="fo-hero-title mb-3">
                        <?= tr('Welcome back') ?>,<br>
                        <span class="gradient-text"><?= $e($homeName) ?></span>
                    </h1>
                    <p class="lead text-silver mb-4 hb-mw-560">
                        <?= tr('Your all-in-one gateway to workouts, healthy nutrition, coaching sessions, community events, blog guides, and sustainable sports gear.') ?>
                    </p>
                <?php else: ?>
                    <h1 class="fo-hero-title mb-3">
                        <?= tr('TRAIN SMART AND GROW') ?><br>
                        <span class="gradient-text typed-word" id="typedWord"><?= tr('STRONGER') ?></span>
                    </h1>
                    <p class="lead text-silver mb-4 hb-mw-560">
                        <?= tr('HB FITNESS connects Athletes, Coaches, and Administrators in one sustainable fitness platform with workouts, nutrition, coaching, events, blog guides, and second-hand gear.') ?>
                    </p>
                <?php endif; ?>

                <div class="d-flex flex-wrap gap-3">
                    <?php if ($currentUser): ?>
                        <?php if ($homeRole === 'admin'): ?>
                            <a href="index.php?action=admin_dashboard" class="btn btn-hb-primary btn-lg">
                                <i class="fa-solid fa-shield-halved me-2"></i><?= tr('Admin Backoffice') ?>
                            </a>
                        <?php elseif ($homeRole === 'coach'): ?>
                            <a href="index.php?action=coach_sessions" class="btn btn-hb-primary btn-lg">
                                <i class="fa-solid fa-calendar-check me-2"></i><?= tr('Manage Sessions') ?>
                            </a>
                        <?php else: ?>
                            <a href="index.php?action=smart_dashboard" class="btn btn-hb-primary btn-lg">
                                <i class="fa-solid fa-gauge me-2"></i><?= tr('HB Smart Dashboard') ?>
                            </a>
                        <?php endif; ?>
                        <a href="#explore-modules" class="btn btn-hb-outline btn-lg">
                            <i class="fa-solid fa-grid-2 me-2"></i><?= tr('Explore Our Modules') ?>
                        </a>
                        <a href="index.php?action=transformation_journey" class="btn btn-hb-outline btn-lg">
                            <i class="fa-solid fa-flag-checkered me-2"></i><?= tr('My Journey') ?>
                        </a>
                    <?php else: ?>
                        <a href="index.php?action=register" class="btn btn-hb-primary btn-lg">
                            <i class="fa-solid fa-user-plus me-2"></i><?= tr('Join for Free') ?>
                        </a>
                        <a href="index.php?action=login" class="btn btn-hb-outline btn-lg">
                            <i class="fa-solid fa-right-to-bracket me-2"></i><?= tr('Log In') ?>
                        </a>
                        <a href="#explore-modules" class="btn btn-hb-outline btn-lg">
                            <i class="fa-solid fa-dumbbell me-2"></i><?= tr('Explore Our Modules') ?>
                        </a>
                    <?php endif; ?>
                </div>

                <?php if (!empty($needsSetup)): ?>
                    <div class="hb-alert hb-alert-error mt-4 mb-0">
                        <i class="fa-solid fa-screwdriver-wrench mt-1"></i>
                        <div>
                            <strong><?= tr('First-time local setup:') ?></strong> <?= tr('No administrator account exists yet.') ?>
                            <a href="index.php?action=setup" class="text-white text-decoration-underline fw-bold ms-1"><?= tr('Initialize local demo accounts →') ?></a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="col-lg-6 reveal hb-overflow-hidden">
                <div class="fo-hero-visual hb-mw-100-hidden">
                    <div class="pulse-ring r1"></div>
                    <div class="pulse-ring r2"></div>
                    <div class="pulse-ring r3"></div>

                    <div class="hero-center-logo">
                        <img src="Views/assets/images/hb-fitness-logo.svg" alt="HB FITNESS">
                    </div>

                    <div class="floating-chip hb-hero-float-1">
                        <i class="fa-solid fa-users"></i> <?= (int)($stats['total_users'] ?? 0) ?> <?= tr('registered members') ?>
                    </div>
                    <div class="floating-chip hb-hero-float-2">
                        <i class="fa-solid fa-medal"></i> <?= (int)($stats['total_coaches'] ?? 0) ?> <?= tr('certified coaches') ?>
                    </div>
                    <div class="floating-chip hb-hero-float-3">
                        <i class="fa-solid fa-shield-halved"></i> <?= (int)($stats['total_active'] ?? 0) ?> <?= tr('active accounts') ?>
                    </div>

                    <div class="equalizer-bars">
                        <div class="eq-bar hb-hero-bar-1"></div>
                        <div class="eq-bar hb-hero-bar-2"></div>
                        <div class="eq-bar hb-hero-bar-3"></div>
                        <div class="eq-bar hb-hero-bar-4"></div>
                        <div class="eq-bar hb-hero-bar-5"></div>
                        <div class="eq-bar hb-hero-bar-6"></div>
                        <div class="eq-bar hb-hero-bar-7"></div>
                        <div class="eq-bar hb-hero-bar-8"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- B. Explore Our Modules (All 6 Main Platform Modules) -->
<section class="py-5" id="explore-modules">
    <div class="container">
        <div class="text-center mb-5 reveal">
            <div class="eyebrow mb-2"><?= tr('HB FITNESS Platform') ?></div>
            <h2 class="display-6 text-uppercase"><?= tr('Explore Our Modules') ?></h2>
            <p class="text-silver mx-auto hb-mw-600">
                <?= tr('Everything you need to train smart, eat well, and reuse quality sports equipment in one unified ecosystem.') ?>
            </p>
        </div>

        <div class="row g-4">
            <?php foreach ($moduleCards as $mod): ?>
                <div class="col-md-6 col-lg-4 reveal">
                    <article class="hb-card hb-module-card">
                        <div class="fo-pillar-icon mb-3"><i class="fa-solid <?= $e($mod['icon']) ?>" aria-hidden="true"></i></div>
                        <h3 class="h4 text-uppercase mb-2"><?= tr($mod['title']) ?></h3>
                        <p class="text-silver small flex-grow-1 mb-4"><?= tr($mod['desc']) ?></p>
                        <a href="<?= $e($mod['href']) ?>" class="btn btn-hb-outline btn-sm align-self-start">
                            <?= tr('Explore') ?> <i class="fa-solid fa-arrow-right ms-1" aria-hidden="true"></i>
                        </a>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- C. Your Fitness Hub (Authenticated Shortcuts) -->
<?php if ($currentUser): ?>
<section class="py-4" id="fitness-hub">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4 reveal">
            <div>
                <div class="eyebrow mb-1"><?= tr('Personal Tools & Tracking') ?></div>
                <h2 class="h3 text-uppercase mb-0"><?= tr('Your Fitness Hub') ?></h2>
            </div>
            <a href="index.php?action=smart_dashboard" class="small text-coral text-decoration-none">
                <?= tr('Open HB Smart Dashboard') ?> <i class="fa-solid fa-arrow-right ms-1" aria-hidden="true"></i>
            </a>
        </div>

        <div class="row g-3">
            <div class="col-sm-6 col-lg-4 reveal">
                <a href="index.php?action=smart_dashboard" class="hb-hub-shortcut">
                    <span class="hb-hub-shortcut-icon"><i class="fa-solid fa-gauge" aria-hidden="true"></i></span>
                    <div>
                        <div class="fw-bold"><?= tr('HB Smart Dashboard') ?></div>
                        <div class="small text-silver"><?= tr('Personal activity overview') ?></div>
                    </div>
                </a>
            </div>
            <div class="col-sm-6 col-lg-4 reveal">
                <a href="index.php?action=hb_points" class="hb-hub-shortcut">
                    <span class="hb-hub-shortcut-icon"><i class="fa-solid fa-award text-warning" aria-hidden="true"></i></span>
                    <div>
                        <div class="fw-bold">
                            <?= tr('HB Points') ?>
                            <?php if ($homeHubMeta['points_balance'] !== null): ?>
                                <span class="badge bg-warning text-dark ms-1"><?= (int)$homeHubMeta['points_balance'] ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="small text-silver"><?= tr('Track non-monetary milestones') ?></div>
                    </div>
                </a>
            </div>
            <div class="col-sm-6 col-lg-4 reveal">
                <a href="index.php?action=transformation_journey" class="hb-hub-shortcut">
                    <span class="hb-hub-shortcut-icon"><i class="fa-solid fa-flag-checkered" aria-hidden="true"></i></span>
                    <div>
                        <div class="fw-bold"><?= tr('My Journey') ?></div>
                        <div class="small text-silver"><?= tr('Private goals & progress timeline') ?></div>
                    </div>
                </a>
            </div>
            <div class="col-sm-6 col-lg-4 reveal">
                <a href="index.php?action=notifications" class="hb-hub-shortcut">
                    <span class="hb-hub-shortcut-icon"><i class="fa-solid fa-bell" aria-hidden="true"></i></span>
                    <div>
                        <div class="fw-bold">
                            <?= tr('Notifications') ?>
                            <?php if ((int)$homeHubMeta['unread_notifs'] > 0): ?>
                                <span class="badge bg-danger ms-1"><?= (int)$homeHubMeta['unread_notifs'] ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="small text-silver"><?= tr('Account & booking updates') ?></div>
                    </div>
                </a>
            </div>
            <div class="col-sm-6 col-lg-4 reveal">
                <a href="index.php?action=hb_life" class="hb-hub-shortcut">
                    <span class="hb-hub-shortcut-icon"><i class="fa-solid fa-heart-pulse" aria-hidden="true"></i></span>
                    <div>
                        <div class="fw-bold"><?= tr('HB LIFE') ?></div>
                        <div class="small text-silver"><?= tr('Daily routine inspiration') ?></div>
                    </div>
                </a>
            </div>
            <div class="col-sm-6 col-lg-4 reveal">
                <a href="index.php?action=green_impact" class="hb-hub-shortcut">
                    <span class="hb-hub-shortcut-icon"><i class="fa-solid fa-leaf text-success" aria-hidden="true"></i></span>
                    <div>
                        <div class="fw-bold">
                            <?= tr('HB Green Impact') ?>
                            <span class="badge bg-success ms-1"><?= (int)($homeLife['green_impact']['community_reused_items'] ?? 0) ?></span>
                        </div>
                        <div class="small text-silver"><?= tr('Community equipment reuse impact') ?></div>
                    </div>
                </a>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- D. Recommended & Live Platform Content (Real Database Records) -->
<section class="py-5" id="recommended-content">
    <div class="container">
        <div class="text-center mb-5 reveal">
            <div class="eyebrow mb-2"><?= tr('Live From HB FITNESS') ?></div>
            <h2 class="display-6 text-uppercase"><?= tr('Recommended Content') ?></h2>
        </div>

        <div class="row g-4">
            <!-- Featured Articles -->
            <div class="col-lg-6 reveal">
                <div class="hb-card h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h3 class="h5 text-uppercase mb-0"><i class="fa-solid fa-newspaper text-coral me-2"></i><?= tr('Featured Articles') ?></h3>
                        <a href="index.php?action=articles" class="small text-coral text-decoration-none"><?= tr('View all') ?></a>
                    </div>
                    <?php if (empty($homeLife['articles'])): ?>
                        <p class="text-silver small mb-0"><?= tr('No published articles yet.') ?></p>
                    <?php else: ?>
                        <?php foreach (array_slice($homeLife['articles'], 0, 3) as $art): ?>
                            <div class="py-2 border-bottom border-secondary">
                                <a href="index.php?action=article_details&amp;id=<?= (int)$art['id'] ?>" class="fw-semibold text-white text-decoration-none d-block">
                                    <?= $e(tr_content((string)$art['title'])) ?>
                                </a>
                                <div class="small text-silver">
                                    <?= $e(tr_name((string)$art['author_name'])) ?> &middot; <?= (int)$art['reading_time_min'] ?> <?= tr('min read') ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Popular Recipes -->
            <div class="col-lg-6 reveal">
                <div class="hb-card h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h3 class="h5 text-uppercase mb-0"><i class="fa-solid fa-utensils text-coral me-2"></i><?= tr('Popular Recipes') ?></h3>
                        <a href="index.php?action=recipes" class="small text-coral text-decoration-none"><?= tr('View all') ?></a>
                    </div>
                    <?php if (empty($homeRecs['recipes'])): ?>
                        <p class="text-silver small mb-0"><?= tr('No recipes available yet.') ?></p>
                    <?php else: ?>
                        <?php foreach (array_slice($homeRecs['recipes'], 0, 3) as $rec): ?>
                            <div class="py-2 border-bottom border-secondary d-flex justify-content-between align-items-center gap-2">
                                <div>
                                    <a href="index.php?action=recipe_details&amp;id=<?= (int)$rec['id'] ?>" class="fw-semibold text-white text-decoration-none d-block">
                                        <?= $e(tr_content((string)$rec['title'])) ?>
                                    </a>
                                    <div class="small text-silver">
                                        <?= $e(tr((string)$rec['category'])) ?> &middot; <?= (int)$rec['calories'] ?> <?= tr('kcal') ?> &middot; <?= (int)$rec['prep_minutes'] ?> <?= tr('min') ?>
                                    </div>
                                </div>
                                <a href="index.php?action=recipe_details&amp;id=<?= (int)$rec['id'] ?>" class="btn btn-hb-outline btn-sm"><?= tr('View') ?></a>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Workout Programs -->
            <div class="col-lg-6 reveal">
                <div class="hb-card h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h3 class="h5 text-uppercase mb-0"><i class="fa-solid fa-dumbbell text-coral me-2"></i><?= tr('Workout Programs') ?></h3>
                        <a href="index.php?action=workouts" class="small text-coral text-decoration-none"><?= tr('View all') ?></a>
                    </div>
                    <?php if (empty($homeRecs['workouts'])): ?>
                        <p class="text-silver small mb-0"><?= tr('No workout plans available yet.') ?></p>
                    <?php else: ?>
                        <?php foreach (array_slice($homeRecs['workouts'], 0, 3) as $plan): ?>
                            <div class="py-2 border-bottom border-secondary d-flex justify-content-between align-items-center gap-2">
                                <div>
                                    <a href="index.php?action=workouts&amp;plan_id=<?= (int)$plan['id'] ?>" class="fw-semibold text-white text-decoration-none d-block">
                                        <?= $e(tr_content((string)$plan['title'])) ?>
                                    </a>
                                    <div class="small text-silver">
                                        <?= $e(tr((string)$plan['level'])) ?> &middot; <?= $e(tr((string)$plan['goal'])) ?> &middot; <?= (int)$plan['duration_weeks'] ?> <?= tr('weeks') ?>
                                    </div>
                                </div>
                                <a href="index.php?action=workouts&amp;plan_id=<?= (int)$plan['id'] ?>" class="btn btn-hb-outline btn-sm"><?= tr('Open') ?></a>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Featured Marketplace Equipment -->
            <div class="col-lg-6 reveal">
                <div class="hb-card h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h3 class="h5 text-uppercase mb-0"><i class="fa-solid fa-shop text-coral me-2"></i><?= tr('Featured Marketplace Products') ?></h3>
                        <a href="index.php?action=store" class="small text-coral text-decoration-none"><?= tr('View all') ?></a>
                    </div>
                    <?php if (empty($homeMarket)): ?>
                        <p class="text-silver small mb-0"><?= tr('No items found') ?></p>
                    <?php else: ?>
                        <?php foreach (array_slice($homeMarket, 0, 3) as $item): ?>
                            <div class="py-2 border-bottom border-secondary d-flex align-items-center justify-content-between gap-3">
                                <div class="d-flex align-items-center gap-3 min-w-0">
                                    <?php $homeItemPhoto = $item['displayImage'] ?? ($item['primaryImage'] ?? ($item['image'] ?? null)); ?>
                                    <?php if (!empty($homeItemPhoto)): ?>
                                        <img src="<?= $e($homeItemPhoto) ?>" alt="<?= $e(tr_content((string)$item['title'])) ?>" class="hb-home-market-thumb" loading="lazy">
                                    <?php endif; ?>
                                    <div class="min-w-0">
                                        <a href="index.php?page=store&amp;listing=<?= (int)$item['id'] ?>" class="fw-semibold text-white text-decoration-none d-block text-truncate">
                                            <?= $e(tr_content((string)$item['title'])) ?>
                                        </a>
                                        <div class="small text-silver">
                                            <?= $e(tr((string)($item['categoryLabel'] ?? $item['category'] ?? ''))) ?> &middot; €<?= number_format((float)$item['price'], 2, '.', ',') ?>
                                        </div>
                                    </div>
                                </div>
                                <a href="index.php?page=store&amp;listing=<?= (int)$item['id'] ?>" class="btn btn-hb-outline btn-sm flex-shrink-0"><?= tr('View') ?></a>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Upcoming Coaching Sessions -->
            <div class="col-lg-6 reveal">
                <div class="hb-card h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h3 class="h5 text-uppercase mb-0"><i class="fa-solid fa-person-running text-coral me-2"></i><?= tr('Upcoming Coaching Sessions') ?></h3>
                        <a href="index.php?action=sessions" class="small text-coral text-decoration-none"><?= tr('View all') ?></a>
                    </div>
                    <?php if (empty($homeLife['upcoming_sessions'])): ?>
                        <p class="text-silver small mb-0"><?= tr('No upcoming sessions are scheduled.') ?></p>
                    <?php else: ?>
                        <?php foreach (array_slice($homeLife['upcoming_sessions'], 0, 3) as $sess): ?>
                            <div class="py-2 border-bottom border-secondary">
                                <div class="fw-semibold text-white"><?= $e(tr_content((string)$sess['title'])) ?></div>
                                <div class="small text-silver">
                                    <?= $e(date('M j, Y H:i', strtotime((string)$sess['start_at']))) ?> &middot; <?= $e(tr_name((string)$sess['coach_name'])) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Upcoming Events -->
            <div class="col-lg-6 reveal">
                <div class="hb-card h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h3 class="h5 text-uppercase mb-0"><i class="fa-solid fa-calendar-days text-coral me-2"></i><?= tr('Upcoming Events') ?></h3>
                        <a href="index.php?action=events" class="small text-coral text-decoration-none"><?= tr('View all') ?></a>
                    </div>
                    <?php if (empty($homeLife['upcoming_events'])): ?>
                        <p class="text-silver small mb-0"><?= tr('No events have been added yet.') ?></p>
                    <?php else: ?>
                        <?php foreach (array_slice($homeLife['upcoming_events'], 0, 3) as $ev): ?>
                            <div class="py-2 border-bottom border-secondary d-flex justify-content-between align-items-center gap-2">
                                <div>
                                    <a href="index.php?action=event&amp;id=<?= (int)$ev['id'] ?>" class="fw-semibold text-white text-decoration-none d-block">
                                        <?= $e(tr_content((string)$ev['title'])) ?>
                                    </a>
                                    <div class="small text-silver">
                                        <?= $e(date('M j, Y H:i', strtotime((string)$ev['event_date']))) ?> &middot; <?= $e(tr_content((string)$ev['location'], false)) ?>
                                    </div>
                                </div>
                                <a href="index.php?action=event&amp;id=<?= (int)$ev['id'] ?>" class="btn btn-hb-outline btn-sm"><?= tr('View') ?></a>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>
<?php
$content = (string)ob_get_clean();
$title   = 'HB FITNESS — Train Smart. Reuse More.';
require __DIR__ . '/../../layout.php';
