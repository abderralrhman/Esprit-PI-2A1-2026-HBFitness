<?php
/**
 * Views/Frontoffice/blog/home.php — Enhanced HB FITNESS Blog Landing Page
 * Preserves existing hero & brand identity; adds Featured Articles, Category Bar,
 * Trending Articles, Recommended for You, and Latest Articles.
 */
$title = tr('HB FITNESS — Blog & Community Articles');
$role  = $currentUser['role'] ?? null;
ob_start();
?>
<!-- Dynamic Hero Section (Preserved Baseline) -->
<section class="hb-hero">
    <div class="container">
        <div class="row align-items-center gy-5">
            <div class="col-lg-6 reveal">
                <span class="hb-eyebrow">
                    <i class="fa-solid fa-fire text-coral"></i>
                    <?= tr('HB FITNESS · TRAIN SMART. REUSE MORE.') ?>
                </span>

                <h1 class="hb-hero-title">
                    <?= tr('TRAIN SMART AND GROW') ?><br>
                    <span id="typedWord" class="typed-word"><?= tr('STRONGER') ?></span>
                </h1>

                <p class="text-silver fs-5 mb-4" style="max-width: 540px;">
                    <?= tr('Explore science-backed training articles, nutrition guides, and athlete discussions crafted by HB FITNESS Coaches and Administrators.') ?>
                </p>

                <div class="d-flex flex-wrap gap-2">
                    <a href="index.php?action=articles" class="btn btn-hb-primary">
                        <i class="fa-solid fa-newspaper me-2"></i><?= tr('Explore Articles') ?>
                    </a>

                    <?php if ($role === 'coach' || $role === 'admin'): ?>
                        <a href="index.php?action=create_article" class="btn btn-hb-outline">
                            <i class="fa-solid fa-pen-nib me-2"></i><?= tr('Publish Article') ?>
                        </a>
                        <a href="index.php?action=articles&mine=1" class="btn btn-hb-outline">
                            <i class="fa-solid fa-folder-open me-2"></i><?= tr('My Articles') ?>
                        </a>
                    <?php endif; ?>

                    <?php if ($currentUser): ?>
                        <a href="index.php?action=saved_articles" class="btn btn-hb-outline">
                            <i class="fa-solid fa-bookmark me-2"></i><?= tr('Saved') ?>
                        </a>
                        <a href="index.php?action=my_comments" class="btn btn-hb-outline">
                            <i class="fa-solid fa-comments me-2"></i><?= tr('My Comments') ?>
                        </a>
                    <?php endif; ?>

                    <?php if ($role === 'admin'): ?>
                        <a href="index.php?action=admin_blog_dashboard" class="btn btn-hb-outline">
                            <i class="fa-solid fa-gauge-high me-2"></i><?= tr('Blog Backoffice') ?>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-6 reveal">
                <div class="hb-hero-stage">
                    <div class="pulse-ring"></div>
                    <div class="pulse-ring ring-2"></div>

                    <div class="floating-chip chip-1">
                        <i class="fa-solid fa-newspaper text-coral"></i>
                        <span><strong data-count="<?= (int)($stats['total_articles'] ?? 0) ?>"><?= (int)($stats['total_articles'] ?? 0) ?></strong> <?= tr('published articles') ?></span>
                    </div>

                    <div class="floating-chip chip-2">
                        <i class="fa-solid fa-comments text-coral"></i>
                        <span><strong data-count="<?= (int)($stats['total_comments'] ?? 0) ?>"><?= (int)($stats['total_comments'] ?? 0) ?></strong> <?= tr('community replies') ?></span>
                    </div>

                    <div class="floating-chip chip-3">
                        <i class="fa-solid fa-medal text-warning"></i>
                        <span><strong data-count="<?= (int)($stats['coach_articles'] ?? 0) ?>"><?= (int)($stats['coach_articles'] ?? 0) ?></strong> <?= tr('coach guides') ?></span>
                    </div>

                    <img src="Views/assets/images/hb-fitness-logo.svg" alt="HB FITNESS" class="img-fluid position-relative" style="max-height: 210px; z-index: 2;">
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Category Quick-Navigation Bar (Feature 02) -->
<?php if (!empty($categories)): ?>
<section class="container pt-4 pb-2 reveal">
    <div class="d-flex flex-wrap align-items-center gap-2">
        <span class="small text-uppercase fw-bold text-silver me-2" style="letter-spacing:0.08em;"><?= tr('Topics:') ?></span>
        <a href="index.php?action=articles" class="hb-tag-chip active"><?= tr('All Topics') ?></a>
        <?php foreach ($categories as $cat): ?>
            <a href="index.php?action=articles&category_id=<?= $cat->getId() ?>" class="hb-tag-chip">
                <span style="width:8px;height:8px;border-radius:50%;background:<?= htmlspecialchars($cat->getColor(), ENT_QUOTES, 'UTF-8') ?>;display:inline-block;"></span>
                <?= htmlspecialchars($cat->getName(), ENT_QUOTES, 'UTF-8') ?>
                <span class="text-muted-hb">(<?= $cat->getArticlesCount() ?>)</span>
            </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- Featured Articles Section (Feature 01) -->
