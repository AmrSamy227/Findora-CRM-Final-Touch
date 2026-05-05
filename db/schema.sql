-- ============================================================
--  Findoraa CRM — Full Database Schema
--  Engine: InnoDB | Charset: utf8mb4 | Collation: utf8mb4_unicode_ci
--  MySQL 8.0+
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

-- ── Database ─────────────────────────────────────────────────
CREATE DATABASE IF NOT EXISTS `findoraa_crm`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `findoraa_crm`;

-- ============================================================
--  TABLE: companies  ← Multi-Tenant Root
-- ============================================================
CREATE TABLE IF NOT EXISTS `companies` (
    `id`                 INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `name`               VARCHAR(200)    NOT NULL,
    `email`              VARCHAR(191)    NOT NULL,
    `phone`              VARCHAR(30)     NULL,
    `website`            VARCHAR(255)    NULL,
    `license_number`     VARCHAR(100)    NULL,
    `tax_id`             VARCHAR(100)    NULL,
    `logo_path`          VARCHAR(500)    NULL,
    `is_active`          TINYINT(1)      NOT NULL DEFAULT 1,
    `subscription_plan`  ENUM('free','pro','enterprise') NOT NULL DEFAULT 'free',
    `created_at`         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP
                                         ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_companies_email` (`email`),
    INDEX `idx_companies_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  TABLE: company_profiles
-- ============================================================
CREATE TABLE IF NOT EXISTS `company_profiles` (
    `id`               INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `company_id`       INT UNSIGNED    NOT NULL,
    `industry`         VARCHAR(100)    NULL COMMENT 'e.g., Real Estate, Construction',
    `employees_count`  INT             NOT NULL DEFAULT 0,
    `established_year` INT             NULL,
    `address`          VARCHAR(500)    NULL,
    `city`             VARCHAR(100)    NULL,
    `state_province`   VARCHAR(100)    NULL,
    `country`          VARCHAR(100)    NULL,
    `postal_code`      VARCHAR(20)     NULL,
    `description`      TEXT            NULL,
    `created_at`       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP
                                       ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_profiles_company` (`company_id`),
    CONSTRAINT `fk_profile_company` FOREIGN KEY (`company_id`)
        REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  TABLE: payment_plans
-- ============================================================
CREATE TABLE IF NOT EXISTS `payment_plans` (
    `id`              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `company_id`      INT UNSIGNED    NOT NULL,
    `plan_name`       VARCHAR(100)    NOT NULL COMMENT 'e.g., Standard, Premium',
    `plan_type`       ENUM('free','monthly','yearly','custom') NOT NULL DEFAULT 'free',
    `price`           DECIMAL(10,2)   NOT NULL DEFAULT 0,
    `billing_cycle`   ENUM('monthly','yearly','one-time') NOT NULL DEFAULT 'monthly',
    `max_users`       INT             NOT NULL DEFAULT 5,
    `max_projects`    INT             NOT NULL DEFAULT 10,
    `features`        JSON            NULL COMMENT 'Features array like ["crm", "reports", "analytics"]',
    `is_active`       TINYINT(1)      NOT NULL DEFAULT 1,
    `start_date`      DATE            NOT NULL,
    `renewal_date`    DATE            NULL,
    `created_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP
                                      ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_plans_company` (`company_id`),
    CONSTRAINT `fk_plan_company` FOREIGN KEY (`company_id`)
        REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  TABLE: users  ← CRITICAL: role ENUM includes 'hr' (3 roles), now with company_id
-- ============================================================
CREATE TABLE IF NOT EXISTS `users` (
    `id`            INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `company_id`    INT UNSIGNED    NOT NULL COMMENT 'FK → companies.id',
    `name`          VARCHAR(100)    NOT NULL,
    `email`         VARCHAR(191)    NOT NULL,
    `phone`         VARCHAR(30)     NULL,
    `password_hash` VARCHAR(255)    NOT NULL COMMENT 'bcrypt via password_hash()',
    `role`          ENUM('admin','hr','agent') NOT NULL DEFAULT 'agent',
    `avatar_path`   VARCHAR(500)    NULL,
    `is_active`     TINYINT(1)      NOT NULL DEFAULT 1,
    `last_login_at` DATETIME        NULL,
    `created_at`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP
                                    ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_email` (`email`),
    INDEX `idx_users_company` (`company_id`),
    INDEX `idx_users_role` (`role`),
    CONSTRAINT `fk_users_company` FOREIGN KEY (`company_id`)
        REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  TABLE: remember_tokens  — Persistent login (Remember Me)
-- ============================================================
CREATE TABLE IF NOT EXISTS `remember_tokens` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED NOT NULL,
    `token_hash` VARCHAR(255) NOT NULL COMMENT 'SHA-256 of the cookie value',
    `expires_at` DATETIME     NOT NULL COMMENT '30 days from creation',
    `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_remember_token` (`token_hash`),
    CONSTRAINT `fk_rt_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  TABLE: login_attempts  — Rate limiting (max 5 / IP / 15 min)
-- ============================================================
CREATE TABLE IF NOT EXISTS `login_attempts` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `ip_address`   VARCHAR(45)  NOT NULL,
    `email`        VARCHAR(191) NOT NULL,
    `success`      TINYINT(1)   NOT NULL DEFAULT 0,
    `attempted_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_login_attempts_ip` (`ip_address`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  TABLE: projects
-- ============================================================
CREATE TABLE IF NOT EXISTS `projects` (
    `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`             VARCHAR(200) NOT NULL,
    `location`         VARCHAR(300) NOT NULL,
    `description`      TEXT         NULL,
    `cover_image_path` VARCHAR(500) NULL,
    `created_by`       INT UNSIGNED NOT NULL COMMENT 'FK → users.id (admin)',
    `deleted_at`       DATETIME     NULL COMMENT 'Soft delete',
    `created_at`       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
                                    ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_projects_created` (`created_by`, `deleted_at`),
    CONSTRAINT `fk_projects_user` FOREIGN KEY (`created_by`)
        REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  TABLE: employees  ← Managed by Admin + HR
-- ============================================================
CREATE TABLE IF NOT EXISTS `employees` (
    `id`              INT UNSIGNED   NOT NULL AUTO_INCREMENT,
    `user_id`         INT UNSIGNED   NULL COMMENT 'Linked user account (optional)',
    `name`            VARCHAR(150)   NOT NULL,
    `email`           VARCHAR(191)   NOT NULL,
    `phone`           VARCHAR(30)    NULL,
    `role_title`      VARCHAR(100)   NULL COMMENT 'e.g. Senior Sales Agent',
    `commission_rate` DECIMAL(5,2)   NOT NULL DEFAULT 2.50,
    `avatar_path`     VARCHAR(500)   NULL,
    `status`          ENUM('active','inactive') NOT NULL DEFAULT 'active',
    `deleted_at`      DATETIME       NULL,
    `created_at`      DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`      DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP
                                     ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_employees_email`   (`email`),
    UNIQUE KEY `uq_employees_user_id` (`user_id`),
    CONSTRAINT `fk_employees_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  TABLE: units
-- ============================================================
CREATE TABLE IF NOT EXISTS `units` (
    `id`                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `project_id`         INT UNSIGNED NOT NULL,
    `name`               VARCHAR(200) NOT NULL COMMENT 'e.g. Creek Apt 101',
    `type`               ENUM('apartment','villa','studio','penthouse','office','shop') NOT NULL,
    `price`              DECIMAL(15,2) NOT NULL,
    `area_sqm`           DECIMAL(8,2)  NOT NULL,
    `rooms`              TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `bathrooms`          TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `floor`              TINYINT       NULL,
    `status`             ENUM('available','pending','sold') NOT NULL DEFAULT 'available',
    `payment_plan`       VARCHAR(100)  NULL,
    `delivery_date`      VARCHAR(50)   NULL,
    `description`        TEXT          NULL,
    `assigned_agent_id`  INT UNSIGNED  NULL COMMENT 'FK → employees.id',
    `deleted_at`         DATETIME      NULL,
    `created_at`         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
                                       ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_units_project_status`  (`project_id`, `status`),
    INDEX `idx_units_agent`           (`assigned_agent_id`),
    CONSTRAINT `fk_units_project` FOREIGN KEY (`project_id`)
        REFERENCES `projects` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_units_agent` FOREIGN KEY (`assigned_agent_id`)
        REFERENCES `employees` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  TABLE: unit_images
-- ============================================================
CREATE TABLE IF NOT EXISTS `unit_images` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `company_id`  INT UNSIGNED NULL COMMENT 'Multi-tenant isolation',
    `unit_id`     INT UNSIGNED NOT NULL,
    `image_path`  VARCHAR(500) NOT NULL,
    `sort_order`  TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `is_main`     TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Primary image for unit',
    `uploaded_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_unit_images_unit` (`unit_id`),
    INDEX `idx_unit_images_company` (`company_id`),
    CONSTRAINT `fk_unit_images_unit` FOREIGN KEY (`unit_id`)
        REFERENCES `units` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_unit_images_company` FOREIGN KEY (`company_id`)
        REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  TABLE: clients
-- ============================================================
CREATE TABLE IF NOT EXISTS `clients` (
    `id`                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`               VARCHAR(150) NOT NULL,
    `email`              VARCHAR(191) NULL,
    `phone`              VARCHAR(30)  NOT NULL,
    `address`            VARCHAR(400) NULL,
    `notes`              TEXT         NULL,
    `assigned_agent_id`  INT UNSIGNED NULL,
    `deleted_at`         DATETIME     NULL,
    `created_at`         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
                                      ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_clients_agent` (`assigned_agent_id`),
    CONSTRAINT `fk_clients_agent` FOREIGN KEY (`assigned_agent_id`)
        REFERENCES `employees` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  TABLE: client_documents
-- ============================================================
CREATE TABLE IF NOT EXISTS `client_documents` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `client_id`     INT UNSIGNED NOT NULL,
    `file_path`     VARCHAR(500) NOT NULL,
    `file_type`     VARCHAR(50)  NOT NULL COMMENT 'MIME from mime_content_type()',
    `original_name` VARCHAR(255) NOT NULL,
    `uploaded_by`   INT UNSIGNED NOT NULL,
    `uploaded_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    CONSTRAINT `fk_docs_client` FOREIGN KEY (`client_id`)
        REFERENCES `clients` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_docs_user` FOREIGN KEY (`uploaded_by`)
        REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  TABLE: customers
-- ============================================================
CREATE TABLE IF NOT EXISTS `customers` (
    `id`                 INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `name`               VARCHAR(150)  NOT NULL,
    `email`              VARCHAR(191)  NULL,
    `phone`              VARCHAR(30)   NOT NULL,
    `budget_min`         DECIMAL(15,2) NULL,
    `budget_max`         DECIMAL(15,2) NULL,
    `preferred_location` VARCHAR(200)  NULL,
    `preferred_type`     VARCHAR(100)  NULL,
    `notes`              TEXT          NULL,
    `assigned_agent_id`  INT UNSIGNED  NULL,
    `deleted_at`         DATETIME      NULL,
    `created_at`         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
                                       ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_customers_agent` (`assigned_agent_id`),
    CONSTRAINT `fk_customers_agent` FOREIGN KEY (`assigned_agent_id`)
        REFERENCES `employees` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  TABLE: deals
-- ============================================================
CREATE TABLE IF NOT EXISTS `deals` (
    `id`                INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `unit_id`           INT UNSIGNED  NOT NULL,
    `client_id`         INT UNSIGNED  NULL,
    `customer_id`       INT UNSIGNED  NULL,
    `agent_id`          INT UNSIGNED  NOT NULL,
    `amount`            DECIMAL(15,2) NOT NULL,
    `commission_amount` DECIMAL(15,2) NOT NULL COMMENT 'Auto-computed: amount × rate/100',
    `notes`             TEXT          NULL,
    `deal_date`         DATE          NOT NULL,
    `status`            ENUM('active','cancelled') NOT NULL DEFAULT 'active',
    `deleted_at`        DATETIME      NULL,
    `created_at`        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_deals_agent_date` (`agent_id`, `deal_date`),
    INDEX `idx_deals_unit`       (`unit_id`),
    INDEX `idx_deals_client`     (`client_id`),
    CONSTRAINT `fk_deals_unit`     FOREIGN KEY (`unit_id`)     REFERENCES `units`     (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_deals_client`   FOREIGN KEY (`client_id`)   REFERENCES `clients`   (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_deals_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_deals_agent`    FOREIGN KEY (`agent_id`)    REFERENCES `employees` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  TABLE: notifications  ← Visible to Admin + HR only
-- ============================================================
CREATE TABLE IF NOT EXISTS `notifications` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`      INT UNSIGNED NOT NULL COMMENT 'Recipient (admin or hr)',
    `type`         ENUM('deal','unit','project','event','system') NOT NULL,
    `title`        VARCHAR(255) NOT NULL,
    `body`         TEXT         NOT NULL,
    `is_read`      TINYINT(1)   NOT NULL DEFAULT 0,
    `related_id`   INT UNSIGNED NULL,
    `related_type` VARCHAR(50)  NULL COMMENT 'e.g. deal, unit',
    `created_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_notifications_user_read` (`user_id`, `is_read`),
    CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  TABLE: calendar_events  ← All 3 roles
-- ============================================================
CREATE TABLE IF NOT EXISTS `calendar_events` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `created_by`  INT UNSIGNED NOT NULL COMMENT 'FK → users.id (any role)',
    `agent_id`    INT UNSIGNED NULL COMMENT 'FK → employees.id (optional)',
    `title`       VARCHAR(255) NOT NULL,
    `description` TEXT         NULL,
    `event_date`  DATE         NOT NULL,
    `event_time`  TIME         NULL,
    `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
                               ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_events_date_user` (`event_date`, `created_by`),
    CONSTRAINT `fk_events_user`  FOREIGN KEY (`created_by`) REFERENCES `users`     (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_events_agent` FOREIGN KEY (`agent_id`)   REFERENCES `employees` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
