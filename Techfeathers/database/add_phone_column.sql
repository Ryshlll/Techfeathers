-- Add phone column to users table if it doesn't exist
ALTER TABLE users ADD COLUMN phone VARCHAR(20) AFTER name;
