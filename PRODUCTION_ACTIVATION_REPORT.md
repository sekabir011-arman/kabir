# Production Activation Report

## Status

**Not production-ready.** Repository review and disposable MariaDB integration
checks were performed on 2026-12-26. No owner production database was accessed
or modified. Production identity provisioning and every workflow/browser test
remain blocked by the absence of owner-approved identities and production
configuration.

## Repository audit

The project is an existing React/Vite frontend with a PHP/MySQL API and
module-specific SQL. Existing route, API, database-relationship, and RBAC
inventories were reviewed along with the central schema, installer,
authentication handlers, account-creation handlers, and representative module
flows.

### Application flow map

| Workflow | Frontend entry | PHP/API and authorization | Database relationship | Audit status |
|---|---|---|---|---|
| Administrator | `/login?portal=admin` | `auth/admin_login.php`; admin session and permission checks | `admin_accounts` → `admin_account_roles` → `admin_roles` / permissions | Bootstrap exists; database execution and ordinary role-by-role behavior are unverified |
| Doctor / staff | `/login` with Doctor or Hospital Staff portal | `auth/login.php`; `users` session and RBAC checks | `users` → `user_roles`; doctor identity additionally uses `doctor_profiles.user_id`; staff can use `staff_profiles.user_id` | Existing login and profile flows; live identity linkage and grants need DB tests |
| Patient | `/login` with Patient portal | `auth/patients/login.php`; patient session | `patient_login.patient_id` → `patients.id` | Existing path; live approval/login and identity behavior unverified |
| Classroom student | Classroom/login portal | `classroom/auth/login.php` and classroom authorization | `users` → `classroom_students` → enrollment/course records | Existing APIs; live student workflow unverified |
| Appointment to Visit | Public booking and staff appointment pages | `appointments/*`, then `visits/create.php` | Patient, doctor profile, chamber, appointment, Visit | Known gap: Visit creation does not persist `appointment_id`; public booking may create patientless requests while the proposed schema requires a patient |
| Clinical care | Patient/Visit pages and clinical dashboards | `clinical/*`, `vitals/*`, `prescriptions/*`, `investigations/*` with permission checks | Patient and Visit linked to notes, vitals, orders/results, prescriptions | Known gap: some new vitals are written to legacy Visit JSON rather than structured `vital_signs`; clinical policy and DB tests remain |
| Inpatient care | Admissions, beds, ward-round pages | `admissions/*`, `beds/*`, `ward-round/*`, handover API | Patient → admission/bed/ward-round/handover | Schema and doctor attribution migration require target-version validation |
| Finance | Payment and income pages | `invoices/*`, `payments/*`, `financial/*`, module-specific billing APIs | Patient → invoice → payment/allocation/receipt/refund | Base table compatibility and transactional workflows are unverified |
| Public content / CMS | Landing, doctor profile, review, and admin pages | Content, gallery, announcement, profile, navigation, footer, and testimonial APIs | Content and audit/history tables | Existing APIs are present; complete CRUD and deployment verification are outstanding |

This is a repository-level dependency map, not proof that every endpoint/caller
pair or permission branch has passed integration testing. Existing detailed
inventories are in `PROJECT_API_CONNECTION_MAP.md`,
`PROJECT_PAGE_AND_ROUTE_INVENTORY.md`, `PROJECT_DATABASE_RELATIONSHIP_MAP.md`,
and `RBAC_TEST_REPORT.md`.

## Database and migrations

- `database/initial_schema.sql` was rebuilt and imported successfully into
  disposable MariaDB 10.11.14 without SQL import errors. The rebuilt schema
  contains **149 tables**.
- The repository demo migration and seeder were also applied successfully;
  demo-only compatibility tables are not part of the production schema unless
  explicitly enabled.
- The reconciled schema now contains 149 unique table definitions and passed a
  disposable MariaDB import. Older audit reports that referenced 134 or 136
  tables describe earlier drafts and are superseded for table-count purposes.
- The schema and module migrations contain unresolved compatibility decisions
  and API/schema mismatches documented in
  `database/SCHEMA_DECISIONS_REQUIRED.md` and
  `database/INITIAL_SCHEMA_VALIDATION_REPORT.md`.
- The fresh schema and demo seeder passed disposable MariaDB execution, but no
  live cPanel database or owner-approved structure-only export was supplied.
- A live production import, owner data migration, and cPanel rollback run remain
  unperformed. Do not import without a structure-only compatibility review.

## Authentication and account provisioning

- Separate administrator, staff/doctor, patient, and student login paths
  already exist; do not replace them with a parallel auth system.
