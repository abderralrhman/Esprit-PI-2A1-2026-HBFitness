<?php
/**
 * Views/Backoffice/blog/manageComments.php — Admin Comment Moderation & Reports Queue
 * Supports moderation KPIs, Open Reports resolution, per-comment Approve/Hide/Restore/Pin,
 * and transactional Bulk Moderation.
 */
$title         = tr('Manage Comments — HB FITNESS Backoffice');
$pageHeading   = tr($pageHeading ?? 'Comments Moderation');
$modFilter     = $modFilter ?? '';
$modStats      = $modStats ?? ['total_comments' => 0, 'visible_comments' => 0, 'pending_comments' => 0, 'hidden_comments' => 0, 'open_reports' => 0];
$reportsQueue  = $reportsQueue ?? [];
ob_start();
?>
<!-- Moderation KPI Strip -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <a href="index.php?action=admin_comments&mod_status=visible" class="hb-card p-3 d-block text-decoration-none">
            <div class="h4 mb-0 fw-bold text-success"><?= (int)$modStats['visible_comments'] ?></div>
            <div class="small text-muted-hb"><?= tr('Visible Comments') ?></div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="index.php?action=admin_comments&mod_status=pending" class="hb-card p-3 d-block text-decoration-none">
            <div class="h4 mb-0 fw-bold text-warning"><?= (int)$modStats['pending_comments'] ?></div>
            <div class="small text-muted-hb"><?= tr('Pending Review') ?></div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="index.php?action=admin_comments&mod_status=hidden" class="hb-card p-3 d-block text-decoration-none">
            <div class="h4 mb-0 fw-bold text-silver"><?= (int)$modStats['hidden_comments'] ?></div>
            <div class="small text-muted-hb"><?= tr('Hidden Comments') ?></div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="index.php?action=admin_comments&mod_status=reported" class="hb-card p-3 d-block text-decoration-none">
            <div class="h4 mb-0 fw-bold <?= ((int)$modStats['open_reports']) > 0 ? 'text-danger' : 'text-white' ?>"><?= (int)$modStats['open_reports'] ?></div>
            <div class="small text-muted-hb"><i class="fa-solid fa-flag me-1"></i><?= tr('Open Reports') ?></div>
        </a>
    </div>
</div>

