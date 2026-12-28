<?php
/**
 * Views/Frontoffice/transformationJourney.php
 * HB Transformation Journey — Private-by-default personal goals & progress timeline.
 */
declare(strict_types=1);

$e = static fn(mixed $v): string => htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
ob_start();
?>
<div class="container py-5">
    <div class="mb-4">
        <div class="eyebrow mb-1"><?= tr('Private Fitness Tracker') ?></div>
        <h1 class="h2 text-uppercase mb-2"><i class="fa-solid fa-flag-checkered text-coral me-2"></i><?= tr('HB Transformation Journey') ?></h1>
        <p class="text-silver small mb-0"><?= tr('Your goals and progress entries are strictly private to your account. Measurements are completely optional.') ?></p>
    </div>

    <?php if (!$available): ?>
        <div class="hb-alert hb-alert-error mb-4" role="status">
            <?= tr('HB Transformation Journey requires the Phase 8 database migration (2026_12_13_0002_phase8_advanced_features).') ?>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <!-- Create Goal Form -->
            <div class="col-lg-5">
                <div class="hb-card mb-4">
                    <h2 class="h5 text-uppercase mb-3"><i class="fa-solid fa-plus text-coral me-2"></i><?= tr('New Personal Goal') ?></h2>
                    <form method="post" action="index.php?action=transformation_journey" data-validate-form="journey_goal" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                        <input type="hidden" name="journey_op" value="create_goal">
                        <div class="mb-3">
                            <label class="form-label" for="goal-title"><?= tr('Goal Title') ?></label>
                            <input class="form-control" id="goal-title" name="title" maxlength="150" placeholder="<?= $e(tr('e.g. Run 5 km comfortably')) ?>">
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label" for="goal-cat"><?= tr('Category') ?></label>
                                <select class="form-select" id="goal-cat" name="category">
                                    <option value="strength"><?= tr('Strength') ?></option>
                                    <option value="endurance"><?= tr('Endurance') ?></option>
                                    <option value="mobility"><?= tr('Mobility') ?></option>
                                    <option value="nutrition"><?= tr('Nutrition') ?></option>
                                    <option value="habit" selected><?= tr('Habit') ?></option>
                                    <option value="other"><?= tr('Other') ?></option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label" for="goal-date"><?= tr('Target Date (Optional)') ?></label>
                                <input class="form-control" id="goal-date" type="date" name="target_date">
                            </div>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label" for="goal-target"><?= tr('Target Value (Optional)') ?></label>
                                <input class="form-control" id="goal-target" type="number" step="0.1" min="0" max="100000" name="target_value">
                            </div>
                            <div class="col-6">
                                <label class="form-label" for="goal-unit"><?= tr('Unit (Optional)') ?></label>
                                <input class="form-control" id="goal-unit" name="unit" maxlength="30" placeholder="<?= $e(tr('km, reps, sessions')) ?>">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-hb-primary w-100"><?= tr('Create Goal') ?></button>
                    </form>
                </div>

                <?php if (!empty($goals)): ?>
                <div class="hb-card">
                    <h2 class="h5 text-uppercase mb-3"><i class="fa-solid fa-pen-to-square text-coral me-2"></i><?= tr('Log Progress Entry') ?></h2>
                    <form method="post" action="index.php?action=transformation_journey" data-validate-form="journey_entry" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                        <input type="hidden" name="journey_op" value="add_entry">
                        <div class="mb-3">
                            <label class="form-label" for="entry-goal"><?= tr('Goal') ?></label>
                            <select class="form-select" id="entry-goal" name="goal_id">
                                <?php foreach ($goals as $g): ?>
                                    <option value="<?= (int)$g['id'] ?>"><?= $e(tr_content($g['title'])) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label" for="entry-date"><?= tr('Date') ?></label>
                                <input class="form-control" id="entry-date" type="date" name="entry_date" value="<?= date('Y-m-d') ?>">
                            </div>
                            <div class="col-6">
                                <label class="form-label" for="entry-val"><?= tr('Value (Optional)') ?></label>
                                <input class="form-control" id="entry-val" type="number" step="0.1" min="0" max="100000" name="progress_value">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="entry-note"><?= tr('Progress Note') ?></label>
                            <textarea class="form-control" id="entry-note" name="note" rows="2" maxlength="500"></textarea>
                        </div>
                        <button type="submit" class="btn btn-hb-outline w-100"><?= tr('Save Progress') ?></button>
                    </form>
                </div>
                <?php endif; ?>
            </div>

            <!-- Goals List & Timeline -->
            <div class="col-lg-7">
                <div class="hb-card mb-4">
                    <h2 class="h5 text-uppercase mb-3"><i class="fa-solid fa-bullseye text-coral me-2"></i><?= tr('My Personal Goals') ?></h2>
                    <?php if (empty($goals)): ?>
                        <p class="text-silver small mb-0"><?= tr('No goals created yet. Start by defining one personal fitness or habit goal.') ?></p>
                    <?php else: ?>
                        <?php foreach ($goals as $g):
                            $pct = ($g['target_value'] && $g['latest_value'] !== null && (float)$g['target_value'] > 0)
                                ? min(100, (int)round(((float)$g['latest_value'] / (float)$g['target_value']) * 100))
                                : ($g['status'] === 'completed' ? 100 : 0);
                        ?>
                            <div class="p-3 rounded border border-secondary mb-3">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                    <div>
                                        <span class="hb-badge hb-badge-user me-1"><?= $e(tr((string)$g['category'])) ?></span>
                                        <span class="hb-badge <?= $g['status'] === 'completed' ? 'hb-badge-active' : 'hb-badge-admin' ?>"><?= $e(tr((string)$g['status'])) ?></span>
                                        <h3 class="h6 text-white mt-2 mb-0"><?= $e(tr_content($g['title'])) ?></h3>
                                        <?php if ($g['target_value'] !== null): ?>
                                            <small class="text-silver"><?= tr('Progress') ?>: <?= $e($g['latest_value'] ?? 0) ?> / <?= $e($g['target_value']) ?> <?= $e(tr_content((string)($g['unit'] ?? ''), false)) ?> (<?= $pct ?>%)</small>
                                        <?php endif; ?>
                                    </div>
                                    <div class="d-flex gap-1">
                                        <?php if ($g['status'] !== 'completed'): ?>
                                            <form method="post" action="index.php?action=transformation_journey" class="d-inline">
                                                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                                <input type="hidden" name="journey_op" value="goal_status">
                                                <input type="hidden" name="goal_id" value="<?= (int)$g['id'] ?>">
                                                <input type="hidden" name="status" value="completed">
                                                <button type="submit" class="btn btn-sm btn-outline-success" title="<?= $e(tr('Mark Completed')) ?>"><i class="fa-solid fa-check"></i></button>
                                            </form>
                                        <?php endif; ?>
                                        <form method="post" action="index.php?action=transformation_journey" class="d-inline" data-confirm="Delete this goal and its entries?">
                                            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                            <input type="hidden" name="journey_op" value="delete_goal">
                                            <input type="hidden" name="goal_id" value="<?= (int)$g['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="<?= $e(tr('Delete')) ?>"><i class="fa-solid fa-trash"></i></button>
                                        </form>
                                    </div>
                                </div>
                                <?php if ($g['target_value'] !== null): ?>
                                    <div class="progress hb-progress-6" role="progressbar" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100">
                                        <div class="progress-bar hb-fill-coral" data-hb-width="<?= $pct ?>"></div>
                                    </div>
                                <?php endif; ?>
                                <details class="mt-2">
                                    <summary class="small text-silver hb-cursor-pointer"><i class="fa-solid fa-pen me-1"></i><?= tr('Edit Goal') ?></summary>
                                    <form method="post" action="index.php?action=transformation_journey" class="mt-2 pt-2 border-top border-secondary" novalidate>
                                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                        <input type="hidden" name="journey_op" value="edit_goal">
                                        <input type="hidden" name="goal_id" value="<?= (int)$g['id'] ?>">
                                        <div class="row g-2 mb-2">
                                            <div class="col-md-6">
                                                <input class="form-control form-control-sm" name="title" maxlength="150" value="<?= $e($g['title']) ?>" required aria-label="<?= $e(tr('Goal Title')) ?>">
                                            </div>
                                            <div class="col-md-3">
                                                <select class="form-select form-select-sm" name="category" aria-label="<?= $e(tr('Category')) ?>">
                                                    <?php foreach (['strength', 'endurance', 'mobility', 'nutrition', 'habit', 'other'] as $catOpt): ?>
                                                        <option value="<?= $catOpt ?>" <?= $g['category'] === $catOpt ? 'selected' : '' ?>><?= $e(tr(ucfirst($catOpt))) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-md-3">
                                                <input class="form-control form-control-sm" type="date" name="target_date" value="<?= $e($g['target_date'] ?? '') ?>" aria-label="<?= $e(tr('Target Date (Optional)')) ?>">
                                            </div>
                                        </div>
                                        <div class="row g-2 align-items-center">
                                            <div class="col-4">
                                                <input class="form-control form-control-sm" type="number" step="0.1" min="0" max="100000" name="target_value" value="<?= $e($g['target_value'] ?? '') ?>" placeholder="<?= $e(tr('Target Value (Optional)')) ?>">
                                            </div>
                                            <div class="col-4">
                                                <input class="form-control form-control-sm" name="unit" maxlength="30" value="<?= $e($g['unit'] ?? '') ?>" placeholder="<?= $e(tr('Unit (Optional)')) ?>">
                                            </div>
                                            <div class="col-4 text-end">
                                                <button type="submit" class="btn btn-hb-primary btn-sm w-100"><?= tr('Save Changes') ?></button>
                                            </div>
                                        </div>
                                    </form>
                                </details>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="hb-card">
                    <h2 class="h5 text-uppercase mb-3"><i class="fa-solid fa-timeline text-coral me-2"></i><?= tr('Recent Progress Timeline') ?></h2>
                    <?php if (empty($entries)): ?>
                        <p class="text-silver small mb-0"><?= tr('No progress entries logged yet.') ?></p>
                    <?php else: ?>
                        <?php foreach ($entries as $en): ?>
                            <div class="py-2 border-bottom border-secondary">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div>
                                        <div class="small text-coral fw-semibold"><?= $e($en['entry_date']) ?> &middot; <?= $e(tr_content($en['goal_title'])) ?></div>
                                        <div class="small text-white"><?= $e(tr_content($en['note'])) ?></div>
                                        <?php if ($en['progress_value'] !== null): ?>
                                            <div class="small text-silver"><?= $e($en['progress_value']) ?> <?= $e(tr_content((string)($en['goal_unit'] ?? ''), false)) ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <form method="post" action="index.php?action=transformation_journey" class="d-inline">
                                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                        <input type="hidden" name="journey_op" value="delete_entry">
                                        <input type="hidden" name="entry_id" value="<?= (int)$en['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-secondary" aria-label="<?= $e(tr('Delete')) ?>"><i class="fa-solid fa-xmark"></i></button>
                                    </form>
                                </div>
                                <details class="mt-1">
                                    <summary class="small text-silver hb-cursor-pointer"><i class="fa-solid fa-pen me-1"></i><?= tr('Edit Entry') ?></summary>
                                    <form method="post" action="index.php?action=transformation_journey" class="mt-2 pt-2 border-top border-secondary" novalidate>
                                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                        <input type="hidden" name="journey_op" value="edit_entry">
                                        <input type="hidden" name="entry_id" value="<?= (int)$en['id'] ?>">
                                        <div class="row g-2 mb-2">
                                            <div class="col-5">
                                                <input class="form-control form-control-sm" type="date" name="entry_date" value="<?= $e($en['entry_date']) ?>" required aria-label="<?= $e(tr('Date')) ?>">
                                            </div>
                                            <div class="col-7">
                                                <input class="form-control form-control-sm" type="number" step="0.1" min="0" max="100000" name="progress_value" value="<?= $e($en['progress_value'] ?? '') ?>" placeholder="<?= $e(tr('Value (Optional)')) ?>">
                                            </div>
                                        </div>
                                        <div class="input-group input-group-sm">
                                            <input class="form-control" name="note" maxlength="500" value="<?= $e($en['note']) ?>" required aria-label="<?= $e(tr('Progress Note')) ?>">
                                            <button type="submit" class="btn btn-hb-outline"><?= tr('Save') ?></button>
                                        </div>
                                    </form>
                                </details>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if (!empty($recs['workouts']) || !empty($recs['recipes'])): ?>
            <?php
                $relatedResources = [
                    'workouts' => array_slice($recs['workouts'] ?? [], 0, 3),
                    'recipes'  => array_slice($recs['recipes'] ?? [], 0, 3),
                    'listings' => array_slice($recs['listings'] ?? [], 0, 2),
                ];
                $relatedHeading = tr('Recommended For Your Active Goals');
                $relatedSubtitle = tr((string)($recs['rule_explanation'] ?? ''));
                require __DIR__ . '/../../includes/cross_module_panel.php';
            ?>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php
$content = (string)ob_get_clean();
$title = tr('HB Transformation Journey') . ' — ' . tr('HB FITNESS');
require __DIR__ . '/../../layout.php';
