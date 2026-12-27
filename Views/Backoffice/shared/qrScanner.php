<?php
/**
 * Views/Backoffice/shared/qrScanner.php
 * Reusable Backoffice QR Check-in Scanner & Attendance Roster Component.
 * Included by module-specific views:
 *   - Views/Backoffice/events/eventQrCheckin.php (Events Management)
 *   - Views/Backoffice/coaching/coachingQrCheckin.php (Coaching Management)
 *
 * Expects: $qrConfig (array), $available (bool), $attendance (array), $csrfToken (string)
 */
declare(strict_types=1);

$e          = static fn(mixed $v): string => htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$actionName = (string)$qrConfig['action'];
$paramName  = (string)$qrConfig['param_name'];
$fixedScope = (string)$qrConfig['scope'];
$selectedId = (int)$qrConfig['selected_id'];
$items      = (array)$qrConfig['items'];
$returnLinks = (array)($qrConfig['return_links'] ?? []);
?>
<div class="bo-page-header d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <div class="eyebrow mb-1"><?= $e($qrConfig['eyebrow']) ?></div>
        <h1 class="h3 text-uppercase mb-1"><i class="fa-solid fa-qrcode text-coral me-2"></i><?= $e($qrConfig['heading']) ?></h1>
        <p class="text-silver small mb-0"><?= $e($qrConfig['subtitle']) ?></p>
    </div>
    <?php if (!empty($returnLinks)): ?>
        <div class="d-flex flex-wrap gap-2">
            <?php foreach ($returnLinks as $link): ?>
                <a href="<?= $e($link['href']) ?>" class="btn <?= $e($link['class'] ?? 'btn-hb-outline') ?> btn-sm">
                    <i class="fa-solid <?= $e($link['icon'] ?? 'fa-arrow-left') ?> me-1"></i><?= $e($link['label']) ?>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php if (!$available): ?>
    <div class="hb-alert hb-alert-error mb-4" role="status">
        <?= tr('QR Check-in requires the optional QR database migration (2026_12_13_0003_qr_checkin).') ?>
    </div>
<?php else: ?>
    <div class="row g-4 qr-checkin-layout">
        <div class="col-lg-5">
            <div class="hb-card mb-4 qr-event-selector-card">
                <h2 class="h5 text-uppercase mb-3"><i class="fa-solid fa-filter text-coral me-2"></i><?= $e($qrConfig['select_heading']) ?></h2>
                <form method="get" action="index.php" class="mb-3">
                    <input type="hidden" name="action" value="<?= $e($actionName) ?>">
                    <div class="mb-3">
                        <label class="form-label" for="qr-entity-select"><?= $e($qrConfig['select_label']) ?></label>
                        <select class="form-select" id="qr-entity-select" name="<?= $e($paramName) ?>" data-auto-submit="1">
                            <?php if (empty($items)): ?>
                                <option value="0"><?= tr('No records available') ?></option>
                            <?php else: ?>
                                <?php foreach ($items as $item): ?>
                                    <option value="<?= (int)$item['id'] ?>" <?= (int)$item['id'] === $selectedId ? 'selected' : '' ?>>
                                        #<?= (int)$item['id'] ?> — <?= $e($item['title']) ?> (<?= $e($item['event_date'] ?? $item['start_at'] ?? '') ?>)
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-hb-outline btn-sm w-100"><?= tr('Load Attendance') ?></button>
                </form>
            </div>

            <div class="hb-card qr-token-scanner" id="hb-qr-scanner-root"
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

                <div class="mb-3 p-3 rounded border border-secondary qr-camera-panel">
                    <div class="d-flex flex-wrap gap-2 mb-2">
                        <button type="button" class="btn btn-hb-outline btn-sm" id="qr-start-camera-btn" <?= $selectedId <= 0 ? 'disabled' : '' ?>>
                            <i class="fa-solid fa-camera me-1"></i><?= tr('Start Scanner') ?>
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="qr-stop-camera-btn" disabled>
                            <i class="fa-solid fa-stop me-1"></i><?= tr('Stop Scanner') ?>
                        </button>
                    </div>
                    <select class="form-select form-select-sm mb-2 d-none" id="qr-camera-select" aria-label="<?= $e(tr('Select Camera')) ?>"></select>
                    <div id="qr-camera-preview-wrap" class="d-none mb-2 text-center">
                        <video id="qr-camera-video" class="w-100 rounded border border-secondary hb-img-cover-240" muted playsinline></video>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small text-silver mb-1" for="qr-image-file"><?= tr('Or Decode QR Image Locally') ?></label>
                        <input type="file" class="form-control form-control-sm" id="qr-image-file" accept="image/*">
                    </div>
                    <div id="qr-camera-status" class="small text-silver" role="status" aria-live="polite"></div>
                </div>

                <form method="post" action="index.php?action=<?= $e($actionName) ?>" id="qr-verify-form" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                    <input type="hidden" name="scope" value="<?= $e($fixedScope) ?>">
                    <input type="hidden" name="<?= $e($paramName) ?>" value="<?= $selectedId ?>">
                    <div class="mb-3">
                        <label class="form-label" for="qr-token-input"><?= tr('Participant QR Token') ?></label>
                        <input type="text" class="form-control font-monospace" id="qr-token-input" name="qr_token"
                               placeholder="<?= $e(tr('Paste or scan 64-character token')) ?>" autocomplete="off" required>
                        <div class="form-text text-silver"><?= tr('Camera scanners and handheld barcode readers can submit directly into this field.') ?></div>
                    </div>
                    <button type="submit" class="btn btn-hb-primary w-100" <?= $selectedId <= 0 ? 'disabled' : '' ?>>
                        <i class="fa-solid fa-user-check me-1"></i><?= tr('Verify & Check In') ?>
                    </button>
                </form>
            </div>
            <script src="Views/assets/js/vendor/jsQR.js" defer></script>
            <script src="Views/assets/js/qr-scanner.js" defer></script>
        </div>

        <div class="col-lg-7">
            <div class="hb-card qr-attendance-roster">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 text-uppercase mb-0"><i class="fa-solid fa-clipboard-check text-coral me-2"></i><?= $e($qrConfig['roster_heading']) ?></h2>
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
                                    <td colspan="4" class="text-center text-silver py-4">
                                        <div class="qr-roster-empty-state">
                                            <span aria-hidden="true"><i class="fa-solid fa-ticket"></i></span>
                                            <p><?= $e($qrConfig['empty_message']) ?></p>
                                        </div>
                                    </td>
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
