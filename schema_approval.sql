-- Run in phpMyAdmin (database: faculty_loading_payroll) AFTER schema_roles.sql.
-- Existing accounts stay approved (default 1). Sign-ups for Payroll admin / Admin are saved with approved = 0
-- and cannot sign in until an admin approves them on the Accounts page.
USE faculty_loading_payroll;

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS approved TINYINT(1) NOT NULL DEFAULT 1 AFTER faculty_id;
