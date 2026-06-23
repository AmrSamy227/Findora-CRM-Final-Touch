-- ============================================================
--  Migration: Add phone column to users table
--  Run this script if phone column doesn't exist
-- ============================================================

-- Add phone column to users table if it doesn't exist
ALTER TABLE `users`
ADD COLUMN `phone` VARCHAR(30) NULL AFTER `email`;

-- Verify the change
-- SELECT COLUMN_NAME, DATA_TYPE, IS_NULLABLE 
-- FROM INFORMATION_SCHEMA.COLUMNS 
-- WHERE TABLE_NAME = 'users' AND COLUMN_NAME = 'phone';
