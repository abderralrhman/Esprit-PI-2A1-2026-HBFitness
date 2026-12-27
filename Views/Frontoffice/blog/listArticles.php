<?php
/**
 * Views/Frontoffice/blog/listArticles.php — Enhanced Article Catalogue
 * Features: Search, Category & Tag filters, Author filter, Sorting, Pagination,
 * Coach My Articles (Draft/Scheduled/Published + own performance stats + CSV export).
 */
$title = tr('Fitness Articles — HB FITNESS Blog');
$role  = $currentUser['role'] ?? null;

$buildUrl = static function (array $overrides = []) use ($search, $catId, $tagId, $authorFilter, $sort, $statusFilter, $onlyMine): string {
    $params = ['action' => 'articles'];
    if ($onlyMine) $params['mine'] = '1';
    if ($search !== '') $params['search'] = $search;
    if ($catId) $params['category_id'] = (string)$catId;
    if ($tagId) $params['tag_id'] = (string)$tagId;
    if (!$onlyMine && $authorFilter) $params['author_id'] = (string)$authorFilter;
    if ($sort !== '' && $sort !== 'newest') $params['sort'] = $sort;
    if ($onlyMine && $statusFilter !== '') $params['status'] = $statusFilter;
    foreach ($overrides as $k => $v) {
        if ($v === null || $v === '') {
            unset($params[$k]);
        } else {
            $params[$k] = (string)$v;
        }
    }
    return 'index.php?' . http_build_query($params);
};

