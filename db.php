<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';

/**
 * Compatibility wrapper: delegates to the single shared Database::getConnexion() Singleton.
 * No independent PDO connection or per-request DDL is executed.
 */
function database(): PDO
{
    return Database::getConnexion();
}

/**
 * @deprecated Canonical Marketplace tables are installed via hbfitess.sql; no per-request DDL.
 */
function ensureMarketplaceTables(PDO $connection): void
{
    // Intentionally no-op.
}
