-- ============================================================================
-- HB FITNESS — Rollback for Migration: 2026_12_13_0002_phase8_advanced_features
-- Restores schema cleanly back to 31 tables, 43 FKs.
-- ============================================================================

DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `transformation_entries`;
DROP TABLE IF EXISTS `transformation_goals`;
DROP TABLE IF EXISTS `hb_points_ledger`;
DROP TABLE IF EXISTS `coach_verification_logs`;

ALTER TABLE `users`
    DROP FOREIGN KEY `fk_users_coach_verified_by`,
    DROP KEY `idx_users_coach_verified`,
    DROP KEY `idx_users_coach_verified_by`,
    DROP COLUMN `coach_verified_by`,
    DROP COLUMN `coach_verified_at`;

DELETE FROM `schema_migrations` WHERE `version` = '2026_12_13_0002_phase8_advanced_features';
