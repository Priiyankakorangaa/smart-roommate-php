-- Run this ONCE on your laptop's phpMyAdmin (roommate_db) AND once on your online phpMyAdmin.
-- Select the database in the left sidebar, click the SQL tab, paste this, click Go.

ALTER TABLE expenses
  ADD COLUMN added_by INT NULL,
  ADD FOREIGN KEY (added_by) REFERENCES users(id) ON DELETE SET NULL;
