-- ============================================================================
-- HB FITNESS — Canonical Unified Database Schema (All 7 Modules, 31 Tables)
-- Target DBMS: MariaDB 10.4+ / MySQL 8.0+ | Engine: InnoDB | Charset: utf8mb4
--
-- USAGE:
--   Select an empty target database explicitly before importing this file:
--     CREATE DATABASE `hbfitess_unified_dev`
--       CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
--     mysql -u root hbfitess_unified_dev < hbfitess.sql
--
-- SAFETY GUARANTEES:
--   - Contains NO hardcoded database names, CREATE DATABASE, USE, or DROP statements.
--   - Uses strict CREATE TABLE (not IF NOT EXISTS) so running against an existing
--     or partially compatible database fails explicitly instead of silently drifting.
--   - Does NOT disable FOREIGN_KEY_CHECKS; all 31 tables are created in strict
--     parent-before-child dependency order.
--   - Contains required reference lookup data ONLY (no demo users, no passwords,
--     no demo articles/orders, no credentials).
--   - Records the canonical version in `schema_migrations` ONLY at the end after
--     all tables and lookup seeds succeed.
-- ============================================================================

SET NAMES utf8mb4;

-- ============================================================================
-- SECTION 1: SHARED IDENTITY & AUTHENTICATION (5 TABLES)
-- ============================================================================

-- 1. roles (1 Role -> Many Users)
CREATE TABLE `roles` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(50) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_roles_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. user_statuses (1 UserStatus -> Many Users)
CREATE TABLE `user_statuses` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(50) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_user_statuses_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. users (Single shared identity table across all 7 modules)
CREATE TABLE `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `full_name` VARCHAR(120) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `phone` VARCHAR(30) DEFAULT NULL,
    `role_id` INT UNSIGNED NOT NULL,
    `status_id` INT UNSIGNED NOT NULL,
    `auth_version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_users_email` (`email`),
    KEY `idx_users_role_id` (`role_id`),
    KEY `idx_users_status_id` (`status_id`),
    CONSTRAINT `fk_users_role`
        FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_users_status`
        FOREIGN KEY (`status_id`) REFERENCES `user_statuses` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. password_reset_tokens (One-time, expiring password reset links)
CREATE TABLE `password_reset_tokens` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `token_hash` CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_password_reset_token_hash` (`token_hash`),
    KEY `idx_password_reset_user_id` (`user_id`),
    KEY `idx_password_reset_expires_at` (`expires_at`),
    CONSTRAINT `fk_password_reset_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. passkey_credentials (Discoverable WebAuthn credentials; preserves BIGINT PK)
CREATE TABLE `passkey_credentials` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `credential_id` VARCHAR(1400) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `public_key` TEXT NOT NULL,
    `signature_counter` INT UNSIGNED NOT NULL DEFAULT 0,
    `user_handle` VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `device_name` VARCHAR(80) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `last_used_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_passkey_credential_id` (`credential_id`),
    KEY `idx_passkey_user_id` (`user_id`),
    CONSTRAINT `fk_passkey_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SECTION 2: NUTRITION & HEALTHY RECIPES (2 TABLES)
-- Created before Blog so `articles.recipe_id` can reference `recipes.id`.
-- ============================================================================

-- 6. recipes (FK -> users.id ON DELETE RESTRICT to preserve authored recipes)
CREATE TABLE `recipes` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(150) NOT NULL,
    `description` TEXT NOT NULL,
    `category` VARCHAR(40) NOT NULL,
    `author_id` INT UNSIGNED NOT NULL,
    `prep_minutes` SMALLINT UNSIGNED NOT NULL,
    `servings` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `calories` SMALLINT UNSIGNED NOT NULL,
    `protein_g` DECIMAL(5,1) NOT NULL DEFAULT 0.0,
    `carbs_g` DECIMAL(5,1) NOT NULL DEFAULT 0.0,
    `fat_g` DECIMAL(5,1) NOT NULL DEFAULT 0.0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_recipes_category` (`category`),
    KEY `idx_recipes_author` (`author_id`),
    CONSTRAINT `fk_recipes_author`
        FOREIGN KEY (`author_id`) REFERENCES `users` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. recipe_steps (Each step is an uploaded media/document file for a recipe)
