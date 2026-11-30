<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';

/**
 * Shared PDO connection helper for Marketplace (unified hbfitess_db database).
 */
function database(): PDO
{
    return Database::getConnexion();
}
