-- ============================================================================
-- HB FITNESS — Rollback for Migration: 2026_12_13_0003_qr_checkin
-- Restores schema cleanly back to 36 tables, 52 FKs.
-- ============================================================================

DROP TABLE IF EXISTS `qr_checkin_tokens`;
DELETE FROM `schema_migrations` WHERE `version` = '2026_12_13_0003_qr_checkin';
