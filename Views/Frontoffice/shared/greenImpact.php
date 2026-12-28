<?php
/**
 * Views/Frontoffice/greenImpact.php
 * HB Green Impact — Transparent sustainability metrics based strictly on completed Marketplace reuse orders.
 */
declare(strict_types=1);

$e = static fn(mixed $v): string => htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$maxCat = 1;
foreach (($data['by_category'] ?? []) as $row) {
    $maxCat = max($maxCat, (int)$row['reused_count']);
}
ob_start();
?>
<div class="container py-5">
    <div class="mb-4">
        <div class="eyebrow mb-1"><?= tr('Train smart. Reuse more.') ?></div>
        <h1 class="h2 text-uppercase mb-2"><i class="fa-solid fa-leaf text-success me-2"></i><?= tr('HB Green Impact') ?></h1>
        <p class="text-silver mb-0"><?= tr('Verified equipment reuse metrics calculated strictly from completed Marketplace transactions.') ?></p>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="hb-card h-100">
                <small class="text-silver d-block"><?= tr('Community Reused Items') ?></small>
                <div class="h2 text-success mb-1"><?= (int)$data['community_reused_items'] ?></div>
                <small class="text-silver"><?= (int)($data['community_unique_listings'] ?? 0) ?> <?= tr('unique listings across completed orders') ?></small>
            </div>
        </div>
        <div class="col-md-4">
            <div class="hb-card h-100">
                <small class="text-silver d-block"><?= tr('Completed Reuse Orders') ?></small>
                <div class="h2 text-white mb-1"><?= (int)$data['community_completed_orders'] ?></div>
                <small class="text-silver"><?= tr('Pending and cancelled orders excluded') ?></small>
            </div>
        </div>
        <div class="col-md-4">
            <div class="hb-card h-100">
                <small class="text-silver d-block"><?= tr('Circular Equipment Value') ?></small>
                <div class="h2 text-coral mb-1">€<?= number_format((float)$data['community_reused_value'], 2) ?></div>
                <small class="text-silver"><?= tr('Kept in active community circulation') ?></small>
            </div>
        </div>
    </div>

    <?php if ($currentUser): ?>
    <div class="hb-card mb-4">
        <h2 class="h5 text-uppercase mb-3"><i class="fa-solid fa-user-check text-coral me-2"></i><?= tr('Your Personal Reuse Contribution') ?></h2>
        <div class="row g-3 text-center">
            <div class="col-4">
                <div class="p-3 rounded border border-secondary">
                    <small class="text-silver d-block"><?= tr('Completed Purchases') ?></small>
                    <strong class="h4 text-white mb-0"><?= (int)$data['personal']['purchases'] ?></strong>
                </div>
            </div>
            <div class="col-4">
                <div class="p-3 rounded border border-secondary">
                    <small class="text-silver d-block"><?= tr('Completed Sales') ?></small>
                    <strong class="h4 text-white mb-0"><?= (int)$data['personal']['sales'] ?></strong>
                </div>
            </div>
            <div class="col-4">
                <div class="p-3 rounded border border-secondary">
                    <small class="text-silver d-block"><?= tr('Total Reused Items') ?></small>
                    <strong class="h4 text-success mb-0"><?= (int)$data['personal']['total_reused'] ?></strong>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="hb-card mb-4">
        <h2 class="h5 text-uppercase mb-3"><i class="fa-solid fa-layer-group text-coral me-2"></i><?= tr('Reuse by Equipment Category') ?></h2>
        <?php if (empty($data['by_category'])): ?>
            <p class="text-silver mb-0"><?= tr('No completed equipment reuse orders recorded yet. Visit the Marketplace to give gear a second life.') ?></p>
        <?php else: ?>
            <?php foreach ($data['by_category'] as $row): $pct = (int)round(((int)$row['reused_count'] / $maxCat) * 100); ?>
                <div class="mb-3">
                    <div class="d-flex justify-content-between small mb-1">
                        <span class="text-white"><?= $e(tr((string)$row['category'])) ?></span>
                        <strong class="text-success"><?= (int)$row['reused_count'] ?></strong>
                    </div>
                    <div class="progress hb-progress-8">
                        <div class="progress-bar bg-success" data-hb-width="<?= $pct ?>"></div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="hb-card small text-silver">
        <strong class="text-white"><?= tr('Methodology Note:') ?></strong>
        <?= tr('HB Green Impact counts only Marketplace orders with status "Completed", summing verified equipment units reused and tracking distinct listings. Pending, shipped, and cancelled reservations are excluded. No speculative CO2 or water estimates are fabricated.') ?>
    </div>
</div>
<?php
$content = (string)ob_get_clean();
$title = tr('HB Green Impact') . ' — ' . tr('HB FITNESS');
require __DIR__ . '/../../layout.php';
