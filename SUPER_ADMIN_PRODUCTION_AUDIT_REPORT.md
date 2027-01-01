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

- [initial_schema.sql](/workspaces/kabir/database/initial_schema.sql) is the canonical fresh-install schema.
- [006_super_admin_canonical.sql](/workspaces/kabir/public_html/api/auth/006_super_admin_canonical.sql) is the additive upgrade for existing installations; it does not replace the canonical schema.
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
- Homepage, Hero, and announcement permissions are registered and granted only to `super_admin`; grants to other roles are removed by the upgrade migration.
- Legacy staff-role administrator sessions are directed away from the obsolete in-memory admin dashboard and to the canonical Super Admin portal.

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
- Public website media uploads now require the canonical Super Admin at the API policy layer; staff permission overrides cannot authorize uploads to `frontpage`, `website`, or `videos`.

### Canonical account reconciliation

Added [006_super_admin_canonical.sql](/workspaces/kabir/public_html/api/auth/006_super_admin_canonical.sql). It is additive and does not delete account rows or arbitrary role assignments.
It creates the bootstrap lock table if absent, registers the public-content permission, removes only the three website-management grants from non-Super-Admin roles, grants those permissions to Super Admin, and links the lock only when exactly one active, approved Super Admin assignment exists. Conflicts remain unchanged for manual review.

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
5. The public-content permission was missing from the central registry even though related website APIs check it. The schema and upgrade now register it; website mutations still require canonical Super Admin authorization.
6. The deployed Plus Jakarta Sans font was corrupt; a valid copy existed in `assets.backup.1784571807/fonts`.
7. Public-content locking, versioning, and validation helpers were accidentally declared inside the boolean-cleaning helper. The write handlers called those functions before they had been declared, causing About and Clinic page mutations to fail.
8. The fresh-install schema granted homepage and Hero permissions to ordinary administrator roles and omitted `manage_homepage_content` from the permission registry.
9. The reconciliation preview counted active role assignments without requiring the associated account to be active and approved.
10. Public media uploads relied on a permission check that could be satisfied by a per-user override; website media now uses the canonical Super Admin policy gate.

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

- The endpoint uses `publicContentAdmin() -> requireSuperAdmin()` and requires CSRF validation for writes.
- It does not require a doctor/staff session.
- The content helpers are now declared at file scope, so draft save, publish, and restore can reach their locking and validation logic.
- The separate Clinic page workflow uses the same corrected helpers and remains independent from Homepage About.

## 4. Database safety and reconciliation

Before applying account changes:

