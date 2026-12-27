-- ============================================================================
-- HB FITNESS — Rollback Migration 0006: Restore passkey_credentials Table
-- Recreates the exact passkey_credentials DDL and foreign key constraint.
-- ============================================================================

CREATE TABLE IF NOT EXISTS `passkey_credentials` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `credential_id` varchar(1400) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `public_key` text NOT NULL,
  `signature_counter` int(10) unsigned NOT NULL DEFAULT 0,
  `user_handle` varchar(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `device_name` varchar(80) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_used_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_passkey_credential_id` (`credential_id`),
  KEY `idx_passkey_user_id` (`user_id`),
  CONSTRAINT `fk_passkey_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DELETE FROM schema_migrations
WHERE version = '2026_12_27_0006_drop_obsolete_passkey_table';
