-- ============================================================================
-- HB FITNESS — Unified Database Schema (User Management + Enhanced Blog)
-- Database: hbfitess_db | Engine: InnoDB | Charset: utf8mb4
-- Importable directly via phpMyAdmin for a complete fresh installation.
-- Contains all 15 tables, primary keys, foreign keys, unique constraints,
-- indexes, defaults, and required reference data (zero private user data).
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `hbfitess_db`
    DEFAULT CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `hbfitess_db`;

-- ============================================================================
-- 1. SHARED USER MANAGEMENT TABLES (3 Tables)
-- ============================================================================

-- ----------------------------------------------------------------------------
-- Table: roles (1 Role -> Many Users)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `roles` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(50) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_roles_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: user_statuses (1 UserStatus -> Many Users)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `user_statuses` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(50) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_user_statuses_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: users (FK -> roles.id, FK -> user_statuses.id)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `full_name` VARCHAR(120) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `phone` VARCHAR(30) DEFAULT NULL,
    `role_id` INT UNSIGNED NOT NULL,
    `status_id` INT UNSIGNED NOT NULL,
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

-- ============================================================================
-- 2. ENHANCED BLOG MODULE TABLES (12 Tables)
-- ============================================================================

-- ----------------------------------------------------------------------------
-- Table: blog_categories (1 Category -> Many Articles)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `blog_categories` (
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

-- ----------------------------------------------------------------------------
-- Table: blog_tags (Many-to-Many with Articles via article_tags)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `blog_tags` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(60) NOT NULL,
    `slug` VARCHAR(80) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_blog_tags_name` (`name`),
    UNIQUE KEY `uk_blog_tags_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: articles (FK -> users.id, blog_categories.id, users.id deleted_by)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `articles` (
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
    KEY `idx_articles_status_deleted` (`status`, `deleted_at`),
    KEY `idx_articles_featured` (`is_featured`, `status`, `deleted_at`),
    KEY `idx_articles_scheduled` (`status`, `scheduled_at`),
    CONSTRAINT `fk_articles_author`
        FOREIGN KEY (`author_id`) REFERENCES `users` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_articles_category`
        FOREIGN KEY (`category_id`) REFERENCES `blog_categories` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_articles_deleted_by`
        FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: article_tags (M:N join between articles and blog_tags)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `article_tags` (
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

-- ----------------------------------------------------------------------------
-- Table: comments (Threaded replies, moderation, pinning, soft delete)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `comments` (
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

-- ----------------------------------------------------------------------------
-- Table: article_likes (1 unique like per user per article)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `article_likes` (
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

-- ----------------------------------------------------------------------------
-- Table: article_bookmarks (1 unique bookmark per user per article)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `article_bookmarks` (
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

-- ----------------------------------------------------------------------------
-- Table: article_views (Deduplicated daily article views)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `article_views` (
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

-- ----------------------------------------------------------------------------
-- Table: comment_likes (1 unique like per user per comment)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `comment_likes` (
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

-- ----------------------------------------------------------------------------
-- Table: comment_reports (Community comment moderation reports)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `comment_reports` (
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

-- ----------------------------------------------------------------------------
-- Table: comment_moderation_logs (Admin moderation audit trail)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `comment_moderation_logs` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `comment_id` INT UNSIGNED NOT NULL,
    `admin_id` INT UNSIGNED NOT NULL,
    `action` VARCHAR(40) NOT NULL,
    `note` VARCHAR(255) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_mod_logs_comment` (`comment_id`),
    CONSTRAINT `fk_mod_logs_comment`
        FOREIGN KEY (`comment_id`) REFERENCES `comments` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_mod_logs_admin`
        FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: article_interactive_blocks (Tip, Checklist, Quiz, Takeaways, CTA)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `article_interactive_blocks` (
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
-- 3. REQUIRED REFERENCE DATA (Zero Private User Data or Credentials)
-- ============================================================================

INSERT INTO `roles` (`id`, `name`) VALUES
    (1, 'admin'),
    (2, 'user'),
    (3, 'coach')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

INSERT INTO `user_statuses` (`id`, `name`) VALUES
    (1, 'active'),
    (2, 'suspended')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

INSERT IGNORE INTO `blog_categories` (`name`, `slug`, `description`, `color`) VALUES
    ('Training', 'training', 'Strength, hypertrophy, conditioning, and progressive overload guides.', '#E8405E'),
    ('Nutrition', 'nutrition', 'Evidence-based fueling, recovery meals, and hydration strategies.', '#10B981'),
    ('Recovery', 'recovery', 'Mobility, sleep, injury prevention, and active recovery protocols.', '#3B82F6'),
    ('Wellness', 'wellness', 'Mental resilience, habits, and balanced daily fitness routines.', '#8B5CF6'),
    ('Coaching', 'coaching', 'Insights and programming advice from HB FITNESS coaches.', '#F59E0B'),
    ('Sustainable Fitness', 'sustainable-fitness', 'Eco-conscious training, reusing gear, and lasting fitness habits.', '#14B8A6');

INSERT IGNORE INTO `blog_tags` (`name`, `slug`) VALUES
    ('Strength', 'strength'),
    ('Mobility', 'mobility'),
    ('Protein', 'protein'),
    ('Cardio', 'cardio'),
    ('Mindset', 'mindset'),
    ('Eco-Gear', 'eco-gear'),
    ('Fat Loss', 'fat-loss'),
    ('Beginner', 'beginner');

-- ============================================================================
-- Note on Local Demo Accounts:
-- To avoid committing plaintext credentials, create your local Admin / Coach /
-- User demo accounts via the built-in localhost setup form at:
--   http://localhost/Blog-Model/index.php?action=setup
-- (Available only on localhost when no administrator account exists yet.)
-- ============================================================================
