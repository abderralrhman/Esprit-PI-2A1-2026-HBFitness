<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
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

// Enforce the same 30-minute inactivity timeout as index.php
if (isset($_SESSION['last_activity']) && (time() - (int) $_SESSION['last_activity']) > 1800) {
    $_SESSION = [];
    session_destroy();
    session_start();
}
$_SESSION['last_activity'] = time();

require_once __DIR__ . '/config/database.php';

$hbActiveDb = Database::getDatabaseName();
if (!empty($_SESSION['user_id']) && ($_SESSION['_hb_db_scope'] ?? '') !== $hbActiveDb) {
    $_SESSION = [];
    session_regenerate_id(true);
}
require_once __DIR__ . '/Controllers/User/AuthController.php';
require_once __DIR__ . '/Models/Marketplace/MarketplaceRepository.php';
require_once __DIR__ . '/Controllers/Marketplace/ApiController.php';

try {
    $authController = new AuthController();
    (new ApiController(new MarketplaceRepository(Database::getConnexion()), $authController))->handle();
} catch (Throwable $error) {
    error_log(sprintf('[Atelier Market API] %s: %s', get_class($error), $error->getMessage()));
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(500);
    echo json_encode(['error' => 'Service temporarily unavailable.'], JSON_UNESCAPED_UNICODE);
}
