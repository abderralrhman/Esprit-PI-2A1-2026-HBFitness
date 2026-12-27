-- ============================================================================
-- HB FITNESS — Additive Migration 0006: Remove Obsolete passkey_credentials Table
-- Safe removal of the unused WebAuthn/Passkey table after Passkey feature removal.
-- Refuses execution if passkey_credentials still contains any rows.
-- ============================================================================

DROP PROCEDURE IF EXISTS hb_mig_0006_drop_passkey_table;
DELIMITER //
CREATE PROCEDURE hb_mig_0006_drop_passkey_table()
BEGIN
    DECLARE v_table_exists INT DEFAULT 0;
    DECLARE v_row_count INT DEFAULT 0;

    SELECT COUNT(*) INTO v_table_exists
    FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'passkey_credentials';

    IF v_table_exists > 0 THEN
        SELECT COUNT(*) INTO v_row_count FROM passkey_credentials;
        IF v_row_count > 0 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Migration 0006 aborted: passkey_credentials is not empty.';
        END IF;
        DROP TABLE passkey_credentials;
    END IF;
END //
DELIMITER ;

CALL hb_mig_0006_drop_passkey_table();
DROP PROCEDURE IF EXISTS hb_mig_0006_drop_passkey_table;

INSERT IGNORE INTO schema_migrations (version)
VALUES ('2026_12_27_0006_drop_obsolete_passkey_table');
