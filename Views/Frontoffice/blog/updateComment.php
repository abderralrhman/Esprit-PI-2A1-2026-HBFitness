<?php
/**
 * Views/Frontoffice/updateComment.php — Edit Own Comment (or Admin Moderation)
 */
$isAdminContext = !empty($isAdminContext) && ($currentUser['role'] ?? '') === 'admin';
$returnTo       = (string)($returnTo ?? '');
$title          = tr('Edit Comment') . ' — ' . ($isAdminContext ? tr('HB FITNESS Backoffice') : tr('HB FITNESS Blog'));
$pageHeading    = tr('Edit Comment');
$backRoute      = $isAdminContext
    ? ($returnTo === 'admin_comment_details' ? 'admin_comment_details&id=' . $comment->getId() : 'admin_comments')
    : 'article_details&id=' . $comment->getArticleId();
ob_start();
?>
<section class="<?= $isAdminContext ? '' : 'container py-5' ?>">
    <div class="mx-auto" style="max-width: 720px;">
        <?php if ($isAdminContext): ?>
            <nav aria-label="<?= htmlspecialchars(tr('Breadcrumb'), ENT_QUOTES, 'UTF-8') ?>" class="mb-3">
                <ol class="breadcrumb small mb-0" style="--bs-breadcrumb-divider-color:var(--hb-muted);">
                    <li class="breadcrumb-item"><a href="index.php?action=admin_blog_dashboard" class="text-silver text-decoration-none"><?= tr('Blog Overview') ?></a></li>
                    <li class="breadcrumb-item"><a href="index.php?action=admin_comments" class="text-silver text-decoration-none"><?= tr('Moderate Comments') ?></a></li>
                    <li class="breadcrumb-item active text-white" aria-current="page"><?= tr('Edit Comment') ?> #<?= $comment->getId() ?></li>
                </ol>
            </nav>
        <?php endif; ?>
        <div class="mb-3">
            <a href="index.php?action=<?= htmlspecialchars($backRoute, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-hb-outline btn-sm">
                <i class="fa-solid fa-arrow-left me-1"></i><?= $isAdminContext ? tr('Back to Moderate Comments') : tr('Back') ?>
            </a>
        </div>

        <div class="hb-card reveal">
            <span class="text-coral small fw-bold text-uppercase" style="letter-spacing:0.1em;"><?= tr('Update Comment #') ?><?= $comment->getId() ?></span>
            <h1 class="h3 mt-1 mb-2"><?= tr('Edit Comment') ?></h1>
            <p class="text-silver small mb-4">
                <?= tr('Related Article:') ?>
                <?php if ($isAdminContext): ?>
                    <a href="index.php?action=admin_article_details&id=<?= $comment->getArticleId() ?>&return_to=admin_comments" class="text-coral fw-semibold">
                        <?= htmlspecialchars($comment->getArticleTitle(), ENT_QUOTES, 'UTF-8') ?>
                    </a>
                <?php else: ?>
                    <strong class="text-white"><?= htmlspecialchars($comment->getArticleTitle(), ENT_QUOTES, 'UTF-8') ?></strong>
                <?php endif; ?>
            </p>

            <?php if (!empty($errors)): ?>
                <div class="hb-alert hb-alert-error mb-4" role="alert">
                    <i class="fa-solid fa-triangle-exclamation mt-1"></i>
                    <ul class="mb-0 ps-3">
                        <?php foreach ($errors as $err): ?>
                            <li><?= htmlspecialchars(tr((string)$err), ENT_QUOTES, 'UTF-8') ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="index.php?action=update_comment&id=<?= $comment->getId() ?>" data-validate="comment" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="id" value="<?= $comment->getId() ?>">
                <?php if ($isAdminContext): ?>
                    <input type="hidden" name="from_admin" value="1">
                    <?php if ($returnTo !== ''): ?>
                        <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnTo, ENT_QUOTES, 'UTF-8') ?>">
                    <?php endif; ?>
                <?php endif; ?>

                <div class="mb-3">
                    <label for="update-comment-content" class="form-label"><?= tr('Comment Content') ?></label>
                    <textarea
                        id="update-comment-content"
                        name="content"
                        rows="5"
                        class="form-control hb-textarea"
                        data-max-chars="2000"
                        data-counter-target="update-comment-counter"
                        maxlength="2000"
                        required
                    ><?= htmlspecialchars((string)($old['content'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                    <div class="field-error" data-for="content" role="alert"></div>
                    <div id="update-comment-counter" class="hb-char-counter mt-1">0 / 2000 <?= tr('characters') ?></div>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-hb-primary">
                        <i class="fa-solid fa-floppy-disk me-1"></i><?= tr('Save Changes') ?>
                    </button>
                    <a href="index.php?action=<?= htmlspecialchars($backRoute, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-hb-outline"><?= tr('Cancel') ?></a>
                </div>
            </form>
        </div>
    </div>
</section>
<?php
$content = (string)ob_get_clean();
require __DIR__ . ($isAdminContext ? '/../../layout_admin.php' : '/../../layout.php');
