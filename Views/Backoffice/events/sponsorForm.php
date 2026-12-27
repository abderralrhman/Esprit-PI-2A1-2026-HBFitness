<?php

$escape = static fn(string $value): string => htmlspecialchars(
    (string) $value,
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);

$editing = $sponsor->getId() !== 0;

$pageHeading = $editing ? 'Edit sponsor' : 'Add sponsor';

$formAction = $editing
    ? 'admin_update_sponsor&id=' . $sponsor->getId()
    : 'admin_create_sponsor';

$logoValue = trim((string) ($values['logo'] ?? ''));

$logoPreview = '';

if (
    preg_match(
        '~\A(?:Views/assets/images/[A-Za-z0-9._-]+\.(?:png|jpe?g|webp|gif|svg)|(?:Views/assets/)?uploads/sponsors/[a-f0-9]{32}\.(?:png|jpg|webp))\z~i',
        $logoValue
    )
) {
    $logoPreview = $logoValue;
} elseif (
    filter_var($logoValue, FILTER_VALIDATE_URL)
    && in_array(
        strtolower((string) parse_url($logoValue, PHP_URL_SCHEME)),
        ['http', 'https'],
        true
    )
) {
    $logoPreview = $logoValue;
}

ob_start();

?>

<link rel="stylesheet" href="Views/assets/css/events-sponsors-admin.css">


<!-- =========================================
     SPONSOR FORM
========================================= -->

