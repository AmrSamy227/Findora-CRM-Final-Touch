-- ============================================================
--  Migration: 005_user_profiles
--  Add user profiles table and password reset tokens
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================
--  TABLE: user_profiles  ← Extended profile data for HR/Agent users
-- ============================================================
CREATE TABLE IF NOT EXISTS `user_profiles` (
    `id`                INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `user_id`           INT UNSIGNED    NOT NULL,
    `company_id`        INT UNSIGNED    NOT NULL,
    `phone`             VARCHAR(30)     NULL,
    `address`           VARCHAR(500)    NULL,
    `city`              VARCHAR(100)    NULL,
    `country`           VARCHAR(100)    NULL,
    `bio`               TEXT            NULL,
    `agent_type`        ENUM('junior','senior') NULL COMMENT 'Only for agent role',
    `commission_rate`   DECIMAL(5,2)    NOT NULL DEFAULT 2.50,
    `department`        VARCHAR(100)    NULL,
    `hire_date`         DATE            NULL,
    `emergency_contact` VARCHAR(200)    NULL,
    `emergency_phone`   VARCHAR(30)     NULL,
    `created_at`        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP
                                        ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_user_profile` (`user_id`),
    INDEX `idx_profiles_company` (`company_id`),
    CONSTRAINT `fk_user_profiles_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_user_profiles_company` FOREIGN KEY (`company_id`)
        REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  TABLE: password_reset_tokens  ← For password reset via email/phone
-- ============================================================
CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`      INT UNSIGNED NOT NULL,
    `token`        VARCHAR(255) NOT NULL COMMENT 'Hashed token',
    `code`         VARCHAR(10)  NULL COMMENT 'SMS/OTP code for phone reset',
    `method`       ENUM('email','phone') NOT NULL DEFAULT 'email',
    `expires_at`   DATETIME     NOT NULL,
    `used_at`      DATETIME     NULL,
    `created_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_reset_token` (`token`),
    INDEX `idx_reset_user` (`user_id`, `used_at`),
    CONSTRAINT `fk_reset_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add phone column to users table if not exists
ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `phone` VARCHAR(30) NULL AFTER `email`;

SET FOREIGN_KEY_CHECKS = 1;
