-- ============================================================================
--  CHANGE 002 - ticket.creator index
-- ----------------------------------------------------------------------------
--  Date        : 2026-11-27
--  Purpose     : U-04 "My tickets" and the U-01 dashboard count/filter by
--                created_by_user_id. The only existing index that contains the
--                column is (register_id, created_by_user_id), which cannot be
--                used without register_id.
--  Applies to  : schema v001
--  Result      : schema v002
--  Type        : index only, no table or data change
--  Idempotent  : yes (ADD INDEX IF NOT EXISTS)
-- ----------------------------------------------------------------------------
--  Run inside the `trets` database:
--      mariadb -u root -p trets < 002_2026-11-27_add_ticket_creator_index.sql
-- ----------------------------------------------------------------------------
--  ROLLBACK:
--      ALTER TABLE `ticket` DROP INDEX `idx_ticket_creator`;
-- ----------------------------------------------------------------------------
--  VERIFY:
--      SHOW INDEX FROM `ticket` WHERE Key_name = 'idx_ticket_creator';
-- ============================================================================

ALTER TABLE `ticket`
    ADD INDEX IF NOT EXISTS `idx_ticket_creator` (`created_by_user_id`, `ticket_create_date`);
