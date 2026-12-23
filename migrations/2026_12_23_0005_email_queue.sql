-- =============================================================================
-- Migration: 2026_12_23_0005_email_queue
-- Phase 3C.1: Reliable Database-Backed Transactional Email Queue (E08)
--
-- IMPORTANT — MariaDB / MySQL DDL Semantics:
--   CREATE TABLE causes an IMPLICIT COMMIT in MariaDB. Always create a verified
--   database backup before applying this migration.
--   This migration has zero foreign keys to Marketplace tables and can be
--   applied independently on either the 37-table legacy schema or the 38-table
--   post-0004 schema (yielding 38 or 39 tables respectively).
--
-- Compatible with: MariaDB 10.4+ / MySQL 8.0+ (InnoDB, utf8mb4) and PHP 8.1+
-- =============================================================================

CREATE TABLE IF NOT EXISTS `email_queue` (
    `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `message_type` VARCHAR(40) NOT NULL,
    `recipient_email` VARCHAR(150) NOT NULL,
    `recipient_name` VARCHAR(120) NULL DEFAULT NULL,
    `locale` CHAR(2) NOT NULL DEFAULT 'en',
    `subject` VARCHAR(200) NOT NULL,
    `body_text` TEXT NULL DEFAULT NULL,
    `status` ENUM('pending', 'processing', 'sent', 'failed') NOT NULL DEFAULT 'pending',
    `attempts` TINYINT(3) UNSIGNED NOT NULL DEFAULT 0,
    `max_attempts` TINYINT(3) UNSIGNED NOT NULL DEFAULT 3,
    `manual_retries` TINYINT(3) UNSIGNED NOT NULL DEFAULT 0,
    `available_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `expires_at` DATETIME NULL DEFAULT NULL,
    `locked_at` DATETIME NULL DEFAULT NULL,
    `lock_token` CHAR(32) NULL DEFAULT NULL,
    `sent_at` DATETIME NULL DEFAULT NULL,
    `last_error` VARCHAR(255) NULL DEFAULT NULL,
    `idempotency_key` VARCHAR(64) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_email_queue_idempotency` (`idempotency_key`),
    KEY `idx_email_queue_claim` (`status`, `available_at`, `id`),
    KEY `idx_email_queue_lock` (`status`, `locked_at`),
    KEY `idx_email_queue_type_status` (`message_type`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `schema_migrations` (`version`, `description`)
VALUES (
    '2026_12_23_0005_email_queue',
    'Phase 3C.1: Reliable database-backed transactional email queue (E08)'
)
ON DUPLICATE KEY UPDATE `description` = VALUES(`description`);
