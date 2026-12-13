<?php
/**
 * Views/Backoffice/blog/taxonomy.php — Admin Categories (1:N) & Tags (M:N) Management
 */
$title       = tr('Categories & Tags — HB FITNESS Backoffice');
$pageHeading = tr($pageHeading ?? 'Categories & Tags');
$categories  = $categories ?? [];
$tags        = $tags ?? [];
$errors      = $errors ?? [];
ob_start();
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="h4 mb-1"><?= tr('Blog Taxonomy Management') ?></h2>
        <p class="small text-silver mb-0">
            <?= tr('Manage Categories and Tags. Deleting a category safely uncategorizes its articles without deleting them.') ?>
        </p>
    </div>
    <a href="index.php?action=admin_articles" class="btn btn-hb-outline btn-sm">
        <i class="fa-solid fa-arrow-left me-1"></i><?= tr('Back to Articles') ?>
    </a>
</div>

<?php if (!empty($errors)): ?>
    <div class="hb-alert hb-alert-error mb-4" role="alert">
        <i class="fa-solid fa-circle-exclamation mt-1"></i>
        <span><?= htmlspecialchars((string)$errors[0], ENT_QUOTES, 'UTF-8') ?></span>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- CATEGORIES COLUMN -->
    <div class="col-lg-7">
        <div class="hb-card mb-4">
            <h3 class="h5 mb-3"><i class="fa-solid fa-folder-plus me-2 text-coral"></i><?= tr('Add New Category') ?></h3>
            <form method="POST" action="index.php?action=admin_blog_taxonomy" data-validate="category" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="op" value="create_category">
                <div class="row g-2 align-items-end">
                    <div class="col-md-5">
                        <label class="form-label small text-silver"><?= tr('Category Name') ?> *</label>
                        <input type="text" name="name" class="form-control hb-input" placeholder="<?= htmlspecialchars(tr('e.g. Strength & Conditioning'), ENT_QUOTES, 'UTF-8') ?>" required maxlength="80">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small text-silver"><?= tr('Short Description') ?></label>
                        <input type="text" name="description" class="form-control hb-input" placeholder="<?= htmlspecialchars(tr('Optional topic summary'), ENT_QUOTES, 'UTF-8') ?>" maxlength="255">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small text-silver"><?= tr('Color') ?></label>
                        <input type="color" name="color" class="form-control form-control-color w-100" value="#E8405E" style="height:38px;">
                    </div>
                    <div class="col-12 mt-2">
                        <button type="submit" class="btn btn-hb-primary btn-sm">
                            <i class="fa-solid fa-plus me-1"></i><?= tr('Create Category') ?>
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <div class="hb-card p-0 overflow-hidden">
            <div class="p-3 border-bottom" style="border-color:var(--hb-border) !important;">
                <h3 class="h6 mb-0"><?= tr('Existing Categories') ?> (<?= count($categories) ?>)</h3>
            </div>
            <?php if (empty($categories)): ?>
                <div class="p-4 text-center text-muted-hb small"><?= tr('No categories defined yet.') ?></div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="hb-table">
                        <thead>
                            <tr>
                                <th><?= tr('Category') ?></th>
                                <th><?= tr('Articles') ?></th>
                                <th class="text-end"><?= tr('Actions') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categories as $cat): ?>
                                <tr>
                                    <td>
                                        <form method="POST" action="index.php?action=admin_blog_taxonomy" class="d-flex flex-wrap gap-2 align-items-center" data-validate="category" novalidate>
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="op" value="update_category">
                                            <input type="hidden" name="id" value="<?= $cat->getId() ?>">
                                            <input type="color" name="color" value="<?= htmlspecialchars($cat->getColor(), ENT_QUOTES, 'UTF-8') ?>" class="form-control form-control-color" style="width:36px;height:32px;padding:2px;" title="<?= htmlspecialchars(tr('Badge Color'), ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="text" name="name" value="<?= htmlspecialchars($cat->getName(), ENT_QUOTES, 'UTF-8') ?>" class="form-control form-control-sm hb-input" style="max-width:170px;" required maxlength="80">
                                            <input type="text" name="description" value="<?= htmlspecialchars($cat->getDescription() ?? '', ENT_QUOTES, 'UTF-8') ?>" class="form-control form-control-sm hb-input" style="max-width:190px;" placeholder="<?= htmlspecialchars(tr('Description'), ENT_QUOTES, 'UTF-8') ?>" maxlength="255">
                                            <button type="submit" class="btn btn-hb-outline btn-sm" title="<?= htmlspecialchars(tr('Save Category'), ENT_QUOTES, 'UTF-8') ?>"><i class="fa-solid fa-check"></i></button>
                                        </form>
                                    </td>
                                    <td class="small text-silver">
                                        <span class="badge bg-dark border"><?= $cat->getArticlesCount() ?></span>
                                    </td>
                                    <td class="text-end">
                                        <?php $delCatConfirm = tr('Delete this category? Articles will remain intact as uncategorized.'); ?>
                                        <form method="POST" action="index.php?action=admin_blog_taxonomy" class="d-inline" onsubmit="return confirm(<?= htmlspecialchars(json_encode($delCatConfirm, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>);">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="op" value="delete_category">
                                            <input type="hidden" name="id" value="<?= $cat->getId() ?>">
                                            <button type="submit" class="btn btn-hb-danger btn-sm" title="Delete Category"><i class="fa-solid fa-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- TAGS COLUMN -->
    <div class="col-lg-5">
        <div class="hb-card mb-4">
            <h3 class="h5 mb-3"><i class="fa-solid fa-hashtag me-2 text-coral"></i><?= tr('Add New Tag') ?></h3>
            <form method="POST" action="index.php?action=admin_blog_taxonomy" class="d-flex gap-2" data-validate="tag" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="op" value="create_tag">
                <input type="text" name="name" class="form-control hb-input" placeholder="<?= htmlspecialchars(tr('e.g. Protein, HIIT, Beginner'), ENT_QUOTES, 'UTF-8') ?>" required maxlength="60">
                <button type="submit" class="btn btn-hb-primary btn-sm text-nowrap">
                    <i class="fa-solid fa-plus me-1"></i><?= tr('Add Tag') ?>
                </button>
            </form>
        </div>

        <div class="hb-card p-0 overflow-hidden">
            <div class="p-3 border-bottom" style="border-color:var(--hb-border) !important;">
                <h3 class="h6 mb-0"><?= tr('Existing Tags') ?> (<?= count($tags) ?>)</h3>
            </div>
            <?php if (empty($tags)): ?>
                <div class="p-4 text-center text-muted-hb small"><?= tr('No tags defined yet.') ?></div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="hb-table">
                        <thead>
                            <tr>
                                <th><?= tr('Tag') ?></th>
                                <th><?= tr('Uses') ?></th>
                                <th class="text-end"><?= tr('Actions') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tags as $tag): ?>
                                <tr>
                                    <td>
                                        <form method="POST" action="index.php?action=admin_blog_taxonomy" class="d-flex gap-1 align-items-center" data-validate="tag" novalidate>
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="op" value="update_tag">
                                            <input type="hidden" name="id" value="<?= $tag->getId() ?>">
                                            <input type="text" name="name" value="<?= htmlspecialchars($tag->getName(), ENT_QUOTES, 'UTF-8') ?>" class="form-control form-control-sm hb-input" required maxlength="60">
                                            <button type="submit" class="btn btn-hb-outline btn-sm" title="<?= htmlspecialchars(tr('Save Tag'), ENT_QUOTES, 'UTF-8') ?>"><i class="fa-solid fa-check"></i></button>
                                        </form>
                                    </td>
                                    <td class="small text-silver">
                                        <span class="badge bg-dark border"><?= $tag->getArticlesCount() ?></span>
                                    </td>
                                    <td class="text-end">
                                        <?php $delTagConfirm = tr('Delete this tag?'); ?>
                                        <form method="POST" action="index.php?action=admin_blog_taxonomy" class="d-inline" onsubmit="return confirm(<?= htmlspecialchars(json_encode($delTagConfirm, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>);">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="op" value="delete_tag">
                                            <input type="hidden" name="id" value="<?= $tag->getId() ?>">
                                            <button type="submit" class="btn btn-hb-danger btn-sm" title="Delete Tag"><i class="fa-solid fa-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php
$content = (string)ob_get_clean();
require __DIR__ . '/../../layout_admin.php';
