<?php
/**
 * Views/Backoffice/blog/dashboard.php — Admin Blog Overview & Quick Analytics
 * Preserves the original 4 KPI cards and extends with lifecycle, engagement,
 * moderation, category distribution, and quick export links.
 */
$title       = tr('Blog Dashboard — HB FITNESS Backoffice');
$pageHeading = tr($pageHeading ?? 'Blog Overview & Analytics');
$kpi         = $analytics['kpi'] ?? [];
$byCategory  = $analytics['by_category'] ?? [];
$maxCatCount = 1;
foreach ($byCategory as $bc) {
    $maxCatCount = max($maxCatCount, (int)($bc['cnt'] ?? 0));
}
ob_start();
?>
<!-- Primary KPI Row (Preserved Professor-Approved Metrics) -->
<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-3">
        <div class="hb-stat-card">
            <div>
                <div class="hb-stat-value" data-count="<?= (int)($stats['total_articles'] ?? 0) ?>"><?= (int)($stats['total_articles'] ?? 0) ?></div>
                <div class="hb-stat-label"><?= tr('Published Articles') ?></div>
            </div>
            <div class="hb-stat-icon"><i class="fa-solid fa-newspaper"></i></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="hb-stat-card">
            <div>
                <div class="hb-stat-value" data-count="<?= (int)($stats['total_comments'] ?? 0) ?>"><?= (int)($stats['total_comments'] ?? 0) ?></div>
                <div class="hb-stat-label"><?= tr('Visible Comments') ?></div>
            </div>
            <div class="hb-stat-icon"><i class="fa-solid fa-comments"></i></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="hb-stat-card">
            <div>
                <div class="hb-stat-value" data-count="<?= (int)($stats['coach_articles'] ?? 0) ?>"><?= (int)($stats['coach_articles'] ?? 0) ?></div>
                <div class="hb-stat-label"><?= tr('Coach Articles') ?></div>
            </div>
            <div class="hb-stat-icon" style="color:#fbbf24;background:rgba(245,158,11,0.14);"><i class="fa-solid fa-medal"></i></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="hb-stat-card">
            <div>
                <div class="hb-stat-value" data-count="<?= (int)($stats['admin_articles'] ?? 0) ?>"><?= (int)($stats['admin_articles'] ?? 0) ?></div>
                <div class="hb-stat-label"><?= tr('Admin Articles') ?></div>
            </div>
            <div class="hb-stat-icon"><i class="fa-solid fa-shield-halved"></i></div>
        </div>
    </div>
</div>

<!-- Secondary Engagement & Lifecycle KPI Strip -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl-2">
        <div class="hb-card p-3 text-center h-100">
            <div class="h4 mb-0 fw-bold text-white"><?= number_format((int)($kpi['total_views'] ?? 0)) ?></div>
            <div class="small text-muted-hb"><i class="fa-regular fa-eye me-1"></i><?= tr('Total Views') ?></div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="hb-card p-3 text-center h-100">
            <div class="h4 mb-0 fw-bold text-coral"><?= number_format((int)($kpi['total_likes'] ?? 0)) ?></div>
            <div class="small text-muted-hb"><i class="fa-regular fa-heart me-1"></i><?= tr('Total Likes') ?></div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="hb-card p-3 text-center h-100">
            <div class="h4 mb-0 fw-bold text-white"><?= number_format((int)($kpi['total_bookmarks'] ?? 0)) ?></div>
            <div class="small text-muted-hb"><i class="fa-regular fa-bookmark me-1"></i><?= tr('Bookmarks') ?></div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="hb-card p-3 text-center h-100">
            <div class="h4 mb-0 fw-bold" style="color:#fbbf24;"><?= (int)($kpi['draft_articles'] ?? 0) ?> / <?= (int)($kpi['scheduled_articles'] ?? 0) ?></div>
            <div class="small text-muted-hb"><?= tr('Drafts / Scheduled') ?></div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="hb-card p-3 text-center h-100">
            <div class="h4 mb-0 fw-bold" style="color:#38bdf8;"><?= (int)($kpi['featured_articles'] ?? 0) ?></div>
            <div class="small text-muted-hb"><i class="fa-solid fa-star me-1"></i><?= tr('Featured') ?></div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <a href="index.php?action=admin_comments&mod_status=reported" class="hb-card p-3 text-center h-100 d-block text-decoration-none">
            <div class="h4 mb-0 fw-bold <?= ((int)($kpi['open_reports'] ?? 0)) > 0 ? 'text-danger' : 'text-success' ?>">
                <?= (int)($kpi['open_reports'] ?? 0) ?>
            </div>
            <div class="small text-muted-hb"><i class="fa-solid fa-flag me-1"></i><?= tr('Open Reports') ?></div>
        </a>
    </div>
