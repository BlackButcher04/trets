-- ============================================================================
--  TRETS - Ticket Reporting Tracking System
--  Database schema, constraints, views and seed data
-- ----------------------------------------------------------------------------
--  DBMS      : MariaDB 11.4 (InnoDB, utf8mb4 / utf8mb4_unicode_ci)
--  Tested on : MariaDB 11.4.13 - imports clean, re-runs clean, all 15 tables
--              and 2 views created, constraint tests pass
--  Database  : trets
--  Schema    : v001 (see database/sql/changes/ for the change history)
--  Source    : TRETS-NEW-ERD-UML-Page-2.jpg (15 entities, notes v3)
--              Use Case Spec (rev. 27 Nov 2026, TRETS_01 ... TRETS_13)
--  Run with  : mariadb -u root -p < trets.sql
--              (or HeidiSQL / phpMyAdmin: open this file and execute all)
-- ----------------------------------------------------------------------------
--  !! DESTRUCTIVE !!  This script DROPS the 15 TRETS tables (and its 2 views)
--  before recreating them. It never drops the database itself and never
--  touches any other schema. Safe on a fresh server / dev machine; do not run
--  it against a database that already holds data you need.
-- ----------------------------------------------------------------------------
--  Entity order below is dependency order: the script can be executed in one
--  pass with foreign-key checks enabled.
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `trets`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE `trets`;

SET NAMES utf8mb4;

SET FOREIGN_KEY_CHECKS = 0;

DROP VIEW IF EXISTS `v_action_log_feed`;
DROP VIEW IF EXISTS `v_ticket_overview`;

DROP TABLE IF EXISTS `action_log`;
DROP TABLE IF EXISTS `ticket_attachment`;
DROP TABLE IF EXISTS `ticket`;
DROP TABLE IF EXISTS `configuration`;
DROP TABLE IF EXISTS `system_issue_type`;
DROP TABLE IF EXISTS `issue_type`;
DROP TABLE IF EXISTS `priority_sla`;
DROP TABLE IF EXISTS `system_register`;
DROP TABLE IF EXISTS `system_deployment`;
DROP TABLE IF EXISTS `system`;
DROP TABLE IF EXISTS `production_server`;
DROP TABLE IF EXISTS `technician`;
DROP TABLE IF EXISTS `admin`;
DROP TABLE IF EXISTS `normal_user`;
DROP TABLE IF EXISTS `user`;

SET FOREIGN_KEY_CHECKS = 1;


-- ============================================================================
--  1. IDENTITY
-- ============================================================================

