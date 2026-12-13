<?php
declare(strict_types=1);

require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/../Models/QrCheckinRepository.php';
require_once __DIR__ . '/../includes/HttpHelper.php';

final class QrCheckinController
{
    private QrCheckinRepository $repo;

    public function __construct(private AuthController $auth, private PDO $pdo)
    {
        $this->repo = new QrCheckinRepository($pdo);
    }

    public function handle(string $action): void
    {
        if ($action === 'my_qr_ticket') {
            $currentUser = $this->auth->requireAuth();
            $scope       = (string)($_GET['scope'] ?? 'event');
            $entityId    = (int)($_GET['id'] ?? 0);
            $available   = $this->repo->isAvailable();
            $ticket      = null;
            $errorMsg    = null;
            if ($available) {
                try {
                    $ticket = $this->repo->issueToken($scope, $entityId, $currentUser->getId());
                } catch (DomainException $e) {
                    $errorMsg = $e->getMessage();
                }
            }
            $currentPage = 'qr_ticket';
            require __DIR__ . '/../Views/Frontoffice/qrTicket.php';
            return;
        }

        if ($action === 'admin_qr_checkin') {
            $currentUser = $this->auth->requireAuth();
            if (!in_array($currentUser->getRoleName(), ['admin', 'coach'], true)) {
                http_response_code(403);
                echo '403 Access Denied';
                return;
            }
            $isAdmin   = $currentUser->getRoleName() === 'admin';
            $available = $this->repo->isAvailable();
            $scope     = (string)($_POST['scope'] ?? $_GET['scope'] ?? ($isAdmin ? 'event' : 'session'));
            if (!$isAdmin) $scope = 'session';
            $entityId  = (int)($_POST['entity_id'] ?? $_GET['entity_id'] ?? 0);

            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                if (!$available) {
                    AuthController::flash('QR Check-in requires the QR database migration.', 'error');
                } elseif (!$this->auth->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                    AuthController::flash('Your form has expired. Please try again.', 'error');
                } else {
                    try {
                        $res = $this->repo->verifyAndCheckIn((string)($_POST['qr_token'] ?? ''), $scope, $entityId, $currentUser);
                        if ($res['status'] === 'already_checked_in') {
                            AuthController::flash($res['participant_name'] . ' was already checked in at ' . $res['checked_in_at'] . '.', 'error');
                        } else {
                            AuthController::flash('Checked in ' . $res['participant_name'] . ' successfully.');
                        }
                    } catch (DomainException $e) {
                        AuthController::flash($e->getMessage(), 'error');
                    }
                }
                header('Location: index.php?action=admin_qr_checkin&scope=' . urlencode($scope) . '&entity_id=' . $entityId);
                exit;
            }

            $events = $isAdmin
                ? $this->pdo->query('SELECT id, title, event_date FROM events ORDER BY event_date DESC LIMIT 30')->fetchAll(PDO::FETCH_ASSOC)
                : [];
            $sessSql = $isAdmin
                ? 'SELECT id, title, start_at FROM training_session ORDER BY start_at DESC LIMIT 30'
                : 'SELECT id, title, start_at FROM training_session WHERE coach_id = :cid ORDER BY start_at DESC LIMIT 30';
            $sStmt = $this->pdo->prepare($sessSql);
            if (!$isAdmin) $sStmt->execute(['cid' => $currentUser->getId()]); else $sStmt->execute();
            $sessions = $sStmt->fetchAll(PDO::FETCH_ASSOC);

            if ($entityId === 0) {
                $entityId = $scope === 'event' ? (int)($events[0]['id'] ?? 0) : (int)($sessions[0]['id'] ?? 0);
            }
            $attendance   = $available ? $this->repo->listAttendance($scope, $entityId) : [];
            $csrfToken    = $this->auth->getCsrfToken();
            $flashMessage = $GLOBALS['flashMessage'] ?? null;
            $flashType    = $GLOBALS['flashType'] ?? 'success';
            $currentPage  = 'admin_qr_checkin';
            require __DIR__ . '/../Views/Backoffice/qrScanner.php';
        }
    }
}
