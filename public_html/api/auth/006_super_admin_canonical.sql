-- Canonical Super Admin metadata for existing installations.
-- Requires the central administrator tables and admin_accounts table.
-- This does not create accounts or modify account-role assignments.

CREATE TABLE IF NOT EXISTS super_admin_bootstrap_lock (
  id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
  account_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY ux_super_admin_bootstrap_account (account_id),
  CONSTRAINT fk_super_admin_bootstrap_account
    FOREIGN KEY (account_id) REFERENCES admin_accounts(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

START TRANSACTION;

INSERT IGNORE INTO admin_roles (name, slug, description, is_system, is_active)
VALUES ('Super Admin', 'super_admin', 'Highest system authority', 1, 1);

INSERT IGNORE INTO admin_permissions (key_name, module_name, description)
VALUES
  ('manage_announcements', 'Website', 'Manage homepage announcements'),
  ('manage_hero_section', 'Website', 'Manage and publish the homepage Hero section'),
  ('manage_homepage_content', 'Website', 'Manage homepage and approved public website content');

INSERT IGNORE INTO super_admin_bootstrap_lock (id, account_id)
VALUES (1, NULL);

-- Establish the lock only when there is exactly one eligible Super Admin.
-- Conflicting assignments remain untouched and fail closed for manual review.
UPDATE super_admin_bootstrap_lock
SET account_id = (
  SELECT MIN(a.id)
  FROM admin_accounts a
  JOIN admin_account_roles ar
    ON ar.account_type = 'admin_account' AND ar.account_id = a.id
  JOIN admin_roles r ON r.id = ar.role_id
  WHERE r.slug = 'super_admin'
    AND r.is_active = 1
    AND a.is_active = 1
    AND a.approval_status = 'approved'
)
WHERE id = 1
  AND account_id IS NULL
  AND (
    SELECT COUNT(DISTINCT a.id)
    FROM admin_accounts a
    JOIN admin_account_roles ar
      ON ar.account_type = 'admin_account' AND ar.account_id = a.id
    JOIN admin_roles r ON r.id = ar.role_id
    WHERE r.slug = 'super_admin'
      AND r.is_active = 1
      AND a.is_active = 1
      AND a.approval_status = 'approved'
  ) = 1;

-- Homepage administration is exclusive to the canonical Super Admin.
DELETE rp
FROM admin_role_permissions rp
JOIN admin_roles r ON r.id = rp.role_id
JOIN admin_permissions p ON p.id = rp.permission_id
WHERE r.slug <> 'super_admin'
  AND p.key_name IN ('manage_announcements', 'manage_hero_section', 'manage_homepage_content');

INSERT IGNORE INTO admin_role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM admin_roles r
JOIN admin_permissions p
  ON p.key_name IN ('manage_announcements', 'manage_hero_section', 'manage_homepage_content')
WHERE r.slug = 'super_admin';

COMMIT;
