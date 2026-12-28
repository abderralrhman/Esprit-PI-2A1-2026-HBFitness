<?php
declare(strict_types=1);

require_once __DIR__ . '/../../Models/User/User.php';
require_once __DIR__ . '/../../Models/User/UserRepository.php';
require_once __DIR__ . '/../../Models/User/RoleRepository.php';
require_once __DIR__ . '/AuthController.php';

/**
 * Controllers/UserController.php
 * Complete User CRUD, Validation, CSRF & Routing (delegates SQL to UserRepository & RoleRepository)
 */
class UserController
{
    private UserRepository $userRepo;
    private RoleRepository $roleRepo;
    private AuthController $auth;

    public function __construct(?AuthController $auth = null, ?UserRepository $userRepo = null, ?RoleRepository $roleRepo = null)
    {
        $this->userRepo = $userRepo ?? new UserRepository();
        $this->roleRepo = $roleRepo ?? new RoleRepository();
        $this->auth     = $auth ?? new AuthController();
    }

    // =========================================================================
    // READ (with explicit JOIN on roles & user_statuses + Search & Filters)
    // =========================================================================

    /**
     * @return User[]
     */
    public function getAllUsers(string $search = '', ?int $roleId = null, ?int $statusId = null): array
    {
        return $this->userRepo->getAllUsers($search, $roleId, $statusId);
    }

    public function getUserById(int $id): ?User
    {
        return $this->userRepo->findById($id);
    }

    /**
     * Aggregated user statistics for Backoffice dashboard (via JOIN)
     */
    public function getStats(): array
    {
        return $this->userRepo->getStats();
    }

    // =========================================================================
    // VALIDATION HELPERS
    // =========================================================================
    private function emailExists(string $email, ?int $excludeId = null): bool
    {
        return $this->userRepo->emailExists($email, $excludeId);
    }

    private function roleExists(int $roleId): bool
    {
        return $this->roleRepo->roleExists($roleId);
    }

    private function statusExists(int $statusId): bool
    {
        return $this->roleRepo->statusExists($statusId);
    }

    private function getRoleNameById(int $roleId): string
    {
        return $this->roleRepo->getRoleNameById($roleId);
    }

    private function getStatusNameById(int $statusId): string
    {
        return $this->roleRepo->getStatusNameById($statusId);
    }

