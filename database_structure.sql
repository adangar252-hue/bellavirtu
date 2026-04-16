-- Database Structure for Password Reset System
-- Run this in your MySQL database

-- Add password reset columns to users table (if not exists)
ALTER TABLE users 
ADD COLUMN IF NOT EXISTS reset_token VARCHAR(255) NULL,
ADD COLUMN IF NOT EXISTS reset_token_expires DATETIME NULL,
ADD COLUMN IF NOT EXISTS reset_requested_at DATETIME NULL;

-- Add password reset columns to admins table (if not exists)
ALTER TABLE admins 
ADD COLUMN IF NOT EXISTS reset_token VARCHAR(255) NULL,
ADD COLUMN IF NOT EXISTS reset_token_expires DATETIME NULL,
ADD COLUMN IF NOT EXISTS reset_requested_at DATETIME NULL;

-- Create indexes for better performance
CREATE INDEX IF NOT EXISTS idx_users_reset_token ON users(reset_token);
CREATE INDEX IF NOT EXISTS idx_users_reset_expires ON users(reset_token_expires);
CREATE INDEX IF NOT EXISTS idx_admins_reset_token ON admins(reset_token);
CREATE INDEX IF NOT EXISTS idx_admins_reset_expires ON admins(reset_token_expires);

-- Sample data for testing (optional)
-- INSERT INTO users (fullname, email, password_hash, is_active) 
-- VALUES ('Test User', 'test@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1);
