-- ============================================================================
-- HB FITNESS — Additive Migration: 2026_12_13_0003_qr_checkin
-- Base Schema Required: 2026_12_13_0002_phase8_advanced_features (36 tables, 52 FKs)
-- Target Schema Result: 37 tables, 54 FKs (+1 table, +2 FKs)
-- Safe Additive Migration: No DROP, No TRUNCATE, No USE, No hardcoded DB name.
-- ============================================================================

CREATE TABLE `qr_checkin_tokens` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `scope` ENUM('event', 'session') NOT NULL,
    `entity_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `token_hash` CHAR(64) NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `checked_in_at` DATETIME DEFAULT NULL,
    `checked_in_by` INT UNSIGNED DEFAULT NULL,
    `revoked_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_qr_token_hash` (`token_hash`),
    UNIQUE KEY `uk_qr_scope_entity_user` (`scope`, `entity_id`, `user_id`),
    KEY `idx_qr_scope_entity` (`scope`, `entity_id`),
    KEY `idx_qr_expires` (`expires_at`),
    KEY `idx_qr_checked_in_by` (`checked_in_by`),
    CONSTRAINT `fk_qr_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_qr_staff`
        FOREIGN KEY (`checked_in_by`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `schema_migrations` (`version`, `description`)
VALUES ('2026_12_13_0003_qr_checkin', 'Add opaque token-based QR check-in attendance table for Events and Coaching Sessions');
