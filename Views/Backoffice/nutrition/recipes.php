<?php
/**
 * Views/Backoffice/nutrition/recipes.php
 * Recipe management (create / edit form + table).
 * Expects: $currentUser (User), $recipes, $stats, $editing (?array),
 *          $errors (array), $old (array), $csrfToken (string)
 */
declare(strict_types=1);

$e = static fn (mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$fmt = static fn (float $value): string => rtrim(rtrim(number_format($value, 1, '.', ''), '0'), '.');
$isAdmin     = $currentUser->getRoleName() === 'admin';
$prefix      = $isAdmin ? 'admin' : 'coach';
$currentPage = 'admin_recipes';
$pageHeading = 'Nutrition & Recipes';
$title       = tr('Recipes') . ' — ' . tr('HB FITNESS');

$formAction = $editing
    ? 'index.php?action=' . $prefix . '_edit_recipe&id=' . (int)$editing['id']
    : 'index.php?action=' . $prefix . '_create_recipe';

$err = static fn (array $errors, string $field): string => isset($errors[$field])
    ? '<div class="text-danger small mt-1">' . htmlspecialchars(tr($errors[$field]), ENT_QUOTES, 'UTF-8') . '</div>'
    : '';

ob_start();
?>
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="hb-card"><small class="text-silver"><?= tr('Recipes') ?></small>
            <div class="h3 mb-0 text-coral"><?= (int)$stats['recipes'] ?></div></div>
    </div>
    <div class="col-md-4">
        <div class="hb-card"><small class="text-silver"><?= tr('Average calories') ?></small>
            <div class="h3 mb-0"><?= (int)$stats['avg_calories'] ?> <?= tr('kcal') ?></div></div>
    </div>
    <div class="col-md-4">
        <div class="hb-card"><small class="text-silver"><?= tr('Step files') ?></small>
            <div class="h3 mb-0"><?= (int)$stats['steps'] ?></div></div>
    </div>
</div>

<div class="hb-card mb-4" id="recipe-form">
    <h2 class="h5 mb-3">
        <i class="fa-solid fa-<?= $editing ? 'pen' : 'plus' ?> text-coral me-2"></i>
        <?= tr($editing ? 'Edit recipe' : 'New recipe') ?>
    </h2>

    <?php if (!empty($errors['csrf'])): ?>
        <div class="hb-alert hb-alert-error mb-3"><?= $e(tr($errors['csrf'])) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= $e($formAction) ?>" enctype="multipart/form-data" data-validate-form="recipe" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
        <?php if ($editing): ?>
            <input type="hidden" name="id" value="<?= (int)$editing['id'] ?>">
        <?php endif; ?>

        <div class="row g-3">
            <div class="col-md-8">
                <label class="form-label" for="title"><?= tr('Title') ?></label>
                <input class="form-control" id="title" name="title" maxlength="150"
                       value="<?= $e($old['title']) ?>" placeholder="<?= htmlspecialchars(tr('e.g. Greek yogurt oat bowl'), ENT_QUOTES, 'UTF-8') ?>">
                <?= $err($errors, 'title') ?>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="category"><?= tr('Category') ?></label>
                <select class="form-select" id="category" name="category">
                    <option value=""><?= tr('Choose a category') ?></option>
                    <?php foreach (RecipeController::CATEGORIES as $categoryName): ?>
                        <option value="<?= $e($categoryName) ?>" <?= $old['category'] === $categoryName ? 'selected' : '' ?>>
                            <?= $e(tr($categoryName)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= $err($errors, 'category') ?>
            </div>

            <div class="col-12">
                <label class="form-label" for="description"><?= tr('Description') ?></label>
                <textarea class="form-control" id="description" name="description" rows="3"
                          maxlength="2000"><?= $e($old['description']) ?></textarea>
                <?= $err($errors, 'description') ?>
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label" for="prep_minutes"><?= tr('Prep (min)') ?></label>
                <input class="form-control" id="prep_minutes" name="prep_minutes" inputmode="numeric"
                       value="<?= $e($old['prep_minutes']) ?>">
                <?= $err($errors, 'prep_minutes') ?>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label" for="servings"><?= tr('Servings') ?></label>
                <input class="form-control" id="servings" name="servings" inputmode="numeric"
                       value="<?= $e($old['servings']) ?>">
                <?= $err($errors, 'servings') ?>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label" for="calories"><?= tr('Calories') ?></label>
                <input class="form-control" id="calories" name="calories" inputmode="numeric"
                       value="<?= $e($old['calories']) ?>" placeholder="<?= htmlspecialchars(tr('per serving'), ENT_QUOTES, 'UTF-8') ?>">
                <?= $err($errors, 'calories') ?>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label" for="protein_g"><?= tr('Protein (g)') ?></label>
                <input class="form-control" id="protein_g" name="protein_g" inputmode="decimal"
                       value="<?= $e($old['protein_g']) ?>">
                <?= $err($errors, 'protein_g') ?>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label" for="carbs_g"><?= tr('Carbs (g)') ?></label>
                <input class="form-control" id="carbs_g" name="carbs_g" inputmode="decimal"
                       value="<?= $e($old['carbs_g']) ?>">
                <?= $err($errors, 'carbs_g') ?>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label" for="fat_g"><?= tr('Fat (g)') ?></label>
                <input class="form-control" id="fat_g" name="fat_g" inputmode="decimal"
                       value="<?= $e($old['fat_g']) ?>">
                <?= $err($errors, 'fat_g') ?>
            </div>

            <div class="col-12">
                <label class="form-label" for="step_files"><?= tr('Step files (video, image or PDF)') ?></label>
                <input class="form-control" type="file" id="step_files" name="step_files[]" multiple
                       accept=".mp4,.webm,.jpg,.jpeg,.png,.webp,.gif,.pdf">
                <div class="form-text text-silver">
                    <?= tr('Each file becomes one step. Maximum 10 files per save, 20 MB each. Allowed: mp4, webm, jpg, png, webp, gif, pdf.') ?>
                </div>
                <?= $err($errors, 'files') ?>
            </div>

            <?php if ($editing && !empty($editing['steps'])): ?>
                <div class="col-12">
                    <div class="form-label"><?= tr('Current steps') ?></div>
                    <ul class="list-unstyled mb-0">
                        <?php foreach ($editing['steps'] as $index => $step): ?>
                            <li class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2 pb-2 border-bottom border-secondary">
                                <div class="d-flex align-items-center gap-2">
                                    <input class="form-check-input mt-0" type="checkbox" name="remove_steps[]"
                                           id="remove_<?= (int)$step['id'] ?>" value="<?= (int)$step['id'] ?>">
                                    <label class="small" for="remove_<?= (int)$step['id'] ?>">
                                        <?= tr('Remove step') ?> <?= $index + 1 ?> —
                                        <a class="text-coral" href="<?= $e($step['file']) ?>" target="_blank" rel="noopener">
                                            <?= $e(tr(RecipeController::fileKind($step['file']))) ?>
                                        </a>
                                    </label>
                                </div>
                                <a class="btn btn-hb-outline btn-sm"
                                   data-unsaved-guard="recipe"
                                   data-unsaved-message="<?= $e(tr('You have unsaved recipe changes. Leave without saving to edit this step?')) ?>"
                                   href="index.php?action=<?= $e($prefix) ?>_edit_recipe_step&amp;recipe_id=<?= (int)$editing['id'] ?>&amp;step_id=<?= (int)$step['id'] ?>">
                                    <i class="fa-solid fa-pen me-1"></i> <?= tr('Edit Step') ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        </div>

        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-hb-primary">
                <?= tr($editing ? 'Save changes' : 'Create recipe') ?>
            </button>
            <?php if ($editing): ?>
                <a class="btn btn-hb-outline" href="index.php?action=<?= $e($prefix) ?>_recipes"><?= tr('Cancel') ?></a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="hb-card">
    <h2 class="h5 mb-3"><i class="fa-solid fa-list text-coral me-2"></i><?= tr($isAdmin ? 'All recipes' : 'My recipes') ?></h2>

    <?php if ($recipes === []): ?>
        <p class="text-silver mb-0"><?= tr('No recipes yet. Use the form above to add the first one.') ?></p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-dark align-middle mb-0">
                <thead>
                    <tr>
                        <th><?= tr('Recipe') ?></th>
                        <th><?= tr('Category') ?></th>
                        <th><?= tr('Author') ?></th>
                        <th><?= tr('kcal') ?></th>
                        <th><?= tr('P / C / F (g)') ?></th>
                        <th class="text-end"><?= tr('Actions') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recipes as $recipe): ?>
                        <tr>
                            <td>
                                <a class="text-white text-decoration-none"
                                   href="index.php?action=<?= $e($prefix) ?>_recipe_details&amp;id=<?= (int)$recipe['id'] ?>"><?= $e($recipe['title']) ?></a>
                            </td>
                            <td><?= $e(tr($recipe['category'])) ?></td>
                            <td><?= $e($recipe['author']) ?></td>
                            <td><?= (int)$recipe['calories'] ?></td>
                            <td><?= $e($fmt($recipe['protein_g'])) ?> / <?= $e($fmt($recipe['carbs_g'])) ?> / <?= $e($fmt($recipe['fat_g'])) ?></td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-2">
                                    <a class="btn btn-hb-outline btn-sm"
                                       href="index.php?action=<?= $e($prefix) ?>_recipe_details&amp;id=<?= (int)$recipe['id'] ?>"><?= tr('Details') ?></a>
                                    <a class="btn btn-hb-outline btn-sm"
                                       href="index.php?action=<?= $e($prefix) ?>_edit_recipe&amp;id=<?= (int)$recipe['id'] ?>#recipe-form"><?= tr('Edit') ?></a>
                                    <form method="post" action="index.php?action=<?= $e($prefix) ?>_delete_recipe"
                                          data-confirm="Delete this recipe?">
                                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                        <input type="hidden" name="id" value="<?= (int)$recipe['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><?= tr('Delete') ?></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php
$content = (string)ob_get_clean();
require __DIR__ . '/../../layout_admin.php';