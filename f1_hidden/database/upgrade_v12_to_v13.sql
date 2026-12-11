-- Upgrade existing db_f1 data from v12. Run ONCE after backing up the database.
-- Existing display_name values stay unchanged; users can fill their structured names
-- from Profile. Never run install_complete.sql on an existing installation.
ALTER TABLE users
    ADD COLUMN first_name VARCHAR(80) NULL AFTER email,
    ADD COLUMN middle_name VARCHAR(40) NULL AFTER first_name,
    ADD COLUMN last_name VARCHAR(80) NULL AFTER middle_name;