    // =========================================================================
    // CREATE (Admin)
    // =========================================================================
    public function createUser(array $post): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['Invalid security token. Please try again.'];
        }

        $fullName = trim((string)($post['full_name'] ?? ''));
        $email    = trim((string)($post['email'] ?? ''));
        $password = (string)($post['password'] ?? '');
        $phone    = trim((string)($post['phone'] ?? ''));
        $roleId   = (int)($post['role_id'] ?? 0);
        $statusId = (int)($post['status_id'] ?? 0);

        $errors = [];
        if ($fullName === '' || mb_strlen($fullName) < 3 || mb_strlen($fullName) > 120 || !preg_match('/^[\p{L}\s\-\'\.]+$/u', $fullName)) {
            $errors[] = 'Full name must contain only letters and spaces (3 to 120 characters).';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        } elseif ($this->emailExists($email)) {
            $errors[] = 'This email address is already registered.';
        }
        if (mb_strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
            $errors[] = 'Password must be at least 8 characters and contain both letters and digits.';
        }
        if ($phone !== '' && !preg_match('/^\+?[0-9\s\-]{8,20}$/', $phone)) {
            $errors[] = 'Phone number must contain 8 to 20 digits.';
        }
        if (!$this->roleExists($roleId)) {
            $errors[] = 'Please select a valid role.';
        }
        if (!$this->statusExists($statusId)) {
            $errors[] = 'Please select a valid account status.';
        }

        if (!empty($errors)) {
            return $errors;
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $ok = $this->userRepo->create(
            $fullName,
            $email,
            $hash,
            $phone !== '' ? $phone : null,
            $roleId,
            $statusId
        );

        return $ok ? [] : ['Failed to create user account.'];
    }

    // =========================================================================
    // UPDATE (Admin)
    // =========================================================================
    public function updateUser(int $id, array $post, int $currentAdminId): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['Invalid security token. Please try again.'];
        }

        $existing = $this->getUserById($id);
        if (!$existing) {
            return ['User account not found.'];
        }

        $fullName = trim((string)($post['full_name'] ?? ''));
        $email    = trim((string)($post['email'] ?? ''));
        $password = (string)($post['password'] ?? '');
        $phone    = trim((string)($post['phone'] ?? ''));
        $roleId   = (int)($post['role_id'] ?? 0);
        $statusId = (int)($post['status_id'] ?? 0);

        $errors = [];
        if ($fullName === '' || mb_strlen($fullName) < 3 || mb_strlen($fullName) > 120 || !preg_match('/^[\p{L}\s\-\'\.]+$/u', $fullName)) {
            $errors[] = 'Full name must contain only letters and spaces (3 to 120 characters).';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        } elseif ($this->emailExists($email, $id)) {
            $errors[] = 'Another account already uses this email address.';
        }
        if ($password !== '' && (mb_strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password))) {
            $errors[] = 'New password must be at least 8 characters and contain both letters and digits.';
        }
        if ($phone !== '' && !preg_match('/^\+?[0-9\s\-]{8,20}$/', $phone)) {
            $errors[] = 'Phone number must contain 8 to 20 digits.';
        }
        if (!$this->roleExists($roleId)) {
            $errors[] = 'Please select a valid role.';
        }
        if (!$this->statusExists($statusId)) {
            $errors[] = 'Please select a valid account status.';
        }

        // Prevent admin from locking themselves out
        if ($id === $currentAdminId) {
            if ($this->getRoleNameById($roleId) !== 'admin') {
                $errors[] = 'You cannot remove your own administrator role.';
            }
            if ($this->getStatusNameById($statusId) !== 'active') {
                $errors[] = 'You cannot suspend your own administrator account.';
            }
        }

        if (!empty($errors)) {
            return $errors;
        }

        $shouldBumpAuthVersion = $password !== ''
            || $roleId !== $existing->getRoleId()
            || $statusId !== $existing->getStatusId()
            || strtolower($email) !== strtolower($existing->getEmail());

        $ok = $this->userRepo->updateByAdmin(
            $id,
            $fullName,
            $email,
            $password !== '' ? password_hash($password, PASSWORD_DEFAULT) : null,
            $phone !== '' ? $phone : null,
            $roleId,
            $statusId,
            $shouldBumpAuthVersion
        );

        if ($ok && $shouldBumpAuthVersion && $id === $currentAdminId && session_status() === PHP_SESSION_ACTIVE) {
            $newVer = $this->userRepo->getAuthVersion($id);
            if ($newVer !== null) {
                session_regenerate_id(true);
                $_SESSION['auth_version'] = $newVer;
            }
        }

        return $ok ? [] : ['Failed to update user account.'];
    }

    // =========================================================================
    // DELETE (Admin, CSRF-protected POST, self-delete protected)
    // =========================================================================
    public function deleteUser(int $id, int $currentAdminId, ?string $csrfToken): array
    {
        if (!$this->auth->verifyCsrfToken($csrfToken)) {
            return ['Invalid security token. Please try again.'];
        }
        if ($id <= 0) {
            return ['Invalid user ID.'];
        }
        if ($id === $currentAdminId) {
            return ['You cannot delete your own administrator account while logged in.'];
        }
        $existing = $this->getUserById($id);
        if (!$existing) {
            return ['User account not found.'];
        }

        try {
            return $this->userRepo->deleteById($id) ? [] : ['Failed to delete user account.'];
        } catch (PDOException $e) {
            error_log('[UserController::deleteUser] ' . $e->getMessage());
            $sqlState = (string)$e->getCode();
            $driverCode = (int)($e->errorInfo[1] ?? 0);
            if ($sqlState === '23000' || $driverCode === 1451) {
                return ['This user cannot be deleted because they have associated records (such as coaching sessions or moderation logs). Consider suspending the account instead to preserve data integrity.'];
            }
            return ['Unable to delete this user account due to a database error.'];
        }
    }

    // =========================================================================
    // FRONTOFFICE: UPDATE OWN PROFILE (User / Coach / Admin)
    // =========================================================================
    public function updateOwnProfile(int $userId, array $post): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['Invalid security token. Please try again.'];
        }

        $existingCred = $this->userRepo->findCredentialsById($userId);
        if (!$existingCred) {
            return ['User account not found.'];
        }

        $fullName        = trim((string)($post['full_name'] ?? ''));
        $email           = trim((string)($post['email'] ?? ''));
        $phone           = trim((string)($post['phone'] ?? ''));
        $currentPassword = (string)($post['current_password'] ?? '');
        $newPassword     = (string)($post['new_password'] ?? '');
        $confirmPassword = (string)($post['new_password_confirm'] ?? '');

        $emailChanged    = strtolower($email) !== strtolower((string)$existingCred['email']);
        $passwordChanged = $newPassword !== '';

        $errors = [];
        if ($fullName === '' || mb_strlen($fullName) < 3 || mb_strlen($fullName) > 120 || !preg_match('/^[\p{L}\s\-\'\.]+$/u', $fullName)) {
            $errors[] = 'Full name must contain only letters and spaces (3 to 120 characters).';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        } elseif ($this->emailExists($email, $userId)) {
            $errors[] = 'This email address is already in use by another account.';
        }
        if ($phone !== '' && !preg_match('/^\+?[0-9\s\-]{8,20}$/', $phone)) {
            $errors[] = 'Phone number must contain 8 to 20 digits.';
        }
        if ($emailChanged || $passwordChanged) {
            if ($currentPassword === '') {
                $errors[] = 'Current password is required to change your email address or password.';
            } elseif (!password_verify($currentPassword, (string)$existingCred['password_hash'])) {
                $errors[] = 'Your current password is incorrect.';
            }
        }
        if ($passwordChanged) {
            if (mb_strlen($newPassword) < 8 || !preg_match('/[A-Za-z]/', $newPassword) || !preg_match('/[0-9]/', $newPassword)) {
                $errors[] = 'New password must be at least 8 characters and include letters and digits.';
            }
            if ($newPassword !== $confirmPassword) {
                $errors[] = 'New password confirmation does not match.';
            }
        }

        if (!empty($errors)) {
            return $errors;
        }

        $securitySensitive = $passwordChanged || $emailChanged;
        try {
            $tx = $this->userRepo->updateOwnProfileTransaction(
                $userId,
                $fullName,
                $email,
                $phone !== '' ? $phone : null,
                $passwordChanged ? password_hash($newPassword, PASSWORD_DEFAULT) : null,
                $securitySensitive
            );
            $ok = $tx['ok'];
            $newAuthVersion = $tx['auth_version'];
        } catch (Throwable $e) {
            error_log('[UserController::updateOwnProfile] ' . $e->getMessage());
            return ['Unable to update your profile. Please try again.'];
        }

        if ($ok && $securitySensitive && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
            if ($newAuthVersion !== null) {
                $_SESSION['auth_version'] = $newAuthVersion;
            }
        }

        return $ok ? [] : ['Unable to update your profile. Please try again.'];
    }

    /**
     * Read-only cross-module activity counts for a specific user (used in Backoffice User Details).
     */
    public function getUserCrossModuleSummary(int $userId): array
    {
        return $this->userRepo->getUserCrossModuleSummary($userId);
    }

    /**
     * Aggregate 7-module platform statistics for the unified Admin Backoffice Dashboard.
     */
    public function getPlatformOverviewStats(): array
    {
        return $this->userRepo->getPlatformOverviewStats();
    }

    public function handleRoute(string $action, AuthController $authController, RoleController $roleController, ArticleController $articleController, BlogAuthAdapter $blogAuth, PDO $pdo, ?string $flashMessage = null, string $flashType = 'success'): void
    {
        // Profile "My Blog Activity" (Liked / Saved tabs) reads engagement data through the Blog controller layer.
        $engagementController = new EngagementController($blogAuth);

        switch ($action) {
    case 'home':
        $currentUser = $authController->getCurrentUser();
        $stats       = $this->getStats();
        $needsSetup  = AuthController::isLocalhost() && !$authController->hasAnyAdmin();
        require_once __DIR__ . '/../../Models/Shared/AdvancedFeaturesRepository.php';
        $advRepo     = new AdvancedFeaturesRepository($pdo);
        $homeUserId  = $currentUser ? $currentUser->getId() : null;
        $homeLife    = $advRepo->getHbLifeData($homeUserId);
        $homeMarket  = array_slice(
            array_values(array_filter(
                (new MarketplaceRepository($pdo))->listings(),
                static fn(array $item): bool => ($item['status'] ?? '') === 'Available'
            )),
            0,
            4
        );
        $homeHubMeta = [
            'points_balance' => ($homeUserId !== null && $advRepo->isPhase8Migrated()) ? $advRepo->getUserPointsBalance($homeUserId) : null,
            'unread_notifs'  => ($homeUserId !== null && $advRepo->isPhase8Migrated()) ? $advRepo->unreadCount($homeUserId) : 0,
        ];
        $currentPage = 'home';
        require __DIR__ . '/../../Views/Frontoffice/shared/home.php';
        break;


    case 'setup':
        // Prefer secure CLI-only provisioning (Controllers/Commands/create_admin.php).
        // Web-based setup is disabled by default and never permitted on initialized or non-loopback instances.
        $allowWebSetup = getenv('HBFITESS_ALLOW_WEB_SETUP') === '1';
        if (!$allowWebSetup || !AuthController::isLocalhost() || $authController->hasAnyAdmin()) {
            http_response_code(403);
            header('Content-Type: text/plain; charset=utf-8');
            echo '403 Forbidden: Web-based administrator setup is disabled. Use CLI Controllers/Commands/create_admin.php on a fresh installation.';
            exit;
        }
        $errors = [];
        $old    = [
            'admin_name'  => 'HB Fitness Admin',
            'admin_email' => 'admin@hbfitess.local',
        ];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old['admin_name']  = trim((string)($_POST['admin_name'] ?? ''));
            $old['admin_email'] = trim((string)($_POST['admin_email'] ?? ''));
            $errors = $authController->setupLocalDemoAccounts($_POST);
            if (empty($errors)) {
                AuthController::flash('Local demo accounts created securely with hashed passwords! You can now log in.');
                header('Location: index.php?action=login');
                exit;
            }
        }
        $csrfToken   = $authController->getCsrfToken();
        $currentUser = null;
        $currentPage = 'setup';
        require __DIR__ . '/../../Views/Frontoffice/user/login.php';
        break;

    case 'login':
        $returnUrl = trim((string)($_POST['return_url'] ?? $_GET['return'] ?? ''));
        if (!preg_match('/^index\.php\?page=store(?:&listing=\d+|&basket=1)?$/', $returnUrl)) {
            $returnUrl = '';
        }
        if (AuthController::isAuthenticated()) {
            $me = $authController->getCurrentUser();
            if ($me) {
                $defaultDest = 'index.php?action=' . ($me->getRoleName() === 'admin' ? 'admin_dashboard' : 'home');
                header('Location: ' . ($returnUrl !== '' ? $returnUrl : $defaultDest));
                exit;
            }
        }
        $errors = [];
        $old    = ['email' => ''];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old['email'] = trim((string)($_POST['email'] ?? ''));
            $errors       = $authController->login($_POST);
            if (empty($errors)) {
                unset(
                    $_SESSION['show_passkey_setup_prompt'],
                    $_SESSION['passkey_onboarding_user_id'],
                    $_SESSION['passkey_onboarding_expires_at']
                );
                require_once __DIR__ . '/PasskeyController.php';
                $passkeyController = new PasskeyController($authController);
                if ($passkeyController->isAvailable() && !$passkeyController->hasPasskeys((int)$_SESSION['user_id'])) {
                    $_SESSION['show_passkey_setup_prompt'] = true;
                    $_SESSION['passkey_onboarding_user_id'] = (int)$_SESSION['user_id'];
                    $_SESSION['passkey_onboarding_expires_at'] = time() + 300;
                }
                $target = (($_SESSION['role'] ?? '') === 'admin') ? 'admin_dashboard' : 'home';
                AuthController::flash('Welcome back, ' . tr_name((string)($_SESSION['full_name'] ?? 'Athlete')) . '!');
                $postReturn = trim((string)($_POST['return_url'] ?? ''));
                if (preg_match('/^index\.php\?page=store(?:&listing=\d+|&basket=1)?$/', $postReturn)) {
                    header('Location: ' . $postReturn);
                } else {
                    header('Location: index.php?action=' . $target);
                }
                exit;
            }
        }
        $csrfToken   = $authController->getCsrfToken();
        $needsSetup  = AuthController::isLocalhost() && !$authController->hasAnyAdmin();
        $currentUser = null;
        $currentPage = 'login';
        require __DIR__ . '/../../Views/Frontoffice/user/login.php';
        break;

    case 'forgot_password':
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $authController->requestPasswordReset($_POST);
            if (empty($errors)) {
                AuthController::flash('If an active account matches that email, a reset link has been sent to the local test inbox.');
                header('Location: index.php?action=login');
                exit;
            }
        }
        $csrfToken   = $authController->getCsrfToken();
        $currentUser = null;
        $currentPage = 'forgot_password';
        require __DIR__ . '/../../Views/Frontoffice/user/forgotPassword.php';
        break;

    case 'reset_password':
        $token = trim((string)($_POST['token'] ?? $_GET['token'] ?? ''));
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $authController->resetPassword($token, $_POST);
            if (empty($errors)) {
                AuthController::flash('Your password has been reset. You can now log in.');
                header('Location: index.php?action=login');
                exit;
            }
        }
        $isValidToken = $authController->isPasswordResetTokenValid($token);
        $csrfToken    = $authController->getCsrfToken();
        $currentUser  = null;
        $currentPage  = 'reset_password';
        require __DIR__ . '/../../Views/Frontoffice/user/resetPassword.php';
        break;

    case 'register':
        $existingRegUser = $authController->getCurrentUser();
        if ($existingRegUser !== null) {
            header('Location: index.php?action=' . ($existingRegUser->getRoleName() === 'admin' ? 'admin_dashboard' : 'home'));
            exit;
        }
        $errors = [];
        $old    = ['full_name' => '', 'email' => '', 'phone' => ''];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = [
                'full_name' => trim((string)($_POST['full_name'] ?? '')),
                'email'     => trim((string)($_POST['email'] ?? '')),
                'phone'     => trim((string)($_POST['phone'] ?? '')),
            ];
            $errors = $authController->register($_POST);
            if (empty($errors)) {
                AuthController::flash('Account created successfully! Please log in with your email and password.');
                header('Location: index.php?action=login&registered=1');
                exit;
            }
        }
        $csrfToken   = $authController->getCsrfToken();
        $currentUser = null;
        $currentPage = 'register';
        require __DIR__ . '/../../Views/Frontoffice/user/register.php';
        break;

    case 'logout':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$authController->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            $activeUser = $authController->getCurrentUser();
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                http_response_code(405);
                header('Allow: POST');
            } else {
                http_response_code(403);
            }
            AuthController::flash('Invalid logout request. Please use the Logout button.', 'error');
            $dest = $activeUser
                ? ($activeUser->getRoleName() === 'admin' ? 'admin_dashboard' : 'profile')
                : 'login';
            header('Location: index.php?action=' . $dest, true, 303);
            exit;
        }
        $authController->logout();
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        AuthController::flash('You have been logged out securely.');
        header('Location: index.php?action=login');
        exit;


    case 'dashboard':
        $currentUser = $authController->requireAuth();
        $destination = $currentUser->getRoleName() === 'admin' ? 'admin_dashboard' : 'home';
        header('Location: index.php?action=' . $destination);
        exit;

    case 'profile':
        $currentUser = $authController->requireAuth();
        if ($currentUser->getRoleName() === 'admin') {
            header('Location: index.php?action=admin_profile');
            exit;
        }
        require_once __DIR__ . '/PasskeyController.php';
        $passkeyCtrl       = new PasskeyController($authController);
        $passkeysAvailable = $passkeyCtrl->isAvailable();
        $passkeys          = $passkeyCtrl->listForUser($currentUser->getId());
        $csrfToken         = $authController->getCsrfToken();
        $blogCsrfToken     = $blogAuth->getCsrfToken();
        $activityCounts    = $engagementController->getUserActivityCounts($currentUser->getId());
        $likedActivity     = $engagementController->getLikedArticlesWithDates($currentUser->getId(), 12);
        $savedActivity     = $engagementController->getSavedArticlesWithDates($currentUser->getId(), 12);
        $myBookings        = (new SessionRepository($pdo))->bookingsForUser($currentUser->getId());
        $myEventRegs       = $this->userRepo->getRecentEventRegistrations($currentUser->getId(), 5);
        $myMarketOrders    = (new MarketplaceRepository($pdo))->ordersForBuyer($currentUser->getId(), 5);
        $myCoachRecipeCount = 0;
        $myCoachSessionCount = 0;
        require_once __DIR__ . '/../../Models/Shared/AdvancedFeaturesRepository.php';
        $verifiedCoachIds = (new AdvancedFeaturesRepository($pdo))->getVerifiedActiveCoachIdSet();
        if ($currentUser->getRoleName() === 'coach') {
            $myCoachRecipeCount  = count((new RecipeRepository($pdo))->recipes(null, null, $currentUser->getId()));
            $myCoachSessionCount = count((new SessionRepository($pdo))->allSessions($currentUser->getId()));
        }
        $canAuthorArticles = in_array($currentUser->getRoleName(), ['coach', 'admin'], true);
        $myArticlesTotal   = $canAuthorArticles ? $articleController->countAuthorArticles($currentUser->getId()) : 0;
        $myStatusFilter    = in_array((string)($_GET['my_status'] ?? ''), ['published', 'draft', 'scheduled'], true)
            ? (string)$_GET['my_status']
            : '';
        $mySort            = in_array((string)($_GET['my_sort'] ?? ''), ['recently_updated', 'newest', 'most_viewed', 'most_liked'], true)
            ? (string)$_GET['my_sort']
            : 'recently_updated';
        $myPage            = max(1, (int)($_GET['my_p'] ?? 1));
        $myArticlesResult  = $canAuthorArticles
            ? $articleController->queryArticles([
                'author_id'          => $currentUser->getId(),
                'status'             => $myStatusFilter,
                'include_non_public' => true,
                'sort'               => $mySort,
                'page'               => $myPage,
                'per_page'           => 6,
                'current_user_id'    => $currentUser->getId(),
            ])
            : ['items' => [], 'total' => 0, 'page' => 1, 'per_page' => 6, 'total_pages' => 1];
        $reqTab            = (string)($_GET['tab'] ?? '');
        $activeActivityTab = 'liked';
        if ($reqTab === 'saved') {
            $activeActivityTab = 'saved';
        } elseif ($canAuthorArticles && ($reqTab === 'articles' || isset($_GET['my_status']) || isset($_GET['my_sort']) || isset($_GET['my_p']))) {
            $activeActivityTab = 'articles';
        }
        $currentPage = 'profile';
        require __DIR__ . '/../../Views/Frontoffice/user/profile.php';
        break;

    case 'edit_profile':
        $currentUser = $authController->requireAuth();
        if ($currentUser->getRoleName() === 'admin') {
            header('Location: index.php?action=admin_edit_profile');
            exit;
        }
        $errors      = [];
        $old         = [
            'full_name' => $currentUser->getFullName(),
            'email'     => $currentUser->getEmail(),
            'phone'     => $currentUser->getPhone() ?? '',
        ];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = [
                'full_name' => trim((string)($_POST['full_name'] ?? '')),
                'email'     => trim((string)($_POST['email'] ?? '')),
                'phone'     => trim((string)($_POST['phone'] ?? '')),
            ];
            $errors = $this->updateOwnProfile($currentUser->getId(), $_POST);
            if (empty($errors)) {
                AuthController::flash('Your profile has been updated successfully.');
                header('Location: index.php?action=profile');
                exit;
            }
        }
        $csrfToken   = $authController->getCsrfToken();
        $currentPage = 'edit_profile';
        require __DIR__ . '/../../Views/Frontoffice/user/editProfile.php';
        break;


    case 'admin_profile':
        $currentUser = $authController->requireRole('admin');
        require_once __DIR__ . '/PasskeyController.php';
        $passkeyCtrl       = new PasskeyController($authController);
        $passkeysAvailable = $passkeyCtrl->isAvailable();
        $passkeys          = $passkeyCtrl->listForUser($currentUser->getId());
        $csrfToken         = $authController->getCsrfToken();
        $blogCsrfToken     = $blogAuth->getCsrfToken();
        $activityCounts    = $engagementController->getUserActivityCounts($currentUser->getId());
        $likedActivity     = $engagementController->getLikedArticlesWithDates($currentUser->getId(), 12);
        $savedActivity     = $engagementController->getSavedArticlesWithDates($currentUser->getId(), 12);
        $myBookings        = (new SessionRepository($pdo))->bookingsForUser($currentUser->getId());
        $myEventRegs       = $this->userRepo->getRecentEventRegistrations($currentUser->getId(), 5);
        $myMarketOrders    = (new MarketplaceRepository($pdo))->ordersForBuyer($currentUser->getId(), 5);
        $myCoachRecipeCount = 0;
        $myCoachSessionCount = 0;
        require_once __DIR__ . '/../../Models/Shared/AdvancedFeaturesRepository.php';
        $verifiedCoachIds = (new AdvancedFeaturesRepository($pdo))->getVerifiedActiveCoachIdSet();
        if ($currentUser->getRoleName() === 'coach') {
            $myCoachRecipeCount  = count((new RecipeRepository($pdo))->recipes(null, null, $currentUser->getId()));
            $myCoachSessionCount = count((new SessionRepository($pdo))->allSessions($currentUser->getId()));
        }
        $canAuthorArticles = true;
        $myArticlesTotal   = $articleController->countAuthorArticles($currentUser->getId());
        $myStatusFilter    = in_array((string)($_GET['my_status'] ?? ''), ['published', 'draft', 'scheduled'], true)
            ? (string)$_GET['my_status']
            : '';
        $mySort            = in_array((string)($_GET['my_sort'] ?? ''), ['recently_updated', 'newest', 'most_viewed', 'most_liked'], true)
            ? (string)$_GET['my_sort']
            : 'recently_updated';
        $myPage            = max(1, (int)($_GET['my_p'] ?? 1));
        $myArticlesResult  = $articleController->queryArticles([
            'author_id'          => $currentUser->getId(),
            'status'             => $myStatusFilter,
            'include_non_public' => true,
            'sort'               => $mySort,
            'page'               => $myPage,
            'per_page'           => 6,
            'current_user_id'    => $currentUser->getId(),
        ]);
        $reqTab            = (string)($_GET['tab'] ?? '');
        $activeActivityTab = 'liked';
        if ($reqTab === 'saved') {
            $activeActivityTab = 'saved';
        } elseif ($reqTab === 'articles' || isset($_GET['my_status']) || isset($_GET['my_sort']) || isset($_GET['my_p'])) {
            $activeActivityTab = 'articles';
        }
        $currentPage = 'admin_profile';
        require __DIR__ . '/../../Views/Backoffice/user/profile.php';
        break;

    case 'admin_edit_profile':
        $currentUser = $authController->requireRole('admin');
        $errors      = [];
        $old         = [
            'full_name' => $currentUser->getFullName(),
            'email'     => $currentUser->getEmail(),
            'phone'     => $currentUser->getPhone() ?? '',
        ];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = [
                'full_name' => trim((string)($_POST['full_name'] ?? '')),
                'email'     => trim((string)($_POST['email'] ?? '')),
                'phone'     => trim((string)($_POST['phone'] ?? '')),
            ];
            $errors = $this->updateOwnProfile($currentUser->getId(), $_POST);
            if (empty($errors)) {
                AuthController::flash('Your administrator profile has been updated successfully.');
                header('Location: index.php?action=admin_profile');
                exit;
            }
        }
        $csrfToken   = $authController->getCsrfToken();
        $currentPage = 'admin_profile';
        require __DIR__ . '/../../Views/Backoffice/user/editProfile.php';
        break;

    case 'admin_user_details':
        $currentUser = $authController->requireRole('admin');
        $targetId    = (int)($_GET['id'] ?? 0);
        $targetUser  = $this->getUserById($targetId);
        if (!$targetUser) {
            AuthController::flash('User account not found.', 'error');
            header('Location: index.php?action=admin_users');
            exit;
        }
        $userSummary = $this->getUserCrossModuleSummary($targetId);
        require __DIR__ . '/../../Views/Backoffice/user/userDetails.php';
        break;

    case 'admin_dashboard':
        $currentUser   = $authController->requireRole('admin');
        $stats         = $this->getStats();
        $platformStats = $this->getPlatformOverviewStats();
        $recentUsers   = array_slice($this->getAllUsers(), 0, 6);
        $roles         = $roleController->getAllRoles();
        $statuses      = $roleController->getAllStatuses();
        $currentPage   = 'admin_dashboard';
        require __DIR__ . '/../../Views/Backoffice/user/dashboard.php';
        break;


    case 'admin_users':
        $currentUser = $authController->requireRole('admin');
        $search      = trim((string)($_GET['search'] ?? ''));
        $filterRole  = isset($_GET['role_id']) && $_GET['role_id'] !== '' ? (int)$_GET['role_id'] : null;
        $filterStat  = isset($_GET['status_id']) && $_GET['status_id'] !== '' ? (int)$_GET['status_id'] : null;

        $users       = $this->getAllUsers($search, $filterRole, $filterStat);
        $roles       = $roleController->getAllRoles();
        $statuses    = $roleController->getAllStatuses();
        $stats       = $this->getStats();
        $csrfToken   = $authController->getCsrfToken();
        $currentPage = 'admin_users';
        require __DIR__ . '/../../Views/Backoffice/user/listUsers.php';
        break;

    case 'admin_create_user':
        $currentUser = $authController->requireRole('admin');
        $roles       = $roleController->getAllRoles();
        $statuses    = $roleController->getAllStatuses();
        $errors      = [];
        $old         = [
            'full_name' => '',
            'email'     => '',
            'phone'     => '',
            'role_id'   => 2,
            'status_id' => 1,
        ];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = [
                'full_name' => trim((string)($_POST['full_name'] ?? '')),
                'email'     => trim((string)($_POST['email'] ?? '')),
                'phone'     => trim((string)($_POST['phone'] ?? '')),
                'role_id'   => (int)($_POST['role_id'] ?? 2),
                'status_id' => (int)($_POST['status_id'] ?? 1),
            ];
            $errors = $this->createUser($_POST);
            if (empty($errors)) {
                AuthController::flash('User account created successfully with hashed password.');
                header('Location: index.php?action=admin_users');
                exit;
            }
        }
        $csrfToken   = $authController->getCsrfToken();
        $currentPage = 'admin_create_user';
        require __DIR__ . '/../../Views/Backoffice/user/createUser.php';
        break;

    case 'admin_update_user':
        $currentUser = $authController->requireRole('admin');
        $targetId    = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
        $targetUser  = $this->getUserById($targetId);
        if (!$targetUser) {
            AuthController::flash('User account not found.', 'error');
            header('Location: index.php?action=admin_users');
            exit;
        }
        $roles    = $roleController->getAllRoles();
        $statuses = $roleController->getAllStatuses();
        $errors   = [];
        $old      = [
            'full_name' => $targetUser->getFullName(),
            'email'     => $targetUser->getEmail(),
            'phone'     => $targetUser->getPhone() ?? '',
            'role_id'   => $targetUser->getRoleId(),
            'status_id' => $targetUser->getStatusId(),
        ];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = [
                'full_name' => trim((string)($_POST['full_name'] ?? '')),
                'email'     => trim((string)($_POST['email'] ?? '')),
                'phone'     => trim((string)($_POST['phone'] ?? '')),
                'role_id'   => (int)($_POST['role_id'] ?? $targetUser->getRoleId()),
                'status_id' => (int)($_POST['status_id'] ?? $targetUser->getStatusId()),
            ];
            $errors = $this->updateUser($targetId, $_POST, $currentUser->getId());
            if (empty($errors)) {
                AuthController::flash("User #{$targetId} updated successfully.");
                header('Location: index.php?action=admin_users');
                exit;
            }
        }
        $csrfToken   = $authController->getCsrfToken();
        $currentPage = 'admin_users';
        require __DIR__ . '/../../Views/Backoffice/user/updateUser.php';
        break;

    case 'admin_delete_user':
        $currentUser = $authController->requireRole('admin');
        $targetId    = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
        $targetUser  = $this->getUserById($targetId);
        if (!$targetUser) {
            AuthController::flash('User account not found.', 'error');
            header('Location: index.php?action=admin_users');
            exit;
        }
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $this->deleteUser($targetId, $currentUser->getId(), $_POST['csrf_token'] ?? null);
            if (empty($errors)) {
                AuthController::flash("User #{$targetId} ({$targetUser->getFullName()}) has been deleted.");
                header('Location: index.php?action=admin_users');
                exit;
            }
        }
        $csrfToken   = $authController->getCsrfToken();
        $currentPage = 'admin_users';
        require __DIR__ . '/../../Views/Backoffice/user/deleteUser.php';
        break;

    case 'admin_roles':
        $currentUser = $authController->requireRole('admin');
        $errors      = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $uid      = (int)($_POST['user_id'] ?? 0);
            $roleId   = (int)($_POST['role_id'] ?? 0);
            $statusId = (int)($_POST['status_id'] ?? 0);
            $errors   = $roleController->updateUserRoleAndStatus(
                $uid,
                $roleId,
                $statusId,
                $currentUser->getId(),
                $_POST['csrf_token'] ?? null
            );
            if (empty($errors)) {
                AuthController::flash("Role & status updated for user #{$uid}.");
                header('Location: index.php?action=admin_roles');
                exit;
            }
        }
        $roles       = $roleController->getAllRoles();
        $statuses    = $roleController->getAllStatuses();
        $users       = $this->getAllUsers();
        $csrfToken   = $authController->getCsrfToken();
        $currentPage = 'admin_roles';
        require __DIR__ . '/../../Views/Backoffice/user/manageRoles.php';
        break;

        }
    }
}
