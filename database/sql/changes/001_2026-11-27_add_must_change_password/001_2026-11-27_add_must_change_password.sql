-- ============================================================================
--  CHANGE 001 - user.must_change_password
-- ----------------------------------------------------------------------------
--  Date        : 2026-11-27
--  Purpose     : TRETS_01 A-1 issues a temporary password by email and requires
--                the account to replace it after the first sign-in. The user
--                table had no flag to remember that state.
--  Applies to  : schema v000 (the initial trets.sql)
--  Result      : schema v001
--  Type        : additive, no data rewrite (existing rows get 0)
--  Idempotent  : yes (ADD COLUMN IF NOT EXISTS)
-- ----------------------------------------------------------------------------
--  Run inside the `trets` database:
--      mariadb -u root -p trets < 001_2026-11-27_add_must_change_password.sql
--  For a non-production database, replace `trets` with its name.
-- ----------------------------------------------------------------------------
--  ROLLBACK (only if the column must be removed again):
--      ALTER TABLE `user` DROP COLUMN `must_change_password`;
--  Dropping the column discards whether each account still owes a password
--  change; the passwords themselves are unaffected.
-- ----------------------------------------------------------------------------
--  VERIFY:
--      SHOW COLUMNS FROM `user` LIKE 'must_change_password';
--      SELECT COUNT(*) FROM `user` WHERE `must_change_password` = 1;
-- ============================================================================

ALTER TABLE `user`
    ADD COLUMN IF NOT EXISTS `must_change_password` TINYINT(1) NOT NULL DEFAULT 0
    AFTER `password_hash`;
