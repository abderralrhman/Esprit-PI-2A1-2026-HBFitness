<?php
/**
 * Views/Backoffice/blog/articleDetails.php — Dedicated Backoffice Article Details & Preview
 * Keeps Administrators inside the Backoffice layout (sidebar + header visible).
 * Does NOT increment public view counts or expose private engagement actions.
 */
$isPreviewMode   = !empty($isPreviewMode);
$title           = ($isPreviewMode ? tr('Preview: ') : '') . $article->getTitle() . ' — ' . tr('HB FITNESS Backoffice');
$pageHeading     = tr($pageHeading ?? ($isPreviewMode ? 'Article Preview (Backoffice)' : 'Article Details (Backoffice)'));
$backUrl         = $backUrl ?? 'index.php?action=admin_articles';
$backLabel       = $backLabel ?? 'Back to Manage Articles';
$articleComments = $articleComments ?? [];
$authorSummary   = $authorSummary ?? null;
$crossModuleInfo = $crossModuleInfo ?? [];
$authorRole      = $article->getAuthorRole();
$roleBadgeClass  = $authorRole === 'admin' ? 'hb-badge-admin' : ($authorRole === 'coach' ? 'hb-badge-coach' : 'hb-badge-user');
$blocks          = $article->getInteractiveBlocks();
ob_start();
?>
<!-- Breadcrumb & Back Navigation -->
<nav aria-label="<?= htmlspecialchars(tr('Breadcrumb'), ENT_QUOTES, 'UTF-8') ?>" class="mb-3">
    <ol class="breadcrumb small mb-0 hb-breadcrumb-muted">
        <li class="breadcrumb-item"><a href="index.php?action=admin_blog_dashboard" class="text-silver text-decoration-none"><?= tr('Blog Overview') ?></a></li>
        <li class="breadcrumb-item"><a href="index.php?action=admin_articles" class="text-silver text-decoration-none"><?= tr('Manage Articles') ?></a></li>
        <li class="breadcrumb-item active text-white" aria-current="page">
            <?= $isPreviewMode ? tr('Preview Mode') : tr('Article Details') ?> #<?= $article->getId() ?>
        </li>
    </ol>
</nav>

<?php if ($isPreviewMode): ?>
    <div class="hb-alert mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2 hb-banner-amber" role="status">
        <div class="d-flex align-items-center gap-2">
            <i class="fa-solid fa-eye"></i>
            <div>
                <strong><?= tr('Backoffice Preview Mode') ?></strong> —
                <?= tr('Current status:') ?>
                <span class="badge bg-dark border text-uppercase ms-1"><?= htmlspecialchars(tr(ucfirst($article->getStatus())), ENT_QUOTES, 'UTF-8') ?></span>
                <?php if ($article->getStatus() === 'scheduled' && $article->getScheduledAt()): ?>
                    <span class="ms-2 small">(<?= tr('Scheduled for') ?> <?= htmlspecialchars(date('M d, Y H:i', strtotime($article->getScheduledAt())), ENT_QUOTES, 'UTF-8') ?>)</span>
                <?php endif; ?>
                <div class="small mt-1 hb-opacity-90">
                    <?= tr('Public view counters and reader engagement actions are disabled in Backoffice Preview Mode.') ?>
                </div>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="index.php?action=update_article&id=<?= $article->getId() ?>&return_to=admin_article_details" class="btn btn-hb-primary btn-sm">
                <i class="fa-solid fa-pen me-1"></i><?= tr('Return to Editor') ?>
            </a>
            <a href="index.php?action=admin_article_details&id=<?= $article->getId() ?>" class="btn btn-hb-outline btn-sm">
                <i class="fa-solid fa-file-lines me-1"></i><?= tr('Admin Details') ?>
            </a>
        </div>
    </div>
<?php endif; ?>

