<?php
/**
 * Views/Frontoffice/hbLife.php
 * HB LIFE — Integrated lifestyle discovery hub (distinct from HB Smart Dashboard's personal account view).
 */
declare(strict_types=1);

$e = static fn(mixed $v): string => htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$recs = $data['recommendations'] ?? ['workouts' => [], 'recipes' => [], 'rule_explanation' => ''];
ob_start();
?>
<div class="container py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <div class="eyebrow mb-1"><?= tr('HB LIFE') ?></div>
            <h1 class="h2 text-uppercase mb-1"><?= tr('Discover Your Daily Fitness Routine') ?></h1>
            <p class="text-silver small mb-0"><?= $e(tr((string)$recs['rule_explanation'])) ?></p>
        </div>
        <div class="d-flex gap-2">
            <a href="index.php?action=green_impact" class="btn btn-hb-outline btn-sm"><i class="fa-solid fa-leaf me-1 text-success"></i> <?= tr('HB Green Impact') ?> (<?= (int)($data['green_impact']['community_reused_items'] ?? 0) ?>)</a>
            <?php if ($currentUser): ?>
                <a href="index.php?action=smart_dashboard" class="btn btn-hb-primary btn-sm"><i class="fa-solid fa-gauge me-1"></i> <?= tr('HB Smart Dashboard') ?></a>
            <?php endif; ?>
        </div>
    </div>

    <div class="row g-4">
        <!-- Workout Suggestions -->
        <div class="col-lg-6">
            <div class="hb-card h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 text-uppercase mb-0"><i class="fa-solid fa-dumbbell text-coral me-2"></i><?= tr('Workout Inspiration') ?></h2>
                    <a href="index.php?action=workouts" class="small text-coral text-decoration-none"><?= tr('View all') ?></a>
                </div>
                <?php if (empty($recs['workouts'])): ?>
                    <p class="text-silver small mb-0"><?= tr('No workout plans available yet.') ?></p>
                <?php else: ?>
                    <?php foreach ($recs['workouts'] as $w): ?>
                        <div class="py-2 border-bottom border-secondary d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-semibold text-white"><?= $e(tr_content($w['title'])) ?></div>
                                <small class="text-silver"><?= $e(tr((string)$w['level'])) ?> &middot; <?= $e(tr((string)$w['goal'])) ?> &middot; <?= (int)$w['duration_weeks'] ?> <?= tr('Weeks') ?></small>
                            </div>
                            <a href="index.php?action=workouts&amp;plan_id=<?= (int)$w['id'] ?>" class="btn btn-hb-outline btn-sm"><?= tr('Open') ?></a>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Nutrition Inspiration -->
        <div class="col-lg-6">
            <div class="hb-card h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 text-uppercase mb-0"><i class="fa-solid fa-utensils text-coral me-2"></i><?= tr('Nutrition Inspiration') ?></h2>
                    <a href="index.php?action=recipes" class="small text-coral text-decoration-none"><?= tr('View all') ?></a>
                </div>
                <?php if (empty($recs['recipes'])): ?>
                    <p class="text-silver small mb-0"><?= tr('No recipes available yet.') ?></p>
                <?php else: ?>
                    <?php foreach ($recs['recipes'] as $r): ?>
                        <div class="py-2 border-bottom border-secondary d-flex justify-content-between align-items-center">
                            <div>
                                <a href="index.php?action=recipe_details&amp;id=<?= (int)$r['id'] ?>" class="fw-semibold text-white text-decoration-none"><?= $e(tr_content($r['title'])) ?></a>
                                <div class="small text-silver"><?= $e(tr((string)$r['category'])) ?> &middot; <?= (int)$r['calories'] ?> <?= tr('kcal') ?> &middot; <?= (int)$r['prep_minutes'] ?> <?= tr('min') ?></div>
                            </div>
                            <a href="index.php?action=recipe_details&amp;id=<?= (int)$r['id'] ?>" class="btn btn-hb-outline btn-sm"><?= tr('View') ?></a>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Upcoming Sessions & Events -->
        <div class="col-lg-6">
            <div class="hb-card h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 text-uppercase mb-0"><i class="fa-solid fa-calendar-check text-coral me-2"></i><?= tr('Upcoming Sessions & Events') ?></h2>
                    <a href="index.php?action=sessions" class="small text-coral text-decoration-none"><?= tr('Coaching Sessions') ?></a>
                </div>
                <?php if (empty($data['upcoming_sessions']) && empty($data['upcoming_events'])): ?>
                    <p class="text-silver small mb-0"><?= tr('No upcoming sessions or events scheduled yet.') ?></p>
                <?php else: ?>
                    <?php foreach ($data['upcoming_sessions'] as $s): ?>
                        <div class="py-2 border-bottom border-secondary">
                            <span class="hb-badge hb-badge-user me-1"><?= tr('Session') ?></span>
                            <strong class="text-white"><?= $e(tr_content($s['title'])) ?></strong>
                            <div class="small text-silver"><?= $e(date('M j, Y H:i', strtotime($s['start_at']))) ?> &middot; <?= $e(tr_name($s['coach_name'])) ?></div>
                        </div>
                    <?php endforeach; ?>
                    <?php foreach ($data['upcoming_events'] as $ev): ?>
                        <div class="py-2 border-bottom border-secondary">
                            <span class="hb-badge hb-badge-admin me-1"><?= tr('Event') ?></span>
                            <a href="index.php?action=event&amp;id=<?= (int)$ev['id'] ?>" class="fw-semibold text-white text-decoration-none"><?= $e(tr_content($ev['title'])) ?></a>
                            <div class="small text-silver"><?= $e(date('M j, Y H:i', strtotime($ev['event_date']))) ?> &middot; <?= $e(tr_content($ev['location'], false)) ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Community Articles -->
        <div class="col-lg-6">
            <div class="hb-card h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 text-uppercase mb-0"><i class="fa-solid fa-newspaper text-coral me-2"></i><?= tr('Community Articles') ?></h2>
                    <a href="index.php?action=blog" class="small text-coral text-decoration-none"><?= tr('Blog') ?></a>
                </div>
                <?php if (empty($data['articles'])): ?>
                    <p class="text-silver small mb-0"><?= tr('No published articles yet.') ?></p>
                <?php else: ?>
                    <?php foreach ($data['articles'] as $a): ?>
                        <div class="py-2 border-bottom border-secondary">
                            <a href="index.php?action=article_details&amp;id=<?= (int)$a['id'] ?>" class="fw-semibold text-white text-decoration-none"><?= $e(tr_content($a['title'])) ?></a>
                            <div class="small text-silver"><?= $e(tr_name($a['author_name'])) ?> &middot; <?= (int)$a['reading_time_min'] ?> <?= tr('min read') ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php
$content = (string)ob_get_clean();
$title = tr('HB LIFE') . ' — ' . tr('HB FITNESS');
require __DIR__ . '/../../layout.php';