CREATE TABLE `recipe_steps` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `recipe_id` INT UNSIGNED NOT NULL,
    `file` VARCHAR(255) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_recipe_steps_recipe` (`recipe_id`),
    CONSTRAINT `fk_recipe_steps_recipe`
        FOREIGN KEY (`recipe_id`) REFERENCES `recipes` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SECTION 3: BLOG MANAGEMENT (12 TABLES)
-- ============================================================================

-- 8. blog_categories
CREATE TABLE `blog_categories` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(80) NOT NULL,
    `slug` VARCHAR(100) NOT NULL,
    `description` VARCHAR(255) DEFAULT NULL,
    `color` VARCHAR(20) NOT NULL DEFAULT '#E8405E',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_blog_categories_name` (`name`),
    UNIQUE KEY `uk_blog_categories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. blog_tags
CREATE TABLE `blog_tags` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(60) NOT NULL,
    `slug` VARCHAR(80) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_blog_tags_name` (`name`),
    UNIQUE KEY `uk_blog_tags_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. articles (Includes optional FK `recipe_id -> recipes.id ON DELETE SET NULL`)
CREATE TABLE `articles` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(200) NOT NULL,
    `slug` VARCHAR(220) DEFAULT NULL,
    `content` TEXT NOT NULL,
    `content_format` ENUM('plain', 'markdown') NOT NULL DEFAULT 'plain',
    `status` ENUM('draft', 'scheduled', 'published') NOT NULL DEFAULT 'published',
    `category_id` INT UNSIGNED DEFAULT NULL,
    `cover_image` VARCHAR(255) DEFAULT NULL,
    `cover_alt` VARCHAR(255) DEFAULT NULL,
    `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
    `scheduled_at` DATETIME DEFAULT NULL,
    `published_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `reading_time_min` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    `views_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `author_id` INT UNSIGNED NOT NULL,
    `recipe_id` INT UNSIGNED DEFAULT NULL,
    `deleted_at` DATETIME DEFAULT NULL,
    `deleted_by` INT UNSIGNED DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_articles_slug` (`slug`),
    KEY `idx_articles_author_id` (`author_id`),
    KEY `idx_articles_published_at` (`published_at`),
    KEY `idx_articles_recipe_id` (`recipe_id`),
    KEY `idx_articles_category_id` (`category_id`),
    KEY `idx_articles_deleted_by` (`deleted_by`),
    KEY `idx_articles_status_deleted` (`status`, `deleted_at`),
    KEY `idx_articles_featured` (`is_featured`, `status`, `deleted_at`),
    KEY `idx_articles_scheduled` (`status`, `scheduled_at`),
    CONSTRAINT `fk_articles_author`
        FOREIGN KEY (`author_id`) REFERENCES `users` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_articles_category`
        FOREIGN KEY (`category_id`) REFERENCES `blog_categories` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_articles_recipe`
        FOREIGN KEY (`recipe_id`) REFERENCES `recipes` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_articles_deleted_by`
        FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. article_tags (M:N join)
CREATE TABLE `article_tags` (
    `article_id` INT UNSIGNED NOT NULL,
    `tag_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`article_id`, `tag_id`),
    KEY `idx_article_tags_tag_id` (`tag_id`),
    CONSTRAINT `fk_article_tags_article`
        FOREIGN KEY (`article_id`) REFERENCES `articles` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_article_tags_tag`
        FOREIGN KEY (`tag_id`) REFERENCES `blog_tags` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. comments (Threaded replies, moderation, pinning, soft delete)
CREATE TABLE `comments` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `content` TEXT NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    `article_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `parent_id` INT UNSIGNED DEFAULT NULL,
    `moderation_status` ENUM('visible', 'pending', 'hidden') NOT NULL DEFAULT 'visible',
    `is_pinned` TINYINT(1) NOT NULL DEFAULT 0,
    `deleted_at` DATETIME DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_comments_article_id` (`article_id`),
    KEY `idx_comments_user_id` (`user_id`),
    KEY `idx_comments_created_at` (`created_at`),
    KEY `idx_comments_parent_id` (`parent_id`),
    KEY `idx_comments_moderation` (`moderation_status`, `deleted_at`),
    CONSTRAINT `fk_comments_article`
        FOREIGN KEY (`article_id`) REFERENCES `articles` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_comments_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_comments_parent`
        FOREIGN KEY (`parent_id`) REFERENCES `comments` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. article_likes
CREATE TABLE `article_likes` (
    `article_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`article_id`, `user_id`),
    KEY `idx_article_likes_user_id` (`user_id`),
    CONSTRAINT `fk_article_likes_article`
        FOREIGN KEY (`article_id`) REFERENCES `articles` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_article_likes_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. article_bookmarks