</div>

<!-- Quick Actions -->
<div class="d-flex flex-wrap gap-2 mb-4">
    <a href="index.php?action=create_article" class="btn btn-hb-primary btn-sm">
        <i class="fa-solid fa-circle-plus me-1"></i><?= tr('New Article') ?>
    </a>
    <a href="index.php?action=admin_articles" class="btn btn-hb-outline btn-sm">
        <i class="fa-solid fa-list me-1"></i><?= tr('Manage Articles') ?>
    </a>
    <a href="index.php?action=admin_blog_taxonomy" class="btn btn-hb-outline btn-sm">
        <i class="fa-solid fa-tags me-1"></i><?= tr('Categories & Tags') ?>
    </a>
    <a href="index.php?action=admin_comments" class="btn btn-hb-outline btn-sm">
        <i class="fa-solid fa-comment-dots me-1"></i><?= tr('Moderate Comments') ?>
    </a>
    <a href="index.php?action=admin_blog_analytics" class="btn btn-hb-outline btn-sm">
        <i class="fa-solid fa-chart-column me-1"></i><?= tr('Full Analytics') ?>
    </a>
    <a href="index.php?action=admin_blog_trash" class="btn btn-hb-outline btn-sm">
        <i class="fa-solid fa-trash-can-arrow-up me-1"></i><?= tr('Trash') ?> (<?= (int)($kpi['trashed_articles'] ?? 0) ?>)
    </a>
    <a href="index.php?action=export_blog_csv" class="btn btn-hb-outline btn-sm">
        <i class="fa-solid fa-file-csv me-1"></i><?= tr('Export CSV') ?>
    </a>
    <a href="index.php?action=print_blog_report" target="_blank" class="btn btn-hb-outline btn-sm">
        <i class="fa-solid fa-print me-1"></i><?= tr('Print Report') ?>
    </a>
</div>

