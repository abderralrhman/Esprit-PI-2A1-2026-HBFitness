<?php
declare(strict_types=1);

require_once __DIR__ . '/../User/AuthController.php';
require_once __DIR__ . '/../../Models/Shared/QrCheckinRepository.php';
require_once __DIR__ . '/HttpHelper.php';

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
            $this->handleParticipantTicket();
            return;
        }

        if ($action === 'admin_event_qr_checkin') {
            $this->handleEventCheckin();
            return;
        }

        if ($action === 'admin_coaching_qr_checkin') {
            $this->handleCoachingCheckin();
            return;
        }

        if ($action === 'admin_qr_checkin') {
            $this->handleLegacyRedirect();
        }
    }

    private function handleParticipantTicket(): void
    {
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
        require __DIR__ . '/../../Views/Frontoffice/shared/qrTicket.php';
    }

    /**
     * Dedicated Events Management QR Check-in (Admin only, server-enforced scope = 'event').
     */
    private function handleEventCheckin(): void
    {
        $currentUser = $this->auth->requireAuth();
        if ($currentUser->getRoleName() !== 'admin') {
            http_response_code(403);
            echo '403 Access Denied';
            return;
        }

        $available = $this->repo->isAvailable();
        $scope     = 'event';
        $eventId   = (int)($_POST['event_id'] ?? $_POST['entity_id'] ?? $_GET['event_id'] ?? $_GET['entity_id'] ?? 0);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->processCheckinPost($available, $scope, $eventId, $currentUser, 'admin_event_qr_checkin', 'event_id');
            return;
        }

        $events = $this->repo->listCheckinEvents(50);
        if ($eventId === 0 && !empty($events)) {
            $eventId = (int)$events[0]['id'];
        }
        $attendance   = $available && $eventId > 0 ? $this->repo->listAttendance('event', $eventId) : [];
        $csrfToken    = $this->auth->getCsrfToken();
        $flashMessage = $GLOBALS['flashMessage'] ?? null;
        $flashType    = $GLOBALS['flashType'] ?? 'success';
        $currentPage  = 'admin_event_qr_checkin';

        require __DIR__ . '/../../Views/Backoffice/events/eventQrCheckin.php';
    }

    /**
     * Dedicated Coaching Management QR Check-in (Admin or owning Coach, server-enforced scope = 'session').
     */
    private function handleCoachingCheckin(): void
    {
        $currentUser = $this->auth->requireAuth();
        $role        = $currentUser->getRoleName();
        if (!in_array($role, ['admin', 'coach'], true)) {
            http_response_code(403);
            echo '403 Access Denied';
            return;
        }

        $isAdmin   = $role === 'admin';
        $available = $this->repo->isAvailable();
        $scope     = 'session';
        $sessionId = (int)($_POST['session_id'] ?? $_POST['entity_id'] ?? $_GET['session_id'] ?? $_GET['entity_id'] ?? 0);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->processCheckinPost($available, $scope, $sessionId, $currentUser, 'admin_coaching_qr_checkin', 'session_id');
            return;
        }

        $sessions = $this->repo->listCheckinSessions($isAdmin ? null : $currentUser->getId(), 50);

        if (!$isAdmin && $sessionId > 0) {
            $ownedIds = array_map(static fn(array $row): int => (int)$row['id'], $sessions);
            if (!in_array($sessionId, $ownedIds, true)) {
                http_response_code(403);
                echo '403 Access Denied';
                return;
            }
        }

        if ($sessionId === 0 && !empty($sessions)) {
            $sessionId = (int)$sessions[0]['id'];
        }

        $attendance   = $available && $sessionId > 0 ? $this->repo->listAttendance('session', $sessionId) : [];
        $csrfToken    = $this->auth->getCsrfToken();
        $flashMessage = $GLOBALS['flashMessage'] ?? null;
        $flashType    = $GLOBALS['flashType'] ?? 'success';
        $currentPage  = 'admin_coaching_qr_checkin';

        require __DIR__ . '/../../Views/Backoffice/coaching/coachingQrCheckin.php';
    }

    /**
     * Backward-compatible redirect from the legacy combined admin_qr_checkin route
     * without allowing cross-module or privilege bypass.
     */
    private function handleLegacyRedirect(): void
    {
        $currentUser = $this->auth->requireAuth();
        $role        = $currentUser->getRoleName();
        if (!in_array($role, ['admin', 'coach'], true)) {
            http_response_code(403);
            echo '403 Access Denied';
            return;
        }

        $requestedScope = (string)($_REQUEST['scope'] ?? ($role === 'admin' ? 'event' : 'session'));
        $entityId       = (int)($_REQUEST['entity_id'] ?? 0);

        if ($requestedScope === 'event') {
            if ($role !== 'admin') {
                http_response_code(403);
                echo '403 Access Denied';
                return;
            }
            $url = 'index.php?action=admin_event_qr_checkin' . ($entityId > 0 ? '&event_id=' . $entityId : '');
        } else {
            $url = 'index.php?action=admin_coaching_qr_checkin' . ($entityId > 0 ? '&session_id=' . $entityId : '');
        }

        header('Location: ' . $url);
        exit;
    }

    private function processCheckinPost(
        bool $available,
        string $fixedScope,
        int $entityId,
        User $currentUser,
        string $redirectAction,
        string $idParam
    ): void {
        if (!$available) {
            AuthController::flash('QR Check-in requires the QR database migration.', 'error');
        } elseif (!$this->auth->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            AuthController::flash('Your form has expired. Please try again.', 'error');
        } else {
            // Reject forged scope parameter if explicitly altered in POST payload
            $submittedScope = isset($_POST['scope']) ? trim((string)$_POST['scope']) : $fixedScope;
            if ($submittedScope !== '' && $submittedScope !== $fixedScope) {
                AuthController::flash('Invalid check-in scope for this scanner.', 'error');
            } else {
                try {
                    $res = $this->repo->verifyAndCheckIn((string)($_POST['qr_token'] ?? ''), $fixedScope, $entityId, $currentUser);
                    if ($res['status'] === 'already_checked_in') {
                        AuthController::flash($res['participant_name'] . ' was already checked in at ' . $res['checked_in_at'] . '.', 'error');
                    } else {
                        if (!empty($res['user_id'])) {
                            require_once __DIR__ . '/../../Models/Shared/AdvancedFeaturesRepository.php';
                            (new AdvancedFeaturesRepository(Database::getConnexion()))->notify(
                                (int)$res['user_id'],
                                $fixedScope === 'event' ? 'event' : 'booking',
                                'QR Check-in Confirmed',
                                'Your attendance was verified via QR check-in.',
                                $fixedScope === 'event' ? ('index.php?action=event&id=' . $entityId) : 'index.php?action=my_bookings',
                                'qr_ci_' . $fixedScope . '_' . $entityId . '_' . (int)$res['user_id']
                            );
                        }
                        AuthController::flash('Checked in ' . $res['participant_name'] . ' successfully.');
                    }
                } catch (DomainException $e) {
                    AuthController::flash($e->getMessage(), 'error');
                }
            }
        }

        $redirectUrl = 'index.php?action=' . $redirectAction . ($entityId > 0 ? '&' . $idParam . '=' . $entityId : '');
        header('Location: ' . $redirectUrl);
        exit;
    }
}
