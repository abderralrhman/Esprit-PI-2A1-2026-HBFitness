<?php
/**
 * Views/Backoffice/nutrition/editStep.php
 * Dedicated Backoffice Recipe Step Media Replacement view (stays inside layout_admin.php).
 * Expects: $currentUser (User), $recipe (array), $step (array{id,recipe_id,file,position}),
 *          $errors (array), $csrfToken (string), $backDetails (string)
 */
declare(strict_types=1);

$e = static fn (mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$isAdmin     = $currentUser->getRoleName() === 'admin';
$prefix      = $isAdmin ? 'admin' : 'coach';
$currentPage = 'admin_recipes';
$pageHeading = 'Edit Recipe Step';
$title       = tr('Edit Step') . ' ' . (int)$step['position'] . ' — ' . $e($recipe['title']) . ' — ' . tr('HB FITNESS');
$stepKind    = RecipeController::fileKind((string)$step['file']);
$formAction  = 'index.php?action=' . $prefix . '_edit_recipe_step&recipe_id=' . (int)$recipe['id'] . '&step_id=' . (int)$step['id'];

ob_start();
?>
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb small mb-0">
        <li class="breadcrumb-item"><a class="text-silver text-decoration-none" href="index.php?action=<?= $isAdmin ? 'admin_dashboard' : 'coach_recipes' ?>"><?= tr('Backoffice') ?></a></li>
        <li class="breadcrumb-item"><a class="text-silver text-decoration-none" href="index.php?action=<?= $e($prefix) ?>_recipes"><?= tr('Nutrition & Recipes') ?></a></li>
        <li class="breadcrumb-item"><a class="text-silver text-decoration-none" href="<?= $e($backDetails) ?>"><?= $e($recipe['title']) ?></a></li>
        <li class="breadcrumb-item active text-white" aria-current="page"><?= tr('Edit Step') ?> <?= (int)$step['position'] ?></li>
    </ol>
</nav>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <span class="hb-badge hb-badge-admin mb-2"><?= tr('Step') ?> <?= (int)$step['position'] ?></span>
        <h1 class="h3 mb-1"><?= tr('Edit Step') ?> <?= (int)$step['position'] ?></h1>
        <p class="small text-silver mb-0">
            <?= tr('Recipe') ?>: <strong class="text-white"><?= $e($recipe['title']) ?></strong>
        </p>
    </div>
    <a class="btn btn-hb-outline btn-sm" href="<?= $e($backDetails) ?>">
        <i class="fa-solid fa-arrow-left me-1"></i> <?= tr('Back to Recipe Details') ?>
    </a>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="hb-card h-100">
            <h2 class="h5 mb-3">
                <i class="fa-solid fa-photo-film text-coral me-2"></i><?= tr('Current Media') ?>
            </h2>
            <p class="small text-silver mb-3">
                <?= tr('Current media type') ?>: <strong class="text-white text-uppercase"><?= $e(tr($stepKind)) ?></strong>
            </p>
            <?php if ($stepKind === 'image'): ?>
                <img class="img-fluid rounded border border-secondary mb-3" src="<?= $e($step['file']) ?>"
                     alt="<?= $e(tr('Step') . ' ' . (int)$step['position']) ?>" style="max-height:320px;object-fit:contain;">
            <?php elseif ($stepKind === 'video'): ?>
                <video class="w-100 rounded border border-secondary mb-3" controls preload="metadata" style="max-height:320px;">
                    <source src="<?= $e($step['file']) ?>">
                    <?= tr('Your browser cannot play this video.') ?>
                </video>
            <?php else: ?>
                <div class="p-4 rounded border border-secondary text-center mb-3" style="background:rgba(255,255,255,0.03);">
                    <i class="fa-solid fa-file-pdf fa-3x text-coral mb-2"></i>
                    <div class="small text-silver"><?= tr('PDF document attached to this step.') ?></div>
                </div>
            <?php endif; ?>
            <div>
                <a class="btn btn-hb-outline btn-sm" href="<?= $e($step['file']) ?>" target="_blank" rel="noopener">
                    <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> <?= tr('Open file') ?>
                </a>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="hb-card h-100">
            <h2 class="h5 mb-3">
                <i class="fa-solid fa-rotate text-coral me-2"></i><?= tr('Replace Media') ?>
            </h2>

            <?php if (!empty($errors['csrf'])): ?>
                <div class="hb-alert hb-alert-error mb-3"><?= $e(tr($errors['csrf'])) ?></div>
            <?php endif; ?>

            <form method="post" action="<?= $e($formAction) ?>" enctype="multipart/form-data"
                  data-validate-form="recipe_step" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                <input type="hidden" name="recipe_id" value="<?= (int)$recipe['id'] ?>">
                <input type="hidden" name="step_id" value="<?= (int)$step['id'] ?>">

                <div class="mb-3">
                    <label class="form-label" for="step_file"><?= tr('Select Replacement File') ?></label>
                    <input class="form-control<?= !empty($errors['step_file']) ? ' is-invalid' : '' ?>"
                           type="file" id="step_file" name="step_file"
                           data-msg-required="<?= $e(tr('Please select a replacement file.')) ?>"
                           data-msg-ext="<?= $e(tr('Unsupported file type. Allowed: mp4, webm, jpg, png, webp, gif, pdf.')) ?>"
                           data-msg-size="<?= $e(tr('Each file must be 20 MB or smaller.')) ?>"
                           accept=".mp4,.webm,.jpg,.jpeg,.png,.webp,.gif,.pdf" required>
                    <div class="field-error text-danger small mt-1">
                        <?= !empty($errors['step_file']) ? $e(tr((string)$errors['step_file'])) : '' ?>
                    </div>
                </div>

                <div class="small text-silver mb-4">
                    <div><strong class="text-white"><?= tr('Supported File Formats') ?>:</strong> JPG, JPEG, PNG, WebP, GIF, MP4, WebM, PDF</div>
                    <div><strong class="text-white"><?= tr('Maximum File Size') ?>:</strong> 20 MB</div>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-hb-primary">
                        <i class="fa-solid fa-floppy-disk me-1"></i> <?= tr('Save Changes') ?>
                    </button>
                    <a class="btn btn-hb-outline" href="<?= $e($backDetails) ?>">
                        <?= tr('Cancel') ?>
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>
<?php
$content = (string)ob_get_clean();
require __DIR__ . '/../../layout_admin.php';
