<?php
/**
 * Views/Backoffice/qrScanner.php
 * Authorized Admin / Coach QR Check-in Verification & Attendance Console.
 */
declare(strict_types=1);

$e = static fn(mixed $v): string => htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
ob_start();
?>
<div class="bo-page-header mb-4">
    <div>
        <div class="eyebrow mb-1"><?= tr('Attendance Verification') ?></div>
        <h1 class="h3 text-uppercase mb-1"><i class="fa-solid fa-qrcode text-coral me-2"></i><?= tr('QR Check-in Scanner') ?></h1>
        <p class="text-silver small mb-0"><?= tr('Verify participant QR check-in passes for events and coaching sessions.') ?></p>
    </div>
</div>

<?php if (!$available): ?>
    <div class="hb-alert hb-alert-error mb-4" role="status">
        <?= tr('QR Check-in requires the optional QR database migration (2026_12_13_0003_qr_checkin).') ?>
    </div>
<?php else: ?>
    <div class="row g-4">
        <div class="col-lg-5">
            <div class="hb-card mb-4">
                <h2 class="h5 text-uppercase mb-3"><i class="fa-solid fa-filter text-coral me-2"></i><?= tr('Select Target Activity') ?></h2>
                <form method="get" action="index.php" class="mb-3">
                    <input type="hidden" name="action" value="admin_qr_checkin">
                    <?php if ($isAdmin): ?>
                        <div class="mb-3">
                            <label class="form-label" for="qr-scope-select"><?= tr('Check-in Scope') ?></label>
                            <select class="form-select" id="qr-scope-select" name="scope" onchange="this.form.submit()">
                                <option value="event" <?= $scope === 'event' ? 'selected' : '' ?>><?= tr('Events') ?></option>
                                <option value="session" <?= $scope === 'session' ? 'selected' : '' ?>><?= tr('Coaching Sessions') ?></option>
                            </select>
                        </div>
                    <?php else: ?>
                        <input type="hidden" name="scope" value="session">
                    <?php endif; ?>
                    <div class="mb-3">
                        <label class="form-label" for="qr-entity-select"><?= $scope === 'event' ? tr('Event') : tr('Coaching Session') ?></label>
                        <select class="form-select" id="qr-entity-select" name="entity_id" onchange="this.form.submit()">
                            <?php $list = $scope === 'event' ? $events : $sessions; ?>
                            <?php if (empty($list)): ?>
                                <option value="0"><?= tr('No records available') ?></option>
                            <?php else: ?>
                                <?php foreach ($list as $item): ?>
                                    <option value="<?= (int)$item['id'] ?>" <?= (int)$item['id'] === (int)$entityId ? 'selected' : '' ?>>
                                        #<?= (int)$item['id'] ?> — <?= $e($item['title']) ?> (<?= $e($item['event_date'] ?? $item['start_at'] ?? '') ?>)
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-hb-outline btn-sm w-100"><?= tr('Load Attendance') ?></button>
                </form>
            </div>

            <div class="hb-card" id="hb-qr-scanner-root"
                 data-msg-ready="<?= $e(tr('Camera idle. Click Start Scanner or enter a token manually.')) ?>"
                 data-msg-starting="<?= $e(tr('Requesting camera permission...')) ?>"
                 data-msg-scanning="<?= $e(tr('Scanning locally... Point camera at participant QR pass.')) ?>"
                 data-msg-stopped="<?= $e(tr('Camera scanner stopped.')) ?>"
                 data-msg-denied="<?= $e(tr('Camera permission was denied. Allow camera access or use manual entry.')) ?>"
                 data-msg-insecure="<?= $e(tr('Camera access requires HTTPS or localhost. Use manual entry or image upload.')) ?>"
                 data-msg-unsupported="<?= $e(tr('Camera scanning is not supported in this browser. Use manual entry.')) ?>"
                 data-msg-invalid="<?= $e(tr('Scanned QR code is not a valid HB FITNESS check-in token.')) ?>"
                 data-msg-no-qr="<?= $e(tr('No QR code was detected in the selected image.')) ?>"
                 data-msg-detected="<?= $e(tr('Valid QR token detected. Submitting check-in...')) ?>"
                 data-msg-no-camera="<?= $e(tr('No camera device was found. Use manual entry or image upload.')) ?>">
                <h2 class="h5 text-uppercase mb-3"><i class="fa-solid fa-check-double text-coral me-2"></i><?= tr('Verify QR Check-in Token') ?></h2>

                <div class="mb-3 p-3 rounded border border-secondary">
                    <div class="d-flex flex-wrap gap-2 mb-2">
                        <button type="button" class="btn btn-hb-outline btn-sm" id="qr-start-camera-btn" <?= $entityId <= 0 ? 'disabled' : '' ?>>
                            <i class="fa-solid fa-camera me-1"></i><?= tr('Start Scanner') ?>
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="qr-stop-camera-btn" disabled>
                            <i class="fa-solid fa-stop me-1"></i><?= tr('Stop Scanner') ?>
                        </button>
                    </div>
                    <select class="form-select form-select-sm mb-2 d-none" id="qr-camera-select" aria-label="<?= $e(tr('Select Camera')) ?>"></select>
                    <div id="qr-camera-preview-wrap" class="d-none mb-2 text-center">
                        <video id="qr-camera-video" class="w-100 rounded border border-secondary" style="max-height:240px;object-fit:cover;" muted playsinline></video>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small text-silver mb-1" for="qr-image-file"><?= tr('Or Decode QR Image Locally') ?></label>
                        <input type="file" class="form-control form-control-sm" id="qr-image-file" accept="image/*">
                    </div>
                    <div id="qr-camera-status" class="small text-silver" role="status" aria-live="polite"></div>
                </div>

                <form method="post" action="index.php?action=admin_qr_checkin" id="qr-verify-form" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                    <input type="hidden" name="scope" value="<?= $e($scope) ?>">
                    <input type="hidden" name="entity_id" value="<?= (int)$entityId ?>">
                    <div class="mb-3">
                        <label class="form-label" for="qr-token-input"><?= tr('Participant QR Token') ?></label>
                        <input type="text" class="form-control font-monospace" id="qr-token-input" name="qr_token"
                               placeholder="<?= $e(tr('Paste or scan 64-character token')) ?>" autocomplete="off" required>
                        <div class="form-text text-silver"><?= tr('Camera scanners and handheld barcode readers can submit directly into this field.') ?></div>
                    </div>
                    <button type="submit" class="btn btn-hb-primary w-100" <?= $entityId <= 0 ? 'disabled' : '' ?>>
                        <i class="fa-solid fa-user-check me-1"></i><?= tr('Verify & Check In') ?>
                    </button>
                </form>
            </div>
            <script src="Views/assets/js/vendor/jsQR.js" defer></script>
            <script src="Views/assets/js/qr-scanner.js" defer></script>
        </div>

        <div class="col-lg-7">
            <div class="hb-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 text-uppercase mb-0"><i class="fa-solid fa-clipboard-check text-coral me-2"></i><?= tr('Attendance Roster') ?></h2>
                    <span class="hb-badge hb-badge-active"><?= count($attendance) ?> <?= tr('Passes') ?></span>
                </div>
                <div class="table-responsive">
                    <table class="hb-table">
                        <thead>
                            <tr>
                                <th><?= tr('Participant') ?></th>
                                <th><?= tr('Status') ?></th>
                                <th><?= tr('Checked In At') ?></th>
                                <th><?= tr('Verified By') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($attendance)): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-silver py-4"><?= tr('No QR passes have been issued for this activity yet.') ?></td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($attendance as $row): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold text-white"><?= $e($row['participant_name']) ?></div>
                                        </td>
                                        <td>
                                            <?php if (!empty($row['revoked_at'])): ?>
                                                <span class="hb-badge hb-badge-suspended"><?= tr('Revoked') ?></span>
                                            <?php elseif (!empty($row['checked_in_at'])): ?>
                                                <span class="hb-badge hb-badge-active"><?= tr('Checked In') ?></span>
                                            <?php else: ?>
                                                <span class="hb-badge hb-badge-admin"><?= tr('Issued') ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="small text-silver"><?= $e($row['checked_in_at'] ?? '—') ?></td>
                                        <td class="small text-silver"><?= $e($row['checked_in_by_name'] ?? '—') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
<?php
$content = (string)ob_get_clean();
$title = tr('QR Check-in Scanner') . ' — ' . tr('HB FITNESS Backoffice');
$pageHeading = tr('QR Check-in Scanner');
require __DIR__ . '/../../layout_admin.php';
