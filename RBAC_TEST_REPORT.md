# RBAC and Clinical Navigation Test Report

## Scope and summary

This review covers the authentication, role-based access control (RBAC), clinical navigation, route protection, clinical APIs, relevant migrations, and the available test inventory. It is not a byte-by-byte audit of unrelated public-content or education modules.

The Dashboard-only symptom is consistent with the navigation API returning only permission-free menu items. The API reads menu rows from the database and filters each item through `hasPermission`. If a permission exists in the central registry but the account's role has no central grant, the backend denies it.

The clinical role/menu migrations are present in the repository, but the live database has not been verified or migrated in this session. The unauthenticated navigation API response is 401, as expected. No demo credentials were read or used.

## Findings to resolve before sign-off

### 1. Central grants are incomplete for some account types

[`public_html/api/admin/migrate.php`](public_html/api/admin/migrate.php) seeds the clinical defaults and selected central-admin roles. The central permission registry also includes permissions used by other account roles, but a fresh database needs explicit default grants for every role that uses those permissions. In particular, test `staff`, `reception`, patient sessions, and legacy `admin` user sessions; patient accounts use a separate session path.

Because [`public_html/api/auth/middleware.php`](public_html/api/auth/middleware.php) denies a centrally registered permission when it has no grant, a fresh or partially migrated database may restrict these roles unexpectedly. Validate the complete role matrix before applying migrations beyond a disposable development database.

### 2. Frontend and backend clinical permissions disagree

The frontend matrix in [`useRolePermissions.tsx`](source_build/dr.armankabir-main/src/frontend/src/hooks/useRolePermissions.tsx) enables some actions for roles whose backend defaults in [`clinical_role_permissions.php`](public_html/api/auth/clinical_role_permissions.php) do not grant the corresponding API permission. Confirm the intended policy with the clinical owner before changing grants:

- Several doctor/professor roles can register patients in the frontend, but backend defaults do not consistently include `register_patient`.
- Consultant, Doctor, and professor-level roles can manage beds in the frontend, while backend defaults do not grant `manage_beds` to all of them.
- Consultant, Assistant/Associate Professor, Professor, and Registrar have frontend audit-trail access, but clinical backend defaults do not grant `view_audit_logs` or `view_clinical_audit`.
- Doctor and Medical Officer can discharge in the frontend, but their backend defaults do not consistently grant `discharge_patient`.
- Doctor and Registrar can approve intern notes in the frontend, but their backend defaults do not consistently grant `approve_prescription`.
- Registrar frontend billing access needs comparison with its backend finance grants.
- Nurse has `canCompleteOrder` in the frontend; confirm which operation this enables, since Nurse backend defaults do not grant `complete_investigations`.

These are policy mismatches to test and resolve—not a recommendation to broaden access.

### 3. Role assignments must stay synchronized

`users.role` and normalized `user_roles` assignments must remain consistent. Source changes now synchronize role mappings in staff updates, approvals, and reactivation, and prevent stale mappings for a previous role from authorizing actions. See [`middleware.php`](public_html/api/auth/middleware.php), [`reassign_role.php`](public_html/api/auth/reassign_role.php), [`approve.php`](public_html/api/auth/approve.php), [`staff/update.php`](public_html/api/staff/update.php), [`staff/status.php`](public_html/api/staff/status.php), and [`002_central_rbac.sql`](public_html/api/auth/002_central_rbac.sql).

Those are code changes; they do not prove the live database has been reconciled. Verify the migration and all role-change paths.

### 4. Port 8000 serves an older frontend build

Port 8000 serves the static application from `public_html`. Its bundle calls the dynamic navigation API, but predates the latest source route guard and prescription-link changes. A rebuild was attempted but terminated, so the static output was not refreshed. Test port 8000 separately from the Vite source app on port 5173.

## Role-by-role login test matrix

For each account, record the database role, designation, session type, `user_roles` mapping, expected navigation, actual navigation, direct-route result, and API response. **The account role—not the job title—must determine authorization.**

| Account type | Verify it can do | Verify it cannot do |
|---|---|---|
| System Admin / Super Admin | Admin dashboard, authorized administration, migrations, role and navigation management | Actions outside the account's assigned Admin role |
| Content Admin | Approved public-content workflows | Patient/clinical data, system settings, staff administration |
| Legacy `admin` user and central-admin account | Correctly distinct session types, landing page, and assigned Admin permissions | Do not assume both account types inherit identical grants |
| Consultant Doctor | All-patient access and consultant-level clinical actions in the backend policy | Admin-only settings; confirm audit/bed/register controls match policy |
| Doctor | All-patient access as currently defined | Senior approval or other consultant-only actions unless explicitly granted |
| Assistant Professor | Assigned patients, approved consultant-level actions, dashboard and authorized clinical modules | All-patient access, Admin, settings, and unauthorized audit/management actions |
| Associate Professor / Professor | Check each separately against the approved policy; current defaults are very similar | Do not assume they should be identical to Assistant Professor without policy approval |
| Medical Officer | Assigned patients and permitted clinical work | Unauthorized discharge, registration, audit, or all-patient access |
| Assistant Registrar | Assigned/department scope, permitted admissions and registration | Discharge, bed management, all-patient access, unauthorized approvals |
| Registrar | Permitted admissions, beds, and patient scope | Finance, audit, or intern approval unless explicitly granted |
| Intern Doctor | Assigned patients, draft/submit workflow, permitted vitals | Approve/issue/finalize senior work, discharge, bed management |
| Nurse | Assigned patients, medication administration/MAR, vitals, permitted samples | Prescribing, diagnosis, discharge, admissions, bed management |
| Reception / Staff | Only intended scheduling and operational functions | Clinical records and prescribing unless specifically authorized |
| Patient / Student | Their own portal/classroom experience | Staff routes, other patients' records, clinical management |

