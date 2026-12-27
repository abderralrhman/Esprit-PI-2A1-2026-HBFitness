<?php
declare(strict_types=1);

$escape = static fn(string $value): string =>
    htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

$sponsorName = $sponsor->getName();
$sponsorLogo = trim((string) ($sponsor->getLogo() ?? ''));

$baseUrl = defined('BASE_URL')
    ? rtrim((string) BASE_URL, '/')
    : '';

$brandLogoPath = __DIR__ . '/../../assets/images/hb-fitness-logo.svg';

$brandLogoUrl = $baseUrl . '/Views/assets/images/hb-fitness-logo.svg';

// Resolve sponsor logo URL safely.
$sponsorLogoUrl = '';
$logoScheme = strtolower(
    (string) parse_url($sponsorLogo, PHP_URL_SCHEME)
);

if ($sponsorLogo !== '') {
    if (in_array($logoScheme, ['http', 'https'], true)) {
        $sponsorLogoUrl = $sponsorLogo;
    } elseif (
        $logoScheme === ''
        && !str_starts_with($sponsorLogo, '//')
    ) {
        $sponsorLogoUrl = $baseUrl . '/' . ltrim($sponsorLogo, '/');
    }
}

$sponsorInitial = function_exists('mb_substr')
    ? mb_substr($sponsorName, 0, 1, 'UTF-8')
    : substr($sponsorName, 0, 1);

ob_start();
?>

<style nonce="<?= htmlspecialchars(function_exists('hb_csp_nonce') ? hb_csp_nonce() : '', ENT_QUOTES, 'UTF-8') ?>">
/* ==========================================
   HB FITNESS SPONSOR POSTER
========================================== */

#hb-poster-page {
    padding: 30px 14px;
}

