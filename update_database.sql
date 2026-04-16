-- Add OTP fields to users table for password reset functionality
ALTER TABLE `users` 
ADD COLUMN `reset_otp` VARCHAR(6) DEFAULT NULL,
ADD COLUMN `reset_otp_expires` DATETIME DEFAULT NULL,
ADD COLUMN `reset_token` VARCHAR(255) DEFAULT NULL,
ADD COLUMN `reset_token_expires` DATETIME DEFAULT NULL;

-- Add OTP fields to admins table for admin password reset functionality  
ALTER TABLE `admins`
ADD COLUMN `reset_otp` VARCHAR(6) DEFAULT NULL,
ADD COLUMN `reset_otp_expires` DATETIME DEFAULT NULL,
ADD COLUMN `reset_token` VARCHAR(255) DEFAULT NULL,
ADD COLUMN `reset_token_expires` DATETIME DEFAULT NULL;
