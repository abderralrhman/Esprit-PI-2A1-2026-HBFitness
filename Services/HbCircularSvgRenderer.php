<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;

/**
 * Custom circular QR renderer for HB FITNESS.
 * PHP 8.1 compatible.
 */
final class HbCircularSvgRenderer
{
    private const QUIET_ZONE = 4;
    private const DARK_COLOR = '#7E1D49';
    private const LIGHT_COLOR = '#FFF4F8';

    /**
     * Generate a styled circular QR Code as SVG.
     */
    public function render(string $url, int $size = 640): string
    {
        $this->validateUrl($url);

        if ($size < 320 || $size > 1200) {
            throw new InvalidArgumentException(
                'QR size must be between 320 and 1200 pixels.'
            );
        }

        if (!function_exists('imagecreatefrompng')) {
            throw new RuntimeException('PHP GD extension is required.');
        }

        // Load QR matrix.
        $matrix = Encoder::encode(
            $url,
            ErrorCorrectionLevel::H()
        )->getMatrix();

        $width = $matrix->getWidth();
        $height = $matrix->getHeight();

        if ($width !== $height) {
            throw new RuntimeException('QR matrix must be square.');
        }

        $rows = $matrix->getArray();

        $totalModules = $width + (self::QUIET_ZONE * 2);
        $unit = $size / $totalModules;
        $offset = self::QUIET_ZONE * $unit;

        $alignmentCenters = $this->getAlignmentCenters($width);

        // ============================================
        // LOAD HB LOGO
        // ============================================

        $logoPath = dirname(__DIR__) .
            '/Views/assets/images/hb-qr-center-logo.png';

        if (!is_file($logoPath) || !is_readable($logoPath)) {
            throw new RuntimeException('HB QR logo not found.');
        }

        $logoInfo = getimagesize($logoPath);

        if (
            $logoInfo === false
            || ($logoInfo['mime'] ?? '') !== 'image/png'
        ) {
            throw new RuntimeException('HB QR logo must be a valid PNG.');
        }

        $logoImage = imagecreatefrompng($logoPath);

        if ($logoImage === false) {
            throw new RuntimeException('Unable to load HB logo.');
        }

        $logoContents = file_get_contents($logoPath);

        if ($logoContents === false) {
            imagedestroy($logoImage);

            throw new RuntimeException('Unable to read HB logo.');
        }

        $logoData = base64_encode($logoContents);

        $logoWidth = imagesx($logoImage);
        $logoHeight = imagesy($logoImage);

        // Logo is double the original size.
        $logoViewport = $unit * 12.4;

        // Preserve original logo proportions.
        $scale = min(
            $logoViewport / $logoWidth,
            $logoViewport / $logoHeight
        );

        $logoDisplayWidth = $logoWidth * $scale;
        $logoDisplayHeight = $logoHeight * $scale;

        $center = $size / 2;

        $logoX = $center - ($logoDisplayWidth / 2);
        $logoY = $center - ($logoDisplayHeight / 2);

        // ============================================
        // START SVG
        // ============================================

        $svg = sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" width="%d" height="%d" viewBox="0 0 %d %d">',
            $size,
            $size,
            $size,
            $size
        );

        $svg .= '<title>HB FITNESS Circular QR Code</title>';

        // Brand gradient.
        $svg .= '
        <defs>
            <linearGradient id="hbDots"
                x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#8F2457"/>
                <stop offset="100%" stop-color="#641638"/>
            </linearGradient>
        </defs>';

        // Background.
        $svg .= sprintf(
            '<rect width="%d" height="%d" fill="%s"/>',
            $size,
            $size,
            self::LIGHT_COLOR
        );

        // Decorative border.
        $svg .= sprintf(
            '<rect x="6" y="6" width="%d" height="%d"
                rx="28" fill="none"
                stroke="#E8B5CB" stroke-width="3"/>',
            $size - 12,
            $size - 12
        );