<!-- Category Distribution Snapshot -->
<?php if (!empty($byCategory)): ?>
<div class="hb-card mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h5 mb-0"><i class="fa-solid fa-layer-group me-2 text-coral"></i><?= tr('Published Articles by Category') ?></h2>
        <a href="index.php?action=admin_blog_taxonomy" class="small"><?= tr('Manage Taxonomy') ?></a>
    </div>
    <div class="row g-3">
        <?php foreach ($byCategory as $bc): ?>
            <?php $pct = round(((int)$bc['cnt'] / $maxCatCount) * 100); ?>
            <div class="col-md-6 col-lg-4">
                <div class="d-flex justify-content-between small mb-1">
                    <span class="text-white fw-semibold"><?= htmlspecialchars((string)$bc['name'], ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="text-muted-hb"><?= (int)$bc['cnt'] ?></span>
                </div>
                <div class="hb-bar-track">
                    <div class="hb-bar-fill" style="width:<?= $pct ?>%;background:<?= htmlspecialchars((string)($bc['color'] ?: '#E8405E'), ENT_QUOTES, 'UTF-8') ?>;"></div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<div class="row g-4">
    <!-- Recent Articles -->
    <div class="col-lg-7">
        <div class="hb-card h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 mb-0"><?= tr('Recent Articles (All Statuses)') ?></h2>
                <a href="index.php?action=admin_articles" class="small"><?= tr('View All') ?></a>
            </div>
            <?php if (empty($recentArticles)): ?>
                <p class="text-silver small mb-0"><?= tr('No articles yet.') ?></p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="hb-table">
                        <thead>
                            <tr>
                                <th><?= tr('Title & Status') ?></th>
                                <th><?= tr('Author') ?></th>
                                <th><?= tr('Engagement') ?></th>
                                <th><?= tr('Actions') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentArticles as $art): ?>
                                <?php $rBadge = $art->getAuthorRole() === 'admin' ? 'hb-badge-admin' : ($art->getAuthorRole() === 'coach' ? 'hb-badge-coach' : 'hb-badge-user'); ?>
                                <tr>
                                    <td>
                                        <a href="index.php?action=admin_article_details&id=<?= $art->getId() ?>&return_to=admin_blog_dashboard" class="text-white fw-semibold d-block">
                                            <?= htmlspecialchars(mb_strimwidth($art->getTitle(), 0, 42, '...'), ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                        <div class="d-flex flex-wrap gap-1 mt-1">
                                            <span class="hb-status-badge hb-status-<?= htmlspecialchars($art->getStatus(), ENT_QUOTES, 'UTF-8') ?>">
                                                <?= htmlspecialchars(tr(ucfirst($art->getStatus())), ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                            <?php if ($art->isFeatured()): ?>
                                                <span class="hb-featured-badge"><i class="fa-solid fa-star me-1"></i><?= tr('Featured') ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="small d-block"><?= htmlspecialchars($art->getAuthorName(), ENT_QUOTES, 'UTF-8') ?></span>
                                        <span class="hb-badge <?= $rBadge ?>"><?= htmlspecialchars(tr(ucfirst($art->getAuthorRole())), ENT_QUOTES, 'UTF-8') ?></span>
                                    </td>
                                    <td class="small text-silver">
                                        <span title="<?= htmlspecialchars(tr('Views'), ENT_QUOTES, 'UTF-8') ?>"><i class="fa-regular fa-eye me-1"></i><?= $art->getViewsCount() ?></span>
                                        <span class="ms-2" title="<?= htmlspecialchars(tr('Likes'), ENT_QUOTES, 'UTF-8') ?>"><i class="fa-regular fa-heart me-1"></i><?= $art->getLikesCount() ?></span>
                                        <span class="ms-2" title="<?= htmlspecialchars(tr('Comments'), ENT_QUOTES, 'UTF-8') ?>"><i class="fa-regular fa-comment me-1"></i><?= $art->getCommentsCount() ?></span>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            <a href="index.php?action=admin_article_details&id=<?= $art->getId() ?>&return_to=admin_blog_dashboard" class="btn btn-hb-outline btn-sm" title="<?= htmlspecialchars(tr('View Article Details'), ENT_QUOTES, 'UTF-8') ?>"><i class="fa-solid fa-eye"></i></a>
                                            <a href="index.php?action=update_article&id=<?= $art->getId() ?>&return_to=admin_blog_dashboard" class="btn btn-hb-outline btn-sm" title="<?= htmlspecialchars(tr('Edit'), ENT_QUOTES, 'UTF-8') ?>"><i class="fa-solid fa-pen"></i></a>
                                            <a href="index.php?action=delete_article&id=<?= $art->getId() ?>" class="btn btn-hb-danger btn-sm" title="<?= htmlspecialchars(tr('Move to Trash'), ENT_QUOTES, 'UTF-8') ?>"><i class="fa-solid fa-trash"></i></a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Recent Comments -->
    <div class="col-lg-5">
        <div class="hb-card h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 mb-0"><?= tr('Recent Comments') ?></h2>
                <a href="index.php?action=admin_comments" class="small"><?= tr('Moderate All') ?></a>
            </div>
            <?php if (empty($recentComments)): ?>
                <p class="text-silver small mb-0"><?= tr('No comments yet.') ?></p>
            <?php else: ?>
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($recentComments as $c): ?>
                        <div class="p-3 rounded-3" style="background:rgba(255,255,255,0.03);border:1px solid var(--hb-border);">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <strong class="small text-white">
                                    <?= htmlspecialchars($c->getAuthorName(), ENT_QUOTES, 'UTF-8') ?>
                                    <?php if ($c->getModerationStatus() !== 'visible'): ?>
                                        <span class="hb-status-badge hb-status-<?= htmlspecialchars($c->getModerationStatus(), ENT_QUOTES, 'UTF-8') ?> ms-1">
                                            <?= htmlspecialchars(tr(ucfirst($c->getModerationStatus())), ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    <?php endif; ?>
                                </strong>
                                <span class="small text-muted-hb"><?= htmlspecialchars(date('M d, H:i', strtotime($c->getCreatedAt() ?: 'now')), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <p class="small text-silver mb-2"><?= htmlspecialchars(mb_strimwidth($c->getContent(), 0, 95, '...'), ENT_QUOTES, 'UTF-8') ?></p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="small text-muted-hb"><?= tr('On:') ?> <?= htmlspecialchars(mb_strimwidth($c->getArticleTitle(), 0, 32, '...'), ENT_QUOTES, 'UTF-8') ?></span>
                                <a href="index.php?action=admin_comments&article_id=<?= $c->getArticleId() ?>" class="small text-coral"><?= tr('Moderate') ?></a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php
$content = (string)ob_get_clean();
require __DIR__ . '/../../layout_admin.php';
