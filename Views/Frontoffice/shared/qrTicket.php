<?php
/**
 * Views/Frontoffice/qrTicket.php
 * Participant QR Check-in Pass (opaque token + local SVG matrix, zero PII).
 */
declare(strict_types=1);

$e = static fn(mixed $v): string => htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$backUrl = ($scope === 'session') ? 'index.php?action=my_bookings' : 'index.php?action=event&id=' . (int)$entityId;
ob_start();
?>
<div class="container py-5">
    <div class="mb-3">
        <a href="<?= $e($backUrl) ?>" class="btn btn-hb-outline btn-sm">
            <i class="fa-solid fa-arrow-left me-1"></i><?= $scope === 'session' ? tr('My Bookings') : tr('Back to event') ?>
        </a>
    </div>

    <div class="hb-card mx-auto hb-mw-560">
        <div class="text-center mb-3">
            <div class="eyebrow mb-1"><?= tr('HB FITNESS Check-in Pass') ?></div>
            <h1 class="h3 text-uppercase mb-1">
                <i class="fa-solid fa-qrcode text-coral me-2"></i><?= tr('My QR Check-in Pass') ?>
            </h1>
            <p class="text-silver small mb-0"><?= tr('Present this code or token to an authorized coach or administrator at check-in.') ?></p>
        </div>

        <?php if (!$available): ?>
            <div class="hb-alert hb-alert-error mb-0" role="status">
                <?= tr('QR Check-in requires the optional QR database migration (2026_12_13_0003_qr_checkin).') ?>
            </div>
        <?php elseif ($errorMsg !== null): ?>
            <div class="hb-alert hb-alert-error mb-0" role="alert">
                <?= $e(tr($errorMsg)) ?>
            </div>
        <?php elseif (is_array($ticket)): ?>
            <div class="p-3 rounded border border-secondary mb-3 text-center">
                <div class="small text-coral fw-semibold text-uppercase mb-1">
                    <?= $ticket['scope'] === 'event' ? tr('Event Check-in') : tr('Coaching Session Check-in') ?>
                </div>
                <h2 class="h5 text-white mb-1"><?= $e(tr_content($ticket['title'])) ?></h2>
                <div class="small text-silver mb-2">
                    <i class="fa-regular fa-clock me-1"></i><?= $e($ticket['starts_at']) ?>
                </div>
                <?php if (!empty($ticket['checked_in_at'])): ?>
                    <span class="hb-badge hb-badge-active"><i class="fa-solid fa-circle-check me-1"></i><?= tr('Checked In') ?>: <?= $e($ticket['checked_in_at']) ?></span>
                <?php else: ?>
                    <span class="hb-badge hb-badge-admin"><?= tr('Active Pass') ?></span>
                <?php endif; ?>
            </div>

            <div class="d-flex justify-content-center my-4">
                <div class="p-3 bg-white rounded shadow-sm hb-d-inline-block" aria-label="<?= $e(tr('QR Check-in visual code')) ?>">
                    <?= QrCheckinRepository::renderVisualMatrixSvg((string)$ticket['token']) ?>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label small text-silver" for="qr-token-field"><?= tr('Check-in Token (Manual Entry Fallback)') ?></label>
                <div class="input-group">
                    <input type="text" id="qr-token-field" class="form-control font-monospace small" value="<?= $e($ticket['token']) ?>" readonly>
                    <button type="button" class="btn btn-hb-outline btn-sm" id="copy-qr-token-btn">
                        <i class="fa-regular fa-copy me-1"></i><?= tr('Copy') ?>
                    </button>
                </div>
            </div>

            <div class="small text-silver text-center">
                <?= tr('Valid until') ?>: <span class="text-white"><?= $e($ticket['expires_at']) ?></span>
            </div>
        <?php endif; ?>
    </div>
</div>
<script nonce="<?= htmlspecialchars(function_exists('hb_csp_nonce') ? hb_csp_nonce() : '', ENT_QUOTES, 'UTF-8') ?>">
(function () {
    var btn = document.getElementById('copy-qr-token-btn');
    var input = document.getElementById('qr-token-field');
    if (btn && input && navigator.clipboard) {
        btn.addEventListener('click', function () {
            navigator.clipboard.writeText(input.value).then(function () {
                btn.textContent = <?= json_encode(tr('Copied')) ?>;
            });
        });
    }
})();
</script>
<?php
$content = (string)ob_get_clean();
$title = tr('My QR Check-in Pass') . ' — ' . tr('HB FITNESS');
require __DIR__ . '/../../layout.php';