<?php if ($article->isDeleted()): ?>
    <div class="hb-alert hb-alert-error mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2" role="alert">
        <div class="d-flex align-items-center gap-2">
            <i class="fa-solid fa-trash-can-arrow-up"></i>
            <div>
                <strong><?= tr('This article is in the Recycle Bin (Soft-Deleted)') ?></strong>
                <?php if ($article->getDeletedAt()): ?>
                    <span class="small ms-2">(<?= htmlspecialchars(date('Y-m-d H:i', strtotime($article->getDeletedAt())), ENT_QUOTES, 'UTF-8') ?>)</span>
                <?php endif; ?>
                <div class="small mt-1"><?= tr('It is hidden from the public website. Restore it as a Draft to make it editable and publishable again.') ?></div>
            </div>
        </div>
        <form method="POST" action="index.php?action=restore_article" class="d-inline">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="id" value="<?= $article->getId() ?>">
            <input type="hidden" name="return_to" value="admin_article_details">
            <button type="submit" class="btn btn-hb-outline btn-sm text-success">
                <i class="fa-solid fa-rotate-left me-1"></i><?= tr('Restore as Draft') ?>
            </button>
        </form>
    </div>
<?php endif; ?>

<!-- Administrative Action Bar -->
<div class="hb-card mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="<?= htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-hb-outline btn-sm">
            <i class="fa-solid fa-arrow-left me-1"></i><?= htmlspecialchars(tr($backLabel), ENT_QUOTES, 'UTF-8') ?>
        </a>
        <?php if (!$article->isDeleted()): ?>
            <a href="index.php?action=update_article&id=<?= $article->getId() ?>&return_to=admin_article_details" class="btn btn-hb-primary btn-sm">
                <i class="fa-solid fa-pen me-1"></i><?= tr('Edit Article') ?>
            </a>
            <?php if (!$isPreviewMode): ?>
                <a href="index.php?action=admin_article_preview&id=<?= $article->getId() ?>&return_to=admin_articles" class="btn btn-hb-outline btn-sm">
                    <i class="fa-solid fa-eye me-1"></i><?= tr('Backoffice Preview') ?>
                </a>
            <?php endif; ?>
            <?php if ($article->getStatus() === 'published'): ?>
                <form method="POST" action="index.php?action=admin_toggle_featured" class="d-inline">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="id" value="<?= $article->getId() ?>">
                    <input type="hidden" name="return_to" value="admin_article_details">
                    <button type="submit" class="btn btn-hb-outline btn-sm">
                        <i class="fa-<?= $article->isFeatured() ? 'solid text-warning' : 'regular' ?> fa-star me-1"></i>
                        <?= $article->isFeatured() ? tr('Remove from Featured') : tr('Mark as Featured') ?>
                    </button>
                </form>
            <?php endif; ?>
            <a href="index.php?action=admin_comments&article_id=<?= $article->getId() ?>" class="btn btn-hb-outline btn-sm">
                <i class="fa-solid fa-comments me-1"></i><?= tr('Moderate Comments') ?>
            </a>
            <a href="index.php?action=delete_article&id=<?= $article->getId() ?>" class="btn btn-hb-danger btn-sm">
                <i class="fa-solid fa-trash me-1"></i><?= tr('Move to Trash') ?>
            </a>
        <?php else: ?>
            <form method="POST" action="index.php?action=restore_article" class="d-inline">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="id" value="<?= $article->getId() ?>">
                <input type="hidden" name="return_to" value="admin_article_details">
                <button type="submit" class="btn btn-hb-outline btn-sm text-success">
                    <i class="fa-solid fa-rotate-left me-1"></i><?= tr('Restore as Draft') ?>
                </button>
            </form>
        <?php endif; ?>
    </div>

    <?php if ($article->isPubliclyVisible()): ?>
        <a href="index.php?action=article_details&id=<?= $article->getId() ?>" class="btn btn-hb-outline btn-sm" target="_blank" rel="noopener noreferrer">
            <i class="fa-solid fa-arrow-up-right-from-square me-1"></i><?= tr('View on Website') ?>
        </a>
    <?php endif; ?>
</div>

