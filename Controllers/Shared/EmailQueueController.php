<?php
declare(strict_types=1);

require_once __DIR__ . '/../../Models/Shared/EmailQueueRepository.php';

/**
 * Controllers/Shared/EmailQueueController.php
 * Admin-only Backoffice Email Queue status dashboard and safe bounded retry controller.
 */
final class EmailQueueController
{
    public function __construct(
        private AuthController $auth,
        private PDO $pdo
    ) {
    }

    public function handle(string $action, ?string $flashMessage = null, string $flashType = 'success'): void
    {
        $currentUser = $this->auth->requireRole('admin');
        $repo = new EmailQueueRepository($this->pdo);
        $schemaState = $repo->getSchemaState();

        if ($action === 'admin_email_queue_retry') {
            HttpHelper::requirePost();
            if (!$this->auth->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                AuthController::flash('Invalid security token. Please try again.', 'error');
            } elseif ($schemaState !== 'ready') {
                AuthController::flash('Email queue schema is not ready.', 'error');
            } else {
                $jobId = filter_var($_POST['job_id'] ?? null, FILTER_VALIDATE_INT);
                if ($jobId === false || $jobId < 1) {
                    AuthController::flash('Invalid email job identifier.', 'error');
                } elseif ($repo->adminRetryFailedJob($jobId)) {
                    AuthController::flash('Failed email job has been queued for retry.');
                } else {
                    AuthController::flash('This job is not eligible for retry (already sent, processing, expired, or retry limit reached).', 'error');
                }
            }
            header('Location: index.php?action=admin_email_queue', true, 303);
            exit;
        }

        $statusFilter = trim((string)($_GET['status'] ?? ''));
        if (!in_array($statusFilter, ['pending', 'processing', 'sent', 'failed'], true)) {
            $statusFilter = '';
        }
        $page = max(1, (int)($_GET['p'] ?? 1));

        $counts = $repo->getCounts();
        $listing = $repo->listJobs($statusFilter !== '' ? $statusFilter : null, $page, 15);
        $csrfToken = $this->auth->getCsrfToken();
        $currentPage = 'admin_email_queue';
        $pageHeading = 'Email Queue';
        $title = 'Email Queue — HB FITNESS Backoffice';

        require __DIR__ . '/../../Views/Backoffice/shared/emailQueue.php';
    }
}
