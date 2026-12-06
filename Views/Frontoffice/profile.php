<?php
/**
 * Views/Frontoffice/profile.php
 * Unified Authenticated User Profile & Inline Editor (Admin / Coach / User)
 * Expects: $currentUser (User), $errors (array), $old (array), $csrfToken (string), $isEditing (bool)
 */
$errors    = $errors ?? [];
$isEditing = !empty($isEditing);
$old       = $old ?? [
    'full_name' => $currentUser->getFullName(),
    'email'     => $currentUser->getEmail(),
    'phone'     => $currentUser->getPhone() ?? '',
];
$csrfToken         = $csrfToken ?? '';
$blogCsrfToken     = $blogCsrfToken ?? $csrfToken;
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

$buildMyArticlesUrl = static function (array $overrides = []) use ($myStatusFilter, $mySort): string {
    $params = ['action' => 'profile', 'tab' => 'articles'];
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

$savedFullName = $currentUser->getFullName();
$savedEmail    = $currentUser->getEmail();
$savedPhone    = $currentUser->getPhone() ?? '';

ob_start();
?>
<style>
    .hb-profile-panel {
        transition: opacity 0.2s ease, transform 0.2s ease;
    }
    .hb-profile-panel.hb-panel-hidden {
        display: none;
    }
</style>

<div class="container py-4">
    <div class="hb-card mx-auto" style="max-width:780px;">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 pb-4 mb-4" style="border-bottom:1px solid var(--hb-border);">
            <div class="d-flex align-items-center gap-3">
                <div class="hb-avatar hb-avatar-lg"><?= htmlspecialchars($currentUser->getInitials(), ENT_QUOTES, 'UTF-8') ?></div>
                <div>
                    <div class="eyebrow mb-1">Personal Profile</div>
                    <h1 class="h2 profile-user-name mb-1"><?= htmlspecialchars($savedFullName, ENT_QUOTES, 'UTF-8') ?></h1>
                    <div class="d-flex gap-2 flex-wrap">
                        <span class="hb-badge hb-badge-<?= htmlspecialchars($currentUser->getRoleName(), ENT_QUOTES, 'UTF-8') ?>">
                            Role: <?= htmlspecialchars($currentUser->getRoleName(), ENT_QUOTES, 'UTF-8') ?>
                        </span>
                        <span class="hb-badge hb-badge-<?= htmlspecialchars($currentUser->getStatusName(), ENT_QUOTES, 'UTF-8') ?>">
                            Status: <?= htmlspecialchars($currentUser->getStatusName(), ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>
                </div>
            </div>
            <button type="button" id="hbEditProfileBtn"
                    class="btn btn-hb-primary<?= $isEditing ? ' d-none' : '' ?>">
                <i class="fa-solid fa-user-pen me-1"></i> Edit Profile
            </button>
        </div>

        <!-- Profile Information Display Mode -->
        <div id="hbProfileDisplay" class="hb-profile-panel<?= $isEditing ? ' hb-panel-hidden' : '' ?>">
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="p-3 rounded-3" style="background:#0D0D10;border:1px solid var(--hb-border);">
                        <div class="eyebrow mb-1">Email Address</div>
                        <div class="fw-bold"><?= htmlspecialchars($savedEmail, ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="p-3 rounded-3" style="background:#0D0D10;border:1px solid var(--hb-border);">
                        <div class="eyebrow mb-1">Phone Number</div>
                        <div class="fw-bold"><?= htmlspecialchars($savedPhone !== '' ? $savedPhone : 'Not provided', ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="p-3 rounded-3" style="background:#0D0D10;border:1px solid var(--hb-border);">
                        <div class="eyebrow mb-1">Created At</div>
                        <div class="fw-bold"><?= htmlspecialchars($currentUser->getCreatedAt(), ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="p-3 rounded-3" style="background:#0D0D10;border:1px solid var(--hb-border);">
                        <div class="eyebrow mb-1">Last Updated</div>
                        <div class="fw-bold"><?= htmlspecialchars($currentUser->getUpdatedAt(), ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Inline Profile Edit Mode -->
        <div id="hbProfileEditWrap" class="hb-profile-panel<?= $isEditing ? '' : ' hb-panel-hidden' ?>">
            <?php if (!empty($errors)): ?>
                <div class="hb-alert hb-alert-error mb-3">
                    <i class="fa-solid fa-triangle-exclamation mt-1"></i>
                    <div>
                        <?php foreach ($errors as $err): ?>
                            <div><?= htmlspecialchars((string)$err, ENT_QUOTES, 'UTF-8') ?></div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST" action="index.php?action=profile" id="hbInlineProfileForm" data-validate="true" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                <div class="mb-3">
                    <label for="full_name" class="hb-label">Full Name</label>
                    <input type="text" id="full_name" name="full_name" class="form-control hb-input"
                           data-saved-value="<?= htmlspecialchars($savedFullName, ENT_QUOTES, 'UTF-8') ?>"
                           value="<?= htmlspecialchars((string)($old['full_name'] ?? $savedFullName), ENT_QUOTES, 'UTF-8') ?>" required>
                    <div class="field-error"></div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="email" class="hb-label">Email Address</label>
                        <input type="email" id="email" name="email" class="form-control hb-input"
                               data-saved-value="<?= htmlspecialchars($savedEmail, ENT_QUOTES, 'UTF-8') ?>"
                               value="<?= htmlspecialchars((string)($old['email'] ?? $savedEmail), ENT_QUOTES, 'UTF-8') ?>" required>
                        <div class="field-error"></div>
                    </div>
                    <div class="col-md-6">
                        <label for="phone" class="hb-label">Phone Number</label>
                        <input type="text" id="phone" name="phone" class="form-control hb-input"
                               placeholder="+216 55 000 000"
                               data-saved-value="<?= htmlspecialchars($savedPhone, ENT_QUOTES, 'UTF-8') ?>"
                               value="<?= htmlspecialchars((string)($old['phone'] ?? $savedPhone), ENT_QUOTES, 'UTF-8') ?>">
                        <div class="field-error"></div>
                    </div>
                </div>

                <hr class="my-4" style="border-color:var(--hb-border);">
                <div class="eyebrow mb-3">Change Password (Optional)</div>

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label for="new_password" class="hb-label">New Password</label>
                        <input type="password" id="new_password" name="new_password" class="form-control hb-input"
                               placeholder="Leave blank to keep current" autocomplete="new-password">
                        <div class="field-error"></div>
                    </div>
                    <div class="col-md-6">
                        <label for="new_password_confirm" class="hb-label">Confirm New Password</label>
                        <input type="password" id="new_password_confirm" name="new_password_confirm" class="form-control hb-input"
                               placeholder="Repeat new password" autocomplete="new-password">
                        <div class="field-error"></div>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <button type="button" id="hbCancelEditBtn" class="btn btn-hb-dark">Cancel</button>
                    <button type="submit" class="btn btn-hb-primary">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>

        <div class="d-flex justify-content-between align-items-center mt-4 pt-3" style="border-top:1px solid var(--hb-border);">
            <?php if ($currentUser->getRoleName() === 'admin'): ?>
                <a href="index.php?action=admin_dashboard" class="btn btn-hb-dark">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Dashboard
                </a>
            <?php else: ?>
                <a href="index.php?action=home" class="btn btn-hb-dark">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Home
                </a>
            <?php endif; ?>
            <a href="index.php?action=logout" class="btn btn-hb-outline">
                <i class="fa-solid fa-right-from-bracket me-1"></i> Logout
            </a>
        </div>
    </div>

    <!-- My Blog Activity Section -->
    <section class="hb-card mx-auto mt-4" style="max-width:960px;" id="hbProfileBlogActivity" aria-labelledby="hbBlogActivityHeading">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 pb-3 mb-3" style="border-bottom:1px solid var(--hb-border);">
            <div>
                <div class="eyebrow mb-1">Personal Reading &amp; Engagement</div>
                <h2 class="h4 mb-0" id="hbBlogActivityHeading">
                    <i class="fa-solid fa-book-open-reader text-coral me-2"></i>My Blog Activity
                </h2>
            </div>
            <div class="hb-activity-summary d-flex flex-wrap gap-2">
                <span class="hb-activity-pill">
                    <i class="fa-solid fa-heart text-coral me-1"></i>
                    Liked Articles: <strong id="hb-profile-liked-count"><?= (int)$activityCounts['liked_count'] ?></strong>
                </span>
                <span class="hb-activity-pill">
                    <i class="fa-solid fa-bookmark text-coral me-1"></i>
                    Saved Articles: <strong id="hb-profile-saved-count"><?= (int)$activityCounts['saved_count'] ?></strong>
                </span>
                <?php if ($canAuthorArticles): ?>
                    <span class="hb-activity-pill">
                        <i class="fa-solid fa-pen-nib text-coral me-1"></i>
                        My Articles: <strong id="hb-profile-articles-count"><?= $myArticlesTotal ?></strong>
                    </span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Tabs -->
        <div class="hb-activity-tabs mb-4" role="tablist" aria-label="Blog Activity Tabs">
            <button type="button"
                    class="hb-activity-tab<?= $activeActivityTab === 'liked' ? ' is-active' : '' ?>"
                    id="hbTabLikedBtn"
                    role="tab"
                    aria-selected="<?= $activeActivityTab === 'liked' ? 'true' : 'false' ?>"
                    aria-controls="hbTabLikedPanel"
                    data-activity-tab="liked">
                <i class="fa-solid fa-heart me-1"></i>
                Liked Articles
                <span class="hb-tab-count" id="hb-tab-liked-badge"><?= (int)$activityCounts['liked_count'] ?></span>
            </button>
            <button type="button"
                    class="hb-activity-tab<?= $activeActivityTab === 'saved' ? ' is-active' : '' ?>"
                    id="hbTabSavedBtn"
                    role="tab"
                    aria-selected="<?= $activeActivityTab === 'saved' ? 'true' : 'false' ?>"
                    aria-controls="hbTabSavedPanel"
                    data-activity-tab="saved">
                <i class="fa-solid fa-bookmark me-1"></i>
                Saved Articles
                <span class="hb-tab-count" id="hb-tab-saved-badge"><?= (int)$activityCounts['saved_count'] ?></span>
            </button>
            <?php if ($canAuthorArticles): ?>
                <button type="button"
                        class="hb-activity-tab<?= $activeActivityTab === 'articles' ? ' is-active' : '' ?>"
                        id="hbTabArticlesBtn"
                        role="tab"
                        aria-selected="<?= $activeActivityTab === 'articles' ? 'true' : 'false' ?>"
                        aria-controls="hbTabArticlesPanel"
                        data-activity-tab="articles">
                    <i class="fa-solid fa-pen-nib me-1"></i>
                    My Articles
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
                            <a href="index.php?action=article_details&id=<?= $art->getId() ?>" class="hb-activity-thumb d-block position-relative">
                                <img src="<?= htmlspecialchars($art->getCoverImageUrl(), ENT_QUOTES, 'UTF-8') ?>"
                                     alt="<?= htmlspecialchars($art->getCoverAlt() ?: $art->getTitle(), ENT_QUOTES, 'UTF-8') ?>"
                                     loading="lazy">
                                <?php if ($art->getCategoryName()): ?>
                                    <span class="hb-cat-pill hb-activity-cat" style="--cat-color:<?= htmlspecialchars($art->getCategoryColor() ?: '#E8405E', ENT_QUOTES, 'UTF-8') ?>;">
                                        <?= htmlspecialchars($art->getCategoryName(), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                <?php endif; ?>
                            </a>
                            <div class="p-3 d-flex flex-column flex-grow-1">
                                <h3 class="h6 mb-2">
                                    <a href="index.php?action=article_details&id=<?= $art->getId() ?>" class="text-white text-decoration-none">
                                        <?= htmlspecialchars($art->getTitle(), ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                </h3>
                                <div class="small text-silver d-flex flex-wrap align-items-center gap-2 mb-2">
                                    <span>
                                        <i class="fa-solid fa-user-pen text-coral me-1"></i>
                                        <?= htmlspecialchars($art->getAuthorName(), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                    <?php if ($art->getAuthorRole() === 'coach'): ?>
                                        <span class="hb-badge hb-badge-coach">Coach</span>
                                    <?php endif; ?>
                                    <span>· <i class="fa-regular fa-clock me-1"></i><?= $art->getReadingTimeMin() ?> min read</span>
                                </div>
                                <?php if ($actedAt !== ''): ?>
                                    <div class="small text-muted-hb mb-3">
                                        <i class="fa-solid fa-heart text-coral me-1"></i>Liked on <?= htmlspecialchars($actedAt, ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                <?php endif; ?>
                                <div class="mt-auto d-flex flex-wrap gap-2">
                                    <a href="index.php?action=article_details&id=<?= $art->getId() ?>" class="btn btn-hb-primary btn-sm flex-grow-1">
                                        <i class="fa-solid fa-arrow-right me-1"></i>Read Article
                                    </a>
                                    <button type="button"
                                            class="btn btn-hb-outline btn-sm"
                                            data-profile-activity-remove="like"
                                            data-article-id="<?= $art->getId() ?>"
                                            data-csrf="<?= htmlspecialchars($blogCsrfToken, ENT_QUOTES, 'UTF-8') ?>"
                                            aria-label="Unlike <?= htmlspecialchars($art->getTitle(), ENT_QUOTES, 'UTF-8') ?>">
                                        <i class="fa-solid fa-heart-crack me-1"></i>Unlike
                                    </button>
                                </div>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="hb-empty-state py-4" id="hbLikedEmpty"<?= empty($likedActivity) ? '' : ' hidden' ?>>
                <i class="fa-regular fa-heart"></i>
                <h3 class="h5 mt-2">You haven't liked any articles yet.</h3>
                <p class="small text-silver mb-3">Tap the heart icon on articles you enjoy to build your personal favorites list.</p>
                <a href="index.php?action=articles" class="btn btn-hb-primary btn-sm">
                    <i class="fa-solid fa-compass me-1"></i>Explore Articles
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
                            <a href="index.php?action=article_details&id=<?= $art->getId() ?>" class="hb-activity-thumb d-block position-relative">
                                <img src="<?= htmlspecialchars($art->getCoverImageUrl(), ENT_QUOTES, 'UTF-8') ?>"
                                     alt="<?= htmlspecialchars($art->getCoverAlt() ?: $art->getTitle(), ENT_QUOTES, 'UTF-8') ?>"
                                     loading="lazy">
                                <?php if ($art->getCategoryName()): ?>
                                    <span class="hb-cat-pill hb-activity-cat" style="--cat-color:<?= htmlspecialchars($art->getCategoryColor() ?: '#E8405E', ENT_QUOTES, 'UTF-8') ?>;">
                                        <?= htmlspecialchars($art->getCategoryName(), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                <?php endif; ?>
                            </a>
                            <div class="p-3 d-flex flex-column flex-grow-1">
                                <h3 class="h6 mb-2">
                                    <a href="index.php?action=article_details&id=<?= $art->getId() ?>" class="text-white text-decoration-none">
                                        <?= htmlspecialchars($art->getTitle(), ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                </h3>
                                <div class="small text-silver d-flex flex-wrap align-items-center gap-2 mb-2">
                                    <span>
                                        <i class="fa-solid fa-user-pen text-coral me-1"></i>
                                        <?= htmlspecialchars($art->getAuthorName(), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                    <?php if ($art->getAuthorRole() === 'coach'): ?>
                                        <span class="hb-badge hb-badge-coach">Coach</span>
                                    <?php endif; ?>
                                    <span>· <i class="fa-regular fa-clock me-1"></i><?= $art->getReadingTimeMin() ?> min read</span>
                                </div>
                                <?php if ($actedAt !== ''): ?>
                                    <div class="small text-muted-hb mb-3">
                                        <i class="fa-solid fa-bookmark text-coral me-1"></i>Saved on <?= htmlspecialchars($actedAt, ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                <?php endif; ?>
                                <div class="mt-auto d-flex flex-wrap gap-2">
                                    <a href="index.php?action=article_details&id=<?= $art->getId() ?>" class="btn btn-hb-primary btn-sm flex-grow-1">
                                        <i class="fa-solid fa-arrow-right me-1"></i>Read Article
                                    </a>
                                    <button type="button"
                                            class="btn btn-hb-outline btn-sm"
                                            data-profile-activity-remove="bookmark"
                                            data-article-id="<?= $art->getId() ?>"
                                            data-csrf="<?= htmlspecialchars($blogCsrfToken, ENT_QUOTES, 'UTF-8') ?>"
                                            aria-label="Remove <?= htmlspecialchars($art->getTitle(), ENT_QUOTES, 'UTF-8') ?> from Saved">
                                        <i class="fa-solid fa-bookmark me-1"></i>Remove from Saved
                                    </button>
                                </div>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="hb-empty-state py-4" id="hbSavedEmpty"<?= empty($savedActivity) ? '' : ' hidden' ?>>
                <i class="fa-regular fa-bookmark"></i>
                <h3 class="h5 mt-2">You haven't saved any articles yet.</h3>
                <p class="small text-silver mb-3">Bookmark training guides and nutrition articles in the Blog to read them anytime.</p>
                <a href="index.php?action=articles" class="btn btn-hb-primary btn-sm">
                    <i class="fa-solid fa-compass me-1"></i>Explore Articles
                </a>
            </div>
        </div>

        <?php if ($canAuthorArticles): ?>
        <!-- My Articles Tab Panel (Coach & Administrator Only) -->
        <div id="hbTabArticlesPanel" role="tabpanel" aria-labelledby="hbTabArticlesBtn" data-activity-panel="articles"<?= $activeActivityTab === 'articles' ? '' : ' hidden' ?>>
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div class="d-flex flex-wrap gap-1" role="group" aria-label="Filter My Articles by Status">
                    <?php
                    $statusTabs = [
                        ''          => 'All',
                        'published' => 'Published',
                        'draft'     => 'Drafts',
                        'scheduled' => 'Scheduled',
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
                        <input type="hidden" name="action" value="profile">
                        <input type="hidden" name="tab" value="articles">
                        <?php if ($myStatusFilter !== ''): ?>
                            <input type="hidden" name="my_status" value="<?= htmlspecialchars($myStatusFilter, ENT_QUOTES, 'UTF-8') ?>">
                        <?php endif; ?>
                        <label for="hbMyArticlesSort" class="visually-hidden">Sort My Articles</label>
                        <select id="hbMyArticlesSort" name="my_sort" class="form-select form-select-sm hb-input" style="width:auto;" onchange="this.form.submit()">
                            <option value="recently_updated" <?= $mySort === 'recently_updated' ? 'selected' : '' ?>>Most recently updated</option>
                            <option value="newest" <?= $mySort === 'newest' ? 'selected' : '' ?>>Newest</option>
                            <option value="most_viewed" <?= $mySort === 'most_viewed' ? 'selected' : '' ?>>Most viewed</option>
                            <option value="most_liked" <?= $mySort === 'most_liked' ? 'selected' : '' ?>>Most liked</option>
                        </select>
                    </form>
                    <a href="index.php?action=create_article&return_to=profile_articles" class="btn btn-hb-primary btn-sm">
                        <i class="fa-solid fa-plus me-1"></i>New Article
                    </a>
                </div>
            </div>

            <?php if ($myArticlesTotal === 0): ?>
                <div class="hb-empty-state py-4" id="hbMyArticlesEmpty">
                    <i class="fa-solid fa-pen-nib"></i>
                    <h3 class="h5 mt-2">You haven't created any articles yet.</h3>
                    <p class="small text-silver mb-3">Share your training insights, nutrition guides, and fitness expertise with the HB FITNESS community.</p>
                    <a href="index.php?action=create_article&return_to=profile_articles" class="btn btn-hb-primary btn-sm">
                        <i class="fa-solid fa-pen-nib me-1"></i>Create Your First Article
                    </a>
                </div>
            <?php elseif (empty($myArticles)): ?>
                <div class="hb-empty-state py-4">
                    <i class="fa-solid fa-filter-circle-xmark"></i>
                    <h3 class="h5 mt-2">No articles match this status filter.</h3>
                    <p class="small text-silver mb-3">Try switching back to All to view all of your authored articles.</p>
                    <a href="<?= htmlspecialchars($buildMyArticlesUrl(['my_status' => '', 'my_p' => null]), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-hb-outline btn-sm">
                        Show All My Articles
                    </a>
                </div>
            <?php else: ?>
                <div class="row g-3" id="hbMyArticlesGrid">
                    <?php foreach ($myArticles as $art): ?>
                        <?php
                        /** @var Article $art */
                        $isPublic   = $art->isPubliclyVisible();
                        $primaryUrl = $isPublic
                            ? 'index.php?action=article_details&id=' . $art->getId()
                            : 'index.php?action=article_preview&id=' . $art->getId();
                        $pubDate    = $art->getPublishedAt() ? date('M d, Y', strtotime($art->getPublishedAt())) : '';
                        $updDate    = $art->getUpdatedAt() ? date('M d, Y', strtotime($art->getUpdatedAt())) : '';
                        $schedDate  = $art->getScheduledAt() ? date('M d, Y H:i', strtotime($art->getScheduledAt())) : '';
                        ?>
                        <div class="col-md-6" data-my-article-id="<?= $art->getId() ?>">
                            <article class="hb-activity-card h-100 d-flex flex-column">
                                <a href="<?= htmlspecialchars($primaryUrl, ENT_QUOTES, 'UTF-8') ?>" class="hb-activity-thumb d-block position-relative">
                                    <img src="<?= htmlspecialchars($art->getCoverImageUrl(), ENT_QUOTES, 'UTF-8') ?>"
                                         alt="<?= htmlspecialchars($art->getCoverAlt() ?: $art->getTitle(), ENT_QUOTES, 'UTF-8') ?>"
                                         loading="lazy">
                                    <?php if ($art->getCategoryName()): ?>
                                        <span class="hb-cat-pill hb-activity-cat" style="--cat-color:<?= htmlspecialchars($art->getCategoryColor() ?: '#E8405E', ENT_QUOTES, 'UTF-8') ?>;">
                                            <?= htmlspecialchars($art->getCategoryName(), ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    <?php endif; ?>
                                    <span class="hb-status-badge hb-status-<?= htmlspecialchars($art->getStatus(), ENT_QUOTES, 'UTF-8') ?> position-absolute" style="top:0.65rem;right:0.65rem;">
                                        <?= htmlspecialchars(ucfirst($art->getStatus()), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </a>
                                <div class="p-3 d-flex flex-column flex-grow-1">
                                    <h3 class="h6 mb-2">
                                        <a href="<?= htmlspecialchars($primaryUrl, ENT_QUOTES, 'UTF-8') ?>" class="text-white text-decoration-none">
                                            <?= htmlspecialchars($art->getTitle(), ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                    </h3>

                                    <div class="small text-muted-hb d-flex flex-column gap-1 mb-2">
                                        <?php if ($pubDate !== ''): ?>
                                            <span><i class="fa-regular fa-calendar me-1"></i><?= $art->getStatus() === 'published' ? 'Published' : 'Created' ?>: <?= htmlspecialchars($pubDate, ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php endif; ?>
                                        <?php if ($updDate !== ''): ?>
                                            <span><i class="fa-solid fa-clock-rotate-left me-1"></i>Updated: <?= htmlspecialchars($updDate, ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php endif; ?>
                                        <?php if ($art->getStatus() === 'scheduled' && $schedDate !== ''): ?>
                                            <span class="text-info"><i class="fa-regular fa-clock me-1"></i>Scheduled: <?= htmlspecialchars($schedDate, ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php endif; ?>
                                    </div>

                                    <div class="small text-silver d-flex flex-wrap align-items-center gap-3 mb-3">
                                        <span title="Reading time"><i class="fa-regular fa-clock me-1"></i><?= $art->getReadingTimeMin() ?> min</span>
                                        <span title="Views"><i class="fa-regular fa-eye me-1"></i><?= $art->getViewsCount() ?></span>
                                        <span title="Likes"><i class="fa-regular fa-heart text-coral me-1"></i><?= $art->getLikesCount() ?></span>
                                        <span title="Comments"><i class="fa-regular fa-comments me-1"></i><?= $art->getCommentsCount() ?></span>
                                    </div>

                                    <div class="mt-auto d-flex flex-wrap gap-2">
                                        <?php if ($isPublic): ?>
                                            <a href="index.php?action=article_details&id=<?= $art->getId() ?>" class="btn btn-hb-primary btn-sm flex-grow-1">
                                                <i class="fa-solid fa-arrow-right me-1"></i>View Article
                                            </a>
                                        <?php else: ?>
                                            <a href="index.php?action=article_preview&id=<?= $art->getId() ?>" class="btn btn-hb-primary btn-sm flex-grow-1">
                                                <i class="fa-regular fa-eye me-1"></i>Preview Article
                                            </a>
                                        <?php endif; ?>
                                        <a href="index.php?action=update_article&id=<?= $art->getId() ?>&return_to=profile_articles" class="btn btn-hb-outline btn-sm">
                                            <i class="fa-solid fa-pen me-1"></i>Edit Article
                                        </a>
                                    </div>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if (($myArticlesResult['total_pages'] ?? 1) > 1): ?>
                    <nav class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top" style="border-color:var(--hb-border) !important;" aria-label="My Articles Pagination">
                        <span class="small text-muted-hb">
                            Page <?= (int)$myArticlesResult['page'] ?> of <?= (int)$myArticlesResult['total_pages'] ?>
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
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const editBtn     = document.getElementById('hbEditProfileBtn');
    const cancelBtn   = document.getElementById('hbCancelEditBtn');
    const displayPane = document.getElementById('hbProfileDisplay');
    const editPane    = document.getElementById('hbProfileEditWrap');
    const form        = document.getElementById('hbInlineProfileForm');

    if (!editBtn || !cancelBtn || !displayPane || !editPane || !form) return;

    function openEditMode() {
        displayPane.classList.add('hb-panel-hidden');
        editPane.classList.remove('hb-panel-hidden');
        editBtn.classList.add('d-none');
        const nameInput = form.querySelector('#full_name');
        if (nameInput) nameInput.focus();
    }

    function closeEditMode() {
        // Restore saved values and clear any unsaved changes / validation errors
        form.querySelectorAll('[data-saved-value]').forEach((input) => {
            input.value = input.getAttribute('data-saved-value') || '';
        });
        const pwd = form.querySelector('#new_password');
        const pwdConfirm = form.querySelector('#new_password_confirm');
        if (pwd) pwd.value = '';
        if (pwdConfirm) pwdConfirm.value = '';

        form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
        form.querySelectorAll('.field-error').forEach((el) => { el.textContent = ''; });

        const serverAlert = editPane.querySelector('.hb-alert-error');
        if (serverAlert) serverAlert.remove();

        editPane.classList.add('hb-panel-hidden');
        displayPane.classList.remove('hb-panel-hidden');
        editBtn.classList.remove('d-none');

        if (window.location.search.includes('edit=')) {
            window.history.replaceState({}, '', 'index.php?action=profile');
        }
    }

    editBtn.addEventListener('click', openEditMode);
    cancelBtn.addEventListener('click', closeEditMode);
});
</script>
<?php
$content = (string)ob_get_clean();
$title   = 'My Profile — HB FITNESS';
require __DIR__ . '/../layout.php';
