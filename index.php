<?php
declare(strict_types=1);

/**
 * index.php — Minimal HB FITNESS Public Entry Point
 * Delegates all runtime bootstrap and route dispatch to Controllers/Shared/Router.php.
 */
require_once __DIR__ . '/Controllers/Shared/Router.php';
Router::dispatch();
