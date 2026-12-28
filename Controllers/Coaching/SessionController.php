<?php
declare(strict_types=1);

require_once __DIR__ . '/../../Models/Coaching/SessionRepository.php';

final class SessionController
{
    public function __construct(private SessionRepository $sessions) {}

    // Check form input and return field-specific messages; an empty array means the input is valid.
    public function validate(array $data): array
    {
        $errors = [];
        $title = trim((string)($data['title'] ?? ''));
        $mode = (string)($data['mode'] ?? '');
        $startAt = trim((string)($data['start_at'] ?? ''));
        $duration = (int)($data['duration_min'] ?? 0);
        $capacity = (int)($data['max_participants'] ?? 0);
        $location = trim((string)($data['location'] ?? ''));
        $coachId = (int)($data['coach_id'] ?? 0);

        if ($title === '' || mb_strlen($title) > 120) $errors['title'] = 'Enter a session title (1–120 characters).';
        if (!in_array($mode, ['in-person', 'online'], true)) $errors['mode'] = 'Choose a valid session mode.';
        if (!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $startAt)) {
            $errors['start_at'] = 'Choose a valid start date and time.';
        } elseif (strtotime(str_replace('T', ' ', $startAt)) <= time()) {
            $errors['start_at'] = 'The session must start in the future.';
        }
        if ($duration < 15 || $duration > 300) $errors['duration_min'] = 'Duration must be between 15 and 300 minutes.';
        if ($capacity < 1 || $capacity > 100) $errors['max_participants'] = 'Capacity must be between 1 and 100.';
        if ($location === '' || mb_strlen($location) > 150) $errors['location'] = 'Enter a location or meeting link (1–150 characters).';
        if ($coachId < 1 || !$this->sessions->isEligibleCoach($coachId)) {
            $errors['coach_id'] = 'Choose an active coach or administrator.';
        }