- A one-password Super Admin installer now uses the existing administrator
  authentication and RBAC tables. It creates the generated account, role
  assignment, permissions, audit entry, and permanent install marker in one
  transaction. cPanel deployment and database integration still need testing.
- Other account APIs accept passwords supplied during account creation; the
  demo seeder is the only inspected flow that generates random temporary
  passwords and writes a private credential register.
- A repository-wide first-login password-change requirement was not found.
  The current account/login contract needs a coordinated schema, API,
  middleware, and UI change before temporary passwords can be treated as
  production-safe.
- Production accounts must be created only from owner-approved identities.
  No real names, patient contact details, database credentials, or passwords
  were supplied, and no production accounts were created.
- The former public `setup.php` page and token bootstrap endpoint have been
  removed. The current installer resides under `public_html/setup/super-admin`
  and must be protected with cPanel Directory Privacy, verified on the host,
  and removed after setup.

## Findings and changes made

| Area | Finding / change | Status |
|---|---|---|
| Public administration software | Bundled `public_html/phpmyadmin` was reachable by the root routing rules. A root `.htaccess` deny rule now blocks `/phpmyadmin` requests. The bundle remains in the repository and must be excluded from deployment artifacts. | Access blocked in this checkout; release packaging still required |
| Clinical doctor migration | Migration 004 attempted to index unverified `admissions.doctor_profile_id`, which it does not add; migration 005 uses the verified `responsible_doctor_profile_id`. Removed the invalid 004 index operation and updated the schema decision note. | Static correction made; not MariaDB-executed |
| RBAC | Existing reports identify incomplete role grants and frontend/backend permission mismatches. | Requires owner-approved policy and live role tests; grants not broadened |
| Clinical record policy | Patient phone uniqueness, patientless appointment handling, Visit doctor/appointment cardinality, cross-doctor access, abnormal-result rules, and deletion/restore controls remain undecided or unimplemented. | Blocked on documented decisions |

## Verification run

| Check | Result |
|---|---|
| Disposable MariaDB import | Passed: `initial_schema.sql` imported into MariaDB 10.11.14 |
| PHP syntax for `public_html/api/**/*.php` | Passed: 390 files, 0 syntax-error lines |
| Demo schema migration | Passed: applied through `scripts/seed_demo.php` |
| Demo seeding | Passed: 34 accounts and 72 records created in the disposable database |
| Demo re-seed | Passed: 0 records created and 32 users updated; credentials preserved |
| Representative admin login | Passed: `DEMO-ADMIN-01` authenticated through the admin portal |
| Representative doctor login | Passed: `DEMO-DOCTOR-01` authenticated through the doctor portal |
| Representative nurse login | Passed: `DEMO-NURSE-01` authenticated through the staff portal |
| Representative accountant login | Passed: `DEMO-ACCOUNTANT-01` authenticated through the staff portal |
| Representative patient login | Passed: `DEMO-PATIENT-01` authenticated through the patient portal |
| Representative classroom student login | Passed: `DEMO-STUDENT-01` authenticated through the classroom portal |
| Frontend unit tests | Passed: 20 files, 92 tests |
| Frontend production build | Passed |
| Frontend TypeScript typecheck | Failed with 532 TypeScript diagnostics, including missing exports/modules, type mismatches, and invalid component references |
| Dependency install audit | npm reported 9 dependency vulnerabilities (5 moderate, 1 high, 3 critical); no automated dependency upgrades were applied |
| Database-backed tests / all five role logins | Blocked: no configured DB, MySQL client, or `pdo_mysql` |
| cPanel import/deployment | Not performed |

## Deployment blockers and next steps

1. Reconcile `initial_schema.sql` against the API and resolve the conflicting
   audit counts; validate it by importing into a disposable MariaDB/MySQL
   instance before naming or packaging it as a production schema.
2. Provide a **structure-only** current database export (no rows or
   credentials) if compatibility with an existing cPanel database is required.
   Otherwise explicitly target a new empty database.
3. Decide the unresolved behavior listed in
   `database/SCHEMA_DECISIONS_REQUIRED.md`; do not infer clinical or patient
   data policy from code.
4. Implement and test a server-enforced first-login password change and
   protected production provisioning/credential-register flow using the
   existing account tables and auth services.
5. Resolve TypeScript diagnostics and dependency advisories without suppressing
   errors or applying unreviewed breaking upgrades.
6. Exclude phpMyAdmin and installation utilities from the release package;
   verify HTTP access is denied after deployment.
7. With owner-approved identities and isolated DB configuration in place, run
   database migrations and role-by-role API/browser tests, then update this
   report with executed evidence.
