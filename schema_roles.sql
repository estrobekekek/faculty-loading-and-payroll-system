-- Run in phpMyAdmin (database: faculty_loading_payroll) AFTER schema.sql and schema_update.sql.
-- Safe to run more than once (XAMPP's MariaDB supports IF NOT EXISTS here).
USE faculty_loading_payroll;

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS role ENUM('admin','payroll','faculty') NOT NULL DEFAULT 'admin' AFTER password,
    ADD COLUMN IF NOT EXISTS faculty_id INT NULL AFTER role;

-- Existing accounts keep full access (role = admin).
-- New payroll / faculty accounts are easiest to create from the admin dashboard > Accounts page.
