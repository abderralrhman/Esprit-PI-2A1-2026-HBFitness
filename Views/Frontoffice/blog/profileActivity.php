<?php
/**
 * Views/Frontoffice/blog/profileActivity.php
 * Reusable "My Blog Activity" panel (Liked, Saved, and Coach/Admin My Articles tabs)
 * Included by both Frontoffice/profile.php and Backoffice/profile.php.
 */
$profileAction     = $profileAction ?? 'profile';
$blogCsrfToken     = $blogCsrfToken ?? ($csrfToken ?? '');
$activityCounts    = $activityCounts ?? ['liked_count' => 0, 'saved_count' => 0];
$likedActivity     = $likedActivity ?? [];
$savedActivity     = $savedActivity ?? [];
$canAuthorArticles = !empty($canAuthorArticles);
$myArticlesTotal   = (int)($myArticlesTotal ?? 0);
$myStatusFilter    = (string)($myStatusFilter ?? '');
$mySort            = (string)($mySort ?? 'recently_updated');
$myArticlesResult  = $myArticlesResult ?? ['items' => [], 'total' => 0, 'page' => 1, 'per_page' => 6, 'total_pages' => 1];
$myArticles        = $myArticlesResult['items'] ?? [];
$activeActivityTab = (string)($activeActivityTab ?? 'liked');
if (!$canAuthorArticles && $activeActivityTab === 'articles') {
    $activeActivityTab = 'liked';
}