#hb-sponsor-poster {
    position: relative;
    max-width: 850px;
    margin: auto;
    padding: 35px 28px;
    overflow: hidden;
    text-align: center;
    color: var(--hb-silver, #B4B4B4);
    border: 2px solid var(--hb-coral, #E8405E);
    border-radius: 25px;
    background:
        radial-gradient(circle at 15% 10%, rgba(232, 64, 94, .12), transparent 35%),
        linear-gradient(145deg, var(--hb-black, #030303), var(--hb-charcoal, #1A1A1D), var(--hb-surface, #0E0E11));
    box-shadow: 0 15px 40px rgba(145, 3, 41, .3);
}

#hb-sponsor-poster::before {
    content: "";
    position: absolute;
    width: 280px;
    height: 280px;
    top: -170px;
    right: -100px;
    border-radius: 50%;
    background: rgba(232, 64, 94, .1);
}

#hb-sponsor-poster::after {
    content: "";
    position: absolute;
    width: 260px;
    height: 260px;
    bottom: -160px;
    left: -100px;
    border-radius: 50%;
    background: rgba(232, 64, 94, .1);
}

.hb-poster-content {
    position: relative;
    z-index: 2;
}

.hb-poster-header {
    margin-bottom: 25px;
}

.hb-brand-logo {
    display: block;
    width: 260px;
    max-width: 75%;
    height: auto;
    max-height: 110px;
    object-fit: contain;
    margin: 0 auto 10px;
}

.hb-brand-text {
    font-size: 35px;
    font-weight: 900;
    letter-spacing: 3px;
    color: #FFFFFF;
}

.hb-brand-tagline {
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 4px;
    color: var(--hb-silver, #B4B4B4);
}

.hb-poster-badge {
    display: inline-block;
    padding: 10px 25px;
    border-radius: 30px;
    background: var(--hb-gradient, linear-gradient(135deg, #910329, #E8405E));
    color: #FFFFFF;
    font-size: 11px;
    font-weight: 900;
    letter-spacing: 2px;
}

.hb-poster-title {
    margin: 22px 0 8px;
    font-size: 30px;
    font-weight: 900;
    color: #FFFFFF;
}

.hb-poster-description {
    color: var(--hb-silver, #B4B4B4);
    font-size: 14px;
    margin-bottom: 20px;
}

.hb-poster-qr {
    display: block;
    width: min(100%, 570px);
    margin: 15px auto 25px;
    padding: 10px;
    background: #FFFFFF;
    border: 1px solid var(--hb-coral, #E8405E);
    border-radius: 15px;
    box-shadow: 0 8px 25px rgba(0, 0, 0, .35);
}

.hb-poster-qr img {
    display: block;
    width: 100%;
    height: auto;
    margin: auto;
}

.hb-powered-label {
    display: inline-block;
    margin: 12px 0 15px;
    padding: 8px 35px;
    border-radius: 30px;
    background: var(--hb-gradient, linear-gradient(135deg, #910329, #E8405E));
    color: #FFFFFF;
    font-weight: 900;
    font-size: 11px;
    letter-spacing: 4px;
}

.hb-sponsor-brand {
    max-width: 560px;
    margin: auto;
    padding: 20px;
    border-radius: 20px;
    background: var(--hb-charcoal, #1A1A1D);
    border: 1px solid var(--hb-border-accent, rgba(232, 64, 94, .45));
}

.hb-sponsor-logo {
    display: block;
    width: 115px;
    height: 100px;
    object-fit: contain;
    padding: 5px;
    margin: 0 auto 12px;
}

.hb-sponsor-fallback {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 90px;
    height: 90px;
    margin: 0 auto 12px;
    border-radius: 50%;
    background: var(--hb-gradient, linear-gradient(135deg, #910329, #E8405E));
    color: #FFFFFF;
    font-size: 35px;
    font-weight: 900;
}

.hb-sponsor-name {
    color: #FFFFFF;
    font-size: 32px;
    font-weight: 900;
    overflow-wrap: anywhere;
}

.hb-sponsor-caption {
    color: var(--hb-coral, #E8405E);
    font-weight: 800;
    font-size: 10px;
    letter-spacing: 3px;
    margin-top: 5px;
}

.hb-official-line {
    margin-top: 28px;
    color: var(--hb-silver, #B4B4B4);
    font-size: 13px;
    font-weight: 800;
    letter-spacing: 2px;
}

.hb-official-line strong {
    display: block;
    margin-top: 7px;
    color: var(--hb-coral, #E8405E);
    font-size: 30px;
    letter-spacing: 4px;
}

.hb-poster-tagline {
    display: inline-block;
    margin-top: 25px;
    padding: 13px 35px;
    border-radius: 35px;
    background: var(--hb-gradient, linear-gradient(135deg, #910329, #E8405E));
    color: #FFFFFF;
    font-weight: 900;
    font-size: 12px;
    letter-spacing: 2px;
}

.hb-poster-url {
    margin-top: 22px;
    font-size: 11px;
    color: var(--hb-silver, #B4B4B4);
    overflow-wrap: anywhere;
}

.hb-poster-actions {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 10px;
    max-width: 850px;
    margin: 25px auto;
}

@media (max-width: 576px) {
    #hb-sponsor-poster {
        padding: 22px 12px;
        border-radius: 18px;
    }

    .hb-brand-logo {
        width: 200px;
    }

    .hb-poster-title {
        font-size: 23px;
    }

    .hb-sponsor-name {
        font-size: 24px;
    }

    .hb-official-line strong {
        font-size: 23px;
    }

    .hb-poster-tagline {
        padding: 12px 20px;
        font-size: 10px;
    }
}

/* ==========================================
   ONE-PAGE A4 PRINT LAYOUT
========================================== */
@media print {
    @page {
        size: A4 portrait;
        margin: 6mm;
    }

    html,
    body {
        width: 100% !important;
        height: auto !important;
        min-height: 0 !important;
        margin: 0 !important;
        padding: 0 !important;
        overflow: visible !important;
        background: #FFFFFF !important;
    }

    body * {
        visibility: hidden !important;
    }

    #hb-poster-page,
    #hb-poster-page * {
        visibility: visible !important;
    }

    #hb-poster-page {
        position: absolute !important;
        top: 0 !important;
        left: 0 !important;
        width: 198mm !important;
        height: 285mm !important;
        margin: 0 !important;
        padding: 0 !important;
        display: block !important;
        overflow: hidden !important;
    }

    #hb-sponsor-poster {
        position: relative !important;
        top: auto !important;
        left: auto !important;
        width: 198mm !important;
        height: 285mm !important;
        min-height: 0 !important;
        max-width: none !important;
        margin: 0 !important;
        padding: 6mm 7mm !important;
        box-sizing: border-box !important;
        overflow: hidden !important;
        display: block !important;
        border: 1.5px solid var(--hb-coral, #E8405E) !important;
        border-radius: 7mm !important;
        box-shadow: none !important;
        page-break-inside: avoid !important;
        break-inside: avoid !important;
        page-break-after: avoid !important;
        background: linear-gradient(145deg, var(--hb-black, #030303), var(--hb-charcoal, #1A1A1D), var(--hb-surface, #0E0E11)) !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    #hb-sponsor-poster::before,
    #hb-sponsor-poster::after {
        display: block !important;
    }

    .hb-poster-content {
        position: relative !important;
        z-index: 2 !important;
        width: 100% !important;
        height: 100% !important;
        display: flex !important;
        flex-direction: column !important;
        align-items: center !important;
        justify-content: space-between !important;
        gap: 1mm !important;
        box-sizing: border-box !important;
    }

    .hb-poster-header,
    .hb-poster-badge,
    .hb-poster-title,
    .hb-poster-description,
    .hb-poster-qr,
    .hb-powered-label,
    .hb-sponsor-brand,
    .hb-official-line,
    .hb-poster-tagline {
        display: block !important;
        flex: 0 0 auto !important;
        visibility: visible !important;
        opacity: 1 !important;
        position: relative !important;
        margin-left: auto !important;
        margin-right: auto !important;
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }

    .hb-poster-header {
        width: 100% !important;
        margin-top: 0 !important;
        margin-bottom: 0 !important;
    }

    .hb-brand-logo {
        width: 42mm !important;
        max-width: 100% !important;
        max-height: 19mm !important;
        height: auto !important;
        margin: 0 auto !important;
        object-fit: contain !important;
    }

    .hb-brand-text {
        font-size: 19pt !important;
    }

    .hb-brand-tagline {
        font-size: 6pt !important;
        letter-spacing: 2px !important;
    }

    .hb-poster-badge {
        padding: 2mm 5mm !important;
        margin-top: 0 !important;
        margin-bottom: 0 !important;
        font-size: 7pt !important;
        letter-spacing: 1.5px !important;
    }

    .hb-poster-title {
        margin-top: 0 !important;
        margin-bottom: 0 !important;
        font-size: 17pt !important;
        line-height: 1.1 !important;
    }

    .hb-poster-description {
        margin-top: 0 !important;
        margin-bottom: 0 !important;
        font-size: 8pt !important;
        line-height: 1.2 !important;
    }

    .hb-poster-qr {
        width: 103mm !important;
        max-width: 103mm !important;
        padding: 2mm !important;
        margin-top: 0 !important;
        margin-bottom: 0 !important;
        border-radius: 3mm !important;
        box-shadow: none !important;
        background: #FFFFFF !important;
    }

    .hb-poster-qr img {
        display: block !important;
        width: 100% !important;
        max-width: 100% !important;
        height: auto !important;
        margin: 0 auto !important;
    }

    .hb-powered-label {
        padding: 2mm 7mm !important;
        margin-top: 0 !important;
        margin-bottom: 0 !important;
        font-size: 7pt !important;
        letter-spacing: 2px !important;
    }

    .hb-sponsor-brand {
        width: 125mm !important;
        max-width: 100% !important;
        padding: 3mm !important;
        margin-top: 0 !important;
        margin-bottom: 0 !important;
        border-radius: 4mm !important;
        background: var(--hb-charcoal, #1A1A1D) !important;
    }

    .hb-sponsor-logo {
        width: 17mm !important;
        height: 15mm !important;
        padding: 1mm !important;
        margin: 0 auto 1mm !important;
    }

    .hb-sponsor-fallback {
        width: 15mm !important;
        height: 15mm !important;
        margin: 0 auto 1mm !important;
        font-size: 15pt !important;
    }

    .hb-sponsor-name {
        font-size: 17pt !important;
        line-height: 1.15 !important;
    }

    .hb-sponsor-caption {
        margin-top: 1mm !important;
        font-size: 6pt !important;
        letter-spacing: 2px !important;
    }

    .hb-official-line {
        margin-top: 0 !important;
        margin-bottom: 0 !important;
        font-size: 7pt !important;
        line-height: 1.15 !important;
    }

    .hb-official-line strong {
        margin-top: 1mm !important;
        font-size: 16pt !important;
        letter-spacing: 3px !important;
    }

    .hb-poster-tagline {
        padding: 2.5mm 7mm !important;
        margin-top: 0 !important;
        margin-bottom: 0 !important;
        font-size: 7pt !important;
        letter-spacing: 1.5px !important;
    }

    .hb-poster-url,
    .hb-poster-actions {
        display: none !important;
        visibility: hidden !important;
    }
}
</style>

<div id="hb-poster-page">
    <section id="hb-sponsor-poster">
        <div class="hb-poster-content">

            <header class="hb-poster-header">
                <?php if (is_file($brandLogoPath)): ?>
                    <img
                        src="<?= $escape($brandLogoUrl) ?>"
                        alt="HB FITNESS Logo"
                        class="hb-brand-logo"
                    >
                <?php else: ?>
                    <div class="hb-brand-text">HB FITNESS</div>
                    <div class="hb-brand-tagline">TRAIN SMART. REUSE MORE.</div>
                <?php endif; ?>
            </header>

            <div class="hb-poster-badge">
                OFFICIAL SPONSOR QR CODE
            </div>

            <h1 class="hb-poster-title">SCAN &amp; DISCOVER</h1>

            <p class="hb-poster-description">
                Scan this QR Code to discover our official sponsor.
            </p>

            <div class="hb-poster-qr">
                <img
                    src="<?= $escape($qrImageUrl) ?>"
                    alt="QR Code for <?= $escape($sponsorName) ?>"
                >
            </div>

            <div class="hb-powered-label">POWERED BY</div>

            <div class="hb-sponsor-brand">
                <?php if ($sponsorLogoUrl !== ''): ?>
                    <img
                        src="<?= $escape($sponsorLogoUrl) ?>"
                        alt="<?= $escape($sponsorName) ?> Logo"
                        class="hb-sponsor-logo"
                    >
                <?php else: ?>
                    <div class="hb-sponsor-fallback">
                        <?= $escape($sponsorInitial) ?>
                    </div>
                <?php endif; ?>

                <div class="hb-sponsor-name">
                    <?= $escape($sponsorName) ?>
                </div>

                <div class="hb-sponsor-caption">OFFICIAL PARTNER</div>
            </div>

            <div class="hb-official-line">
                OFFICIAL SPONSOR OF
                <strong>HB FITNESS</strong>
            </div>

            <div class="hb-poster-tagline">
                TRAIN SMART. REUSE MORE.
            </div>

            <div class="hb-poster-url">
                <?= $escape($sponsorUrl) ?>
            </div>

        </div>
    </section>

    <div class="hb-poster-actions">
        <a href="<?= $escape($pngDownloadUrl) ?>" class="btn btn-hb-primary">
            Download PNG
        </a>

        <a href="<?= $escape($svgDownloadUrl) ?>" class="btn btn-hb-dark">
            Download SVG
        </a>

        <button type="button" class="btn btn-hb-primary" id="hb-print-poster">
            Print Poster / Save PDF
        </button>

        <a
            href="<?= $escape($sponsorUrl) ?>"
            target="_blank"
            rel="noopener noreferrer"
            class="btn btn-hb-dark"
        >
            Open Sponsor Page
        </a>

        <a href="index.php?action=admin_sponsors" class="btn btn-hb-dark">
            Back to Sponsors
        </a>
    </div>
</div>

<script nonce="<?= htmlspecialchars(function_exists('hb_csp_nonce') ? hb_csp_nonce() : '', ENT_QUOTES, 'UTF-8') ?>">
document.getElementById('hb-print-poster')?.addEventListener('click', function () {
    window.print();
});
</script>

<?php
$content = (string) ob_get_clean();
$pageHeading = tr('Sponsor QR Poster');
$title = tr('Sponsor QR Poster') . ' — ' . tr('HB FITNESS');
$currentPage = 'admin_sponsors';

require __DIR__ . '/../../layout_admin.php';
