DROP TABLE `passkey_credentials`;

DELETE FROM `schema_migrations`
WHERE `version` = '2026_12_27_0007_restore_passkey_credentials';
