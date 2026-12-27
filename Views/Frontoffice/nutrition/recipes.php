<?php
/**
 * Views/Frontoffice/nutrition/recipes.php
 * Browse healthy recipes, filter by category, search.
 * Expects: $currentUser (?User), $recipes (array), $activeCategory (string), $search (string)
 */
declare(strict_types=1);

$e = static fn (mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$fmt = static fn (float $value): string => rtrim(rtrim(number_format($value, 1, '.', ''), '0'), '.');
$currentPage = 'recipes';
$title       = 'Healthy Recipes — HB FITNESS';
$role        = $currentUser ? $currentUser->getRoleName() : '';
$manageLink  = $role === 'admin' ? 'admin_recipes' : ($role === 'coach' ? 'coach_recipes' : '');
$browseUrl = static function (array $changes = []) use ($activeCategory, $search, $sort): string {
    $query = array_merge(['action' => 'recipes', 'category' => $activeCategory, 'q' => $search, 'sort' => $sort], $changes);
    return 'index.php?' . http_build_query(array_filter($query, static fn ($value) => $value !== ''));
};

ob_start();
?>
<div class="container py-5">
    <div class="fo-banner d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h1 class="h2 mb-1"><i class="fa-solid fa-utensils text-coral me-2"></i><?= tr('Healthy Recipes') ?></h1>
            <p class="text-silver mb-0"><?= tr('Calories and macros for every meal, with step-by-step preparation.') ?></p>
        </div>
        <?php if ($manageLink !== ''): ?>
            <div class="d-flex flex-wrap gap-2">
                <button class="btn btn-hb-primary" type="button" data-bs-toggle="collapse" data-bs-target="#foRecipeCreatePanel" aria-expanded="false">
                    <i class="fa-solid fa-plus me-1"></i> <?= tr('New recipe') ?>
                </button>
                <a href="index.php?action=<?= $e($manageLink) ?>" class="btn btn-hb-outline">
                    <i class="fa-solid fa-pen-to-square me-1"></i> <?= tr('Manage recipes') ?>
                </a>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($manageLink !== ''): ?>
        <section class="collapse mb-4" id="foRecipeCreatePanel">
            <div class="hb-card">
                <h2 class="h5 mb-3"><i class="fa-solid fa-plus text-coral me-2"></i><?= tr('New recipe') ?></h2>
                <form method="post" action="index.php?action=fo_create_recipe" enctype="multipart/form-data" class="row g-2" data-validate-form="recipe" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                    <div class="col-md-6"><label class="form-label text-silver"><?= tr('Title') ?></label><input class="form-control form-control-sm" name="title" maxlength="150" required></div>
                    <div class="col-md-6">
                        <label class="form-label text-silver"><?= tr('Category') ?></label>
                        <select class="form-select form-select-sm" name="category" required>
                            <?php foreach (RecipeController::CATEGORIES as $catName): ?>
                                <option value="<?= $e($catName) ?>"><?= $e(tr($catName)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12"><label class="form-label text-silver"><?= tr('Description') ?></label><textarea class="form-control form-control-sm" name="description" rows="2" maxlength="2000" required></textarea></div>
                    <div class="col-4 col-md-2"><label class="form-label text-silver"><?= tr('Prep (min)') ?></label><input class="form-control form-control-sm" name="prep_minutes" value="15" required></div>
                    <div class="col-4 col-md-2"><label class="form-label text-silver"><?= tr('Servings') ?></label><input class="form-control form-control-sm" name="servings" value="2" required></div>
                    <div class="col-4 col-md-2"><label class="form-label text-silver"><?= tr('Calories') ?></label><input class="form-control form-control-sm" name="calories" value="400" required></div>
                    <div class="col-4 col-md-2"><label class="form-label text-silver"><?= tr('Protein (g)') ?></label><input class="form-control form-control-sm" name="protein_g" value="30" required></div>
                    <div class="col-4 col-md-2"><label class="form-label text-silver"><?= tr('Carbs (g)') ?></label><input class="form-control form-control-sm" name="carbs_g" value="40" required></div>
                    <div class="col-4 col-md-2"><label class="form-label text-silver"><?= tr('Fat (g)') ?></label><input class="form-control form-control-sm" name="fat_g" value="12" required></div>
                    <div class="col-md-8"><label class="form-label text-silver"><?= tr('Step files') ?></label><input class="form-control form-control-sm" type="file" name="step_files[]" multiple accept=".jpg,.jpeg,.png,.webp,.gif,.mp4,.webm,.pdf"></div>
                    <div class="col-md-4 d-flex align-items-end"><button class="btn btn-hb-primary btn-sm w-100" type="submit"><?= tr('Create recipe') ?></button></div>
                </form>
            </div>
        </section>
    <?php endif; ?>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <nav class="d-flex flex-wrap gap-2" aria-label="<?= htmlspecialchars(tr('Filter by category'), ENT_QUOTES, 'UTF-8') ?>">
            <a class="btn btn-sm <?= $activeCategory === '' ? 'btn-hb-primary' : 'btn-hb-outline' ?>"
               href="<?= $e($browseUrl(['category' => ''])) ?>"><?= tr('All') ?></a>
            <?php foreach (RecipeController::CATEGORIES as $categoryName): ?>
                <a class="btn btn-sm <?= $activeCategory === $categoryName ? 'btn-hb-primary' : 'btn-hb-outline' ?>"
                   href="<?= $e($browseUrl(['category' => $categoryName])) ?>">
                    <?= $e(tr($categoryName)) ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <form class="d-flex flex-wrap gap-2" method="get" action="index.php">
            <input type="hidden" name="action" value="recipes">
            <?php if ($activeCategory !== ''): ?>
                <input type="hidden" name="category" value="<?= $e($activeCategory) ?>">
            <?php endif; ?>
            <input type="search" name="q" value="<?= $e($search) ?>" class="form-control"
                   placeholder="<?= htmlspecialchars(tr('Search recipes'), ENT_QUOTES, 'UTF-8') ?>" aria-label="<?= htmlspecialchars(tr('Search recipes'), ENT_QUOTES, 'UTF-8') ?>" maxlength="100">
            <select name="sort" class="form-select" aria-label="<?= $e(tr('Sort recipes')) ?>">
                <?php foreach (RecipeController::BROWSE_SORTS as $value => $label): ?>
                    <option value="<?= $e($value) ?>" <?= $sort === $value ? 'selected' : '' ?>><?= $e(tr($label)) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-hb-primary"><?= tr('Search') ?></button>
        </form>
    </div>

    <?php if ($recipes === []): ?>
        <div class="hb-card text-center py-5">
            <i class="fa-solid fa-magnifying-glass fa-2x mb-3 text-secondary"></i>
            <h2 class="h5"><?= tr('No recipes found') ?></h2>
            <p class="text-silver mb-3"><?= tr('Try another search or browse all categories.') ?></p>
            <a href="index.php?action=recipes" class="btn btn-hb-outline btn-sm"><?= tr('Reset filters') ?></a>
        </div>
    <?php else: ?>
        <p class="text-silver small mb-3"><?= $totalRecipes ?> <?= $e(tr($totalRecipes === 1 ? 'recipe' : 'recipes')) ?></p>
        <div class="row g-4">
            <?php foreach ($recipes as $recipe): ?>
                <div class="col-md-6 col-lg-4">
                    <article class="hb-card hb-card-hover h-100 d-flex flex-column">
                        <span class="text-coral small fw-bold"><?= $e(tr($recipe['category'])) ?></span>
                        <h2 class="h5 mt-1 mb-2">
                            <a class="text-decoration-none text-white"
                               href="index.php?action=recipe_details&amp;id=<?= (int)$recipe['id'] ?>"><?= $e(tr_content($recipe['title'])) ?></a>
                        </h2>
                        <p class="text-silver small flex-grow-1">
                            <?= $e(mb_strimwidth(tr_content($recipe['description']), 0, 120, '…')) ?>
                        </p>
                        <div class="d-flex flex-wrap gap-3 small mb-3">
                            <span><i class="fa-solid fa-fire text-coral me-1"></i><?= (int)$recipe['calories'] ?> <?= tr('kcal') ?></span>
                            <span><i class="fa-solid fa-clock text-coral me-1"></i><?= (int)$recipe['prep_minutes'] ?> <?= tr('min') ?></span>
                            <span><?= tr('P') ?> <?= $e($fmt($recipe['protein_g'])) ?><?= tr('g') ?></span>
                            <span><?= tr('C') ?> <?= $e($fmt($recipe['carbs_g'])) ?><?= tr('g') ?></span>
                            <span><?= tr('F') ?> <?= $e($fmt($recipe['fat_g'])) ?><?= tr('g') ?></span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <small class="text-silver">
                                <?= tr('By') ?> <?= $e(tr_name($recipe['author'])) ?>
                                <?php if (!empty($verifiedCoachIds[(int)($recipe['author_id'] ?? 0)])): ?>
                                    <span class="hb-badge hb-badge-active ms-1 hb-fs-62"><i class="fa-solid fa-circle-check me-1"></i><?= tr('Verified Coach') ?></span>
                                <?php endif; ?>
                            </small>
                            <a class="btn btn-hb-outline btn-sm"
                               href="index.php?action=recipe_details&amp;id=<?= (int)$recipe['id'] ?>"><?= tr('View recipe') ?></a>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if ($pageCount > 1): ?>
            <nav class="d-flex justify-content-center align-items-center gap-3 mt-4" aria-label="<?= $e(tr('Recipe pages')) ?>">
                <?php if ($page > 1): ?>
                    <a class="btn btn-hb-outline btn-sm" href="<?= $e($browseUrl(['page' => $page - 1])) ?>"><?= $e(tr('Previous')) ?></a>
                <?php endif; ?>
                <span class="text-silver"><?= $page ?> / <?= $pageCount ?></span>
                <?php if ($page < $pageCount): ?>
                    <a class="btn btn-hb-outline btn-sm" href="<?= $e($browseUrl(['page' => $page + 1])) ?>"><?= $e(tr('Next')) ?></a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php
$content = (string)ob_get_clean();
require __DIR__ . '/../../layout.php';
