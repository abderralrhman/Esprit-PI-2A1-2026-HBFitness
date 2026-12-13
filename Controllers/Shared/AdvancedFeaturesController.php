<?php
declare(strict_types=1);

require_once __DIR__ . '/../User/AuthController.php';
require_once __DIR__ . '/../../Models/Shared/AdvancedFeaturesRepository.php';
require_once __DIR__ . '/../../includes/HttpHelper.php';

/**
 * Controllers/AdvancedFeaturesController.php
 * Handles Phase 8 Advanced Business Features with strict authorization,
 * CSRF protection, HTTP method enforcement, and 31-table graceful degradation.
 */
final class AdvancedFeaturesController
{
    private AdvancedFeaturesRepository $repo;

    public function __construct(private AuthController $auth, PDO $pdo)
    {
        $this->repo = new AdvancedFeaturesRepository($pdo);
    }

    public function getRepository(): AdvancedFeaturesRepository
    {
        return $this->repo;
    }

    public function handle(string $action): void
    {
        $flashMessage = $GLOBALS['flashMessage'] ?? null;
        $flashType    = $GLOBALS['flashType'] ?? 'success';
        switch ($action) {
            case 'smart_dashboard':
                $currentUser = $this->auth->requireAuth();
                $data        = $this->repo->getSmartDashboardData($currentUser->getId());
                $isMigrated  = $this->repo->isPhase8Migrated();
                $currentPage = 'smart_dashboard';
                require __DIR__ . '/../../Views/Frontoffice/shared/smartDashboard.php';
                return;

            case 'green_impact':
                $currentUser = $this->auth->getCurrentUser();
                $data        = $this->repo->getGreenImpactData($currentUser ? $currentUser->getId() : null);
                $currentPage = 'green_impact';
                require __DIR__ . '/../../Views/Frontoffice/shared/greenImpact.php';
                return;

            case 'hb_life':
                $currentUser = $this->auth->getCurrentUser();
                $data        = $this->repo->getHbLifeData($currentUser ? $currentUser->getId() : null);
                $currentPage = 'hb_life';
                require __DIR__ . '/../../Views/Frontoffice/shared/hbLife.php';
                return;

            case 'hb_points':
                $currentUser = $this->auth->requireAuth();
                $available   = $this->repo->hasTable('hb_points_ledger');
                $balance     = $available ? $this->repo->getUserPointsBalance($currentUser->getId()) : 0;
                $history     = $available ? $this->repo->getUserPointsHistory($currentUser->getId()) : [];
                $policy      = AdvancedFeaturesRepository::POINTS_POLICY;
                $currentPage = 'hb_points';
                require __DIR__ . '/../../Views/Frontoffice/shared/hbPoints.php';
                return;

            case 'transformation_journey':
                $currentUser = $this->auth->requireAuth();
                $available   = $this->repo->hasTable('transformation_goals') && $this->repo->hasTable('transformation_entries');
                if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                    if (!$available) {
                        AuthController::flash('Transformation Journey requires the Phase 8 database migration.', 'error');
                        header('Location: index.php?action=transformation_journey');
                        exit;
                    }
                    if (!$this->auth->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                        AuthController::flash('Your form has expired. Please try again.', 'error');
                        header('Location: index.php?action=transformation_journey');
                        exit;
                    }
                    $op = (string)($_POST['journey_op'] ?? '');
                    try {
                        if ($op === 'create_goal') {
                            $this->repo->createGoal($currentUser->getId(), $_POST);
                            AuthController::flash('Personal goal created.');
                        } elseif ($op === 'edit_goal') {
                            $ok = $this->repo->updateGoal((int)($_POST['goal_id'] ?? 0), $currentUser->getId(), $_POST);
                            AuthController::flash($ok ? 'Personal goal updated.' : 'Goal not found or access denied.', $ok ? 'success' : 'error');
                        } elseif ($op === 'goal_status') {
                            $ok = $this->repo->updateGoalStatus((int)($_POST['goal_id'] ?? 0), $currentUser->getId(), (string)($_POST['status'] ?? 'active'));
                            AuthController::flash($ok ? 'Goal status updated.' : 'Goal not found or access denied.', $ok ? 'success' : 'error');
                        } elseif ($op === 'delete_goal') {
                            $ok = $this->repo->deleteGoal((int)($_POST['goal_id'] ?? 0), $currentUser->getId());
                            AuthController::flash($ok ? 'Goal deleted.' : 'Goal not found or access denied.', $ok ? 'success' : 'error');
                        } elseif ($op === 'add_entry') {
                            $this->repo->addEntry((int)($_POST['goal_id'] ?? 0), $currentUser->getId(), $_POST);
                            AuthController::flash('Progress entry logged.');
                        } elseif ($op === 'edit_entry') {
                            $ok = $this->repo->updateEntry((int)($_POST['entry_id'] ?? 0), $currentUser->getId(), $_POST);
                            AuthController::flash($ok ? 'Progress entry updated.' : 'Entry not found or access denied.', $ok ? 'success' : 'error');
                        } elseif ($op === 'delete_entry') {
                            $ok = $this->repo->deleteEntry((int)($_POST['entry_id'] ?? 0), $currentUser->getId());
                            AuthController::flash($ok ? 'Progress entry deleted.' : 'Entry not found or access denied.', $ok ? 'success' : 'error');
                        }
                    } catch (DomainException $e) {
                        AuthController::flash($e->getMessage(), 'error');
                    }
                    header('Location: index.php?action=transformation_journey');
                    exit;
                }
                $goals       = $available ? $this->repo->getUserGoals($currentUser->getId()) : [];
                $entries     = $available ? $this->repo->getUserEntries($currentUser->getId()) : [];
                $recs        = $this->repo->getContextualRecommendations($currentUser->getId());
                $csrfToken   = $this->auth->getCsrfToken();
                $currentPage = 'transformation_journey';
                require __DIR__ . '/../../Views/Frontoffice/shared/transformationJourney.php';
                return;

            case 'notifications':
                $currentUser = $this->auth->requireAuth();
                $available   = $this->repo->hasTable('notifications');
                if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                    if (!$available || !$this->auth->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                        AuthController::flash('Unable to update notifications. Please try again.', 'error');
                        header('Location: index.php?action=notifications');
                        exit;
                    }
                    $op = (string)($_POST['notif_op'] ?? '');
                    if ($op === 'mark_read') {
                        $this->repo->markAsRead((int)($_POST['notif_id'] ?? 0), $currentUser->getId());
                    } elseif ($op === 'mark_all_read') {
                        $this->repo->markAllAsRead($currentUser->getId());
                        AuthController::flash('All notifications marked as read.');
                    }
                    header('Location: index.php?action=notifications');
                    exit;
                }
                $notifications = $available ? $this->repo->getUserNotifications($currentUser->getId()) : [];
                $unreadCount   = $available ? $this->repo->unreadCount($currentUser->getId()) : 0;
                $csrfToken     = $this->auth->getCsrfToken();
                $currentPage   = 'notifications';
                require __DIR__ . '/../../Views/Frontoffice/shared/notifications.php';
                return;

