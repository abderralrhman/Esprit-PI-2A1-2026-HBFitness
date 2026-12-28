<?php
declare(strict_types=1);

$escape = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$workoutQuery = http_build_query(array_filter(
    ['q' => $search, 'level' => $level, 'goal' => $goal],
    static fn($value): bool => is_string($value) && $value !== ''
));
?>
<section class="py-4 py-lg-5">
    <div class="container">
        <div class="fo-banner d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <div class="eyebrow mb-1"><?= tr('Train smart') ?></div>
                <h1 class="h2 text-uppercase mb-1"><?= tr('Workout plans built around you') ?></h1>
                <p class="text-silver mb-0"><?= tr('Choose a plan that matches your experience and fitness goal.') ?></p>
            </div>
            <?php if ($currentUser && $currentUser->getRoleName() === 'admin'): ?>
                <div class="d-flex flex-wrap gap-2">
                    <button class="btn btn-hb-primary" type="button" data-bs-toggle="collapse" data-bs-target="#foWorkoutCreatePanel" aria-expanded="false">
                        <i class="fa-solid fa-plus me-1"></i> <?= tr('Create a workout plan') ?>
                    </button>
                    <a class="btn btn-hb-outline" href="index.php?action=admin_workouts">
                        <i class="fa-solid fa-sliders me-1"></i> <?= tr('Manage plans') ?>
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($currentUser && $currentUser->getRoleName() === 'admin'): ?>
            <section class="collapse mb-4" id="foWorkoutCreatePanel">
                <div class="hb-card">
                    <h2 class="h5 text-uppercase mb-3"><i class="fa-solid fa-plus text-coral me-2"></i><?= tr('Create a workout plan') ?></h2>
                    <form method="post" action="index.php?action=workouts" class="row g-3" data-validate-form="workout_plan" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken ?? '') ?>">
                        <input type="hidden" name="workout_action" value="plan_create">
                        <div class="col-md-5">
                            <label class="form-label text-silver" for="fo-plan-title"><?= tr('Plan title') ?></label>
                            <input class="form-control" id="fo-plan-title" name="title" maxlength="150" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label text-silver" for="fo-plan-level"><?= tr('Level') ?></label>
                            <select class="form-select" id="fo-plan-level" name="level" required>
                                <?php foreach (WorkoutController::LEVELS as $opt): ?>
                                    <option value="<?= $escape($opt) ?>"><?= $escape(tr($opt)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label text-silver" for="fo-plan-goal"><?= tr('Goal') ?></label>
                            <select class="form-select" id="fo-plan-goal" name="goal" required>
                                <?php foreach (WorkoutController::GOALS as $opt): ?>
                                    <option value="<?= $escape($opt) ?>"><?= $escape(tr($opt)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label text-silver" for="fo-plan-weeks"><?= tr('Weeks') ?></label>
                            <input class="form-control" id="fo-plan-weeks" type="number" name="duration_weeks" min="1" max="52" value="4" required>
                        </div>
                        <div class="col-12">
                            <button class="btn btn-hb-primary btn-sm" type="submit"><i class="fa-solid fa-floppy-disk me-1"></i> <?= tr('Create plan') ?></button>
                        </div>
                    </form>
                </div>
            </section>
        <?php endif; ?>

        <section class="hb-card mb-4">
            <form method="get" action="index.php" class="row g-3 align-items-end">
                <input type="hidden" name="action" value="workouts">
                <div class="col-md-4">
                    <label class="form-label text-silver" for="workout-search"><?= tr('Search plans or exercises') ?></label>
                    <input class="form-control" type="search" id="workout-search" name="q" value="<?= $escape($search) ?>" maxlength="100" placeholder="<?= $escape(tr('Search plans or exercises')) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label text-silver" for="workout-level"><?= tr('Experience level') ?></label>
                    <select class="form-select" id="workout-level" name="level">
                        <option value=""><?= tr('All levels') ?></option>
                        <?php foreach (WorkoutController::LEVELS as $option): ?>
                            <option value="<?= $escape($option) ?>" <?= $level === $option ? 'selected' : '' ?>><?= $escape(tr($option)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label text-silver" for="workout-goal"><?= tr('Fitness goal') ?></label>
                    <select class="form-select" id="workout-goal" name="goal">
                        <option value=""><?= tr('All goals') ?></option>
                        <?php foreach (WorkoutController::GOALS as $option): ?>
                            <option value="<?= $escape($option) ?>" <?= $goal === $option ? 'selected' : '' ?>><?= $escape(tr($option)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-hb-primary" type="submit"><i class="fa-solid fa-magnifying-glass me-1"></i> <?= tr('Search') ?></button>
                    <?php if ($search !== '' || $level !== null || $goal !== null): ?>
                        <a class="btn btn-hb-outline" href="index.php?action=workouts"><?= tr('Clear') ?></a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <?php if ($planId !== false && $planId !== null && $planId > 0 && !$selectedPlan): ?>
            <div class="hb-alert hb-alert-error mb-4">
                <i class="fa-solid fa-circle-exclamation"></i>
                <div><?= tr('This workout plan could not be found.') ?></div>
            </div>
        <?php endif; ?>

        <?php if ($selectedPlan): ?>
            <section class="hb-card mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
                    <div>
                        <a class="text-coral text-decoration-none" href="index.php?action=workouts<?= $workoutQuery !== '' ? '&amp;' . $escape($workoutQuery) : '' ?>">
                            <i class="fa-solid fa-arrow-left me-1"></i> <?= tr('Back to plans') ?>
                        </a>
                        <h2 class="h3 text-uppercase mt-2 mb-1"><?= $escape(tr_content($selectedPlan['title'])) ?></h2>
                        <p class="text-silver mb-0"><?= tr('Created by') ?> <?= $escape(tr_name($selectedPlan['creator_name'])) ?></p>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="hb-badge hb-badge-admin"><?= $escape(tr($selectedPlan['level'])) ?></span>
                        <span class="hb-badge hb-badge-user"><?= $escape(tr($selectedPlan['goal'])) ?></span>
                        <span class="hb-badge"><?= (int)$selectedPlan['duration_weeks'] ?> <?= tr('weeks') ?></span>
                    </div>
                </div>

                <h3 class="h5 text-uppercase text-coral mb-3"><?= tr('Exercises') ?></h3>
                <?php if ($exercises === []): ?>
                    <p class="text-silver mb-0"><?= tr('Exercises have not been added to this plan yet.') ?></p>
                <?php else: ?>
                    <?php
                    $summary = $planSummary ?? ['exercise_count' => count($exercises), 'total_sets' => 0, 'estimated_minutes' => 0, 'muscle_groups' => []];
                    ?>
                    <div class="row g-2 mb-3 text-center">
                        <div class="col-6 col-md-3">
                            <div class="hb-card py-2">
                                <div class="h5 mb-0 text-coral"><?= (int)$summary['exercise_count'] ?></div>
                                <small class="text-silver"><?= tr('Exercises') ?></small>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="hb-card py-2">
                                <div class="h5 mb-0"><?= (int)$summary['total_sets'] ?></div>
                                <small class="text-silver"><?= tr('Total sets') ?></small>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="hb-card py-2">
                                <div class="h5 mb-0">~<?= (int)$summary['estimated_minutes'] ?> <?= tr('min') ?></div>
                                <small class="text-silver"><?= tr('Est. session time') ?></small>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="hb-card py-2">
                                <div class="h5 mb-0"><?= count($summary['muscle_groups']) ?></div>
                                <small class="text-silver"><?= tr('Muscle groups') ?></small>
                            </div>
                        </div>
                    </div>
                    <?php if ($summary['muscle_groups'] !== []): ?>
                        <div class="d-flex flex-wrap gap-1 mb-3">
                            <?php foreach ($summary['muscle_groups'] as $mgName): ?>
                                <span class="hb-badge"><?= $escape(tr_content($mgName, false)) ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <div class="table-responsive">
                        <table class="table table-dark table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th><?= tr('Exercise') ?></th>
                                    <th><?= tr('Muscle group') ?></th>
                                    <th><?= tr('Sets × reps') ?></th>
                                    <th><?= tr('Rest') ?></th>
                                    <th><?= tr('Video') ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($exercises as $exercise): ?>
                                    <tr>
                                        <td><?= $escape(tr_content($exercise['name'])) ?></td>
                                        <td><?= $escape(tr_content($exercise['muscle_group'], false)) ?></td>
                                        <td><?= (int)$exercise['sets'] ?> × <?= $escape(tr_content($exercise['reps'], false)) ?></td>
                                        <td><?= (int)$exercise['rest_seconds'] ?> <?= tr('sec') ?></td>
                                        <td>
                                            <?php if (!empty($exercise['video_url'])): ?>
                                                <a href="<?= $escape($exercise['video_url']) ?>" class="btn btn-hb-outline btn-sm" target="_blank" rel="noopener noreferrer">
                                                    <i class="fa-brands fa-youtube me-1"></i> <?= tr('Watch') ?>
                                                </a>
                                            <?php else: ?>
                                                <span class="text-silver"><?= tr('Not provided') ?></span>
                                            <?php endif; ?>
                                            <?php if ($currentUser && $currentUser->getRoleName() === 'admin'): ?>
                                                <button class="btn btn-hb-outline btn-sm ms-1" type="button" data-bs-toggle="collapse" data-bs-target="#foEditEx<?= (int)$exercise['id'] ?>" aria-label="<?= tr('Edit') ?>">
                                                    <i class="fa-solid fa-pen"></i>
                                                </button>
                                                <form method="post" action="index.php?action=workouts" class="d-inline ms-1" data-confirm="Delete this exercise?">
                                                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken ?? '') ?>">
                                                    <input type="hidden" name="workout_action" value="exercise_delete">
                                                    <input type="hidden" name="plan_id" value="<?= (int)$selectedPlan['id'] ?>">
                                                    <input type="hidden" name="exercise_id" value="<?= (int)$exercise['id'] ?>">
                                                    <button class="btn btn-hb-danger btn-sm" type="submit" aria-label="<?= tr('Delete') ?>"><i class="fa-solid fa-trash"></i></button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php if ($currentUser && $currentUser->getRoleName() === 'admin'): ?>
                                        <tr class="collapse" id="foEditEx<?= (int)$exercise['id'] ?>">
                                            <td colspan="5">
                                                <form method="post" action="index.php?action=workouts" class="row g-2 align-items-center" data-validate-form="workout_exercise" novalidate>
                                                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken ?? '') ?>">
                                                    <input type="hidden" name="workout_action" value="exercise_update">
                                                    <input type="hidden" name="plan_id" value="<?= (int)$selectedPlan['id'] ?>">
                                                    <input type="hidden" name="exercise_id" value="<?= (int)$exercise['id'] ?>">
                                                    <div class="col-md-3"><input class="form-control form-control-sm" name="name" value="<?= $escape($exercise['name']) ?>" maxlength="150" required></div>
                                                    <div class="col-md-2"><input class="form-control form-control-sm" name="muscle_group" value="<?= $escape($exercise['muscle_group']) ?>" maxlength="80" required></div>
                                                    <div class="col-md-1"><input class="form-control form-control-sm" type="number" name="sets" min="1" max="30" value="<?= (int)$exercise['sets'] ?>" required></div>
                                                    <div class="col-md-2"><input class="form-control form-control-sm" name="reps" value="<?= $escape($exercise['reps']) ?>" maxlength="7" required></div>
                                                    <div class="col-md-2"><input class="form-control form-control-sm" type="number" name="rest_seconds" min="0" max="900" value="<?= (int)$exercise['rest_seconds'] ?>" required></div>
                                                    <div class="col-md-2"><button class="btn btn-hb-primary btn-sm w-100" type="submit"><?= tr('Save Changes') ?></button></div>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

                <?php if ($currentUser && $currentUser->getRoleName() === 'admin'): ?>
                    <hr class="border-secondary my-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <h3 class="h6 text-uppercase text-coral mb-0"><?= tr('Frontoffice Plan & Exercise Controls') ?></h3>
                        <form method="post" action="index.php?action=workouts" data-confirm="Delete this plan and all its exercises?">
                            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken ?? '') ?>">
                            <input type="hidden" name="workout_action" value="plan_delete">
                            <input type="hidden" name="plan_id" value="<?= (int)$selectedPlan['id'] ?>">
                            <button class="btn btn-hb-danger btn-sm" type="submit"><i class="fa-solid fa-trash me-1"></i> <?= tr('Delete plan') ?></button>
                        </form>
                    </div>
                    <form method="post" action="index.php?action=workouts" class="row g-2 mb-3" data-validate-form="workout_plan" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken ?? '') ?>">
                        <input type="hidden" name="workout_action" value="plan_update">
                        <input type="hidden" name="plan_id" value="<?= (int)$selectedPlan['id'] ?>">
                        <div class="col-md-5"><input class="form-control form-control-sm" name="title" value="<?= $escape($selectedPlan['title']) ?>" maxlength="150" required aria-label="<?= tr('Plan title') ?>"></div>
                        <div class="col-md-2">
                            <select class="form-select form-select-sm" name="level" required aria-label="<?= tr('Level') ?>">
                                <?php foreach (WorkoutController::LEVELS as $opt): ?>
                                    <option value="<?= $escape($opt) ?>" <?= $selectedPlan['level'] === $opt ? 'selected' : '' ?>><?= $escape(tr($opt)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select form-select-sm" name="goal" required aria-label="<?= tr('Goal') ?>">
                                <?php foreach (WorkoutController::GOALS as $opt): ?>
                                    <option value="<?= $escape($opt) ?>" <?= $selectedPlan['goal'] === $opt ? 'selected' : '' ?>><?= $escape(tr($opt)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-1"><input class="form-control form-control-sm" type="number" name="duration_weeks" min="1" max="52" value="<?= (int)$selectedPlan['duration_weeks'] ?>" required aria-label="<?= tr('Weeks') ?>"></div>
                        <div class="col-md-2"><button class="btn btn-hb-outline btn-sm w-100" type="submit"><?= tr('Update plan') ?></button></div>
                    </form>
                    <form method="post" action="index.php?action=workouts" class="row g-2" data-validate-form="workout_exercise" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken ?? '') ?>">
                        <input type="hidden" name="workout_action" value="exercise_create">
                        <input type="hidden" name="plan_id" value="<?= (int)$selectedPlan['id'] ?>">
                        <div class="col-md-3"><input class="form-control form-control-sm" name="name" placeholder="<?= $escape(tr('Exercise')) ?>" maxlength="150" required></div>
                        <div class="col-md-2"><input class="form-control form-control-sm" name="muscle_group" placeholder="<?= $escape(tr('Muscle group')) ?>" maxlength="80" required></div>
                        <div class="col-md-1"><input class="form-control form-control-sm" type="number" name="sets" min="1" max="30" value="3" required></div>
                        <div class="col-md-2"><input class="form-control form-control-sm" name="reps" value="10-12" maxlength="7" required></div>
                        <div class="col-md-2"><input class="form-control form-control-sm" type="number" name="rest_seconds" min="0" max="900" value="60" required></div>
                        <div class="col-md-2"><button class="btn btn-hb-primary btn-sm w-100" type="submit"><i class="fa-solid fa-plus me-1"></i> <?= tr('Add exercise') ?></button></div>
                    </form>
                <?php endif; ?>
                <?php
                    $relatedHeading = tr('Complete Your Training');
                    $relatedSubtitle = tr('Recommended nutrition, available equipment, coaching sessions, and guides aligned with this workout plan.');
                    require __DIR__ . '/../../includes/cross_module_panel.php';
                ?>
            </section>
        <?php endif; ?>

        <div class="row g-4">
            <?php foreach ($plans as $plan): ?>
                <div class="col-md-6 col-xl-4">
                    <article class="hb-card h-100 d-flex flex-column">
                        <div class="fo-pillar-icon mb-3"><i class="fa-solid fa-dumbbell"></i></div>
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <span class="hb-badge hb-badge-admin"><?= $escape(tr($plan['level'])) ?></span>
                            <span class="hb-badge hb-badge-user"><?= $escape(tr($plan['goal'])) ?></span>
                        </div>
                        <h2 class="h4 text-uppercase"><?= $escape(tr_content($plan['title'])) ?></h2>
                        <p class="text-silver mb-2"><i class="fa-regular fa-calendar me-1 text-coral"></i><?= (int)$plan['duration_weeks'] ?> <?= tr('weeks') ?></p>
                        <p class="text-silver"><i class="fa-solid fa-list-check me-1 text-coral"></i><?= (int)$plan['exercise_count'] ?> <?= tr('exercises') ?></p>
                        <a class="btn btn-hb-primary mt-auto align-self-start" href="index.php?action=workouts&amp;plan_id=<?= (int)$plan['id'] ?><?= $workoutQuery !== '' ? '&amp;' . $escape($workoutQuery) : '' ?>">
                            <?= tr('View plan') ?> <i class="fa-solid fa-arrow-right ms-1"></i>
                        </a>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($plans === []): ?>
            <div class="hb-card text-center text-silver py-5">
                <i class="fa-solid fa-magnifying-glass text-coral fs-3 mb-3"></i>
                <h2 class="h5 text-white"><?= tr($search !== '' ? 'No workout plans match your search' : 'No workout plans match these filters') ?></h2>
                <p class="mb-0"><?= tr('Try another search or filter, or check back later.') ?></p>
            </div>
        <?php endif; ?>
    </div>
</section>
