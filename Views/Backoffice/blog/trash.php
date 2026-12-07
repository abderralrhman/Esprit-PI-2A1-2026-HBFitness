<?php
/**
 * Views/Backoffice/blog/trash.php — Blog Recycle Bin (Soft Delete Management)
 * Allows restoring trashed articles safely as Drafts, or Admin-only permanent deletion.
 */
$title       = 'Recycle Bin (Trash) — HB FITNESS Backoffice';
$pageHeading = $pageHeading ?? 'Blog Recycle Bin (Trash)';
$trashed     = $trashed ?? [];
ob_start();
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="h4 mb-1"><i class="fa-solid fa-trash-can-arrow-up me-2 text-coral"></i>Deleted Articles (Recycle Bin)</h2>
        <p class="small text-silver mb-0">
            Restoring an article returns it safely as a <strong>Draft</strong> so it can be reviewed before re-publishing.
            Permanent deletion removes the article, its uploaded cover image, and cascaded records irreversibly.
        </p>
    </div>
    <a href="index.php?action=admin_articles" class="btn btn-hb-outline btn-sm">
        <i class="fa-solid fa-arrow-left me-1"></i>Back to Articles
    </a>
</div>

<div class="hb-card p-0 overflow-hidden">
    <?php if (empty($trashed)): ?>
        <div class="hb-empty-state">
            <i class="fa-regular fa-trash-can"></i>
            <h5>Trash is Empty</h5>
            <p class="mb-0">No soft-deleted articles are waiting in the Recycle Bin.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="hb-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Article</th>
                        <th>Author</th>
                        <th>Deleted At</th>
                        <th class="text-end">Recovery / Purge</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($trashed as $art): ?>
                        <tr>
                            <td class="text-muted-hb">#<?= $art->getId() ?></td>
                            <td>
                                <div class="fw-semibold text-white"><?= htmlspecialchars($art->getTitle(), ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="small text-muted-hb"><?= htmlspecialchars($art->getExcerpt(85), ENT_QUOTES, 'UTF-8') ?></div>
                            </td>
                            <td>
                                <div class="small fw-semibold"><?= htmlspecialchars($art->getAuthorName(), ENT_QUOTES, 'UTF-8') ?></div>
                                <span class="hb-badge <?= $art->getAuthorRole() === 'admin' ? 'hb-badge-admin' : 'hb-badge-coach' ?>">
                                    <?= htmlspecialchars($art->getAuthorRole(), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td class="small text-silver">
                                <?= $art->getDeletedAt() ? htmlspecialchars(date('Y-m-d H:i', strtotime($art->getDeletedAt())), ENT_QUOTES, 'UTF-8') : '—' ?>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-2">
                                    <form method="POST" action="index.php?action=restore_article" class="d-inline">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="id" value="<?= $art->getId() ?>">
                                        <button type="submit" class="btn btn-hb-outline btn-sm text-success">
                                            <i class="fa-solid fa-rotate-left me-1"></i>Restore as Draft
                                        </button>
                                    </form>
                                    <form method="POST" action="index.php?action=permanent_delete_article" class="d-inline" onsubmit="return confirm('PERMANENTLY delete article #<?= $art->getId() ?>? This cannot be undone and removes attached comments and cover image.');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="id" value="<?= $art->getId() ?>">
                                        <button type="submit" class="btn btn-hb-danger btn-sm">
                                            <i class="fa-solid fa-skull-crossbones me-1"></i>Permanent Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php
$content = (string)ob_get_clean();
require __DIR__ . '/../../layout_admin.php';
