-- ============================================================
--  MIGRATION: SaaS Structure Fix
--  Adds critical columns to companies table for SaaS profile
--  Adds user_profiles table for auto-profile creation
--  Adds activity_logs table for audit trail
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;

-- ── ADD COLUMNS TO companies TABLE ─────────────────────
ALTER TABLE companies 
ADD COLUMN IF NOT EXISTS `address` VARCHAR(500) NULL COMMENT 'Company physical address',
ADD COLUMN IF NOT EXISTS `logo` VARCHAR(500) NULL COMMENT 'Company logo URL',
ADD COLUMN IF NOT EXISTS `subscription_plan` ENUM('free','pro','enterprise') NOT NULL DEFAULT 'free' COMMENT 'Current subscription plan',
ADD COLUMN IF NOT EXISTS `subscription_status` ENUM('active','suspended','expired') NOT NULL DEFAULT 'active' COMMENT 'Subscription status',
ADD COLUMN IF NOT EXISTS `subscription_start` DATE NULL COMMENT 'Subscription start date',
ADD COLUMN IF NOT EXISTS `subscription_end` DATE NULL COMMENT 'Subscription end date',
ADD COLUMN IF NOT EXISTS `settings` JSON NULL COMMENT 'JSON settings object',
ADD COLUMN IF NOT EXISTS `billing_email` VARCHAR(191) NULL COMMENT 'Billing contact email';

-- ── ADD COLUMNS TO users TABLE ───────────────────────────
ALTER TABLE users
ADD COLUMN IF NOT EXISTS `phone` VARCHAR(30) NULL COMMENT 'User phone number',
ADD COLUMN IF NOT EXISTS `agent_type` ENUM('junior','senior') NULL COMMENT 'Agent classification (only for agents)',
ADD COLUMN IF NOT EXISTS `status` ENUM('active','inactive') NOT NULL DEFAULT 'active' COMMENT 'User status',
ADD COLUMN IF NOT EXISTS `created_by` INT UNSIGNED NULL COMMENT 'Admin/HR who created this user',
ADD CONSTRAINT `fk_users_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

-- ── CREATE user_profiles TABLE ──────────────────────────
CREATE TABLE IF NOT EXISTS `user_profiles` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL UNIQUE COMMENT '1:1 relationship with users',
    `company_id` INT UNSIGNED NOT NULL COMMENT 'FK → companies.id',
    `role` VARCHAR(50) NULL COMMENT 'Role (auto-populated from users)',
    `phone` VARCHAR(30) NULL,
    `bio` TEXT NULL,
    `address` VARCHAR(500) NULL,
    `city` VARCHAR(100) NULL,
    `country` VARCHAR(100) NULL,
    `agent_type` ENUM('junior','senior') NULL COMMENT 'Only for agents',
    `department` VARCHAR(100) NULL,
    `emergency_contact` VARCHAR(150) NULL,
    `emergency_phone` VARCHAR(30) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    CONSTRAINT `fk_user_profiles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_user_profiles_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── CREATE activity_logs TABLE (AUDIT TRAIL) ───────────
CREATE TABLE IF NOT EXISTS `activity_logs` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `company_id` INT UNSIGNED NOT NULL COMMENT 'FK → companies.id',
    `user_id` INT UNSIGNED NULL COMMENT 'User who performed action (nullable for system)',
    `action` VARCHAR(100) NOT NULL COMMENT 'e.g. user_created, login, profile_updated',
    `description` TEXT NULL,
    `ip_address` VARCHAR(45) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_activity_company_date` (`company_id`, `created_at`),
    INDEX `idx_activity_user_date` (`user_id`, `created_at`),
    CONSTRAINT `fk_activity_logs_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_activity_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── CREATE password_reset_tokens TABLE ──────────────────
CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `token_hash` VARCHAR(255) NOT NULL UNIQUE COMMENT 'SHA-256 hash',
    `expires_at` DATETIME NOT NULL,
    `used_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    CONSTRAINT `fk_reset_tokens_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── CREATE email_logs TABLE (AUDIT FOR NOTIFICATIONS) ───
CREATE TABLE IF NOT EXISTS `email_logs` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `company_id` INT UNSIGNED NOT NULL,
    `recipient_email` VARCHAR(191) NOT NULL,
    `subject` VARCHAR(255) NOT NULL,
    `status` ENUM('pending','sent','failed') NOT NULL DEFAULT 'pending',
    `error_message` TEXT NULL,
    `sent_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_email_logs_company` (`company_id`),
    CONSTRAINT `fk_email_logs_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
