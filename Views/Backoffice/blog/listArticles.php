<?php
/**
 * Views/Backoffice/blog/listArticles.php — Admin All Articles Management Table
 * Supports search, status/category/featured filters, pagination, quick Feature/Unfeature,
 * Preview, Edit, and Soft Delete (Move to Trash).
 */
$title        = tr('Manage Articles — HB FITNESS Backoffice');
$pageHeading  = tr($pageHeading ?? 'Manage Blog Articles');
$statusFilter = $statusFilter ?? '';
$catFilter    = $catFilter ?? null;
$featuredOnly = $featuredOnly ?? false;
$categories   = $categories ?? [];
$pagination   = $pagination ?? ['page' => 1, 'total_pages' => 1, 'total' => count($articles)];
ob_start();
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="h4 mb-1"><?= tr('Articles Directory') ?></h2>
        <p class="small text-silver mb-0">
            <?= tr('Showing') ?> <?= count($articles) ?> / <?= (int)($pagination['total'] ?? count($articles)) ?> <?= tr('active articles') ?>
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="index.php?action=admin_blog_trash" class="btn btn-hb-outline btn-sm">
            <i class="fa-solid fa-trash-can-arrow-up me-1"></i><?= tr('Trash Bin') ?>
        </a>
        <a href="index.php?action=export_blog_csv" class="btn btn-hb-outline btn-sm">
            <i class="fa-solid fa-file-csv me-1"></i><?= tr('Export CSV') ?>
        </a>
        <a href="index.php?action=create_article" class="btn btn-hb-primary btn-sm">
            <i class="fa-solid fa-circle-plus me-1"></i><?= tr('New Article') ?>
        </a>
    </div>
</div>

<!-- Multi-Filter Bar -->
<form method="GET" action="index.php" class="hb-card p-3 mb-4">
    <input type="hidden" name="action" value="admin_articles">
    <div class="row g-2 align-items-center">
        <div class="col-md-4">
            <input
                type="text"
                name="search"
                class="form-control hb-input"
                placeholder="<?= htmlspecialchars(tr('Search title, content, or author...'), ENT_QUOTES, 'UTF-8') ?>"
                value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
            >
        </div>
        <div class="col-6 col-md-2">
            <select name="status" class="form-select hb-select">
                <option value=""><?= tr('All Statuses') ?></option>
                <option value="published" <?= $statusFilter === 'published' ? 'selected' : '' ?>><?= tr('Published') ?></option>
                <option value="draft" <?= $statusFilter === 'draft' ? 'selected' : '' ?>><?= tr('Draft') ?></option>
                <option value="scheduled" <?= $statusFilter === 'scheduled' ? 'selected' : '' ?>><?= tr('Scheduled') ?></option>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <select name="category_id" class="form-select hb-select">
                <option value=""><?= tr('All Categories') ?></option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat->getId() ?>" <?= $catFilter === $cat->getId() ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat->getName(), ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <div class="form-check ms-1">
                <input class="form-check-input" type="checkbox" name="featured" value="1" id="filterFeatured" <?= $featuredOnly ? 'checked' : '' ?>>
                <label class="form-check-label small text-silver" for="filterFeatured">
                    <i class="fa-solid fa-star text-warning me-1"></i><?= tr('Featured only') ?>
                </label>
            </div>
        </div>
        <div class="col-6 col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-hb-primary flex-grow-1 btn-sm">
                <i class="fa-solid fa-filter me-1"></i><?= tr('Filter') ?>
            </button>
            <?php if ($search !== '' || $statusFilter !== '' || $catFilter !== null || $featuredOnly): ?>
                <a href="index.php?action=admin_articles" class="btn btn-hb-outline btn-sm" title="Reset"><i class="fa-solid fa-xmark"></i></a>
            <?php endif; ?>
        </div>
    </div>
</form>

