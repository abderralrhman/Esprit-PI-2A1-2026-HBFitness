<?php
/**
 * Views/Frontoffice/nutrition/recipeDetails.php
 * Expects: $currentUser (?User), $recipe (array with 'steps'), $canManage (bool), $csrfToken (string)
 */
declare(strict_types=1);

$e = static fn (mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$fmt = static fn (float $value): string => rtrim(rtrim(number_format($value, 1, '.', ''), '0'), '.');
$currentPage = 'recipes';
$title       = $recipe['title'] . ' — HB FITNESS';
$prefix      = ($currentUser && $currentUser->getRoleName() === 'admin') ? 'admin' : 'coach';

ob_start();
?>
<div class="container py-5" style="max-width: 900px;">
    <a href="index.php?action=recipes" class="text-silver text-decoration-none small">
        <i class="fa-solid fa-arrow-left me-1"></i> <?= tr('Back to recipes') ?>
    </a>

    <div class="hb-card mt-3">
        <span class="text-coral small fw-bold"><?= $e(tr($recipe['category'])) ?></span>
        <h1 class="h2 mt-1"><?= $e($recipe['title']) ?></h1>
        <p class="text-silver small mb-3">
            <?= tr('By') ?> <?= $e($recipe['author']) ?> · <?= $e($recipe['date']) ?>
        </p>
        <p><?= nl2br($e($recipe['description'])) ?></p>

        <div class="row g-3 text-center my-3">
            <div class="col-6 col-md-3">
                <div class="hb-card py-3">
                    <div class="h4 mb-0 text-coral"><?= (int)$recipe['calories'] ?></div>
                    <small class="text-silver"><?= tr('kcal per serving') ?></small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="hb-card py-3">
                    <div class="h4 mb-0"><?= $e($fmt($recipe['protein_g'])) ?> <?= tr('g') ?></div>
                    <small class="text-silver"><?= tr('Protein') ?></small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="hb-card py-3">
                    <div class="h4 mb-0"><?= $e($fmt($recipe['carbs_g'])) ?> <?= tr('g') ?></div>
                    <small class="text-silver"><?= tr('Carbohydrates') ?></small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="hb-card py-3">
                    <div class="h4 mb-0"><?= $e($fmt($recipe['fat_g'])) ?> <?= tr('g') ?></div>
                    <small class="text-silver"><?= tr('Fat') ?></small>
                </div>
            </div>
        </div>

        <p class="text-silver small">
            <i class="fa-solid fa-clock text-coral me-1"></i><?= (int)$recipe['prep_minutes'] ?> <?= tr('minutes') ?>
            <span class="mx-2">|</span>
            <i class="fa-solid fa-users text-coral me-1"></i><?= (int)$recipe['servings'] ?>
            <?= tr('serving') ?><?= $recipe['servings'] === 1 ? '' : 's' ?>
        </p>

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
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-hb-outline btn-sm"
                   href="index.php?action=<?= $e($prefix) ?>_edit_recipe&amp;id=<?= (int)$recipe['id'] ?>">
                    <i class="fa-solid fa-pen me-1"></i> <?= tr('Edit') ?>
                </a>
                <form method="post" action="index.php?action=<?= $e($prefix) ?>_delete_recipe"
                      onsubmit="return confirm('Delete this recipe?');">
                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                    <input type="hidden" name="id" value="<?= (int)$recipe['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger">
                        <i class="fa-solid fa-trash me-1"></i> <?= tr('Delete') ?>
                    </button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php
$content = (string)ob_get_clean();
require __DIR__ . '/../../layout.php';