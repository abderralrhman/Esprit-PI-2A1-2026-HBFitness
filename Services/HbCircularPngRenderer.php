<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;

/**
 * Custom circular PNG QR renderer for HB FITNESS.
 * PHP 8.1 compatible.
 */
final class HbCircularPngRenderer
{
    private const QUIET_ZONE = 4;

    private const DARK_COLOR = '#7E1D49';
    private const LIGHT_COLOR = '#FFF4F8';
    private const BORDER_COLOR = '#E8B5CB';

    /**
     * Generate a branded circular QR code as PNG.
     */
    public function render(string $url, int $size = 640): string
    {
        $this->validateUrl($url);

        if ($size < 320 || $size > 1200) {
            throw new InvalidArgumentException(
                'QR size must be between 320 and 1200 pixels.'
            );
        }

        if (
            !extension_loaded('gd')
            || !function_exists('imagecreatetruecolor')
        ) {
            throw new RuntimeException('PHP GD extension is required.');
        }

        // ============================================
        // GENERATE QR MATRIX
        // ============================================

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
            throw new RuntimeException(
                'HB QR logo must be a valid PNG.'
            );
        }

        $logoImage = imagecreatefrompng($logoPath);

        if ($logoImage === false) {
            throw new RuntimeException('Unable to load HB logo.');
        }

        $logoWidth = imagesx($logoImage);
        $logoHeight = imagesy($logoImage);

        // Match the SVG logo size.
        $logoViewport = $unit * 12.4;

        // Preserve original proportions.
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
        // CREATE PNG CANVAS
        // ============================================

        $image = imagecreatetruecolor($size, $size);

        if ($image === false) {
            imagedestroy($logoImage);

            throw new RuntimeException(
                'Unable to create QR image.'
            );
        }

        imagealphablending($image, true);
        imagesavealpha($image, true);
        imageantialias($image, true);

        $background = imagecolorallocate(
            $image,
            255,
            244,
            248
        );

        $border = imagecolorallocate(
            $image,
            232,
            181,
            203
        );

        $structuralColor = imagecolorallocate(
            $image,
            126,
            29,
            73
        );

        // Background.
        imagefill($image, 0, 0, $background);