        // ============================================
        // DRAW QR MODULES
        // ============================================

        for ($y = 0; $y < $height; $y++) {

            for ($x = 0; $x < $width; $x++) {

                if ((int) $rows[$y][$x] !== 1) {
                    continue;
                }

                // Finder patterns are drawn separately.
                if ($this->isFinderModule($x, $y, $width)) {
                    continue;
                }

                $px = $offset + ($x * $unit);
                $py = $offset + ($y * $unit);

                // Remove QR modules hidden by the HB logo.
                // The transparent logo shape determines the cutout.
                if (
                    $this->moduleTouchesLogo(
                        $px,
                        $py,
                        $unit,
                        $logoImage,
                        $logoX,
                        $logoY,
                        $logoDisplayWidth,
                        $logoDisplayHeight
                    )
                ) {
                    continue;
                }

                $isTiming = ($x === 6 || $y === 6);

                $isAlignment = $this->isAlignmentModule(
                    $x,
                    $y,
                    $alignmentCenters,
                    $width
                );

                if ($isTiming || $isAlignment) {

                    // Preserve structural QR modules.
                    $svg .= sprintf(
                        '<rect x="%.3f" y="%.3f"
                            width="%.3f" height="%.3f"
                            fill="%s"/>',
                        $px,
                        $py,
                        $unit,
                        $unit,
                        self::DARK_COLOR
                    );

                } else {

                    // Circular modules.
                    $cx = $px + ($unit / 2);
                    $cy = $py + ($unit / 2);

                    $radius = $unit * 0.39;

                    $svg .= sprintf(
                        '<circle cx="%.3f" cy="%.3f"
                            r="%.3f" fill="url(#hbDots)"/>',
                        $cx,
                        $cy,
                        $radius
                    );
                }
            }
        }

        // ============================================
        // DRAW FINDER PATTERNS
        // ============================================

        $finderOrigins = [
            [0, 0],
            [$width - 7, 0],
            [0, $height - 7],
        ];

        foreach ($finderOrigins as [$fx, $fy]) {

            $x = $offset + ($fx * $unit);
            $y = $offset + ($fy * $unit);

            // Outer square.
            $svg .= sprintf(
                '<rect x="%.3f" y="%.3f"
                    width="%.3f" height="%.3f"
                    rx="%.3f" fill="%s"/>',
                $x,
                $y,
                $unit * 7,
                $unit * 7,
                $unit * 0.18,
                self::DARK_COLOR
            );

            // Middle square.
            $svg .= sprintf(
                '<rect x="%.3f" y="%.3f"
                    width="%.3f" height="%.3f"
                    rx="%.3f" fill="%s"/>',
                $x + $unit,
                $y + $unit,
                $unit * 5,
                $unit * 5,
                $unit * 0.12,
                self::LIGHT_COLOR
            );

            // Inner square.
            $svg .= sprintf(
                '<rect x="%.3f" y="%.3f"
                    width="%.3f" height="%.3f"
                    rx="%.3f" fill="%s"/>',
                $x + ($unit * 2),
                $y + ($unit * 2),
                $unit * 3,
                $unit * 3,
                $unit * 0.10,
                self::DARK_COLOR
            );
        }

        // ============================================
        // HB FITNESS LOGO - TRANSPARENT
        // ============================================

        $svg .= sprintf(
            '<image href="data:image/png;base64,%s"
                x="%.3f"
                y="%.3f"
                width="%.3f"
                height="%.3f"
                preserveAspectRatio="xMidYMid meet"/>',
            $logoData,
            $logoX,
            $logoY,
            $logoDisplayWidth,
            $logoDisplayHeight
        );

        imagedestroy($logoImage);

        $svg .= '</svg>';

