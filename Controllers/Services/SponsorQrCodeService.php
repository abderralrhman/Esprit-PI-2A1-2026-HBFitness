<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/vendor/autoload.php';

require_once __DIR__ . '/../../Views/Components/HbCircularSvgRenderer.php';
require_once __DIR__ . '/../../Views/Components/HbCircularPngRenderer.php';

/**
 * Generates custom circular QR codes for HB FITNESS sponsors.
 */
final class SponsorQrCodeService
{
    private const QR_SIZE = 640;

    /**
     * Generate a circular QR code as PNG.
     */
    public function generatePng(string $url): string
    {
        $this->validateUrl($url);

        $renderer = new HbCircularPngRenderer();

        return $renderer->render($url, self::QR_SIZE);
    }

    /**
     * Generate a circular QR code as SVG.
     */
    public function generateSvg(string $url): string
    {
        $this->validateUrl($url);

        $renderer = new HbCircularSvgRenderer();

        return $renderer->render($url, self::QR_SIZE);
    }

    /**
     * Accept only valid HTTP or HTTPS URLs.
     */
    private function validateUrl(string $url): void
    {
        $scheme = strtolower(
            (string) parse_url($url, PHP_URL_SCHEME)
        );

        if (
            filter_var($url, FILTER_VALIDATE_URL) === false
            || !in_array($scheme, ['http', 'https'], true)
        ) {
            throw new InvalidArgumentException(
                'A valid HTTP or HTTPS URL is required.'
            );
        }
    }
}