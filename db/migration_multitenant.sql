-- ============================================================
--  Multi-Tenant SaaS Migration for Findoraa CRM
--  Add company-based isolation to all tables
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================
--  NEW TABLE: companies
-- ============================================================
CREATE TABLE IF NOT EXISTS `companies` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`       VARCHAR(200) NOT NULL,
    `email`      VARCHAR(191) NOT NULL UNIQUE,
    `phone`      VARCHAR(30)  NULL,
    `is_active`  TINYINT(1)   NOT NULL DEFAULT 1,
    `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_companies_email` (`email`),
    INDEX `idx_companies_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  NEW TABLE: subscription_plans
-- ============================================================
CREATE TABLE IF NOT EXISTS `subscription_plans` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`        VARCHAR(100) NOT NULL UNIQUE,
    `price`       DECIMAL(10,2) NOT NULL,
    `max_users`   INT UNSIGNED NOT NULL DEFAULT 5,
    `max_projects` INT UNSIGNED NOT NULL DEFAULT 10,
    `description` TEXT NULL,
    `is_active`   TINYINT(1) NOT NULL DEFAULT 1,
    `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_plans_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  NEW TABLE: subscriptions
-- ============================================================
CREATE TABLE IF NOT EXISTS `subscriptions` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `company_id` INT UNSIGNED NOT NULL,
    `plan_id`    INT UNSIGNED NOT NULL,
    `start_date` DATE NOT NULL,
    `end_date`   DATE NOT NULL,
    `status`     ENUM('active','expired','pending','cancelled') NOT NULL DEFAULT 'active',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_subscriptions_company` (`company_id`),
    INDEX `idx_subscriptions_status` (`status`),
    CONSTRAINT `fk_subscriptions_company` FOREIGN KEY (`company_id`)
        REFERENCES `companies` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_subscriptions_plan` FOREIGN KEY (`plan_id`)
        REFERENCES `subscription_plans` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  NEW TABLE: payments (FAKE)
