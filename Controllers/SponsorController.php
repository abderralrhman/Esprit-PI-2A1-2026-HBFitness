<?php
declare(strict_types=1);

require_once __DIR__ . '/EventModuleRequest.php';
require_once __DIR__ . '/../Models/SponsorRepository.php';
require_once __DIR__ . '/../Services/SponsorQrCodeService.php';

/** Handles the Backoffice sponsor list, editor, and delete action. */
final class SponsorController
{
    public function __construct(private AuthController $auth, private SponsorRepository $sponsors)
    {
    }

    public function handle(string $action, ?string $flashMessage, string $flashType): void
{
    $currentUser = null;

    try {
        // Public sponsor profile (opened through the QR code)
        if ($action === 'sponsor') {
            EventModuleRequest::allow('GET');

            $currentUser = $this->auth->getCurrentUser();

            $sponsorId = EventModuleRequest::id();
            $sponsor = $this->find($sponsorId);

            $events = $this->sponsors->eventsForSponsor($sponsorId);

            $currentPage = 'sponsor';

            require __DIR__ . '/../Views/Frontoffice/sponsors/show.php';
            return;
        }

        // All remaining sponsor actions require administrator access.
        $currentUser = $this->auth->requireRole('admin');
        $currentPage = $action;
        $csrfToken = $this->auth->getCsrfToken();

        switch ($action) {
               case 'admin_sponsors':
    EventModuleRequest::allow('GET');

    $sponsors = $this->sponsors->listWithEventCounts();

    // Load events and registration details for each sponsor.
    foreach ($sponsors as $index => $entry) {
        $sponsors[$index]['events'] = $this->sponsors->eventsForSponsor(
            $entry['sponsor']->getId()
        );
    }

    require __DIR__ . '/../Views/Backoffice/sponsors/index.php';
    return;

                    case 'admin_sponsor_qr':
    EventModuleRequest::allow('GET');

    $sponsorId = EventModuleRequest::id();
    $sponsor = $this->find($sponsorId);

    $sponsorUrl = $this->buildSponsorUrl($sponsorId);

    $qrImageUrl = $this->qrEndpointUrl($sponsorId, 'png');
    $pngDownloadUrl = $this->qrEndpointUrl($sponsorId, 'png', true);
    $svgDownloadUrl = $this->qrEndpointUrl($sponsorId, 'svg', true);

    require __DIR__ . '/../Views/Backoffice/sponsors/qr.php';
    return;


case 'admin_sponsor_qr_image':
    EventModuleRequest::allow('GET');

    $sponsorId = EventModuleRequest::id();
    $this->find($sponsorId);

    $sponsorUrl = $this->buildSponsorUrl($sponsorId);

    $format = strtolower((string) ($_GET['format'] ?? 'png'));
    $download = ($_GET['download'] ?? '') === '1';

    $qrService = new SponsorQrCodeService();

    if ($format === 'png') {
        $image = $qrService->generatePng($sponsorUrl);
        $contentType = 'image/png';
        $extension = 'png';

    } elseif ($format === 'svg') {
        $image = $qrService->generateSvg($sponsorUrl);
        $contentType = 'image/svg+xml';
        $extension = 'svg';

    } else {
        EventModuleRequest::fail(400, 'Unsupported QR format.', $currentUser);
    }

    header('Content-Type: ' . $contentType);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store');

    if ($download) {
        header(
            'Content-Disposition: attachment; filename="sponsor-' .
            $sponsorId . '-qr.' . $extension . '"'
        );
    }

    header('Content-Length: ' . strlen($image));

    echo $image;
    exit;

                case 'admin_delete_sponsor':
                    EventModuleRequest::allow('POST');
                    EventModuleRequest::requireCsrf($this->auth, $currentUser);
                    $this->delete(EventModuleRequest::id());

                case 'admin_create_sponsor':
case 'admin_update_sponsor':

    $method = EventModuleRequest::allow('GET', 'POST');

    $sponsor = $action === 'admin_create_sponsor'
        ? new Sponsor()
        : $this->find(EventModuleRequest::id());

    $errors = [];

    $values = [
        'name' => $sponsor->getName(),
        'logo' => $sponsor->getLogo() ?? '',
        'website' => $sponsor->getWebsite() ?? '',
        'contact_email' => $sponsor->getContactEmail() ?? '',
    ];

    if ($method === 'POST') {

        EventModuleRequest::requireCsrf($this->auth, $currentUser);

        $values = EventModuleRequest::values($values, $errors);

        // Remove the existing logo when requested,
        // unless a replacement image was uploaded.
        if (
            ($_POST['remove_logo'] ?? '') === '1'
            && !$this->hasSponsorLogoUpload()
        ) {
            $values['logo'] = '';
        }

        // Validate normal form fields.
        $errors += $this->validate($values);

        // Validate uploaded image.
        $errors += $this->validateSponsorLogoUpload();

        if ($errors === []) {

            $newLogoPath = null;

            // Store new uploaded image.
            if ($this->hasSponsorLogoUpload()) {

                $newLogoPath = $this->storeSponsorLogo($errors);

                if ($newLogoPath !== null) {
                    $values['logo'] = $newLogoPath;
                }
            }

            if ($errors === []) {

                $this->save(
                    $sponsor->getId(),
                    $values,
                    $sponsor->getLogo(),
                    $newLogoPath
                );

            }
        }

        http_response_code(422);
    }

    require __DIR__ . '/../Views/Backoffice/sponsors/form.php';
    return;
                    $method = EventModuleRequest::allow('GET', 'POST');
                    $sponsor = $action === 'admin_create_sponsor' ? new Sponsor() : $this->find(EventModuleRequest::id());
                    $errors = [];
                    $values = [
                        'name' => $sponsor->getName(),
                        'logo' => $sponsor->getLogo() ?? '',
                        'website' => $sponsor->getWebsite() ?? '',
                        'contact_email' => $sponsor->getContactEmail() ?? '',
                    ];
                    if ($method === 'POST') {
                        EventModuleRequest::requireCsrf($this->auth, $currentUser);
                        $values = EventModuleRequest::values($values, $errors);
                        $errors += $this->validate($values);
                        if ($errors === []) {
                            $this->save($sponsor->getId(), $values);
                        }
                        http_response_code(422);
                    }
                    require __DIR__ . '/../Views/Backoffice/sponsors/form.php';
                    return;
            }
        } catch (OutOfBoundsException $error) {
            EventModuleRequest::fail(404, $error->getMessage(), $currentUser);
        }
    }

