-- ============================================================================
-- HB FITNESS - Nutrition & Healthy Recipes schema (2 entities)
-- Import AFTER hbfitess.sql (it references users.id).
-- Engine: InnoDB | Charset: utf8mb4
--
-- The tables are also created automatically the first time a recipe page is
-- opened, so importing this file is optional.
-- ============================================================================

USE `hbfitess_db`;

-- ----------------------------------------------------------------------------
-- Table: recipes (FK -> users.id)
-- The category is a simple attribute of the recipe.
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `recipes` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(150) NOT NULL,
    `description` TEXT NOT NULL,
    `category` VARCHAR(40) NOT NULL,
    `author_id` INT UNSIGNED NOT NULL,
    `prep_minutes` SMALLINT UNSIGNED NOT NULL,
    `servings` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `calories` SMALLINT UNSIGNED NOT NULL,
    `protein_g` DECIMAL(5,1) NOT NULL DEFAULT 0,
    `carbs_g` DECIMAL(5,1) NOT NULL DEFAULT 0,
    `fat_g` DECIMAL(5,1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_recipes_category` (`category`),
    KEY `idx_recipes_author` (`author_id`),
    CONSTRAINT `fk_recipes_author`
        FOREIGN KEY (`author_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: recipe_steps (FK -> recipes.id)
-- Each step is one uploaded file (video, image or PDF).
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `recipe_steps` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `recipe_id` INT UNSIGNED NOT NULL,
    `file` VARCHAR(255) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_recipe_steps_recipe` (`recipe_id`),
    CONSTRAINT `fk_recipe_steps_recipe`
        FOREIGN KEY (`recipe_id`) REFERENCES `recipes` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
