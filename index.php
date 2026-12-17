<?php
/**
 * index.php — HB FITNESS Unified Front Controller & Thin Router
 * Handles security headers, session/inactivity lifecycle, localization,
 * global fail-safe exception handling, and delegates all module routes
 * to their respective MVC Controllers.
 */
declare(strict_types=1);

// =============================================================================
// 1. RUNTIME HARDENING & SECURITY HEADERS
// =============================================================================
ini_set('display_errors', '0');
ini_set('log_errors', '1');

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(self), microphone=(), geolocation=()');

set_exception_handler(static function (Throwable $e): void {
    error_log(sprintf('[HB FITNESS] Uncaught %s: %s in %s:%d', get_class($e), $e->getMessage(), $e->getFile(), $e->getLine()));
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><title>Service Error — HB FITNESS</title>'
        . '<link rel="icon" type="image/svg+xml" href="Views/assets/images/favicon.svg?v=20261217">'
        . '<link rel="shortcut icon" href="Views/assets/images/favicon.ico?v=20261217"></head>'
        . '<body style="font-family:sans-serif;background:#111;color:#eee;padding:3rem;text-align:center;">'
        . '<h1>Service Temporarily Unavailable</h1>'
        . '<p>An unexpected error occurred while processing your request. Please try again shortly.</p>'
        . '<p><a href="index.php?action=home" style="color:#E8405E;">Return to Home</a></p>'
        . '</body></html>';
    exit;
});

$isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

if (isset($_SESSION['last_activity']) && (time() - (int)$_SESSION['last_activity']) > 1800) {
    $_SESSION = [];
    session_destroy();
    session_start();
}
$_SESSION['last_activity'] = time();

// =============================================================================
// 2. SHARED CONFIGURATION, HELPERS & CONTROLLERS
// =============================================================================
require_once __DIR__ . '/includes/i18n.php';
require_once __DIR__ . '/includes/HttpHelper.php';
require_once __DIR__ . '/config/database.php';

initialize_language($isHttps);

require_once __DIR__ . '/Controllers/User/AuthController.php';
require_once __DIR__ . '/Controllers/User/UserController.php';
require_once __DIR__ . '/Controllers/User/RoleController.php';
require_once __DIR__ . '/Controllers/Workout/WorkoutController.php';
require_once __DIR__ . '/Controllers/Nutrition/RecipeController.php';
require_once __DIR__ . '/Controllers/Coaching/SessionController.php';
require_once __DIR__ . '/Controllers/Shared/FitnessAssistantController.php';
require_once __DIR__ . '/Controllers/Events/EventController.php';
require_once __DIR__ . '/Controllers/Events/SponsorController.php';
require_once __DIR__ . '/Controllers/Marketplace/PageController.php';
require_once __DIR__ . '/Controllers/Shared/AdvancedFeaturesController.php';
require_once __DIR__ . '/Controllers/Shared/QrCheckinController.php';
require_once __DIR__ . '/Controllers/User/PasskeyController.php';

require_once __DIR__ . '/Models/Nutrition/RecipeRepository.php';
require_once __DIR__ . '/Models/Coaching/SessionRepository.php';
require_once __DIR__ . '/Models/Marketplace/MarketplaceRepository.php';
require_once __DIR__ . '/Models/Events/SponsorRepository.php';
require_once __DIR__ . '/Models/Events/EventRepository.php';
require_once __DIR__ . '/Models/Events/EventRegistrationRepository.php';

require_once __DIR__ . '/Controllers/Blog/BlogAuthAdapter.php';
require_once __DIR__ . '/Controllers/Blog/BlogContentService.php';
require_once __DIR__ . '/Controllers/Blog/ArticleController.php';
require_once __DIR__ . '/Controllers/Blog/CommentController.php';
require_once __DIR__ . '/Controllers/Blog/CategoryTagController.php';
require_once __DIR__ . '/Controllers/Blog/EngagementController.php';

// =============================================================================
// 3. SINGLE CANONICAL PDO CONNECTION & CORE SERVICES
// =============================================================================
$pdo            = Database::getConnexion();
$authController = new AuthController();
$userController = new UserController();
$roleController = new RoleController();
$blogAuth       = new BlogAuthAdapter($authController);

