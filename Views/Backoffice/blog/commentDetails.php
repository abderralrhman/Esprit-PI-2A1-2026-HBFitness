<?php
/**
 * Views/Backoffice/blog/commentDetails.php — Dedicated Backoffice Comment Moderation Details
 * Keeps Administrators inside the Backoffice layout when inspecting comments, reports, and audit history.
 */
$title          = tr('Comment Moderation Details') . ' #' . $comment->getId() . ' — ' . tr('HB FITNESS Backoffice');
$pageHeading    = tr($pageHeading ?? 'Comment Moderation Details');
$backUrl        = $backUrl ?? 'index.php?action=admin_comments';
$backLabel      = $backLabel ?? 'Back to Moderate Comments';
$parentComment  = $parentComment ?? null;
$reports        = $reports ?? [];
$moderationLogs = $moderationLogs ?? [];
$authorRole     = $comment->getAuthorRole();
$roleBadgeClass = $authorRole === 'admin' ? 'hb-badge-admin' : ($authorRole === 'coach' ? 'hb-badge-coach' : 'hb-badge-user');
ob_start();
?>
<nav aria-label="<?= htmlspecialchars(tr('Breadcrumb'), ENT_QUOTES, 'UTF-8') ?>" class="mb-3">
    <ol class="breadcrumb small mb-0" style="--bs-breadcrumb-divider-color:var(--hb-muted);">
        <li class="breadcrumb-item"><a href="index.php?action=admin_blog_dashboard" class="text-silver text-decoration-none"><?= tr('Blog Overview') ?></a></li>
        <li class="breadcrumb-item"><a href="index.php?action=admin_comments" class="text-silver text-decoration-none"><?= tr('Moderate Comments') ?></a></li>
        <li class="breadcrumb-item active text-white" aria-current="page"><?= tr('Comment') ?> #<?= $comment->getId() ?></li>
    </ol>
</nav>