<?php if (!empty($featuredArticles)): ?>
<section class="container py-5">
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 reveal">
        <div>
            <span class="text-coral small fw-bold text-uppercase" style="letter-spacing:0.1em;">
                <?= !empty($featuredFallback) ? tr('Editor Picks · Recent Highlights') : tr('Editor Picks · Featured') ?>
            </span>
            <h2 class="h2 mb-0"><?= tr('Featured Articles') ?></h2>
        </div>
        <a href="index.php?action=articles" class="btn btn-hb-outline btn-sm">
            <?= tr('Browse All') ?> <i class="fa-solid fa-arrow-right ms-1"></i>
        </a>
    </div>

    <div class="row g-4">
        <?php foreach ($featuredArticles as $art): ?>
            <?php
            $aRole = $art->getAuthorRole();
            $bCls  = $aRole === 'admin' ? 'hb-badge-admin' : ($aRole === 'coach' ? 'hb-badge-coach' : 'hb-badge-user');
            ?>
            <div class="col-md-6 col-lg-4 reveal">
                <article class="hb-card hb-card-interactive hb-article-card">
                    <div class="hb-cover-wrap">
                        <a href="index.php?action=article_details&id=<?= $art->getId() ?>">
                            <img src="<?= htmlspecialchars($art->getCoverImageUrl(), ENT_QUOTES, 'UTF-8') ?>"
                                 alt="<?= htmlspecialchars($art->getCoverAlt(), ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                        </a>
                        <div class="hb-cover-badges">
                            <?php if ($art->isFeatured()): ?>
                                <span class="hb-badge hb-badge-featured"><i class="fa-solid fa-star"></i> <?= tr('Featured') ?></span>
                            <?php endif; ?>
                            <?php if ($art->getCategoryName()): ?>
                                <span class="hb-badge" style="background:rgba(3,3,3,0.82);color:#fff;border:1px solid <?= htmlspecialchars($art->getCategoryColor(), ENT_QUOTES, 'UTF-8') ?>;">
                                    <?= htmlspecialchars($art->getCategoryName(), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="hb-article-meta">
                        <span class="hb-badge <?= $bCls ?>"><?= htmlspecialchars(tr(ucfirst($aRole)), ENT_QUOTES, 'UTF-8') ?></span>
                        <a href="index.php?action=articles&author_id=<?= $art->getAuthorId() ?>" class="text-silver text-decoration-none">
                            <i class="fa-regular fa-user me-1"></i><?= htmlspecialchars($art->getAuthorName(), ENT_QUOTES, 'UTF-8') ?>
                        </a>
                        <span><i class="fa-regular fa-clock me-1"></i><?= $art->getReadingTimeMin() ?> <?= tr('min') ?></span>
                    </div>

                    <h3 class="hb-article-title">
                        <a href="index.php?action=article_details&id=<?= $art->getId() ?>">
                            <?= htmlspecialchars($art->getTitle(), ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    </h3>
                    <p class="hb-article-excerpt"><?= htmlspecialchars($art->getExcerpt(135), ENT_QUOTES, 'UTF-8') ?></p>

                    <div class="hb-article-footer">
                        <div class="d-flex gap-3 small text-silver">
                            <span title="Views"><i class="fa-regular fa-eye text-coral me-1"></i><?= $art->getViewsCount() ?></span>
                            <span title="Likes"><i class="fa-regular fa-heart text-coral me-1"></i><?= $art->getLikesCount() ?></span>
                            <span title="Comments"><i class="fa-regular fa-comments text-coral me-1"></i><?= $art->getCommentsCount() ?></span>
                        </div>
                        <a href="index.php?action=article_details&id=<?= $art->getId() ?>" class="btn btn-hb-primary btn-sm">
                            <?= tr('Read') ?> <i class="fa-solid fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                </article>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- Trending & Personalized Recommendations Row (Features 03 & 05) -->
<section class="container pb-5">
    <div class="row g-4">
        <div class="col-lg-6 reveal">
            <div class="hb-card h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <span class="text-coral small fw-bold text-uppercase" style="letter-spacing:0.08em;"><?= tr('Most Popular') ?></span>
                        <h2 class="h4 mb-0"><i class="fa-solid fa-fire text-coral me-2"></i><?= tr('Trending Now') ?></h2>
                    </div>
                    <a href="index.php?action=articles&sort=popular" class="small"><?= tr('View Popular') ?></a>
                </div>
                <?php if (empty($trendingArticles)): ?>
                    <p class="text-silver small mb-0"><?= tr('No published articles yet.') ?></p>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($trendingArticles as $idx => $tArt): ?>
                            <div class="d-flex align-items-start gap-3 pb-3 <?= $idx < count($trendingArticles) - 1 ? 'border-bottom' : '' ?>" style="border-color:var(--hb-border) !important;">
                                <span class="font-heading fs-4 text-coral fw-bold" style="min-width:28px;">0<?= $idx + 1 ?></span>
                                <div class="flex-grow-1">
                                    <a href="index.php?action=article_details&id=<?= $tArt->getId() ?>" class="text-white fw-semibold text-decoration-none d-block mb-1">
                                        <?= htmlspecialchars($tArt->getTitle(), ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                    <div class="small text-muted-hb d-flex flex-wrap gap-3">
                                        <span><?= htmlspecialchars($tArt->getAuthorName(), ENT_QUOTES, 'UTF-8') ?></span>
                                        <span><i class="fa-regular fa-eye me-1"></i><?= $tArt->getViewsCount() ?></span>
                                        <span><i class="fa-regular fa-heart me-1"></i><?= $tArt->getLikesCount() ?></span>
                                        <span><i class="fa-regular fa-comments me-1"></i><?= $tArt->getCommentsCount() ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-lg-6 reveal">
            <div class="hb-card h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <span class="text-coral small fw-bold text-uppercase" style="letter-spacing:0.08em;">
                            <?= $currentUser ? tr('Tailored To Your Activity') : tr('Fresh From HB FITNESS') ?>
                        </span>
                        <h2 class="h4 mb-0"><i class="fa-solid fa-compass text-coral me-2"></i><?= tr('Recommended for You') ?></h2>
                    </div>
                    <a href="index.php?action=articles" class="small"><?= tr('Explore Hub') ?></a>
                </div>
                <?php if (empty($recommended)): ?>
                    <p class="text-silver small mb-0"><?= tr('Start reading and liking articles to unlock tailored suggestions.') ?></p>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($recommended as $rIdx => $rArt): ?>
                            <div class="p-3 rounded-3" style="background:rgba(255,255,255,0.03);border:1px solid var(--hb-border);">
                                <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                    <a href="index.php?action=article_details&id=<?= $rArt->getId() ?>" class="text-white fw-semibold text-decoration-none">
                                        <?= htmlspecialchars($rArt->getTitle(), ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                    <span class="small text-muted-hb text-nowrap"><?= $rArt->getReadingTimeMin() ?> min</span>
                                </div>
                                <?php if ($rArt->getRecommendationReason()): ?>
                                    <div class="small text-coral">
                                        <i class="fa-solid fa-sparkles me-1"></i><?= htmlspecialchars($rArt->getRecommendationReason(), ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- Latest Articles Grid -->
<section class="container pb-5">
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 reveal">
        <div>
            <span class="text-coral small fw-bold text-uppercase" style="letter-spacing:0.1em;"><?= tr('Latest From The Hub') ?></span>
            <h2 class="h2 mb-0"><?= tr('Recent Fitness Articles') ?></h2>
        </div>
        <a href="index.php?action=articles" class="btn btn-hb-outline btn-sm">
            <?= tr('View All Articles') ?> <i class="fa-solid fa-arrow-right ms-1"></i>
        </a>
    </div>

    <?php if (empty($latestArticles)): ?>
        <div class="hb-card hb-empty-state reveal">
            <i class="fa-solid fa-newspaper"></i>
            <h4><?= tr('No Articles Published Yet') ?></h4>
            <p class="mb-0"><?= tr('Coaches and Administrators can publish the first HB FITNESS training guide.') ?></p>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($latestArticles as $art): ?>
                <?php
                $aRole  = $art->getAuthorRole();
                $bClass = $aRole === 'admin' ? 'hb-badge-admin' : ($aRole === 'coach' ? 'hb-badge-coach' : 'hb-badge-user');
                ?>
                <div class="col-md-6 col-lg-4 reveal">
                    <article class="hb-card hb-card-interactive hb-article-card">
                        <div class="hb-cover-wrap">
                            <a href="index.php?action=article_details&id=<?= $art->getId() ?>">
                                <img src="<?= htmlspecialchars($art->getCoverImageUrl(), ENT_QUOTES, 'UTF-8') ?>"
                                     alt="<?= htmlspecialchars($art->getCoverAlt(), ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                            </a>
                            <div class="hb-cover-badges">
                                <?php if ($art->getCategoryName()): ?>
                                    <span class="hb-badge" style="background:rgba(3,3,3,0.82);color:#fff;border:1px solid <?= htmlspecialchars($art->getCategoryColor(), ENT_QUOTES, 'UTF-8') ?>;">
                                        <?= htmlspecialchars($art->getCategoryName(), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="hb-article-meta">
                            <span class="hb-badge <?= $bClass ?>"><?= htmlspecialchars(tr(ucfirst($aRole)), ENT_QUOTES, 'UTF-8') ?></span>
                            <span><i class="fa-regular fa-user me-1"></i><?= htmlspecialchars($art->getAuthorName(), ENT_QUOTES, 'UTF-8') ?></span>
                            <span><i class="fa-regular fa-clock me-1"></i><?= $art->getReadingTimeMin() ?> <?= tr('min') ?></span>
                        </div>

                        <h3 class="hb-article-title">
                            <a href="index.php?action=article_details&id=<?= $art->getId() ?>">
                                <?= htmlspecialchars($art->getTitle(), ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        </h3>
                        <p class="hb-article-excerpt"><?= htmlspecialchars($art->getExcerpt(140), ENT_QUOTES, 'UTF-8') ?></p>

                        <div class="hb-article-footer">
                            <span class="small text-silver">
                                <i class="fa-regular fa-eye me-1 text-coral"></i><?= $art->getViewsCount() ?>
                                <i class="fa-regular fa-heart ms-2 me-1 text-coral"></i><?= $art->getLikesCount() ?>
                                <i class="fa-regular fa-comments ms-2 me-1 text-coral"></i><?= $art->getCommentsCount() ?>
                            </span>
                            <a href="index.php?action=article_details&id=<?= $art->getId() ?>" class="btn btn-hb-primary btn-sm">
                                Read <i class="fa-solid fa-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php
$content = (string)ob_get_clean();
require __DIR__ . '/../../layout.php';
