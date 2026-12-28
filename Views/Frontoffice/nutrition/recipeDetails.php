<?php
/**
 * Views/Frontoffice/nutrition/recipeDetails.php
 * Expects: $currentUser (?User), $recipe (array with 'steps'), $canManage (bool), $csrfToken (string)
 */
declare(strict_types=1);

$e = static fn (mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$fmt = static fn (float $value): string => rtrim(rtrim(number_format($value, 1, '.', ''), '0'), '.');
$currentPage = 'recipes';
$title       = tr_content($recipe['title']) . ' — ' . tr('HB FITNESS');
$prefix      = ($currentUser && $currentUser->getRoleName() === 'admin') ? 'admin' : 'coach';

ob_start();
?>
<div class="container py-5 hb-mw-900">
    <a href="index.php?action=recipes" class="text-silver text-decoration-none small">
        <i class="fa-solid fa-arrow-left me-1"></i> <?= tr('Back to recipes') ?>
    </a>

    <div class="hb-card mt-3">
        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
            <span class="text-coral small fw-bold"><?= $e(tr($recipe['category'])) ?></span>
            <?php if (!empty($recipe['nutrition_profile'])): ?>
                <span class="hb-badge hb-badge-user"><?= $e(tr((string)$recipe['nutrition_profile'])) ?></span>
            <?php endif; ?>
        </div>
        <h1 class="h2 mt-1"><?= $e(tr_content($recipe['title'])) ?></h1>
        <p class="text-silver small mb-3">
            <?= tr('By') ?> <?= $e(tr_name($recipe['author'])) ?> · <?= $e($recipe['date']) ?>
        </p>
        <p><?= nl2br($e(tr_content($recipe['description']))) ?></p>

        <?php
        $baseServings = max(1, (int)$recipe['servings']);
        $macroSplit = $recipe['macro_split'] ?? ['protein_pct' => 0, 'carbs_pct' => 0, 'fat_pct' => 0];
        ?>
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3 mb-2">
            <small class="text-silver"><?= tr('Interactive Serving Scaler') ?>:</small>
            <div class="d-inline-flex align-items-center gap-2">
                <label for="hb-serving-scale" class="small text-silver mb-0"><?= tr('Servings') ?></label>
                <input type="number" id="hb-serving-scale" class="form-control form-control-sm hb-input hb-w-78" min="1" max="50" value="1"
                       data-base-cal="<?= (int)$recipe['calories'] ?>"
                       data-base-pro="<?= (float)$recipe['protein_g'] ?>"
                       data-base-carb="<?= (float)$recipe['carbs_g'] ?>"
                       data-base-fat="<?= (float)$recipe['fat_g'] ?>">
            </div>
        </div>

        <div class="row g-3 text-center my-2">
            <div class="col-6 col-md-3">
                <div class="hb-card py-3">
                    <div class="h4 mb-0 text-coral" id="hb-scaled-cal"><?= (int)$recipe['calories'] ?></div>
                    <small class="text-silver"><?= tr('kcal') ?></small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="hb-card py-3">
                    <div class="h4 mb-0"><span id="hb-scaled-pro"><?= $e($fmt($recipe['protein_g'])) ?></span> <?= tr('g') ?></div>
                    <small class="text-silver"><?= tr('Protein') ?> (<?= (int)$macroSplit['protein_pct'] ?>%)</small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="hb-card py-3">
                    <div class="h4 mb-0"><span id="hb-scaled-carb"><?= $e($fmt($recipe['carbs_g'])) ?></span> <?= tr('g') ?></div>
                    <small class="text-silver"><?= tr('Carbohydrates') ?> (<?= (int)$macroSplit['carbs_pct'] ?>%)</small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="hb-card py-3">
                    <div class="h4 mb-0"><span id="hb-scaled-fat"><?= $e($fmt($recipe['fat_g'])) ?></span> <?= tr('g') ?></div>
                    <small class="text-silver"><?= tr('Fat') ?> (<?= (int)$macroSplit['fat_pct'] ?>%)</small>
                </div>
            </div>
        </div>

        <?php if (((int)$macroSplit['protein_pct'] + (int)$macroSplit['carbs_pct'] + (int)$macroSplit['fat_pct']) > 0): ?>
            <div class="progress mb-3 hb-progress-8-subtle" aria-label="<?= $e(tr('Macronutrient energy split')) ?>">
                <div class="progress-bar bg-danger" role="progressbar" title="<?= $e(tr('Protein')) ?> <?= (int)$macroSplit['protein_pct'] ?>%" data-hb-width="<?= (int)$macroSplit['protein_pct'] ?>"></div>
                <div class="progress-bar bg-info" role="progressbar" title="<?= $e(tr('Carbohydrates')) ?> <?= (int)$macroSplit['carbs_pct'] ?>%" data-hb-width="<?= (int)$macroSplit['carbs_pct'] ?>"></div>
                <div class="progress-bar bg-warning" role="progressbar" title="<?= $e(tr('Fat')) ?> <?= (int)$macroSplit['fat_pct'] ?>%" data-hb-width="<?= (int)$macroSplit['fat_pct'] ?>"></div>
            </div>
        <?php endif; ?>

        <p class="text-silver small">
            <i class="fa-solid fa-clock text-coral me-1"></i><?= (int)$recipe['prep_minutes'] ?> <?= tr('minutes') ?>
            <span class="mx-2">|</span>
            <i class="fa-solid fa-users text-coral me-1"></i><?= $baseServings ?>
            <?= tr($baseServings === 1 ? 'serving' : 'servings') ?>
            <span class="mx-2">|</span>
            <?= tr('Batch total') ?>: <?= (int)($recipe['total_batch_calories'] ?? ($recipe['calories'] * $baseServings)) ?> <?= tr('kcal') ?>
        </p>
        <script nonce="<?= htmlspecialchars(function_exists('hb_csp_nonce') ? hb_csp_nonce() : '', ENT_QUOTES, 'UTF-8') ?>">
        (function () {
            var inp = document.getElementById('hb-serving-scale');
            if (!inp) return;
            var fmt = function (n) { return (Math.round(n * 10) / 10).toString(); };
            inp.addEventListener('input', function () {
                var mult = Math.max(1, Math.min(50, parseInt(inp.value, 10) || 1));
                document.getElementById('hb-scaled-cal').textContent = Math.round(Number(inp.dataset.baseCal) * mult);
                document.getElementById('hb-scaled-pro').textContent = fmt(Number(inp.dataset.basePro) * mult);
                document.getElementById('hb-scaled-carb').textContent = fmt(Number(inp.dataset.baseCarb) * mult);
                document.getElementById('hb-scaled-fat').textContent = fmt(Number(inp.dataset.baseFat) * mult);
            });
        })();
        </script>

        <h2 class="h5 mt-4"><?= tr('Preparation steps') ?></h2>
        <?php if (empty($recipe['steps'])): ?>
            <p class="text-silver"><?= tr('No step files have been added yet.') ?></p>
        <?php else: ?>
            <?php foreach ($recipe['steps'] as $index => $step): ?>
                <?php $kind = RecipeController::fileKind($step['file']); ?>
                <div class="mb-4">
                    <div class="small text-silver mb-2"><?= tr('Step') ?> <?= $index + 1 ?></div>
                    <?php if ($kind === 'video'): ?>
                        <video class="w-100 rounded" controls preload="metadata">
                            <source src="<?= $e($step['file']) ?>">
                            <?= tr('Your browser cannot play this video.') ?>
                        </video>
                    <?php elseif ($kind === 'image'): ?>
                        <img class="img-fluid rounded" src="<?= $e($step['file']) ?>" alt="Step <?= $index + 1 ?>">
                    <?php else: ?>
                        <a class="btn btn-hb-outline btn-sm" href="<?= $e($step['file']) ?>"
                           target="_blank" rel="noopener">
                            <i class="fa-solid fa-file me-1"></i> <?= tr('Open file') ?>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <?php if (!empty($canManage)): ?>
            <hr class="border-secondary">
            <div class="d-flex flex-wrap gap-2 mb-3">
                <button class="btn btn-hb-outline btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#foRecipeEditPanel">
                    <i class="fa-solid fa-pen me-1"></i> <?= tr('Edit recipe') ?>
                </button>
                <form method="post" action="index.php?action=fo_delete_recipe" data-confirm="Delete this recipe?">
                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                    <input type="hidden" name="id" value="<?= (int)$recipe['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger">
                        <i class="fa-solid fa-trash me-1"></i> <?= tr('Delete') ?>
                    </button>
                </form>
            </div>
            <div class="collapse" id="foRecipeEditPanel">
                <form method="post" action="index.php?action=fo_edit_recipe" enctype="multipart/form-data" class="row g-2 mb-3" data-validate-form="recipe" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                    <input type="hidden" name="id" value="<?= (int)$recipe['id'] ?>">
                    <div class="col-md-6"><input class="form-control form-control-sm" name="title" value="<?= $e($recipe['title']) ?>" maxlength="150" required></div>
                    <div class="col-md-6">
                        <select class="form-select form-select-sm" name="category" required>
                            <?php foreach (RecipeController::CATEGORIES as $catName): ?>
                                <option value="<?= $e($catName) ?>" <?= $recipe['category'] === $catName ? 'selected' : '' ?>><?= $e(tr($catName)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12"><textarea class="form-control form-control-sm" name="description" rows="2" maxlength="2000" required><?= $e($recipe['description']) ?></textarea></div>
                    <div class="col-4 col-md-2"><input class="form-control form-control-sm" name="prep_minutes" value="<?= (int)$recipe['prep_minutes'] ?>" required></div>
                    <div class="col-4 col-md-2"><input class="form-control form-control-sm" name="servings" value="<?= (int)$recipe['servings'] ?>" required></div>
                    <div class="col-4 col-md-2"><input class="form-control form-control-sm" name="calories" value="<?= (int)$recipe['calories'] ?>" required></div>
                    <div class="col-4 col-md-2"><input class="form-control form-control-sm" name="protein_g" value="<?= $e($fmt($recipe['protein_g'])) ?>" required></div>
                    <div class="col-4 col-md-2"><input class="form-control form-control-sm" name="carbs_g" value="<?= $e($fmt($recipe['carbs_g'])) ?>" required></div>
                    <div class="col-4 col-md-2"><input class="form-control form-control-sm" name="fat_g" value="<?= $e($fmt($recipe['fat_g'])) ?>" required></div>
                    <div class="col-md-8"><input class="form-control form-control-sm" type="file" name="step_files[]" multiple accept=".jpg,.jpeg,.png,.webp,.gif,.mp4,.webm,.pdf"></div>
                    <div class="col-md-4"><button type="submit" class="btn btn-hb-primary btn-sm w-100"><?= tr('Save changes') ?></button></div>
                </form>
                <?php if (!empty($recipe['steps'])): ?>
                    <div class="border-top border-secondary pt-3">
                        <div class="small text-silver mb-2"><?= tr('Manage Steps') ?>:</div>
                        <?php foreach ($recipe['steps'] as $sIdx => $sItem): ?>
                            <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
                                <form method="post" action="index.php?action=fo_edit_recipe_step" enctype="multipart/form-data" class="d-flex flex-wrap gap-2 align-items-center" data-validate-form="recipe_step" novalidate>
                                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                    <input type="hidden" name="recipe_id" value="<?= (int)$recipe['id'] ?>">
                                    <input type="hidden" name="step_id" value="<?= (int)$sItem['id'] ?>">
                                    <span class="small text-silver"><?= tr('Step') ?> <?= $sIdx + 1 ?></span>
                                    <input class="form-control form-control-sm hb-mw-240" type="file" name="step_file" accept=".jpg,.jpeg,.png,.webp,.gif,.mp4,.webm,.pdf" required>
                                    <button type="submit" class="btn btn-hb-outline btn-sm"><?= tr('Edit Step') ?></button>
                                </form>
                                <form method="post" action="index.php?action=fo_delete_recipe_step" class="d-inline" data-confirm="Delete this step?">
                                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                    <input type="hidden" name="recipe_id" value="<?= (int)$recipe['id'] ?>">
                                    <input type="hidden" name="step_id" value="<?= (int)$sItem['id'] ?>">
                                    <button type="submit" class="btn btn-hb-danger btn-sm"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <div class="border-top border-secondary pt-3 mt-2">
                    <form method="post" action="index.php?action=fo_add_recipe_step" enctype="multipart/form-data" class="d-flex flex-wrap gap-2 align-items-center" data-validate-form="recipe_step" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                        <input type="hidden" name="recipe_id" value="<?= (int)$recipe['id'] ?>">
                        <span class="small text-silver"><?= tr('Add Step') ?></span>
                        <input class="form-control form-control-sm hb-mw-240" type="file" name="step_file" accept=".jpg,.jpeg,.png,.webp,.gif,.mp4,.webm,.pdf" required>
                        <button type="submit" class="btn btn-hb-primary btn-sm"><i class="fa-solid fa-plus me-1"></i><?= tr('Add Step') ?></button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
        <?php
            $relatedHeading = tr('Pair This Recipe With Your Training');
            $relatedSubtitle = tr('Linked Fitness Blog articles, matching workout plans, and upcoming coaching sessions.');
            require __DIR__ . '/../../includes/cross_module_panel.php';
        ?>
    </div>
</div>
<?php
$content = (string)ob_get_clean();
require __DIR__ . '/../../layout.php';