<?php
/**
 * Views/Frontoffice/blog/articleDetails.php — Enhanced Article Reader + Preview Mode
 * Features: Reading progress bar, Cover Image, Safe Markdown Rendering, Interactive Blocks,
 * AJAX Like/Bookmark/Share, Author Card, Related Articles, Threaded Comments (Replies, Likes,
 * Pinning, Edited badge, Report Comment).
 */
$isPreviewMode    = !empty($isPreviewMode);
$title            = ($isPreviewMode ? '[' . tr('Preview') . '] ' : '') . tr_content($article->getTitle()) . ' — ' . tr('HB FITNESS Blog');
$aRole            = $article->getAuthorRole();
$aBadgeClass      = $aRole === 'admin' ? 'hb-badge-admin' : ($aRole === 'coach' ? 'hb-badge-coach' : 'hb-badge-user');
$canManageArticle = ArticleController::canManageArticle($article, $currentUser);
$shareUrl         = (isset($_SERVER['HTTP_HOST']) ? ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . strtok($_SERVER['REQUEST_URI'] ?? '', '?')) : 'index.php') . '?action=article_details&id=' . $article->getId();
ob_start();
?>
<div id="hb-reading-progress" class="hb-reading-progress" aria-hidden="true"></div>

<section class="container py-5">
    <?php if ($isPreviewMode): ?>
        <div class="hb-alert hb-alert-error mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2" role="status">
            <div>
                <i class="fa-solid fa-eye me-2"></i>
                <strong><?= tr('PREVIEW MODE') ?></strong> — <?= tr('Status:') ?> <span class="text-uppercase"><?= htmlspecialchars(tr(ucfirst($article->getStatus())), ENT_QUOTES, 'UTF-8') ?></span>.
                <?= tr('Views are not incremented and engagement/comments are disabled during preview.') ?>
            </div>
            <a href="index.php?action=update_article&id=<?= $article->getId() ?>" class="btn btn-hb-primary btn-sm">
                <i class="fa-solid fa-pen-to-square me-1"></i><?= tr('Return to Editor') ?>
            </a>
        </div>
    <?php endif; ?>

    <div class="mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <a href="index.php?action=articles" class="btn btn-hb-outline btn-sm">
            <i class="fa-solid fa-arrow-left me-1"></i><?= tr('Back to Articles') ?>
        </a>

        <?php if ($canManageArticle): ?>
            <div class="d-flex gap-2">
                <a href="index.php?action=update_article&id=<?= $article->getId() ?>" class="btn btn-hb-outline btn-sm">
                    <i class="fa-solid fa-pen me-1"></i><?= tr('Edit Article') ?>
                </a>
                <a href="index.php?action=delete_article&id=<?= $article->getId() ?>" class="btn btn-hb-danger btn-sm">
                    <i class="fa-solid fa-trash me-1"></i><?= tr('Move to Trash') ?>
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Article Body -->
    <article class="hb-article-reader mb-4 reveal">
        <img src="<?= htmlspecialchars($article->getCoverImageUrl(), ENT_QUOTES, 'UTF-8') ?>"
             alt="<?= htmlspecialchars(tr_content($article->getCoverAlt(), false), ENT_QUOTES, 'UTF-8') ?>"
             class="hb-detail-cover">

        <div class="hb-article-meta mb-3">
            <?php if ($article->isFeatured()): ?>
                <span class="hb-badge hb-badge-featured"><i class="fa-solid fa-star"></i> <?= tr('Featured') ?></span>
            <?php endif; ?>
            <?php if ($article->getCategoryName()): ?>
                <a href="index.php?action=articles&category_id=<?= $article->getCategoryId() ?>"
                   class="hb-badge text-decoration-none hb-cat-pill-glass" data-hb-border-color="<?= htmlspecialchars($article->getCategoryColor(), ENT_QUOTES, 'UTF-8') ?>">
                    <?= htmlspecialchars(tr_content($article->getCategoryName(), false), ENT_QUOTES, 'UTF-8') ?>
                </a>
            <?php endif; ?>
            <span class="hb-badge <?= $aBadgeClass ?>"><?= htmlspecialchars(tr(ucfirst($aRole)), ENT_QUOTES, 'UTF-8') ?></span>
            <?php if ($aRole === 'coach' && !empty($verifiedCoachIds[$article->getAuthorId()])): ?>
                <span class="hb-badge hb-badge-active"><i class="fa-solid fa-circle-check me-1"></i><?= tr('Verified Coach') ?></span>
            <?php endif; ?>
            <a href="index.php?action=articles&author_id=<?= $article->getAuthorId() ?>" class="text-silver text-decoration-none">
                <i class="fa-regular fa-user me-1 text-coral"></i><?= htmlspecialchars(tr_name($article->getAuthorName()), ENT_QUOTES, 'UTF-8') ?>
            </a>
            <span><i class="fa-regular fa-calendar me-1 text-coral"></i><?= htmlspecialchars(date('F d, Y · H:i', strtotime($article->getPublishedAt() ?: 'now')), ENT_QUOTES, 'UTF-8') ?></span>
            <span><i class="fa-regular fa-clock me-1 text-coral"></i><?= $article->getReadingTimeMin() ?> <?= tr('min read') ?></span>
            <span><i class="fa-regular fa-eye me-1 text-coral"></i><?= $article->getViewsCount() ?> <?= tr('views') ?></span>
            <?php if (!empty($linkedRecipe)): ?>
                <a href="index.php?action=recipe_details&amp;id=<?= (int)$linkedRecipe['id'] ?>" class="hb-badge hb-badge-recipe text-decoration-none">
                    <i class="fa-solid fa-utensils me-1"></i><?= tr('Related Recipe') ?>: <?= htmlspecialchars(tr_content((string)$linkedRecipe['title']), ENT_QUOTES, 'UTF-8') ?> (<?= (int)$linkedRecipe['calories'] ?> <?= tr('kcal') ?>)
                </a>
            <?php elseif ($article->getRecipeId() !== null): ?>
                <a href="index.php?action=recipe_details&amp;id=<?= $article->getRecipeId() ?>" class="hb-badge hb-badge-recipe text-decoration-none">
                    <i class="fa-solid fa-utensils me-1"></i><?= tr('Recipe #') ?><?= $article->getRecipeId() ?>
                </a>
            <?php endif; ?>
        </div>

        <h1 class="mb-3"><?= htmlspecialchars(tr_content($article->getTitle()), ENT_QUOTES, 'UTF-8') ?></h1>

        <?php if (!empty($article->getTags())): ?>
            <div class="d-flex flex-wrap gap-2 mb-4">
                <?php foreach ($article->getTags() as $tg): ?>
                    <a href="index.php?action=articles&tag_id=<?= $tg['id'] ?>" class="hb-tag-chip">
                        #<?= htmlspecialchars(tr_content($tg['name'], false), ENT_QUOTES, 'UTF-8') ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Engagement Action Bar (Feature 03 — Disabled in Preview Mode) -->
        <div class="d-flex flex-wrap align-items-center gap-2 pb-4 mb-4 border-bottom hb-border-base-imp">
            <?php if (!$isPreviewMode && $currentUser): ?>
                <button type="button"
                        class="hb-engage-btn <?= $article->isLiked() ? 'is-active' : '' ?>"
                        data-ajax-action="ajax_toggle_like"
                        data-article-id="<?= $article->getId() ?>"
                        data-csrf="<?= htmlspecialchars((string)$csrfToken, ENT_QUOTES, 'UTF-8') ?>"
                        aria-pressed="<?= $article->isLiked() ? 'true' : 'false' ?>">
                    <i class="fa-solid fa-heart"></i>
                    <span><?= tr('Like') ?></span>
                    <span class="hb-engage-count"><?= $article->getLikesCount() ?></span>
                </button>
                <button type="button"
                        class="hb-engage-btn <?= $article->isBookmarked() ? 'is-active' : '' ?>"
                        data-ajax-action="ajax_toggle_bookmark"
                        data-article-id="<?= $article->getId() ?>"
                        data-csrf="<?= htmlspecialchars((string)$csrfToken, ENT_QUOTES, 'UTF-8') ?>"
                        aria-pressed="<?= $article->isBookmarked() ? 'true' : 'false' ?>">
                    <i class="fa-solid fa-bookmark"></i>
                    <span class="hb-engage-label"><?= $article->isBookmarked() ? tr('Saved') : tr('Save') ?></span>
                </button>
            <?php elseif (!$isPreviewMode): ?>
                <a href="index.php?action=login" class="hb-engage-btn text-decoration-none">
                    <i class="fa-regular fa-heart"></i> <?= tr('Sign in to Like') ?> (<?= $article->getLikesCount() ?>)
                </a>
                <a href="index.php?action=login" class="hb-engage-btn text-decoration-none">
                    <i class="fa-regular fa-bookmark"></i> <?= tr('Save') ?>
                </a>
            <?php endif; ?>

            <button type="button" class="hb-engage-btn" data-share-url="<?= htmlspecialchars($shareUrl, ENT_QUOTES, 'UTF-8') ?>">
                <i class="fa-solid fa-share-nodes"></i> <?= tr('Share') ?>
            </button>
            <?php if (!$isPreviewMode): ?>
                <button type="button" class="hb-engage-btn" data-scroll-to="#comments-section">
                    <i class="fa-regular fa-comments"></i> <?= $article->getCommentsCount() ?> <?= tr('Comments') ?>
                </button>
            <?php endif; ?>
            <?php if (!$isPreviewMode && $currentUser && ArticleController::canManageArticle($article, $currentUser)): ?>
                <button type="button" class="btn btn-hb-outline btn-sm ms-auto" data-bs-toggle="collapse" data-bs-target="#foBlogEditPanel">
                    <i class="fa-solid fa-pen me-1"></i><?= tr('Edit') ?>
                </button>
                <form method="POST" action="index.php?action=fo_delete_article" class="d-inline" data-confirm="Move this article to Trash?">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="id" value="<?= $article->getId() ?>">
                    <button type="submit" class="btn btn-hb-danger btn-sm"><i class="fa-solid fa-trash me-1"></i><?= tr('Delete') ?></button>
                </form>
            <?php endif; ?>
        </div>

        <?php if (!$isPreviewMode && $currentUser && ArticleController::canManageArticle($article, $currentUser)): ?>
            <div class="collapse mb-4" id="foBlogEditPanel">
                <div class="hb-card">
                    <form method="POST" action="index.php?action=fo_update_article" class="row g-2" data-validate="article" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="id" value="<?= $article->getId() ?>">
                        <input type="hidden" name="publish_action" value="<?= htmlspecialchars($article->getStatus(), ENT_QUOTES, 'UTF-8') ?>">
                        <div class="col-12"><input class="form-control form-control-sm" name="title" value="<?= htmlspecialchars($article->getTitle(), ENT_QUOTES, 'UTF-8') ?>" maxlength="200" required></div>
                        <div class="col-12"><textarea class="form-control form-control-sm" name="content" rows="5" required><?= htmlspecialchars($article->getContent(), ENT_QUOTES, 'UTF-8') ?></textarea></div>
                        <div class="col-12"><button type="submit" class="btn btn-hb-primary btn-sm"><?= tr('Save Changes') ?></button></div>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <!-- Safely Rendered Article Body (Plain or Markdown) -->
        <div class="hb-article-body">
