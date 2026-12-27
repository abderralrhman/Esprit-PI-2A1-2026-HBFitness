-- =============================================================================
-- Rollback: 2026_12_23_0004_marketplace_images_stock_rollback
--
-- ENFORCED DESTRUCTIVE ROLLBACK PROTECTION (MariaDB 10.4+):
--   The anonymous compound block below executes BEFORE any DDL and aborts
--   with SQLSTATE 45000 if ANY post-migration Phase 3B data exists:
--     1. Any gallery image rows in `listing_image`.
--     2. Any post-migration checkout orders (`price_source='checkout'`,
--        `quantity > 1`, or `idempotency_key IS NOT NULL`).
--     3. Any manually disabled listings (`status='unavailable'`) or adjusted
--        inventory (`stock_quantity > 1`).
--
--   For databases containing real Phase 3B usage, restore from a verified
--   pre-migration backup or use forward recovery instead.
-- =============================================================================

DELIMITER //
BEGIN NOT ATOMIC
    DECLARE v_images INT DEFAULT 0;
    DECLARE v_new_orders INT DEFAULT 0;
    DECLARE v_unavail INT DEFAULT 0;
    DECLARE v_adj_stock INT DEFAULT 0;

    SELECT COUNT(*) INTO v_images FROM `listing_image`;
    SELECT COUNT(*) INTO v_new_orders
      FROM `market_order`
     WHERE `price_source` = 'checkout'
        OR `quantity` > 1
        OR `idempotency_key` IS NOT NULL;
    SELECT COUNT(*) INTO v_unavail FROM `listing` WHERE `status` = 'unavailable';
    SELECT COUNT(*) INTO v_adj_stock FROM `listing` WHERE `stock_quantity` > 1;

    IF v_images > 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'ROLLBACK BLOCKED: listing_image contains gallery records. Restore from backup instead.';
    END IF;
    IF v_new_orders > 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'ROLLBACK BLOCKED: market_order contains post-migration checkout orders. Restore from backup instead.';
    END IF;
    IF v_unavail > 0 OR v_adj_stock > 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'ROLLBACK BLOCKED: listing contains unavailable status or adjusted stock_quantity > 1. Restore from backup instead.';
    END IF;
END //
DELIMITER ;

DROP TABLE IF EXISTS `listing_image`;

ALTER TABLE `market_order`
    DROP CONSTRAINT `chk_market_order_quantity`,
    DROP INDEX `uk_market_order_idempotency`,
    DROP COLUMN `idempotency_key`,
    DROP COLUMN `stock_restored`,
    DROP COLUMN `stock_deducted`,
    DROP COLUMN `price_source`,
    DROP COLUMN `total_price_snapshot`,
    DROP COLUMN `unit_price_snapshot`,
    DROP COLUMN `quantity`;

ALTER TABLE `listing`
    DROP INDEX `idx_listing_status_stock`,
    DROP COLUMN `stock_quantity`;

DELETE FROM `schema_migrations`
WHERE `version` = '2026_12_23_0004_marketplace_images_stock';
