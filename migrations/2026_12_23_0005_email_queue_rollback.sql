-- =============================================================================
-- Rollback: 2026_12_23_0005_email_queue_rollback
--
-- ENFORCED DESTRUCTIVE ROLLBACK PROTECTION (MariaDB 10.4+):
--   Aborts with SQLSTATE 45000 if ANY email_queue rows exist (pending,
--   processing, sent, or failed). Safe ONLY immediately after migration
--   before any email jobs have been enqueued. After real usage begins,
--   restore from a verified pre-migration backup or use forward recovery.
-- =============================================================================

DELIMITER //
BEGIN NOT ATOMIC
    DECLARE v_rows INT DEFAULT 0;
    SELECT COUNT(*) INTO v_rows FROM `email_queue`;
    IF v_rows > 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'ROLLBACK BLOCKED: email_queue contains queued or historical records. Restore from backup instead.';
    END IF;
END //
DELIMITER ;

DROP TABLE IF EXISTS `email_queue`;

DELETE FROM `schema_migrations`
WHERE `version` = '2026_12_23_0005_email_queue';