    private function find(int $id): Sponsor
    {
        return $this->sponsors->find($id) ?? throw new OutOfBoundsException('Sponsor not found.');
    }

    /**
 * Build the absolute public URL of a sponsor.
 */
/**
 * Build the absolute public URL of a sponsor.
 */
/**
 * Build the absolute URL of a sponsor using the current host.
 */
private function buildSponsorUrl(int $id): string
{
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    // Validate the host to prevent malformed URLs.
    if (!preg_match('/^(?:[A-Za-z0-9.-]+|\[[0-9A-Fa-f:]+\])(?::\d{1,5})?$/', $host)) {
        $host = 'localhost';
    }

    // Detect HTTP or HTTPS automatically.
    $scheme = (
        !empty($_SERVER['HTTPS']) &&
        $_SERVER['HTTPS'] !== 'off'
    ) ? 'https' : 'http';

    // Detect the project folder automatically.
    $scriptName = str_replace(
        '\\',
        '/',
        $_SERVER['SCRIPT_NAME'] ?? '/index.php'
    );

    $basePath = rtrim(dirname($scriptName), '/');

    $baseUrl = $scheme . '://' . $host . $basePath;

    return $baseUrl . '/index.php?' .
        http_build_query(
            [
                'action' => 'sponsor',
                'id' => $id
            ],
            '',
            '&',
            PHP_QUERY_RFC3986
        );
}

/**
 * Build the internal QR image endpoint URL.
 */
private function qrEndpointUrl(
    int $id,
    string $format,
    bool $download = false
): string {
    $parameters = [
        'action' => 'admin_sponsor_qr_image',
        'id' => $id,
        'format' => $format,
    ];

    if ($download) {
        $parameters['download'] = '1';
    }

    return 'index.php?' . http_build_query($parameters);
}

/**
 * Check whether a sponsor logo file was submitted.
 */
private function hasSponsorLogoUpload(): bool
{
    return isset($_FILES['logo_file'])
        && is_array($_FILES['logo_file'])
        && (int) ($_FILES['logo_file']['error'] ?? UPLOAD_ERR_NO_FILE)
            !== UPLOAD_ERR_NO_FILE;
}


/**
 * Validate uploaded sponsor logo.
 *
 * Accepted formats: PNG, JPEG and WEBP.
 * Maximum file size: 3 MB.
 */
private function validateSponsorLogoUpload(): array
{
    $file = $_FILES['logo_file'] ?? null;

    if (
        !is_array($file)
        || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE
    ) {
        return [];
    }

    if ((int) $file['error'] !== UPLOAD_ERR_OK) {
        return [
            'logo' => 'The image upload failed. Please try again.'
        ];
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    $fileSize = (int) ($file['size'] ?? 0);

    if (!is_uploaded_file($tmpPath)) {
        return [
            'logo' => 'Invalid uploaded image.'
        ];
    }

    if ($fileSize <= 0 || $fileSize > 3 * 1024 * 1024) {
        return [
            'logo' => 'The logo must not exceed 3 MB.'
        ];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmpPath);

    $allowedTypes = [
        'image/png',
        'image/jpeg',
        'image/webp',
    ];

    if (!in_array($mime, $allowedTypes, true)) {
        return [
            'logo' => 'Choose a PNG, JPG or WEBP image.'
        ];
    }

    $imageInfo = @getimagesize($tmpPath);

    if (
        $imageInfo === false
        || ($imageInfo['mime'] ?? '') !== $mime
        || $imageInfo[0] > 6000
        || $imageInfo[1] > 6000
        || ($imageInfo[0] * $imageInfo[1]) > 20000000
    ) {
        return [
            'logo' => 'The uploaded image is invalid or too large.'
        ];
    }

    return [];
}


/**
 * Save a validated sponsor logo with a random filename.
 */
private function storeSponsorLogo(array &$errors): ?string
{
    $file = $_FILES['logo_file'] ?? [];

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file(
        (string) ($file['tmp_name'] ?? '')
    );

    $extensions = [
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/webp' => 'webp',
    ];

    if (!isset($extensions[$mime])) {
        $errors['logo'] = 'Unsupported image format.';
        return null;
    }

    $directory = dirname(__DIR__) . '/uploads/sponsors';

    if (
        !is_dir($directory)
        && !mkdir($directory, 0755, true)
        && !is_dir($directory)
    ) {
        $errors['logo'] = 'Unable to create the image directory.';
        return null;
    }

    if (!is_writable($directory)) {
        $errors['logo'] = 'The image directory is not writable.';
        return null;
    }

    try {
        $filename = bin2hex(random_bytes(16))
            . '.'
            . $extensions[$mime];
    } catch (Throwable $error) {
        $errors['logo'] = 'Unable to generate a safe image filename.';
        return null;
    }

    $destination = $directory . '/' . $filename;

    if (!move_uploaded_file(
        (string) $file['tmp_name'],
        $destination
    )) {
        $errors['logo'] = 'Unable to save the uploaded image.';
        return null;
    }

    return 'uploads/sponsors/' . $filename;
}


/**
 * Validate both legacy and newly uploaded sponsor logo paths.
 */
private function validSponsorLogoPath(string $value): bool
{
    if (EventModuleRequest::validLogo($value)) {
        return true;
    }

    return (bool) preg_match(
        '~\Auploads/sponsors/[a-f0-9]{32}\.(?:png|jpg|webp)\z~i',
        $value
    ) && is_file(dirname(__DIR__) . '/' . $value);
}


/**
 * Delete only images managed by this sponsor upload system.
 */
private function deleteManagedSponsorLogo(?string $logo): void
{
    if (
        $logo === null
        || !preg_match(
            '~\Auploads/sponsors/[a-f0-9]{32}\.(?:png|jpg|webp)\z~i',
            $logo
        )
    ) {
        return;
    }

    $path = dirname(__DIR__) . '/' . $logo;

    if (is_file($path) && !is_link($path)) {
        unlink($path);
    }
}

    private function validate(array $values): array
    {
        $errors = [];
        if ($values['name'] === '' || mb_strlen($values['name'], 'UTF-8') > 120) {
            $errors['name'] = 'Enter a sponsor name of up to 120 characters.';
        }
        if (
    $values['logo'] !== ''
    && (
        strlen($values['logo']) > 500
        || !$this->validSponsorLogoPath($values['logo'])
    )
) {
    $errors['logo'] = 'Choose a valid sponsor logo.';
}

        if ($values['website'] !== '' && (strlen($values['website']) > 500 || !EventModuleRequest::validWebsite($values['website']))) {
            $errors['website'] = 'Enter an HTTP or HTTPS URL of up to 500 characters.';
        }
        if ($values['contact_email'] !== '' && (strlen($values['contact_email']) > 150
            || filter_var($values['contact_email'], FILTER_VALIDATE_EMAIL) === false)) {
            $errors['contact_email'] = 'Enter a valid email address of up to 150 characters.';
        }
        return $errors;
    }

    private function save(
    int $id,
    array $values,
    ?string $oldLogo = null,
    ?string $newUploadedLogo = null
): never {

    $sponsor = new Sponsor(
        id: $id,
        name: $values['name'],
        logo: $values['logo'] !== '' ? $values['logo'] : null,
        website: $values['website'] !== '' ? $values['website'] : null,
        contactEmail: $values['contact_email'] !== ''
            ? $values['contact_email']
            : null
    );

    try {

        if ($id === 0) {

            $this->sponsors->create($sponsor);

            AuthController::flash('Sponsor created.');

        } else {

            $this->sponsors->update($sponsor);

            AuthController::flash('Sponsor updated.');

        }

    } catch (Throwable $error) {

        // Remove the newly uploaded file if database saving fails.
        $this->deleteManagedSponsorLogo($newUploadedLogo);

        throw $error;
    }

    // Delete the previous uploaded logo only after successful saving.
    if ($id !== 0 && $oldLogo !== $values['logo']) {
        $this->deleteManagedSponsorLogo($oldLogo);
    }

    EventModuleRequest::redirect('admin_sponsors');
}

    private function delete(int $id): never
    {
        try {
            $this->sponsors->delete($id);
            AuthController::flash('Sponsor deleted.');
        } catch (DomainException $error) {
            AuthController::flash($error->getMessage(), 'error');
        }
        EventModuleRequest::redirect('admin_sponsors');
    }
}
