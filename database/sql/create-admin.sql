-- Create one full-access BANTEAYCHMAR administrator.
-- For an existing admin, use php artisan admin:password you@example.com instead.
-- In your project terminal, run the command below and enter the new password twice.
-- php artisan admin:hash
-- In phpMyAdmin, edit the two empty values below before running this script.
-- Paste the bcrypt hash only. Keep the actual password out of SQL.

USE `pizza_myo`;
SET @admin_email = '';
SET @admin_hash = '';

-- A duplicate email raises a unique-key error and leaves the existing account unchanged.
INSERT INTO `users` (`name`, `email`, `password`, `is_admin`, `created_at`, `updated_at`)
SELECT 'Admin', TRIM(@admin_email), @admin_hash, 1, NOW(), NOW()
FROM DUAL
WHERE CHAR_LENGTH(TRIM(@admin_email)) BETWEEN 3 AND 255
  AND TRIM(@admin_email) REGEXP '^[^@[:space:]]+@[^@[:space:]]+[.][^@[:space:]]+$'
  AND CHAR_LENGTH(@admin_hash) = 60
  AND @admin_hash REGEXP '^[$]2y[$][0-9]{2}[$][./A-Za-z0-9]{53}$';

SELECT ROW_COUNT() AS admins_created;
SET @admin_hash = NULL;
