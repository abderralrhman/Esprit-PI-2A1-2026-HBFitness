<?php
/**
 * Views/Frontoffice/accessibility.php
 * Accessibility Settings — Client-persisted visual & navigation preferences (EN/AR, LTR/RTL).
 */
declare(strict_types=1);

ob_start();
?>
<div class="container py-5" style="max-width:760px;">
    <div class="mb-4">
        <div class="eyebrow mb-1"><?= tr('Preferences') ?></div>
        <h1 class="h2 text-uppercase mb-2"><i class="fa-solid fa-universal-access text-coral me-2"></i><?= tr('Accessibility Settings') ?></h1>
        <p class="text-silver mb-0"><?= tr('Customize text size, contrast, motion, and keyboard focus. Preferences are saved locally in your browser and respect system reduced-motion settings.') ?></p>
    </div>

    <div class="hb-card">
        <div class="mb-4">
            <label for="a11y-text-size" class="form-label fw-semibold"><?= tr('Text Size') ?></label>
            <select id="a11y-text-size" class="form-select">
                <option value="normal"><?= tr('Default (100%)') ?></option>
                <option value="large"><?= tr('Large (112%)') ?></option>
                <option value="xlarge"><?= tr('Extra Large (125%)') ?></option>
            </select>
        </div>

        <div class="form-check form-switch mb-3">
            <input class="form-check-input" type="checkbox" id="a11y-high-contrast">
            <label class="form-check-label" for="a11y-high-contrast"><?= tr('High-Contrast Mode') ?></label>
        </div>

        <div class="form-check form-switch mb-3">
            <input class="form-check-input" type="checkbox" id="a11y-reduced-motion">
            <label class="form-check-label" for="a11y-reduced-motion"><?= tr('Reduced Motion (disables decorative animations)') ?></label>
        </div>

        <div class="form-check form-switch mb-3">
            <input class="form-check-input" type="checkbox" id="a11y-extra-spacing">
            <label class="form-check-label" for="a11y-extra-spacing"><?= tr('Increased Reading Spacing') ?></label>
        </div>

        <div class="form-check form-switch mb-4">
            <input class="form-check-input" type="checkbox" id="a11y-strong-focus">
            <label class="form-check-label" for="a11y-strong-focus"><?= tr('Enhanced Keyboard Focus Outlines') ?></label>
        </div>

        <div class="d-flex flex-wrap gap-2 pt-3 border-top border-secondary">
            <button type="button" id="a11y-reset-btn" class="btn btn-hb-outline btn-sm">
                <i class="fa-solid fa-rotate-left me-1"></i> <?= tr('Reset to Defaults') ?>
            </button>
            <button type="button" id="hb-replay-tour-btn" class="btn btn-hb-primary btn-sm">
                <i class="fa-solid fa-route me-1"></i> <?= tr('Replay Website Tour') ?>
            </button>
        </div>
        <div id="a11y-status" class="small text-success mt-3" role="status" aria-live="polite"></div>
    </div>
</div>
<?php
$content = (string)ob_get_clean();
$title = tr('Accessibility Settings') . ' — ' . tr('HB FITNESS');
require __DIR__ . '/../../layout.php';
