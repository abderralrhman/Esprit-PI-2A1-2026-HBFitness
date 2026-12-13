<?php
/**
 * Views/Frontoffice/blog/savedArticles.php — User's Bookmarked / Saved Articles (Feature 03)
 */
$title = tr('My Saved Articles — HB FITNESS Blog');
ob_start();
?>
<section class="container py-5">
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 reveal">
        <div>
            <span class="text-coral small fw-bold text-uppercase" style="letter-spacing:0.1em;"><?= tr('Personal Library') ?></span>
            <h1 class="h2 mb-1"><?= tr('My Saved Articles') ?></h1>
            <p class="text-silver mb-0">
                <?= tr('Saved Articles') ?>: <?= count($savedArticles) ?>
            </p>
        </div>
        <a href="index.php?action=articles" class="btn btn-hb-outline btn-sm">
            <i class="fa-solid fa-newspaper me-1"></i><?= tr('Explore All Articles') ?>
        </a>
    </div>

    <?php if (empty($savedArticles)): ?>
        <div class="hb-card hb-empty-state reveal">
            <i class="fa-regular fa-bookmark"></i>
            <h4><?= tr('No Saved Articles Yet') ?></h4>
            <p class="mb-3"><?= tr('Click the Save button on any article to keep training and nutrition guides in your personal library.') ?></p>
            <a href="index.php?action=articles" class="btn btn-hb-primary btn-sm"><?= tr('Browse Articles') ?></a>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($savedArticles as $art): ?>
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
                            <span><i class="fa-regular fa-user me-1"></i><?= htmlspecialchars($art->getAuthorName(), ENT_QUOTES, 'UTF-8') ?></span>
                            <span><i class="fa-regular fa-clock me-1"></i><?= $art->getReadingTimeMin() ?> <?= tr('min read') ?></span>
                        </div>

                        <h2 class="hb-article-title">
                            <a href="index.php?action=article_details&id=<?= $art->getId() ?>">
                                <?= htmlspecialchars($art->getTitle(), ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        </h2>
                        <p class="hb-article-excerpt"><?= htmlspecialchars($art->getExcerpt(140), ENT_QUOTES, 'UTF-8') ?></p>

                        <div class="hb-article-footer">
                            <button type="button"
                                    class="hb-engage-btn is-active"
                                    data-ajax-action="ajax_toggle_bookmark"
                                    data-article-id="<?= $art->getId() ?>"
                                    data-csrf="<?= htmlspecialchars((string)$csrfToken, ENT_QUOTES, 'UTF-8') ?>"
                                    aria-pressed="true">
                                <i class="fa-solid fa-bookmark"></i>
                                <span class="hb-engage-label"><?= tr('Saved') ?></span>
                            </button>
                            <a href="index.php?action=article_details&id=<?= $art->getId() ?>" class="btn btn-hb-primary btn-sm">
                                <?= tr('Read') ?> <i class="fa-solid fa-arrow-right ms-1"></i>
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
