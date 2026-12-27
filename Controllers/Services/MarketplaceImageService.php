<?php
declare(strict_types=1);

/**
 * Controllers/Services/MarketplaceImageService.php
 * Secure equipment image upload, GD re-encoding, validation, and containment-verified cleanup
 * for HB FITNESS Marketplace (`Views/assets/uploads/marketplace/`).
 */
final class MarketplaceImageService
{
    public const MAX_IMAGES_PER_LISTING = 5;
    public const MAX_FILE_BYTES = 5_242_880;        // 5 MB per image
    public const MAX_AGGREGATE_BYTES = 15_728_640;  // 15 MB per multi-file request
    public const MAX_DIMENSION = 4096;              // Max width or height in px
    public const MAX_DECODED_PIXELS = 16_777_216;   // 16 MP decoded pixel cap

    private const ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    private string $projectRoot;
    private string $uploadRelDir;
    private string $uploadAbsDir;

    public function __construct(?string $projectRoot = null, string $uploadRelDir = 'Views/assets/uploads/marketplace')
    {
        $this->projectRoot = rtrim(str_replace('\\', '/', $projectRoot ?? dirname(__DIR__, 2)), '/');
        $this->uploadRelDir = trim(str_replace('\\', '/', $uploadRelDir), '/');
        $this->uploadAbsDir = $this->projectRoot . '/' . $this->uploadRelDir;
    }