$action = trim((string)($_GET['action'] ?? ''));
if ($action === '') {
    $pageParam = (string)($_GET['page'] ?? '');
    if ($pageParam === 'store') {
        $action = 'store';
    } elseif ($pageParam === 'admin') {
        $action = 'market_admin';
    } else {
        $action = 'home';
    }
}

[$flashMessage, $flashType] = AuthController::pullFlash();

// =============================================================================
// 4. MODULE ROUTE DISPATCH
// =============================================================================

// 4.1 Events & Sponsors
$eventActions = [
    'events', 'event', 'event_register', 'event_cancel',
    'admin_events', 'admin_create_event', 'admin_update_event',
    'admin_delete_event', 'admin_event_registrations',
];
if (in_array($action, $eventActions, true)) {
    $sponsorRepo = new SponsorRepository($pdo);
    $eventRepo   = new EventRepository($pdo, $sponsorRepo);
    (new EventController(
        $authController,
        $sponsorRepo,
        $eventRepo,
        new EventRegistrationRepository($pdo, $eventRepo)
    ))->handle($action, $flashMessage, $flashType);
    exit;
}

$sponsorActions = [
    'sponsor', 'admin_sponsors', 'admin_create_sponsor',
    'admin_update_sponsor', 'admin_delete_sponsor',
    'admin_sponsor_qr', 'admin_sponsor_qr_image',
];
if (in_array($action, $sponsorActions, true)) {
    (new SponsorController($authController, new SponsorRepository($pdo)))->handle($action, $flashMessage, $flashType);
    exit;
}

// 4.2 Advanced Platform Features
$advancedActions = [
    'smart_dashboard', 'green_impact', 'hb_life', 'hb_points',
    'transformation_journey', 'notifications', 'accessibility', 'admin_verified_coaches',
];
if (in_array($action, $advancedActions, true)) {
    (new AdvancedFeaturesController($authController, $pdo))->handle($action);
    exit;
}

// 4.3 Event & Coaching QR Attendance
if (in_array($action, ['my_qr_ticket', 'admin_event_qr_checkin', 'admin_coaching_qr_checkin', 'admin_qr_checkin'], true)) {
    (new QrCheckinController($authController, $pdo))->handle($action);
    exit;
}

// 4.4 WebAuthn Passkeys
$passkeyActions = [
    'passkey_register_options', 'passkey_register_verify', 'passkey_onboarding_cancel',
    'passkey_login_options', 'passkey_login_verify', 'passkey_delete',
];
if (in_array($action, $passkeyActions, true)) {
    try {
        (new PasskeyController($authController))->handle($action);
    } catch (Throwable $e) {
        error_log('[HB FITNESS Passkey] ' . $e->getMessage());
        http_response_code(503);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'Passkey service is temporarily unavailable.']);
    }
    exit;
}

// 4.5 Marketplace (Storefront & Admin)
if (in_array($action, ['store', 'market', 'market_admin', 'admin_market', 'admin'], true)) {
    $isMarketAdmin = in_array($action, ['market_admin', 'admin_market'], true)
        || ($action === 'admin' && isset($_GET['page']) && $_GET['page'] === 'admin');
    if ($action === 'admin' && !$isMarketAdmin) {
        header('Location: index.php?action=admin_dashboard');
        exit;
    }
    $_GET['page'] = $isMarketAdmin ? 'admin' : 'store';
    $currentUser  = $isMarketAdmin ? $authController->requireRole('admin') : $authController->getCurrentUser();
    $currentPage  = $isMarketAdmin ? 'market_admin' : 'store';
    (new PageController(new MarketplaceRepository($pdo), $authController))->handle();
    exit;
}

// 4.6 Workout & AI Fitness Assistant
if ($action === 'workouts') {
    (new WorkoutController($pdo, $authController))->showPlans();
    exit;
}
if ($action === 'admin_workouts') {
    (new WorkoutController($pdo, $authController))->managePlans();
    exit;
}
if ($action === 'fitness_assistant') {
    header('Location: index.php?action=home');
    exit;
}
if ($action === 'fitness_assistant_chat') {
    (new FitnessAssistantController())->handle($authController);
    exit;
}

