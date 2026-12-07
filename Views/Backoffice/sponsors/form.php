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
        '~\A(?:Views/assets/images/[A-Za-z0-9._-]+\.(?:png|jpe?g|webp|gif|svg)|uploads/sponsors/[a-f0-9]{32}\.(?:png|jpg|webp))\z~i',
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

<style>

/* =========================================
   MAIN SPONSOR FORM
========================================= */

.sponsor-form-container {
    width: 100%;
    max-width: 920px;
    margin: 30px auto;
}

.sponsor-form-card {
    overflow: hidden;
    border: 1px solid rgba(232, 181, 203, .16);
    border-radius: 20px;
    background: #19191c;
    box-shadow: 0 18px 55px rgba(0, 0, 0, .28);
}

.sponsor-form-header {
    padding: 27px 32px;
    border-bottom: 1px solid rgba(255, 255, 255, .08);
    background: linear-gradient(
        120deg,
        rgba(143, 36, 87, .17),
        rgba(25, 25, 28, .1)
    );
}

.sponsor-form-eyebrow {
    margin-bottom: 7px;
    color: #E8B5CB;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 2px;
}

.sponsor-form-header h1 {
    margin: 0;
    font-size: 27px;
    font-weight: 800;
}

.sponsor-form-header p {
    margin: 8px 0 0;
    color: #aaa;
    font-size: 13px;
}


/* =========================================
   FORM CONTENT
========================================= */

.sponsor-form-body {
    display: grid;
    grid-template-columns: 250px minmax(0, 1fr);
    gap: 36px;
    padding: 32px;
}

.sponsor-form-section-title {
    margin-bottom: 7px;
    font-size: 15px;
    font-weight: 800;
}

.sponsor-form-section-description {
    margin-bottom: 20px;
    color: #999;
    font-size: 12px;
    line-height: 1.6;
}


/* =========================================
   LOGO UPLOAD AREA
========================================= */

.sponsor-logo-column {
    display: flex;
    flex-direction: column;
    align-items: center;
}

.sponsor-logo-upload {
    position: relative;
    width: 190px;
    height: 190px;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 2px dashed rgba(232, 181, 203, .55);
    border-radius: 18px;
    background: rgba(143, 36, 87, .08);
    cursor: pointer;
    transition: .25s ease;
}

.sponsor-logo-upload:hover,
.sponsor-logo-upload.is-dragging {
    border-color: #E83D70;
    background: rgba(143, 36, 87, .2);
    transform: translateY(-2px);
}

.sponsor-logo-upload:focus-within {
    outline: 2px solid #E83D70;
    outline-offset: 4px;
}

.sponsor-logo-upload input {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    opacity: 0;
    cursor: pointer;
    z-index: 2;
}

.sponsor-logo-placeholder {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
}

.sponsor-logo-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 62px;
    height: 62px;
    margin-bottom: 13px;
    border-radius: 18px;
    background: rgba(232, 181, 203, .12);
    color: #E8B5CB;
    font-size: 30px;
}

.sponsor-logo-add-text {
    color: white;
    font-size: 14px;
    font-weight: 800;
    letter-spacing: 1px;
}

.sponsor-logo-hint {
    margin-top: 6px;
    color: #999;
    font-size: 11px;
}

.sponsor-logo-preview {
    width: 100%;
    height: 100%;
    padding: 12px;
    object-fit: contain;
    background: #222226;
}

.sponsor-logo-remove {
    position: absolute;
    top: 9px;
    right: 9px;
    z-index: 5;
    width: 31px;
    height: 31px;
    border: 1px solid rgba(255,255,255,.2);
    border-radius: 50%;
    background: #8F2457;
    color: white;
    font-size: 19px;
    line-height: 1;
    cursor: pointer;
}

.sponsor-logo-remove:hover {
    background: #E83D70;
}

.sponsor-logo-help {
    max-width: 230px;
    margin-top: 15px;
    color: #999;
    font-size: 11px;
    line-height: 1.7;
    text-align: center;
}

.sponsor-logo-status {
    min-height: 18px;
    margin-top: 9px;
    color: #E8B5CB;
    font-size: 11px;
    text-align: center;
}


/* =========================================
   INPUT FIELDS
========================================= */

.sponsor-form-fields {
    min-width: 0;
}

.sponsor-field {
    margin-bottom: 23px;
}

.sponsor-field label {
    display: block;
    margin-bottom: 9px;
    color: #ddd;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: .7px;
}

.sponsor-field input {
    width: 100%;
    min-height: 49px;
    padding: 12px 15px;
    border: 1px solid #3b3b42;
    border-radius: 10px;
    outline: none;
    background: #101013;
    color: white;
    font-size: 14px;
    transition: border-color .2s ease, box-shadow .2s ease;
}