<?php require_once __DIR__ . '/../../Components/BlogMarkdownRenderer.php'; ?>
            <?= BlogMarkdownRenderer::renderContent(tr_content($article->getContent()), $article->getContentFormat()) ?>
        </div>

        <!-- Structured Interactive Content Blocks (Feature 16) -->
        <?php foreach ($article->getInteractiveBlocks() as $bIdx => $blk): ?>
            <?php $bType = $blk['block_type']; $p = tr_block_payload($bType, $blk['payload']); $blkTitle = tr_content($blk['title'], false); ?>
            <?php if ($bType === 'tip' && !empty($p['body'])): ?>
                <details class="hb-interactive-block" open>
                    <summary class="fw-bold text-white hb-cursor-pointer">
                        <i class="fa-solid fa-lightbulb text-warning me-2"></i><?= htmlspecialchars($blkTitle, ENT_QUOTES, 'UTF-8') ?>
                    </summary>
                    <p class="text-silver mb-0 mt-2"><?= nl2br(htmlspecialchars((string)$p['body'], ENT_QUOTES, 'UTF-8')) ?></p>
                </details>
            <?php elseif ($bType === 'takeaways' && !empty($p['items'])): ?>
                <div class="hb-interactive-block">
                    <h3 class="h5 text-white mb-2"><i class="fa-solid fa-bullseye text-coral me-2"></i><?= htmlspecialchars($blkTitle, ENT_QUOTES, 'UTF-8') ?></h3>
                    <ul class="hb-md-list mb-0 text-silver">
                        <?php foreach ($p['items'] as $it): ?>
                            <li><?= htmlspecialchars((string)$it, ENT_QUOTES, 'UTF-8') ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php elseif ($bType === 'checklist' && !empty($p['items'])): ?>
                <div class="hb-interactive-block hb-checklist-block">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h3 class="h5 text-white mb-0"><i class="fa-solid fa-list-check text-coral me-2"></i><?= htmlspecialchars($blkTitle, ENT_QUOTES, 'UTF-8') ?></h3>
                        <span class="badge bg-dark border border-secondary hb-checklist-progress">0 / <?= count($p['items']) ?> <?= tr('completed') ?></span>
                    </div>
                    <div class="d-flex flex-column gap-2">
                        <?php foreach ($p['items'] as $ci => $item): ?>
                            <label class="d-flex align-items-center gap-2 text-silver hb-cursor-pointer">
                                <input type="checkbox" class="form-check-input mt-0">
                                <span><?= htmlspecialchars((string)$item, ENT_QUOTES, 'UTF-8') ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php elseif ($bType === 'quiz' && !empty($p['question']) && !empty($p['options'])): ?>
                <div class="hb-interactive-block hb-quiz-block" data-answer="<?= (int)($p['answer'] ?? 0) ?>">
                    <h3 class="h5 text-white mb-2"><i class="fa-solid fa-circle-question text-coral me-2"></i><?= htmlspecialchars($blkTitle, ENT_QUOTES, 'UTF-8') ?></h3>
                    <p class="text-silver mb-3"><?= htmlspecialchars((string)$p['question'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php foreach ($p['options'] as $oi => $opt): ?>
                        <button type="button" class="hb-quiz-option"><?= htmlspecialchars((string)$opt, ENT_QUOTES, 'UTF-8') ?></button>
                    <?php endforeach; ?>
                    <div class="hb-quiz-feedback small fw-semibold text-white mt-2 d-none" role="status"></div>
                </div>
            <?php elseif ($bType === 'cta' && !empty($p['url'])): ?>
                <div class="hb-interactive-block d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div class="fw-semibold text-white"><i class="fa-solid fa-bolt text-coral me-2"></i><?= htmlspecialchars($blkTitle, ENT_QUOTES, 'UTF-8') ?></div>
                    <a href="<?= htmlspecialchars((string)$p['url'], ENT_QUOTES, 'UTF-8') ?>" class="btn btn-hb-primary btn-sm"><?= tr('Continue') ?> <i class="fa-solid fa-arrow-right ms-1"></i></a>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
    </article>

    <!-- Author Card (Feature 15) -->
    <?php if (!empty($authorSummary)): ?>
        <?php $authorDisplayName = tr_name($authorSummary['full_name']); ?>
        <div class="hb-card mb-5 reveal">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-3">
                    <span class="hb-avatar hb-avatar-52"><?= htmlspecialchars(strtoupper(mb_substr($authorDisplayName, 0, 1)), ENT_QUOTES, 'UTF-8') ?></span>
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <strong class="text-white fs-5"><?= htmlspecialchars($authorDisplayName, ENT_QUOTES, 'UTF-8') ?></strong>
                            <span class="hb-badge hb-badge-<?= htmlspecialchars($authorSummary['role'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(tr(ucfirst($authorSummary['role'])), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div class="small text-silver">
                            <?= $authorSummary['published_count'] ?> <?= tr('published articles') ?> &middot; <?= $authorSummary['total_views'] ?> <?= tr('views') ?> &middot; <?= $authorSummary['total_likes'] ?> <?= tr('likes') ?>
                        </div>
                    </div>
                </div>
                <a href="index.php?action=articles&author_id=<?= $authorSummary['id'] ?>" class="btn btn-hb-outline btn-sm">
                    <?= tr('More by') ?> <?= htmlspecialchars($authorDisplayName, ENT_QUOTES, 'UTF-8') ?>
                </a>
            </div>
        </div>
    <?php endif; ?>

    <!-- Related Articles (Feature 05) -->
    <?php if (!empty($relatedArticles)): ?>
        <section class="mb-5 reveal">
            <h2 class="h4 mb-3"><i class="fa-solid fa-layer-group text-coral me-2"></i><?= tr('Related Articles') ?></h2>
            <div class="row g-3">
                <?php foreach ($relatedArticles as $rel): ?>
                    <div class="col-md-4">
                        <div class="hb-card h-100 d-flex flex-column">
                            <div class="small text-coral fw-semibold mb-1"><?= htmlspecialchars(tr_content($rel->getCategoryName() ?? 'HB Fitness', false), ENT_QUOTES, 'UTF-8') ?></div>
                            <h3 class="h6 mb-2"><a href="index.php?action=article_details&id=<?= $rel->getId() ?>" class="text-white text-decoration-none"><?= htmlspecialchars(tr_content($rel->getTitle()), ENT_QUOTES, 'UTF-8') ?></a></h3>
                            <p class="small text-silver flex-grow-1 mb-2"><?= htmlspecialchars(tr_excerpt($rel->getContent(), 95), ENT_QUOTES, 'UTF-8') ?></p>
                            <div class="small text-muted-hb"><?= $rel->getReadingTimeMin() ?> <?= tr('min read') ?> &middot; <?= $rel->getViewsCount() ?> <?= tr('views') ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php
        $relatedHeading = tr('Take Action Across HB FITNESS');
        $relatedSubtitle = tr('Turn what you read into action with real workout plans, equipment, coaching, and upcoming events.');
        require __DIR__ . '/../../includes/cross_module_panel.php';
    ?>
    <div class="mb-4"></div>

    <!-- Advanced Threaded Comments Section (Feature 04 — Hidden in Preview Mode) -->
    <?php if (!$isPreviewMode): ?>
    <div id="comments-section" class="reveal">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
            <h2 class="h4 mb-0">
                <i class="fa-solid fa-comments text-coral me-2"></i>
                <?= tr('Community Discussion') ?> (<?= $article->getCommentsCount() ?>)
            </h2>
            <div class="d-flex align-items-center gap-2">
                <a href="index.php?action=article_details&id=<?= $article->getId() ?>&comment_sort=oldest#comments-section" class="hb-tag-chip <?= $commentSort === 'oldest' ? 'active' : '' ?>"><?= tr('Oldest') ?></a>
                <a href="index.php?action=article_details&id=<?= $article->getId() ?>&comment_sort=newest#comments-section" class="hb-tag-chip <?= $commentSort === 'newest' ? 'active' : '' ?>"><?= tr('Newest') ?></a>
                <a href="index.php?action=article_details&id=<?= $article->getId() ?>&comment_sort=most_liked#comments-section" class="hb-tag-chip <?= $commentSort === 'most_liked' ? 'active' : '' ?>"><?= tr('Most Liked') ?></a>
            </div>
        </div>

        <?php if ($currentUser): ?>
            <div class="hb-card mb-4">
                <h3 class="h6 mb-3"><?= tr('Add Your Comment') ?></h3>
                <form method="POST" action="index.php?action=create_comment" data-validate="comment" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="article_id" value="<?= $article->getId() ?>">
                    <div class="mb-2">
                        <label for="inline-comment-content" class="form-label"><?= tr('Comment') ?></label>
                        <textarea id="inline-comment-content" name="content" rows="3" class="form-control hb-textarea"
                                  placeholder="<?= htmlspecialchars(tr('Share your feedback, workout result, or question...'), ENT_QUOTES, 'UTF-8') ?>"
                                  data-max-chars="2000" data-counter-target="inline-comment-counter" maxlength="2000" required></textarea>
                        <div class="field-error" data-for="content" role="alert"></div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-2">
                        <span id="inline-comment-counter" class="hb-char-counter">0 / 2000 <?= tr('characters') ?></span>
                        <button type="submit" class="btn btn-hb-primary btn-sm">
                            <i class="fa-solid fa-paper-plane me-1"></i><?= tr('Post Comment') ?>
                        </button>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <div class="hb-card mb-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div>
                    <h3 class="h6 mb-1"><?= tr('Join the Conversation') ?></h3>
                    <p class="small text-silver mb-0"><?= tr('Sign in to post comments, reply to discussions, like, or bookmark articles.') ?></p>
                </div>
                <a href="index.php?action=login" class="btn btn-hb-primary btn-sm"><?= tr('Sign In') ?></a>
            </div>
        <?php endif; ?>

        <?php if (empty($comments)): ?>
            <div class="hb-card hb-empty-state">
                <i class="fa-regular fa-comment-dots"></i>
                <h5><?= tr('No Comments Yet') ?></h5>
                <p class="mb-0"><?= tr('Be the first to start a discussion on this article.') ?></p>
            </div>
        <?php else: ?>
            <div class="d-flex flex-column gap-3">
                <?php
                $renderComment = static function (Comment $comment, bool $isReply = false) use ($currentUser, $csrfToken, $article, $validReportReasons, &$renderComment): void {
                    $cRole      = $comment->getAuthorRole();
                    $cBadge     = $cRole === 'admin' ? 'hb-badge-admin' : ($cRole === 'coach' ? 'hb-badge-coach' : 'hb-badge-user');
                    $itemClass  = ($cRole === 'admin' ? 'is-admin' : ($cRole === 'coach' ? 'is-coach' : '')) . ($comment->isPinned() ? ' is-pinned' : '');
                    $canManageC = !$comment->isDeleted() && CommentController::canManageComment($comment, $currentUser);
                    $cAuthor    = tr_name($comment->getAuthorName());
                    $initials   = strtoupper(mb_substr($cAuthor, 0, 1));
                    ?>
                    <div class="hb-comment-item <?= $itemClass ?>">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <div class="d-flex align-items-center gap-2">
                                <span class="hb-avatar"><?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?></span>
                                <div>
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <strong class="text-white"><?= htmlspecialchars($cAuthor, ENT_QUOTES, 'UTF-8') ?></strong>
                                        <span class="hb-badge <?= $cBadge ?>"><?= htmlspecialchars(tr(ucfirst($cRole)), ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php if ($comment->isPinned()): ?>
                                            <span class="hb-badge hb-badge-featured"><i class="fa-solid fa-thumbtack"></i> <?= tr('Pinned') ?></span>
                                        <?php endif; ?>
                                        <?php if ($comment->isEdited() && !$comment->isDeleted()): ?>
                                            <span class="small text-muted-hb">(<?= tr('edited') ?>)</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="small text-muted-hb">
                                        <?= htmlspecialchars(date('M d, Y · H:i', strtotime($comment->getCreatedAt() ?: 'now')), ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                </div>
                            </div>

                            <?php if ($canManageC): ?>
                                <div class="d-flex gap-1">
                                    <a href="index.php?action=update_comment&id=<?= $comment->getId() ?>" class="btn btn-hb-outline btn-sm" title="Edit"><i class="fa-solid fa-pen"></i></a>
                                    <a href="index.php?action=delete_comment&id=<?= $comment->getId() ?>" class="btn btn-hb-danger btn-sm" title="Delete"><i class="fa-solid fa-trash"></i></a>
                                </div>
                            <?php endif; ?>
                        </div>

                        <?php if ($comment->isDeleted()): ?>
                            <p class="mb-2 text-muted-hb fst-italic"><?= tr('[Comment removed by author or moderator]') ?></p>
                        <?php else: ?>
                            <p class="mb-2 text-silver hb-pre-line"><?= htmlspecialchars(tr_content($comment->getContent()), ENT_QUOTES, 'UTF-8') ?></p>

                            <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                                <?php if ($currentUser): ?>
                                    <button type="button"
                                            class="hb-engage-btn py-1 px-2 <?= $comment->isLiked() ? 'is-active' : '' ?> hb-fs-76"
                                            data-ajax-action="ajax_toggle_comment_like"
                                            data-comment-id="<?= $comment->getId() ?>"
                                            data-csrf="<?= htmlspecialchars((string)$csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                        <i class="fa-regular fa-thumbs-up"></i>
                                        <span class="hb-engage-count"><?= $comment->getLikesCount() ?></span>
                                    </button>
                                    <?php if (!$isReply): ?>
                                        <button type="button" class="hb-engage-btn py-1 px-2 hb-fs-76" data-toggle-panel="reply-panel-<?= $comment->getId() ?>">
                                            <i class="fa-solid fa-reply"></i> <?= tr('Reply') ?>
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($comment->getUserId() !== (int)$currentUser['id']): ?>
                                        <button type="button" class="hb-engage-btn py-1 px-2 hb-fs-76" data-toggle-panel="report-panel-<?= $comment->getId() ?>">
                                            <i class="fa-regular fa-flag"></i> <?= tr('Report') ?>
                                        </button>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="small text-muted-hb"><i class="fa-regular fa-thumbs-up me-1"></i><?= $comment->getLikesCount() ?></span>
                                <?php endif; ?>
                            </div>

                            <?php if ($currentUser && !$isReply): ?>
                                <div id="reply-panel-<?= $comment->getId() ?>" class="mt-3 p-3 rounded-3 d-none hb-surface-dark">
                                    <form method="POST" action="index.php?action=create_comment" data-validate="comment" novalidate>
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="article_id" value="<?= $article->getId() ?>">
                                        <input type="hidden" name="parent_id" value="<?= $comment->getId() ?>">
                                        <textarea name="content" rows="2" class="form-control hb-textarea mb-2" placeholder="<?= htmlspecialchars(tr('Write a reply...'), ENT_QUOTES, 'UTF-8') ?>" maxlength="2000" required></textarea>
                                        <button type="submit" class="btn btn-hb-primary btn-sm"><?= tr('Post Reply') ?></button>
                                    </form>
                                </div>
                            <?php endif; ?>

                            <?php if ($currentUser && $comment->getUserId() !== (int)$currentUser['id']): ?>
                                <div id="report-panel-<?= $comment->getId() ?>" class="mt-3 p-3 rounded-3 d-none hb-surface-dark">
                                    <form method="POST" action="index.php?action=report_comment" data-validate="report" novalidate>
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="comment_id" value="<?= $comment->getId() ?>">
                                        <input type="hidden" name="article_id" value="<?= $article->getId() ?>">
                                        <div class="row g-2 align-items-center">
                                            <div class="col-md-5">
                                                <select name="reason" class="form-select hb-input form-select-sm" required>
                                                    <option value=""><?= tr('Select reason...') ?></option>
                                                    <?php foreach (($validReportReasons ?? []) as $rk => $rl): ?>
                                                        <option value="<?= $rk ?>"><?= htmlspecialchars(tr($rl), ENT_QUOTES, 'UTF-8') ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-md-5">
                                                <input type="text" name="details" class="form-control hb-input form-control-sm" placeholder="<?= htmlspecialchars(tr('Optional details...'), ENT_QUOTES, 'UTF-8') ?>" maxlength="500">
                                            </div>
                                            <div class="col-md-2">
                                                <button type="submit" class="btn btn-hb-danger btn-sm w-100"><?= tr('Report') ?></button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php if (!empty($comment->getReplies())): ?>
                            <div class="hb-comment-replies d-flex flex-column gap-2">
                                <?php foreach ($comment->getReplies() as $reply): ?>
                                    <?php $renderComment($reply, true); ?>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php
                };
                foreach ($comments as $rootComment) {
                    $renderComment($rootComment, false);
                }
                ?>
            </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</section>
<?php
$content = (string)ob_get_clean();
require __DIR__ . '/../../layout.php';
