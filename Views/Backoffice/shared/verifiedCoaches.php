<?php
/**
 * Views/Backoffice/verifiedCoaches.php
 * Admin-only Verified Coach Management, HB Points Audit, and Green Impact Overview (layout_admin.php).
 */
declare(strict_types=1);

$e = static fn(mixed $v): string => htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$currentPage = 'admin_verified_coaches';
$pageHeading = 'Verified Coaches & Points';
$title       = tr('Verified Coaches') . ' — ' . tr('HB FITNESS');

ob_start();
?>
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="hb-card"><small class="text-silver"><?= tr('Community Reused Items') ?></small>
            <div class="h3 text-success mb-0"><?= (int)($greenImpact['community_reused_items'] ?? 0) ?></div></div>
    </div>
    <div class="col-md-4">
        <div class="hb-card"><small class="text-silver"><?= tr('Completed Reuse Orders') ?></small>
            <div class="h3 text-white mb-0"><?= (int)($greenImpact['community_completed_orders'] ?? 0) ?></div></div>
    </div>
    <div class="col-md-4">
        <div class="hb-card"><small class="text-silver"><?= tr('Circular Equipment Value') ?></small>
            <div class="h3 text-coral mb-0">€<?= number_format((float)($greenImpact['community_reused_value'] ?? 0), 2) ?></div></div>
    </div>
</div>

<?php if (!$available): ?>
    <div class="hb-alert hb-alert-error mb-4" role="status">
        <?= tr('Verified Coach management and HB Points audit require the Phase 8 database migration (2026_12_13_0002_phase8_advanced_features).') ?>
    </div>
<?php else: ?>
    <div class="hb-card mb-4">
        <h2 class="h5 text-uppercase mb-3"><i class="fa-solid fa-certificate text-coral me-2"></i><?= tr('Coach Verification Management') ?></h2>
        <div class="table-responsive">
            <table class="hb-table">
                <thead>
                    <tr>
                        <th><?= tr('Coach') ?></th>
                        <th><?= tr('Status') ?></th>
                        <th><?= tr('Verification') ?></th>
                        <th><?= tr('Actions') ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($coaches as $c):
                    $isVerified = !empty($c['coach_verified_at']) && $c['status_name'] === 'active';
                ?>
                    <tr>
                        <td>
                            <strong><?= $e($c['full_name']) ?></strong>
                            <div class="small text-silver"><?= $e($c['email']) ?></div>
                        </td>
                        <td><span class="hb-badge <?= $c['status_name'] === 'active' ? 'hb-badge-active' : 'hb-badge-suspended' ?>"><?= $e(tr((string)$c['status_name'])) ?></span></td>
                        <td>
                            <?php if ($isVerified): ?>
                                <span class="hb-badge hb-badge-active"><i class="fa-solid fa-circle-check me-1"></i><?= tr('Verified Coach') ?></span>
                                <div class="small text-silver"><?= $e(substr((string)$c['coach_verified_at'], 0, 16)) ?> (<?= $e($c['verified_by_name'] ?? 'Admin') ?>)</div>
                            <?php else: ?>
                                <span class="text-silver small"><?= tr('Not verified') ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($isVerified): ?>
                                <form method="post" action="index.php?action=admin_verified_coaches" class="d-inline" data-confirm="Revoke verification for this coach?">
                                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                    <input type="hidden" name="verify_op" value="revoke">
                                    <input type="hidden" name="coach_id" value="<?= (int)$c['id'] ?>">
                                    <button type="submit" class="btn btn-hb-danger btn-sm"><?= tr('Revoke') ?></button>
                                </form>
                            <?php elseif ($c['status_name'] === 'active'): ?>
                                <form method="post" action="index.php?action=admin_verified_coaches" class="d-inline">
                                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                    <input type="hidden" name="verify_op" value="verify">
                                    <input type="hidden" name="coach_id" value="<?= (int)$c['id'] ?>">
                                    <button type="submit" class="btn btn-hb-primary btn-sm"><?= tr('Verify Coach') ?></button>
                                </form>
                            <?php else: ?>
                                <span class="small text-silver"><?= tr('Suspended — ineligible') ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($coaches)): ?>
                    <tr><td colspan="4" class="text-center text-silver py-4"><?= tr('No coaches found.') ?></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="hb-card">
        <h2 class="h5 text-uppercase mb-3"><i class="fa-solid fa-award text-warning me-2"></i><?= tr('HB Points Audit Log') ?></h2>
        <?php if (empty($pointsAudit)): ?>
            <p class="text-silver small mb-0"><?= tr('No points ledger entries recorded yet.') ?></p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="hb-table">
                    <thead><tr><th><?= tr('Date') ?></th><th><?= tr('User') ?></th><th><?= tr('Reason') ?></th><th class="text-end"><?= tr('Points') ?></th></tr></thead>
                    <tbody>
                    <?php foreach ($pointsAudit as $p): ?>
                        <tr>
                            <td class="small text-silver"><?= $e(substr((string)$p['created_at'], 0, 16)) ?></td>
                            <td><strong><?= $e($p['user_name']) ?></strong></td>
                            <td><?= $e(tr((string)$p['description'])) ?></td>
                            <?php $delta = (int)$p['points_delta']; ?>
                            <td class="text-end fw-bold <?= $delta >= 0 ? 'text-success' : 'text-danger' ?>"><?= $delta >= 0 ? ('+' . $delta) : $delta ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>
<?php
$content = (string)ob_get_clean();
require __DIR__ . '/../../layout_admin.php';
