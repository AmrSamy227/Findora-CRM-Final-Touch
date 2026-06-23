-- Add cover image to units table if not exists
ALTER TABLE `units` ADD COLUMN IF NOT EXISTS `cover_image_path` VARCHAR(500) NULL AFTER `floor`;

-- Add cover image to employees table if not exists
ALTER TABLE `employees` ADD COLUMN IF NOT EXISTS `cover_image_path` VARCHAR(500) NULL AFTER `avatar_path`;

-- Ensure clients table has avatar column
ALTER TABLE `clients` ADD COLUMN IF NOT EXISTS `avatar_path` VARCHAR(500) NULL;

-- Add timestamps to clients table
ALTER TABLE `clients` ADD COLUMN IF NOT EXISTS `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE `clients` ADD COLUMN IF NOT EXISTS `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;
