-- Authentication fields for Employee table
-- Run this script in MySQL before testing the login and registration flow.

USE EmployeeManagementDB;

ALTER TABLE Employee
    ADD COLUMN password_hash VARCHAR(255) NULL AFTER Address,
    ADD COLUMN account_status VARCHAR(20) NOT NULL DEFAULT 'active' AFTER password_hash;

UPDATE Employee
SET password_hash = ''
WHERE password_hash IS NULL;

ALTER TABLE Employee
    MODIFY password_hash VARCHAR(255) NOT NULL;

-- Optional: if you want to keep a default active status for older rows, this is already handled by DEFAULT 'active'.