<div class="sponsor-form-container">

    <div class="sponsor-form-card">


        <!-- HEADER -->

        <header class="sponsor-form-header">

            <div class="sponsor-form-eyebrow">
                HB FITNESS · PARTNER MANAGEMENT
            </div>

            <h1>
                <?= $escape(tr($pageHeading)) ?>
            </h1>

            <p>
                <?= $editing
                    ? $escape(tr('Update your sponsor information and branding.'))
                    : $escape(tr('Create a new partner and give their brand a place in HB FITNESS.'))
                ?>
            </p>

        </header>


        <!-- FORM -->

        <form
            method="post"
            action="index.php?action=<?= $escape($formAction) ?>"
            enctype="multipart/form-data"
            data-module4-validate
            id="sponsorForm"
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= $escape($csrfToken) ?>"
            >

            <input
                type="hidden"
                name="logo"
                id="sponsorLogoPath"
                value="<?= $escape($logoValue) ?>"
            >

            <input
                type="hidden"
                name="remove_logo"
                id="removeSponsorLogo"
                value="0"
            >


            <div class="sponsor-form-body">


                <!-- LOGO UPLOAD -->

                <section class="sponsor-logo-column">

                    <h2 class="sponsor-form-section-title">
                        <?= $escape(tr('Sponsor Logo')) ?>
                    </h2>

                    <p class="sponsor-form-section-description text-center">
                        <?= $escape(tr('Upload your brand identity')) ?>
                    </p>


                    <label
                        class="sponsor-logo-upload"
                        id="sponsorLogoDropzone"
                        for="sponsorLogoInput"
                    >

                        <input
                            type="file"
                            id="sponsorLogoInput"
                            name="logo_file"
                            accept="image/png,image/jpeg,image/webp"
                            aria-label="<?= $escape(tr('Choose sponsor logo')) ?>"
                        >


                        <!-- EMPTY STATE -->

                        <div
                            class="sponsor-logo-placeholder"
                            id="sponsorLogoPlaceholder"
                            <?= $logoPreview !== '' ? 'hidden' : '' ?>
                        >

                            <div class="sponsor-logo-icon">
                                <svg
                                    width="34"
                                    height="34"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.6"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    aria-hidden="true"
                                >
                                    <rect x="3" y="3" width="18" height="18" rx="3"/>
                                    <circle cx="8.5" cy="8.5" r="1.5"/>
                                    <path d="m21 15-5-5L5 21"/>
                                    <path d="M12 12h.01"/>
                                </svg>
                            </div>

                            <div class="sponsor-logo-add-text">
                                ADD LOGO
                            </div>

                            <div class="sponsor-logo-hint">
                                Click to upload
                            </div>

                        </div>


                        <!-- IMAGE PREVIEW -->

                        <img
                            src="<?= $escape($logoPreview) ?>"
                            alt="<?= $escape(tr('Sponsor logo preview')) ?>"
                            class="sponsor-logo-preview"
                            id="sponsorLogoPreview"
                            <?= $logoPreview === '' ? 'hidden' : '' ?>
                        >

                    </label>


                    <button
                        type="button"
                        class="sponsor-logo-remove"
                        id="removeSponsorLogoButton"
                        aria-label="<?= $escape(tr('Remove sponsor logo')) ?>"
                        title="<?= $escape(tr('Remove logo')) ?>"
                        <?= $logoPreview === '' ? 'hidden' : '' ?>
                    >
                        &times;
                    </button>


                    <p class="sponsor-logo-help">
                        PNG, JPG or WEBP<br>
                        Maximum file size: 3 MB
                    </p>

                    <div
                        class="sponsor-logo-status"
                        id="sponsorLogoStatus"
                        aria-live="polite"
                    ></div>


                    <?php if (!empty($errors['logo'])): ?>

                        <div class="text-danger small mt-2"
                             role="alert">
                            <?= $escape(tr($errors['logo'])) ?>
                        </div>

                    <?php endif; ?>

                </section>


                <!-- SPONSOR INFORMATION -->

                <section class="sponsor-form-fields">

                    <h2 class="sponsor-form-section-title">
                        <?= $escape(tr('Company Information')) ?>
                    </h2>

                    <p class="sponsor-form-section-description">
                        <?= $escape(tr('Enter the official details of your sponsor.')) ?>
                    </p>


                    <!-- NAME -->

                    <div class="sponsor-field">

                        <?php $error = $errors['name'] ?? ''; ?>

                        <label for="sponsor-name">
                            <?= $escape(tr('Sponsor Name')) ?>
                            <span class="text-danger">*</span>
                        </label>

                        <input
                            type="text"
                            id="sponsor-name"
                            name="name"
                            maxlength="120"
                            required
                            placeholder="e.g. EnergyBoost"
                            value="<?= $escape($values['name'] ?? '') ?>"
                            class="<?= $error !== '' ? 'is-invalid' : '' ?>"
                            <?= $error !== '' ? 'aria-invalid="true"' : '' ?>
                        >

                        <?php if ($error !== ''): ?>

                            <div class="invalid-feedback d-block">
                                <?= $escape(tr($error)) ?>
                            </div>

                        <?php endif; ?>

                    </div>


                    <!-- WEBSITE -->

                    <div class="sponsor-field">

                        <?php $error = $errors['website'] ?? ''; ?>

                        <label for="sponsor-website">
                            <?= $escape(tr('Website')) ?>
                        </label>

                        <input
                            type="url"
                            id="sponsor-website"
                            name="website"
                            maxlength="500"
                            placeholder="https://www.example.com"
                            value="<?= $escape($values['website'] ?? '') ?>"
                            class="<?= $error !== '' ? 'is-invalid' : '' ?>"
                            <?= $error !== '' ? 'aria-invalid="true"' : '' ?>
                        >

                        <?php if ($error !== ''): ?>

                            <div class="invalid-feedback d-block">
                                <?= $escape(tr($error)) ?>
                            </div>

                        <?php endif; ?>

                    </div>


                    <!-- EMAIL -->

                    <div class="sponsor-field">

                        <?php $error = $errors['contact_email'] ?? ''; ?>

                        <label for="sponsor-email">
                            <?= $escape(tr('Contact Email')) ?>
                        </label>

                        <input
                            type="email"
                            id="sponsor-email"
                            name="contact_email"
                            maxlength="150"
                            placeholder="contact@example.com"
                            value="<?= $escape($values['contact_email'] ?? '') ?>"
                            class="<?= $error !== '' ? 'is-invalid' : '' ?>"
                            <?= $error !== '' ? 'aria-invalid="true"' : '' ?>
                        >

                        <?php if ($error !== ''): ?>

                            <div class="invalid-feedback d-block">
                                <?= $escape(tr($error)) ?>
                            </div>

                        <?php endif; ?>

                    </div>


                    <div class="sponsor-field-hint">
                        * <?= $escape(tr('Required field')) ?>
                    </div>

                </section>

            </div>


            <!-- FOOTER -->

            <footer class="sponsor-form-footer">

                <div class="sponsor-form-footer-info">
                    HB FITNESS · TRAIN SMART. REUSE MORE.
                </div>

                <div class="sponsor-form-actions">

                    <a
                        href="index.php?action=admin_sponsors"
                        class="btn btn-hb-dark"
                    >
                        <?= $escape(tr('Cancel')) ?>
                    </a>

                    <button
                        type="submit"
                        class="btn btn-hb-primary"
                    >

                        <?= $editing
                            ? $escape(tr('Save Changes'))
                            : $escape(tr('Create Sponsor'))
                        ?>

                    </button>

                </div>

            </footer>

        </form>

    </div>

</div>


<!-- =========================================
     LOGO PREVIEW INTERACTION
========================================= -->

<script src="Views/assets/js/events-sponsors-admin.js" defer></script>


<script src="Views/assets/js/events-sponsors.js?v=4" defer></script>


<?php

$content = (string) ob_get_clean();

$title = $pageHeading . ' — HB FITNESS';

require __DIR__ . '/../../layout_admin.php';