1. Create and verify a complete database backup, including binary data and audit tables.
2. Set production DB environment variables or the protected `.env`; do not overwrite it.
3. Apply the reviewed additive metadata migration to the intended database using phpMyAdmin or a MySQL client configured for that database and secure credential prompting.
4. If the migration established the lock for exactly one eligible account, preview account reconciliation:
   ```bash
   php scripts/super_admin_reconcile.php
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

- PHP syntax checks passed for the changed PHP files.
- Public-content helper regression test passed, including repeated boolean validation and file-scope helper availability.
- Super Admin bootstrap validation passed.
- Main and nested authorization suites passed, including denial of non-Super-Admin website-content access.
- The focused legacy-admin dashboard test passed.
- The frontend production build passed.
- Frontend typecheck remains blocked by existing errors in unrelated components (including `AIAssistantPanel.tsx`, patient pages, and prescription components); no errors were reported in the changed dashboard files.
- Production database integration tests were not possible in this workspace because database configuration is absent.
- Font binary: passed local `file`, SHA-256, and HTTP download verification.
- PHP syntax checks do not validate SQL execution; apply the migration only to a backed-up staging database before production.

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

- changed PHP authentication, content helper, and reconciliation files;
- `006_super_admin_canonical.sql`;
- updated frontend build and directly related setup documentation;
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

- No production database credentials or canonical account credentials are present in this workspace, so real account inventory, API login, SQL migration execution, and database mutation tests could not be claimed or performed.
- The reconciliation script must be previewed and reviewed before `--apply`.
- The production database migration and account reconcile should be run from a transaction-safe backup and maintenance window.
- Existing `.env`, password, JWT secret, and production session data were not modified.

## 10. Super Admin control-centre guide

### Identity and request flow

1. Open `/Admin` and sign in through the separate Content Admin login. This is not the staff login and does not use the staff `users` session.
2. The server accepts the canonical account only when the session is `admin_content`, the role is `super_admin`, and the account matches the bootstrap lock. The canonical-account checks also reject conflicting active Super Admin assignments.
3. Every protected request is checked by the API authorization policy. Canonical Super Admin sessions are restricted to an explicit control-centre allowlist; they do not inherit clinical, patient-detail, or finance-detail access.
4. Sign out through the admin sidebar. Do not share the admin session with patient or classroom session flows.

The frontend route is `/Admin`; its dashboard is backed by `GET /api/admin/dashboard.php`. Dashboard figures are calculated by the server, not browser storage. Revenue is grouped by currency. Recent activity returns only administrative action/entity/time fields. Service-health checks, a complete Super Admin event stream, and several workflows are explicitly reported as gaps instead of being simulated.

### Editing the public homepage

Go to `/Admin/Content` (Website Content Management). The page combines existing website editors; public content is stored by the PHP APIs and read by the public website.

| Homepage area | Editor/API workflow |
| --- | --- |
| Hero | Save drafts, publish/unpublish, review history, reset a draft, or restore a version through `/api/frontpage/hero.php`. Writes are version/revision aware. |
| Main front-page sections and site configuration | Load and save through `/api/frontpage/get.php` and `/api/frontpage/save.php`. A protected, CSRF-checked legacy preferences migration runs during admin sign-in; it is allowed only for the canonical Super Admin. |
| About content | Manage the separate About document through `/api/content/about-admin.php`; choose approved gallery images through the gallery-selection API. |
| Clinic page and homepage placement | Edit the independent clinic-page document through `/api/content/clinic-page-admin.php`; its homepage visibility, heading, description, section selection, and gallery are separate from About content. |
| Website gallery | Upload, edit, replace, categorize, reorder, and remove gallery media through the clinic-gallery APIs. These are website-gallery operations, not a general file browser. |
| Announcements | Create, preview, publish, schedule, toggle, archive, and delete announcements through the announcements admin APIs. |
| Footer | Edit the footer and its social links, quick links, and opening hours through `/Admin/Footer` and the footer APIs. |
| Navigation | `/Admin/Navigation` manages internal application navigation; `/Admin/PublicNavigation` manages the public-site menu, including draft/publish and version rollback. |
| Testimonials and educational videos | Manage through the existing testimonial and learning-video tools on the content page. These workflows are not a generic media archive. |

The public site displays the published content for versioned workflows; saving a draft is not the same as publishing it. The hero and clinic page have explicit versions/revisions. Do not treat a successful UI load as proof that the production database migration or publish workflow has been exercised.

### Other available control-centre pages

- `/Admin/Roles`: inspect roles and their mappings. The canonical `super_admin` role and System, patient, clinical, and finance permissions are read-only. The editor only accepts the Website, Staff, and Classroom modules; the API validates that restriction and preserves locked mappings.
- `/Admin/Administration`: inspect administrator accounts and available account activity/session controls. Ordinary admin creation/role escalation is not offered. The canonical account is protected from status changes and session revocation.
- `/Admin/Audit`: view a filtered, sanitized subset of legacy administrative audit rows. Old/new payloads and patient/clinical details are not returned.
- `/Admin/Settings`: use existing settings APIs; this is separate from patient and finance workspaces.
- `/Admin/DoctorProfiles` and `/Admin/CV`: use the existing doctor-profile/CV management workflows. They are distinct from general staff onboarding.

### Deliberately unavailable

The Super Admin navigation does not present these as working management tools:

- Staff onboarding, approval, attendance, and leave: existing screens mix staff-session and profile assumptions.
- Classroom editing and student approvals: existing APIs mix administrator identity with instructor-profile assumptions.
- Generic uploads, archive/restore, or broad permanent-delete browser: no verified unified workflow exists.
- Patient history, clinical records, appointment operations, and finance detail: remain in their existing scoped/permission-gated workspaces and are not part of this control centre.
- External service/secret health checks and a complete, reliable canonical-admin audit/event stream.

Dashboard counts for these areas are aggregate-only and must not be mistaken for an enabled workflow. The dashboard/API and page UI disclose the gaps.

### Control-centre implementation checks

- Added an authorization regression case for the sign-in-time front-page migration: canonical Super Admin is allowed through the explicit API allowlist, while ordinary Content Admin is denied.
- Focused frontend tests cover dashboard values and limitations, immutable Super Admin role behavior, and safe administrator account controls.
- PHP authorization tests and role-policy tests are run without a production database. The frontend production build is run locally.
- A full frontend typecheck currently fails on pre-existing errors in unrelated clinical/patient/classroom code. A typecheck pass is therefore not claimed.
- SQL dashboard queries, migrations, and real login/publish workflows still require validation on a backed-up staging database before deployment.
