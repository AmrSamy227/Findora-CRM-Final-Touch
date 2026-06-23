-- ============================================================
--  MIGRATION: Add Companies & Multi-Tenant Support (SAFE CLEAN)
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

USE `findoraa_crm`;

-- ============================================================
--  TABLE: companies
-- ============================================================
CREATE TABLE IF NOT EXISTS `companies` (
    `id`                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`               VARCHAR(200) NOT NULL,
    `email`              VARCHAR(191) NOT NULL,
    `phone`              VARCHAR(30) NULL,
    `license_number`     VARCHAR(100) NULL,
    `tax_id`             VARCHAR(100) NULL,
    `logo_path`          VARCHAR(500) NULL,
    `is_active`          TINYINT(1) NOT NULL DEFAULT 1,
    `subscription_plan`  ENUM('free','pro','enterprise') NOT NULL DEFAULT 'free',
    `created_at`         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_companies_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  TABLE: company_profiles
-- ============================================================
CREATE TABLE IF NOT EXISTS `company_profiles` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `company_id` INT UNSIGNED NOT NULL,
    `industry` VARCHAR(100) NULL,
    `employees_count` INT NOT NULL DEFAULT 0,
    `established_year` INT NULL,
    `address` VARCHAR(500) NULL,
    `city` VARCHAR(100) NULL,
    `state_province` VARCHAR(100) NULL,
    `country` VARCHAR(100) NULL,
    `postal_code` VARCHAR(20) NULL,
    `description` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_profiles_company` (`company_id`),
    CONSTRAINT `fk_profile_company`
        FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  TABLE: payment_plans
-- ============================================================
CREATE TABLE IF NOT EXISTS `payment_plans` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `company_id` INT UNSIGNED NOT NULL,
    `plan_name` VARCHAR(100) NOT NULL,
    `plan_type` ENUM('free','monthly','yearly','custom') NOT NULL DEFAULT 'free',
    `price` DECIMAL(10,2) NOT NULL DEFAULT 0,
    `billing_cycle` ENUM('monthly','yearly','one-time') NOT NULL DEFAULT 'monthly',
    `max_users` INT NOT NULL DEFAULT 5,
    `max_projects` INT NOT NULL DEFAULT 10,
    `features` JSON NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `start_date` DATE NOT NULL,
    `renewal_date` DATE NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_plans_company` (`company_id`),
    CONSTRAINT `fk_plan_company`
        FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  SAFE ALTER: users.company_id
-- ============================================================

SET @col_exists := (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'findoraa_crm'
      AND TABLE_NAME = 'users'
      AND COLUMN_NAME = 'company_id'
);

SET @sql := IF(@col_exists = 0,
    'ALTER TABLE users ADD COLUMN company_id INT UNSIGNED NOT NULL DEFAULT 1 AFTER id',
    'SELECT "company_id already exists"'
);

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

CREATE INDEX IF NOT EXISTS idx_users_company ON users(company_id);

-- ============================================================
--  SAFE FOREIGN KEY: users.company_id
-- ============================================================

SET @fk_exists := (
    SELECT COUNT(*)
    FROM information_schema.TABLE_CONSTRAINTS
    WHERE TABLE_SCHEMA = 'findoraa_crm'
      AND TABLE_NAME = 'users'
      AND CONSTRAINT_NAME = 'fk_users_company'
);

SET @sql_fk := IF(@fk_exists = 0,
    'ALTER TABLE users ADD CONSTRAINT fk_users_company FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE',
    'SELECT "fk_users_company exists"'
);

PREPARE stmt2 FROM @sql_fk;
EXECUTE stmt2;
DEALLOCATE PREPARE stmt2;

-- ============================================================
--  SAFE ALTER: projects.company_id
-- ============================================================

SET @col_projects := (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'findoraa_crm'
      AND TABLE_NAME = 'projects'
      AND COLUMN_NAME = 'company_id'
);

SET @sql_projects := IF(@col_projects = 0,
    'ALTER TABLE projects ADD COLUMN company_id INT UNSIGNED NULL',
    'SELECT "company_id exists in projects"'
);

PREPARE stmt3 FROM @sql_projects;
EXECUTE stmt3;
DEALLOCATE PREPARE stmt3;

UPDATE projects SET company_id = 1 WHERE company_id IS NULL;

ALTER TABLE projects MODIFY company_id INT UNSIGNED NOT NULL;

CREATE INDEX IF NOT EXISTS idx_projects_company ON projects(company_id);

-- ============================================================
--  SEED: company
-- ============================================================
INSERT INTO companies (name, email, phone, subscription_plan, is_active, created_at)
VALUES ('Findoraa Real Estate', 'company@findoraa.com', '+1 234 567 8900', 'pro', 1, NOW())
ON DUPLICATE KEY UPDATE updated_at = NOW();

-- ============================================================
--  SEED: company profile
-- ============================================================
INSERT INTO company_profiles (company_id, industry, employees_count, established_year, address, city, country, description)
VALUES (1, 'Real Estate', 5, 2020, '123 Real Estate Street', 'Cairo', 'Egypt', 'Leading real estate solutions provider')
ON DUPLICATE KEY UPDATE updated_at = NOW();

-- ============================================================
--  SEED: payment plan
-- ============================================================
INSERT INTO payment_plans (
    company_id, plan_name, plan_type, price,
    billing_cycle, max_users, max_projects,
    features, is_active, start_date, renewal_date
)
VALUES (
    1,
    'Pro Plan',
    'monthly',
    299,
    'monthly',
    10,
    20,
    '["crm","reports","analytics","email_integration"]',
    1,
    '2024-01-01',
    '2024-05-01'
)
ON DUPLICATE KEY UPDATE updated_at = NOW();

-- ============================================================
--  SEED: users
-- ============================================================
INSERT INTO users (company_id, name, email, password_hash, role, is_active, created_at)
VALUES
(1, 'Ahmed Ali', 'ahmed@findoraa.com', '$2y$10$dummy_hash_admin', 'admin', 1, NOW()),
(1, 'Fatima Hassan', 'fatima@findoraa.com', '$2y$10$dummy_hash_hr', 'hr', 1, NOW()),
(1, 'Mohamed Karim', 'mohamed@findoraa.com', '$2y$10$dummy_hash_agent1', 'agent', 1, NOW()),
(1, 'Layla Noor', 'layla@findoraa.com', '$2y$10$dummy_hash_agent2', 'agent', 1, NOW()),
(1, 'Khaled Omar', 'khaled@findoraa.com', '$2y$10$dummy_hash_agent3', 'agent', 1, NOW())
ON DUPLICATE KEY UPDATE updated_at = NOW();

-- ============================================================
--  FINAL
-- ============================================================
SET FOREIGN_KEY_CHECKS = 1;