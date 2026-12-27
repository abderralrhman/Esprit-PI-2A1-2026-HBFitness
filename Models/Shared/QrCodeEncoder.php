<?php
declare(strict_types=1);

/**
 * Models/Shared/QrCodeEncoder.php
 * Pure-PHP ISO/IEC 18004 QR Code encoder (Byte mode, ECC Level M, Versions 1-6).
 * Generates standards-compliant scannable QR matrices and SVG markup locally
 * with zero external API calls or paid dependencies.
 */
final class QrCodeEncoder
{
    /**
     * Version parameters for ECC Level M:
     * [totalCodewords, dataCodewords, ecPerBlock, numBlocks, alignmentCoords]
     */
    private const VERSIONS_M = [
        1 => [26,  16, 10, 1, []],
        2 => [44,  28, 16, 1, [6, 18]],
        3 => [70,  44, 26, 1, [6, 22]],
        4 => [100, 64, 18, 2, [6, 26]],
        5 => [134, 86, 24, 2, [6, 30]],
        6 => [172, 108, 16, 4, [6, 34]],
    ];

    /**
     * Encodes a UTF-8/ASCII payload into a 2D boolean QR matrix (true = dark module).
     * @return array<int, array<int, bool>>
     */
    public static function encodeMatrix(string $payload): array
    {
        $bytes = array_values(unpack('C*', $payload) ?: []);
        $len = count($bytes);

        // Pick smallest version (1..6) whose byte-mode capacity fits $len
        $version = null;
        foreach (self::VERSIONS_M as $v => $cfg) {
            // Byte mode overhead: 4-bit mode + 8-bit char count = 12 bits (+4 terminator = 2 bytes)
            $maxBytes = $cfg[1] - 2;
            if ($len <= $maxBytes) {
                $version = $v;
                break;
            }
        }
        if ($version === null) {
            throw new InvalidArgumentException('QR payload exceeds supported Version 6-M byte capacity (106 bytes).');
        }

        [, $dataCw, $ecPerBlock, $numBlocks, $alignCoords] = self::VERSIONS_M[$version];
        $size = 17 + 4 * $version;

        // 1. Build bit stream (Mode 0100 = Byte, 8-bit length, payload bytes, terminator, padding)
        $bits = [];
        self::pushBits($bits, 0b0100, 4);
        self::pushBits($bits, $len, 8);
        foreach ($bytes as $b) {
            self::pushBits($bits, $b, 8);
        }
        $maxBits = $dataCw * 8;
        $termLen = min(4, $maxBits - count($bits));
        self::pushBits($bits, 0, $termLen);
        while (count($bits) % 8 !== 0) {
            $bits[] = 0;
        }
        $padBytes = [0xEC, 0x11];
        $padIdx = 0;
        while (count($bits) < $maxBits) {
            self::pushBits($bits, $padBytes[$padIdx % 2], 8);
            $padIdx++;
        }

        // Convert bits to data codewords
        $data = [];
        for ($i = 0; $i < $maxBits; $i += 8) {
            $val = 0;
            for ($b = 0; $b < 8; $b++) {
                $val = ($val << 1) | $bits[$i + $b];
            }
            $data[] = $val;
        }

        // 2. Split into RS blocks & compute Reed-Solomon EC codewords
        $blockSize = intdiv($dataCw, $numBlocks);
        $dataBlocks = [];
        $ecBlocks = [];
        $gen = self::rsGenerator($ecPerBlock);
        for ($b = 0; $b < $numBlocks; $b++) {
            $blk = array_slice($data, $b * $blockSize, $blockSize);
            $dataBlocks[] = $blk;
            $ecBlocks[] = self::rsRemainder($blk, $gen);
        }

        // Interleave data codewords, then EC codewords
        $finalCodewords = [];
        for ($i = 0; $i < $blockSize; $i++) {
            for ($b = 0; $b < $numBlocks; $b++) {
                $finalCodewords[] = $dataBlocks[$b][$i];
            }
        }
        for ($i = 0; $i < $ecPerBlock; $i++) {
            for ($b = 0; $b < $numBlocks; $b++) {
                $finalCodewords[] = $ecBlocks[$b][$i];
            }
        }

        // 3. Place function patterns (finder, separators, alignment, timing, dark module, format reserve)
        $modules = array_fill(0, $size, array_fill(0, $size, false));
        $isFunc  = array_fill(0, $size, array_fill(0, $size, false));

        self::drawFinder($modules, $isFunc, 0, 0, $size);
        self::drawFinder($modules, $isFunc, 0, $size - 7, $size);
        self::drawFinder($modules, $isFunc, $size - 7, 0, $size);

        // Timing patterns
        for ($i = 8; $i < $size - 8; $i++) {
            $dark = ($i % 2 === 0);
            $modules[6][$i] = $dark; $isFunc[6][$i] = true;
            $modules[$i][6] = $dark; $isFunc[$i][6] = true;
        }

        // Alignment patterns (Versions 2..6)
        foreach ($alignCoords as $r) {
            foreach ($alignCoords as $c) {
                if (($r === 6 && $c === 6) || ($r === 6 && $c === $size - 7) || ($r === $size - 7 && $c === 6)) {
                    continue;
                }
                for ($dr = -2; $dr <= 2; $dr++) {
                    for ($dc = -2; $dc <= 2; $dc++) {
                        $dist = max(abs($dr), abs($dc));
                        $modules[$r + $dr][$c + $dc] = ($dist !== 1);
                        $isFunc[$r + $dr][$c + $dc] = true;
                    }
                }
            }
        }

        // Reserve format information areas + fixed dark module
        for ($i = 0; $i <= 8; $i++) {
            if ($i !== 6) {
                $isFunc[8][$i] = true;
                $isFunc[$i][8] = true;
            }
        }
        for ($i = $size - 8; $i < $size; $i++) {
            $isFunc[8][$i] = true;
            $isFunc[$i][8] = true;
        }
        $modules[$size - 8][8] = true;
        $isFunc[$size - 8][8] = true;

        // 4. Place data + EC bits in standard upward/downward zigzag
        $allBits = [];
        foreach ($finalCodewords as $cw) {
            for ($b = 7; $b >= 0; $b--) {
                $allBits[] = (($cw >> $b) & 1) === 1;
            }
        }
        $bitIdx = 0;
        $up = true;
        for ($right = $size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            for ($vert = 0; $vert < $size; $vert++) {
                $r = $up ? ($size - 1 - $vert) : $vert;
                for ($j = 0; $j < 2; $j++) {
                    $c = $right - $j;
                    if (!$isFunc[$r][$c]) {
                        $modules[$r][$c] = $bitIdx < count($allBits) ? $allBits[$bitIdx] : false;
                        $bitIdx++;
                    }
                }
            }
            $up = !$up;
        }

        // 5. Evaluate all 8 masks and choose lowest penalty score
        $bestMask = 0;
        $bestScore = PHP_INT_MAX;
        $bestGrid = $modules;
        for ($mask = 0; $mask < 8; $mask++) {
            $grid = self::applyMask($modules, $isFunc, $mask, $size);
            self::drawFormatBits($grid, $mask, $size);
            $score = self::penaltyScore($grid, $size);
            if ($score < $bestScore) {
                $bestScore = $score;
                $bestMask = $mask;
                $bestGrid = $grid;
            }
        }
        unset($bestMask);

        return $bestGrid;
    }

