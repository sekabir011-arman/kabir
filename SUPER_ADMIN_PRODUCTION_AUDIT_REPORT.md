# Super Admin Security Restructuring Audit

## 1. Completed source changes

### Repository-wide bug fixes

- Fixed canonical Super Admin role counting to require active, approved admin accounts.
- Replaced all remaining `requireAdmin()` aliases with the canonical Super Admin guard.
- Removed ordinary administrator creation controls from the frontend and backend.
- Replaced doctor-profile administration/link authorization with the canonical Super Admin guard.
- Replaced legacy classroom, patient, appointment, migration, navigation, and testimonial administration entry points with canonical Super Admin authorization.
- Converted live schema migration endpoints to no-op compatibility responses.
- Removed runtime `CREATE TABLE` and `ALTER TABLE` self-healing behavior from preferences and user schema helpers.

### SQL consolidation

- The only application SQL file remaining is [initial_schema.sql](/workspaces/kabir/database/initial_schema.sql).
- The canonical schema now defines 154 application tables, including demo markers, paid-video purchases/grants/progress, and public content/navigation tables.
- 49 duplicate, rollback, reconciliation, lifecycle, and historical SQL files were removed from `public_html/api` and `database`.
- Legacy migration runner endpoints now return canonical-schema compatibility responses instead of loading deleted SQL.
- Demo-only columns and tables were retained in `database/initial_schema.sql`; the standalone demo migration was removed.
- Production deployment should create or verify the database using `database/initial_schema.sql` once, not by running historical migration files.

The repository-wide implementation was expanded beyond the initial session repair:

- Administrator login now accepts only `super_admin` on `admin_content` sessions.
- Legacy `admin`, `system_admin`, `administrator`, `content_admin`, `appointment_admin`, `finance_admin`, and `medical_education_admin` administrator sessions are denied.
- Legacy staff/user login denies `admin`, `system_admin`, `administrator`, and `super_admin` roles.
- Added `requireSuperAdmin()` and applied it to:
  - all About, Homepage, Footer, gallery, video, announcement, and navigation mutations;
  - classroom save/edit/delete and classroom administration;
  - administrator account, role, permission, audit, migration, and staff-management APIs;
  - staff/doctor approval and role reassignment.
- Ordinary administrator role assignment and administrator access-request approval now return `409`; activation of ordinary administrator accounts is disabled.
- Migration SQL that granted homepage/announcement permissions to ordinary administrator roles was changed to grant only `super_admin`.

### Authentication and canonical identity

- Added `isCanonicalSuperAdmin()` in [middleware.php](/workspaces/kabir/public_html/api/auth/middleware.php).
- The canonical check now requires:
  - an `admin_content` session;
  - the `super_admin` role;
  - `super_admin_bootstrap_lock.account_id = admin_accounts.id`;
  - exactly one active, approved account carrying the active `super_admin` role.
- Updated [admin_login.php](/workspaces/kabir/public_html/api/auth/admin_login.php) to:
  - block login when the bootstrap lock does not identify the account;
  - block login when multiple active Super Admin accounts exist;
  - start the PHP session before calling `session_regenerate_id(true)`.
- Updated [admin_verify.php](/workspaces/kabir/public_html/api/auth/admin_verify.php) to reject a non-canonical or conflicting Super Admin session.
- Updated central permission checks so administrator accounts receive permissions only from canonical RBAC grants. Legacy administrator-role fallbacks no longer grant administrator sessions.

### Canonical account reconciliation

Added [006_super_admin_canonical.sql](/workspaces/kabir/public_html/api/auth/006_super_admin_canonical.sql). It is additive and does not delete account rows or arbitrary role assignments.

Added [super_admin_reconcile.php](/workspaces/kabir/scripts/super_admin_reconcile.php) with preview and apply modes. It:
- requires exactly one active Super Admin assignment;
- requires that assignment to match the bootstrap lock;
- stops with no changes on missing or conflicting lock state;
- previews ordinary administrator accounts and foreign-key dependencies;
- in apply mode revokes only administrator role assignments, deactivates affected administrator accounts, revokes administrator sessions, and preserves account/audit rows.
- does not modify doctor, consultant, assistant professor, nurse, accountant, student, patient, or clinical records.

### Font repair

The corrupt [PlusJakartaSans.woff2](/workspaces/kabir/public_html/assets/fonts/PlusJakartaSans.woff2) deployment asset was replaced with the verified backup binary:

- Valid backup SHA-256: `153fc85b70298beeb1d61a5f723331649e7f23bb77302a66e61cb3e2fbdb5e79`
- Deployed and duplicate-deployment assets now match the valid backup.
- Local HTTP verification: `200`, `Content-Type: font/woff2`, `27348` bytes.
- Local `file` verification reports WOFF2, TrueType, version 1.0.

The invalid original was a 49798-byte binary with a malformed WOFF2 header; it was not renamed or reused.

## 2. Root causes found

