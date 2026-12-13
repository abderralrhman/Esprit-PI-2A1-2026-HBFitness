<?php
declare(strict_types=1);

/**
 * index.php — Unified Front Controller & Router (HB FITNESS - User, Market, Blog & Events Integration)
 * ESPRIT School of Engineering — Web Technologies 2A (2026-2027)
 */

// 0. Global fail-safe exception handler — prevents leaking SQL errors, paths, or stack traces
ini_set('display_errors', '0');
set_exception_handler(static function (Throwable $e): void {
    error_log(sprintf('[HB FITNESS] Uncaught %s: %s in %s:%d', get_class($e), $e->getMessage(), $e->getFile(), $e->getLine()));
    if (!headers_sent()) {
        $status = ($e instanceof PDOException) ? 503 : 500;
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
    }
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>Service Unavailable — HB FITNESS</title></head>'
       . '<body style="font-family:sans-serif;max-width:540px;margin:60px auto;padding:20px;text-align:center;">'
       . '<h1>Service Temporarily Unavailable</h1>'
       . '<p>An unexpected application or database error occurred. Please try again later or contact an administrator.</p>'
       . '</body></html>';
    exit;
});

// 1. Secure session configuration (MUST precede session_start)
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || ((int)($_SERVER['SERVER_PORT'] ?? 80) === 443);

ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
if ($isHttps) {
    ini_set('session.cookie_secure', '1');
}
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// 2. Session expiration after 30 minutes of inactivity (1800 seconds)
$sessionLifetime = 1800;
if (isset($_SESSION['last_activity']) && (time() - (int)$_SESSION['last_activity'] > $sessionLifetime)) {
    $_SESSION = [];
    session_destroy();
    session_start();
    $_SESSION['flash_message'] = 'Your session expired after 30 minutes of inactivity. Please log in again.';
    $_SESSION['flash_type']    = 'error';
}
$_SESSION['last_activity'] = time();

require_once __DIR__ . '/includes/i18n.php';
require_once __DIR__ . '/includes/HttpHelper.php';
initialize_language($isHttps);

// 3. HTTP security headers
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header(
    "Content-Security-Policy: default-src 'self'; "
    . "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://fonts.googleapis.com; "
    . "font-src 'self' https://cdnjs.cloudflare.com https://fonts.gstatic.com; "
    . "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; "
    . "img-src 'self' data:;"
);

// 4. Load Controllers (User Management)
require_once __DIR__ . '/Controllers/AuthController.php';
require_once __DIR__ . '/Controllers/UserController.php';
require_once __DIR__ . '/Controllers/RoleController.php';
require_once __DIR__ . '/Controllers/WorkoutController.php';
require_once __DIR__ . '/Controllers/SessionController.php';
require_once __DIR__ . '/Models/RecipeRepository.php';
require_once __DIR__ . '/Controllers/RecipeController.php';

// Load Controllers & Repository (Marketplace)
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/Models/MarketplaceRepository.php';
require_once __DIR__ . '/Controllers/PageController.php';

// Load Controllers & Shared Auth Adapter (Blog Management)
require_once __DIR__ . '/Controllers/Blog/BlogAuthAdapter.php';
require_once __DIR__ . '/Controllers/Blog/BlogContentService.php';
require_once __DIR__ . '/Controllers/Blog/CategoryTagController.php';
require_once __DIR__ . '/Controllers/Blog/EngagementController.php';
require_once __DIR__ . '/Controllers/Blog/ArticleController.php';
require_once __DIR__ . '/Controllers/Blog/CommentController.php';

$authController    = new AuthController();
$userController    = new UserController($authController);
$roleController    = new RoleController($authController);

// Module 4 routes share User Management's session and unified database.
$module4Action = $_GET['action'] ?? null;
$module4SponsorActions = [
    'sponsor',
    'admin_sponsors',
    'admin_create_sponsor',
    'admin_update_sponsor',
    'admin_delete_sponsor',
    'admin_sponsor_qr',
    'admin_sponsor_qr_image'
];
$module4EventActions = [
    'events', 'event', 'event_register', 'event_cancel', 'admin_events',
    'admin_create_event', 'admin_update_event', 'admin_delete_event', 'admin_event_registrations',
];
$isSponsorAction = in_array($module4Action, $module4SponsorActions, true);
if ($isSponsorAction || in_array($module4Action, $module4EventActions, true)) {
    require_once __DIR__ . '/Controllers/EventModuleRequest.php';
    require_once __DIR__ . '/Controllers/SponsorController.php';
    require_once __DIR__ . '/Controllers/EventController.php';
    [$flashMessage, $flashType] = AuthController::pullFlash();
    try {
        $db = Database::getConnexion();
        $sponsors = new SponsorRepository($db);
        if ($isSponsorAction) {
            (new SponsorController($authController, $sponsors))->handle($module4Action, $flashMessage, $flashType);
        } else {
            $events = new EventRepository($db, $sponsors);
            $registrations = new EventRegistrationRepository($db, $events);
            (new EventController($authController, $sponsors, $events, $registrations))
                ->handle($module4Action, $flashMessage, $flashType);
        }
    } catch (PDOException $error) {
        error_log('[HB FITNESS Events & Sponsors] ' . $error->getMessage());
        EventModuleRequest::fail(503, 'Events & Sponsors is temporarily unavailable.');
    }
    return;
}

$blogAuth              = new BlogAuthAdapter();
$categoryTagController = new CategoryTagController($blogAuth);
$engagementController  = new EngagementController($blogAuth);
$articleController     = new ArticleController($blogAuth);
$commentController     = new CommentController($blogAuth);

// Determine action: supports ?action=... (User module standard) and ?page=... (Market module standard)
$action = (string)($_GET['action'] ?? ($_GET['page'] ?? 'home'));
[$flashMessage, $flashType] = AuthController::pullFlash();

