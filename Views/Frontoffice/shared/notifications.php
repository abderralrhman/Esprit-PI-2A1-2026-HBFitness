<?php
/**
 * Views/Frontoffice/notifications.php
 * In-App Notification Center — Recipient-private notifications (degrades gracefully on 31-table DB).
 */
declare(strict_types=1);

$e = static fn(mixed $v): string => htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
ob_start();
?>
<div class="container py-5 hb-mw-860">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <div class="eyebrow mb-1"><?= tr('Account Updates') ?></div>
            <h1 class="h2 text-uppercase mb-0"><i class="fa-solid fa-bell text-coral me-2"></i><?= tr('Notification Center') ?></h1>
        </div>
        <?php if ($available && $unreadCount > 0): ?>
            <form method="post" action="index.php?action=notifications" class="d-inline">
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                <input type="hidden" name="notif_op" value="mark_all_read">
                <button type="submit" class="btn btn-hb-outline btn-sm"><?= tr('Mark All as Read') ?></button>
            </form>
        <?php endif; ?>
    </div>

    <?php if (!$available): ?>
        <div class="hb-alert hb-alert-error" role="status">
            <?= tr('Notification Center requires the Phase 8 database migration (2026_12_13_0002_phase8_advanced_features).') ?>
        </div>
    <?php elseif (empty($notifications)): ?>
        <div class="hb-card text-center py-5 text-silver">
            <i class="fa-regular fa-bell-slash fa-2x mb-2 text-coral"></i>
            <p class="mb-0"><?= tr('You have no notifications yet.') ?></p>
        </div>
    <?php else: ?>
        <div class="hb-card">
            <?php foreach ($notifications as $n): ?>
                <div class="py-3 border-bottom border-secondary d-flex justify-content-between align-items-start gap-3">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <?php if (!(int)$n['is_read']): ?>
                                <span class="badge bg-danger"><?= tr('New') ?></span>
                            <?php endif; ?>
                            <strong class="text-white"><?= $e(tr_content((string)$n['title'])) ?></strong>
                            <small class="text-silver"><?= $e(substr((string)$n['created_at'], 0, 16)) ?></small>
                        </div>
                        <p class="small text-silver mb-1"><?= $e(tr_content((string)$n['message'])) ?></p>
                        <?php if (!empty($n['action_url']) && str_starts_with((string)$n['action_url'], 'index.php?')): ?>
                            <a href="<?= $e($n['action_url']) ?>" class="small text-coral text-decoration-none"><?= tr('Open') ?> →</a>
                        <?php endif; ?>
                    </div>
                    <?php if (!(int)$n['is_read']): ?>
                        <form method="post" action="index.php?action=notifications" class="d-inline">
                            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                            <input type="hidden" name="notif_op" value="mark_read">
                            <input type="hidden" name="notif_id" value="<?= (int)$n['id'] ?>">
                            <button type="submit" class="btn btn-hb-outline btn-sm"><?= tr('Mark Read') ?></button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?php
$content = (string)ob_get_clean();
$title = tr('Notification Center') . ' — ' . tr('HB FITNESS');
require __DIR__ . '/../../layout.php';