CREATE TABLE `article_bookmarks` (
    `article_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`article_id`, `user_id`),
    KEY `idx_article_bookmarks_user_id` (`user_id`),
    CONSTRAINT `fk_article_bookmarks_article`
        FOREIGN KEY (`article_id`) REFERENCES `articles` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_article_bookmarks_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. article_views (Deduplicated daily views)
CREATE TABLE `article_views` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `article_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED DEFAULT NULL,
    `viewer_hash` CHAR(64) NOT NULL,
    `viewed_date` DATE NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_article_view_daily` (`article_id`, `viewer_hash`, `viewed_date`),
    KEY `idx_article_views_date` (`viewed_date`),
    KEY `idx_article_views_user` (`user_id`),
    CONSTRAINT `fk_article_views_article`
        FOREIGN KEY (`article_id`) REFERENCES `articles` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_article_views_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 16. comment_likes
CREATE TABLE `comment_likes` (
    `comment_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`comment_id`, `user_id`),
    KEY `idx_comment_likes_user_id` (`user_id`),
    CONSTRAINT `fk_comment_likes_comment`
        FOREIGN KEY (`comment_id`) REFERENCES `comments` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_comment_likes_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 17. comment_reports
CREATE TABLE `comment_reports` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `comment_id` INT UNSIGNED NOT NULL,
    `reporter_id` INT UNSIGNED NOT NULL,
    `reason` ENUM('spam', 'harassment', 'misinformation', 'off_topic', 'inappropriate') NOT NULL,
    `details` VARCHAR(500) DEFAULT NULL,
    `status` ENUM('open', 'resolved', 'dismissed') NOT NULL DEFAULT 'open',
    `reviewed_by` INT UNSIGNED DEFAULT NULL,
    `reviewed_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_comment_report_user` (`comment_id`, `reporter_id`),
    KEY `idx_comment_reports_status` (`status`),
    KEY `idx_comment_reports_reporter` (`reporter_id`),
    KEY `idx_comment_reports_reviewer` (`reviewed_by`),
    CONSTRAINT `fk_comment_reports_comment`
        FOREIGN KEY (`comment_id`) REFERENCES `comments` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_comment_reports_reporter`
        FOREIGN KEY (`reporter_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_comment_reports_reviewer`
        FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 18. comment_moderation_logs (Admin moderation audit trail)
CREATE TABLE `comment_moderation_logs` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `comment_id` INT UNSIGNED NOT NULL,
    `admin_id` INT UNSIGNED NOT NULL,
    `action` VARCHAR(40) NOT NULL,
    `note` VARCHAR(255) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_mod_logs_comment` (`comment_id`),
    KEY `idx_mod_logs_admin` (`admin_id`),
    CONSTRAINT `fk_mod_logs_comment`
        FOREIGN KEY (`comment_id`) REFERENCES `comments` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_mod_logs_admin`
        FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 19. article_interactive_blocks (Tip, Checklist, Quiz, Takeaways, CTA)
CREATE TABLE `article_interactive_blocks` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `article_id` INT UNSIGNED NOT NULL,
    `block_type` ENUM('tip', 'checklist', 'quiz', 'takeaways', 'cta') NOT NULL,
    `title` VARCHAR(160) NOT NULL,
    `payload_json` TEXT NOT NULL,
    `sort_order` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_interactive_article` (`article_id`, `sort_order`),
    CONSTRAINT `fk_interactive_article`
        FOREIGN KEY (`article_id`) REFERENCES `articles` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SECTION 4: WORKOUT PROGRAMS (2 TABLES)
-- Promoted from runtime-only `Database::ensureWorkoutTables()` into canonical SQL.
-- ============================================================================