// 5. Route requests to Controllers & Views
switch ($action) {
    case 'smart_dashboard':
    case 'green_impact':
    case 'hb_life':
    case 'hb_points':
    case 'transformation_journey':
    case 'notifications':
    case 'accessibility':
    case 'admin_verified_coaches':
        require_once __DIR__ . '/Controllers/AdvancedFeaturesController.php';
        (new AdvancedFeaturesController($authController, Database::getConnexion()))->handle($action);
        break;

    case 'my_qr_ticket':
    case 'admin_qr_checkin':
        require_once __DIR__ . '/Controllers/QrCheckinController.php';
        (new QrCheckinController($authController, Database::getConnexion()))->handle($action);
        break;

    case 'passkey_register_options':
    case 'passkey_register_verify':
    case 'passkey_onboarding_cancel':
    case 'passkey_login_options':
    case 'passkey_login_verify':
    case 'passkey_delete':
        require_once __DIR__ . '/Controllers/PasskeyController.php';
        try {
            (new PasskeyController($authController))->handle($action);
        } catch (Throwable $error) {
            error_log('[HB FITNESS Passkey] ' . get_class($error) . ': ' . $error->getMessage());
            http_response_code(503);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
            echo json_encode(['error' => 'Passkey services are not configured. Please use password sign-in.']);
        }
        exit;

    // =========================================================================
    // MARKETPLACE ROUTES (Atelier Market)
    // =========================================================================
    case 'store':
    case 'market':
        $_GET['page'] = 'store';
        $currentUser  = $authController->getCurrentUser();
        $currentPage  = 'store';
        try {
            (new PageController(new MarketplaceRepository(database()), $authController))->handle();
        } catch (Throwable $error) {
            error_log(sprintf('[Atelier Market pages] %s: %s', get_class($error), $error->getMessage()));
            http_response_code(500);
            echo 'Unable to connect to the database. Check the MySQL configuration.';
        }
        break;

    case 'market_admin':
    case 'admin_market':
        $currentUser  = $authController->requireRole('admin');
        $_GET['page'] = 'admin';
        $currentPage  = 'market_admin';
        try {
            (new PageController(new MarketplaceRepository(database()), $authController))->handle();
        } catch (Throwable $error) {
            error_log(sprintf('[Atelier Market pages] %s: %s', get_class($error), $error->getMessage()));
            http_response_code(500);
            echo 'Unable to connect to the database. Check the MySQL configuration.';
        }
        break;

    // =========================================================================
    // FRONTOFFICE PUBLIC ROUTES (User Management)
    // =========================================================================
    case 'home':
        $currentUser = $authController->getCurrentUser();
        if ($currentUser) {
            $destination = $currentUser->getRoleName() === 'admin' ? 'admin_dashboard' : 'profile';
            header('Location: index.php?action=' . $destination);
            exit;
        }
        $stats       = $userController->getStats();
        $needsSetup  = AuthController::isLocalhost() && !$authController->hasAnyAdmin();
        $currentPage = 'home';
        require __DIR__ . '/Views/Frontoffice/home.php';
        break;

    case 'workouts':
        (new WorkoutController(Database::getConnexion(), $authController))->showPlans();
        break;

    case 'fitness_assistant':
        header('Location: index.php?action=home');
        exit;

    case 'fitness_assistant_chat':
        require_once __DIR__ . '/Controllers/FitnessAssistantController.php';
        (new FitnessAssistantController())->handle($authController);

    case 'setup':
        // Prefer secure CLI-only provisioning (scripts/create_admin.php).
        // Web-based setup is disabled by default and never permitted on initialized or non-loopback instances.
        $allowWebSetup = getenv('HBFITESS_ALLOW_WEB_SETUP') === '1';
        if (!$allowWebSetup || !AuthController::isLocalhost() || $authController->hasAnyAdmin()) {
            http_response_code(403);
            header('Content-Type: text/plain; charset=utf-8');
            echo '403 Forbidden: Web-based administrator setup is disabled. Use CLI scripts/create_admin.php on a fresh installation.';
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
        require __DIR__ . '/Views/Frontoffice/login.php';
        break;

    case 'login':
        if (AuthController::isAuthenticated()) {
            $me = $authController->getCurrentUser();
            if ($me) {
                header('Location: index.php?action=' . ($me->getRoleName() === 'admin' ? 'admin_dashboard' : 'profile'));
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
                require_once __DIR__ . '/Controllers/PasskeyController.php';
                $passkeyController = new PasskeyController($authController);
                if (!$passkeyController->hasPasskeys((int)$_SESSION['user_id'])) {
                    $_SESSION['show_passkey_setup_prompt'] = true;
                    $_SESSION['passkey_onboarding_user_id'] = (int)$_SESSION['user_id'];
                    $_SESSION['passkey_onboarding_expires_at'] = time() + 300;
                }
                $target = (($_SESSION['role'] ?? '') === 'admin') ? 'admin_dashboard' : 'profile';
                AuthController::flash('Welcome back, ' . ($_SESSION['full_name'] ?? 'Athlete') . '!');
                header('Location: index.php?action=' . $target);
                exit;
            }
        }
        $csrfToken   = $authController->getCsrfToken();
        $needsSetup  = AuthController::isLocalhost() && !$authController->hasAnyAdmin();
        $currentUser = null;
        $currentPage = 'login';
        require __DIR__ . '/Views/Frontoffice/login.php';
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
        require __DIR__ . '/Views/Frontoffice/forgotPassword.php';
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
        require __DIR__ . '/Views/Frontoffice/resetPassword.php';
        break;

    case 'register':
        if ($authController->getCurrentUser() !== null) {
            header('Location: index.php?action=profile');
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
        require __DIR__ . '/Views/Frontoffice/register.php';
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

    // =========================================================================
    // COACHING SESSION ROUTES
    // =========================================================================
    case 'sessions':
        $currentUser = $authController->getCurrentUser();
        $sessionRepository = new SessionRepository(Database::getConnexion());
        $upcoming = $sessionRepository->upcoming();
        require_once __DIR__ . '/Models/AdvancedFeaturesRepository.php';
        $verifiedCoachIds = (new AdvancedFeaturesRepository(Database::getConnexion()))->getVerifiedActiveCoachIdSet();
        $csrfToken = $authController->getCsrfToken();
        $currentPage = 'sessions';
        require __DIR__ . '/Views/Frontoffice/sessions.php';
        break;

    case 'my_bookings':
        $currentUser = $authController->requireAuth();
        $sessionRepository = new SessionRepository(Database::getConnexion());
        $bookings = $sessionRepository->bookingsForUser($currentUser->getId());
        $csrfToken = $authController->getCsrfToken();
        $currentPage = 'sessions';
        require __DIR__ . '/Views/Frontoffice/bookings.php';
        break;

    case 'book_session':
        $currentUser = $authController->requireAuth();
        HttpHelper::requirePost();
        if (!$authController->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            AuthController::flash('Your form has expired. Please try again.', 'error');
        } else {
            try {
                $bookedSessionId = (int)($_POST['session_id'] ?? 0);
                $sessionRepository = new SessionRepository(Database::getConnexion());
                $sessionRepository->book($bookedSessionId, $currentUser->getId());
                require_once __DIR__ . '/Models/AdvancedFeaturesRepository.php';
                $advRepo = new AdvancedFeaturesRepository(Database::getConnexion());
                $advRepo->awardPoints($currentUser->getId(), 'session_booking', 'training_session', $bookedSessionId, $currentUser->getId());
                $advRepo->notify($currentUser->getId(), 'booking', 'Booking Confirmed', 'Your coaching session booking is confirmed.', 'index.php?action=my_bookings', 'bk_' . $currentUser->getId() . '_' . $bookedSessionId);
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
            $sessionRepository = new SessionRepository(Database::getConnexion());
            $cancelled = $sessionRepository->cancel($cancelledSessionId, $currentUser->getId());
            if ($cancelled) {
                require_once __DIR__ . '/Models/AdvancedFeaturesRepository.php';
                $advRepo = new AdvancedFeaturesRepository(Database::getConnexion());
                $advRepo->reversePoints($currentUser->getId(), 'session_booking', 'training_session', $cancelledSessionId, $currentUser->getId());
                $advRepo->notify($currentUser->getId(), 'booking', 'Booking Cancelled', 'Your coaching session booking has been cancelled.', 'index.php?action=my_bookings', 'bk_can_' . $currentUser->getId() . '_' . $cancelledSessionId);
                require_once __DIR__ . '/Models/QrCheckinRepository.php';
                (new QrCheckinRepository(Database::getConnexion()))->revokeToken('session', $cancelledSessionId, $currentUser->getId());
            }
            AuthController::flash($cancelled ? 'Your booking has been cancelled.' : 'No cancellable upcoming booking was found.', $cancelled ? 'success' : 'error');
        }
        header('Location: index.php?action=my_bookings');
        exit;

    // =========================================================================
    // FRONTOFFICE PROTECTED ROUTES (User / Coach / Admin)
    // =========================================================================
    case 'dashboard':
        $currentUser = $authController->requireAuth();
        $destination = $currentUser->getRoleName() === 'admin' ? 'admin_dashboard' : 'profile';
        header('Location: index.php?action=' . $destination);
        exit;

    case 'profile':
        $currentUser = $authController->requireAuth();
        if ($currentUser->getRoleName() === 'admin') {
            header('Location: index.php?action=admin_profile');
            exit;
        }
        require_once __DIR__ . '/Controllers/PasskeyController.php';
        $passkeys          = (new PasskeyController($authController))->listForUser($currentUser->getId());
        $csrfToken         = $authController->getCsrfToken();
        $blogCsrfToken     = $blogAuth->getCsrfToken();
        $activityCounts    = $engagementController->getUserActivityCounts($currentUser->getId());
        $likedActivity     = $engagementController->getLikedArticlesWithDates($currentUser->getId(), 12);
        $savedActivity     = $engagementController->getSavedArticlesWithDates($currentUser->getId(), 12);
        $myBookings        = (new SessionRepository(Database::getConnexion()))->bookingsForUser($currentUser->getId());
        $evRegStmt         = Database::getConnexion()->prepare('SELECT er.event_id, e.title, e.event_date FROM event_registrations er INNER JOIN events e ON e.id = er.event_id WHERE er.user_id = :uid ORDER BY e.event_date DESC LIMIT 5');
        $evRegStmt->execute(['uid' => $currentUser->getId()]);
        $myEventRegs       = $evRegStmt->fetchAll(PDO::FETCH_ASSOC);
        $myMarketOrders    = (new MarketplaceRepository(Database::getConnexion()))->ordersForBuyer($currentUser->getId(), 5);
        $myCoachRecipeCount = 0;
        $myCoachSessionCount = 0;
        require_once __DIR__ . '/Models/AdvancedFeaturesRepository.php';
        $verifiedCoachIds = (new AdvancedFeaturesRepository(Database::getConnexion()))->getVerifiedActiveCoachIdSet();
        if ($currentUser->getRoleName() === 'coach') {
            $myCoachRecipeCount  = count((new RecipeRepository(Database::getConnexion()))->recipes(null, null, $currentUser->getId()));
            $myCoachSessionCount = count((new SessionRepository(Database::getConnexion()))->allSessions($currentUser->getId()));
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
        require __DIR__ . '/Views/Frontoffice/profile.php';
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
            $errors = $userController->updateOwnProfile($currentUser->getId(), $_POST);
            if (empty($errors)) {
                AuthController::flash('Your profile has been updated successfully.');
                header('Location: index.php?action=profile');
                exit;
            }
        }
        $csrfToken   = $authController->getCsrfToken();
        $currentPage = 'edit_profile';
        require __DIR__ . '/Views/Frontoffice/editProfile.php';
        break;

    // =========================================================================
    // BACKOFFICE PROTECTED ROUTES (Admin ONLY)
    // =========================================================================
    case 'recipes':
        $currentUser      = $authController->getCurrentUser();
        $recipeRepository = new RecipeRepository(Database::getConnexion());
        $activeCategory   = trim((string)($_GET['category'] ?? ''));
        if (!in_array($activeCategory, RecipeController::CATEGORIES, true)) {
            $activeCategory = '';
        }
        $search      = trim((string)($_GET['q'] ?? ''));
        $recipes     = $recipeRepository->recipes($activeCategory !== '' ? $activeCategory : null, $search);
        require_once __DIR__ . '/Models/AdvancedFeaturesRepository.php';
        $verifiedCoachIds = (new AdvancedFeaturesRepository(Database::getConnexion()))->getVerifiedActiveCoachIdSet();
        $currentPage = 'recipes';
        require __DIR__ . '/Views/Frontoffice/nutrition/recipes.php';
        break;
 
    case 'recipe_details':
        $currentUser      = $authController->getCurrentUser();
        $recipeRepository = new RecipeRepository(Database::getConnexion());
        $recipeController = new RecipeController();
        $recipe           = $recipeRepository->find((int)($_GET['id'] ?? 0));
        if (!$recipe) {
            AuthController::flash('Recipe not found.', 'error');
            header('Location: index.php?action=recipes');
            exit;
        }
        $canManage   = $currentUser && $recipeController->canManage($currentUser, $recipe);
        $csrfToken   = $authController->getCsrfToken();
        $currentPage = 'recipes';
        require __DIR__ . '/Views/Frontoffice/nutrition/recipeDetails.php';
        break;
 
    // =========================================================================
    // NUTRITION BACKOFFICE ROUTES (Admin: everything | Coach: own recipes)
    // =========================================================================
    case 'admin_recipes':
    case 'coach_recipes':
        $currentUser = $authController->requireAuth();
        if (!in_array($currentUser->getRoleName(), ['admin', 'coach'], true)) {
            http_response_code(403);
            echo '403 Access Denied';
            break;
        }
        $recipeRepository = new RecipeRepository(Database::getConnexion());
        $recipeController = new RecipeController();
        $isAdmin     = $currentUser->getRoleName() === 'admin';
        $recipes     = $recipeRepository->recipes(null, null, $isAdmin ? null : $currentUser->getId());
        $stats       = $recipeRepository->stats($isAdmin ? null : $currentUser->getId());
        $editing     = null;
        $errors      = [];
        $old         = $recipeController->defaults();
        $csrfToken   = $authController->getCsrfToken();
        $currentPage = 'admin_recipes';
        require __DIR__ . '/Views/Backoffice/nutrition/recipes.php';
        break;
 
    case 'admin_create_recipe':
    case 'coach_create_recipe':
        $currentUser = $authController->requireAuth();
        if (!in_array($currentUser->getRoleName(), ['admin', 'coach'], true)) {
            http_response_code(403);
            echo '403 Access Denied';
            break;
        }
        $recipeRepository = new RecipeRepository(Database::getConnexion());
        $recipeController = new RecipeController();
        $isAdmin = $currentUser->getRoleName() === 'admin';
        $errors  = [];
        $old     = $recipeController->defaults();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $recipeController->fromPost($_POST);
            if ($recipeController->uploadTooLarge()) {
                $errors['files'] = 'The upload is too large. Use smaller files (maximum 20 MB each).';
            } elseif (!$authController->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                $errors['csrf'] = 'Your form has expired. Please try again.';
            } else {
                $errors   = $recipeController->validate($old);
                $newFiles = [];
                if (empty($errors)) {
                    [$newFiles, $uploadError] = $recipeController->storeUploads($_FILES['step_files'] ?? null);
                    if ($uploadError !== null) {
                        $errors['files'] = $uploadError;
                    }
                }
                if (empty($errors)) {
                    try {
                        $recipeRepository->create(
                            $recipeController->normalized($old),
                            $currentUser->getId(),
                            $newFiles
                        );
                    } catch (Throwable $error) {
                        $recipeController->deleteFiles($newFiles);
                        throw $error;
                    }
                    AuthController::flash('Recipe created successfully.');
                    header('Location: index.php?action=' . ($isAdmin ? 'admin_recipes' : 'coach_recipes'));
                    exit;
                }
            }
        }
        $recipes     = $recipeRepository->recipes(null, null, $isAdmin ? null : $currentUser->getId());
        $stats       = $recipeRepository->stats($isAdmin ? null : $currentUser->getId());
        $editing     = null;
        $csrfToken   = $authController->getCsrfToken();
        $currentPage = 'admin_recipes';
        require __DIR__ . '/Views/Backoffice/nutrition/recipes.php';
        break;
 
    case 'admin_edit_recipe':
    case 'coach_edit_recipe':
        $currentUser = $authController->requireAuth();
        if (!in_array($currentUser->getRoleName(), ['admin', 'coach'], true)) {
            http_response_code(403);
            echo '403 Access Denied';
            break;
        }
        $recipeRepository = new RecipeRepository(Database::getConnexion());
        $recipeController = new RecipeController();
        $isAdmin = $currentUser->getRoleName() === 'admin';
        $editing = $recipeRepository->find((int)($_GET['id'] ?? $_POST['id'] ?? 0));
        if (!$editing || !$recipeController->canManage($currentUser, $editing)) {
            AuthController::flash('Recipe not found or access denied.', 'error');
            header('Location: index.php?action=' . ($isAdmin ? 'admin_recipes' : 'coach_recipes'));
            exit;
        }
        $errors = [];
        $old    = $recipeController->fromRecipe($editing);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $recipeController->fromPost($_POST);
            if ($recipeController->uploadTooLarge()) {
                $errors['files'] = 'The upload is too large. Use smaller files (maximum 20 MB each).';
            } elseif (!$authController->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                $errors['csrf'] = 'Your form has expired. Please try again.';
            } else {
                $errors   = $recipeController->validate($old);
                $newFiles = [];
                if (empty($errors)) {
                    [$newFiles, $uploadError] = $recipeController->storeUploads($_FILES['step_files'] ?? null);
                    if ($uploadError !== null) {
                        $errors['files'] = $uploadError;
                    }
                }
                if (empty($errors)) {
                    $removeIds = array_map('intval', (array)($_POST['remove_steps'] ?? []));
                    try {
                        $removedFiles = $recipeRepository->update(
                            $editing['id'],
                            $recipeController->normalized($old),
                            $newFiles,
                            $removeIds
                        );
                    } catch (Throwable $error) {
                        $recipeController->deleteFiles($newFiles);
                        throw $error;
                    }
                    if ($removedFiles === false) {
                        $recipeController->deleteFiles($newFiles);
                        AuthController::flash('Recipe not found.', 'error');
                    } else {
                        $recipeController->deleteFiles($removedFiles, Database::getConnexion());
                        AuthController::flash('Recipe updated successfully.');
                    }
                    header('Location: index.php?action=' . ($isAdmin ? 'admin_recipes' : 'coach_recipes'));
                    exit;
                }
            }
        }
        $recipes     = $recipeRepository->recipes(null, null, $isAdmin ? null : $currentUser->getId());
        $stats       = $recipeRepository->stats($isAdmin ? null : $currentUser->getId());
        $csrfToken   = $authController->getCsrfToken();
        $currentPage = 'admin_recipes';
        require __DIR__ . '/Views/Backoffice/nutrition/recipes.php';
        break;
 
    case 'admin_recipe_details':
    case 'coach_recipe_details':
        $currentUser = $authController->requireAuth();
        $isAdmin = $currentUser->getRoleName() === 'admin';
        $back = $isAdmin ? 'index.php?action=admin_recipes' : 'index.php?action=coach_recipes';
        if (!in_array($currentUser->getRoleName(), ['admin', 'coach'], true)) {
            http_response_code(403);
            echo '403 Access Denied';
            break;
        }
        $recipeRepository = new RecipeRepository(Database::getConnexion());
        $recipeController = new RecipeController();
        $recipe = $recipeRepository->find((int)($_GET['id'] ?? 0));
        if (!$recipe || !$recipeController->canManage($currentUser, $recipe)) {
            AuthController::flash('Recipe not found or access denied.', 'error');
            header('Location: ' . $back);
            exit;
        }
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/Views/Backoffice/nutrition/recipeDetails.php';
        break;

    case 'admin_delete_recipe':
    case 'coach_delete_recipe':
        $currentUser = $authController->requireAuth();
        $isAdmin     = $currentUser->getRoleName() === 'admin';
        $back        = 'index.php?action=' . ($isAdmin ? 'admin_recipes' : 'coach_recipes');
        if (!in_array($currentUser->getRoleName(), ['admin', 'coach'], true)) {
            http_response_code(403);
            echo '403 Access Denied';
            break;
        }
        HttpHelper::requirePost();
        if (!$authController->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            AuthController::flash('Your form has expired. Please try again.', 'error');
            header('Location: ' . $back);
            exit;
        }
        $recipeRepository = new RecipeRepository(Database::getConnexion());
        $recipeController = new RecipeController();
        $target = $recipeRepository->find((int)($_POST['id'] ?? 0));
        if (!$target || !$recipeController->canManage($currentUser, $target)) {
            AuthController::flash('Recipe not found or access denied.', 'error');
        } else {
            $removedFiles = $recipeRepository->delete($target['id']);
            if ($removedFiles !== null) {
                $recipeController->deleteFiles($removedFiles, Database::getConnexion());
            }
            AuthController::flash('Recipe deleted.');
        }
        header('Location: ' . $back);
        exit;
    case 'admin_sessions':
    case 'coach_sessions':
        $currentUser = $authController->requireAuth();
        if (!in_array($currentUser->getRoleName(), ['admin', 'coach'], true)) {
            http_response_code(403);
            echo '403 Access Denied';
            break;
        }
        $sessionRepository = new SessionRepository(Database::getConnexion());
        $sessionController = new SessionController($sessionRepository);
        $isAdmin = $currentUser->getRoleName() === 'admin';
        $sessions = $sessionRepository->allSessions($isAdmin ? null : $currentUser->getId());
        $coaches = $sessionRepository->coaches();
        $editing = null;
        $errors = [];
        $old = ['title' => '', 'mode' => 'in-person', 'start_at' => '', 'duration_min' => 60, 'max_participants' => 20, 'location' => '', 'coach_id' => $currentUser->getId()];
        $csrfToken = $authController->getCsrfToken();
        $currentPage = 'admin_sessions';
        require __DIR__ . '/Views/Backoffice/sessions.php';
        break;

    case 'admin_create_session':
    case 'coach_create_session':
        $currentUser = $authController->requireAuth();
        if (!in_array($currentUser->getRoleName(), ['admin', 'coach'], true)) {
            http_response_code(403);
            echo '403 Access Denied';
            break;
        }
        $sessionRepository = new SessionRepository(Database::getConnexion());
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
        require __DIR__ . '/Views/Backoffice/sessions.php';
        break;

    case 'admin_edit_session':
    case 'coach_edit_session':
        $currentUser = $authController->requireAuth();
        if (!in_array($currentUser->getRoleName(), ['admin', 'coach'], true)) {
            http_response_code(403);
            echo '403 Access Denied';
            break;
        }
        $sessionRepository = new SessionRepository(Database::getConnexion());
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
        require __DIR__ . '/Views/Backoffice/sessions.php';
        break;

    case 'admin_delete_session':
        $currentUser = $authController->requireRole('admin');
        HttpHelper::requirePost();
        if (!$authController->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            AuthController::flash('Your form has expired. Please try again.', 'error');
        } else {
            try {
                $sessionRepository = new SessionRepository(Database::getConnexion());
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
        $sessionRepository = new SessionRepository(Database::getConnexion());
        $session = $sessionRepository->find((int)($_GET['id'] ?? 0));
        if (!$session || ($currentUser->getRoleName() !== 'admin' && $session->getCoachId() !== $currentUser->getId())) {
            AuthController::flash('Session not found or access denied.', 'error');
            header('Location: index.php?action=' . ($currentUser->getRoleName() === 'admin' ? 'admin_sessions' : 'coach_sessions'));
            exit;
        }
        $bookings = $sessionRepository->bookingsForSession($session->getId());
        $currentPage = 'admin_sessions';
        require __DIR__ . '/Views/Backoffice/sessionBookings.php';
        break;

    case 'admin':
        // If ?page=admin was requested without specific user action, delegate to Marketplace admin
        if (($_GET['page'] ?? '') === 'admin') {
            $currentUser  = $authController->requireRole('admin');
            $_GET['page'] = 'admin';
            $currentPage  = 'market_admin';
            try {
                (new PageController(new MarketplaceRepository(database()), $authController))->handle();
            } catch (Throwable $error) {
                error_log(sprintf('[Atelier Market pages] %s: %s', get_class($error), $error->getMessage()));
                http_response_code(500);
                echo 'Unable to connect to the database. Check the MySQL configuration.';
            }
            break;
        }
        // Fallback to admin_dashboard
        header('Location: index.php?action=admin_dashboard');
        exit;

    case 'admin_profile':
        $currentUser = $authController->requireRole('admin');
        require_once __DIR__ . '/Controllers/PasskeyController.php';
        $passkeys          = (new PasskeyController($authController))->listForUser($currentUser->getId());
        $csrfToken         = $authController->getCsrfToken();
        $blogCsrfToken     = $blogAuth->getCsrfToken();
        $activityCounts    = $engagementController->getUserActivityCounts($currentUser->getId());
        $likedActivity     = $engagementController->getLikedArticlesWithDates($currentUser->getId(), 12);
        $savedActivity     = $engagementController->getSavedArticlesWithDates($currentUser->getId(), 12);
        $myBookings        = (new SessionRepository(Database::getConnexion()))->bookingsForUser($currentUser->getId());
        $evRegStmt         = Database::getConnexion()->prepare('SELECT er.event_id, e.title, e.event_date FROM event_registrations er INNER JOIN events e ON e.id = er.event_id WHERE er.user_id = :uid ORDER BY e.event_date DESC LIMIT 5');
        $evRegStmt->execute(['uid' => $currentUser->getId()]);
        $myEventRegs       = $evRegStmt->fetchAll(PDO::FETCH_ASSOC);
        $myMarketOrders    = (new MarketplaceRepository(Database::getConnexion()))->ordersForBuyer($currentUser->getId(), 5);
        $myCoachRecipeCount = 0;
        $myCoachSessionCount = 0;
        require_once __DIR__ . '/Models/AdvancedFeaturesRepository.php';
        $verifiedCoachIds = (new AdvancedFeaturesRepository(Database::getConnexion()))->getVerifiedActiveCoachIdSet();
        if ($currentUser->getRoleName() === 'coach') {
            $myCoachRecipeCount  = count((new RecipeRepository(Database::getConnexion()))->recipes(null, null, $currentUser->getId()));
            $myCoachSessionCount = count((new SessionRepository(Database::getConnexion()))->allSessions($currentUser->getId()));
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
        require __DIR__ . '/Views/Backoffice/profile.php';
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
            $errors = $userController->updateOwnProfile($currentUser->getId(), $_POST);
            if (empty($errors)) {
                AuthController::flash('Your administrator profile has been updated successfully.');
                header('Location: index.php?action=admin_profile');
                exit;
            }
        }
        $csrfToken   = $authController->getCsrfToken();
        $currentPage = 'admin_profile';
        require __DIR__ . '/Views/Backoffice/editProfile.php';
        break;

    case 'admin_user_details':
        $currentUser = $authController->requireRole('admin');
        $targetId    = (int)($_GET['id'] ?? 0);
        $targetUser  = $userController->getUserById($targetId);
        if (!$targetUser) {
            AuthController::flash('User account not found.', 'error');
            header('Location: index.php?action=admin_users');
            exit;
        }
        $userSummary = $userController->getUserCrossModuleSummary($targetId);
        require __DIR__ . '/Views/Backoffice/userDetails.php';
        break;

    case 'admin_dashboard':
        $currentUser   = $authController->requireRole('admin');
        $stats         = $userController->getStats();
        $platformStats = $userController->getPlatformOverviewStats();
        $recentUsers   = array_slice($userController->getAllUsers(), 0, 6);
        $roles         = $roleController->getAllRoles();
        $statuses      = $roleController->getAllStatuses();
        $currentPage   = 'admin_dashboard';
        require __DIR__ . '/Views/Backoffice/dashboard.php';
        break;

    case 'admin_workouts':
        (new WorkoutController(Database::getConnexion(), $authController))->managePlans();
        break;

    case 'admin_users':
        $currentUser = $authController->requireRole('admin');
        $search      = trim((string)($_GET['search'] ?? ''));
        $filterRole  = isset($_GET['role_id']) && $_GET['role_id'] !== '' ? (int)$_GET['role_id'] : null;
        $filterStat  = isset($_GET['status_id']) && $_GET['status_id'] !== '' ? (int)$_GET['status_id'] : null;

        $users       = $userController->getAllUsers($search, $filterRole, $filterStat);
        $roles       = $roleController->getAllRoles();
        $statuses    = $roleController->getAllStatuses();
        $stats       = $userController->getStats();
        $csrfToken   = $authController->getCsrfToken();
        $currentPage = 'admin_users';
        require __DIR__ . '/Views/Backoffice/listUsers.php';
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
            $errors = $userController->createUser($_POST);
            if (empty($errors)) {
                AuthController::flash('User account created successfully with hashed password.');
                header('Location: index.php?action=admin_users');
                exit;
            }
        }
        $csrfToken   = $authController->getCsrfToken();
        $currentPage = 'admin_create_user';
        require __DIR__ . '/Views/Backoffice/createUser.php';
        break;

    case 'admin_update_user':
        $currentUser = $authController->requireRole('admin');
        $targetId    = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
        $targetUser  = $userController->getUserById($targetId);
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
            $errors = $userController->updateUser($targetId, $_POST, $currentUser->getId());
            if (empty($errors)) {
                AuthController::flash("User #{$targetId} updated successfully.");
                header('Location: index.php?action=admin_users');
                exit;
            }
        }
        $csrfToken   = $authController->getCsrfToken();
        $currentPage = 'admin_users';
        require __DIR__ . '/Views/Backoffice/updateUser.php';
        break;

    case 'admin_delete_user':
        $currentUser = $authController->requireRole('admin');
        $targetId    = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
        $targetUser  = $userController->getUserById($targetId);
        if (!$targetUser) {
            AuthController::flash('User account not found.', 'error');
            header('Location: index.php?action=admin_users');
            exit;
        }
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $userController->deleteUser($targetId, $currentUser->getId(), $_POST['csrf_token'] ?? null);
            if (empty($errors)) {
                AuthController::flash("User #{$targetId} ({$targetUser->getFullName()}) has been deleted.");
                header('Location: index.php?action=admin_users');
                exit;
            }
        }
        $csrfToken   = $authController->getCsrfToken();
        $currentPage = 'admin_users';
        require __DIR__ . '/Views/Backoffice/deleteUser.php';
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
        $users       = $userController->getAllUsers();
        $csrfToken   = $authController->getCsrfToken();
        $currentPage = 'admin_roles';
        require __DIR__ . '/Views/Backoffice/manageRoles.php';
        break;

    // =========================================================================
    // BLOG FRONTOFFICE ROUTES (Public Reading, Engagement, Recommendations & Comments)
    // =========================================================================
    case 'blog':
    case 'blog_home':
        $currentUser      = $blogAuth->getCurrentUser();
        $uid              = $currentUser ? (int)$currentUser['id'] : 0;
        $stats            = $articleController->getStats();
        $featuredData     = $articleController->getFeaturedArticles(3, $uid);
        $featuredArticles = $featuredData['items'];
        $featuredFallback = $featuredData['is_fallback'];
        $trendingArticles = $engagementController->getTrendingArticles(4, $uid);
        $recommended      = $engagementController->getRecommendedArticles($currentUser, 3);
        $latestResult     = $articleController->queryArticles(['per_page' => 6, 'page' => 1, 'current_user_id' => $uid]);
        $latestArticles   = $latestResult['items'];
        $categories       = $categoryTagController->getAllCategories(true);
        $csrfToken        = $blogAuth->getCsrfToken();
        $currentPage      = 'blog';
        require __DIR__ . '/Views/Frontoffice/blog/home.php';
        break;

    case 'articles':
        $currentUser  = $blogAuth->getCurrentUser();
        $uid          = $currentUser ? (int)$currentUser['id'] : 0;
        $search       = trim((string)($_GET['search'] ?? ''));
        $catId        = isset($_GET['category_id']) && $_GET['category_id'] !== '' ? (int)$_GET['category_id'] : null;
        $tagId        = isset($_GET['tag_id']) && $_GET['tag_id'] !== '' ? (int)$_GET['tag_id'] : null;
        $authorFilter = isset($_GET['author_id']) && $_GET['author_id'] !== '' ? (int)$_GET['author_id'] : null;
        $sort         = (string)($_GET['sort'] ?? 'newest');
        $statusFilter = trim((string)($_GET['status'] ?? ''));
        $pageNum      = max(1, (int)($_GET['p'] ?? 1));
        $onlyMine     = !empty($_GET['mine']) && $currentUser && in_array($currentUser['role'], ['coach', 'admin'], true);

        $queryResult = $articleController->queryArticles([
            'search'             => $search,
            'category_id'        => $catId,
            'tag_id'             => $tagId,
            'author_id'          => $onlyMine ? $uid : $authorFilter,
            'status'             => $onlyMine ? $statusFilter : '',
            'include_non_public' => $onlyMine,
            'sort'               => $sort,
            'page'               => $pageNum,
            'per_page'           => 9,
            'current_user_id'    => $uid,
        ]);
        $articles    = $queryResult['items'];
        $pagination  = $queryResult;
        $categories  = $categoryTagController->getAllCategories(true);
        $tags        = $categoryTagController->getAllTags(true);
        $coachStats  = $onlyMine ? $articleController->getCoachOwnStats($uid) : null;
        $authorInfo  = (!$onlyMine && $authorFilter) ? $articleController->getAuthorSummary($authorFilter) : null;
        $csrfToken   = $blogAuth->getCsrfToken();
        $currentPage = 'articles';
        require __DIR__ . '/Views/Frontoffice/blog/listArticles.php';
        break;

    case 'article_details':
    case 'article_preview':
        $currentUser   = $blogAuth->getCurrentUser();
        $uid           = $currentUser ? (int)$currentUser['id'] : 0;
        $articleId     = (int)($_GET['id'] ?? 0);
        $isPreviewMode = ($action === 'article_preview');
        $article       = $articleController->getArticleById($articleId, $uid);

        if (!$article) {
            BlogAuthAdapter::flash('Article not found.', 'error');
            header('Location: index.php?action=articles');
            exit;
        }
        if ($isPreviewMode) {
            if (!ArticleController::canPreviewArticle($article, $currentUser)) {
                $blogAuth->renderForbidden('Only the article author or an administrator can preview unpublished articles.', $currentUser);
            }
        } elseif (!$article->isPubliclyVisible()) {
            http_response_code(404);
            BlogAuthAdapter::flash('This article is not publicly available.', 'error');
            header('Location: index.php?action=articles');
            exit;
        } else {
            if ($engagementController->recordView($articleId, $currentUser)) {
                $article->setViewsCount($article->getViewsCount() + 1);
            }
        }

        $commentSort     = (string)($_GET['comment_sort'] ?? 'oldest');
        $comments        = $isPreviewMode ? [] : $commentController->getCommentsByArticle($articleId, $uid, $commentSort);
        $authorSummary   = $articleController->getAuthorSummary($article->getAuthorId());
        $relatedArticles = $engagementController->getRelatedArticles($article, 3);
        $authorMore      = $articleController->queryArticles(['author_id' => $article->getAuthorId(), 'per_page' => 4, 'current_user_id' => $uid])['items'];
        $authorMore      = array_values(array_filter($authorMore, static fn(Article $a): bool => $a->getId() !== $article->getId()));
        $crossModuleInfo = BlogContentService::getCrossModuleIntegrationStatus($article->getRecipeId());
        $linkedRecipe    = $article->getRecipeId() !== null
            ? (new RecipeRepository(Database::getConnexion()))->find($article->getRecipeId())
            : null;
        require_once __DIR__ . '/Models/AdvancedFeaturesRepository.php';
        $verifiedCoachIds = (new AdvancedFeaturesRepository(Database::getConnexion()))->getVerifiedActiveCoachIdSet();
        $csrfToken       = $blogAuth->getCsrfToken();
        $currentPage     = 'articles';
        require __DIR__ . '/Views/Frontoffice/blog/articleDetails.php';
        break;

    case 'saved_articles':
        $currentUser   = $blogAuth->requireAuth();
        $savedArticles = $engagementController->getSavedArticles((int)$currentUser['id']);
        $csrfToken     = $blogAuth->getCsrfToken();
        $currentPage   = 'saved_articles';
        require __DIR__ . '/Views/Frontoffice/blog/savedArticles.php';
        break;

    case 'ajax_toggle_like':
    case 'ajax_toggle_bookmark':
    case 'ajax_toggle_comment_like':
        header('Content-Type: application/json; charset=utf-8');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);
            exit;
        }
        $currentUser = $blogAuth->getCurrentUser();
        if (!$currentUser) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'error' => 'Please sign in to perform this action.']);
            exit;
        }
        $token = (string)($_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
        if ($action === 'ajax_toggle_like') {
            $res = $engagementController->toggleLike((int)($_POST['article_id'] ?? 0), $currentUser, $token);
        } elseif ($action === 'ajax_toggle_bookmark') {
            $res = $engagementController->toggleBookmark((int)($_POST['article_id'] ?? 0), $currentUser, $token);
        } else {
            $res = $commentController->toggleCommentLike((int)($_POST['comment_id'] ?? 0), $currentUser, $token);
        }
        if (empty($res['ok'])) {
            http_response_code(400);
        }
        echo json_encode($res);
        exit;

    case 'report_comment':
        $currentUser = $blogAuth->requireAuth();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $cid  = (int)($_POST['comment_id'] ?? 0);
            $aid  = (int)($_POST['article_id'] ?? 0);
            $errs = $commentController->reportComment($cid, $_POST, $currentUser);
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                header('Content-Type: application/json; charset=utf-8');
                if (!empty($errs)) {
                    http_response_code(400);
                    echo json_encode(['ok' => false, 'error' => $errs[0]]);
                } else {
                    echo json_encode(['ok' => true, 'message' => 'Comment reported for administrator review.']);
                }
                exit;
            }
            BlogAuthAdapter::flash(
                empty($errs) ? 'Thank you. The comment has been reported for moderator review.' : $errs[0],
                empty($errs) ? 'success' : 'error'
            );
            header('Location: index.php?action=article_details&id=' . $aid . '#comments-section');
            exit;
        }
        header('Location: index.php?action=articles');
        exit;

    case 'create_comment':
        $currentUser = $blogAuth->requireAuth();
        $articleId   = (int)($_GET['article_id'] ?? $_POST['article_id'] ?? 0);
        $article     = $articleController->getArticleById($articleId);
        if (!$article || !$article->isPubliclyVisible()) {
            BlogAuthAdapter::flash('Target article not found.', 'error');
            header('Location: index.php?action=articles');
            exit;
        }
        $errors = [];
        $old    = ['content' => '', 'parent_id' => (string)($_GET['parent_id'] ?? $_POST['parent_id'] ?? '')];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old['content'] = trim((string)($_POST['content'] ?? ''));
            $errors         = $commentController->createComment($_POST, $currentUser);
            if (empty($errors)) {
                BlogAuthAdapter::flash('Your comment has been published.');
                header('Location: index.php?action=article_details&id=' . $articleId . '#comments-section');
                exit;
            }
        }
        $csrfToken   = $blogAuth->getCsrfToken();
        $currentPage = 'articles';
        require __DIR__ . '/Views/Frontoffice/blog/createComment.php';
        break;

    case 'update_comment':
        $currentUser    = $blogAuth->requireAuth();
        $commentId      = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
        $fromAdmin      = ($currentUser['role'] === 'admin') && (!empty($_GET['from_admin']) || !empty($_POST['from_admin']));
        $isAdminContext = $fromAdmin;
        $returnTo       = (string)($_GET['return_to'] ?? $_POST['return_to'] ?? '');
        if (!$isAdminContext || !in_array($returnTo, ['admin_comments', 'admin_comment_details'], true)) {
            $returnTo = '';
        }
        $comment = $commentController->getCommentById($commentId);
        if (!$comment || $comment->isDeleted()) {
            BlogAuthAdapter::flash('Comment not found.', 'error');
            header('Location: index.php?action=' . ($isAdminContext ? 'admin_comments' : 'my_comments'));
            exit;
        }
        if (!CommentController::canManageComment($comment, $currentUser)) {
            $blogAuth->renderForbidden('You can only edit your own comments.', $currentUser);
        }
        $errors = [];
        $old    = ['content' => $comment->getContent()];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old['content'] = trim((string)($_POST['content'] ?? ''));
            $errors         = $commentController->updateComment($commentId, $_POST, $currentUser);
            if (empty($errors)) {
                BlogAuthAdapter::flash('Comment updated successfully.');
                if ($isAdminContext) {
                    $redirect = $returnTo === 'admin_comment_details'
                        ? 'admin_comment_details&id=' . $comment->getId()
                        : 'admin_comments';
                } else {
                    $redirect = 'article_details&id=' . $comment->getArticleId() . '#comments-section';
                }
                header('Location: index.php?action=' . $redirect);
                exit;
            }
        }
        $csrfToken   = $blogAuth->getCsrfToken();
        $currentPage = $isAdminContext ? 'admin_comments' : 'my_comments';
        $pageHeading = $isAdminContext ? 'Edit Comment' : '';
        require __DIR__ . '/Views/Frontoffice/blog/updateComment.php';
        break;

    case 'delete_comment':
        $currentUser    = $blogAuth->requireAuth();
        $commentId      = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
        $fromAdmin      = ($currentUser['role'] === 'admin') && (!empty($_GET['from_admin']) || !empty($_POST['from_admin']));
        $isAdminContext = $fromAdmin;
        $comment        = $commentController->getCommentById($commentId);
        if (!$comment || $comment->isDeleted()) {
            BlogAuthAdapter::flash('Comment not found.', 'error');
            header('Location: index.php?action=' . ($isAdminContext ? 'admin_comments' : 'my_comments'));
            exit;
        }
        if (!CommentController::canManageComment($comment, $currentUser)) {
            $blogAuth->renderForbidden('You can only delete your own comments.', $currentUser);
        }
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $articleId = $comment->getArticleId();
            $errors    = $commentController->deleteComment($commentId, $currentUser, $_POST['csrf_token'] ?? null);
            if (empty($errors)) {
                BlogAuthAdapter::flash('Comment deleted successfully.');
                $redirect = $isAdminContext
                    ? 'admin_comments'
                    : 'article_details&id=' . $articleId . '#comments-section';
                header('Location: index.php?action=' . $redirect);
                exit;
            }
        }
        $csrfToken   = $blogAuth->getCsrfToken();
        $currentPage = $isAdminContext ? 'admin_comments' : 'my_comments';
        $pageHeading = $isAdminContext ? 'Confirm Comment Deletion' : '';
        require __DIR__ . '/Views/Frontoffice/blog/deleteComment.php';
        break;

    case 'my_comments':
        $currentUser = $blogAuth->requireAuth();
        $comments    = $commentController->getCommentsByUser((int)$currentUser['id']);
        $currentPage = 'my_comments';
        require __DIR__ . '/Views/Frontoffice/blog/myComments.php';
        break;

    // =========================================================================
    // BLOG ARTICLE AUTHORING ROUTES (Admin: Backoffice | Coach: Frontoffice)
    // =========================================================================
    case 'create_article':
        $currentUser      = $blogAuth->requireArticlePublisher();
        $categories       = $categoryTagController->getAllCategories(false);
        $tags             = $categoryTagController->getAllTags(false);
        $availableRecipes = (new RecipeRepository(Database::getConnexion()))->recipes();
        $errors      = [];
        $old         = [
            'title'          => '',
            'content'        => '',
            'content_format' => 'markdown',
            'category_id'    => '',
            'tag_ids'        => [],
            'cover_alt'      => '',
            'status'         => 'published',
            'scheduled_at'   => '',
            'is_featured'    => 0,
            'recipe_id'      => '',
        ];
        $returnTo = (string)($_GET['return_to'] ?? $_POST['return_to'] ?? '');
        if (!in_array($returnTo, ['profile_articles', 'admin_profile_articles', 'admin_article_details', 'admin_articles', 'admin_blog_dashboard'], true)) {
            $returnTo = '';
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = array_merge($old, [
                'title'          => trim((string)($_POST['title'] ?? '')),
                'content'        => trim((string)($_POST['content'] ?? '')),
                'content_format' => (string)($_POST['content_format'] ?? 'markdown'),
                'category_id'    => trim((string)($_POST['category_id'] ?? '')),
                'tag_ids'        => array_map('intval', is_array($_POST['tag_ids'] ?? null) ? $_POST['tag_ids'] : []),
                'cover_alt'      => trim((string)($_POST['cover_alt'] ?? '')),
                'status'         => (string)($_POST['publish_action'] ?? $_POST['status'] ?? 'published'),
                'scheduled_at'   => trim((string)($_POST['scheduled_at'] ?? '')),
                'is_featured'    => !empty($_POST['is_featured']) ? 1 : 0,
                'recipe_id'      => trim((string)($_POST['recipe_id'] ?? '')),
            ]);
            $newId  = null;
            $errors = $articleController->createArticle($_POST, $currentUser, $_FILES, $newId);
            if (empty($errors) && $newId) {
                $stLabel = match ($old['status']) {
                    'draft'     => 'Draft saved successfully.',
                    'scheduled' => 'Article scheduled for publication.',
                    default     => 'Article published successfully!',
                };
                BlogAuthAdapter::flash($stLabel);
                if (!empty($_POST['redirect_preview'])) {
                    $previewAction = $currentUser['role'] === 'admin' ? 'admin_article_preview' : 'article_preview';
                    header('Location: index.php?action=' . $previewAction . '&id=' . $newId . ($currentUser['role'] === 'admin' ? '&return_to=update_article' : ''));
                    exit;
                }
                if ($returnTo === 'profile_articles') {
                    header('Location: index.php?action=profile&tab=articles#hbProfileBlogActivity');
                    exit;
                }
                if ($returnTo === 'admin_profile_articles') {
                    header('Location: index.php?action=admin_profile&tab=articles#hbProfileBlogActivity');
                    exit;
                }
                $target = $currentUser['role'] === 'admin' ? 'admin_articles' : 'articles&mine=1';
                header('Location: index.php?action=' . $target);
                exit;
            }
        }
        $csrfToken   = $blogAuth->getCsrfToken();
        $currentPage = $currentUser['role'] === 'admin' ? 'admin_create_article' : 'create_article';
        require __DIR__ . '/Views/Backoffice/blog/createArticle.php';
        break;

    case 'update_article':
        $currentUser      = $blogAuth->requireArticlePublisher();
        $articleId        = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
        $article          = $articleController->getArticleById($articleId);
        $availableRecipes = (new RecipeRepository(Database::getConnexion()))->recipes();
        if (!$article) {
            BlogAuthAdapter::flash('Article not found.', 'error');
            header('Location: index.php?action=' . ($currentUser['role'] === 'admin' ? 'admin_articles' : 'articles'));
            exit;
        }
        if (!ArticleController::canManageArticle($article, $currentUser)) {
            $blogAuth->renderForbidden('Coaches can only edit their own articles.', $currentUser);
        }
        $categories = $categoryTagController->getAllCategories(false);
        $tags       = $categoryTagController->getAllTags(false);
        $errors     = [];
        $old        = [
            'title'          => $article->getTitle(),
            'content'        => $article->getContent(),
            'content_format' => $article->getContentFormat(),
            'category_id'    => $article->getCategoryId() !== null ? (string)$article->getCategoryId() : '',
            'tag_ids'        => array_map(static fn(array $t): int => $t['id'], $article->getTags()),
            'cover_alt'      => $article->getCoverAlt(),
            'status'         => $article->getStatus(),
            'scheduled_at'   => $article->getScheduledAt() ? date('Y-m-d\TH:i', strtotime($article->getScheduledAt())) : '',
            'is_featured'    => $article->isFeatured() ? 1 : 0,
            'recipe_id'      => $article->getRecipeId() !== null ? (string)$article->getRecipeId() : '',
        ];
        $returnTo = (string)($_GET['return_to'] ?? $_POST['return_to'] ?? '');
        if (!in_array($returnTo, ['profile_articles', 'admin_profile_articles', 'admin_article_details', 'admin_articles', 'admin_blog_dashboard'], true)) {
            $returnTo = '';
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = array_merge($old, [
                'title'          => trim((string)($_POST['title'] ?? '')),
                'content'        => trim((string)($_POST['content'] ?? '')),
                'content_format' => (string)($_POST['content_format'] ?? $article->getContentFormat()),
                'category_id'    => trim((string)($_POST['category_id'] ?? '')),
                'tag_ids'        => array_map('intval', is_array($_POST['tag_ids'] ?? null) ? $_POST['tag_ids'] : []),
                'cover_alt'      => trim((string)($_POST['cover_alt'] ?? '')),
                'status'         => (string)($_POST['publish_action'] ?? $_POST['status'] ?? $article->getStatus()),
                'scheduled_at'   => trim((string)($_POST['scheduled_at'] ?? '')),
                'is_featured'    => !empty($_POST['is_featured']) ? 1 : 0,
                'recipe_id'      => trim((string)($_POST['recipe_id'] ?? '')),
            ]);
            $errors = $articleController->updateArticle($articleId, $_POST, $currentUser, $_FILES);
            if (empty($errors)) {
                BlogAuthAdapter::flash("Article #{$articleId} updated successfully.");
                if (!empty($_POST['redirect_preview'])) {
                    $previewAction = $currentUser['role'] === 'admin' ? 'admin_article_preview' : 'article_preview';
                    header('Location: index.php?action=' . $previewAction . '&id=' . $articleId . ($currentUser['role'] === 'admin' ? '&return_to=update_article' : ''));
                    exit;
                }
                if ($returnTo === 'profile_articles') {
                    header('Location: index.php?action=profile&tab=articles#hbProfileBlogActivity');
                    exit;
                }
                if ($returnTo === 'admin_profile_articles') {
                    header('Location: index.php?action=admin_profile&tab=articles#hbProfileBlogActivity');
                    exit;
                }
                if ($returnTo === 'admin_article_details' && $currentUser['role'] === 'admin') {
                    header('Location: index.php?action=admin_article_details&id=' . $articleId);
                    exit;
                }
                if ($returnTo === 'admin_blog_dashboard' && $currentUser['role'] === 'admin') {
                    header('Location: index.php?action=admin_blog_dashboard');
                    exit;
                }
                $target = $currentUser['role'] === 'admin' ? 'admin_articles' : 'articles&mine=1';
                header('Location: index.php?action=' . $target);
                exit;
            }
        }
        $csrfToken   = $blogAuth->getCsrfToken();
        $currentPage = $currentUser['role'] === 'admin' ? 'admin_articles' : 'articles';
        require __DIR__ . '/Views/Backoffice/blog/updateArticle.php';
        break;

    case 'delete_article':
        $currentUser = $blogAuth->requireArticlePublisher();
        $articleId   = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
        $article     = $articleController->getArticleById($articleId);
        if (!$article) {
            BlogAuthAdapter::flash('Article not found.', 'error');
            header('Location: index.php?action=' . ($currentUser['role'] === 'admin' ? 'admin_articles' : 'articles'));
            exit;
        }
        if (!ArticleController::canManageArticle($article, $currentUser)) {
            $blogAuth->renderForbidden('Coaches can only delete their own articles.', $currentUser);
        }
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $articleController->deleteArticle($articleId, $currentUser, $_POST['csrf_token'] ?? null);
            if (empty($errors)) {
                BlogAuthAdapter::flash("Article #{$articleId} moved to Trash. It can be restored from the Trash bin.");
                $target = $currentUser['role'] === 'admin' ? 'admin_articles' : 'articles&mine=1';
                header('Location: index.php?action=' . $target);
                exit;
            }
        }
        $csrfToken   = $blogAuth->getCsrfToken();
        $currentPage = $currentUser['role'] === 'admin' ? 'admin_articles' : 'articles';
        require __DIR__ . '/Views/Backoffice/blog/deleteArticle.php';
        break;

    case 'restore_article':
        $currentUser = $blogAuth->requireArticlePublisher();
        $aid = (int)($_POST['id'] ?? 0);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errs = $articleController->restoreArticle($aid, $currentUser, $_POST['csrf_token'] ?? null);
            BlogAuthAdapter::flash(empty($errs) ? "Article #{$aid} restored as Draft." : $errs[0], empty($errs) ? 'success' : 'error');
        }
        $returnTo = (string)($_POST['return_to'] ?? '');
        if ($currentUser['role'] === 'admin' && $returnTo === 'admin_article_details' && $aid > 0) {
            header('Location: index.php?action=admin_article_details&id=' . $aid);
            exit;
        }
        header('Location: index.php?action=' . ($currentUser['role'] === 'admin' ? 'admin_blog_trash' : 'articles&mine=1'));
        exit;

    case 'permanent_delete_article':
        $currentUser = $blogAuth->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $aid  = (int)($_POST['id'] ?? 0);
            $errs = $articleController->permanentlyDeleteArticle($aid, $currentUser, $_POST['csrf_token'] ?? null);
            BlogAuthAdapter::flash(empty($errs) ? "Article #{$aid} permanently deleted." : $errs[0], empty($errs) ? 'success' : 'error');
        }
        header('Location: index.php?action=admin_blog_trash');
        exit;

    // =========================================================================
    // BLOG BACKOFFICE ROUTES (ADMIN ONLY) & AUTHORIZED REPORT EXPORTS
    // =========================================================================
    case 'admin_blog_dashboard':
        $currentUser    = $blogAuth->requireAdmin();
        $stats          = $articleController->getStats();
        $analytics      = $articleController->getAdvancedAnalytics();
        $recentArticles = $articleController->queryArticles(['include_non_public' => true, 'per_page' => 5])['items'];
        $recentComments = array_slice($commentController->getAllComments(), 0, 5);
        $csrfToken      = $blogAuth->getCsrfToken();
        $currentPage    = 'admin_blog_dashboard';
        $pageHeading    = 'Blog Overview & Analytics';
        require __DIR__ . '/Views/Backoffice/blog/dashboard.php';
        break;

    case 'admin_articles':
        $currentUser  = $blogAuth->requireAdmin();
        $search       = trim((string)($_GET['search'] ?? ''));
        $statusFilter = trim((string)($_GET['status'] ?? ''));
        $catFilter    = isset($_GET['category_id']) && $_GET['category_id'] !== '' ? (int)$_GET['category_id'] : null;
        $authorFilter = isset($_GET['author_id']) && $_GET['author_id'] !== '' ? (int)$_GET['author_id'] : null;
        $featuredOnly = !empty($_GET['featured']);
        $pageNum      = max(1, (int)($_GET['p'] ?? 1));
        $queryResult  = $articleController->queryArticles([
            'search'             => $search,
            'status'             => $statusFilter,
            'category_id'        => $catFilter,
            'author_id'          => $authorFilter,
            'featured_only'      => $featuredOnly,
            'include_non_public' => true,
            'page'               => $pageNum,
            'per_page'           => 12,
        ]);
        $articles    = $queryResult['items'];
        $pagination  = $queryResult;
        $categories  = $categoryTagController->getAllCategories(false);
        $csrfToken   = $blogAuth->getCsrfToken();
        $currentPage = 'admin_articles';
        $pageHeading = 'Manage Blog Articles';
        require __DIR__ . '/Views/Backoffice/blog/listArticles.php';
        break;

    case 'admin_article_details':
    case 'admin_article_preview':
        $currentUser   = $blogAuth->requireAdmin();
        $articleId     = (int)($_GET['id'] ?? 0);
        $isPreviewMode = ($action === 'admin_article_preview');
        $article       = $articleController->getArticleById($articleId, 0);

        if (!$article) {
            BlogAuthAdapter::flash('Article not found.', 'error');
            header('Location: index.php?action=admin_articles');
            exit;
        }

        $returnTo = (string)($_GET['return_to'] ?? '');
        $allowedReturnMap = [
            'admin_articles'         => ['url' => 'index.php?action=admin_articles', 'label' => 'Back to Manage Articles'],
            'admin_blog_dashboard'   => ['url' => 'index.php?action=admin_blog_dashboard', 'label' => 'Back to Blog Dashboard'],
            'admin_comments'         => ['url' => 'index.php?action=admin_comments', 'label' => 'Back to Moderate Comments'],
            'admin_blog_analytics'   => ['url' => 'index.php?action=admin_blog_analytics', 'label' => 'Back to Blog Analytics'],
            'admin_blog_trash'       => ['url' => 'index.php?action=admin_blog_trash', 'label' => 'Back to Recycle Bin'],
            'admin_profile_articles' => ['url' => 'index.php?action=admin_profile&tab=articles#hbProfileBlogActivity', 'label' => 'Back to Admin Profile'],
            'update_article'         => ['url' => 'index.php?action=update_article&id=' . $article->getId(), 'label' => 'Back to Edit Article'],
        ];
        if (!isset($allowedReturnMap[$returnTo])) {
            $returnTo = $article->isDeleted() ? 'admin_blog_trash' : ($isPreviewMode ? 'update_article' : 'admin_articles');
        }
        $backUrl         = $allowedReturnMap[$returnTo]['url'];
        $backLabel       = $allowedReturnMap[$returnTo]['label'];
        $articleComments = $isPreviewMode ? [] : $commentController->getAllComments('', $articleId, '');
        $authorSummary   = $articleController->getAuthorSummary($article->getAuthorId());
        $crossModuleInfo = BlogContentService::getCrossModuleIntegrationStatus($article->getRecipeId());
        $linkedRecipe    = $article->getRecipeId() !== null
            ? (new RecipeRepository(Database::getConnexion()))->find($article->getRecipeId())
            : null;
        require_once __DIR__ . '/Models/AdvancedFeaturesRepository.php';
        $verifiedCoachIds = (new AdvancedFeaturesRepository(Database::getConnexion()))->getVerifiedActiveCoachIdSet();
        $csrfToken       = $blogAuth->getCsrfToken();
        $currentPage     = $isPreviewMode ? 'admin_article_preview' : 'admin_article_details';
        $pageHeading     = $isPreviewMode ? 'Article Preview (Backoffice)' : 'Article Details (Backoffice)';
        require __DIR__ . '/Views/Backoffice/blog/articleDetails.php';
        break;

    case 'admin_comment_details':
        $currentUser = $blogAuth->requireAdmin();
        $commentId   = (int)($_GET['id'] ?? 0);
        $comment     = $commentController->getCommentById($commentId);
        if (!$comment) {
            BlogAuthAdapter::flash('Comment not found.', 'error');
            header('Location: index.php?action=admin_comments');
            exit;
        }
        $parentComment  = $comment->getParentId() ? $commentController->getCommentById($comment->getParentId()) : null;
        $reports        = $commentController->getReportsForComment($commentId);
        $moderationLogs = $commentController->getModerationHistoryForComment($commentId);
        $returnTo       = (string)($_GET['return_to'] ?? 'admin_comments');
        $backUrl        = $returnTo === 'admin_article_details'
            ? 'index.php?action=admin_article_details&id=' . $comment->getArticleId() . '#admin-comments-section'
            : 'index.php?action=admin_comments';
        $backLabel      = $returnTo === 'admin_article_details'
            ? 'Back to Article Details'
            : 'Back to Moderate Comments';
        $csrfToken      = $blogAuth->getCsrfToken();
        $currentPage    = 'admin_comment_details';
        $pageHeading    = 'Comment Moderation Details';
        require __DIR__ . '/Views/Backoffice/blog/commentDetails.php';
        break;

    case 'admin_toggle_featured':
        $currentUser = $blogAuth->requireAdmin();
        $aid         = (int)($_POST['id'] ?? 0);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errs = $articleController->toggleFeatured($aid, $currentUser, $_POST['csrf_token'] ?? null);
            BlogAuthAdapter::flash(empty($errs) ? "Updated Featured status for article #{$aid}." : $errs[0], empty($errs) ? 'success' : 'error');
        }
        $returnTo = (string)($_POST['return_to'] ?? '');
        if ($returnTo === 'admin_article_details' && $aid > 0) {
            header('Location: index.php?action=admin_article_details&id=' . $aid);
            exit;
        }
        header('Location: index.php?action=admin_articles');
        exit;

    case 'admin_blog_taxonomy':
        $currentUser = $blogAuth->requireAdmin();
        $errors      = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $op     = (string)($_POST['op'] ?? '');
            $errors = match ($op) {
                'create_category' => $categoryTagController->createCategory($_POST, $currentUser),
                'update_category' => $categoryTagController->updateCategory((int)($_POST['id'] ?? 0), $_POST, $currentUser),
                'delete_category' => $categoryTagController->deleteCategory((int)($_POST['id'] ?? 0), $currentUser, $_POST['csrf_token'] ?? null),
                'create_tag'      => $categoryTagController->createTag($_POST, $currentUser),
                'update_tag'      => $categoryTagController->updateTag((int)($_POST['id'] ?? 0), $_POST, $currentUser),
                'delete_tag'      => $categoryTagController->deleteTag((int)($_POST['id'] ?? 0), $currentUser, $_POST['csrf_token'] ?? null),
                default           => ['Unknown taxonomy operation.'],
            };
            if (empty($errors)) {
                BlogAuthAdapter::flash('Taxonomy updated successfully.');
                header('Location: index.php?action=admin_blog_taxonomy');
                exit;
            }
        }
        $categories  = $categoryTagController->getAllCategories(false);
        $tags        = $categoryTagController->getAllTags(false);
        $csrfToken   = $blogAuth->getCsrfToken();
        $currentPage = 'admin_blog_taxonomy';
        $pageHeading = 'Categories & Tags';
        require __DIR__ . '/Views/Backoffice/blog/taxonomy.php';
        break;

    case 'admin_blog_trash':
        $currentUser = $blogAuth->requireAdmin();
        $trashed     = $articleController->queryArticles(['only_trashed' => true, 'sort' => 'deleted_recent', 'per_page' => 50])['items'];
        $csrfToken   = $blogAuth->getCsrfToken();
        $currentPage = 'admin_blog_trash';
        $pageHeading = 'Blog Recycle Bin (Trash)';
        require __DIR__ . '/Views/Backoffice/blog/trash.php';
        break;

    case 'admin_comments':
        $currentUser = $blogAuth->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $op   = (string)($_POST['mod_op'] ?? '');
            $errs = match ($op) {
                'approve', 'hide', 'restore', 'pending' => $commentController->moderateComment((int)($_POST['comment_id'] ?? 0), $op, $currentUser, $_POST['csrf_token'] ?? null),
                'toggle_pin'                            => $commentController->togglePin((int)($_POST['comment_id'] ?? 0), $currentUser, $_POST['csrf_token'] ?? null),
                'resolve_report'                        => $commentController->resolveReport((int)($_POST['report_id'] ?? 0), 'resolved', $currentUser, $_POST['csrf_token'] ?? null),
                'dismiss_report'                        => $commentController->resolveReport((int)($_POST['report_id'] ?? 0), 'dismissed', $currentUser, $_POST['csrf_token'] ?? null),
                'bulk'                                  => $commentController->bulkModerate((array)($_POST['comment_ids'] ?? []), (string)($_POST['bulk_action'] ?? ''), $currentUser, $_POST['csrf_token'] ?? null),
                default                                 => ['Invalid moderation operation.'],
            };
            BlogAuthAdapter::flash(empty($errs) ? 'Moderation action applied.' : $errs[0], empty($errs) ? 'success' : 'error');
            $returnTo  = (string)($_POST['return_to'] ?? '');
            $returnId  = (int)($_POST['return_id'] ?? 0);
            if ($returnTo === 'admin_comment_details' && $returnId > 0) {
                header('Location: index.php?action=admin_comment_details&id=' . $returnId);
                exit;
            }
            if ($returnTo === 'admin_article_details' && $returnId > 0) {
                header('Location: index.php?action=admin_article_details&id=' . $returnId . '#admin-comments-section');
                exit;
            }
            header('Location: index.php?action=admin_comments');
            exit;
        }
        $search        = trim((string)($_GET['search'] ?? ''));
        $filterArticle = isset($_GET['article_id']) && $_GET['article_id'] !== '' ? (int)$_GET['article_id'] : null;
        $modFilter     = trim((string)($_GET['mod_status'] ?? ''));
        $comments      = $commentController->getAllComments($search, $filterArticle, $modFilter);
        $reportsQueue  = $commentController->getReportsQueue('open');
        $modStats      = $commentController->getModerationStats();
        $allArticles   = $articleController->getAllArticles('', null, true);
        $csrfToken     = $blogAuth->getCsrfToken();
        $currentPage   = 'admin_comments';
        $pageHeading   = 'Comments Moderation';
        require __DIR__ . '/Views/Backoffice/blog/manageComments.php';
        break;

    case 'admin_blog_analytics':
        $currentUser = $blogAuth->requireAdmin();
        $dateFrom    = trim((string)($_GET['from'] ?? ''));
        $dateTo      = trim((string)($_GET['to'] ?? ''));
        $analytics   = $articleController->getAdvancedAnalytics($dateFrom ?: null, $dateTo ?: null);
        $currentPage = 'admin_blog_analytics';
        $pageHeading = 'Blog Analytics & Reports';
        require __DIR__ . '/Views/Backoffice/blog/analytics.php';
        break;

    case 'export_blog_csv':
        $currentUser = $blogAuth->requireArticlePublisher();
        $dateFrom    = trim((string)($_GET['from'] ?? ''));
        $dateTo      = trim((string)($_GET['to'] ?? ''));
        $authorScope = $currentUser['role'] === 'coach' ? (int)$currentUser['id'] : null;
        $rows        = $articleController->getExportRows($dateFrom ?: null, $dateTo ?: null, $authorScope);

        $fname = 'hb-fitness-blog-report-' . date('Ymd-His') . '.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $fname . '"');
        header('X-Content-Type-Options: nosniff');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['ID', 'Title', 'Category', 'Author', 'Role', 'Status', 'Featured', 'Published At', 'Read Time (min)', 'Views', 'Likes', 'Bookmarks', 'Comments']);
        foreach ($rows as $r) {
            fputcsv($out, [
                $r['id'],
                BlogContentService::csvSafeCell($r['title']),
                BlogContentService::csvSafeCell($r['category_name']),
                BlogContentService::csvSafeCell($r['author_name']),
                BlogContentService::csvSafeCell($r['author_role']),
                BlogContentService::csvSafeCell($r['status']),
                !empty($r['is_featured']) ? 'Yes' : 'No',
                $r['published_at'],
                $r['reading_time_min'],
                $r['views_count'],
                $r['likes_count'],
                $r['bookmarks_count'],
                $r['comments_count'],
            ]);
        }
        fclose($out);
        exit;

    case 'print_blog_report':
        $currentUser = $blogAuth->requireArticlePublisher();
        $dateFrom    = trim((string)($_GET['from'] ?? ''));
        $dateTo      = trim((string)($_GET['to'] ?? ''));
        $authorScope = $currentUser['role'] === 'coach' ? (int)$currentUser['id'] : null;
        $rows        = $articleController->getExportRows($dateFrom ?: null, $dateTo ?: null, $authorScope);
        $analytics   = $currentUser['role'] === 'admin' ? $articleController->getAdvancedAnalytics($dateFrom ?: null, $dateTo ?: null) : null;
        $coachStats  = $currentUser['role'] === 'coach' ? $articleController->getCoachOwnStats((int)$currentUser['id']) : null;
        require __DIR__ . '/Views/Backoffice/blog/printReport.php';
        exit;

    default:
        // Support direct ?page=store or ?page=admin
        if (isset($_GET['page']) && in_array($_GET['page'], ['admin', 'store'], true)) {
            if ($_GET['page'] === 'admin') {
                $currentUser = $authController->requireRole('admin');
                $currentPage = 'market_admin';
            } else {
                $currentUser = $authController->getCurrentUser();
                $currentPage = 'store';
            }
            try {
                (new PageController(new MarketplaceRepository(database()), $authController))->handle();
                break;
            } catch (Throwable $error) {
                error_log(sprintf('[Atelier Market fallback] %s: %s', get_class($error), $error->getMessage()));
            }
        }

        http_response_code(404);
        $currentUser = $authController->getCurrentUser();
        $title       = '404 Not Found — HB FITNESS';
        $currentPage = '404';
        ob_start();
        ?>
        <div class="container py-5">
            <div class="hb-card text-center mx-auto" style="max-width:520px;padding:3rem 2rem;">
                <h1 class="mb-2" style="color:#E8405E;">404</h1>
                <h3 class="mb-3">Page Not Found</h3>
                <p class="text-silver mb-4">The requested route does not exist in HB FITNESS.</p>
                <a href="index.php?action=home" class="btn btn-hb-primary">Back to Home</a>
            </div>
        </div>
        <?php
        $content = (string)ob_get_clean();
        require __DIR__ . '/Views/layout.php';
        break;
}