            case 'accessibility':
                $currentUser = $this->auth->getCurrentUser();
                $currentPage = 'accessibility';
                require __DIR__ . '/../../Views/Frontoffice/shared/accessibility.php';
                return;

            case 'admin_verified_coaches':
                $currentUser = $this->auth->requireRole('admin');
                $available   = $this->repo->hasColumn('users', 'coach_verified_at');
                if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                    if (!$available) {
                        AuthController::flash('Verified Coach management requires the Phase 8 database migration.', 'error');
                        header('Location: index.php?action=admin_verified_coaches');
                        exit;
                    }
                    if (!$this->auth->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                        AuthController::flash('Your form has expired. Please try again.', 'error');
                        header('Location: index.php?action=admin_verified_coaches');
                        exit;
                    }
                    $coachId = (int)($_POST['coach_id'] ?? 0);
                    $op      = (string)($_POST['verify_op'] ?? '');
                    $note    = trim((string)($_POST['note'] ?? ''));
                    try {
                        if ($op === 'verify') {
                            $this->repo->verifyCoach($coachId, $currentUser->getId(), $note);
                            $this->repo->notify($coachId, 'coach_verification', 'Coach Status Verified', 'An administrator has verified your Coach profile on HB FITNESS.', 'index.php?action=profile', 'coach_verif_' . $coachId . '_' . date('YmdH'));
                            AuthController::flash('Coach verified successfully.');
                        } elseif ($op === 'revoke') {
                            $this->repo->revokeCoach($coachId, $currentUser->getId(), $note);
                            $this->repo->notify($coachId, 'coach_verification', 'Coach Verification Revoked', 'An administrator has revoked your Verified Coach status.', 'index.php?action=profile', 'coach_rev_' . $coachId . '_' . date('YmdH'));
                            AuthController::flash('Coach verification revoked.');
                        }
                    } catch (DomainException $e) {
                        AuthController::flash($e->getMessage(), 'error');
                    }
                    header('Location: index.php?action=admin_verified_coaches');
                    exit;
                }
                $coaches     = $available ? $this->repo->listCoachesWithVerification() : [];
                $pointsAudit = $this->repo->hasTable('hb_points_ledger') ? $this->repo->getAllPointsAudit(20) : [];
                $greenImpact = $this->repo->getGreenImpactData();
                $csrfToken   = $this->auth->getCsrfToken();
                $currentPage = 'admin_verified_coaches';
                require __DIR__ . '/../../Views/Backoffice/shared/verifiedCoaches.php';
                return;
        }
    }
}