        // Decorative rounded border.
        $this->drawRoundedRectangleOutline(
            $image,
            6,
            6,
            $size - 7,
            $size - 7,
            28,
            $border,
            3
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

                // Remove QR modules behind visible HB logo pixels.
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
                    $this->drawSquare(
                        $image,
                        $px,
                        $py,
                        $unit,
                        $structuralColor
                    );

                } else {

                    // Circular modules with HB gradient.
                    $cx = $px + ($unit / 2);
                    $cy = $py + ($unit / 2);

                    $radius = $unit * 0.39;

                    $dotColor = $this->getGradientColor(
                        $image,
                        $cx,
                        $cy,
                        $size
                    );

                    imagefilledellipse(
                        $image,
                        (int) round($cx),
                        (int) round($cy),
                        max(1, (int) round($radius * 2)),
                        max(1, (int) round($radius * 2)),
                        $dotColor
                    );
                }
            }
        }

        // ============================================
        // DRAW THREE FINDER PATTERNS
        // ============================================

        $finderOrigins = [
            [0, 0],
            [$width - 7, 0],
            [0, $height - 7],
        ];

        foreach ($finderOrigins as [$fx, $fy]) {

            $x = $offset + ($fx * $unit);
            $y = $offset + ($fy * $unit);

            // Outer shape.
            $this->drawFilledRoundedRectangle(
                $image,
                $x,
                $y,
                $unit * 7,
                $unit * 7,
                $unit * 0.18,
                $structuralColor
            );

            // Middle background.
            $this->drawFilledRoundedRectangle(
                $image,
                $x + $unit,
                $y + $unit,
                $unit * 5,
                $unit * 5,
                $unit * 0.12,
                $background
            );

            // Inner shape.
            $this->drawFilledRoundedRectangle(
                $image,
                $x + ($unit * 2),
                $y + ($unit * 2),
                $unit * 3,
                $unit * 3,
                $unit * 0.10,
                $structuralColor
            );
        }

        // ============================================
        // DRAW TRANSPARENT HB LOGO
        // ============================================

        imagealphablending($image, true);

        $logoCopied = imagecopyresampled(
            $image,
            $logoImage,
            (int) round($logoX),
            (int) round($logoY),
            0,
            0,
            (int) round($logoDisplayWidth),
            (int) round($logoDisplayHeight),
            $logoWidth,
            $logoHeight
        );

        imagedestroy($logoImage);

        if (!$logoCopied) {
            imagedestroy($image);

            throw new RuntimeException(
                'Unable to place HB logo on QR code.'
            );
        }

        // ============================================
        // EXPORT PNG
        // ============================================

        ob_start();

        $success = imagepng($image);

        $png = ob_get_clean();

        imagedestroy($image);

        if (!$success || !is_string($png)) {
            throw new RuntimeException(
                'Unable to generate PNG image.'
            );
        }

        return $png;
    }

    /**
     * Draw a square QR module.
     */
    private function drawSquare(
        GdImage $image,
        float $x,
        float $y,
        float $unit,
        int $color
    ): void {
        $left = (int) floor($x);
        $top = (int) floor($y);

        $right = (int) ceil($x + $unit) - 1;
        $bottom = (int) ceil($y + $unit) - 1;

        imagefilledrectangle(
            $image,
            $left,
            $top,
            max($left, $right),
            max($top, $bottom),
            $color
        );
    }

    /**
     * Generate a diagonal Burgundy gradient.
     */
    private function getGradientColor(
        GdImage $image,
        float $x,
        float $y,
        int $size
    ): int {

        $start = [143, 36, 87];
        $end = [100, 22, 56];

        $factor = min(
            1,
            max(0, ($x + $y) / (2 * $size))
        );

        $red = (int) round(
            $start[0] + (($end[0] - $start[0]) * $factor)
        );

        $green = (int) round(
            $start[1] + (($end[1] - $start[1]) * $factor)
        );

        $blue = (int) round(
            $start[2] + (($end[2] - $start[2]) * $factor)
        );

        return imagecolorallocate(
            $image,
            $red,
            $green,
            $blue
        );
    }

    /**
     * Draw a filled rounded rectangle.
     */
    private function drawFilledRoundedRectangle(
        GdImage $image,
        float $x,
        float $y,
        float $width,
        float $height,
        float $radius,
        int $color
    ): void {

        $left = (int) round($x);
        $top = (int) round($y);

        $right = (int) round($x + $width);
        $bottom = (int) round($y + $height);

        $r = max(1, (int) round($radius));

        imagefilledrectangle(
            $image,
            $left + $r,
            $top,
            $right - $r,
            $bottom,
            $color
        );

        imagefilledrectangle(
            $image,
            $left,
            $top + $r,
            $right,
            $bottom - $r,
            $color
        );

        imagefilledellipse(
            $image,
            $left + $r,
            $top + $r,
            $r * 2,
            $r * 2,
            $color
        );

        imagefilledellipse(
            $image,
            $right - $r,
            $top + $r,
            $r * 2,
            $r * 2,
            $color
        );

        imagefilledellipse(
            $image,
            $left + $r,
            $bottom - $r,
            $r * 2,
            $r * 2,
            $color
        );

        imagefilledellipse(
            $image,
            $right - $r,
            $bottom - $r,
            $r * 2,
            $r * 2,
            $color
        );
    }

    /**
     * Draw rounded rectangle outline.
     */
    private function drawRoundedRectangleOutline(
        GdImage $image,
        int $left,
        int $top,
        int $right,
        int $bottom,
        int $radius,
        int $color,
        int $thickness
    ): void {

        imagesetthickness($image, $thickness);

        // Straight sections.
        imageline(
            $image,
            $left + $radius,
            $top,
            $right - $radius,
            $top,
            $color
        );

        imageline(
            $image,
            $right,
            $top + $radius,
            $right,
            $bottom - $radius,
            $color
        );

        imageline(
            $image,
            $right - $radius,
            $bottom,
            $left + $radius,
            $bottom,
            $color
        );

        imageline(
            $image,
            $left,
            $bottom - $radius,
            $left,
            $top + $radius,
            $color
        );

        // Rounded corners.
        imagearc(
            $image,
            $left + $radius,
            $top + $radius,
            $radius * 2,
            $radius * 2,
            180,
            270,
            $color
        );

        imagearc(
            $image,
            $right - $radius,
            $top + $radius,
            $radius * 2,
            $radius * 2,
            270,
            360,
            $color
        );

        imagearc(
            $image,
            $right - $radius,
            $bottom - $radius,
            $radius * 2,
            $radius * 2,
            0,
            90,
            $color
        );

        imagearc(
            $image,
            $left + $radius,
            $bottom - $radius,
            $radius * 2,
            $radius * 2,
            90,
            180,
            $color
        );

        imagesetthickness($image, 1);
    }

    /**
     * Remove QR modules behind the visible logo.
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

        $left = max($moduleX, $logoX);
        $top = max($moduleY, $logoY);

        $right = min(
            $moduleX + $moduleSize,
            $logoX + $logoDisplayWidth
        );

        $bottom = min(
            $moduleY + $moduleSize,
            $logoY + $logoDisplayHeight
        );

        if ($left >= $right || $top >= $bottom) {
            return false;
        }

        $imageWidth = imagesx($logoImage);
        $imageHeight = imagesy($logoImage);

        $scaleX = $imageWidth / $logoDisplayWidth;
        $scaleY = $imageHeight / $logoDisplayHeight;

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

        // Inspect alpha pixels.
        for ($py = $pixelTop; $py <= $pixelBottom; $py += 2) {

            for ($px = $pixelLeft; $px <= $pixelRight; $px += 2) {

                $pixel = imagecolorat(
                    $logoImage,
                    $px,
                    $py
                );

                $color = imagecolorsforindex(
                    $logoImage,
                    $pixel
                );

                $alpha = $color['alpha'] ?? 127;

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