-- ----------------------------------------------------------------------------
--  user - single identity table for all three roles (TRETS_01, TRETS_03)
--  Passwords are stored as bcrypt hashes in password_hash (never plaintext).
-- ----------------------------------------------------------------------------
CREATE TABLE `user` (
  `user_id`               INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `name`                  VARCHAR(100)    NOT NULL,
  `username`              VARCHAR(50)     NOT NULL,
  `password_hash`         VARCHAR(255)    NOT NULL,
  `must_change_password`  TINYINT(1)      NOT NULL DEFAULT 0,
  `email`                 VARCHAR(150)    NOT NULL,
  `phone`                 VARCHAR(12)     NULL DEFAULT NULL,
  `role`                  ENUM('USER','TECHNICIAN','ADMIN') NOT NULL DEFAULT 'USER',
  `account_status`        ENUM('ACTIVE','INACTIVE','LOCKED') NOT NULL DEFAULT 'ACTIVE',
  `failed_login_attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `lockout_until`         DATETIME        NULL DEFAULT NULL,
  `created_at`            DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uq_user_username` (`username`),
  UNIQUE KEY `uq_user_email` (`email`),
  KEY `idx_user_role` (`role`),
  KEY `idx_user_account_status` (`account_status`),
  CONSTRAINT `chk_user_phone`
    CHECK (`phone` IS NULL OR `phone` REGEXP '^[0-9]{9,12}$')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='All accounts; role decides the subtype table (TRETS_01/03)';


-- ----------------------------------------------------------------------------
--  normal_user - the customer role that raises tickets (TRETS_02)
-- ----------------------------------------------------------------------------
CREATE TABLE `normal_user` (
  `user_id`          INT UNSIGNED NOT NULL,
  `company_or_dept`  VARCHAR(100) NULL DEFAULT NULL,
  PRIMARY KEY (`user_id`),
  CONSTRAINT `fk_normal_user_user`
    FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='USER-role profile (is-a user)';


-- ----------------------------------------------------------------------------
--  admin - helpdesk administrator (TRETS_06 ... TRETS_11)
-- ----------------------------------------------------------------------------
CREATE TABLE `admin` (
  `user_id`      INT UNSIGNED NOT NULL,
  `admin_level`  VARCHAR(50)  NOT NULL DEFAULT 'ADMIN',
  PRIMARY KEY (`user_id`),
  CONSTRAINT `fk_admin_user`
    FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='ADMIN-role profile (is-a user)';


-- ----------------------------------------------------------------------------
--  technician - resolves tickets and receives alerts (TRETS_04/07/12)
-- ----------------------------------------------------------------------------
CREATE TABLE `technician` (
  `user_id`             INT UNSIGNED NOT NULL,
  `specialization`      VARCHAR(100) NULL DEFAULT NULL,
  `team`                VARCHAR(100) NULL DEFAULT NULL,
  `telegram_chat_id`    VARCHAR(64)  NULL DEFAULT NULL,
  `allowed_notify`      TINYINT(1)   NOT NULL DEFAULT 0,
  `availability_status` ENUM('AVAILABLE','BUSY','ON_LEAVE') NOT NULL DEFAULT 'AVAILABLE',
  `managed_by_admin_id` INT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`user_id`),
  KEY `idx_technician_managed_by` (`managed_by_admin_id`),
  KEY `idx_technician_allowed_notify` (`allowed_notify`),
  CONSTRAINT `fk_technician_user`
    FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_technician_admin`
    FOREIGN KEY (`managed_by_admin_id`) REFERENCES `admin` (`user_id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='TECHNICIAN-role profile; allowed_notify drives TRETS_12 alerts';


-- ============================================================================
--  2. ASSETS: SERVERS, SYSTEMS, DEPLOYMENTS
-- ============================================================================

-- ----------------------------------------------------------------------------
--  production_server - hardware / VM inventory (TRETS_09, form F-02)
-- ----------------------------------------------------------------------------
CREATE TABLE `production_server` (
  `server_id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `hostname`               VARCHAR(100) NOT NULL,
  `server_ip`              VARCHAR(15)  NOT NULL,
  `server_os`              VARCHAR(100) NOT NULL,
  `environment`            ENUM('PRODUCTION','STAGING','DEVELOPMENT','TESTING')
                           NOT NULL DEFAULT 'PRODUCTION',
  `server_status`          ENUM('ACTIVE','MAINTENANCE','INACTIVE','DECOMMISSIONED')
                           NOT NULL DEFAULT 'ACTIVE',
  `server_model`           VARCHAR(100) NULL DEFAULT NULL,
  `server_cpu`             VARCHAR(100) NULL DEFAULT NULL,
  `server_cpu_status`      VARCHAR(50)  NULL DEFAULT NULL,
  `server_memory`          VARCHAR(50)  NULL DEFAULT NULL,
  `server_memory_status`   VARCHAR(50)  NULL DEFAULT NULL,
  `server_storage`         VARCHAR(50)  NULL DEFAULT NULL,
  `server_storage_status`  VARCHAR(50)  NULL DEFAULT NULL,
  `server_uptime`          VARCHAR(50)  NULL DEFAULT NULL,
  `server_network_interface` VARCHAR(50) NULL DEFAULT NULL,
  `server_remote_id`       VARCHAR(100) NULL DEFAULT NULL,
  `server_remote_vault_ref` VARCHAR(255) NULL DEFAULT NULL,
  PRIMARY KEY (`server_id`),
  UNIQUE KEY `uq_server_hostname` (`hostname`),
  UNIQUE KEY `uq_server_ip` (`server_ip`),
  KEY `idx_server_environment` (`environment`),
  KEY `idx_server_status` (`server_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Hosts one or more systems (TRETS_09)';


-- ----------------------------------------------------------------------------
--  system - the purchased systems the helpdesk supports (TRETS_08, form F-01)
-- ----------------------------------------------------------------------------
CREATE TABLE `system` (
  `system_id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `system_name`        VARCHAR(100) NOT NULL,
  `system_description` VARCHAR(500) NULL DEFAULT NULL,
  `owner_department`   VARCHAR(100) NULL DEFAULT NULL,
  `system_github_link` VARCHAR(255) NULL DEFAULT NULL,
  `system_status`      ENUM('ACTIVE','INACTIVE','MAINTENANCE')
                       NOT NULL DEFAULT 'ACTIVE',
  PRIMARY KEY (`system_id`),
  UNIQUE KEY `uq_system_name` (`system_name`),
  KEY `idx_system_status` (`system_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Supported systems offered in the Create Ticket form';


-- ----------------------------------------------------------------------------
--  system_deployment - which system runs on which server (form F-03)
--  ERD note 1: composite UQ(system_id, server_id).
-- ----------------------------------------------------------------------------
CREATE TABLE `system_deployment` (
  `deployment_id`      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `system_id`          INT UNSIGNED NOT NULL,
  `server_id`          INT UNSIGNED NOT NULL,
  `deploy_type`        VARCHAR(50)  NULL DEFAULT NULL,
  `deploy_date`        DATE         NULL DEFAULT NULL,
  `system_service_port` SMALLINT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`deployment_id`),
  UNIQUE KEY `uq_deployment_system_server` (`system_id`, `server_id`),
  KEY `idx_deployment_server` (`server_id`),
  CONSTRAINT `fk_deployment_system`
    FOREIGN KEY (`system_id`) REFERENCES `system` (`system_id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_deployment_server`
    FOREIGN KEY (`server_id`) REFERENCES `production_server` (`server_id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `chk_deployment_port`
    CHECK (`system_service_port` IS NULL
           OR `system_service_port` BETWEEN 1 AND 65535)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='System <-> server deployment map (M:N resolved)';


-- ============================================================================
--  3. TICKET CLASSIFICATION
-- ============================================================================

-- ----------------------------------------------------------------------------
--  priority_sla - priority levels and their SLA window (TRETS_10)
--  Stored as ENUM so the ordering is fixed; sla_hours is provisional per ERD.
-- ----------------------------------------------------------------------------
CREATE TABLE `priority_sla` (
  `priority_id`   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `priority_name` ENUM('LOW','MEDIUM','HIGH','CRITICAL') NOT NULL,
  `sla_hours`     SMALLINT UNSIGNED NOT NULL,
  PRIMARY KEY (`priority_id`),
  UNIQUE KEY `uq_priority_name` (`priority_name`),
  CONSTRAINT `chk_priority_sla_hours`
    CHECK (`sla_hours` BETWEEN 1 AND 240)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='SLA per priority; 1-240 h enforced (TRETS_10 rule)';


-- ----------------------------------------------------------------------------
--  issue_type - the catalogue of problem categories (TRETS_10, form F-04)
--  Maximum of 20 rows is an application rule, not a DB constraint.
-- ----------------------------------------------------------------------------
CREATE TABLE `issue_type` (
  `issue_id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `issue_name`        VARCHAR(100) NOT NULL,
  `issue_description` VARCHAR(255) NULL DEFAULT NULL,
  `priority_id`       INT UNSIGNED NOT NULL,
  PRIMARY KEY (`issue_id`),
  UNIQUE KEY `uq_issue_name` (`issue_name`),
  KEY `idx_issue_priority` (`priority_id`),
  CONSTRAINT `fk_issue_priority`
    FOREIGN KEY (`priority_id`) REFERENCES `priority_sla` (`priority_id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Ticket categories, each bound to a default priority';


-- ----------------------------------------------------------------------------
--  system_issue_type - which issue types are enabled per system
--  ERD note 3: composite PK; shared catalogue across systems.
-- ----------------------------------------------------------------------------
CREATE TABLE `system_issue_type` (
  `system_id` INT UNSIGNED NOT NULL,
  `issue_id`  INT UNSIGNED NOT NULL,
  `is_active` TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (`system_id`, `issue_id`),
  KEY `idx_sit_issue` (`issue_id`),
  CONSTRAINT `fk_sit_system`
    FOREIGN KEY (`system_id`) REFERENCES `system` (`system_id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_sit_issue`
    FOREIGN KEY (`issue_id`) REFERENCES `issue_type` (`issue_id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Valid issue types per system (TRETS_02 issue-type dropdown)';


-- ============================================================================
--  4. REGISTRATION (which customer may report on which system)
-- ============================================================================

-- ----------------------------------------------------------------------------
--  system_register - a normal_user's entitlement to a system (form F-08)
--  ERD note 1: composite UQ(user_id, system_id).
--  The two extra UNIQUE keys exist so that `ticket` can enforce ERD note 2
--  with composite foreign keys (ticket.system_id / created_by_user_id must
--  match the registration row it points at).
-- ----------------------------------------------------------------------------
CREATE TABLE `system_register` (
  `register_id`     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`         INT UNSIGNED NOT NULL,
  `system_id`       INT UNSIGNED NOT NULL,
  `register_status` ENUM('PENDING','ACTIVE','REVOKED') NOT NULL DEFAULT 'ACTIVE',
  `registered_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`register_id`),
  UNIQUE KEY `uq_register_user_system` (`user_id`, `system_id`),
  UNIQUE KEY `uq_register_id_system` (`register_id`, `system_id`),
  UNIQUE KEY `uq_register_id_user` (`register_id`, `user_id`),
  KEY `idx_register_system` (`system_id`),
  CONSTRAINT `fk_register_user`
    FOREIGN KEY (`user_id`) REFERENCES `normal_user` (`user_id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_register_system`
    FOREIGN KEY (`system_id`) REFERENCES `system` (`system_id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Customer <-> system entitlement; parent of ticket.register_id';


-- ============================================================================
--  5. CONFIGURATION
-- ============================================================================

-- ----------------------------------------------------------------------------
--  configuration - key/value settings edited in TRETS_10
--  config_type tells the UI how to render and validate the value.
-- ----------------------------------------------------------------------------
CREATE TABLE `configuration` (
  `config_id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `config_key`          VARCHAR(100) NOT NULL,
  `config_type`         ENUM('TEXT','NUMBER','BOOLEAN','JSON','EMAIL','URL')
                        NOT NULL DEFAULT 'TEXT',
  `config_value`        TEXT         NULL DEFAULT NULL,
  `updated_by_admin_id` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at`          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
                        ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`config_id`),
  UNIQUE KEY `uq_config_key` (`config_key`),
  KEY `idx_config_updated_by` (`updated_by_admin_id`),
  CONSTRAINT `fk_config_admin`
    FOREIGN KEY (`updated_by_admin_id`) REFERENCES `admin` (`user_id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Typed key/value settings (TRETS_10, form F-07)';


-- ============================================================================
--  6. TICKETS
-- ============================================================================

-- ----------------------------------------------------------------------------
--  ticket - the core transaction (TRETS_02/04/05)
--  ticket_id is a business key in the form TRT-YYYYMMDD-XXXX (TRETS_02 rule).
--
--  ERD note 2 (registration consistency) is enforced declaratively:
--    (register_id, system_id)        must match system_register
--    (register_id, created_by_user_id) must match the same registration row
--  so a ticket can never name a system, or a creator, that the registration
--  row does not authorise.
-- ----------------------------------------------------------------------------
CREATE TABLE `ticket` (
  `ticket_id`          VARCHAR(20)  NOT NULL,
  `register_id`        INT UNSIGNED NOT NULL,
  `created_by_user_id` INT UNSIGNED NOT NULL,
  `system_id`          INT UNSIGNED NOT NULL,
  `issue_id`           INT UNSIGNED NOT NULL,
  `assigned_tech_id`   INT UNSIGNED NULL DEFAULT NULL,
  `ticket_title`       VARCHAR(150) NOT NULL,
  `description`        TEXT         NOT NULL,
  `ticket_status`      ENUM('OPEN','IN_PROGRESS','RESOLVED','CLOSED')
                       NOT NULL DEFAULT 'OPEN',
  `resolved_notes`     VARCHAR(2000) NULL DEFAULT NULL,
  `ticket_create_date` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ticket_resolve_date` DATETIME    NULL DEFAULT NULL,
  `ticket_close_date`  DATETIME     NULL DEFAULT NULL,
  PRIMARY KEY (`ticket_id`),
  KEY `idx_ticket_register_system` (`register_id`, `system_id`),
  KEY `idx_ticket_register_user` (`register_id`, `created_by_user_id`),
  KEY `idx_ticket_creator` (`created_by_user_id`, `ticket_create_date`),
  KEY `idx_ticket_system` (`system_id`),
  KEY `idx_ticket_issue` (`issue_id`),
  KEY `idx_ticket_tech` (`assigned_tech_id`),
  KEY `idx_ticket_status_date` (`ticket_status`, `ticket_create_date`),
  KEY `idx_ticket_create_date` (`ticket_create_date`),
  CONSTRAINT `fk_ticket_register_system`
    FOREIGN KEY (`register_id`, `system_id`)
    REFERENCES `system_register` (`register_id`, `system_id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_ticket_register_user`
    FOREIGN KEY (`register_id`, `created_by_user_id`)
    REFERENCES `system_register` (`register_id`, `user_id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_ticket_system`
    FOREIGN KEY (`system_id`) REFERENCES `system` (`system_id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_ticket_issue`
    FOREIGN KEY (`issue_id`) REFERENCES `issue_type` (`issue_id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_ticket_technician`
    FOREIGN KEY (`assigned_tech_id`) REFERENCES `technician` (`user_id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_ticket_id_format`
    CHECK (`ticket_id` REGEXP '^TRT-[0-9]{8}-[0-9]{4}$'),
  CONSTRAINT `chk_ticket_resolution`
    CHECK (`ticket_status` NOT IN ('RESOLVED','CLOSED')
           OR (`resolved_notes` IS NOT NULL
               AND `ticket_resolve_date` IS NOT NULL)),
  CONSTRAINT `chk_ticket_close_date`
    CHECK (`ticket_close_date` IS NULL OR `ticket_resolve_date` IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Tickets; status lifecycle OPEN -> IN_PROGRESS -> RESOLVED -> CLOSED';


-- ----------------------------------------------------------------------------
--  ticket_attachment - supporting files (TRETS_02/04)
--  DB enforces the 10 MB per-file ceiling and the permitted formats.
--  No attachment-count cap: the spec (rev. 27 Nov 2026) and ERD notes v3
--  both removed the former 5-file limit, so none is imposed here.
-- ----------------------------------------------------------------------------
CREATE TABLE `ticket_attachment` (
  `attachment_id`        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ticket_id`            VARCHAR(20)  NOT NULL,
  `uploaded_by_user_id`  INT UNSIGNED NOT NULL,
  `file_name`            VARCHAR(255) NOT NULL,
  `file_path`            VARCHAR(500) NOT NULL,
  `file_type`            ENUM('PDF','DOCX','XLSX','JPG','PNG') NOT NULL,
  `file_size_bytes`      INT UNSIGNED NOT NULL,
  `upload_stage`         ENUM('CREATION','RESOLUTION') NOT NULL DEFAULT 'CREATION',
  `uploaded_at`          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`attachment_id`),
  KEY `idx_attachment_ticket` (`ticket_id`),
  KEY `idx_attachment_uploader` (`uploaded_by_user_id`),
  CONSTRAINT `fk_attachment_ticket`
    FOREIGN KEY (`ticket_id`) REFERENCES `ticket` (`ticket_id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_attachment_user`
    FOREIGN KEY (`uploaded_by_user_id`) REFERENCES `user` (`user_id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_attachment_size`
    CHECK (`file_size_bytes` BETWEEN 1 AND 10485760)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Ticket evidence; 10 MB/file limit (TRETS_02 constraint)';


-- ============================================================================
--  7. AUDIT
-- ============================================================================

-- ----------------------------------------------------------------------------
--  action_log - append-only audit trail (TRETS_11)
--  user_id is nullable: failed logins and system jobs have no authenticated user.
--  The 12-month retention rule is a scheduled job, not a FK.
-- ----------------------------------------------------------------------------
CREATE TABLE `action_log` (
  `log_id`             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`            INT UNSIGNED NULL DEFAULT NULL,
  `user_role_snapshot` VARCHAR(30)  NOT NULL DEFAULT 'SYSTEM',
  `action_type`        VARCHAR(50)  NOT NULL,
  `module`             VARCHAR(50)  NOT NULL,
  `description`        TEXT         NULL DEFAULT NULL,
  `created_at`         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`log_id`),
  KEY `idx_log_user` (`user_id`),
  KEY `idx_log_created_at` (`created_at`),
  KEY `idx_log_action_type` (`action_type`),
  KEY `idx_log_module` (`module`),
  CONSTRAINT `fk_log_user`
    FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Read-only audit trail (TRETS_11)';


-- ============================================================================
--  8. READ VIEWS (list / record screens)
-- ============================================================================

-- Flattened ticket row for U-03 / U-04 / T-01 / A-07 lists.
CREATE OR REPLACE VIEW `v_ticket_overview` AS
SELECT
  t.`ticket_id`,
  t.`ticket_title`,
  t.`ticket_status`,
  t.`ticket_create_date`,
  t.`ticket_resolve_date`,
  t.`ticket_close_date`,
  t.`system_id`,
  s.`system_name`,
  t.`issue_id`,
  it.`issue_name`,
  p.`priority_name`,
  p.`sla_hours`,
  t.`created_by_user_id`,
  cu.`name`  AS `created_by_name`,
  cu.`email` AS `created_by_email`,
  t.`assigned_tech_id`,
  tu.`name`  AS `assigned_tech_name`,
  t.`register_id`,
  sr.`register_status`,
  (SELECT COUNT(*) FROM `ticket_attachment` ta
    WHERE ta.`ticket_id` = t.`ticket_id`) AS `attachment_count`
FROM `ticket` t
JOIN `system` s           ON s.`system_id`   = t.`system_id`
JOIN `issue_type` it      ON it.`issue_id`   = t.`issue_id`
JOIN `priority_sla` p     ON p.`priority_id` = it.`priority_id`
JOIN `user` cu            ON cu.`user_id`    = t.`created_by_user_id`
LEFT JOIN `user` tu       ON tu.`user_id`    = t.`assigned_tech_id`
JOIN `system_register` sr ON sr.`register_id` = t.`register_id`;

-- Audit trail with the current display name of the actor.
CREATE OR REPLACE VIEW `v_action_log_feed` AS
SELECT
  al.`log_id`,
  al.`created_at`,
  al.`user_id`,
  COALESCE(u.`name`, 'System') AS `user_name`,
  al.`user_role_snapshot`,
  al.`action_type`,
  al.`module`,
  al.`description`
FROM `action_log` al
LEFT JOIN `user` u ON u.`user_id` = al.`user_id`;


-- ============================================================================
--  9. REFERENCE DATA
-- ============================================================================

START TRANSACTION;

-- SLA policy defaults (hours). Admin may change within 1-240 (TRETS_10).
INSERT INTO `priority_sla` (`priority_id`, `priority_name`, `sla_hours`) VALUES
  (1, 'CRITICAL', 1),
  (2, 'HIGH',     4),
  (3, 'MEDIUM',  12),
  (4, 'LOW',     24);

-- Issue-type catalogue (max 20 by rule).
INSERT INTO `issue_type` (`issue_id`, `issue_name`, `issue_description`, `priority_id`) VALUES
  (1, 'System Error / Bug',        'Unexpected error, crash or HTTP 5xx while using the system.', 2),
  (2, 'Performance Degradation',   'The system or a page is noticeably slow or unresponsive.',      3),
  (3, 'Access & Login Problem',    'Cannot sign in, account locked, or password reset fails.',      2),
  (4, 'Data Inconsistency',        'Displayed or stored data does not match the expected value.',   2),
  (5, 'Feature Request',           'Request for a new capability or an enhancement.',               4);

-- Settings consumed by TRETS_10, TRETS_12 and TRETS_13.
INSERT INTO `configuration` (`config_id`, `config_key`, `config_type`, `config_value`) VALUES
  (1,  'ticket.id_prefix',              'TEXT',    'TRT'),
  (2,  'ticket.auto_close_days',        'NUMBER',  '7'),
  (3,  'ticket.attachment_max_mb',      'NUMBER',  '10'),
  (4,  'login.max_failed_attempts',     'NUMBER',  '5'),
  (5,  'login.lockout_minutes',         'NUMBER',  '60'),
  (6,  'notification.telegram.enabled', 'BOOLEAN', '0'),
  (7,  'notification.telegram.bot_token', 'TEXT',  NULL),
  (8,  'notification.telegram.default_chat_id', 'TEXT', NULL),
  (9,  'notification.mail.enabled',     'BOOLEAN', '1'),
  (10, 'mail.host',                     'TEXT',    'smtp.trets.local'),
  (11, 'mail.port',                     'NUMBER',  '587'),
  (12, 'mail.from_address',             'EMAIL',   'no-reply@trets.local'),
  (13, 'action_log.retention_months',   'NUMBER',  '12');

COMMIT;


-- ============================================================================
--  10. DEMO DATA
--      All demo accounts share the password:  Password123!
--      Delete this whole section for a reference-only database.
-- ============================================================================

START TRANSACTION;

-- --- accounts ---------------------------------------------------------------
INSERT INTO `user`
  (`user_id`, `name`, `username`, `password_hash`, `email`, `phone`, `role`, `account_status`)
VALUES
  (1, 'Nur Aisyah Rahman',  'admin',        '$2y$12$nwp5qu/XbjdMOEinNqpT6uVxT4BlLp2UX1XeSa1a/xoxOvK0slGQW', 'admin@trets.local',        '0123456789', 'ADMIN',      'ACTIVE'),
  (2, 'Muhammad Haziq',     'tech.haziq',   '$2y$12$5QHbBhzOGUi7AEZi8Z1h7e4ZfLR.FTjhge4lMzP8fmuECjdKxoOgS', 'haziq@trets.local',        '0112345678', 'TECHNICIAN', 'ACTIVE'),
  (3, 'Siti Nurhaliza',     'tech.siti',    '$2y$12$IieWyT9TOHGtFTGkd0/jquXxooU3vaOw9pbEKxws8sPdkViu/pi1y', 'siti@trets.local',         '0129876543', 'TECHNICIAN', 'ACTIVE'),
  (4, 'Ahmad Firdaus',      'user.ahmad',   '$2y$12$05Jzx3aPOAM7DVfe.9vgk.3BedLelhpSTxe5CcYbiKbDKgzMXArzW', 'ahmad@trets.local',        '0138765432', 'USER',       'ACTIVE'),
  (5, 'Tan Wei Ling',       'user.weiling', '$2y$12$jWwQ5kToCqZqivkhNy9eaOPNpHmbEiTJTjR4q.sYH5mHeqTYUWV4C', 'weiling@trets.local',      '0197654321', 'USER',       'ACTIVE');

INSERT INTO `admin` (`user_id`, `admin_level`) VALUES
  (1, 'SUPER_ADMIN');

INSERT INTO `technician`
  (`user_id`, `specialization`, `team`, `telegram_chat_id`, `allowed_notify`, `availability_status`, `managed_by_admin_id`)
VALUES
  (2, 'Network & Infrastructure', 'Infrastructure', '123456789', 1, 'AVAILABLE', 1),
  (3, 'Application Support',      'Core Applications', '987654321', 1, 'BUSY',    1);

INSERT INTO `normal_user` (`user_id`, `company_or_dept`) VALUES
  (4, 'Finance Department'),
  (5, 'Student Affairs Department');

-- --- servers and systems ----------------------------------------------------
INSERT INTO `production_server`
  (`server_id`, `hostname`, `server_ip`, `server_os`, `environment`, `server_status`,
   `server_model`, `server_cpu`, `server_cpu_status`, `server_memory`, `server_memory_status`,
   `server_storage`, `server_storage_status`, `server_uptime`,
   `server_network_interface`, `server_remote_id`, `server_remote_vault_ref`)
VALUES
  (1, 'srv-app-01', '10.10.0.11', 'Ubuntu Server 24.04 LTS', 'PRODUCTION', 'ACTIVE',
   'Dell PowerEdge R750', 'Intel Xeon Silver 4314 (16C/32T)', 'HEALTHY',
   '64 GB DDR4 ECC', 'HEALTHY', '2 TB NVMe RAID-1', 'HEALTHY', '126 days',
   'eth0 (bond0)', 'SRV-APP-01', 'vault://trets/servers/app-01'),
  (2, 'srv-db-01', '10.10.0.12', 'Ubuntu Server 24.04 LTS', 'PRODUCTION', 'ACTIVE',
   'Dell PowerEdge R750', 'Intel Xeon Silver 4314 (16C/32T)', 'HEALTHY',
   '128 GB DDR4 ECC', 'HEALTHY', '4 TB NVMe RAID-10', 'HEALTHY', '126 days',
   'eth0 (bond0)', 'SRV-DB-01', 'vault://trets/servers/db-01');

INSERT INTO `system`
  (`system_id`, `system_name`, `system_description`, `owner_department`, `system_github_link`, `system_status`)
VALUES
  (1, 'HR Management System', 'Employee records, leave application and payroll self-service.',
      'Human Resources', 'https://github.com/trets-demo/hris', 'ACTIVE'),
  (2, 'Finance & Billing System', 'Invoicing, payment reconciliation and financial reporting.',
      'Finance', 'https://github.com/trets-demo/finance', 'ACTIVE'),
  (3, 'Student Information System', 'Admission, course registration and examination results.',
      'Academic Affairs', 'https://github.com/trets-demo/sis', 'MAINTENANCE');

INSERT INTO `system_deployment`
  (`deployment_id`, `system_id`, `server_id`, `deploy_type`, `deploy_date`, `system_service_port`)
VALUES
  (1, 1, 1, 'Blue-Green', '2026-01-15', 8080),
  (2, 2, 1, 'Blue-Green', '2026-01-15', 8081),
  (3, 3, 1, 'Rolling',    '2026-02-01', 8082),
  (4, 2, 2, 'Primary',    '2026-01-15', 3306);

-- --- entitlements -----------------------------------------------------------
INSERT INTO `system_register`
  (`register_id`, `user_id`, `system_id`, `register_status`, `registered_at`)
VALUES
  (1, 4, 1, 'ACTIVE',  '2026-01-20 09:15:00'),
  (2, 5, 2, 'ACTIVE',  '2026-02-03 10:40:00'),
  (3, 4, 3, 'ACTIVE',  '2026-03-01 08:00:00'),
  (4, 5, 1, 'REVOKED', '2025-12-01 09:00:00');

INSERT INTO `system_issue_type` (`system_id`, `issue_id`, `is_active`) VALUES
  (1, 1, 1), (1, 2, 1), (1, 3, 1), (1, 5, 1),
  (2, 1, 1), (2, 2, 1), (2, 4, 1),
  (3, 1, 1), (3, 3, 1), (3, 4, 1), (3, 5, 1);

-- --- tickets ----------------------------------------------------------------
INSERT INTO `ticket`
  (`ticket_id`, `register_id`, `created_by_user_id`, `system_id`, `issue_id`, `assigned_tech_id`,
   `ticket_title`, `description`, `ticket_status`, `resolved_notes`,
   `ticket_create_date`, `ticket_resolve_date`, `ticket_close_date`)
VALUES
  ('TRT-20261120-0001', 1, 4, 1, 1, 2,
   'Leave application page returns HTTP 500',
   'Opening the leave application page always returns HTTP 500. The error started after the maintenance window on 19 November and happens for every employee in the Finance Department.',
   'IN_PROGRESS', NULL,
   '2026-11-20 09:12:00', NULL, NULL),

  ('TRT-20261121-0001', 2, 5, 2, 4, 3,
   'Invoice total mismatch for November',
   'The November invoice shows a total of RM 12,480.00 while the payment summary shows RM 12,840.00. The line items add up to RM 12,840.00, so the printed total appears to be wrong.',
   'RESOLVED',
   'The invoice total was recalculated from the line items and the cached summary was refreshed. A rounding defect in the tax aggregation query was corrected.',
   '2026-11-21 11:05:00', '2026-11-22 16:40:00', NULL),

  ('TRT-20261124-0001', 3, 4, 3, 3, NULL,
   'Cannot log in to student portal after password reset',
   'After using the Forgot Password link, the temporary password is rejected with "Invalid username or password". The account is not locked and the email was received.',
   'OPEN', NULL,
   '2026-11-24 08:30:00', NULL, NULL),

  ('TRT-20261110-0001', 1, 4, 1, 2, 2,
   'Payroll page takes more than 30 seconds to load',
   'The payroll summary page needs more than 30 seconds to render for the whole department. Other pages of the HR system are responsive.',
   'CLOSED',
   'Added a composite index on the payroll period and department columns and removed an N+1 query in the summary service. Page now loads in under two seconds.',
   '2026-11-10 14:20:00', '2026-11-12 10:05:00', '2026-11-19 00:00:00');

-- --- attachments (metadata only; the files live in storage) -----------------
INSERT INTO `ticket_attachment`
  (`attachment_id`, `ticket_id`, `uploaded_by_user_id`, `file_name`, `file_path`,
   `file_type`, `file_size_bytes`, `upload_stage`, `uploaded_at`)
VALUES
  (1, 'TRT-20261120-0001', 4, 'leave-error-500.png',
      'attachments/TRT-20261120-0001/leave-error-500.png', 'PNG', 184320, 'CREATION', '2026-11-20 09:14:00'),
  (2, 'TRT-20261121-0001', 5, 'invoice-november.pdf',
      'attachments/TRT-20261121-0001/invoice-november.pdf', 'PDF', 524288, 'CREATION', '2026-11-21 11:07:00'),
  (3, 'TRT-20261121-0001', 3, 'resolution-notes.pdf',
      'attachments/TRT-20261121-0001/resolution-notes.pdf', 'PDF', 92160, 'RESOLUTION', '2026-11-22 16:38:00'),
  (4, 'TRT-20261110-0001', 4, 'payroll-timing.xlsx',
      'attachments/TRT-20261110-0001/payroll-timing.xlsx', 'XLSX', 48256, 'CREATION', '2026-11-10 14:25:00');

-- --- audit trail ------------------------------------------------------------
INSERT INTO `action_log`
  (`log_id`, `user_id`, `user_role_snapshot`, `action_type`, `module`, `description`, `created_at`)
VALUES
  (1,  4,    'USER',       'LOGIN',          'AUTH',          'User user.ahmad logged in successfully.', '2026-11-20 09:05:00'),
  (2,  4,    'USER',       'TICKET_CREATE',  'TICKET',        'Created ticket TRT-20261120-0001.', '2026-11-20 09:12:00'),
  (3,  2,    'TECHNICIAN', 'TICKET_ACCEPT',  'TICKET',        'Accepted ticket TRT-20261120-0001 and set status to IN_PROGRESS.', '2026-11-20 10:02:00'),
  (4,  5,    'USER',       'LOGIN',          'AUTH',          'User user.weiling logged in successfully.', '2026-11-21 10:50:00'),
  (5,  5,    'USER',       'TICKET_CREATE',  'TICKET',        'Created ticket TRT-20261121-0001.', '2026-11-21 11:05:00'),
  (6,  3,    'TECHNICIAN', 'TICKET_RESOLVE', 'TICKET',        'Resolved ticket TRT-20261121-0001.', '2026-11-22 16:40:00'),
  (7,  1,    'ADMIN',      'LOGIN',          'AUTH',          'User admin logged in successfully.', '2026-11-23 09:30:00'),
  (8,  1,    'ADMIN',      'CONFIG_UPDATE',  'CONFIGURATION', 'Updated mail.host, mail.port and notification.mail.enabled.', '2026-11-23 09:40:00'),
  (9,  4,    'USER',       'TICKET_CREATE',  'TICKET',        'Created ticket TRT-20261124-0001.', '2026-11-24 08:30:00'),
  (10, NULL, 'GUEST',      'LOGIN_FAILED',   'AUTH',          'Failed login for username "unknown.user".', '2026-11-25 22:14:00');

-- Show the configuration audit trail now that the admin exists.
UPDATE `configuration`
SET `updated_by_admin_id` = 1, `updated_at` = '2026-11-23 09:40:00'
WHERE `config_key` IN ('notification.mail.enabled', 'mail.host', 'mail.port');

COMMIT;


-- ============================================================================
--  DONE.  Quick sanity check (optional):
--    SELECT COUNT(*) FROM information_schema.tables
--     WHERE table_schema = 'trets' AND table_type = 'BASE TABLE';   -- 15
--    SELECT COUNT(*) FROM information_schema.views
--     WHERE table_schema = 'trets';                                 -- 2
--    SELECT * FROM v_ticket_overview ORDER BY ticket_create_date DESC;
-- ============================================================================