// 4.7 Nutrition & Recipes
$nutritionActions = [
    'recipes', 'recipe_details',
    'admin_recipes', 'coach_recipes',
    'admin_create_recipe', 'coach_create_recipe',
    'admin_edit_recipe', 'coach_edit_recipe',
    'admin_edit_recipe_step', 'coach_edit_recipe_step',
    'admin_recipe_details', 'coach_recipe_details',
    'admin_delete_recipe', 'coach_delete_recipe',
];
if (in_array($action, $nutritionActions, true)) {
    (new RecipeController())->handleRoute($action, $authController, $pdo, $flashMessage, $flashType);
    exit;
}

// 4.8 Coaching Sessions & Bookings
$coachingActions = [
    'sessions', 'my_bookings', 'book_session', 'cancel_booking',
    'admin_sessions', 'coach_sessions',
    'admin_create_session', 'coach_create_session',
    'admin_edit_session', 'coach_edit_session',
    'admin_delete_session',
    'admin_session_bookings', 'coach_session_bookings',
];
if (in_array($action, $coachingActions, true)) {
    (new SessionController(new SessionRepository($pdo)))->handleRoute($action, $authController, $pdo, $flashMessage, $flashType);
    exit;
}

// 4.9 User Management & Authentication
$userActions = [
    'home', 'setup', 'login', 'forgot_password', 'reset_password', 'register', 'logout',
    'dashboard', 'profile', 'edit_profile',
    'admin_profile', 'admin_edit_profile', 'admin_user_details',
    'admin_dashboard', 'admin_users', 'admin_create_user', 'admin_update_user',
    'admin_delete_user', 'admin_roles',
];
if (in_array($action, $userActions, true)) {
    $articleController = new ArticleController($blogAuth);
    $userController->handleRoute($action, $authController, $roleController, $articleController, $blogAuth, $pdo, $flashMessage, $flashType);
    exit;
}

// 4.10 Blog (Frontoffice, Author Publishing & Backoffice)
$blogActions = [
    'blog', 'blog_home', 'articles', 'article_details', 'article_preview', 'saved_articles',
    'ajax_toggle_like', 'ajax_toggle_bookmark', 'ajax_toggle_comment_like',
    'report_comment', 'create_comment', 'update_comment', 'delete_comment', 'my_comments',
    'create_article', 'update_article', 'delete_article', 'restore_article', 'permanent_delete_article',
    'admin_blog_dashboard', 'admin_articles', 'admin_article_details', 'admin_article_preview',
    'admin_comment_details', 'admin_toggle_featured', 'admin_blog_taxonomy', 'admin_blog_trash',
    'admin_comments', 'admin_blog_analytics', 'export_blog_csv', 'print_blog_report',
];
if (in_array($action, $blogActions, true)) {
    $articleController     = new ArticleController($blogAuth);
    $commentController     = new CommentController($blogAuth);
    $categoryTagController = new CategoryTagController($blogAuth);
    $engagementController  = new EngagementController($blogAuth);
    $articleController->handleRoute($action, $blogAuth, $commentController, $categoryTagController, $engagementController, $pdo, $flashMessage, $flashType);
    exit;
}

// 4.11 404 Not Found Fallback
http_response_code(404);
$currentUser = $authController->getCurrentUser();
$title       = '404 Not Found — HB FITNESS';
$currentPage = '404';
ob_start();
?>
<div class="container py-5">
    <div class="hb-card text-center mx-auto" style="max-width:520px;padding:3rem 2rem;">
        <h1 class="mb-2" style="color:#E8405E;">404</h1>
        <h3 class="mb-3"><?= tr('Page Not Found') ?></h3>
        <p class="text-silver mb-4"><?= tr('The requested route does not exist in HB FITNESS.') ?></p>
        <a href="index.php?action=home" class="btn btn-hb-primary"><?= tr('Back to Home') ?></a>
    </div>
</div>
<?php
$content = (string)ob_get_clean();
require __DIR__ . '/Views/layout.php';
