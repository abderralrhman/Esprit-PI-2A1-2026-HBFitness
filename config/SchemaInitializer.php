<?php
declare(strict_types=1);

/**
 * config/SchemaInitializer.php
 * Centralized, non-destructive, idempotent schema initializer for HB FITNESS.
 * - Lives exclusively inside config/ (keeps DDL & schema setup separate from Controllers/Models/Views).
 * - Never calls Database::getConnexion() (prevents recursion).
 * - Uses a fast-path check so normal HTTP requests execute zero CREATE/ALTER statements.
 * - Uses a MySQL advisory lock (GET_LOCK) to prevent concurrent upgrade races.
 * - Logs and surfaces errors explicitly instead of failing silently.
 */
class SchemaInitializer
{
    private static bool $checkedThisRequest = false;
    private const LOCK_NAME = 'hb_fitness_schema_init';

    /**
     * Ensures the connected database has all 15 tables, upgraded Blog columns, indexes,
     * foreign keys, and reference seeds without altering or deleting existing rows.
     *
     * @return string[] Log of applied changes (empty when already up to date).
     */
    public static function ensureUpToDate(PDO $db, bool $force = false): array
    {
        if (self::$checkedThisRequest && !$force) {
            return [];
        }
        self::$checkedThisRequest = true;

        // Fast-path: zero DDL statements during normal requests once upgraded
        if (!$force && self::isSchemaCurrent($db)) {
            return [];
        }

        $lockAcquired = false;
        try {
            $lockStmt = $db->prepare('SELECT GET_LOCK(:lock_name, 10)');
            $lockStmt->execute(['lock_name' => self::LOCK_NAME]);
            $lockAcquired = ((int)$lockStmt->fetchColumn()) === 1;

            // Re-check inside lock to avoid duplicate work from concurrent requests
            if (!$force && self::isSchemaCurrent($db)) {
                return [];
            }

            $log = [];

            // 1. Apply CREATE TABLE IF NOT EXISTS + reference seeds from unified hbfitess.sql
            //    Strip CREATE DATABASE / USE statements so execution always targets the currently connected DB.
            $sqlPath = dirname(__DIR__) . '/hbfitess.sql';
            if (is_file($sqlPath)) {
                $rawSql = (string)file_get_contents($sqlPath);
                $safeSql = preg_replace('/^\s*(CREATE\s+DATABASE|USE)\b[^;]*;/im', '', $rawSql);
                if ($safeSql !== null && trim($safeSql) !== '') {
                    $db->exec($safeSql);
                    $log[] = 'Ensured all 15 base & enhanced tables exist via hbfitess.sql';
                }
            }

            // 2. Non-destructively upgrade pre-existing legacy `articles` columns
            $articleCols = [
                'slug'             => 'ADD COLUMN `slug` VARCHAR(220) DEFAULT NULL AFTER `title`',
                'content_format'   => "ADD COLUMN `content_format` ENUM('plain', 'markdown') NOT NULL DEFAULT 'plain' AFTER `content`",
                'status'           => "ADD COLUMN `status` ENUM('draft', 'scheduled', 'published') NOT NULL DEFAULT 'published' AFTER `content_format`",
                'category_id'      => 'ADD COLUMN `category_id` INT UNSIGNED DEFAULT NULL AFTER `status`',
                'cover_image'      => 'ADD COLUMN `cover_image` VARCHAR(255) DEFAULT NULL AFTER `category_id`',
                'cover_alt'        => 'ADD COLUMN `cover_alt` VARCHAR(255) DEFAULT NULL AFTER `cover_image`',
                'is_featured'      => 'ADD COLUMN `is_featured` TINYINT(1) NOT NULL DEFAULT 0 AFTER `cover_alt`',
                'scheduled_at'     => 'ADD COLUMN `scheduled_at` DATETIME DEFAULT NULL AFTER `is_featured`',
                'updated_at'       => 'ADD COLUMN `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `published_at`',
                'reading_time_min' => 'ADD COLUMN `reading_time_min` SMALLINT UNSIGNED NOT NULL DEFAULT 1 AFTER `updated_at`',
                'views_count'      => 'ADD COLUMN `views_count` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `reading_time_min`',
                'deleted_at'       => 'ADD COLUMN `deleted_at` DATETIME DEFAULT NULL AFTER `recipe_id`',
                'deleted_by'       => 'ADD COLUMN `deleted_by` INT UNSIGNED DEFAULT NULL AFTER `deleted_at`',
            ];
            foreach ($articleCols as $col => $ddl) {
                if (!self::hasColumn($db, 'articles', $col)) {
                    $db->exec("ALTER TABLE `articles` {$ddl}");
                    $log[] = "Added column articles.{$col}";
                }
            }

            self::ensureIndex($db, 'articles', 'uk_articles_slug', 'ADD UNIQUE KEY `uk_articles_slug` (`slug`)', $log);
            self::ensureIndex($db, 'articles', 'idx_articles_category_id', 'ADD KEY `idx_articles_category_id` (`category_id`)', $log);
            self::ensureIndex($db, 'articles', 'idx_articles_status_deleted', 'ADD KEY `idx_articles_status_deleted` (`status`, `deleted_at`)', $log);
            self::ensureIndex($db, 'articles', 'idx_articles_featured', 'ADD KEY `idx_articles_featured` (`is_featured`, `status`, `deleted_at`)', $log);
            self::ensureIndex($db, 'articles', 'idx_articles_scheduled', 'ADD KEY `idx_articles_scheduled` (`status`, `scheduled_at`)', $log);

            self::ensureForeignKey(
                $db,
                'articles',
                'fk_articles_category',
                'ADD CONSTRAINT `fk_articles_category` FOREIGN KEY (`category_id`) REFERENCES `blog_categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE',
                $log
            );
            self::ensureForeignKey(
                $db,
                'articles',
                'fk_articles_deleted_by',
                'ADD CONSTRAINT `fk_articles_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE',
                $log
            );

            // 3. Non-destructively upgrade pre-existing legacy `comments` columns
            $commentCols = [
                'updated_at'        => 'ADD COLUMN `updated_at` TIMESTAMP NULL DEFAULT NULL AFTER `created_at`',
                'parent_id'         => 'ADD COLUMN `parent_id` INT UNSIGNED DEFAULT NULL AFTER `user_id`',
                'moderation_status' => "ADD COLUMN `moderation_status` ENUM('visible', 'pending', 'hidden') NOT NULL DEFAULT 'visible' AFTER `parent_id`",
                'is_pinned'         => 'ADD COLUMN `is_pinned` TINYINT(1) NOT NULL DEFAULT 0 AFTER `moderation_status`',
                'deleted_at'        => 'ADD COLUMN `deleted_at` DATETIME DEFAULT NULL AFTER `is_pinned`',
            ];
            foreach ($commentCols as $col => $ddl) {
                if (!self::hasColumn($db, 'comments', $col)) {
                    $db->exec("ALTER TABLE `comments` {$ddl}");
                    $log[] = "Added column comments.{$col}";
                }
            }

            self::ensureIndex($db, 'comments', 'idx_comments_parent_id', 'ADD KEY `idx_comments_parent_id` (`parent_id`)', $log);
            self::ensureIndex($db, 'comments', 'idx_comments_moderation', 'ADD KEY `idx_comments_moderation` (`moderation_status`, `deleted_at`)', $log);
            self::ensureForeignKey(
                $db,
                'comments',
                'fk_comments_parent',
                'ADD CONSTRAINT `fk_comments_parent` FOREIGN KEY (`parent_id`) REFERENCES `comments` (`id`) ON DELETE SET NULL ON UPDATE CASCADE',
                $log
            );

            // 4. Backfill slug & reading_time_min on legacy articles without altering published_at
            $rows = $db->query('SELECT id, title, content, slug, reading_time_min FROM articles ORDER BY id ASC')->fetchAll();
            $upd  = $db->prepare('UPDATE articles SET slug = :slug, reading_time_min = :rt WHERE id = :id');
            foreach ($rows as $row) {
                $id        = (int)$row['id'];
                $needsSlug = empty($row['slug']);
                $words     = str_word_count(strip_tags((string)$row['content']));
                $rt        = max(1, (int)ceil($words / 200));
                if ($needsSlug || (int)$row['reading_time_min'] < 1) {
                    $baseSlug = strtolower(trim((string)preg_replace('/[^a-zA-Z0-9]+/', '-', (string)$row['title']), '-'));
                    if ($baseSlug === '') {
                        $baseSlug = 'article';
                    }
                    $slug = $needsSlug ? (substr($baseSlug, 0, 180) . '-' . $id) : (string)$row['slug'];
                    $upd->execute(['slug' => $slug, 'rt' => $rt, 'id' => $id]);
                    $log[] = "Backfilled slug/reading_time on article #{$id}";
                }
            }

            return $log;
        } catch (Throwable $e) {
            error_log('[SchemaInitializer Error] ' . $e->getMessage());
            throw $e;
        } finally {
            if ($lockAcquired) {
                try {
                    $rel = $db->prepare('SELECT RELEASE_LOCK(:lock_name)');
                    $rel->execute(['lock_name' => self::LOCK_NAME]);
                } catch (Throwable $releaseErr) {
                    error_log('[SchemaInitializer Lock Release Error] ' . $releaseErr->getMessage());
                }
            }
        }
    }

