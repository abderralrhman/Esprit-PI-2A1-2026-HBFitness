-- =============================================================================
-- Migration: 2026_12_23_0004_marketplace_images_stock
-- Phase 3B: Marketplace Multiple Equipment Images (E06) & Stock Management (E07)
--
-- IMPORTANT — MariaDB / MySQL DDL Semantics:
--   CREATE TABLE and ALTER TABLE statements cause an IMPLICIT COMMIT in MariaDB.
--   Therefore, DDL stages below are NOT atomic across the entire script.
--   ALWAYS create a verified database backup before running this migration.
--   Verify preflight schema state before execution and inspect post-migration
--   verification queries afterward.
--
-- Compatible with: MariaDB 10.4+ / MySQL 8.0+ (InnoDB, utf8mb4) and PHP 8.1+
-- =============================================================================

-- Stage 1: Dedicated 1:N equipment image gallery table (Listing 1:N ListingImage)
CREATE TABLE IF NOT EXISTS `listing_image` (
    `id` INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
    `listing_id` INT(10) UNSIGNED NOT NULL,
    `image_path` VARCHAR(255) NOT NULL,
    `sort_order` TINYINT(3) UNSIGNED NOT NULL DEFAULT 0,
    `is_primary` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_listing_image_listing_sort` (`listing_id`, `sort_order`, `id`),
    KEY `idx_listing_image_primary` (`listing_id`, `is_primary`),
    CONSTRAINT `fk_listing_image_listing`
        FOREIGN KEY (`listing_id`) REFERENCES `listing` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Stage 2: Inventory quantity column on listing (no redundant listing.image_path)
ALTER TABLE `listing`
    ADD COLUMN `stock_quantity` INT(10) UNSIGNED NOT NULL DEFAULT 1 AFTER `status`,
    ADD KEY `idx_listing_status_stock` (`status`, `stock_quantity`);

-- Stage 3: Quantity, immutable price snapshots, provenance, stock flags, and checkout idempotency on market_order
ALTER TABLE `market_order`
    ADD COLUMN `quantity` TINYINT(3) UNSIGNED NOT NULL DEFAULT 1 AFTER `buyer_email_snapshot`,
    ADD COLUMN `unit_price_snapshot` DECIMAL(8,2) NOT NULL DEFAULT 0.00 AFTER `quantity`,
    ADD COLUMN `total_price_snapshot` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `unit_price_snapshot`,
    ADD COLUMN `price_source` ENUM('checkout', 'legacy_migration') NOT NULL DEFAULT 'checkout' AFTER `total_price_snapshot`,
    ADD COLUMN `stock_deducted` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0 AFTER `status`,
    ADD COLUMN `stock_restored` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0 AFTER `stock_deducted`,
    ADD COLUMN `idempotency_key` VARCHAR(64) NULL DEFAULT NULL AFTER `stock_restored`,
    ADD UNIQUE KEY `uk_market_order_idempotency` (`idempotency_key`),
    ADD CONSTRAINT `chk_market_order_quantity` CHECK (`quantity` >= 1 AND `quantity` <= 10);

-- Stage 4: Atomic DML backfill for existing legacy rows
--   * Legacy order prices are marked price_source = 'legacy_migration' (migration-time
--     reference captured from current listing.price; NOT verified historical checkout prices).
--   * Legacy orders receive stock_deducted = 0 so cancelling ambiguous legacy orders never
--     automatically manufactures physical inventory.
--   * Listing stock_quantity backfill:
--       available -> 1 (migration assumption, not a verified physical count)
--       sold / pending / unavailable -> 0
START TRANSACTION;

UPDATE `market_order` o
INNER JOIN `listing` l ON l.id = o.listing_id
SET o.quantity = 1,
    o.unit_price_snapshot = l.price,
    o.total_price_snapshot = l.price,
    o.price_source = 'legacy_migration',
    o.stock_deducted = 0,
    o.stock_restored = CASE WHEN o.status = 'cancelled' THEN 1 ELSE 0 END;

UPDATE `listing`
SET `stock_quantity` = CASE
    WHEN `status` = 'available' THEN 1
    ELSE 0
END;

INSERT INTO `schema_migrations` (`version`, `description`)
VALUES (
    '2026_12_23_0004_marketplace_images_stock',
    'Phase 3B: listing_image 1:N gallery, listing.stock_quantity, and market_order quantity/price snapshots/idempotency'
)
ON DUPLICATE KEY UPDATE `description` = VALUES(`description`);

COMMIT;