    /**
     * Renders a standards-compliant ISO/IEC 18004 QR Code as an inline SVG with 4-module quiet zone.
     */
    public static function renderSvg(string $payload, int $modulePx = 6, int $quietZone = 4): string
    {
        $matrix = self::encodeMatrix($payload);
        $n = count($matrix);
        $dim = ($n + 2 * $quietZone) * $modulePx;

        $path = '';
        for ($r = 0; $r < $n; $r++) {
            for ($c = 0; $c < $n; $c++) {
                if ($matrix[$r][$c]) {
                    $x = ($c + $quietZone) * $modulePx;
                    $y = ($r + $quietZone) * $modulePx;
                    $path .= "M{$x},{$y}h{$modulePx}v{$modulePx}h-{$modulePx}z";
                }
            }
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $dim . ' ' . $dim
            . '" width="' . $dim . '" height="' . $dim
            . '" shape-rendering="crispEdges" role="img" aria-label="QR Check-in Pass">'
            . '<rect width="100%" height="100%" fill="#ffffff"/>'
            . '<path d="' . $path . '" fill="#000000"/>'
            . '</svg>';
    }

    private static function pushBits(array &$bits, int $val, int $len): void
    {
        for ($i = $len - 1; $i >= 0; $i--) {
            $bits[] = ($val >> $i) & 1;
        }
    }

    private static function gfMul(int $a, int $b): int
    {
        $res = 0;
        for ($i = 0; $i < 8; $i++) {
            if (($b & 1) !== 0) {
                $res ^= $a;
            }
            $hi = ($a & 0x80) !== 0;
            $a = ($a << 1) & 0xFF;
            if ($hi) {
                $a ^= 0x1D;
            }
            $b >>= 1;
        }
        return $res;
    }

    /** @return array<int, int> */
    private static function rsGenerator(int $degree): array
    {
        $poly = [1];
        $root = 1;
        for ($i = 0; $i < $degree; $i++) {
            $next = array_fill(0, count($poly) + 1, 0);
            for ($j = 0; $j < count($poly); $j++) {
                $next[$j] ^= $poly[$j];
                $next[$j + 1] ^= self::gfMul($poly[$j], $root);
            }
            $poly = $next;
            $root = self::gfMul($root, 2);
        }
        return $poly;
    }

    /** @return array<int, int> */
    private static function rsRemainder(array $data, array $gen): array
    {
        $deg = count($gen) - 1;
        $rem = array_fill(0, $deg, 0);
        foreach ($data as $byte) {
            $factor = $byte ^ array_shift($rem);
            $rem[] = 0;
            if ($factor !== 0) {
                for ($i = 0; $i < $deg; $i++) {
                    $rem[$i] ^= self::gfMul($gen[$i + 1], $factor);
                }
            }
        }
        return $rem;
    }

    private static function drawFinder(array &$modules, array &$isFunc, int $top, int $left, int $size): void
    {
        for ($dr = -1; $dr <= 7; $dr++) {
            for ($dc = -1; $dc <= 7; $dc++) {
                $r = $top + $dr;
                $c = $left + $dc;
                if ($r < 0 || $r >= $size || $c < 0 || $c >= $size) {
                    continue;
                }
                $inOuter = ($dr >= 0 && $dr <= 6 && $dc >= 0 && $dc <= 6);
                $dark = $inOuter && (
                    $dr === 0 || $dr === 6 || $dc === 0 || $dc === 6
                    || ($dr >= 2 && $dr <= 4 && $dc >= 2 && $dc <= 4)
                );
                $modules[$r][$c] = $dark;
                $isFunc[$r][$c] = true;
            }
        }
    }

    private static function applyMask(array $modules, array $isFunc, int $mask, int $size): array
    {
        $grid = $modules;
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if ($isFunc[$r][$c]) {
                    continue;
                }
                $invert = match ($mask) {
                    0 => ($r + $c) % 2 === 0,
                    1 => $r % 2 === 0,
                    2 => $c % 3 === 0,
                    3 => ($r + $c) % 3 === 0,
                    4 => (intdiv($r, 2) + intdiv($c, 3)) % 2 === 0,
                    5 => (($r * $c) % 2) + (($r * $c) % 3) === 0,
                    6 => ((($r * $c) % 2) + (($r * $c) % 3)) % 2 === 0,
                    7 => ((($r + $c) % 2) + (($r * $c) % 3)) % 2 === 0,
                };
                if ($invert) {
                    $grid[$r][$c] = !$grid[$r][$c];
                }
            }
        }
        return $grid;
    }

    private static function drawFormatBits(array &$grid, int $mask, int $size): void
    {
        // ECC Level M = 00
        $data = (0b00 << 3) | $mask;
        $rem = $data;
        for ($i = 0; $i < 10; $i++) {
            $rem = ($rem << 1) ^ ((($rem >> 9) & 1) * 0x537);
        }
        $bits = (($data << 10) | $rem) ^ 0x5412;

        // First copy (top-left)
        for ($i = 0; $i <= 5; $i++) {
            $grid[8][$i] = (($bits >> (14 - $i)) & 1) === 1;
        }
        $grid[8][7] = (($bits >> 8) & 1) === 1;
        $grid[8][8] = (($bits >> 7) & 1) === 1;
        $grid[7][8] = (($bits >> 6) & 1) === 1;
        for ($i = 0; $i <= 5; $i++) {
            $grid[5 - $i][8] = (($bits >> (5 - $i)) & 1) === 1;
        }

        // Second copy (bottom-left & top-right)
        for ($i = 0; $i <= 6; $i++) {
            $grid[$size - 1 - $i][8] = (($bits >> (14 - $i)) & 1) === 1;
        }
        for ($i = 0; $i <= 7; $i++) {
            $grid[8][$size - 8 + $i] = (($bits >> (7 - $i)) & 1) === 1;
        }
    }

    private static function penaltyScore(array $grid, int $size): int
    {
        $penalty = 0;
        for ($r = 0; $r < $size; $r++) {
            $runH = 1; $runV = 1;
            for ($c = 1; $c < $size; $c++) {
                if ($grid[$r][$c] === $grid[$r][$c - 1]) {
                    $runH++;
                } else {
                    if ($runH >= 5) $penalty += 3 + ($runH - 5);
                    $runH = 1;
                }
                if ($grid[$c][$r] === $grid[$c - 1][$r]) {
                    $runV++;
                } else {
                    if ($runV >= 5) $penalty += 3 + ($runV - 5);
                    $runV = 1;
                }
            }
            if ($runH >= 5) $penalty += 3 + ($runH - 5);
            if ($runV >= 5) $penalty += 3 + ($runV - 5);
        }
        return $penalty;
    }
}