        return $svg;
    }

    /**
     * Check whether a QR module intersects the visible logo.
     * Also adds a small invisible safety margin around the logo.
     */
    private function moduleTouchesLogo(
        float $moduleX,
        float $moduleY,
        float $moduleSize,
        GdImage $logoImage,
        float $logoX,
        float $logoY,
        float $logoDisplayWidth,
        float $logoDisplayHeight
    ): bool {

        $moduleRight = $moduleX + $moduleSize;
        $moduleBottom = $moduleY + $moduleSize;

        // Check intersection with logo viewport.
        $left = max($moduleX, $logoX);
        $top = max($moduleY, $logoY);

        $right = min(
            $moduleRight,
            $logoX + $logoDisplayWidth
        );

        $bottom = min(
            $moduleBottom,
            $logoY + $logoDisplayHeight
        );

        if ($left >= $right || $top >= $bottom) {
            return false;
        }

        $imageWidth = imagesx($logoImage);
        $imageHeight = imagesy($logoImage);

        $scaleX = $imageWidth / $logoDisplayWidth;
        $scaleY = $imageHeight / $logoDisplayHeight;

        // Small padding around visible logo pixels.
        $padding = max(
            3,
            (int) round(min($imageWidth, $imageHeight) * 0.008)
        );

        $pixelLeft = max(
            0,
            (int) floor(($left - $logoX) * $scaleX) - $padding
        );

        $pixelTop = max(
            0,
            (int) floor(($top - $logoY) * $scaleY) - $padding
        );

        $pixelRight = min(
            $imageWidth - 1,
            (int) ceil(($right - $logoX) * $scaleX) + $padding
        );

        $pixelBottom = min(
            $imageHeight - 1,
            (int) ceil(($bottom - $logoY) * $scaleY) + $padding
        );

        // Scan alpha pixels.
        $sampleStep = 4;

        for ($py = $pixelTop; $py <= $pixelBottom; $py += $sampleStep) {

            for ($px = $pixelLeft; $px <= $pixelRight; $px += $sampleStep) {

                $pixel = imagecolorat($logoImage, $px, $py);

                $color = imagecolorsforindex($logoImage, $pixel);

                $alpha = $color['alpha'] ?? 127;

                // Alpha 0 = opaque, alpha 127 = transparent.
                $opacity = 127 - $alpha;

                if ($opacity >= 20) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Identify the three finder pattern areas.
     */
    private function isFinderModule(
        int $x,
        int $y,
        int $dimension
    ): bool {
        return (
            ($x <= 6 && $y <= 6)
            || ($x >= $dimension - 7 && $y <= 6)
            || ($x <= 6 && $y >= $dimension - 7)
        );
    }

    /**
     * Calculate alignment pattern centers.
     */
    private function getAlignmentCenters(int $dimension): array
    {
        $version = intdiv($dimension - 17, 4);

        if ($version <= 1) {
            return [];
        }

        $count = intdiv($version, 7) + 2;

        $step = $version === 32
            ? 26
            : intdiv(
                $version * 4 + $count * 2 + 1,
                $count * 2 - 2
            ) * 2;

        $centers = array_fill(0, $count, 0);
        $centers[0] = 6;

        $position = $dimension - 7;

        for ($i = $count - 1; $i >= 1; $i--) {
            $centers[$i] = $position;
            $position -= $step;
        }

        return $centers;
    }

    /**
     * Identify alignment pattern modules.
     */
    private function isAlignmentModule(
        int $x,
        int $y,
        array $centers,
        int $dimension
    ): bool {

        foreach ($centers as $centerX) {

            foreach ($centers as $centerY) {

                if (
                    ($centerX === 6 && $centerY === 6)
                    || ($centerX === 6 && $centerY === $dimension - 7)
                    || ($centerX === $dimension - 7 && $centerY === 6)
                ) {
                    continue;
                }

                if (
                    abs($x - $centerX) <= 2
                    && abs($y - $centerY) <= 2
                ) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Validate the QR destination.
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