<!-- Open Reports Queue -->
<?php if (!empty($reportsQueue)): ?>
<div class="hb-card mb-4" style="border-color: rgba(239,68,68,0.45);">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h5 mb-0 text-danger"><i class="fa-solid fa-flag me-2"></i><?= tr('Open Comment Reports Queue') ?> (<?= count($reportsQueue) ?>)</h2>
        <span class="small text-muted-hb"><?= tr('Review reported comments and hide or dismiss') ?></span>
    </div>
    <div class="table-responsive">
        <table class="hb-table">
            <thead>
                <tr>
                    <th><?= tr('Reported Comment') ?></th>
                    <th><?= tr('Reason & Reporter') ?></th>
                    <th><?= tr('Article') ?></th>
                    <th class="text-end"><?= tr('Resolution') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reportsQueue as $rep): ?>
                    <tr>
                        <td style="max-width:300px;">
                            <div class="small text-white fw-semibold mb-1">
                                <?= htmlspecialchars((string)$rep['comment_author'], ENT_QUOTES, 'UTF-8') ?>
                                <span class="hb-status-badge hb-status-<?= htmlspecialchars((string)$rep['moderation_status'], ENT_QUOTES, 'UTF-8') ?> ms-1">
                                    <?= htmlspecialchars(ucfirst((string)$rep['moderation_status']), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </div>
                            <div class="small text-silver"><?= htmlspecialchars(mb_strimwidth((string)$rep['comment_content'], 0, 120, '...'), ENT_QUOTES, 'UTF-8') ?></div>
                        </td>
                        <td>
                            <span class="hb-badge hb-badge-admin text-uppercase"><?= htmlspecialchars((string)$rep['reason'], ENT_QUOTES, 'UTF-8') ?></span>
                            <div class="small text-muted-hb mt-1">By <?= htmlspecialchars((string)$rep['reporter_name'], ENT_QUOTES, 'UTF-8') ?></div>
                            <?php if (!empty($rep['details'])): ?>
                                <div class="small text-silver fst-italic">"<?= htmlspecialchars(mb_strimwidth((string)$rep['details'], 0, 80, '...'), ENT_QUOTES, 'UTF-8') ?>"</div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="index.php?action=admin_article_details&id=<?= (int)$rep['article_id'] ?>&return_to=admin_comments#admin-comments-section" class="small">
                                <?= htmlspecialchars(mb_strimwidth((string)$rep['article_title'], 0, 35, '...'), ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex flex-wrap gap-1 justify-content-end">
                                <form method="POST" action="index.php?action=admin_comments" class="d-inline">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="mod_op" value="hide">
                                    <input type="hidden" name="comment_id" value="<?= (int)$rep['comment_id'] ?>">
                                    <button type="submit" class="btn btn-hb-danger btn-sm" title="<?= htmlspecialchars(tr('Hide'), ENT_QUOTES, 'UTF-8') ?>"><i class="fa-solid fa-eye-slash me-1"></i><?= tr('Hide') ?></button>
                                </form>
                                <form method="POST" action="index.php?action=admin_comments" class="d-inline">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="mod_op" value="resolve_report">
                                    <input type="hidden" name="report_id" value="<?= (int)$rep['id'] ?>">
                                    <button type="submit" class="btn btn-hb-outline btn-sm" title="<?= htmlspecialchars(tr('Resolve'), ENT_QUOTES, 'UTF-8') ?>"><i class="fa-solid fa-check me-1"></i><?= tr('Resolve') ?></button>
                                </form>
                                <form method="POST" action="index.php?action=admin_comments" class="d-inline">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="mod_op" value="dismiss_report">
                                    <input type="hidden" name="report_id" value="<?= (int)$rep['id'] ?>">
                                    <button type="submit" class="btn btn-hb-outline btn-sm" title="<?= htmlspecialchars(tr('Dismiss'), ENT_QUOTES, 'UTF-8') ?>"><i class="fa-solid fa-xmark me-1"></i><?= tr('Dismiss') ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- Search & Filter Bar -->
<form method="GET" action="index.php" class="hb-card p-3 mb-4">
    <input type="hidden" name="action" value="admin_comments">
    <div class="row g-2 align-items-center">
        <div class="col-md-4">
            <input
                type="text"
                name="search"
                class="form-control hb-input"
                placeholder="Search comment text, author, or article..."
                value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
            >
        </div>
        <div class="col-md-3">
            <select name="article_id" class="form-select hb-select">
                <option value="">All Articles</option>
                <?php foreach ($allArticles as $art): ?>
                    <option value="<?= $art->getId() ?>" <?= $filterArticle === $art->getId() ? 'selected' : '' ?>>
                        #<?= $art->getId() ?> — <?= htmlspecialchars(mb_strimwidth($art->getTitle(), 0, 40, '...'), ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <select name="mod_status" class="form-select hb-select">
                <option value="">All Moderation Statuses</option>
                <option value="visible" <?= $modFilter === 'visible' ? 'selected' : '' ?>>Visible</option>
                <option value="pending" <?= $modFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="hidden" <?= $modFilter === 'hidden' ? 'selected' : '' ?>>Hidden</option>
                <option value="reported" <?= $modFilter === 'reported' ? 'selected' : '' ?>>Reported (Open)</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-hb-primary flex-grow-1 btn-sm">
                <i class="fa-solid fa-filter me-1"></i>Apply
            </button>
            <?php if ($search !== '' || $filterArticle !== null || $modFilter !== ''): ?>
                <a href="index.php?action=admin_comments" class="btn btn-hb-outline btn-sm" title="Clear filters">
                    <i class="fa-solid fa-xmark"></i>
                </a>
            <?php endif; ?>
        </div>
    </div>
</form>

<!-- Bulk Moderation Controls + Comments Table -->
<div class="hb-card p-0 overflow-hidden">
    <?php if (empty($comments)): ?>
        <div class="hb-empty-state">
            <i class="fa-regular fa-comments"></i>
            <h5>No Comments Match Your Filter</h5>
            <p class="mb-0">Try resetting the search, article, or moderation status filter.</p>
        </div>
    <?php else: ?>
        <form method="POST" action="index.php?action=admin_comments" id="bulkModForm">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="mod_op" value="bulk">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-3 border-bottom" style="border-color:var(--hb-border) !important;">
                <div class="small text-silver">
                    Showing <strong><?= count($comments) ?></strong> comment<?= count($comments) === 1 ? '' : 's' ?>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <select name="bulk_action" class="form-select form-select-sm hb-select" style="width:auto;">
                        <option value="approve">Bulk Approve / Restore</option>
                        <option value="hide">Bulk Hide Selected</option>
                    </select>
                    <button type="submit" class="btn btn-hb-outline btn-sm">Apply to Selected</button>
                </div>
            </div>
        </form>

        <div class="table-responsive">
            <table class="hb-table">
                <thead>
                    <tr>
                        <th style="width:36px;">
                            <input type="checkbox" class="form-check-input" id="selectAllComments" onclick="document.querySelectorAll('.bulk-comment-cb').forEach(cb => cb.checked = this.checked);">
                        </th>
                        <th>Comment &amp; Status</th>
                        <th>Author</th>
                        <th>Article</th>
                        <th>Created</th>
                        <th class="text-end">Moderation</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($comments as $c): ?>
                        <?php $rBadge = $c->getAuthorRole() === 'admin' ? 'hb-badge-admin' : ($c->getAuthorRole() === 'coach' ? 'hb-badge-coach' : 'hb-badge-user'); ?>
                        <tr>
                            <td>
                                <input type="checkbox" form="bulkModForm" name="comment_ids[]" value="<?= $c->getId() ?>" class="form-check-input bulk-comment-cb">
                            </td>
                            <td style="max-width:340px;">
                                <div class="d-flex flex-wrap gap-1 mb-1">
                                    <span class="hb-status-badge hb-status-<?= htmlspecialchars($c->getModerationStatus(), ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars(ucfirst($c->getModerationStatus()), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                    <?php if ($c->isPinned()): ?>
                                        <span class="hb-featured-badge"><i class="fa-solid fa-thumbtack me-1"></i>Pinned</span>
                                    <?php endif; ?>
                                    <?php if ($c->getParentId() !== null): ?>
                                        <span class="badge bg-secondary">Reply</span>
                                    <?php endif; ?>
                                    <?php if ($c->getOpenReportsCount() > 0): ?>
                                        <span class="badge bg-danger"><i class="fa-solid fa-flag me-1"></i><?= $c->getOpenReportsCount() ?> report<?= $c->getOpenReportsCount() === 1 ? '' : 's' ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="small text-silver"><?= htmlspecialchars(mb_strimwidth($c->getContent(), 0, 140, '...'), ENT_QUOTES, 'UTF-8') ?></div>
                            </td>
                            <td>
                                <div class="small fw-semibold"><?= htmlspecialchars($c->getAuthorName(), ENT_QUOTES, 'UTF-8') ?></div>
                                <span class="hb-badge <?= $rBadge ?>"><?= htmlspecialchars($c->getAuthorRole(), ENT_QUOTES, 'UTF-8') ?></span>
                            </td>
                            <td>
                                <a href="index.php?action=admin_article_details&id=<?= $c->getArticleId() ?>&return_to=admin_comments#admin-comments-section" class="small">
                                    <?= htmlspecialchars(mb_strimwidth($c->getArticleTitle(), 0, 36, '...'), ENT_QUOTES, 'UTF-8') ?>
                                </a>
                            </td>
                            <td class="small text-muted-hb">
                                <?= htmlspecialchars(date('Y-m-d H:i', strtotime($c->getCreatedAt() ?: 'now')), ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex flex-wrap gap-1 justify-content-end">
                                    <?php if ($c->getModerationStatus() !== 'visible'): ?>
                                        <form method="POST" action="index.php?action=admin_comments" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="mod_op" value="approve">
                                            <input type="hidden" name="comment_id" value="<?= $c->getId() ?>">
                                            <button type="submit" class="btn btn-hb-outline btn-sm text-success" title="Approve / Restore"><i class="fa-solid fa-check"></i></button>
                                        </form>
                                    <?php else: ?>
                                        <form method="POST" action="index.php?action=admin_comments" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="mod_op" value="hide">
                                            <input type="hidden" name="comment_id" value="<?= $c->getId() ?>">
                                            <button type="submit" class="btn btn-hb-outline btn-sm text-warning" title="<?= htmlspecialchars(tr('Hide Comment'), ENT_QUOTES, 'UTF-8') ?>"><i class="fa-solid fa-eye-slash"></i></button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if ($c->getParentId() === null): ?>
                                        <form method="POST" action="index.php?action=admin_comments" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="mod_op" value="toggle_pin">
                                            <input type="hidden" name="comment_id" value="<?= $c->getId() ?>">
                                            <button type="submit" class="btn btn-hb-outline btn-sm" title="<?= htmlspecialchars(tr($c->isPinned() ? 'Unpin' : 'Pin Top Comment'), ENT_QUOTES, 'UTF-8') ?>">
                                                <i class="fa-solid fa-thumbtack <?= $c->isPinned() ? 'text-warning' : '' ?>"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <a href="index.php?action=admin_comment_details&id=<?= $c->getId() ?>&return_to=admin_comments" class="btn btn-hb-outline btn-sm" title="<?= htmlspecialchars(tr('Inspect Comment'), ENT_QUOTES, 'UTF-8') ?>">
                                        <i class="fa-solid fa-magnifying-glass"></i>
                                    </a>
                                    <a href="index.php?action=update_comment&id=<?= $c->getId() ?>&from_admin=1" class="btn btn-hb-outline btn-sm" title="<?= htmlspecialchars(tr('Edit Comment'), ENT_QUOTES, 'UTF-8') ?>">
                                        <i class="fa-solid fa-pen"></i>
                                    </a>
                                    <a href="index.php?action=delete_comment&id=<?= $c->getId() ?>&from_admin=1" class="btn btn-hb-danger btn-sm" title="<?= htmlspecialchars(tr('Delete Comment'), ENT_QUOTES, 'UTF-8') ?>">
                                        <i class="fa-solid fa-trash"></i>
                                    </a>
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