<div class="hb-card p-0 overflow-hidden">
    <?php if (empty($articles)): ?>
        <div class="hb-empty-state">
            <i class="fa-solid fa-newspaper"></i>
            <h5><?= tr('No Articles Match Your Filters') ?></h5>
            <p class="mb-3"><?= tr('Create a new article or clear your search and status filters.') ?></p>
            <a href="index.php?action=create_article" class="btn btn-hb-primary btn-sm"><?= tr('New Article') ?></a>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="hb-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th><?= tr('Article & Category') ?></th>
                        <th><?= tr('Author') ?></th>
                        <th><?= tr('Status') ?></th>
                        <th><?= tr('Metrics') ?></th>
                        <th><?= tr('Date') ?></th>
                        <th class="text-end"><?= tr('Actions') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($articles as $art): ?>
                        <?php $rBadge = $art->getAuthorRole() === 'admin' ? 'hb-badge-admin' : ($art->getAuthorRole() === 'coach' ? 'hb-badge-coach' : 'hb-badge-user'); ?>
                        <tr>
                            <td class="text-muted-hb">#<?= $art->getId() ?></td>
                            <td>
                                <a href="index.php?action=admin_article_details&id=<?= $art->getId() ?>&return_to=admin_articles" class="text-white fw-semibold d-block">
                                    <?= htmlspecialchars($art->getTitle(), ENT_QUOTES, 'UTF-8') ?>
                                </a>
                                <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                                    <?php if ($art->getCategoryName()): ?>
                                        <span class="hb-cat-pill" style="--cat-color:<?= htmlspecialchars($art->getCategoryColor() ?: '#E8405E', ENT_QUOTES, 'UTF-8') ?>;">
                                            <?= htmlspecialchars($art->getCategoryName(), ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    <?php endif; ?>
                                    <?php if ($art->isFeatured()): ?>
                                        <span class="hb-featured-badge"><i class="fa-solid fa-star me-1"></i><?= tr('Featured') ?></span>
                                    <?php endif; ?>
                                    <?php if ($art->getRecipeId() !== null): ?>
                                        <span class="hb-badge hb-badge-recipe"><?= tr('Recipe #') ?><?= $art->getRecipeId() ?></span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <div class="small fw-semibold"><?= htmlspecialchars($art->getAuthorName(), ENT_QUOTES, 'UTF-8') ?></div>
                                <span class="hb-badge <?= $rBadge ?>"><?= htmlspecialchars(tr(ucfirst($art->getAuthorRole())), ENT_QUOTES, 'UTF-8') ?></span>
                            </td>
                            <td>
                                <span class="hb-status-badge hb-status-<?= htmlspecialchars($art->getStatus(), ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars(tr(ucfirst($art->getStatus())), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                                <?php if ($art->getStatus() === 'scheduled' && $art->getScheduledAt()): ?>
                                    <div class="small text-muted-hb mt-1" style="font-size:0.72rem;">
                                        <?= htmlspecialchars(date('M d, H:i', strtotime($art->getScheduledAt())), ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="small text-silver">
                                <span title="<?= htmlspecialchars(tr('Views'), ENT_QUOTES, 'UTF-8') ?>"><i class="fa-regular fa-eye me-1"></i><?= $art->getViewsCount() ?></span>
                                <span class="ms-2" title="<?= htmlspecialchars(tr('Likes'), ENT_QUOTES, 'UTF-8') ?>"><i class="fa-regular fa-heart me-1"></i><?= $art->getLikesCount() ?></span>
                                <a href="index.php?action=admin_comments&article_id=<?= $art->getId() ?>" class="ms-2" title="<?= htmlspecialchars(tr('Comments'), ENT_QUOTES, 'UTF-8') ?>">
                                    <i class="fa-regular fa-comments me-1"></i><?= $art->getCommentsCount() ?>
                                </a>
                            </td>
                            <td class="small text-silver">
                                <?= htmlspecialchars(date('Y-m-d', strtotime($art->getPublishedAt() ?: 'now')), ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1 align-items-center">
                                    <?php if ($art->getStatus() === 'published'): ?>
                                        <form method="POST" action="index.php?action=admin_toggle_featured" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="id" value="<?= $art->getId() ?>">
                                            <button type="submit" class="btn btn-hb-outline btn-sm" title="<?= htmlspecialchars(tr($art->isFeatured() ? 'Remove from Featured' : 'Mark as Featured'), ENT_QUOTES, 'UTF-8') ?>">
                                                <i class="fa-<?= $art->isFeatured() ? 'solid text-warning' : 'regular' ?> fa-star"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    <a href="index.php?action=admin_article_details&id=<?= $art->getId() ?>&return_to=admin_articles" class="btn btn-hb-outline btn-sm" title="<?= htmlspecialchars(tr('View Article Details'), ENT_QUOTES, 'UTF-8') ?>"><i class="fa-solid fa-eye"></i></a>
                                    <a href="index.php?action=update_article&id=<?= $art->getId() ?>&return_to=admin_articles" class="btn btn-hb-outline btn-sm" title="<?= htmlspecialchars(tr('Edit'), ENT_QUOTES, 'UTF-8') ?>"><i class="fa-solid fa-pen"></i></a>
                                    <a href="index.php?action=delete_article&id=<?= $art->getId() ?>" class="btn btn-hb-danger btn-sm" title="<?= htmlspecialchars(tr('Move to Trash'), ENT_QUOTES, 'UTF-8') ?>"><i class="fa-solid fa-trash"></i></a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if (($pagination['total_pages'] ?? 1) > 1): ?>
            <div class="d-flex justify-content-between align-items-center px-3 py-3 border-top" style="border-color:var(--hb-border) !important;">
                <span class="small text-muted-hb">
                    Page <?= (int)$pagination['page'] ?> of <?= (int)$pagination['total_pages'] ?>
                </span>
                <div class="d-flex gap-1">
                    <?php
                    $baseQuery = [
                        'action'      => 'admin_articles',
                        'search'      => $search,
                        'status'      => $statusFilter,
                        'category_id' => $catFilter ?? '',
                        'featured'    => $featuredOnly ? '1' : '',
                    ];
                    for ($pg = 1; $pg <= (int)$pagination['total_pages']; $pg++):
                        $baseQuery['p'] = $pg;
                        $url = 'index.php?' . http_build_query(array_filter($baseQuery, static fn($v) => $v !== ''));
                    ?>
                        <a href="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-sm <?= $pg === (int)$pagination['page'] ? 'btn-hb-primary' : 'btn-hb-outline' ?>">
                            <?= $pg ?>
                        </a>
                    <?php endfor; ?>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php
$content = (string)ob_get_clean();
require __DIR__ . '/../../layout_admin.php';