-- 20. workout_plans (FK -> users.id ON DELETE RESTRICT to preserve authored plans)
CREATE TABLE `workout_plans` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(150) NOT NULL,
    `level` ENUM('Beginner', 'Intermediate', 'Advanced') NOT NULL,
    `goal` VARCHAR(80) NOT NULL,
    `duration_weeks` TINYINT UNSIGNED NOT NULL,
    `created_by` INT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_workout_plans_creator` (`created_by`),
    KEY `idx_workout_plans_level_goal` (`level`, `goal`),
    CONSTRAINT `fk_workout_plan_creator`
        FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 21. exercises
CREATE TABLE `exercises` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(150) NOT NULL,
    `muscle_group` VARCHAR(80) NOT NULL,
    `sets` TINYINT UNSIGNED NOT NULL,
    `reps` VARCHAR(40) NOT NULL,
    `rest_seconds` SMALLINT UNSIGNED NOT NULL DEFAULT 60,
    `video_url` VARCHAR(500) DEFAULT NULL,
    `plan_id` INT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_exercises_plan_id` (`plan_id`),
    CONSTRAINT `fk_exercise_plan`
        FOREIGN KEY (`plan_id`) REFERENCES `workout_plans` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SECTION 5: COACHING & TRAINING SESSIONS (2 TABLES)
-- ============================================================================

-- 22. training_session
CREATE TABLE `training_session` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(120) NOT NULL,
    `mode` ENUM('in-person', 'online') NOT NULL DEFAULT 'in-person',
    `start_at` DATETIME NOT NULL,
    `duration_min` INT UNSIGNED NOT NULL,
    `max_participants` INT UNSIGNED NOT NULL,
    `location` VARCHAR(150) NOT NULL,
    `coach_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_training_session_start` (`start_at`),
    KEY `idx_training_session_coach` (`coach_id`),
    CONSTRAINT `fk_training_session_coach`
        FOREIGN KEY (`coach_id`) REFERENCES `users` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 23. booking (ON DELETE RESTRICT on session_id & user_id to preserve booking history)
CREATE TABLE `booking` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `session_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `status` ENUM('confirmed', 'cancelled', 'completed') NOT NULL DEFAULT 'confirmed',
    `booked_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_booking_session_user` (`session_id`, `user_id`),
    KEY `idx_booking_user` (`user_id`),
    KEY `idx_booking_status` (`status`),
    CONSTRAINT `fk_booking_session`
        FOREIGN KEY (`session_id`) REFERENCES `training_session` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_booking_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SECTION 6: EVENTS & SPONSORS (3 TABLES)
-- Hardcoded schema prefixes removed; full referential integrity enforced.
-- ============================================================================

-- 24. sponsors
CREATE TABLE `sponsors` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(120) NOT NULL,
    `logo` VARCHAR(500) DEFAULT NULL,
    `website` VARCHAR(500) DEFAULT NULL,
    `contact_email` VARCHAR(150) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 25. events
CREATE TABLE `events` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(180) NOT NULL,
    `description` TEXT NOT NULL,
    `location` VARCHAR(180) NOT NULL,
    `event_date` DATETIME NOT NULL,
    `capacity` INT UNSIGNED NOT NULL,
    `sponsor_id` INT UNSIGNED DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_events_sponsor_id` (`sponsor_id`),
    KEY `idx_events_event_date` (`event_date`),
    CONSTRAINT `fk_events_sponsor`
        FOREIGN KEY (`sponsor_id`) REFERENCES `sponsors` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 26. event_registrations