1. Super Admin login could call `session_regenerate_id(true)` without first ensuring PHP session startup.
2. The login and verification paths accepted a role label without proving it was the bootstrap-locked canonical account.
3. Permission fallback logic allowed legacy role-name mappings to grant access even when central RBAC did not grant the permission.
4. Ordinary administrator role assignment and status APIs existed, but database reconciliation was not protected by a single canonical lock.
5. Public content used `manage_homepage_content` permission checking; the migration now registers and grants it in the central permission registry, with Super Admin bypass based on lock identity.
6. The deployed Plus Jakarta Sans font was corrupt; a valid copy existed in `assets.backup.1784571807/fonts`.

## 3. Authentication bug report

### `/api/auth/admin_verify.php`

- Now verifies canonical Super Admin identity, active role count, and bootstrap lock.
- Ordinary content admins remain limited by existing endpoint policy.

### `/api/auth/verify.php`

- Remains a staff/doctor session endpoint and correctly rejects student sessions.
- Patient and admin session tokens are checked in separate session tables.

### `/api/auth/patients/verify.php`

- Patient verification remains separated from administrator sessions.
- A patient verification request should not revoke or mutate an administrator cookie.

### `/api/auth/patients/verify.php` and `/api/classroom/auth/verify.php`

- These endpoints continue to use their own session tables and must not be used as administrator session guards.

### `/api/content/about-admin.php`

- The endpoint already uses `publicContentAdmin() -> requirePermission('manage_homepage_content')`.
- It does not require a doctor/staff session.
- Canonical Super Admin access is now checked against the bootstrap lock and central RBAC.
- Save, reload, preview, publish, and version-history operations remain independent from the separate clinic-page publishing workflow.

## 4. Database safety and reconciliation

Before applying account changes:

1. Create and verify a complete database backup, including binary data and audit tables.
2. Set production DB environment variables or the protected `.env`; do not overwrite it.
3. Preview the reconciliation:
   ```bash
   php scripts/super_admin_reconcile.php
   ```
4. Apply the migration:
   ```bash
   mysql --single-transaction < public_html/api/auth/006_super_admin_canonical.sql
   ```
5. Apply account reconciliation only after confirming exactly one Super Admin:
   ```bash
   php scripts/super_admin_reconcile.php --apply
   ```

The reconciliation script refuses to run when:
- the lock is missing;
- no active Super Admin exists;
- more than one Super Admin exists;
- the lock account does not match the only Super Admin.

No SQL migration in this change deletes or recreates existing tables.

## 5. Validation performed

- PHP syntax: passed for changed authentication files and reconciliation script.
- Existing authorization test suite: passed.
- Existing Super Admin bootstrap test suite: passed.
- Announcement authorization test suite: passed.
- PHP syntax lint across the complete `public_html/api` tree: passed.
- Frontend production build: passed.
- Full frontend unit suite: 93 tests passed across 21 test files.
- Font binary: passed local `file`, SHA-256, and HTTP download verification.
- Local unauthenticated API probe reached the database bootstrap and returned the environment's internal 500 because this workspace has no production DB configuration. It is not a successful authentication test.

## 6. Security tests still required against production

The following must be performed with the real canonical account and a production database backup:

- Canonical Super Admin login, `/api/auth/admin_verify.php`, dashboard, session persistence, and logout/re-login.
- Ordinary administrator login denial for administrator-controlled modules.
- Role escalation attempts through account create, role assign, status, and direct API calls.
- Patient, student, doctor, and ordinary staff attempts to call `/api/content/about-admin.php`, gallery, video, role, settings, audit, and admin account endpoints.
- Save/reload/preview/publish/restore for Homepage About.
- Independent save/preview/publish/version workflows for the separate clinic page.
- Published-only gallery visibility and About photograph selection.
- Video create/edit/archive and paid playback verification.
- Verify no cross-session invalidation from patient or classroom verification.

## 7. Deployment package

Deploy:

- changed PHP authentication files;
- `006_super_admin_canonical.sql`;
- `scripts/super_admin_reconcile.php`;
- repaired Plus Jakarta Sans WOFF2 assets.

Requirements:

- PHP 8.1 or newer;
- MariaDB/InnoDB;
- HTTPS;
- writable PHP session storage;
- writable upload and log directories;
- existing `.env` or cPanel environment variables preserved.

Do not overwrite or rotate `.env` or `JWT_SECRET`. Do not reset the Super Admin password. Existing application data must not be deleted.

## 8. Rollback

1. Restore the verified database backup if account reconciliation was applied.
2. Restore the prior PHP files and font binary from the deployment backup.
3. Do not remove `super_admin_bootstrap_lock`, role rows, audit rows, or public content rows.
4. No JWT secret or password reset is required.

## 9. Remaining warnings

- No production database credentials or canonical account credentials are present in this workspace, so real account inventory, API login, and database mutation tests could not be claimed or performed.
- The reconciliation script must be previewed and reviewed before `--apply`.
- The production database migration and account reconcile should be run from a transaction-safe backup and maintenance window.
- Existing `.env`, password, JWT secret, and production session data were not modified.
