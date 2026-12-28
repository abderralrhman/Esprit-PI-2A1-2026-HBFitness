<?php
/**
 * Views/Frontoffice/hbPoints.php
 * HB Points — Transparent, non-monetary engagement ledger (degrades gracefully on 31-table schema).
 */
declare(strict_types=1);

$e = static fn(mixed $v): string => htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
ob_start();
?>
<div class="container py-5">
    <div class="mb-4">
        <div class="eyebrow mb-1"><?= tr('Engagement & Recognition') ?></div>
        <h1 class="h2 text-uppercase mb-2"><i class="fa-solid fa-award text-warning me-2"></i><?= tr('HB Points') ?></h1>
        <p class="text-silver mb-0"><?= tr('Earn non-monetary community points for verifiable fitness, coaching, event, and reuse milestones.') ?></p>
    </div>

    <?php if (!$available): ?>
        <div class="hb-alert hb-alert-error mb-4" role="status">
            <?= tr('HB Points ledger is pending database migration (2026_12_13_0002_phase8_advanced_features). Existing modules remain fully operational.') ?>
        </div>
    <?php else: ?>
        <div class="hb-card mb-4 text-center py-4">
            <small class="text-silver d-block mb-1"><?= tr('Your Current Balance') ?></small>
            <div class="display-4 fw-bold text-warning mb-1"><?= (int)$balance ?></div>
            <small class="text-silver"><?= tr('HB Points have no monetary value and cannot be exchanged for cash.') ?></small>
        </div>

        <div class="hb-card mb-4">
            <h2 class="h5 text-uppercase mb-3"><i class="fa-solid fa-clock-rotate-left text-coral me-2"></i><?= tr('Points History') ?></h2>
            <?php if (empty($history)): ?>
                <p class="text-silver small mb-0"><?= tr('No points awarded yet. Complete a booking, event registration, goal, or Marketplace reuse order to earn points.') ?></p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="hb-table">
                        <thead><tr><th><?= tr('Date') ?></th><th><?= tr('Activity') ?></th><th><?= tr('Source') ?></th><th class="text-end"><?= tr('Points') ?></th></tr></thead>
                        <tbody>
                        <?php foreach ($history as $h): ?>
                            <tr>
                                <td class="small text-silver"><?= $e(substr((string)$h['created_at'], 0, 16)) ?></td>
                                <td><?= $e(tr_content((string)$h['description'])) ?></td>
                                <td class="small text-silver"><?= $e(tr((string)$h['source_type'])) ?> #<?= (int)$h['source_id'] ?></td>
                                <?php $delta = (int)$h['points_delta']; ?>
                                <td class="text-end fw-bold <?= $delta >= 0 ? 'text-success' : 'text-danger' ?>"><?= $delta >= 0 ? ('+' . $delta) : $delta ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="hb-card">
        <h2 class="h5 text-uppercase mb-3"><i class="fa-solid fa-list-check text-coral me-2"></i><?= tr('Transparent Points Policy') ?></h2>
        <div class="table-responsive">
            <table class="hb-table">
                <thead><tr><th><?= tr('Eligible Activity') ?></th><th class="text-end"><?= tr('Points Awarded') ?></th></tr></thead>
                <tbody>
                <?php foreach ($policy as $code => $item): ?>
                    <tr>
                        <td><?= $e(tr($item['label'])) ?></td>
                        <td class="text-end fw-bold text-warning">+<?= (int)$item['points'] ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php
$content = (string)ob_get_clean();
$title = tr('HB Points') . ' — ' . tr('HB FITNESS');
require __DIR__ . '/../../layout.php';
