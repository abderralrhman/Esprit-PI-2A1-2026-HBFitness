<?php
/**
 * Views/Backoffice/nutrition/recipeDetails.php
 * Dedicated Backoffice Recipe Details view (stays inside layout_admin.php).
 * Expects: $currentUser (User), $recipe (array), $csrfToken (string)
 */
declare(strict_types=1);

$e = static fn (mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$fmt = static fn (float $value): string => rtrim(rtrim(number_format($value, 1, '.', ''), '0'), '.');
$isAdmin     = $currentUser->getRoleName() === 'admin';
$prefix      = $isAdmin ? 'admin' : 'coach';
$currentPage = 'admin_recipes';
$pageHeading = 'Recipe Details';
$title       = $e($recipe['title']) . ' — ' . tr('HB FITNESS');

ob_start();
?>
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb small mb-0">
        <li class="breadcrumb-item"><a class="text-silver text-decoration-none" href="index.php?action=<?= $isAdmin ? 'admin_dashboard' : 'coach_recipes' ?>"><?= tr('Backoffice') ?></a></li>
        <li class="breadcrumb-item"><a class="text-silver text-decoration-none" href="index.php?action=<?= $e($prefix) ?>_recipes"><?= tr('Nutrition & Recipes') ?></a></li>
        <li class="breadcrumb-item active text-white" aria-current="page"><?= $e($recipe['title']) ?></li>
    </ol>
</nav>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <span class="hb-badge hb-badge-admin mb-2"><?= $e(tr($recipe['category'])) ?></span>
        <h1 class="h3 mb-1"><?= $e($recipe['title']) ?></h1>
        <p class="small text-silver mb-0">
            <?= tr('Author') ?>: <strong class="text-white"><?= $e($recipe['author']) ?></strong>
            &middot; <?= (int)$recipe['prep_minutes'] ?> <?= tr('min') ?>
            &middot; <?= (int)$recipe['servings'] ?> <?= tr('Servings') ?>
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-hb-outline btn-sm" href="index.php?action=<?= $e($prefix) ?>_recipes">
            <i class="fa-solid fa-arrow-left me-1"></i> <?= tr('Back to Recipes') ?>
        </a>
        <a class="btn btn-hb-primary btn-sm" href="index.php?action=<?= $e($prefix) ?>_edit_recipe&amp;id=<?= (int)$recipe['id'] ?>#recipe-form">
            <i class="fa-solid fa-pen me-1"></i> <?= tr('Edit') ?>
        </a>
        <a class="btn btn-hb-outline btn-sm" href="index.php?action=recipe_details&amp;id=<?= (int)$recipe['id'] ?>" target="_blank" rel="noopener">
            <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> <?= tr('View on Website') ?>
        </a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="hb-card text-center"><small class="text-silver"><?= tr('Calories') ?></small><div class="h4 mb-0 text-coral"><?= (int)$recipe['calories'] ?> <?= tr('kcal') ?></div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="hb-card text-center"><small class="text-silver"><?= tr('Protein (g)') ?></small><div class="h4 mb-0"><?= $e($fmt((float)$recipe['protein_g'])) ?>g</div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="hb-card text-center"><small class="text-silver"><?= tr('Carbs (g)') ?></small><div class="h4 mb-0"><?= $e($fmt((float)$recipe['carbs_g'])) ?>g</div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="hb-card text-center"><small class="text-silver"><?= tr('Fat (g)') ?></small><div class="h4 mb-0"><?= $e($fmt((float)$recipe['fat_g'])) ?>g</div></div>
    </div>
</div>

<div class="hb-card mb-4">
    <h2 class="h5 mb-3"><i class="fa-solid fa-align-left text-coral me-2"></i><?= tr('Description') ?></h2>
    <p class="mb-0 text-silver" style="white-space:pre-line;"><?= $e($recipe['description']) ?></p>
</div>

<div class="hb-card">
    <h2 class="h5 mb-3"><i class="fa-solid fa-list-ol text-coral me-2"></i><?= tr('Preparation Steps') ?> (<?= count($recipe['steps'] ?? []) ?>)</h2>
    <?php if (empty($recipe['steps'])): ?>
        <p class="text-silver mb-0"><?= tr('No step media files uploaded for this recipe.') ?></p>
    <?php else: ?>
        <div class="list-group list-group-flush">
            <?php foreach ($recipe['steps'] as $idx => $step): ?>
                <div class="list-group-item bg-transparent text-white border-secondary d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span><strong><?= tr('Step') ?> <?= $idx + 1 ?>:</strong> <?= $e(tr(RecipeController::fileKind($step['file']))) ?></span>
                    <div class="d-inline-flex flex-wrap gap-2">
                        <a class="btn btn-hb-primary btn-sm"
                           href="index.php?action=<?= $e($prefix) ?>_edit_recipe_step&amp;recipe_id=<?= (int)$recipe['id'] ?>&amp;step_id=<?= (int)$step['id'] ?>">
                            <i class="fa-solid fa-pen me-1"></i> <?= tr('Edit Step') ?>
                        </a>
                        <a class="btn btn-hb-outline btn-sm" href="<?= $e($step['file']) ?>" target="_blank" rel="noopener">
                            <i class="fa-solid fa-file me-1"></i> <?= tr('Open file') ?>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?php
$content = (string)ob_get_clean();
require __DIR__ . '/../../layout_admin.php';