    private static function isSchemaCurrent(PDO $db): bool
    {
        return self::hasTable($db, 'article_interactive_blocks')
            && self::hasColumn($db, 'articles', 'deleted_at')
            && self::hasColumn($db, 'comments', 'moderation_status');
    }

    private static function hasTable(PDO $db, string $table): bool
    {
        $stmt = $db->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t');
        $stmt->execute(['t' => $table]);
        return (int)$stmt->fetchColumn() > 0;
    }

    private static function hasColumn(PDO $db, string $table, string $col): bool
    {
        $stmt = $db->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND COLUMN_NAME = :c');
        $stmt->execute(['t' => $table, 'c' => $col]);
        return (int)$stmt->fetchColumn() > 0;
    }

    private static function ensureIndex(PDO $db, string $table, string $indexName, string $alterClause, array &$log): void
    {
        $stmt = $db->prepare('SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND INDEX_NAME = :i');
        $stmt->execute(['t' => $table, 'i' => $indexName]);
        if ((int)$stmt->fetchColumn() === 0) {
            $db->exec("ALTER TABLE `{$table}` {$alterClause}");
            $log[] = "Added index {$table}.{$indexName}";
        }
    }

    private static function ensureForeignKey(PDO $db, string $table, string $fkName, string $alterClause, array &$log): void
    {
        $stmt = $db->prepare('SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND CONSTRAINT_NAME = :fk AND CONSTRAINT_TYPE = "FOREIGN KEY"');
        $stmt->execute(['t' => $table, 'fk' => $fkName]);
        if ((int)$stmt->fetchColumn() === 0) {
            $db->exec("ALTER TABLE `{$table}` {$alterClause}");
            $log[] = "Added FK {$table}.{$fkName}";
        }
    }
}