Also test a user whose designation and account role intentionally differ; the result must follow the account role.

## Test sequence for each account

1. **Login/session:** valid and invalid login; pending, inactive, suspended, and deactivated accounts; session expiration; CSRF enforcement; logout; logout-all.
2. **Navigation:** check the authenticated response from `/api/navigation/my-menu.php`; verify expected sections/items, order, active state, and permissions. Refresh, open a new tab, log out, and log in as a different role in the same browser.
3. **Routes:** open each permitted route from the menu, then paste its URL directly. Try prohibited routes directly as well. A hidden menu item alone is not authorization.
4. **API:** call list/get and each create/update/delete/approve/issue/discharge action with the role. Confirm permitted actions succeed and prohibited ones return 403—not a success-shaped empty result.
5. **Patient scope:** test one assigned patient, one unassigned patient, and a user with no assignments. Change patient IDs in URLs and API parameters; verify there is no cross-patient leakage.
6. **Empty data:** test no patients, appointments, admissions, prescriptions, or investigations. Navigation should still reflect role permissions; pages should show truthful empty states without fabricated records.
7. **Logout/switch:** after logout, confirm cached navigation and old role permissions are gone before the next account signs in.

## Clinical data checks

For each module, test read, write, and denied-write behavior as applicable:

- Patient list/profile, assigned-patient filtering, diagnosis, notes, and vitals.
- Appointments: list, create, update, and cancellation.
- Prescriptions: draft, submit, approve, issue, amend, cancel, history, and patient/prescription-specific dashboard links.
- Investigations: order, result entry, verification, release, cancellation, and sample collection.
- Admissions, discharge, beds, transfers, and ward rounds.
- Medication records/MAR and clinical alerts.
- Audit history: authorized versus unauthorized roles, including patient-specific audit details.
- Dashboard: remains the post-login landing page; widgets link to full modules and the correct records.

The current route inventory includes `/Patients`, `/PatientProfile`, `/Staff/Appointments`, `/WardRound`, `/BedManagement`, `/EmergencyPrescription`, `/InvestigationPayment`, and `/RegistrarDashboard` in [`App.tsx`](source_build/dr.armankabir-main/src/frontend/src/App.tsx). Diagnosis, notes, and vitals are patient-context features. No standalone Reports or Profile/Settings clinical route was identified; do not add links until a real page exists.

## Database and migration checks

Run only in a development/demo database, using an authorized Admin session:

- Apply `POST /api/admin/migrate.php` with its normal session and CSRF protections.
- Verify every expected role and permission exists and is active.
- Verify `user_roles` matches each user's current account role; no stale prior-role grants remain.
- Verify role-specific permissions against the approved matrix, including denied Admin/audit/finance grants.
- Verify menu rows map to real routes, are active as intended, retain custom ordering, and have no duplicate route paths.
- Run the migration twice; counts and custom ordering should remain stable.
- Verify `registrar_dashboard` is reused for `/RegistrarDashboard`, not duplicated.
- Keep a before/after database snapshot and inspect migration errors before testing logins.

Do not run the migration as Assistant Professor or weaken the Admin/CSRF checks to make testing easier.

## Existing automated coverage and gaps

The current inventory includes frontend tests under `src/frontend/src` and PHP API tests under `public_html/api/tests`. Focused route and authorization tests passed in prior checks. However:

- [`authorization_test.php`](public_html/api/tests/authorization_test.php) tests policy behavior with mocked permission checks; it does not exercise the live SQL grant joins or real database migration.
- [`routeAccess.test.ts`](source_build/dr.armankabir-main/src/frontend/src/lib/routeAccess.test.ts) tests route policy logic, not a real browser login or API response.
- No role-by-role browser/E2E login suite was found in the frontend test inventory.
- The full frontend typecheck has existing repository errors, and the current static bundle at port 8000 is not the latest source build.

## Release criterion

Do not call the issue fixed until the authorized migration is applied, expected database grants are verified, each role above is tested through login → menu → direct route → API → logout/switch, and port 8000 serves the current frontend build.