-- ============================================================
CREATE TABLE IF NOT EXISTS `payments` (
    `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `company_id`        INT UNSIGNED NOT NULL,
    `subscription_id`   INT UNSIGNED NULL,
    `amount`            DECIMAL(10,2) NOT NULL,
    `status`            ENUM('pending','paid','failed') NOT NULL DEFAULT 'pending',
    `payment_method`    VARCHAR(50) NOT NULL COMMENT 'fake_card, fake_bank, etc.',
    `transaction_ref`   VARCHAR(100) NOT NULL UNIQUE,
    `created_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_payments_company` (`company_id`),
    INDEX `idx_payments_status` (`status`),
    CONSTRAINT `fk_payments_company` FOREIGN KEY (`company_id`)
        REFERENCES `companies` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_payments_subscription` FOREIGN KEY (`subscription_id`)
        REFERENCES `subscriptions` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  ALTER TABLE: users — Add company_id
-- ============================================================
ALTER TABLE `users` ADD COLUMN `company_id` INT UNSIGNED NULL DEFAULT NULL AFTER `role`;
ALTER TABLE `users` ADD INDEX `idx_users_company` (`company_id`);
ALTER TABLE `users` ADD CONSTRAINT `fk_users_company` FOREIGN KEY (`company_id`)
    REFERENCES `companies` (`id`) ON DELETE CASCADE;

-- ============================================================
--  ALTER TABLE: projects — Add company_id
-- ============================================================
ALTER TABLE `projects` ADD COLUMN `company_id` INT UNSIGNED NULL DEFAULT NULL AFTER `id`;
ALTER TABLE `projects` ADD INDEX `idx_projects_company` (`company_id`);
ALTER TABLE `projects` ADD CONSTRAINT `fk_projects_company` FOREIGN KEY (`company_id`)
    REFERENCES `companies` (`id`) ON DELETE CASCADE;

-- ============================================================
--  ALTER TABLE: units — Add company_id
-- ============================================================
ALTER TABLE `units` ADD COLUMN `company_id` INT UNSIGNED NULL DEFAULT NULL AFTER `id`;
ALTER TABLE `units` ADD INDEX `idx_units_company` (`company_id`);
ALTER TABLE `units` ADD CONSTRAINT `fk_units_company` FOREIGN KEY (`company_id`)
    REFERENCES `companies` (`id`) ON DELETE CASCADE;

-- Add description column if it doesn't exist (for compatibility)
ALTER TABLE `units` ADD COLUMN `description` TEXT NULL AFTER `delivery_date`;

-- ============================================================
--  ALTER TABLE: clients — Add company_id
-- ============================================================
ALTER TABLE `clients` ADD COLUMN `company_id` INT UNSIGNED NULL DEFAULT NULL AFTER `id`;
ALTER TABLE `clients` ADD INDEX `idx_clients_company` (`company_id`);
ALTER TABLE `clients` ADD CONSTRAINT `fk_clients_company` FOREIGN KEY (`company_id`)
    REFERENCES `companies` (`id`) ON DELETE CASCADE;

-- ============================================================
--  ALTER TABLE: customers — Add company_id
-- ============================================================
ALTER TABLE `customers` ADD COLUMN `company_id` INT UNSIGNED NULL DEFAULT NULL AFTER `id`;
ALTER TABLE `customers` ADD INDEX `idx_customers_company` (`company_id`);
ALTER TABLE `customers` ADD CONSTRAINT `fk_customers_company` FOREIGN KEY (`company_id`)
    REFERENCES `companies` (`id`) ON DELETE CASCADE;

-- ============================================================
--  ALTER TABLE: employees — Add company_id
-- ============================================================
ALTER TABLE `employees` ADD COLUMN `company_id` INT UNSIGNED NULL DEFAULT NULL AFTER `id`;
ALTER TABLE `employees` ADD INDEX `idx_employees_company` (`company_id`);
ALTER TABLE `employees` ADD CONSTRAINT `fk_employees_company` FOREIGN KEY (`company_id`)
    REFERENCES `companies` (`id`) ON DELETE CASCADE;

-- ============================================================
--  ALTER TABLE: deals — Add company_id
-- ============================================================
ALTER TABLE `deals` ADD COLUMN `company_id` INT UNSIGNED NULL DEFAULT NULL AFTER `id`;
ALTER TABLE `deals` ADD INDEX `idx_deals_company` (`company_id`);
ALTER TABLE `deals` ADD CONSTRAINT `fk_deals_company` FOREIGN KEY (`company_id`)
    REFERENCES `companies` (`id`) ON DELETE CASCADE;

-- ============================================================
--  ALTER TABLE: notifications — Add company_id
-- ============================================================
ALTER TABLE `notifications` ADD COLUMN `company_id` INT UNSIGNED NULL DEFAULT NULL AFTER `id`;
ALTER TABLE `notifications` ADD INDEX `idx_notifications_company` (`company_id`);
ALTER TABLE `notifications` ADD CONSTRAINT `fk_notifications_company` FOREIGN KEY (`company_id`)
    REFERENCES `companies` (`id`) ON DELETE CASCADE;

-- ============================================================
--  ALTER TABLE: calendar_events — Add company_id
-- ============================================================
ALTER TABLE `calendar_events` ADD COLUMN `company_id` INT UNSIGNED NULL DEFAULT NULL AFTER `id`;
ALTER TABLE `calendar_events` ADD INDEX `idx_events_company` (`company_id`);
ALTER TABLE `calendar_events` ADD CONSTRAINT `fk_events_company` FOREIGN KEY (`company_id`)
    REFERENCES `companies` (`id`) ON DELETE CASCADE;

-- ============================================================
--  ALTER TABLE: unit_images — Add company_id and is_main
-- ============================================================
ALTER TABLE `unit_images` ADD COLUMN `company_id` INT UNSIGNED NULL DEFAULT NULL AFTER `id`;
ALTER TABLE `unit_images` ADD COLUMN `is_main` TINYINT(1) NOT NULL DEFAULT 0 AFTER `sort_order`;
ALTER TABLE `unit_images` ADD INDEX `idx_unit_images_company` (`company_id`);
ALTER TABLE `unit_images` ADD CONSTRAINT `fk_unit_images_company` FOREIGN KEY (`company_id`)
    REFERENCES `companies` (`id`) ON DELETE CASCADE;

-- ============================================================
--  SEED: Default subscription plans
-- ============================================================
INSERT INTO `subscription_plans` (`name`, `price`, `max_users`, `max_projects`, `description`)
VALUES
    ('Basic', 29.99, 3, 5, 'Perfect for small teams'),
    ('Pro', 79.99, 10, 25, 'For growing businesses'),
    ('Enterprise', 199.99, 50, 100, 'Full-featured for large organizations');

SET FOREIGN_KEY_CHECKS = 1;