        return $errors;
    }

    public function normalized(array $data): array
    {
        // Trim text and convert the browser's datetime-local value to the database DATETIME format.
        return [
            'title' => trim((string)($data['title'] ?? '')),
            'mode' => (string)($data['mode'] ?? 'in-person'),
            'start_at' => str_replace('T', ' ', trim((string)($data['start_at'] ?? ''))) . ':00',
            'duration_min' => (int)($data['duration_min'] ?? 0),
            'max_participants' => (int)($data['max_participants'] ?? 0),
            'location' => trim((string)($data['location'] ?? '')),
            'coach_id' => (int)($data['coach_id'] ?? 0),
        ];
    }

    public function updatableFor(User $user, TrainingSession $session): bool
    {
        // Admins may manage any session; coaches may manage only sessions assigned to themselves.
        return $user->getRoleName() === 'admin' || $session->getCoachId() === $user->getId();
    }

    public function handleRoute(string $action, AuthController $authController, PDO $pdo, ?string $flashMessage = null, string $flashType = 'success'): void
    {
        switch ($action) {
    case 'sessions':
        $currentUser = $authController->getCurrentUser();
        $sessionRepository = new SessionRepository($pdo);
        $upcoming = $sessionRepository->upcoming();
        $coaches = ($currentUser && in_array($currentUser->getRoleName(), ['admin', 'coach'], true))
            ? $sessionRepository->coaches()
            : [];
        require_once __DIR__ . '/../../Models/Shared/AdvancedFeaturesRepository.php';
        $advRepo = new AdvancedFeaturesRepository($pdo);
        $verifiedCoachIds = $advRepo->getVerifiedActiveCoachIdSet();
        $coachIds = array_map(static fn(array $row): int => (int)($row['coach_id'] ?? 0), $upcoming);
        $relatedResources = $advRepo->getModuleRelatedResources('coaching', ['coach_ids' => $coachIds]);
        $coachArticleCounts = $relatedResources['coach_article_counts'] ?? [];
        $csrfToken = $authController->getCsrfToken();
        $currentPage = 'sessions';
        require __DIR__ . '/../../Views/Frontoffice/coaching/sessions.php';
        break;

    case 'fo_create_session':
        $currentUser = $authController->requireAuth();
        if (!in_array($currentUser->getRoleName(), ['admin', 'coach'], true)) {
            http_response_code(403);
            echo '403 Access Denied';
            break;
        }
        HttpHelper::requirePost();
        if (!$authController->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            AuthController::flash('Your form has expired. Please try again.', 'error');
        } else {
            $postData = $_POST;
            if ($currentUser->getRoleName() === 'coach') {
                $postData['coach_id'] = (string)$currentUser->getId();
            }
            $errs = $this->validate($postData);
            if ($errs !== []) {
                AuthController::flash(reset($errs), 'error');
            } else {
                $this->sessions->create($this->normalized($postData));
                AuthController::flash('Training session created.');
            }
        }
        header('Location: index.php?action=sessions');
        exit;

    case 'fo_edit_session':
        $currentUser = $authController->requireAuth();
        if (!in_array($currentUser->getRoleName(), ['admin', 'coach'], true)) {
            http_response_code(403);
            echo '403 Access Denied';
            break;
        }
        HttpHelper::requirePost();
        $sid = (int)($_POST['id'] ?? 0);
        $existing = $this->sessions->find($sid);
        if (!$authController->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            AuthController::flash('Your form has expired. Please try again.', 'error');
        } elseif (!$existing || !$this->updatableFor($currentUser, $existing)) {
            AuthController::flash('Session not found or access denied.', 'error');
        } else {
            $postData = $_POST;
            if ($currentUser->getRoleName() === 'coach') {
                $postData['coach_id'] = (string)$currentUser->getId();
            }
            $errs = $this->validate($postData);
            if ($errs !== []) {
                AuthController::flash(reset($errs), 'error');
            } else {
                try {
                    $this->sessions->update($sid, $this->normalized($postData));
                    AuthController::flash('Training session updated.');
                } catch (DomainException $error) {
                    AuthController::flash($error->getMessage(), 'error');
                }
            }
        }
        header('Location: index.php?action=sessions');
        exit;

    case 'fo_delete_session':
        $currentUser = $authController->requireRole('admin');
        HttpHelper::requirePost();
        if (!$authController->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            AuthController::flash('Your form has expired. Please try again.', 'error');
        } else {
            try {
                $this->sessions->delete((int)($_POST['id'] ?? 0));
                AuthController::flash('Training session deleted.');
            } catch (DomainException $error) {
                AuthController::flash($error->getMessage(), 'error');
            }
        }
        header('Location: index.php?action=sessions');
        exit;

    case 'my_bookings':
        $currentUser = $authController->requireAuth();
        $sessionRepository = new SessionRepository($pdo);
        $bookings = $sessionRepository->bookingsForUser($currentUser->getId());
        $upcomingSessions = $sessionRepository->upcoming();
        $csrfToken = $authController->getCsrfToken();
        $currentPage = 'sessions';
        require __DIR__ . '/../../Views/Frontoffice/coaching/bookings.php';
        break;

    case 'book_session':
        $currentUser = $authController->requireAuth();
        HttpHelper::requirePost();
        if (!$authController->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            AuthController::flash('Your form has expired. Please try again.', 'error');
        } else {
            try {
                $bookedSessionId = (int)($_POST['session_id'] ?? 0);
                $sessionRepository = new SessionRepository($pdo);
                $sessionRepository->book($bookedSessionId, $currentUser->getId());
                require_once __DIR__ . '/../../Models/Shared/AdvancedFeaturesRepository.php';
                $advRepo = new AdvancedFeaturesRepository($pdo);
                $advRepo->awardPoints($currentUser->getId(), 'session_booking', 'training_session', $bookedSessionId, $currentUser->getId());
                $advRepo->notify($currentUser->getId(), 'booking', 'Booking Confirmed', 'Your coaching session booking is confirmed.', 'index.php?action=my_bookings', 'bk_' . $currentUser->getId() . '_' . $bookedSessionId);
                $bookedSession = $sessionRepository->find($bookedSessionId);
                if ($bookedSession && $bookedSession->getCoachId() !== $currentUser->getId()) {
                    $advRepo->notify($bookedSession->getCoachId(), 'booking', 'New Session Booking', $currentUser->getFullName() . ' booked your session: ' . $bookedSession->getTitle(), 'index.php?action=sessions', 'bk_coach_' . $currentUser->getId() . '_' . $bookedSessionId);
                }
                AuthController::flash('Your place has been booked successfully.');
            } catch (DomainException $error) {
                AuthController::flash($error->getMessage(), 'error');
            } catch (Throwable $error) {
                error_log('[Session booking] ' . $error->getMessage());
                AuthController::flash('The booking could not be completed. Please try again.', 'error');
            }
        }
        header('Location: index.php?action=sessions');
        exit;

    case 'cancel_booking':
        $currentUser = $authController->requireAuth();
        HttpHelper::requirePost();
        if (!$authController->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            AuthController::flash('Your form has expired. Please try again.', 'error');
        } else {
            $cancelledSessionId = (int)($_POST['session_id'] ?? 0);
            $sessionRepository = new SessionRepository($pdo);
            $cancelled = $sessionRepository->cancel($cancelledSessionId, $currentUser->getId());
            if ($cancelled) {
                require_once __DIR__ . '/../../Models/Shared/AdvancedFeaturesRepository.php';
                $advRepo = new AdvancedFeaturesRepository($pdo);
                $advRepo->reversePoints($currentUser->getId(), 'session_booking', 'training_session', $cancelledSessionId, $currentUser->getId());
                $advRepo->notify($currentUser->getId(), 'booking', 'Booking Cancelled', 'Your coaching session booking has been cancelled.', 'index.php?action=my_bookings', 'bk_can_' . $currentUser->getId() . '_' . $cancelledSessionId);
                $cancelledSession = $sessionRepository->find($cancelledSessionId);
                if ($cancelledSession && $cancelledSession->getCoachId() !== $currentUser->getId()) {
                    $advRepo->notify($cancelledSession->getCoachId(), 'booking', 'Session Booking Cancelled', $currentUser->getFullName() . ' cancelled their booking for: ' . $cancelledSession->getTitle(), 'index.php?action=sessions', 'bk_coach_can_' . $currentUser->getId() . '_' . $cancelledSessionId);
                }
                require_once __DIR__ . '/../../Models/Shared/QrCheckinRepository.php';
                (new QrCheckinRepository($pdo))->revokeToken('session', $cancelledSessionId, $currentUser->getId());
            }
            AuthController::flash($cancelled ? 'Your booking has been cancelled.' : 'No cancellable upcoming booking was found.', $cancelled ? 'success' : 'error');
        }
        header('Location: index.php?action=my_bookings');
        exit;

    case 'reschedule_booking':
        $currentUser = $authController->requireAuth();
        HttpHelper::requirePost();
        if (!$authController->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            AuthController::flash('Your form has expired. Please try again.', 'error');
        } else {
            $fromSessionId = (int)($_POST['from_session_id'] ?? 0);
            $toSessionId = (int)($_POST['to_session_id'] ?? 0);
            try {
                $this->sessions->reschedule($fromSessionId, $toSessionId, $currentUser->getId());
                require_once __DIR__ . '/../../Models/Shared/QrCheckinRepository.php';
                (new QrCheckinRepository($pdo))->revokeToken('session', $fromSessionId, $currentUser->getId());
                require_once __DIR__ . '/../../Models/Shared/AdvancedFeaturesRepository.php';
                (new AdvancedFeaturesRepository($pdo))->notify(
                    $currentUser->getId(),
                    'booking',
                    'Booking Rescheduled',
                    'Your coaching session booking has been rescheduled to a new session.',
                    'index.php?action=my_bookings',
                    'bk_resched_' . $currentUser->getId() . '_' . $fromSessionId . '_' . $toSessionId
                );
                AuthController::flash('Your booking has been rescheduled successfully.');
            } catch (DomainException $error) {
                AuthController::flash($error->getMessage(), 'error');
            } catch (Throwable $error) {
                error_log('[Session reschedule] ' . $error->getMessage());
                AuthController::flash('The booking could not be rescheduled. Please try again.', 'error');
            }
        }
        header('Location: index.php?action=my_bookings');
        exit;


    case 'admin_sessions':
    case 'coach_sessions':
        $currentUser = $authController->requireAuth();
        if (!in_array($currentUser->getRoleName(), ['admin', 'coach'], true)) {
            http_response_code(403);
            echo '403 Access Denied';
            break;
        }
        $sessionRepository = new SessionRepository($pdo);
        $sessionController = new SessionController($sessionRepository);
        $isAdmin = $currentUser->getRoleName() === 'admin';
        $sessions = $sessionRepository->allSessions($isAdmin ? null : $currentUser->getId());
        $coaches = $sessionRepository->coaches();
        $editing = null;
        $errors = [];
        $old = ['title' => '', 'mode' => 'in-person', 'start_at' => '', 'duration_min' => 60, 'max_participants' => 20, 'location' => '', 'coach_id' => $currentUser->getId()];
        $csrfToken = $authController->getCsrfToken();
        $currentPage = 'admin_sessions';
        require __DIR__ . '/../../Views/Backoffice/coaching/sessions.php';
        break;

    case 'admin_create_session':
    case 'coach_create_session':
        $currentUser = $authController->requireAuth();
        if (!in_array($currentUser->getRoleName(), ['admin', 'coach'], true)) {
            http_response_code(403);
            echo '403 Access Denied';
            break;
        }
        $sessionRepository = new SessionRepository($pdo);
        $sessionController = new SessionController($sessionRepository);
        $errors = [];
        $old = [
            'title' => trim((string)($_POST['title'] ?? '')),
            'mode' => (string)($_POST['mode'] ?? 'in-person'),
            'start_at' => trim((string)($_POST['start_at'] ?? '')),
            'duration_min' => (int)($_POST['duration_min'] ?? 60),
            'max_participants' => (int)($_POST['max_participants'] ?? 20),
            'location' => trim((string)($_POST['location'] ?? '')),
            'coach_id' => (int)($_POST['coach_id'] ?? $currentUser->getId()),
        ];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$authController->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                $errors['csrf'] = 'Your form has expired. Please try again.';
            } else {
                $errors = $sessionController->validate($old);
                if ($currentUser->getRoleName() !== 'admin' && $old['coach_id'] !== $currentUser->getId()) {
                    $errors['coach_id'] = 'Coaches can only create sessions assigned to themselves.';
                }
                if (empty($errors)) {
                    $sessionRepository->create($sessionController->normalized($old));
                    AuthController::flash('Training session created successfully.');
                    header('Location: index.php?action=' . ($currentUser->getRoleName() === 'admin' ? 'admin_sessions' : 'coach_sessions'));
                    exit;
                }
            }
        }
        $isAdmin = $currentUser->getRoleName() === 'admin';
        $sessions = $sessionRepository->allSessions($isAdmin ? null : $currentUser->getId());
        $coaches = $sessionRepository->coaches();
        $editing = null;
        $csrfToken = $authController->getCsrfToken();
        $currentPage = 'admin_sessions';
        require __DIR__ . '/../../Views/Backoffice/coaching/sessions.php';
        break;

    case 'admin_edit_session':
    case 'coach_edit_session':
        $currentUser = $authController->requireAuth();
        if (!in_array($currentUser->getRoleName(), ['admin', 'coach'], true)) {
            http_response_code(403);
            echo '403 Access Denied';
            break;
        }
        $sessionRepository = new SessionRepository($pdo);
        $sessionController = new SessionController($sessionRepository);
        $editing = $sessionRepository->find((int)($_GET['id'] ?? $_POST['id'] ?? 0));
        if (!$editing || !$sessionController->updatableFor($currentUser, $editing)) {
            AuthController::flash('Session not found or access denied.', 'error');
            header('Location: index.php?action=' . ($currentUser->getRoleName() === 'admin' ? 'admin_sessions' : 'coach_sessions'));
            exit;
        }
        $old = [
            'title' => $editing->getTitle(),
            'mode' => $editing->getMode(),
            'start_at' => str_replace(' ', 'T', substr($editing->getStartAt(), 0, 16)),
            'duration_min' => $editing->getDurationMin(),
            'max_participants' => $editing->getMaxParticipants(),
            'location' => $editing->getLocation(),
            'coach_id' => $editing->getCoachId(),
        ];
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = [
                'title' => trim((string)($_POST['title'] ?? '')),
                'mode' => (string)($_POST['mode'] ?? 'in-person'),
                'start_at' => trim((string)($_POST['start_at'] ?? '')),
                'duration_min' => (int)($_POST['duration_min'] ?? 0),
                'max_participants' => (int)($_POST['max_participants'] ?? 0),
                'location' => trim((string)($_POST['location'] ?? '')),
                'coach_id' => (int)($_POST['coach_id'] ?? $editing->getCoachId()),
            ];
            if (!$authController->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                $errors['csrf'] = 'Your form has expired. Please try again.';
            } else {
                $errors = $sessionController->validate($old);
                if ($currentUser->getRoleName() !== 'admin' && $old['coach_id'] !== $currentUser->getId()) {
                    $errors['coach_id'] = 'Coaches can only manage their own sessions.';
                }
                if (empty($errors)) {
                    try {
                        $sessionRepository->update($editing->getId(), $sessionController->normalized($old));
                        AuthController::flash('Training session updated successfully.');
                        header('Location: index.php?action=' . ($currentUser->getRoleName() === 'admin' ? 'admin_sessions' : 'coach_sessions'));
                        exit;
                    } catch (DomainException $error) {
                        $errors['max_participants'] = $error->getMessage();
                    }
                }
            }
        }
        $isAdmin = $currentUser->getRoleName() === 'admin';
        $sessions = $sessionRepository->allSessions($isAdmin ? null : $currentUser->getId());
        $coaches = $sessionRepository->coaches();
        $csrfToken = $authController->getCsrfToken();
        $currentPage = 'admin_sessions';
        require __DIR__ . '/../../Views/Backoffice/coaching/sessions.php';
        break;

    case 'admin_delete_session':
        $currentUser = $authController->requireRole('admin');
        HttpHelper::requirePost();
        if (!$authController->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            AuthController::flash('Your form has expired. Please try again.', 'error');
        } else {
            try {
                $sessionRepository = new SessionRepository($pdo);
                $sessionRepository->delete((int)($_POST['id'] ?? 0));
                AuthController::flash('Training session deleted.');
            } catch (DomainException $error) {
                AuthController::flash($error->getMessage(), 'error');
            }
        }
        header('Location: index.php?action=admin_sessions');
        exit;

    case 'admin_session_bookings':
    case 'coach_session_bookings':
        $currentUser = $authController->requireAuth();
        if (!in_array($currentUser->getRoleName(), ['admin', 'coach'], true)) {
            http_response_code(403);
            echo '403 Access Denied';
            break;
        }
        $sessionRepository = new SessionRepository($pdo);
        $session = $sessionRepository->find((int)($_GET['id'] ?? 0));
        if (!$session || ($currentUser->getRoleName() !== 'admin' && $session->getCoachId() !== $currentUser->getId())) {
            AuthController::flash('Session not found or access denied.', 'error');
            header('Location: index.php?action=' . ($currentUser->getRoleName() === 'admin' ? 'admin_sessions' : 'coach_sessions'));
            exit;
        }
        $bookings = $sessionRepository->bookingsForSession($session->getId());
        $csrfToken = $authController->getCsrfToken();
        $currentPage = 'admin_sessions';
        require __DIR__ . '/../../Views/Backoffice/coaching/sessionBookings.php';
        break;

    case 'admin_delete_booking':
    case 'coach_delete_booking':
        $currentUser = $authController->requireAuth();
        if (!in_array($currentUser->getRoleName(), ['admin', 'coach'], true)) {
            http_response_code(403);
            echo '403 Access Denied';
            break;
        }
        HttpHelper::requirePost();
        $sessionId = (int)($_POST['session_id'] ?? 0);
        $redirectAction = $currentUser->getRoleName() === 'admin' ? 'admin_session_bookings' : 'coach_session_bookings';
        if (!$authController->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            AuthController::flash('Your form has expired. Please try again.', 'error');
        } else {
            $bookingId = (int)($_POST['booking_id'] ?? 0);
            $coachScope = $currentUser->getRoleName() === 'admin' ? null : $currentUser->getId();
            $deleted = (new SessionRepository($pdo))->deleteCancelledBooking($bookingId, $coachScope);
            AuthController::flash(
                $deleted ? 'Cancelled booking deleted.' : 'Only cancelled bookings without check-in attendance can be deleted.',
                $deleted ? 'success' : 'error'
            );
        }
        header('Location: index.php?action=' . $redirectAction . '&id=' . $sessionId);
        exit;

        }
    }
}