    /**
     * Normalizes a single or multi-file $_FILES entry into a flat list of valid upload descriptors.
     *
     * @return list<array{name:string,type:string,tmp_name:string,error:int,size:int}>
     */
    public function normalizeFilesArray(?array $fileField): array
    {
        if ($fileField === null || !isset($fileField['name'])) {
            return [];
        }
        if (!is_array($fileField['name'])) {
            if ((int)($fileField['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                return [];
            }
            return [[
                'name'     => (string)$fileField['name'],
                'type'     => (string)($fileField['type'] ?? ''),
                'tmp_name' => (string)($fileField['tmp_name'] ?? ''),
                'error'    => (int)($fileField['error'] ?? UPLOAD_ERR_NO_FILE),
                'size'     => (int)($fileField['size'] ?? 0),
            ]];
        }

        $normalized = [];
        $count = count($fileField['name']);
        for ($i = 0; $i < $count; $i++) {
            $err = (int)($fileField['error'][$i] ?? UPLOAD_ERR_NO_FILE);
            if ($err === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $normalized[] = [
                'name'     => (string)($fileField['name'][$i] ?? ''),
                'type'     => (string)($fileField['type'][$i] ?? ''),
                'tmp_name' => (string)($fileField['tmp_name'][$i] ?? ''),
                'error'    => $err,
                'size'     => (int)($fileField['size'][$i] ?? 0),
            ];
        }
        return $normalized;
    }

    /**
     * Validates, decodes, re-encodes (stripping EXIF/metadata & neutralizing polyglots),
     * and stores a batch of uploaded images into `uploads/marketplace/`.
     * On any failure, automatically deletes any files already written in this batch.
     *
     * @param list<array{name:string,type:string,tmp_name:string,error:int,size:int}> $files
     * @return list<string> Portable relative paths (`uploads/marketplace/mkt_<hex>.<ext>`)
     */
    public function processBatch(array $files, int $existingCount = 0, bool $allowNonUploadedTmpForCliTest = false): array
    {
        if ($files === []) {
            return [];
        }
        if ($existingCount + count($files) > self::MAX_IMAGES_PER_LISTING) {
            throw new DomainException('A listing can have at most 5 equipment images.');
        }

        $totalBytes = 0;
        foreach ($files as $file) {
            $totalBytes += max(0, (int)($file['size'] ?? 0));
        }
        if ($totalBytes > self::MAX_AGGREGATE_BYTES) {
            throw new DomainException('Total uploaded image size exceeds the 15 MB request limit.');
        }

        $savedPaths = [];
        try {
            foreach ($files as $file) {
                $savedPaths[] = $this->processSingle($file, $allowNonUploadedTmpForCliTest);
            }
            return $savedPaths;
        } catch (Throwable $e) {
            $this->deleteFiles($savedPaths);
            throw $e;
        }
    }

    /**
     * Validates and re-encodes a single uploaded equipment image.
     */
    public function processSingle(array $file, bool $allowNonUploadedTmpForCliTest = false): string
    {
        $error = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
                throw new DomainException('Each image must be 5 MB or smaller.');
            }
            throw new DomainException('The image could not be uploaded. Please try again.');
        }

        $tmpPath = (string)($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_file($tmpPath)) {
            throw new DomainException('Uploaded file is missing.');
        }
        if (!$allowNonUploadedTmpForCliTest && !is_uploaded_file($tmpPath)) {
            throw new DomainException('Invalid file upload source.');
        }

        $actualSize = (int)@filesize($tmpPath);
        if ($actualSize < 1 || $actualSize > self::MAX_FILE_BYTES) {
            throw new DomainException('Each image must be 5 MB or smaller.');
        }

        if (!class_exists('finfo')) {
            throw new RuntimeException('File verification service (fileinfo) is unavailable.');
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = strtolower(trim((string)$finfo->file($tmpPath)));
        if (!isset(self::ALLOWED_MIMES[$mime])) {
            throw new DomainException('Only JPEG, PNG, and WebP images are allowed.');
        }

        // Reject obvious embedded PHP/HTML script polyglot headers in raw bytes
        $headSample = (string)@file_get_contents($tmpPath, false, null, 0, 4096);
        if (preg_match('/<\?php|<\?=|<script\b|<svg\b/i', $headSample) === 1) {
            throw new DomainException('Rejected image containing disallowed script or markup payload.');
        }

        $imgInfo = @getimagesize($tmpPath);
        if ($imgInfo === false || empty($imgInfo[0]) || empty($imgInfo[1])) {
            throw new DomainException('The uploaded file is not a valid readable image.');
        }
        $width = (int)$imgInfo[0];
        $height = (int)$imgInfo[1];
        if ($width < 1 || $height < 1 || $width > self::MAX_DIMENSION || $height > self::MAX_DIMENSION) {
            throw new DomainException('Image dimensions must not exceed 4096x4096 pixels.');
        }
        if (($width * $height) > self::MAX_DECODED_PIXELS) {
            throw new DomainException('Image pixel resolution exceeds the 16-megapixel safety limit.');
        }

        if (!is_dir($this->uploadAbsDir) && !@mkdir($this->uploadAbsDir, 0775, true)) {
            throw new RuntimeException('Marketplace upload directory could not be created.');
        }

        $ext = self::ALLOWED_MIMES[$mime];
        $filename = 'mkt_' . bin2hex(random_bytes(16)) . '.' . $ext;
        $destAbs = $this->uploadAbsDir . '/' . $filename;
        $destRel = $this->uploadRelDir . '/' . $filename;

        // Decode and re-encode via GD to verify full image decodability & strip EXIF/metadata/polyglots
        if (!function_exists('imagecreatetruecolor')) {
            throw new RuntimeException('Image processing service (GD) is unavailable.');
        }

        $srcImg = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($tmpPath),
            'image/png'  => @imagecreatefrompng($tmpPath),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($tmpPath) : false,
            default      => false,
        };
        if ($srcImg === false) {
            throw new DomainException('The uploaded image is corrupted or could not be decoded.');
        }

        try {
            $dstImg = imagecreatetruecolor($width, $height);
            if ($dstImg === false) {
                throw new RuntimeException('Unable to allocate image buffer.');
            }
            if ($mime === 'image/png' || $mime === 'image/webp') {
                imagealphablending($dstImg, false);
                imagesavealpha($dstImg, true);
                $transparent = imagecolorallocatealpha($dstImg, 0, 0, 0, 127);
                imagefilledrectangle($dstImg, 0, 0, $width, $height, $transparent);
            }
            imagecopy($dstImg, $srcImg, 0, 0, 0, 0, $width, $height);

            $written = match ($mime) {
                'image/jpeg' => @imagejpeg($dstImg, $destAbs, 86),
                'image/png'  => @imagepng($dstImg, $destAbs, 6),
                'image/webp' => function_exists('imagewebp') ? @imagewebp($dstImg, $destAbs, 84) : false,
                default      => false,
            };
            imagedestroy($dstImg);

            if (!$written || !is_file($destAbs)) {
                @unlink($destAbs);
                throw new RuntimeException('Failed to store sanitized equipment image.');
            }
        } finally {
            imagedestroy($srcImg);
        }

        return $destRel;
    }

    /**
     * Safely deletes a stored Marketplace image ONLY if it resolves strictly inside `Views/assets/uploads/marketplace/`.
     * Also accepts legacy DB-stored `uploads/marketplace/<file>` paths by mapping them to `Views/assets/uploads/marketplace/<file>`.
     * Never deletes demo assets outside the upload directory or arbitrary paths.
     */
    public function deleteManagedFile(string $relativePath): bool
    {
        $clean = ltrim(str_replace('\\', '/', trim($relativePath)), '/');
        if ($clean === '' || str_contains($clean, '..')) {
            return false;
        }
        if (str_starts_with($clean, 'uploads/marketplace/') && $this->uploadRelDir === 'Views/assets/uploads/marketplace') {
            $clean = 'Views/assets/' . $clean;
        }
        if (!str_starts_with($clean, $this->uploadRelDir . '/')) {
            return false;
        }
        $baseReal = realpath($this->uploadAbsDir);
        $targetReal = realpath($this->projectRoot . '/' . $clean);
        if ($baseReal === false || $targetReal === false) {
            return false;
        }
        $normBase = rtrim(str_replace('\\', '/', $baseReal), '/') . '/';
        $normTarget = str_replace('\\', '/', $targetReal);
        if (!str_starts_with($normTarget, $normBase) || !is_file($targetReal)) {
            return false;
        }
        return @unlink($targetReal);
    }

    /**
     * @param list<string> $paths
     */
    public function deleteFiles(array $paths): void
    {
        foreach ($paths as $p) {
            $this->deleteManagedFile($p);
        }
    }
}