<!-- KPI & Metadata Overview -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="hb-stat-card">
            <div class="hb-stat-label"><i class="fa-regular fa-eye me-1 text-coral"></i><?= tr('Views') ?></div>
            <div class="hb-stat-value"><?= $article->getViewsCount() ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="hb-stat-card">
            <div class="hb-stat-label"><i class="fa-regular fa-heart me-1 text-coral"></i><?= tr('Likes') ?></div>
            <div class="hb-stat-value"><?= $article->getLikesCount() ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="hb-stat-card">
            <div class="hb-stat-label"><i class="fa-regular fa-bookmark me-1 text-coral"></i><?= tr('Bookmarks') ?></div>
            <div class="hb-stat-value"><?= $article->getBookmarksCount() ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="hb-stat-card">
            <div class="hb-stat-label"><i class="fa-regular fa-comments me-1 text-coral"></i><?= tr('Comments') ?></div>
            <div class="hb-stat-value"><?= $article->getCommentsCount() ?></div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Main Article Reader (Backoffice) -->
    <div class="col-lg-8">
        <article class="hb-card mb-4">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                <span class="hb-status-badge hb-status-<?= htmlspecialchars($article->getStatus(), ENT_QUOTES, 'UTF-8') ?>">
                    <?= htmlspecialchars(tr(ucfirst($article->getStatus())), ENT_QUOTES, 'UTF-8') ?>
                </span>
                <?php if ($article->isFeatured()): ?>
                    <span class="hb-featured-badge"><i class="fa-solid fa-star me-1"></i><?= tr('Featured') ?></span>
                <?php endif; ?>
                <?php if ($article->getCategoryName()): ?>
                    <span class="hb-cat-pill" data-hb-cat-color="<?= htmlspecialchars($article->getCategoryColor(), ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars($article->getCategoryName(), ENT_QUOTES, 'UTF-8') ?>
                    </span>
                <?php endif; ?>
                <?php if (!empty($linkedRecipe)): ?>
                    <a href="index.php?action=admin_recipe_details&amp;id=<?= (int)$linkedRecipe['id'] ?>" class="hb-badge hb-badge-recipe text-decoration-none">
                        <i class="fa-solid fa-utensils me-1"></i><?= tr('Related Recipe') ?>: <?= htmlspecialchars((string)$linkedRecipe['title'], ENT_QUOTES, 'UTF-8') ?>
                    </a>
                <?php elseif ($article->getRecipeId() !== null): ?>
                    <a href="index.php?action=admin_recipe_details&amp;id=<?= $article->getRecipeId() ?>" class="hb-badge hb-badge-recipe text-decoration-none">
                        <i class="fa-solid fa-utensils me-1"></i><?= tr('Recipe #') ?><?= $article->getRecipeId() ?>
                    </a>
                <?php endif; ?>
                <span class="small text-muted-hb ms-auto">
                    <i class="fa-regular fa-clock me-1"></i><?= $article->getReadingTimeMin() ?> <?= tr('min read') ?>
                </span>
            </div>

            <h1 class="h2 text-white mb-3"><?= htmlspecialchars($article->getTitle(), ENT_QUOTES, 'UTF-8') ?></h1>

            <?php if (!empty($article->getTags())): ?>
                <div class="d-flex flex-wrap gap-2 mb-4">
                    <?php foreach ($article->getTags() as $tag): ?>
                        <span class="hb-tag-chip">#<?= htmlspecialchars((string)$tag['name'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($article->getCoverImage()): ?>
                <div class="mb-4 rounded-3 overflow-hidden hb-border-1-base">
                    <img src="<?= htmlspecialchars($article->getCoverImageUrl(), ENT_QUOTES, 'UTF-8') ?>"
                         alt="<?= htmlspecialchars($article->getCoverAlt() ?: $article->getTitle(), ENT_QUOTES, 'UTF-8') ?>"
                         class="w-100 hb-img-cover-420">
                </div>
            <?php endif; ?>

            <div class="hb-article-body text-silver">
                <?php require_once __DIR__ . '/../../Components/BlogMarkdownRenderer.php'; ?>
                <?= BlogMarkdownRenderer::renderContent($article->getContent(), $article->getContentFormat()) ?>
            </div>

            <?php if (!empty($blocks)): ?>
                <hr class="my-4 hb-border-base">
                <h2 class="h5 text-white mb-3"><i class="fa-solid fa-cubes text-coral me-2"></i><?= tr('Interactive Content Blocks') ?> (<?= count($blocks) ?>)</h2>
                <?php foreach ($blocks as $blk):
                    $bType = $blk['block_type'] ?? '';
                    $p     = is_array($blk['payload'] ?? null) ? $blk['payload'] : [];
                ?>
                    <?php if ($bType === 'tip' && !empty($p['body'])): ?>
                        <details class="hb-interactive-block" open>
                            <summary class="fw-bold text-white hb-cursor-pointer">
                                <i class="fa-solid fa-lightbulb text-warning me-2"></i><?= htmlspecialchars((string)$blk['title'], ENT_QUOTES, 'UTF-8') ?>
                            </summary>
                            <p class="text-silver mb-0 mt-2"><?= nl2br(htmlspecialchars((string)$p['body'], ENT_QUOTES, 'UTF-8')) ?></p>
                        </details>
                    <?php elseif ($bType === 'takeaways' && !empty($p['items'])): ?>
                        <div class="hb-interactive-block">
                            <h3 class="h6 text-white mb-2"><i class="fa-solid fa-bullseye text-coral me-2"></i><?= htmlspecialchars((string)$blk['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                            <ul class="hb-md-list mb-0 text-silver">
                                <?php foreach ($p['items'] as $it): ?>
                                    <li><?= htmlspecialchars((string)$it, ENT_QUOTES, 'UTF-8') ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php elseif ($bType === 'checklist' && !empty($p['items'])): ?>
                        <div class="hb-interactive-block hb-checklist-block">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h3 class="h6 text-white mb-0"><i class="fa-solid fa-list-check text-coral me-2"></i><?= htmlspecialchars((string)$blk['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                                <span class="badge bg-dark border border-secondary hb-checklist-progress">0 / <?= count($p['items']) ?> <?= tr('completed') ?></span>
                            </div>
                            <div class="d-flex flex-column gap-2">
                                <?php foreach ($p['items'] as $item): ?>
                                    <label class="d-flex align-items-center gap-2 text-silver hb-cursor-pointer">
                                        <input type="checkbox" class="form-check-input mt-0">
                                        <span><?= htmlspecialchars((string)$item, ENT_QUOTES, 'UTF-8') ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php elseif ($bType === 'quiz' && !empty($p['question']) && !empty($p['options'])): ?>
                        <div class="hb-interactive-block hb-quiz-block" data-answer="<?= (int)($p['answer'] ?? 0) ?>">
                            <h3 class="h6 text-white mb-2"><i class="fa-solid fa-circle-question text-coral me-2"></i><?= htmlspecialchars((string)$blk['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                            <p class="text-silver mb-3"><?= htmlspecialchars((string)$p['question'], ENT_QUOTES, 'UTF-8') ?></p>
                            <?php foreach ($p['options'] as $opt): ?>
                                <button type="button" class="hb-quiz-option"><?= htmlspecialchars((string)$opt, ENT_QUOTES, 'UTF-8') ?></button>
                            <?php endforeach; ?>
                            <div class="hb-quiz-feedback small fw-semibold text-white mt-2 d-none" role="status"></div>
                        </div>
                    <?php elseif ($bType === 'cta' && !empty($p['url'])): ?>
                        <div class="hb-interactive-block d-flex flex-wrap justify-content-between align-items-center gap-3">
                            <div class="fw-semibold text-white"><i class="fa-solid fa-bolt text-coral me-2"></i><?= htmlspecialchars((string)$blk['title'], ENT_QUOTES, 'UTF-8') ?></div>
                            <span class="small text-muted-hb"><?= htmlspecialchars((string)$p['url'], ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </article>

        <?php if (!$isPreviewMode): ?>
            <!-- Associated Comments & Moderation Section -->
            <section class="hb-card p-0 overflow-hidden" id="admin-comments-section">
                <div class="p-3 d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom hb-border-base-imp">
                    <h2 class="h5 mb-0">
                        <i class="fa-solid fa-comments text-coral me-2"></i><?= tr('Associated Comments & Moderation') ?> (<?= count($articleComments) ?>)
                    </h2>
                    <a href="index.php?action=admin_comments&article_id=<?= $article->getId() ?>" class="btn btn-hb-outline btn-sm">
                        <?= tr('Open Full Moderation Queue') ?>
                    </a>
                </div>
                <?php if (empty($articleComments)): ?>
                    <div class="hb-empty-state py-4">
                        <i class="fa-regular fa-comment-dots"></i>
                        <p class="mb-0 small"><?= tr('No comments have been posted on this article yet.') ?></p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="hb-table">
                            <thead>
                                <tr>
                                    <th><?= tr('Author') ?></th>
                                    <th><?= tr('Comment') ?></th>
                                    <th><?= tr('Status') ?></th>
                                    <th class="text-end"><?= tr('Actions') ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($articleComments as $c): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold small text-white"><?= htmlspecialchars($c->getAuthorName(), ENT_QUOTES, 'UTF-8') ?></div>
                                            <span class="small text-muted-hb"><?= htmlspecialchars(date('Y-m-d H:i', strtotime($c->getCreatedAt() ?: 'now')), ENT_QUOTES, 'UTF-8') ?></span>
                                        </td>
                                        <td>
                                            <div class="small text-silver">
                                                <?php if ($c->getParentId() !== null): ?>
                                                    <span class="badge bg-dark border me-1"><?= tr('Reply') ?></span>
                                                <?php endif; ?>
                                                <?php if ($c->isPinned()): ?>
                                                    <span class="hb-featured-badge me-1"><i class="fa-solid fa-thumbtack"></i></span>
                                                <?php endif; ?>
                                                <?= htmlspecialchars(mb_strimwidth($c->getContent(), 0, 110, '...'), ENT_QUOTES, 'UTF-8') ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="hb-status-badge hb-status-<?= htmlspecialchars($c->getModerationStatus(), ENT_QUOTES, 'UTF-8') ?>">
                                                <?= htmlspecialchars(tr(ucfirst($c->getModerationStatus())), ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                            <?php if ($c->getOpenReportsCount() > 0): ?>
                                                <span class="badge bg-danger ms-1"><?= $c->getOpenReportsCount() ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <div class="d-inline-flex gap-1 align-items-center">
                                                <a href="index.php?action=admin_comment_details&id=<?= $c->getId() ?>&return_to=admin_article_details" class="btn btn-hb-outline btn-sm" title="<?= htmlspecialchars(tr('Inspect Comment'), ENT_QUOTES, 'UTF-8') ?>">
                                                    <i class="fa-solid fa-magnifying-glass"></i>
                                                </a>
                                                <?php if ($c->getModerationStatus() !== 'visible'): ?>
                                                    <form method="POST" action="index.php?action=admin_comments" class="d-inline">
                                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                                        <input type="hidden" name="mod_op" value="approve">
                                                        <input type="hidden" name="comment_id" value="<?= $c->getId() ?>">
                                                        <input type="hidden" name="return_to" value="admin_article_details">
                                                        <input type="hidden" name="return_id" value="<?= $article->getId() ?>">
                                                        <button type="submit" class="btn btn-hb-outline btn-sm text-success" title="<?= htmlspecialchars(tr('Approve'), ENT_QUOTES, 'UTF-8') ?>"><i class="fa-solid fa-check"></i></button>
                                                    </form>
                                                <?php else: ?>
                                                    <form method="POST" action="index.php?action=admin_comments" class="d-inline">
                                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                                        <input type="hidden" name="mod_op" value="hide">
                                                        <input type="hidden" name="comment_id" value="<?= $c->getId() ?>">
                                                        <input type="hidden" name="return_to" value="admin_article_details">
                                                        <input type="hidden" name="return_id" value="<?= $article->getId() ?>">
                                                        <button type="submit" class="btn btn-hb-outline btn-sm text-warning" title="<?= htmlspecialchars(tr('Hide Comment'), ENT_QUOTES, 'UTF-8') ?>"><i class="fa-solid fa-eye-slash"></i></button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </div>

    <!-- Right Sidebar: Author & Publication Metadata -->
    <div class="col-lg-4">
        <div class="hb-card mb-4">
            <h2 class="h6 text-uppercase text-muted-hb mb-3"><i class="fa-solid fa-circle-info me-2 text-coral"></i><?= tr('Publication Details') ?></h2>
            <dl class="row small mb-0 gy-2">
                <dt class="col-5 text-muted-hb"><?= tr('Article ID') ?></dt>
                <dd class="col-7 mb-0 text-white">#<?= $article->getId() ?></dd>

                <dt class="col-5 text-muted-hb"><?= tr('Status') ?></dt>
                <dd class="col-7 mb-0">
                    <span class="hb-status-badge hb-status-<?= htmlspecialchars($article->getStatus(), ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars(tr(ucfirst($article->getStatus())), ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </dd>

                <dt class="col-5 text-muted-hb"><?= tr('Featured') ?></dt>
                <dd class="col-7 mb-0 text-white"><?= $article->isFeatured() ? tr('Yes') : tr('No') ?></dd>

                <dt class="col-5 text-muted-hb"><?= tr('Published') ?></dt>
                <dd class="col-7 mb-0 text-silver">
                    <?= $article->getPublishedAt() ? htmlspecialchars(date('Y-m-d H:i', strtotime($article->getPublishedAt())), ENT_QUOTES, 'UTF-8') : '—' ?>
                </dd>

                <dt class="col-5 text-muted-hb"><?= tr('Updated') ?></dt>
                <dd class="col-7 mb-0 text-silver">
                    <?= $article->getUpdatedAt() ? htmlspecialchars(date('Y-m-d H:i', strtotime($article->getUpdatedAt())), ENT_QUOTES, 'UTF-8') : '—' ?>
                </dd>

                <?php if ($article->getScheduledAt()): ?>
                    <dt class="col-5 text-muted-hb"><?= tr('Scheduled') ?></dt>
                    <dd class="col-7 mb-0 text-warning">
                        <?= htmlspecialchars(date('Y-m-d H:i', strtotime($article->getScheduledAt())), ENT_QUOTES, 'UTF-8') ?>
                    </dd>
                <?php endif; ?>

                <?php if ($article->getDeletedAt()): ?>
                    <dt class="col-5 text-muted-hb"><?= tr('Deleted At') ?></dt>
                    <dd class="col-7 mb-0 text-danger">
                        <?= htmlspecialchars(date('Y-m-d H:i', strtotime($article->getDeletedAt())), ENT_QUOTES, 'UTF-8') ?>
                    </dd>
                <?php endif; ?>

                <dt class="col-5 text-muted-hb"><?= tr('Visibility') ?></dt>
                <dd class="col-7 mb-0 text-silver">
                    <?= $article->isPubliclyVisible() ? tr('Publicly Visible') : tr('Private / Internal Only') ?>
                </dd>
            </dl>
        </div>

        <div class="hb-card">
            <h2 class="h6 text-uppercase text-muted-hb mb-3"><i class="fa-solid fa-user-pen me-2 text-coral"></i><?= tr('Author Information') ?></h2>
            <div class="d-flex align-items-center gap-3 mb-3">
                <span class="hb-avatar hb-avatar-44">
                    <?= htmlspecialchars(strtoupper(mb_substr($article->getAuthorName(), 0, 1)), ENT_QUOTES, 'UTF-8') ?>
                </span>
                <div>
                    <div class="fw-semibold text-white"><?= htmlspecialchars($article->getAuthorName(), ENT_QUOTES, 'UTF-8') ?></div>
                    <span class="hb-badge <?= $roleBadgeClass ?>"><?= htmlspecialchars(tr(ucfirst($authorRole)), ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            </div>
            <?php if (!empty($authorSummary)): ?>
                <div class="small text-silver mb-3">
                    <?= (int)$authorSummary['published_count'] ?> <?= tr('published articles') ?> &middot;
                    <?= (int)$authorSummary['total_views'] ?> <?= tr('total views') ?> &middot;
                    <?= (int)$authorSummary['total_likes'] ?> <?= tr('likes') ?>
                </div>
            <?php endif; ?>
            <a href="index.php?action=admin_articles&author_id=<?= $article->getAuthorId() ?>" class="btn btn-hb-outline btn-sm w-100">
                <i class="fa-solid fa-filter me-1"></i><?= tr('View Author Articles in Backoffice') ?>
            </a>
        </div>

        <div class="hb-card mt-4">
            <h2 class="h6 text-uppercase text-muted-hb mb-3"><i class="fa-solid fa-comment-medical me-2 text-coral"></i><?= tr('Post Official Admin Comment') ?></h2>
            <form method="POST" action="index.php?action=admin_create_comment" data-validate="comment" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="article_id" value="<?= $article->getId() ?>">
                <div class="mb-2">
                    <textarea name="content" class="form-control form-control-sm hb-input" rows="3" maxlength="1000" placeholder="<?= htmlspecialchars(tr('Write a comment as administrator...'), ENT_QUOTES, 'UTF-8') ?>" required></textarea>
                </div>
                <button type="submit" class="btn btn-hb-primary btn-sm w-100"><?= tr('Post Comment') ?></button>
            </form>
        </div>
    </div>
</div>
<?php
$content = (string)ob_get_clean();
require __DIR__ . '/../../layout_admin.php';
