<?php
declare(strict_types=1);

/**
 * Controllers/Shared/Router.php
 * Central HB FITNESS Front Controller Router & Runtime Bootstrap.
 * Handles security headers, session/CSRF/inactivity lifecycle, localization,
 * fail-safe exception handling, and dispatches all module routes to MVC Controllers.
 */

function hb_csp_nonce(): string
{
    return (string)($GLOBALS['hb_csp_nonce'] ?? '');
}

function hb_csrf_token(): string
{
    return (string)($GLOBALS['hb_csrf_token'] ?? '');
}

function hb_show_passkey_setup_prompt(): bool
{
    return !empty($GLOBALS['hb_show_passkey_setup_prompt']);
}

final class Router
{
    public static function dispatch(): void
    {
        // =====================================================================
        // 1. RUNTIME HARDENING & SECURITY HEADERS
        // =====================================================================
        ini_set('display_errors', '0');
        ini_set('log_errors', '1');

        $hbCspNonce = base64_encode(random_bytes(16));
        $GLOBALS['hb_csp_nonce'] = $hbCspNonce;

        header('X-Frame-Options: SAMEORIGIN');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(self), microphone=(), geolocation=()');
        header(
            "Content-Security-Policy: base-uri 'self'; form-action 'self'; frame-ancestors 'self'; object-src 'none'; "
            . "script-src 'self' 'nonce-{$hbCspNonce}' https://cdn.jsdelivr.net; "
            . "style-src 'self' 'nonce-{$hbCspNonce}' https://fonts.googleapis.com https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; "
            . "style-src-elem 'self' 'nonce-{$hbCspNonce}' https://fonts.googleapis.com https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; "
            . "style-src-attr 'none'; "
            . "img-src 'self' data: blob:; "
            . "font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; "
            . "connect-src 'self'; media-src 'self' blob:;"
        );

        set_exception_handler(static function (Throwable $e): void {
            error_log(sprintf('[HB FITNESS] Uncaught %s: %s in %s:%d', get_class($e), $e->getMessage(), $e->getFile(), $e->getLine()));
            if (trim((string)($_GET['action'] ?? '')) === 'market_api') {
                if (!headers_sent()) {
                    http_response_code(500);
                    header('Content-Type: application/json; charset=utf-8');
                    header('Cache-Control: no-store');
                }
                echo json_encode(['error' => 'Service temporarily unavailable.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            if (!headers_sent()) {
                http_response_code(500);
                header('Content-Type: text/html; charset=utf-8');
            }
            $nonceAttr = htmlspecialchars(hb_csp_nonce(), ENT_QUOTES, 'UTF-8');
            echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><title>Service Error — HB FITNESS</title>'
                . '<link rel="icon" type="image/svg+xml" href="Views/assets/images/favicon.svg?v=20261217">'
                . '<link rel="shortcut icon" href="Views/assets/images/favicon.ico?v=20261217">'
                . '<style nonce="' . $nonceAttr . '">body{font-family:sans-serif;background:#111;color:#eee;padding:3rem;text-align:center;}a{color:#E8405E;}</style></head>'
                . '<body>'
                . '<h1>Service Temporarily Unavailable</h1>'
                . '<p>An unexpected error occurred while processing your request. Please try again shortly.</p>'
                . '<p><a href="index.php?action=home">Return to Home</a></p>'
                . '</body></html>';
            exit;
        });

        $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.use_strict_mode', '1');
            session_name('HBFITESS_CONS_SID');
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
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        $_SESSION['last_activity'] = time();
        $GLOBALS['hb_csrf_token'] = (string)$_SESSION['csrf_token'];

        // =====================================================================
        // 2. SHARED CONFIGURATION, HELPERS & CONTROLLERS
        // =====================================================================
        $root = dirname(__DIR__, 2);

        require_once __DIR__ . '/LanguageHelper.php';
        require_once $root . '/Views/Localization/i18n.php';
        require_once __DIR__ . '/HttpHelper.php';
        require_once $root . '/config/Database.php';

        $hbActiveDb = Database::getDatabaseName();
        if (!empty($_SESSION['user_id']) && ($_SESSION['_hb_db_scope'] ?? '') !== $hbActiveDb) {
            $_SESSION = [];
            session_regenerate_id(true);
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $GLOBALS['hb_csrf_token'] = (string)$_SESSION['csrf_token'];
        }

        initialize_language($isHttps);

        require_once $root . '/Controllers/User/AuthController.php';
        require_once $root . '/Controllers/User/PasskeyController.php';
        require_once $root . '/Controllers/User/UserController.php';
        require_once $root . '/Controllers/User/RoleController.php';
        require_once $root . '/Controllers/Workout/WorkoutController.php';
        require_once $root . '/Controllers/Nutrition/RecipeController.php';
        require_once $root . '/Controllers/Coaching/SessionController.php';
        require_once __DIR__ . '/FitnessAssistantController.php';
        require_once $root . '/Controllers/Events/EventController.php';
        require_once $root . '/Controllers/Events/SponsorController.php';
        require_once $root . '/Controllers/Marketplace/PageController.php';
        require_once $root . '/Controllers/Marketplace/ApiController.php';
        require_once __DIR__ . '/AdvancedFeaturesController.php';
        require_once __DIR__ . '/QrCheckinController.php';
        require_once __DIR__ . '/EmailQueueController.php';

        require_once $root . '/Models/Nutrition/RecipeRepository.php';
        require_once $root . '/Models/Coaching/SessionRepository.php';
        require_once $root . '/Models/Marketplace/MarketplaceRepository.php';
        require_once $root . '/Models/Events/SponsorRepository.php';
        require_once $root . '/Models/Events/EventRepository.php';
        require_once $root . '/Models/Events/EventRegistrationRepository.php';

        require_once $root . '/Controllers/Blog/BlogAuthAdapter.php';
        require_once $root . '/Models/Blog/BlogContentService.php';
        require_once $root . '/Controllers/Blog/ArticleController.php';
        require_once $root . '/Controllers/Blog/CommentController.php';
        require_once $root . '/Controllers/Blog/CategoryTagController.php';
        require_once $root . '/Controllers/Blog/EngagementController.php';

        // =====================================================================
        // 3. SINGLE CANONICAL PDO CONNECTION & CORE CONTROLLERS
        // =====================================================================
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

        $passkeyActions = [
            'passkey_register_options', 'passkey_register_verify', 'passkey_onboarding_cancel',
            'passkey_login_options', 'passkey_login_verify', 'passkey_delete',
        ];
        if (in_array($action, $passkeyActions, true)) {
            (new PasskeyController($authController))->handle($action);
            exit;
        }

        $skipPasskeyPromptConsume = str_starts_with($action, 'passkey_');
        $GLOBALS['hb_show_passkey_setup_prompt'] = false;
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET'
            && !$skipPasskeyPromptConsume
            && !empty($_SESSION['show_passkey_setup_prompt'])
            && !empty($_SESSION['user_id'])
        ) {
            unset($_SESSION['show_passkey_setup_prompt']);
            $GLOBALS['hb_show_passkey_setup_prompt'] = true;
        }

        [$flashMessage, $flashType] = ($action === 'market_api')
            ? [null, 'info']
            : AuthController::pullFlash();

        // =====================================================================
        // 4. MODULE ROUTE DISPATCH
        // =====================================================================

        // 4.1 Events & Sponsors
        $eventActions = [
            'events', 'event', 'event_register', 'event_cancel',
            'fo_create_event', 'fo_update_event', 'fo_delete_event',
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
            'sponsor', 'fo_create_sponsor', 'fo_update_sponsor', 'fo_delete_sponsor',
            'admin_sponsors', 'admin_create_sponsor',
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

        // 4.3b Admin Transactional Email Queue Dashboard
        if (in_array($action, ['admin_email_queue', 'admin_email_queue_retry'], true)) {
            (new EmailQueueController($authController, $pdo))->handle($action, $flashMessage, $flashType);
            exit;
        }

        // 4.4 Marketplace (Storefront, Admin & JSON API)
        if ($action === 'market_api') {
            try {
                (new ApiController(new MarketplaceRepository($pdo), $authController))->handle();
            } catch (Throwable $error) {
                error_log(sprintf('[Atelier Market API] %s: %s', get_class($error), $error->getMessage()));
                if (!headers_sent()) {
                    header('Content-Type: application/json; charset=utf-8');
                    header('Cache-Control: no-store');
                    http_response_code(500);
                }
                echo json_encode(['error' => 'Service temporarily unavailable.'], JSON_UNESCAPED_UNICODE);
            }
            exit;
        }
        if ($action === 'fo_cancel_order') {
            (new PageController(new MarketplaceRepository($pdo), $authController))->cancelBuyerOrder();
            exit;
        }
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

        // 4.5 Workout & AI Fitness Assistant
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
        if (in_array($action, [
            'fitness_assistant_chat',
            'fitness_assistant_stream',
            'fitness_assistant_history',
            'fitness_assistant_status',
            'fitness_assistant_warmup',
        ], true)) {
            (new FitnessAssistantController())->handleAction($action, $authController);
            exit;
        }

        // 4.6 Nutrition & Recipes
        $nutritionActions = [
            'recipes', 'recipe_details',
            'fo_create_recipe', 'fo_edit_recipe', 'fo_edit_recipe_step',
            'fo_add_recipe_step', 'fo_delete_recipe_step', 'fo_delete_recipe',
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

        // 4.7 Coaching Sessions & Bookings
        $coachingActions = [
            'sessions', 'my_bookings', 'book_session', 'cancel_booking', 'reschedule_booking',
            'fo_create_session', 'fo_edit_session', 'fo_delete_session',
            'admin_sessions', 'coach_sessions',
            'admin_create_session', 'coach_create_session',
            'admin_edit_session', 'coach_edit_session',
            'admin_delete_session',
            'admin_session_bookings', 'coach_session_bookings',
            'admin_delete_booking', 'coach_delete_booking',
        ];
        if (in_array($action, $coachingActions, true)) {
            (new SessionController(new SessionRepository($pdo)))->handleRoute($action, $authController, $pdo, $flashMessage, $flashType);
            exit;
        }

        // 4.8 User Management & Authentication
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

        // 4.9 Blog (Frontoffice, Author Publishing & Backoffice)
        $blogActions = [
            'blog', 'blog_home', 'articles', 'article_details', 'article_preview', 'saved_articles',
            'ajax_toggle_like', 'ajax_toggle_bookmark', 'ajax_toggle_comment_like',
            'report_comment', 'create_comment', 'update_comment', 'delete_comment', 'my_comments',
            'create_article', 'update_article', 'delete_article', 'restore_article', 'permanent_delete_article',
            'fo_create_article', 'fo_update_article', 'fo_delete_article',
            'admin_blog_dashboard', 'admin_articles', 'admin_article_details', 'admin_article_preview',
            'admin_comment_details', 'admin_toggle_featured', 'admin_blog_taxonomy', 'admin_blog_trash',
            'admin_comments', 'admin_create_comment', 'admin_blog_analytics', 'export_blog_csv', 'print_blog_report',
        ];
        if (in_array($action, $blogActions, true)) {
            $articleController     = new ArticleController($blogAuth);
            $commentController     = new CommentController($blogAuth);
            $categoryTagController = new CategoryTagController($blogAuth);
            $engagementController  = new EngagementController($blogAuth);
            $articleController->handleRoute($action, $blogAuth, $commentController, $categoryTagController, $engagementController, $pdo, $flashMessage, $flashType);
            exit;
        }

        // 4.10 404 Not Found Fallback
        http_response_code(404);
        $currentUser = $authController->getCurrentUser();
        $title       = '404 Not Found — HB FITNESS';
        $currentPage = '404';
        ob_start();
        ?>
<div class="container py-5">
    <div class="hb-card text-center mx-auto hb-err-card-520">
        <h1 class="mb-2 hb-accent-coral">404</h1>
        <h3 class="mb-3"><?= tr('Page Not Found') ?></h3>
        <p class="text-silver mb-4"><?= tr('The requested route does not exist in HB FITNESS.') ?></p>
        <a href="index.php?action=home" class="btn btn-hb-primary"><?= tr('Back to Home') ?></a>
    </div>
</div>
<?php
        $content = (string)ob_get_clean();
        require $root . '/Views/layout.php';
    }
}