ob_start();
?>
<section class="container py-5">
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 reveal">
        <div>
            <span class="text-coral small fw-bold text-uppercase hb-ls-10"><?= tr('HB FITNESS Knowledge Hub') ?></span>
            <h1 class="h2 mb-1">
                <?php if (!empty($onlyMine)): ?>
                    <?= tr('My Articles & Drafts') ?>
                <?php elseif (!empty($authorInfo)): ?>
                    <?= tr('Articles by') ?> <?= htmlspecialchars(tr_name($authorInfo['full_name']), ENT_QUOTES, 'UTF-8') ?>
                <?php else: ?>
                    <?= tr('All Fitness Articles') ?>
                <?php endif; ?>
            </h1>
            <p class="text-silver mb-0">
                <?= tr('Showing') ?> <?= count($articles) ?> / <?= (int)($pagination['total'] ?? count($articles)) ?> <?= tr('articles') ?>
                <?= $search !== '' ? ' · "' . htmlspecialchars($search, ENT_QUOTES, 'UTF-8') . '"' : '' ?>
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <?php if ($currentUser): ?>
                <a href="index.php?action=saved_articles" class="btn btn-hb-outline btn-sm">
                    <i class="fa-solid fa-bookmark me-1"></i><?= tr('Saved') ?>
                </a>
            <?php endif; ?>
            <?php if ($role === 'coach' || $role === 'admin'): ?>
                <button type="button" class="btn btn-hb-primary btn-sm" data-bs-toggle="collapse" data-bs-target="#foBlogCreatePanel" aria-expanded="false">
                    <i class="fa-solid fa-plus me-1"></i><?= tr('New Article') ?>
                </button>
                <a href="index.php?action=articles" class="btn btn-sm <?= empty($onlyMine) ? 'btn-hb-primary' : 'btn-hb-outline' ?>"><?= tr('All Articles') ?></a>
                <a href="index.php?action=articles&mine=1" class="btn btn-sm <?= !empty($onlyMine) ? 'btn-hb-primary' : 'btn-hb-outline' ?>">
                    <i class="fa-solid fa-medal me-1"></i><?= tr('My Articles') ?>
                </a>
                <a href="index.php?action=create_article" class="btn btn-hb-primary btn-sm">
                    <i class="fa-solid fa-pen-nib me-1"></i><?= tr('New Article') ?>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($role === 'coach' || $role === 'admin'): ?>
        <section class="collapse mb-4" id="foBlogCreatePanel">
            <div class="hb-card">
                <h2 class="h5 mb-3"><i class="fa-solid fa-pen-nib text-coral me-2"></i><?= tr('New Article') ?></h2>
                <form method="POST" action="index.php?action=fo_create_article" class="row g-2" data-validate="article" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="publish_action" value="published">
                    <div class="col-md-8"><input class="form-control form-control-sm" name="title" placeholder="<?= htmlspecialchars(tr('Article title'), ENT_QUOTES, 'UTF-8') ?>" maxlength="200" required></div>
                    <div class="col-md-4">
                        <select class="form-select form-select-sm" name="category_id">
                            <option value=""><?= tr('Category') ?></option>
                            <?php foreach ($categories ?? [] as $c): ?>
                                <option value="<?= $c instanceof Category ? $c->getId() : (int)($c['id'] ?? 0) ?>"><?= htmlspecialchars(tr_content((string)($c instanceof Category ? $c->getName() : ($c['name'] ?? '')), false), ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12"><textarea class="form-control form-control-sm" name="content" rows="4" placeholder="<?= htmlspecialchars(tr('Write your article content...'), ENT_QUOTES, 'UTF-8') ?>" required></textarea></div>
                    <div class="col-12"><button type="submit" class="btn btn-hb-primary btn-sm"><?= tr('Publish Article') ?></button></div>
                </form>
            </div>
        </section>
    <?php endif; ?>

    <!-- Coach Own Performance Stats Panel (Feature 10 & 15) -->
    <?php if (!empty($coachStats)): ?>
        <div class="hb-card mb-4 reveal">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <span class="text-coral small fw-bold text-uppercase hb-ls-08"><?= tr('Author Performance') ?></span>
                    <h2 class="h5 mb-0"><?= tr('Your Article Statistics') ?></h2>
                </div>
                <div class="d-flex gap-2">
                    <a href="index.php?action=export_blog_csv" class="btn btn-hb-outline btn-sm">
                        <i class="fa-solid fa-file-csv me-1"></i><?= tr('Export CSV') ?>
                    </a>
                    <a href="index.php?action=print_blog_report" target="_blank" class="btn btn-hb-outline btn-sm">
                        <i class="fa-solid fa-print me-1"></i><?= tr('Printable Report') ?>
                    </a>
                </div>
            </div>
            <div class="row g-3 text-center">
                <div class="col-6 col-md-2"><div class="p-2 rounded-3 hb-surface-dark"><div class="font-heading fs-4 fw-bold text-white"><?= $coachStats['published_articles'] ?></div><div class="small text-silver"><?= tr('Published') ?></div></div></div>
                <div class="col-6 col-md-2"><div class="p-2 rounded-3 hb-surface-dark"><div class="font-heading fs-4 fw-bold text-warning"><?= $coachStats['draft_articles'] ?></div><div class="small text-silver"><?= tr('Drafts') ?></div></div></div>
                <div class="col-6 col-md-2"><div class="p-2 rounded-3 hb-surface-dark"><div class="font-heading fs-4 fw-bold text-info"><?= $coachStats['scheduled_articles'] ?></div><div class="small text-silver"><?= tr('Scheduled') ?></div></div></div>
                <div class="col-6 col-md-2"><div class="p-2 rounded-3 hb-surface-dark"><div class="font-heading fs-4 fw-bold text-coral"><?= $coachStats['total_views'] ?></div><div class="small text-silver"><?= tr('Views') ?></div></div></div>
                <div class="col-6 col-md-2"><div class="p-2 rounded-3 hb-surface-dark"><div class="font-heading fs-4 fw-bold text-coral"><?= $coachStats['total_likes'] ?></div><div class="small text-silver"><?= tr('Likes') ?></div></div></div>
                <div class="col-6 col-md-2"><div class="p-2 rounded-3 hb-surface-dark"><div class="font-heading fs-4 fw-bold text-white"><?= $coachStats['total_comments'] ?></div><div class="small text-silver"><?= tr('Comments') ?></div></div></div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Author Profile Header Card when filtered by author_id (Feature 15) -->
    <?php if (!empty($authorInfo)): ?>
        <?php $authorInfoName = tr_name($authorInfo['full_name']); ?>
        <div class="hb-card mb-4 d-flex flex-wrap align-items-center justify-content-between gap-3 reveal">
            <div class="d-flex align-items-center gap-3">
                <span class="hb-avatar hb-avatar-52"><?= htmlspecialchars(strtoupper(mb_substr($authorInfoName, 0, 1)), ENT_QUOTES, 'UTF-8') ?></span>
                <div>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <strong class="fs-5 text-white"><?= htmlspecialchars($authorInfoName, ENT_QUOTES, 'UTF-8') ?></strong>
                        <span class="hb-badge hb-badge-<?= htmlspecialchars($authorInfo['role'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(tr(ucfirst($authorInfo['role'])), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <div class="small text-silver">
                        <?= $authorInfo['published_count'] ?> <?= tr('published articles') ?> &middot; <?= $authorInfo['total_views'] ?> <?= tr('total views') ?> &middot; <?= $authorInfo['total_likes'] ?> <?= tr('likes') ?>
                    </div>
                </div>
            </div>
            <a href="index.php?action=articles" class="btn btn-hb-outline btn-sm"><?= tr('Show All Authors') ?></a>
        </div>
    <?php endif; ?>

    <!-- Search, Category, Tag & Sort Bar (Feature 02) -->
    <form method="GET" action="index.php" class="hb-card mb-4 p-3 reveal">
        <input type="hidden" name="action" value="articles">
        <?php if (!empty($onlyMine)): ?><input type="hidden" name="mine" value="1"><?php endif; ?>
        <?php if (!$onlyMine && !empty($authorFilter)): ?><input type="hidden" name="author_id" value="<?= (int)$authorFilter ?>"><?php endif; ?>

        <div class="row g-2 align-items-center">
            <div class="col-md-4">
                <input type="text" name="search" class="form-control hb-input"
                       placeholder="<?= htmlspecialchars(tr('Search title, content, or author...'), ENT_QUOTES, 'UTF-8') ?>"
                       value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="col-md-2">
                <select name="category_id" class="form-select hb-input" aria-label="<?= htmlspecialchars(tr('Filter by category'), ENT_QUOTES, 'UTF-8') ?>">
                    <option value=""><?= tr('All Categories') ?></option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= $c->getId() ?>" <?= $catId === $c->getId() ? 'selected' : '' ?>>
                            <?= htmlspecialchars(tr_content($c->getName(), false), ENT_QUOTES, 'UTF-8') ?> (<?= $c->getArticlesCount() ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="tag_id" class="form-select hb-input" aria-label="<?= htmlspecialchars(tr('Filter by tag'), ENT_QUOTES, 'UTF-8') ?>">
                    <option value=""><?= tr('All Tags') ?></option>
                    <?php foreach ($tags as $t): ?>
                        <option value="<?= $t->getId() ?>" <?= $tagId === $t->getId() ? 'selected' : '' ?>>
                            #<?= htmlspecialchars(tr_content($t->getName(), false), ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="sort" class="form-select hb-input" aria-label="<?= htmlspecialchars(tr('Sort articles'), ENT_QUOTES, 'UTF-8') ?>">
                    <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>><?= tr('Newest') ?></option>
                    <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>><?= tr('Oldest') ?></option>
                    <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>><?= tr('Most Popular') ?></option>
                    <option value="most_viewed" <?= $sort === 'most_viewed' ? 'selected' : '' ?>><?= tr('Most Viewed') ?></option>
                    <option value="most_liked" <?= $sort === 'most_liked' ? 'selected' : '' ?>><?= tr('Most Liked') ?></option>
                    <option value="most_discussed" <?= $sort === 'most_discussed' ? 'selected' : '' ?>><?= tr('Most Discussed') ?></option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-hb-primary flex-grow-1">
                    <i class="fa-solid fa-filter me-1"></i><?= tr('Apply') ?>
                </button>
                <?php if ($search !== '' || $catId || $tagId || $sort !== 'newest' || $statusFilter !== ''): ?>
                    <a href="index.php?action=articles<?= !empty($onlyMine) ? '&mine=1' : '' ?>" class="btn btn-hb-outline" title="Reset filters">
                        <i class="fa-solid fa-xmark"></i>
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!empty($onlyMine)): ?>
            <div class="d-flex flex-wrap gap-2 mt-3 pt-2 border-top hb-border-base-imp">
                <span class="small text-silver align-self-center"><?= tr('Status:') ?></span>
                <?php foreach (['' => 'All', 'published' => 'Published', 'draft' => 'Drafts', 'scheduled' => 'Scheduled'] as $sv => $sl): ?>
                    <a href="<?= htmlspecialchars($buildUrl(['status' => $sv, 'p' => 1]), ENT_QUOTES, 'UTF-8') ?>"
                       class="hb-tag-chip <?= $statusFilter === $sv ? 'active' : '' ?>"><?= tr($sl) ?></a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </form>

    <?php if (empty($articles)): ?>
        <div class="hb-card hb-empty-state reveal">
            <i class="fa-solid fa-file-circle-question"></i>
            <h4><?= tr('No Matching Articles Found') ?></h4>
            <p class="mb-3"><?= tr('Try a different keyword or reset your active filters.') ?></p>
            <a href="index.php?action=articles<?= !empty($onlyMine) ? '&mine=1' : '' ?>" class="btn btn-hb-outline btn-sm"><?= tr('Reset Filters') ?></a>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($articles as $art): ?>
                <?php
                $aRole     = $art->getAuthorRole();
                $bClass    = $aRole === 'admin' ? 'hb-badge-admin' : ($aRole === 'coach' ? 'hb-badge-coach' : 'hb-badge-user');
                $canManage = ArticleController::canManageArticle($art, $currentUser);
                $stClass   = 'hb-badge-' . $art->getStatus();
                $readHref  = $art->isPubliclyVisible()
                    ? 'index.php?action=article_details&id=' . $art->getId()
                    : 'index.php?action=article_preview&id=' . $art->getId();
                ?>
                <div class="col-md-6 col-lg-4 reveal">
                    <article class="hb-card hb-card-interactive hb-article-card">
                        <div class="hb-cover-wrap">
                            <a href="<?= $readHref ?>">
                                <img src="<?= htmlspecialchars($art->getCoverImageUrl(), ENT_QUOTES, 'UTF-8') ?>"
                                     alt="<?= htmlspecialchars(tr_content($art->getCoverAlt(), false), ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                            </a>
                            <div class="hb-cover-badges">
                                <div class="d-flex flex-wrap gap-1">
                                    <?php if ($art->isFeatured()): ?>
                                        <span class="hb-badge hb-badge-featured"><i class="fa-solid fa-star"></i> <?= tr('Featured') ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($onlyMine) || $art->getStatus() !== 'published'): ?>
                                        <span class="hb-badge <?= $stClass ?>"><?= htmlspecialchars(tr(ucfirst($art->getStatus())), ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($art->getCategoryName()): ?>
                                    <span class="hb-badge hb-cat-pill-dark" data-hb-border-color="<?= htmlspecialchars($art->getCategoryColor(), ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars(tr_content($art->getCategoryName(), false), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="hb-article-meta">
                            <span class="hb-badge <?= $bClass ?>"><?= htmlspecialchars(tr(ucfirst($aRole)), ENT_QUOTES, 'UTF-8') ?></span>
                            <a href="index.php?action=articles&author_id=<?= $art->getAuthorId() ?>" class="text-silver text-decoration-none">
                                <i class="fa-regular fa-user me-1"></i><?= htmlspecialchars(tr_name($art->getAuthorName()), ENT_QUOTES, 'UTF-8') ?>
                            </a>
                            <span><i class="fa-regular fa-clock me-1"></i><?= $art->getReadingTimeMin() ?> <?= tr('min') ?></span>
                        </div>

                        <h2 class="hb-article-title">
                            <a href="<?= $readHref ?>"><?= htmlspecialchars(tr_content($art->getTitle()), ENT_QUOTES, 'UTF-8') ?></a>
                        </h2>

                        <p class="hb-article-excerpt"><?= htmlspecialchars(tr_excerpt($art->getContent(), 140), ENT_QUOTES, 'UTF-8') ?></p>

                        <?php if (!empty($art->getTags())): ?>
                            <div class="d-flex flex-wrap gap-1 mb-3">
                                <?php foreach (array_slice($art->getTags(), 0, 4) as $tg): ?>
                                    <a href="<?= htmlspecialchars($buildUrl(['tag_id' => $tg['id'], 'p' => 1]), ENT_QUOTES, 'UTF-8') ?>" class="hb-tag-chip">
                                        #<?= htmlspecialchars(tr_content($tg['name'], false), ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <div class="hb-article-footer">
                            <span class="small text-silver">
                                <i class="fa-regular fa-eye me-1 text-coral"></i><?= $art->getViewsCount() ?>
                                <i class="fa-regular fa-heart ms-2 me-1 text-coral"></i><?= $art->getLikesCount() ?>
                                <i class="fa-regular fa-comments ms-2 me-1 text-coral"></i><?= $art->getCommentsCount() ?>
                            </span>

                            <div class="d-flex gap-1 align-items-center">
                                <?php if ($canManage): ?>
                                    <a href="index.php?action=article_preview&id=<?= $art->getId() ?>" class="btn btn-hb-outline btn-sm" title="Preview">
                                        <i class="fa-regular fa-eye"></i>
                                    </a>
                                    <a href="index.php?action=update_article&id=<?= $art->getId() ?>" class="btn btn-hb-outline btn-sm" title="Edit Article">
                                        <i class="fa-solid fa-pen"></i>
                                    </a>
                                    <a href="index.php?action=delete_article&id=<?= $art->getId() ?>" class="btn btn-hb-danger btn-sm" title="Move to Trash">
                                        <i class="fa-solid fa-trash"></i>
                                    </a>
                                <?php endif; ?>
                                <a href="<?= $readHref ?>" class="btn btn-hb-primary btn-sm">
                                    <?= $art->isPubliclyVisible() ? tr('Read') : tr('Preview') ?>
                                </a>
                            </div>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if (($pagination['total_pages'] ?? 1) > 1): ?>
            <nav class="d-flex justify-content-center mt-5" aria-label="Articles pagination">
                <ul class="pagination pagination-sm gap-1">
                    <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                        <li class="page-item">
                            <a class="btn btn-sm <?= $i === $pagination['page'] ? 'btn-hb-primary' : 'btn-hb-outline' ?>"
                               href="<?= htmlspecialchars($buildUrl(['p' => $i]), ENT_QUOTES, 'UTF-8') ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
<?php
$content = (string)ob_get_clean();
require __DIR__ . '/../../layout.php';