CREATE TABLE `event_registrations` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `event_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `registered_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_event_user` (`event_id`, `user_id`),
    KEY `idx_event_registrations_user_id` (`user_id`),
    CONSTRAINT `fk_event_registrations_event`
        FOREIGN KEY (`event_id`) REFERENCES `events` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_event_registrations_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SECTION 7: MARKETPLACE (4 TABLES)
-- Unified onto shared `users.id` (INT UNSIGNED); duplicate `user`/`role` removed.
-- ============================================================================

-- 27. equipment_category
CREATE TABLE `equipment_category` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(60) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_equipment_category_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 28. listing
CREATE TABLE `listing` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(120) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `price` DECIMAL(8,2) NOT NULL,
    `item_condition` VARCHAR(20) DEFAULT NULL,
    `status` VARCHAR(20) NOT NULL DEFAULT 'available',
    `category_id` INT UNSIGNED DEFAULT NULL,
    `seller_id` INT UNSIGNED NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_listing_category_id` (`category_id`),
    KEY `idx_listing_seller_id` (`seller_id`),
    KEY `idx_listing_status` (`status`),
    CONSTRAINT `fk_listing_category`
        FOREIGN KEY (`category_id`) REFERENCES `equipment_category` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_listing_seller`
        FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 29. market_order (Supports authenticated & guest checkout via nullable buyer_id + snapshots)
CREATE TABLE `market_order` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `listing_id` INT UNSIGNED NOT NULL,
    `buyer_id` INT UNSIGNED DEFAULT NULL,
    `buyer_name_snapshot` VARCHAR(120) DEFAULT NULL,
    `buyer_email_snapshot` VARCHAR(150) DEFAULT NULL,
    `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_market_order_listing_id` (`listing_id`),
    KEY `idx_market_order_buyer_id` (`buyer_id`),
    KEY `idx_market_order_status` (`status`),
    CONSTRAINT `fk_market_order_listing`
        FOREIGN KEY (`listing_id`) REFERENCES `listing` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_market_order_buyer`
        FOREIGN KEY (`buyer_id`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 30. listing_review
CREATE TABLE `listing_review` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `listing_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `rating` TINYINT UNSIGNED NOT NULL,
    `comment` TEXT NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_listing_review_listing_user` (`listing_id`, `user_id`),
    KEY `idx_listing_review_user_id` (`user_id`),
    CONSTRAINT `fk_listing_review_listing`
        FOREIGN KEY (`listing_id`) REFERENCES `listing` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_listing_review_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SECTION 8: SCHEMA VERSIONING (1 TABLE)
-- ============================================================================

-- 31. schema_migrations
CREATE TABLE `schema_migrations` (
    `version` VARCHAR(64) NOT NULL,
    `description` VARCHAR(255) NOT NULL,
    `applied_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SECTION 9: REQUIRED REFERENCE LOOKUP DATA (NO DEMO USERS OR CREDENTIALS)
-- ============================================================================

INSERT INTO `roles` (`id`, `name`) VALUES
    (1, 'admin'),
    (2, 'user'),
    (3, 'coach');

INSERT INTO `user_statuses` (`id`, `name`) VALUES
    (1, 'active'),
    (2, 'suspended');

INSERT INTO `blog_categories` (`id`, `name`, `slug`, `description`, `color`) VALUES
    (1, 'Training', 'training', 'Strength, hypertrophy, conditioning, and progressive overload guides.', '#E8405E'),
    (2, 'Nutrition', 'nutrition', 'Evidence-based fueling, recovery meals, and hydration strategies.', '#10B981'),
    (3, 'Recovery', 'recovery', 'Mobility, sleep, injury prevention, and active recovery protocols.', '#3B82F6'),
    (4, 'Wellness', 'wellness', 'Mental resilience, habits, and balanced daily fitness routines.', '#8B5CF6'),
    (5, 'Coaching', 'coaching', 'Insights and programming advice from HB FITNESS coaches.', '#F59E0B'),
    (6, 'Sustainable Fitness', 'sustainable-fitness', 'Eco-conscious training, reusing gear, and lasting fitness habits.', '#14B8A6');

INSERT INTO `blog_tags` (`id`, `name`, `slug`) VALUES
    (1, 'Strength', 'strength'),
    (2, 'Mobility', 'mobility'),
    (3, 'Protein', 'protein'),
    (4, 'Cardio', 'cardio'),
    (5, 'Mindset', 'mindset'),
    (6, 'Eco-Gear', 'eco-gear'),
    (7, 'Fat Loss', 'fat-loss'),
    (8, 'Beginner', 'beginner');

INSERT INTO `equipment_category` (`id`, `name`) VALUES
    (1, 'Strength Training'),
    (2, 'Cardio'),
    (3, 'Yoga & Wellness'),
    (4, 'Accessories'),
    (5, 'Outdoor Sports');

-- ============================================================================
-- SECTION 10: RECORD INITIAL CANONICAL SCHEMA VERSION
-- Runs ONLY after all 31 tables and required lookup seeds succeed.
-- ============================================================================

INSERT INTO `schema_migrations` (`version`, `description`) VALUES
    ('2026_12_13_0001_unified_canonical_schema', 'Initial unified 31-table schema across all 7 HB FITNESS modules');

-- ============================================================================
-- Note on Local Administrator Setup:
-- To avoid committing plaintext credentials, create your local Administrator
-- account via the built-in localhost setup form (`index.php?action=setup`)
-- when no administrator account exists yet.
-- ============================================================================
