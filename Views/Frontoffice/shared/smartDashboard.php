<?php
/**
 * Views/Frontoffice/smartDashboard.php
 * HB Smart Dashboard — Personalized authenticated member hub using real authorized data.
 */
declare(strict_types=1);

$e = static fn(mixed $v): string => htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$weekly = $data['weekly'] ?? ['bookings_7d' => 0, 'events_7d' => 0, 'likes_7d' => 0, 'bookmarks_7d' => 0, 'orders_7d' => 0, 'journey_7d' => 0];
$maxWeekly = max(1, (int)($weekly['bookings_7d'] ?? 0), (int)($weekly['events_7d'] ?? 0), (int)($weekly['likes_7d'] ?? 0), (int)($weekly['bookmarks_7d'] ?? 0), (int)($weekly['orders_7d'] ?? 0), (int)($weekly['journey_7d'] ?? 0));
$green = $data['green_impact'] ?? ['personal' => ['total_reused' => 0], 'community_reused_items' => 0];
$recs = $data['recommendations'] ?? ['workouts' => [], 'recipes' => [], 'listings' => [], 'rule_explanation' => ''];
$activeGoals = is_array($data['active_goals'] ?? null) ? $data['active_goals'] : [];

ob_start();
?>
<div class="container py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <div class="eyebrow mb-1"><?= tr('HB Smart Dashboard') ?></div>
            <h1 class="h2 text-uppercase mb-1"><?= tr('Welcome back') ?>, <span class="text-coral"><?= $e(tr_name($currentUser->getFullName())) ?></span></h1>
            <p class="text-silver mb-0 small"><?= tr('Your real-time personal overview across bookings, events, reading, and reuse.') ?></p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="index.php?action=hb_life" class="btn btn-hb-outline btn-sm"><i class="fa-solid fa-compass me-1"></i> <?= tr('HB LIFE') ?></a>
            <a href="index.php?action=transformation_journey" class="btn btn-hb-outline btn-sm"><i class="fa-solid fa-flag-checkered me-1"></i> <?= tr('My Journey') ?></a>
            <a href="index.php?action=hb_points" class="btn btn-hb-outline btn-sm"><i class="fa-solid fa-award me-1"></i> <?= tr('HB Points') ?></a>
            <a href="index.php?action=notifications" class="btn btn-hb-primary btn-sm">
                <i class="fa-solid fa-bell me-1"></i> <?= tr('Notifications') ?>
                <?php if (($data['unread_notifs'] ?? 0) > 0): ?>
                    <span class="badge bg-dark ms-1"><?= (int)$data['unread_notifs'] ?></span>
                <?php endif; ?>
            </a>
        </div>
    </div>

    <!-- Top KPI Strip (100% real records) -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="hb-card h-100">
                <small class="text-silver d-block"><?= tr('Upcoming Sessions') ?></small>
                <div class="h3 text-coral mb-0"><?= count($data['upcoming_sessions']) ?></div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="hb-card h-100">
                <small class="text-silver d-block"><?= tr('Upcoming Events') ?></small>
                <div class="h3 text-white mb-0"><?= count($data['upcoming_events']) ?></div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <a href="index.php?action=green_impact" class="hb-card h-100 d-block text-decoration-none">
                <small class="text-silver d-block"><?= tr('Personal Reused Items') ?></small>
                <div class="h3 text-success mb-0"><?= (int)$green['personal']['total_reused'] ?></div>
            </a>
        </div>
        <div class="col-6 col-lg-3">
            <a href="index.php?action=hb_points" class="hb-card h-100 d-block text-decoration-none">
                <small class="text-silver d-block"><?= tr('HB Points') ?></small>
                <div class="h3 text-warning mb-0"><?= $data['points_balance'] !== null ? (int)$data['points_balance'] : '—' ?></div>
            </a>
        </div>
    </div>

    <!-- Weekly Activity Summary (Lightweight Accessible Bar Visualization) -->
    <div class="hb-card mb-4">
        <h2 class="h5 text-uppercase mb-3"><i class="fa-solid fa-chart-bar text-coral me-2"></i><?= tr('Last 7 Days Activity') ?></h2>
        <div class="row g-3">
            <?php
            $bars = [
                ['label' => tr('Session Bookings'), 'val' => (int)($weekly['bookings_7d'] ?? 0)],
                ['label' => tr('Event Registrations'), 'val' => (int)($weekly['events_7d'] ?? 0)],
                ['label' => tr('Marketplace Orders'), 'val' => (int)($weekly['orders_7d'] ?? 0)],
                ['label' => tr('Articles Liked'), 'val' => (int)($weekly['likes_7d'] ?? 0)],
                ['label' => tr('Articles Saved'), 'val' => (int)($weekly['bookmarks_7d'] ?? 0)],
                ['label' => tr('Journey Check-ins'), 'val' => (int)($weekly['journey_7d'] ?? 0)],
            ];
            foreach ($bars as $b):
                $pct = (int)round(($b['val'] / $maxWeekly) * 100);
            ?>
                <div class="col-6 col-md-4 col-lg-2">
                    <div class="d-flex justify-content-between small mb-1">
                        <span class="text-silver"><?= $e($b['label']) ?></span>
                        <strong class="text-white"><?= $b['val'] ?></strong>
                    </div>
                    <div class="progress hb-progress-8" role="progressbar" aria-valuenow="<?= $b['val'] ?>" aria-valuemin="0" aria-valuemax="<?= $maxWeekly ?>" aria-label="<?= $e($b['label']) ?>">
                        <div class="progress-bar hb-fill-coral" data-hb-width="<?= $pct ?>"></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="row g-4">
        <!-- Upcoming Coaching Sessions -->
        <div class="col-lg-6">
            <div class="hb-card h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 text-uppercase mb-0"><i class="fa-solid fa-person-running text-coral me-2"></i><?= tr('My Upcoming Sessions') ?></h2>
                    <a href="index.php?action=sessions" class="small text-coral text-decoration-none"><?= tr('Browse sessions') ?></a>
                </div>
                <?php if (empty($data['upcoming_sessions'])): ?>
                    <p class="text-silver small mb-0"><?= tr('No upcoming coaching sessions booked yet.') ?></p>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($data['upcoming_sessions'] as $s): ?>
                            <li class="list-group-item bg-transparent text-white border-secondary px-0">
                                <div class="fw-semibold"><?= $e(tr_content($s['title'])) ?></div>
                                <small class="text-silver"><?= $e(date('M j, Y H:i', strtotime($s['start_at']))) ?> &middot; <?= $e(tr_name($s['coach_name'])) ?> &middot; <?= $e(tr_content($s['location'], false)) ?></small>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

        <!-- Upcoming Registered Events -->
        <div class="col-lg-6">
            <div class="hb-card h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 text-uppercase mb-0"><i class="fa-solid fa-calendar-days text-coral me-2"></i><?= tr('My Registered Events') ?></h2>
                    <a href="index.php?action=events" class="small text-coral text-decoration-none"><?= tr('Browse events') ?></a>
                </div>
                <?php if (empty($data['upcoming_events'])): ?>
                    <p class="text-silver small mb-0"><?= tr('No upcoming event registrations yet.') ?></p>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($data['upcoming_events'] as $ev): ?>
                            <li class="list-group-item bg-transparent text-white border-secondary px-0 d-flex justify-content-between align-items-center">
                                <div>
                                    <a href="index.php?action=event&amp;id=<?= (int)$ev['id'] ?>" class="text-white fw-semibold text-decoration-none"><?= $e(tr_content($ev['title'])) ?></a>
                                    <div class="small text-silver"><?= $e(date('M j, Y H:i', strtotime($ev['event_date']))) ?> &middot; <?= $e(tr_content($ev['location'], false)) ?></div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

        <!-- Saved Articles -->
        <div class="col-lg-6">
            <div class="hb-card h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 text-uppercase mb-0"><i class="fa-solid fa-bookmark text-coral me-2"></i><?= tr('Saved Articles') ?></h2>
                    <a href="index.php?action=saved_articles" class="small text-coral text-decoration-none"><?= tr('View all') ?></a>
                </div>
                <?php if (empty($data['saved_articles'])): ?>
                    <p class="text-silver small mb-0"><?= tr("You haven't saved any articles yet.") ?></p>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($data['saved_articles'] as $a): ?>
                            <li class="list-group-item bg-transparent text-white border-secondary px-0">
                                <a href="index.php?action=article_details&amp;id=<?= (int)$a['id'] ?>" class="text-white text-decoration-none fw-semibold"><?= $e(tr_content($a['title'])) ?></a>
                                <div class="small text-silver"><?= (int)$a['reading_time_min'] ?> <?= tr('min read') ?></div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

        <!-- Marketplace Order History -->
        <div class="col-lg-6">
            <div class="hb-card h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 text-uppercase mb-0"><i class="fa-solid fa-bag-shopping text-coral me-2"></i><?= tr('My Marketplace Orders') ?></h2>
                    <a href="index.php?action=store" class="small text-coral text-decoration-none"><?= tr('Marketplace') ?></a>
                </div>
                <?php if (empty($data['orders'])): ?>
                    <p class="text-silver small mb-0"><?= tr('No marketplace orders yet.') ?></p>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($data['orders'] as $o): ?>
                            <li class="list-group-item bg-transparent text-white border-secondary px-0 d-flex justify-content-between">
                                <span><?= $e(tr_content($o['title'])) ?></span>
                                <span class="small text-silver">€<?= number_format((float)$o['price'], 2) ?> &middot; <?= $e(tr($o['status'])) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Active Personal Goals & Goal-Matched Cross-Module Recommendations -->
    <div class="row g-4 mt-1">
        <div class="col-lg-5">
            <div class="hb-card h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 text-uppercase mb-0"><i class="fa-solid fa-bullseye text-coral me-2"></i><?= tr('Active Fitness Goals') ?></h2>
                    <a href="index.php?action=transformation_journey" class="small text-coral text-decoration-none"><?= tr('My Journey') ?></a>
                </div>
                <?php if (empty($activeGoals)): ?>
                    <p class="text-silver small mb-2"><?= tr('No active fitness goals yet. Create a goal to personalize your workout and nutrition recommendations.') ?></p>
                    <a href="index.php?action=transformation_journey" class="btn btn-hb-outline btn-sm"><?= tr('Create a Goal') ?></a>
                <?php else: ?>
                    <?php foreach (array_slice($activeGoals, 0, 3) as $g):
                        $gPct = ($g['target_value'] && $g['latest_value'] !== null && (float)$g['target_value'] > 0)
                            ? min(100, (int)round(((float)$g['latest_value'] / (float)$g['target_value']) * 100))
                            : 0;
                    ?>
                        <div class="mb-3 pb-2 border-bottom border-secondary">
                            <div class="d-flex justify-content-between small mb-1">
                                <strong class="text-white"><?= $e(tr_content((string)$g['title'])) ?></strong>
                                <span class="hb-badge hb-badge-user"><?= $e(tr((string)$g['category'])) ?></span>
                            </div>
                            <?php if ($g['target_value'] !== null): ?>
                                <div class="small text-silver mb-1"><?= $e($g['latest_value'] ?? 0) ?> / <?= $e($g['target_value']) ?> <?= $e(tr_content((string)($g['unit'] ?? ''), false)) ?> (<?= $gPct ?>%)</div>
                                <div class="progress hb-progress-6"><div class="progress-bar hb-fill-coral" data-hb-width="<?= $gPct ?>"></div></div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="hb-card h-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h2 class="h5 text-uppercase mb-0"><i class="fa-solid fa-compass text-coral me-2"></i><?= tr('Recommended For You') ?></h2>
                    <a href="index.php?action=hb_life" class="small text-coral text-decoration-none"><?= tr('HB LIFE') ?></a>
                </div>
                <p class="small text-silver mb-3"><?= $e(tr((string)($recs['rule_explanation'] ?? ''))) ?></p>
                <div class="row g-3 small">
                    <div class="col-md-4">
                        <strong class="text-coral text-uppercase d-block mb-2"><i class="fa-solid fa-dumbbell me-1"></i><?= tr('Workouts') ?></strong>
                        <?php foreach (array_slice($recs['workouts'] ?? [], 0, 2) as $w): ?>
                            <div class="mb-2">
                                <a href="index.php?action=workouts&amp;plan_id=<?= (int)$w['id'] ?>" class="text-white fw-semibold text-decoration-none d-block"><?= $e(tr_content((string)$w['title'])) ?></a>
                                <span class="text-silver"><?= $e(tr((string)$w['goal'])) ?> &middot; <?= (int)$w['duration_weeks'] ?>w</span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="col-md-4">
                        <strong class="text-coral text-uppercase d-block mb-2"><i class="fa-solid fa-utensils me-1"></i><?= tr('Recipes') ?></strong>
                        <?php foreach (array_slice($recs['recipes'] ?? [], 0, 2) as $r): ?>
                            <div class="mb-2">
                                <a href="index.php?action=recipe_details&amp;id=<?= (int)$r['id'] ?>" class="text-white fw-semibold text-decoration-none d-block"><?= $e(tr_content((string)$r['title'])) ?></a>
                                <span class="text-silver"><?= (int)$r['calories'] ?> kcal &middot; <?= (int)$r['protein_g'] ?>g P</span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="col-md-4">
                        <strong class="text-coral text-uppercase d-block mb-2"><i class="fa-solid fa-bag-shopping me-1"></i><?= tr('Equipment') ?></strong>
                        <?php foreach (array_slice($recs['listings'] ?? [], 0, 2) as $l): ?>
                            <div class="mb-2">
                                <a href="index.php?page=store&amp;listing=<?= (int)$l['id'] ?>" class="text-white fw-semibold text-decoration-none d-block"><?= $e(tr_content((string)$l['title'])) ?></a>
                                <span class="text-silver">€<?= number_format((float)$l['price'], 2) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php
$content = (string)ob_get_clean();
$title = tr('HB Smart Dashboard') . ' — ' . tr('HB FITNESS');
require __DIR__ . '/../../layout.php';