$buildMyArticlesUrl = static function (array $overrides = []) use ($profileAction, $myStatusFilter, $mySort): string {
    $params = ['action' => $profileAction, 'tab' => 'articles'];
    if ($myStatusFilter !== '') {
        $params['my_status'] = $myStatusFilter;
    }
    if ($mySort !== '' && $mySort !== 'recently_updated') {
        $params['my_sort'] = $mySort;
    }
    foreach ($overrides as $k => $v) {
        if ($v === null || $v === '') {
            unset($params[$k]);
        } else {
            $params[$k] = (string)$v;
        }
    }
    return 'index.php?' . http_build_query($params) . '#hbProfileBlogActivity';
};
$isAdminProfileContext = ($profileAction === 'admin_profile');
$returnParam           = $isAdminProfileContext ? 'admin_profile_articles' : 'profile_articles';
$articleDetailsAction  = $isAdminProfileContext ? 'admin_article_details' : 'article_details';
$articlePreviewAction  = $isAdminProfileContext ? 'admin_article_preview' : 'article_preview';
$articleReturnSuffix   = $isAdminProfileContext ? '&return_to=admin_profile_articles' : '';
?>
<section class="hb-card mx-auto mt-4 hb-mw-960" id="hbProfileBlogActivity" aria-labelledby="hbBlogActivityHeading">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 pb-3 mb-3 hb-border-b">
        <div>
            <div class="eyebrow mb-1"><?= tr('Personal Reading & Engagement') ?></div>
            <h2 class="h4 mb-0" id="hbBlogActivityHeading">
                <i class="fa-solid fa-book-open-reader text-coral me-2"></i><?= tr('My Blog Activity') ?>
            </h2>
        </div>
        <div class="hb-activity-summary d-flex flex-wrap gap-2">
            <span class="hb-activity-pill">
                <i class="fa-solid fa-heart text-coral me-1"></i>
                <?= tr('Liked Articles') ?>: <strong id="hb-profile-liked-count"><?= (int)$activityCounts['liked_count'] ?></strong>
            </span>
            <span class="hb-activity-pill">
                <i class="fa-solid fa-bookmark text-coral me-1"></i>
                <?= tr('Saved Articles') ?>: <strong id="hb-profile-saved-count"><?= (int)$activityCounts['saved_count'] ?></strong>
            </span>
            <?php if ($canAuthorArticles): ?>
                <span class="hb-activity-pill">
                    <i class="fa-solid fa-pen-nib text-coral me-1"></i>
                    <?= tr('My Articles') ?>: <strong id="hb-profile-articles-count"><?= $myArticlesTotal ?></strong>
                </span>
            <?php endif; ?>
        </div>
    </div>

    <!-- Tabs -->
    <div class="hb-activity-tabs mb-4" role="tablist" aria-label="<?= htmlspecialchars(tr('Blog Activity Tabs'), ENT_QUOTES, 'UTF-8') ?>">
        <button type="button"
                class="hb-activity-tab<?= $activeActivityTab === 'liked' ? ' is-active' : '' ?>"
                id="hbTabLikedBtn" role="tab"
                aria-selected="<?= $activeActivityTab === 'liked' ? 'true' : 'false' ?>"
                aria-controls="hbTabLikedPanel" data-activity-tab="liked">
            <i class="fa-solid fa-heart me-1"></i>
            <?= tr('Liked Articles') ?>
            <span class="hb-tab-count" id="hb-tab-liked-badge"><?= (int)$activityCounts['liked_count'] ?></span>
        </button>
        <button type="button"
                class="hb-activity-tab<?= $activeActivityTab === 'saved' ? ' is-active' : '' ?>"
                id="hbTabSavedBtn" role="tab"
                aria-selected="<?= $activeActivityTab === 'saved' ? 'true' : 'false' ?>"
                aria-controls="hbTabSavedPanel" data-activity-tab="saved">
            <i class="fa-solid fa-bookmark me-1"></i>
            <?= tr('Saved Articles') ?>
            <span class="hb-tab-count" id="hb-tab-saved-badge"><?= (int)$activityCounts['saved_count'] ?></span>
        </button>
        <?php if ($canAuthorArticles): ?>
            <button type="button"
                    class="hb-activity-tab<?= $activeActivityTab === 'articles' ? ' is-active' : '' ?>"
                    id="hbTabArticlesBtn" role="tab"
                    aria-selected="<?= $activeActivityTab === 'articles' ? 'true' : 'false' ?>"
                    aria-controls="hbTabArticlesPanel" data-activity-tab="articles">
                <i class="fa-solid fa-pen-nib me-1"></i>
                <?= tr('My Articles') ?>
                <span class="hb-tab-count" id="hb-tab-articles-badge"><?= $myArticlesTotal ?></span>
            </button>
        <?php endif; ?>
    </div>

    <!-- Liked Articles Tab Panel -->
    <div id="hbTabLikedPanel" role="tabpanel" aria-labelledby="hbTabLikedBtn" data-activity-panel="liked"<?= $activeActivityTab === 'liked' ? '' : ' hidden' ?>>
        <div class="row g-3" id="hbLikedGrid"<?= empty($likedActivity) ? ' hidden' : '' ?>>
            <?php foreach ($likedActivity as $item): ?>
                <?php
                /** @var Article $art */
                $art     = $item['article'];
                $actedAt = $item['acted_at'] ? date('M d, Y', strtotime($item['acted_at'])) : '';
                ?>
                <div class="col-md-6" data-activity-card="liked" data-article-id="<?= $art->getId() ?>">
                    <article class="hb-activity-card h-100 d-flex flex-column">
                        <a href="index.php?action=<?= $articleDetailsAction ?>&id=<?= $art->getId() ?><?= $articleReturnSuffix ?>" class="hb-activity-thumb d-block position-relative">
                            <img src="<?= htmlspecialchars($art->getCoverImageUrl(), ENT_QUOTES, 'UTF-8') ?>"
                                 alt="<?= htmlspecialchars(tr_content($art->getCoverAlt() ?: $art->getTitle(), false), ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                            <?php if ($art->getCategoryName()): ?>
                                <span class="hb-cat-pill hb-activity-cat" data-hb-cat-color="<?= htmlspecialchars($art->getCategoryColor() ?: '#E8405E', ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars(tr_content($art->getCategoryName(), false), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            <?php endif; ?>
                        </a>
                        <div class="p-3 d-flex flex-column flex-grow-1">
                            <h3 class="h6 mb-2">
                                <a href="index.php?action=<?= $articleDetailsAction ?>&id=<?= $art->getId() ?><?= $articleReturnSuffix ?>" class="text-white text-decoration-none">
                                    <?= htmlspecialchars(tr_content($art->getTitle()), ENT_QUOTES, 'UTF-8') ?>
                                </a>
                            </h3>
                            <div class="small text-silver d-flex flex-wrap align-items-center gap-2 mb-2">
                                <span><i class="fa-solid fa-user-pen text-coral me-1"></i><?= htmlspecialchars(tr_name($art->getAuthorName()), ENT_QUOTES, 'UTF-8') ?></span>
                                <?php if ($art->getAuthorRole() === 'coach'): ?>
                                    <span class="hb-badge hb-badge-coach"><?= tr('Coach') ?></span>
                                <?php elseif ($art->getAuthorRole() === 'admin'): ?>
                                    <span class="hb-badge hb-badge-admin"><?= tr('Admin') ?></span>
                                <?php endif; ?>
                                <span>· <i class="fa-regular fa-clock me-1"></i><?= $art->getReadingTimeMin() ?> <?= tr('min read') ?></span>
                            </div>
                            <?php if ($actedAt !== ''): ?>
                                <div class="small text-muted-hb mb-3">
                                    <i class="fa-solid fa-heart text-coral me-1"></i><?= tr('Liked on') ?> <?= htmlspecialchars($actedAt, ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            <?php endif; ?>
                            <div class="mt-auto d-flex flex-wrap gap-2">
                                <a href="index.php?action=<?= $articleDetailsAction ?>&id=<?= $art->getId() ?><?= $articleReturnSuffix ?>" class="btn btn-hb-primary btn-sm flex-grow-1">
                                    <i class="fa-solid fa-arrow-right me-1"></i><?= tr('Read Article') ?>
                                </a>
                                <button type="button" class="btn btn-hb-outline btn-sm"
                                        data-profile-activity-remove="like"
                                        data-article-id="<?= $art->getId() ?>"
                                        data-csrf="<?= htmlspecialchars($blogCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <i class="fa-solid fa-heart-crack me-1"></i><?= tr('Unlike') ?>
                                </button>
                            </div>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="hb-empty-state py-4" id="hbLikedEmpty"<?= empty($likedActivity) ? '' : ' hidden' ?>>
            <i class="fa-regular fa-heart"></i>
            <h3 class="h5 mt-2"><?= tr("You haven't liked any articles yet.") ?></h3>
            <p class="small text-silver mb-3"><?= tr('Tap the heart icon on articles you enjoy to build your personal favorites list.') ?></p>
            <a href="index.php?action=articles" class="btn btn-hb-primary btn-sm">
                <i class="fa-solid fa-compass me-1"></i><?= tr('Explore Articles') ?>
            </a>
        </div>
    </div>

    <!-- Saved Articles Tab Panel -->
    <div id="hbTabSavedPanel" role="tabpanel" aria-labelledby="hbTabSavedBtn" data-activity-panel="saved"<?= $activeActivityTab === 'saved' ? '' : ' hidden' ?>>
        <div class="row g-3" id="hbSavedGrid"<?= empty($savedActivity) ? ' hidden' : '' ?>>
            <?php foreach ($savedActivity as $item): ?>
                <?php
                /** @var Article $art */
                $art     = $item['article'];
                $actedAt = $item['acted_at'] ? date('M d, Y', strtotime($item['acted_at'])) : '';
                ?>
                <div class="col-md-6" data-activity-card="saved" data-article-id="<?= $art->getId() ?>">
                    <article class="hb-activity-card h-100 d-flex flex-column">
                        <a href="index.php?action=<?= $articleDetailsAction ?>&id=<?= $art->getId() ?><?= $articleReturnSuffix ?>" class="hb-activity-thumb d-block position-relative">
                            <img src="<?= htmlspecialchars($art->getCoverImageUrl(), ENT_QUOTES, 'UTF-8') ?>"
                                 alt="<?= htmlspecialchars(tr_content($art->getCoverAlt() ?: $art->getTitle(), false), ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                            <?php if ($art->getCategoryName()): ?>
                                <span class="hb-cat-pill hb-activity-cat" data-hb-cat-color="<?= htmlspecialchars($art->getCategoryColor() ?: '#E8405E', ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars(tr_content($art->getCategoryName(), false), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            <?php endif; ?>
                        </a>
                        <div class="p-3 d-flex flex-column flex-grow-1">
                            <h3 class="h6 mb-2">
                                <a href="index.php?action=<?= $articleDetailsAction ?>&id=<?= $art->getId() ?><?= $articleReturnSuffix ?>" class="text-white text-decoration-none">
                                    <?= htmlspecialchars(tr_content($art->getTitle()), ENT_QUOTES, 'UTF-8') ?>
                                </a>
                            </h3>
                            <div class="small text-silver d-flex flex-wrap align-items-center gap-2 mb-2">
                                <span><i class="fa-solid fa-user-pen text-coral me-1"></i><?= htmlspecialchars(tr_name($art->getAuthorName()), ENT_QUOTES, 'UTF-8') ?></span>
                                <?php if ($art->getAuthorRole() === 'coach'): ?>
                                    <span class="hb-badge hb-badge-coach"><?= tr('Coach') ?></span>
                                <?php elseif ($art->getAuthorRole() === 'admin'): ?>
                                    <span class="hb-badge hb-badge-admin"><?= tr('Admin') ?></span>
                                <?php endif; ?>
                                <span>· <i class="fa-regular fa-clock me-1"></i><?= $art->getReadingTimeMin() ?> <?= tr('min read') ?></span>
                            </div>
                            <?php if ($actedAt !== ''): ?>
                                <div class="small text-muted-hb mb-3">
                                    <i class="fa-solid fa-bookmark text-coral me-1"></i><?= tr('Saved on') ?> <?= htmlspecialchars($actedAt, ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            <?php endif; ?>
                            <div class="mt-auto d-flex flex-wrap gap-2">
                                <a href="index.php?action=<?= $articleDetailsAction ?>&id=<?= $art->getId() ?><?= $articleReturnSuffix ?>" class="btn btn-hb-primary btn-sm flex-grow-1">
                                    <i class="fa-solid fa-arrow-right me-1"></i><?= tr('Read Article') ?>
                                </a>
                                <button type="button" class="btn btn-hb-outline btn-sm"
                                        data-profile-activity-remove="bookmark"
                                        data-article-id="<?= $art->getId() ?>"
                                        data-csrf="<?= htmlspecialchars($blogCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <i class="fa-solid fa-bookmark me-1"></i><?= tr('Remove from Saved') ?>
                                </button>
                            </div>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="hb-empty-state py-4" id="hbSavedEmpty"<?= empty($savedActivity) ? '' : ' hidden' ?>>
            <i class="fa-regular fa-bookmark"></i>
            <h3 class="h5 mt-2"><?= tr("You haven't saved any articles yet.") ?></h3>
            <p class="small text-silver mb-3"><?= tr('Bookmark training guides and nutrition articles in the Blog to read them anytime.') ?></p>
            <a href="index.php?action=articles" class="btn btn-hb-primary btn-sm">
                <i class="fa-solid fa-compass me-1"></i><?= tr('Explore Articles') ?>
            </a>
        </div>
    </div>

    <?php if ($canAuthorArticles): ?>
    <!-- My Articles Tab Panel (Coach & Administrator Only) -->
    <div id="hbTabArticlesPanel" role="tabpanel" aria-labelledby="hbTabArticlesBtn" data-activity-panel="articles"<?= $activeActivityTab === 'articles' ? '' : ' hidden' ?>>
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div class="d-flex flex-wrap gap-1" role="group" aria-label="<?= htmlspecialchars(tr('Filter My Articles by Status'), ENT_QUOTES, 'UTF-8') ?>">
                <?php
                $statusTabs = [
                    ''          => tr('All'),
                    'published' => tr('Published'),
                    'draft'     => tr('Drafts'),
                    'scheduled' => tr('Scheduled'),
                ];
                foreach ($statusTabs as $stKey => $stLabel):
                    $isStActive = $myStatusFilter === $stKey;
                ?>
                    <a href="<?= htmlspecialchars($buildMyArticlesUrl(['my_status' => $stKey, 'my_p' => null]), ENT_QUOTES, 'UTF-8') ?>"
                       class="btn btn-sm <?= $isStActive ? 'btn-hb-primary' : 'btn-hb-outline' ?>">
                        <?= htmlspecialchars($stLabel, ENT_QUOTES, 'UTF-8') ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <form method="GET" action="index.php#hbProfileBlogActivity" class="d-inline-flex align-items-center gap-2">
                    <input type="hidden" name="action" value="<?= htmlspecialchars($profileAction, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="tab" value="articles">
                    <?php if ($myStatusFilter !== ''): ?>
                        <input type="hidden" name="my_status" value="<?= htmlspecialchars($myStatusFilter, ENT_QUOTES, 'UTF-8') ?>">
                    <?php endif; ?>
                    <select id="hbMyArticlesSort" name="my_sort" class="form-select form-select-sm hb-input hb-w-auto" data-auto-submit="1">
                        <option value="recently_updated" <?= $mySort === 'recently_updated' ? 'selected' : '' ?>><?= tr('Most recently updated') ?></option>
                        <option value="newest" <?= $mySort === 'newest' ? 'selected' : '' ?>><?= tr('Newest') ?></option>
                        <option value="most_viewed" <?= $mySort === 'most_viewed' ? 'selected' : '' ?>><?= tr('Most viewed') ?></option>
                        <option value="most_liked" <?= $mySort === 'most_liked' ? 'selected' : '' ?>><?= tr('Most liked') ?></option>
                    </select>
                </form>
                <a href="index.php?action=create_article&return_to=<?= htmlspecialchars($returnParam, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-hb-primary btn-sm">
                    <i class="fa-solid fa-plus me-1"></i><?= tr('New Article') ?>
                </a>
            </div>
        </div>

        <?php if ($myArticlesTotal === 0): ?>
            <div class="hb-empty-state py-4" id="hbMyArticlesEmpty">
                <i class="fa-solid fa-pen-nib"></i>
                <h3 class="h5 mt-2"><?= tr("You haven't created any articles yet.") ?></h3>
                <p class="small text-silver mb-3"><?= tr('Share your training insights, nutrition guides, and fitness expertise with the HB FITNESS community.') ?></p>
                <a href="index.php?action=create_article&return_to=<?= htmlspecialchars($returnParam, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-hb-primary btn-sm">
                    <i class="fa-solid fa-pen-nib me-1"></i><?= tr('Create Your First Article') ?>
                </a>
            </div>
        <?php elseif (empty($myArticles)): ?>
            <div class="hb-empty-state py-4">
                <i class="fa-solid fa-filter-circle-xmark"></i>
                <h3 class="h5 mt-2"><?= tr('No articles match this status filter.') ?></h3>
                <a href="<?= htmlspecialchars($buildMyArticlesUrl(['my_status' => '', 'my_p' => null]), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-hb-outline btn-sm mt-2">
                    <?= tr('Show All My Articles') ?>
                </a>
            </div>
        <?php else: ?>
            <div class="row g-3" id="hbMyArticlesGrid">
                <?php foreach ($myArticles as $art): ?>
                    <?php
                    /** @var Article $art */
                    $isPublic   = $art->isPubliclyVisible();
                    $primaryUrl = $isPublic
                        ? 'index.php?action=' . $articleDetailsAction . '&id=' . $art->getId() . $articleReturnSuffix
                        : 'index.php?action=' . $articlePreviewAction . '&id=' . $art->getId() . $articleReturnSuffix;
                    $pubDate    = $art->getPublishedAt() ? date('M d, Y', strtotime($art->getPublishedAt())) : '';
                    $updDate    = $art->getUpdatedAt() ? date('M d, Y', strtotime($art->getUpdatedAt())) : '';
                    $schedDate  = $art->getScheduledAt() ? date('M d, Y H:i', strtotime($art->getScheduledAt())) : '';
                    ?>
                    <div class="col-md-6" data-my-article-id="<?= $art->getId() ?>">
                        <article class="hb-activity-card h-100 d-flex flex-column">
                            <a href="<?= htmlspecialchars($primaryUrl, ENT_QUOTES, 'UTF-8') ?>" class="hb-activity-thumb d-block position-relative">
                                <img src="<?= htmlspecialchars($art->getCoverImageUrl(), ENT_QUOTES, 'UTF-8') ?>"
                                     alt="<?= htmlspecialchars(tr_content($art->getCoverAlt() ?: $art->getTitle(), false), ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                                <?php if ($art->getCategoryName()): ?>
                                    <span class="hb-cat-pill hb-activity-cat" data-hb-cat-color="<?= htmlspecialchars($art->getCategoryColor() ?: '#E8405E', ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars(tr_content($art->getCategoryName(), false), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                <?php endif; ?>
                                <span class="hb-status-badge hb-status-<?= htmlspecialchars($art->getStatus(), ENT_QUOTES, 'UTF-8') ?> position-absolute hb-pos-tr-badge">
                                    <?= htmlspecialchars(tr(ucfirst($art->getStatus())), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </a>
                            <div class="p-3 d-flex flex-column flex-grow-1">
                                <h3 class="h6 mb-2">
                                    <a href="<?= htmlspecialchars($primaryUrl, ENT_QUOTES, 'UTF-8') ?>" class="text-white text-decoration-none">
                                        <?= htmlspecialchars(tr_content($art->getTitle()), ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                </h3>
                                <div class="small text-muted-hb d-flex flex-column gap-1 mb-2">
                                    <?php if ($pubDate !== ''): ?>
                                        <span><i class="fa-regular fa-calendar me-1"></i><?= $art->getStatus() === 'published' ? tr('Published') : tr('Created') ?>: <?= htmlspecialchars($pubDate, ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                    <?php if ($updDate !== ''): ?>
                                        <span><i class="fa-solid fa-clock-rotate-left me-1"></i><?= tr('Updated') ?>: <?= htmlspecialchars($updDate, ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                    <?php if ($art->getStatus() === 'scheduled' && $schedDate !== ''): ?>
                                        <span class="text-info"><i class="fa-regular fa-clock me-1"></i><?= tr('Scheduled') ?>: <?= htmlspecialchars($schedDate, ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="small text-silver d-flex flex-wrap align-items-center gap-3 mb-3">
                                    <span><i class="fa-regular fa-clock me-1"></i><?= $art->getReadingTimeMin() ?> <?= tr('min') ?></span>
                                    <span><i class="fa-regular fa-eye me-1"></i><?= $art->getViewsCount() ?></span>
                                    <span><i class="fa-regular fa-heart text-coral me-1"></i><?= $art->getLikesCount() ?></span>
                                    <span><i class="fa-regular fa-comments me-1"></i><?= $art->getCommentsCount() ?></span>
                                </div>
                                <div class="mt-auto d-flex flex-wrap gap-2">
                                    <?php if ($isPublic): ?>
                                        <a href="index.php?action=<?= $articleDetailsAction ?>&id=<?= $art->getId() ?><?= $articleReturnSuffix ?>" class="btn btn-hb-primary btn-sm flex-grow-1">
                                            <i class="fa-solid fa-arrow-right me-1"></i><?= tr('View Article') ?>
                                        </a>
                                    <?php else: ?>
                                        <a href="index.php?action=<?= $articlePreviewAction ?>&id=<?= $art->getId() ?><?= $articleReturnSuffix ?>" class="btn btn-hb-primary btn-sm flex-grow-1">
                                            <i class="fa-regular fa-eye me-1"></i><?= tr('Preview Article') ?>
                                        </a>
                                    <?php endif; ?>
                                    <a href="index.php?action=update_article&id=<?= $art->getId() ?>&return_to=<?= htmlspecialchars($returnParam, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-hb-outline btn-sm">
                                        <i class="fa-solid fa-pen me-1"></i><?= tr('Edit Article') ?>
                                    </a>
                                </div>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if (($myArticlesResult['total_pages'] ?? 1) > 1): ?>
                <nav class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top hb-border-base-imp">
                    <span class="small text-muted-hb">
                        <?= tr('Page') ?> <?= (int)$myArticlesResult['page'] ?> / <?= (int)$myArticlesResult['total_pages'] ?>
                    </span>
                    <div class="d-flex gap-1">
                        <?php for ($pg = 1; $pg <= (int)$myArticlesResult['total_pages']; $pg++): ?>
                            <a href="<?= htmlspecialchars($buildMyArticlesUrl(['my_p' => $pg]), ENT_QUOTES, 'UTF-8') ?>"
                               class="btn btn-sm <?= $pg === (int)$myArticlesResult['page'] ? 'btn-hb-primary' : 'btn-hb-outline' ?>">
                                <?= $pg ?>
                            </a>
                        <?php endfor; ?>
                    </div>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</section>
