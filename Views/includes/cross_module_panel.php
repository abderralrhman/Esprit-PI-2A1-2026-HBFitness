<?php
/**
 * Views/includes/cross_module_panel.php
 * Reusable cross-module related resources strip (pure presentation — data queried by AdvancedFeaturesRepository).
 * Expects: $relatedResources (array), optional $relatedHeading (string), optional $relatedSubtitle (string).
 */
declare(strict_types=1);

$hbRel = is_array($relatedResources ?? null) ? $relatedResources : [];
$hasAny = !empty($hbRel['workouts']) || !empty($hbRel['recipes']) || !empty($hbRel['listings'])
    || !empty($hbRel['sessions']) || !empty($hbRel['events']) || !empty($hbRel['articles']);
if (!$hasAny) {
    return;
}
$eRel = static fn(mixed $v): string => htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$heading = isset($relatedHeading) ? (string)$relatedHeading : tr('Connected Across HB FITNESS');
$subtitle = isset($relatedSubtitle) ? (string)$relatedSubtitle : tr('Explore related real records from other HB FITNESS modules.');
?>
<section class="hb-card mt-4" aria-label="<?= $eRel($heading) ?>">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <div class="eyebrow mb-1"><?= tr('Integrated Ecosystem') ?></div>
            <h2 class="h5 text-uppercase mb-0"><i class="fa-solid fa-diagram-project text-coral me-2"></i><?= $eRel($heading) ?></h2>
            <p class="text-silver small mb-0 mt-1"><?= $eRel($subtitle) ?></p>
        </div>
        <a href="index.php?action=smart_dashboard" class="btn btn-hb-outline btn-sm">
            <i class="fa-solid fa-gauge-high me-1"></i> <?= tr('Smart Dashboard') ?>
        </a>
    </div>

    <div class="row g-3">
        <?php if (!empty($hbRel['workouts'])): ?>
        <div class="col-md-6 col-lg-4">
            <div class="p-3 rounded border border-secondary h-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <strong class="small text-uppercase text-coral"><i class="fa-solid fa-dumbbell me-1"></i> <?= tr('Workout Plans') ?></strong>
                    <a href="index.php?action=workouts" class="small text-silver text-decoration-none"><?= tr('View all') ?></a>
                </div>
                <ul class="list-unstyled mb-0 small">
                    <?php foreach ($hbRel['workouts'] as $w): ?>
                    <li class="py-1 border-bottom border-secondary border-opacity-25">
                        <a href="index.php?action=workouts&amp;plan_id=<?= (int)$w['id'] ?>" class="text-white text-decoration-none fw-semibold d-block"><?= $eRel(tr_content((string)$w['title'])) ?></a>
                        <span class="text-silver"><?= $eRel(tr((string)($w['goal'] ?? ''))) ?> &middot; <?= $eRel(tr((string)($w['level'] ?? ''))) ?></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($hbRel['recipes'])): ?>
        <div class="col-md-6 col-lg-4">
            <div class="p-3 rounded border border-secondary h-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <strong class="small text-uppercase text-coral"><i class="fa-solid fa-utensils me-1"></i> <?= tr('Nutrition & Recipes') ?></strong>
                    <a href="index.php?action=recipes" class="small text-silver text-decoration-none"><?= tr('View all') ?></a>
                </div>
                <ul class="list-unstyled mb-0 small">
                    <?php foreach ($hbRel['recipes'] as $r): ?>
                    <li class="py-1 border-bottom border-secondary border-opacity-25">
                        <a href="index.php?action=recipe_details&amp;id=<?= (int)$r['id'] ?>" class="text-white text-decoration-none fw-semibold d-block"><?= $eRel(tr_content((string)$r['title'])) ?></a>
                        <span class="text-silver"><?= (int)($r['calories'] ?? 0) ?> kcal &middot; <?= (int)($r['protein_g'] ?? 0) ?>g <?= tr('Protein') ?></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($hbRel['listings'])): ?>
        <div class="col-md-6 col-lg-4">
            <div class="p-3 rounded border border-secondary h-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <strong class="small text-uppercase text-coral"><i class="fa-solid fa-bag-shopping me-1"></i> <?= tr('Available Equipment') ?></strong>
                    <a href="index.php?page=store" class="small text-silver text-decoration-none"><?= tr('Marketplace') ?></a>
                </div>
                <ul class="list-unstyled mb-0 small">
                    <?php foreach ($hbRel['listings'] as $l): ?>
                    <li class="py-1 border-bottom border-secondary border-opacity-25">
                        <a href="index.php?page=store&amp;listing=<?= (int)$l['id'] ?>" class="text-white text-decoration-none fw-semibold d-block"><?= $eRel(tr_content((string)$l['title'])) ?></a>
                        <span class="text-silver">€<?= number_format((float)($l['price'] ?? 0), 2) ?> &middot; <?= $eRel(tr((string)($l['category_name'] ?? ''))) ?></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($hbRel['sessions'])): ?>
        <div class="col-md-6 col-lg-4">
            <div class="p-3 rounded border border-secondary h-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <strong class="small text-uppercase text-coral"><i class="fa-solid fa-person-running me-1"></i> <?= tr('Upcoming Coaching') ?></strong>
                    <a href="index.php?action=sessions" class="small text-silver text-decoration-none"><?= tr('Browse sessions') ?></a>
                </div>
                <ul class="list-unstyled mb-0 small">
                    <?php foreach ($hbRel['sessions'] as $s): ?>
                    <li class="py-1 border-bottom border-secondary border-opacity-25">
                        <a href="index.php?action=sessions" class="text-white text-decoration-none fw-semibold d-block"><?= $eRel(tr_content((string)$s['title'])) ?></a>
                        <span class="text-silver"><?= $eRel(date('M j, H:i', strtotime((string)$s['start_at']))) ?> &middot; <?= $eRel(tr_name((string)($s['coach_name'] ?? ''))) ?></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($hbRel['events'])): ?>
        <div class="col-md-6 col-lg-4">
            <div class="p-3 rounded border border-secondary h-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <strong class="small text-uppercase text-coral"><i class="fa-solid fa-calendar-days me-1"></i> <?= tr('Upcoming Events') ?></strong>
                    <a href="index.php?action=events" class="small text-silver text-decoration-none"><?= tr('Browse events') ?></a>
                </div>
                <ul class="list-unstyled mb-0 small">
                    <?php foreach ($hbRel['events'] as $ev): ?>
                    <li class="py-1 border-bottom border-secondary border-opacity-25">
                        <a href="index.php?action=event&amp;id=<?= (int)$ev['id'] ?>" class="text-white text-decoration-none fw-semibold d-block"><?= $eRel(tr_content((string)$ev['title'])) ?></a>
                        <span class="text-silver"><?= $eRel(date('M j, Y', strtotime((string)$ev['event_date']))) ?> &middot; <?= $eRel(tr_content((string)($ev['location'] ?? ''), false)) ?></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($hbRel['articles'])): ?>
        <div class="col-md-6 col-lg-4">
            <div class="p-3 rounded border border-secondary h-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <strong class="small text-uppercase text-coral"><i class="fa-solid fa-newspaper me-1"></i> <?= tr('Fitness Blog') ?></strong>
                    <a href="index.php?action=articles" class="small text-silver text-decoration-none"><?= tr('View all') ?></a>
                </div>
                <ul class="list-unstyled mb-0 small">
                    <?php foreach ($hbRel['articles'] as $a): ?>
                    <li class="py-1 border-bottom border-secondary border-opacity-25">
                        <a href="index.php?action=article_details&amp;id=<?= (int)$a['id'] ?>" class="text-white text-decoration-none fw-semibold d-block">
                            <?= $eRel(tr_content((string)$a['title'])) ?>
                            <?php if (!empty($a['recipe_id'])): ?>
                                <span class="badge bg-danger ms-1"><?= tr('Linked') ?></span>
                            <?php endif; ?>
                        </a>
                        <span class="text-silver"><?= (int)($a['reading_time_min'] ?? 3) ?> <?= tr('min read') ?></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>