.sponsor-field input:focus {
    border-color: #C52B60;
    box-shadow: 0 0 0 3px rgba(197, 43, 96, .14);
}

.sponsor-field input::placeholder {
    color: #777;
}

.sponsor-field input.is-invalid {
    border-color: #dc3545;
}

.sponsor-field-hint {
    margin-top: 8px;
    color: #999;
    font-size: 11px;
}


/* =========================================
   FORM FOOTER
========================================= */

.sponsor-form-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 15px;
    padding: 22px 32px;
    border-top: 1px solid rgba(255,255,255,.08);
    background: #202024;
}

.sponsor-form-footer-info {
    color: #999;
    font-size: 11px;
}

.sponsor-form-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.sponsor-form-actions .btn {
    min-width: 125px;
    min-height: 44px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
}


/* =========================================
   RESPONSIVE
========================================= */

@media (max-width: 650px) {

    .sponsor-form-container {
        margin: 15px auto;
    }

    .sponsor-form-header {
        padding: 22px;
    }

    .sponsor-form-header h1 {
        font-size: 22px;
    }

    .sponsor-form-body {
        grid-template-columns: minmax(0, 1fr);
        gap: 30px;
        padding: 23px;
    }

    .sponsor-logo-upload {
        width: 175px;
        height: 175px;
    }

    .sponsor-form-footer {
        padding: 20px;
    }

    .sponsor-form-actions {
        width: 100%;
    }

    .sponsor-form-actions .btn {
        flex: 1;
    }
}

@media (prefers-reduced-motion: reduce) {
    .sponsor-logo-upload,
    .sponsor-field input {
        transition: none;
    }
}

</style>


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

<script>

(function () {

    const input = document.getElementById('sponsorLogoInput');

    const preview = document.getElementById('sponsorLogoPreview');

    const placeholder = document.getElementById('sponsorLogoPlaceholder');

    const removeButton = document.getElementById('removeSponsorLogoButton');

    const dropzone = document.getElementById('sponsorLogoDropzone');

    const status = document.getElementById('sponsorLogoStatus');

    const logoPath = document.getElementById('sponsorLogoPath');

    const removeFlag = document.getElementById('removeSponsorLogo');


    if (
        !input ||
        !preview ||
        !placeholder ||
        !removeButton ||
        !dropzone
    ) {
        return;
    }


    let currentPreviewUrl = null;


    function showImage(file) {

        if (!file) {
            return;
        }

        const allowedTypes = [
            'image/png',
            'image/jpeg',
            'image/webp'
        ];

        if (!allowedTypes.includes(file.type)) {

            status.textContent = 'Please select a PNG, JPG or WEBP image.';

            input.value = '';

            return;
        }

        if (file.size <= 0 || file.size > 3 * 1024 * 1024) {

            status.textContent = 'The image must not exceed 3 MB.';

            input.value = '';

            return;
        }


        if (currentPreviewUrl) {
            URL.revokeObjectURL(currentPreviewUrl);
        }


        currentPreviewUrl = URL.createObjectURL(file);

        preview.src = currentPreviewUrl;

        preview.hidden = false;

        placeholder.hidden = true;

        removeButton.hidden = false;

        removeFlag.value = '0';

        status.textContent = file.name + ' selected.';

    }


    input.addEventListener('change', function () {

        const file = input.files[0];

        showImage(file);

    });


    removeButton.addEventListener('click', function () {

        input.value = '';

        logoPath.value = '';

        removeFlag.value = '1';

        preview.removeAttribute('src');

        preview.hidden = true;

        placeholder.hidden = false;

        removeButton.hidden = true;

        status.textContent = 'Logo will be removed when you save.';

        if (currentPreviewUrl) {

            URL.revokeObjectURL(currentPreviewUrl);

            currentPreviewUrl = null;

        }

    });


    // Drag and drop support.

    dropzone.addEventListener('dragover', function (event) {

        event.preventDefault();

        dropzone.classList.add('is-dragging');

    });


    dropzone.addEventListener('dragleave', function () {

        dropzone.classList.remove('is-dragging');

    });


    dropzone.addEventListener('drop', function (event) {

        event.preventDefault();

        dropzone.classList.remove('is-dragging');

        const file = event.dataTransfer.files[0];

        if (!file) {
            return;
        }

        try {

            const transfer = new DataTransfer();

            transfer.items.add(file);

            input.files = transfer.files;

            showImage(file);

        } catch (error) {

            status.textContent = 'Please use the image selection button.';

        }

    });


    window.addEventListener('beforeunload', function () {

        if (currentPreviewUrl) {
            URL.revokeObjectURL(currentPreviewUrl);
        }

    });

})();

</script>


<script src="Views/assets/js/events-sponsors.js" defer></script>


<?php

$content = (string) ob_get_clean();

$title = $pageHeading . ' — HB FITNESS';

require __DIR__ . '/../../layout_admin.php';
