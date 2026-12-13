-- ============================================================================
-- HB FITNESS — Additive Migration: 2026_12_13_0002_phase8_advanced_features
-- Base Schema Required: 2026_12_13_0001_unified_canonical_schema (31 tables, 43 FKs)
-- Target Schema Result: 36 tables, 52 FKs (+5 tables, +9 FKs, +2 users columns)
-- Safe Additive Migration: No DROP, No TRUNCATE, No USE, No hardcoded DB name.
-- ============================================================================

-- 1. Verified Coach columns on users
ALTER TABLE `users`
    ADD COLUMN `coach_verified_at` DATETIME DEFAULT NULL AFTER `auth_version`,
    ADD COLUMN `coach_verified_by` INT UNSIGNED DEFAULT NULL AFTER `coach_verified_at`,
    ADD KEY `idx_users_coach_verified` (`coach_verified_at`),
    ADD KEY `idx_users_coach_verified_by` (`coach_verified_by`),
    ADD CONSTRAINT `fk_users_coach_verified_by`
        FOREIGN KEY (`coach_verified_by`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE;

-- 2. Coach Verification Audit Logs
CREATE TABLE `coach_verification_logs` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `coach_id` INT UNSIGNED NOT NULL,
    `admin_id` INT UNSIGNED DEFAULT NULL,
    `action` ENUM('verified', 'revoked', 'auto_cleared_role_change') NOT NULL,
    `note` VARCHAR(255) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_coach_verif_coach` (`coach_id`, `created_at`),
    KEY `idx_coach_verif_admin` (`admin_id`),
    CONSTRAINT `fk_coach_verif_coach`
        FOREIGN KEY (`coach_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_coach_verif_admin`
        FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. HB Points Idempotent Ledger
CREATE TABLE `hb_points_ledger` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `points_delta` INT NOT NULL,
    `reason_code` VARCHAR(60) NOT NULL,
    `description` VARCHAR(255) NOT NULL,
    `source_type` VARCHAR(40) NOT NULL,
    `source_id` INT UNSIGNED NOT NULL,
    `created_by` INT UNSIGNED DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_points_idempotent` (`user_id`, `reason_code`, `source_type`, `source_id`),
    KEY `idx_points_user_created` (`user_id`, `created_at`),
    KEY `idx_points_created_by` (`created_by`),
    CONSTRAINT `fk_points_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_points_creator`
        FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. HB Transformation Journey — Private User Goals
CREATE TABLE `transformation_goals` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(150) NOT NULL,
    `category` ENUM('strength', 'endurance', 'mobility', 'nutrition', 'habit', 'other') NOT NULL DEFAULT 'habit',
    `target_value` DECIMAL(8,2) DEFAULT NULL,
    `unit` VARCHAR(30) DEFAULT NULL,
    `target_date` DATE DEFAULT NULL,
    `status` ENUM('active', 'completed', 'paused') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_trans_goals_user_status` (`user_id`, `status`),
    CONSTRAINT `fk_trans_goals_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. HB Transformation Journey — Private Progress Entries
CREATE TABLE `transformation_entries` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `goal_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `entry_date` DATE NOT NULL,
    `progress_value` DECIMAL(8,2) DEFAULT NULL,
    `note` VARCHAR(500) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_trans_entries_goal_date` (`goal_id`, `entry_date`),
    KEY `idx_trans_entries_user` (`user_id`),
    CONSTRAINT `fk_trans_entries_goal`
        FOREIGN KEY (`goal_id`) REFERENCES `transformation_goals` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_trans_entries_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. In-App Notification Center
CREATE TABLE `notifications` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `category` VARCHAR(40) NOT NULL,
    `title` VARCHAR(160) NOT NULL,
    `message` VARCHAR(400) NOT NULL,
    `action_url` VARCHAR(255) DEFAULT NULL,
    `dedup_key` VARCHAR(120) DEFAULT NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `read_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_notifications_dedup` (`user_id`, `dedup_key`),
    KEY `idx_notifications_user_read` (`user_id`, `is_read`, `created_at`),
    CONSTRAINT `fk_notifications_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Record migration version
INSERT INTO `schema_migrations` (`version`, `description`)
VALUES ('2026_12_13_0002_phase8_advanced_features', 'Add Verified Coach, HB Points Ledger, Transformation Journey, and Notification Center tables');
