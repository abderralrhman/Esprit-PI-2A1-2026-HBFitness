<?php
declare(strict_types=1);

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

require_once __DIR__ . '/Controllers/AuthController.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/Models/MarketplaceRepository.php';
require_once __DIR__ . '/Controllers/ApiController.php';

try {
    $auth = new AuthController();
    (new ApiController(new MarketplaceRepository(database()), $auth))->handle();
} catch (Throwable $error) {
    error_log(sprintf('[Atelier Market API] %s: %s', get_class($error), $error->getMessage()));
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(500);
    echo json_encode(['error' => 'Unable to connect to the database.'], JSON_UNESCAPED_UNICODE);
}