<div class="hb-card mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="<?= htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-hb-outline btn-sm">
            <i class="fa-solid fa-arrow-left me-1"></i><?= htmlspecialchars(tr($backLabel), ENT_QUOTES, 'UTF-8') ?>
        </a>
        <a href="index.php?action=admin_article_details&id=<?= $comment->getArticleId() ?>&return_to=admin_comments#admin-comments-section" class="btn btn-hb-outline btn-sm">
            <i class="fa-solid fa-file-lines me-1"></i><?= tr('Inspect Associated Article') ?>
        </a>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <?php if ($comment->getModerationStatus() !== 'visible'): ?>
            <form method="POST" action="index.php?action=admin_comments" class="d-inline">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="mod_op" value="approve">
                <input type="hidden" name="comment_id" value="<?= $comment->getId() ?>">
                <input type="hidden" name="return_to" value="admin_comment_details">
                <input type="hidden" name="return_id" value="<?= $comment->getId() ?>">
                <button type="submit" class="btn btn-hb-outline btn-sm text-success">
                    <i class="fa-solid fa-check me-1"></i><?= tr('Approve') ?>
                </button>
            </form>
        <?php else: ?>
            <form method="POST" action="index.php?action=admin_comments" class="d-inline">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="mod_op" value="hide">
                <input type="hidden" name="comment_id" value="<?= $comment->getId() ?>">
                <input type="hidden" name="return_to" value="admin_comment_details">
                <input type="hidden" name="return_id" value="<?= $comment->getId() ?>">
                <button type="submit" class="btn btn-hb-outline btn-sm text-warning">
                    <i class="fa-solid fa-eye-slash me-1"></i><?= tr('Hide Comment') ?>
                </button>
            </form>
        <?php endif; ?>

        <?php if ($comment->getParentId() === null): ?>
            <form method="POST" action="index.php?action=admin_comments" class="d-inline">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="mod_op" value="toggle_pin">
                <input type="hidden" name="comment_id" value="<?= $comment->getId() ?>">
                <input type="hidden" name="return_to" value="admin_comment_details">
                <input type="hidden" name="return_id" value="<?= $comment->getId() ?>">
                <button type="submit" class="btn btn-hb-outline btn-sm">
                    <i class="fa-solid fa-thumbtack me-1 <?= $comment->isPinned() ? 'text-warning' : '' ?>"></i>
                    <?= $comment->isPinned() ? tr('Unpin') : tr('Pin Top Comment') ?>
                </button>
            </form>
        <?php endif; ?>

        <?php if (!$comment->isDeleted()): ?>
            <a href="index.php?action=update_comment&id=<?= $comment->getId() ?>&from_admin=1&return_to=admin_comment_details" class="btn btn-hb-outline btn-sm">
                <i class="fa-solid fa-pen me-1"></i><?= tr('Edit Comment') ?>
            </a>
            <a href="index.php?action=delete_comment&id=<?= $comment->getId() ?>&from_admin=1" class="btn btn-hb-danger btn-sm">
                <i class="fa-solid fa-trash me-1"></i><?= tr('Delete Comment') ?>
            </a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <!-- Comment Body -->
        <div class="hb-card mb-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="hb-avatar" style="width:40px;height:40px;">
                        <?= htmlspecialchars(strtoupper(mb_substr($comment->getAuthorName(), 0, 1)), ENT_QUOTES, 'UTF-8') ?>
                    </span>
                    <div>
                        <strong class="text-white"><?= htmlspecialchars($comment->getAuthorName(), ENT_QUOTES, 'UTF-8') ?></strong>
                        <span class="hb-badge <?= $roleBadgeClass ?> ms-1"><?= htmlspecialchars(tr(ucfirst($authorRole)), ENT_QUOTES, 'UTF-8') ?></span>
                        <?php if ($comment->isPinned()): ?>
                            <span class="hb-featured-badge ms-1"><i class="fa-solid fa-thumbtack me-1"></i><?= tr('Pinned') ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <span class="hb-status-badge hb-status-<?= htmlspecialchars($comment->getModerationStatus(), ENT_QUOTES, 'UTF-8') ?>">
                    <?= htmlspecialchars(tr(ucfirst($comment->getModerationStatus())), ENT_QUOTES, 'UTF-8') ?>
                </span>
            </div>

            <div class="p-3 rounded-3 mb-3" style="background:#0d0d10;border:1px solid var(--hb-border);">
                <p class="mb-0 text-silver" style="white-space:pre-line;"><?= htmlspecialchars($comment->getContent(), ENT_QUOTES, 'UTF-8') ?></p>
            </div>

            <?php if ($parentComment): ?>
                <div class="p-3 rounded-3" style="background:rgba(255,255,255,0.03);border:1px solid var(--hb-border);">
                    <div class="small text-muted-hb mb-1">
                        <i class="fa-solid fa-reply me-1"></i><?= tr('In reply to comment') ?> #<?= $parentComment->getId() ?>
                        <?= tr('by') ?> <strong class="text-white"><?= htmlspecialchars($parentComment->getAuthorName(), ENT_QUOTES, 'UTF-8') ?></strong>
                    </div>
                    <p class="small text-silver mb-2"><?= htmlspecialchars(mb_strimwidth($parentComment->getContent(), 0, 180, '...'), ENT_QUOTES, 'UTF-8') ?></p>
                    <a href="index.php?action=admin_comment_details&id=<?= $parentComment->getId() ?>" class="small text-coral">
                        <?= tr('Inspect Parent Comment') ?>
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <!-- Associated Reports -->
        <div class="hb-card p-0 overflow-hidden mb-4">
            <div class="p-3 border-bottom" style="border-color:var(--hb-border) !important;">
                <h2 class="h6 mb-0"><i class="fa-solid fa-flag text-warning me-2"></i><?= tr('Associated Reports') ?> (<?= count($reports) ?>)</h2>
            </div>
            <?php if (empty($reports)): ?>
                <div class="p-4 text-center text-muted-hb small"><?= tr('No reports have been submitted for this comment.') ?></div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="hb-table">
                        <thead>
                            <tr>
                                <th><?= tr('Reporter') ?></th>
                                <th><?= tr('Reason') ?></th>
                                <th><?= tr('Status') ?></th>
                                <th class="text-end"><?= tr('Actions') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reports as $rep): ?>
                                <tr>
                                    <td class="small">
                                        <div class="fw-semibold text-white"><?= htmlspecialchars((string)$rep['reporter_name'], ENT_QUOTES, 'UTF-8') ?></div>
                                        <div class="text-muted-hb"><?= htmlspecialchars(date('Y-m-d H:i', strtotime((string)$rep['created_at'])), ENT_QUOTES, 'UTF-8') ?></div>
                                    </td>
                                    <td class="small">
                                        <span class="badge bg-dark border text-warning"><?= htmlspecialchars((string)$rep['reason'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php if (!empty($rep['details'])): ?>
                                            <div class="text-silver mt-1"><?= htmlspecialchars((string)$rep['details'], ENT_QUOTES, 'UTF-8') ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small">
                                        <span class="hb-status-badge hb-status-<?= htmlspecialchars((string)$rep['status'], ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars(tr(ucfirst((string)$rep['status'])), ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <?php if (($rep['status'] ?? '') === 'open'): ?>
                                            <div class="d-inline-flex gap-1">
                                                <form method="POST" action="index.php?action=admin_comments" class="d-inline">
                                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                                    <input type="hidden" name="mod_op" value="resolve_report">
                                                    <input type="hidden" name="report_id" value="<?= (int)$rep['id'] ?>">
                                                    <input type="hidden" name="return_to" value="admin_comment_details">
                                                    <input type="hidden" name="return_id" value="<?= $comment->getId() ?>">
                                                    <button type="submit" class="btn btn-hb-outline btn-sm text-success"><?= tr('Resolve') ?></button>
                                                </form>
                                                <form method="POST" action="index.php?action=admin_comments" class="d-inline">
                                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                                    <input type="hidden" name="mod_op" value="dismiss_report">
                                                    <input type="hidden" name="report_id" value="<?= (int)$rep['id'] ?>">
                                                    <input type="hidden" name="return_to" value="admin_comment_details">
                                                    <input type="hidden" name="return_id" value="<?= $comment->getId() ?>">
                                                    <button type="submit" class="btn btn-hb-outline btn-sm"><?= tr('Dismiss') ?></button>
                                                </form>
                                            </div>
                                        <?php else: ?>
                                            <span class="small text-muted-hb"><?= htmlspecialchars((string)($rep['reviewer_name'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Moderation Audit History -->
        <div class="hb-card p-0 overflow-hidden">
            <div class="p-3 border-bottom" style="border-color:var(--hb-border) !important;">
                <h2 class="h6 mb-0"><i class="fa-solid fa-clock-rotate-left text-coral me-2"></i><?= tr('Moderation History') ?> (<?= count($moderationLogs) ?>)</h2>
            </div>
            <?php if (empty($moderationLogs)): ?>
                <div class="p-4 text-center text-muted-hb small"><?= tr('No moderation actions have been logged for this comment yet.') ?></div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="hb-table">
                        <thead>
                            <tr>
                                <th><?= tr('Action') ?></th>
                                <th><?= tr('Moderator') ?></th>
                                <th><?= tr('Note') ?></th>
                                <th><?= tr('Date') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($moderationLogs as $log): ?>
                                <tr>
                                    <td><span class="badge bg-dark border text-uppercase"><?= htmlspecialchars((string)$log['action'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td class="small text-white"><?= htmlspecialchars((string)$log['admin_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="small text-silver"><?= htmlspecialchars((string)($log['note'] ?: '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="small text-muted-hb"><?= htmlspecialchars(date('Y-m-d H:i', strtotime((string)$log['created_at'])), ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Metadata Column -->
    <div class="col-lg-4">
        <div class="hb-card">
            <h2 class="h6 text-uppercase text-muted-hb mb-3"><i class="fa-solid fa-circle-info me-2 text-coral"></i><?= tr('Comment Metadata') ?></h2>
            <dl class="row small mb-0 gy-2">
                <dt class="col-5 text-muted-hb"><?= tr('Comment ID') ?></dt>
                <dd class="col-7 mb-0 text-white">#<?= $comment->getId() ?></dd>

                <dt class="col-5 text-muted-hb"><?= tr('Article') ?></dt>
                <dd class="col-7 mb-0">
                    <a href="index.php?action=admin_article_details&id=<?= $comment->getArticleId() ?>&return_to=admin_comments" class="text-coral">
                        <?= htmlspecialchars($comment->getArticleTitle(), ENT_QUOTES, 'UTF-8') ?>
                    </a>
                </dd>

                <dt class="col-5 text-muted-hb"><?= tr('Created') ?></dt>
                <dd class="col-7 mb-0 text-silver">
                    <?= $comment->getCreatedAt() ? htmlspecialchars(date('Y-m-d H:i', strtotime($comment->getCreatedAt())), ENT_QUOTES, 'UTF-8') : '—' ?>
                </dd>

                <dt class="col-5 text-muted-hb"><?= tr('Updated') ?></dt>
                <dd class="col-7 mb-0 text-silver">
                    <?= $comment->getUpdatedAt() ? htmlspecialchars(date('Y-m-d H:i', strtotime($comment->getUpdatedAt())), ENT_QUOTES, 'UTF-8') : '—' ?>
                </dd>

                <dt class="col-5 text-muted-hb"><?= tr('Likes') ?></dt>
                <dd class="col-7 mb-0 text-white"><?= $comment->getLikesCount() ?></dd>

                <dt class="col-5 text-muted-hb"><?= tr('Open Reports') ?></dt>
                <dd class="col-7 mb-0 text-white"><?= $comment->getOpenReportsCount() ?></dd>
            </dl>
        </div>
    </div>
</div>
<?php
$content = (string)ob_get_clean();
require __DIR__ . '/../../layout_admin.php';
