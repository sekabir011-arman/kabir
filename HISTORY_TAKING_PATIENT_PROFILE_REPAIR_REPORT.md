# History Taking and Patient Profile Repair Report

## Scope and Safety

- Inspected the frontend files, PHP visit/patient APIs, initial MariaDB schema, role policy, and existing test scripts.
- No destructive database operation was executed.
- No database migration was applied by this repair session.
- Existing unrelated working-tree changes were preserved.

## Confirmed Bugs and Root Causes

1. **Clinical context was not mapped consistently**
   - The visits table stored `clinical_context`, and PHP visit APIs could return it, but `Visit` and `visitService` did not map/decode `clinical_context`.
   - Visit list/get/create/update responses did not consistently decode JSON context.

2. **Patient Profile History tab was incomplete**
   - The History tab existed in navigation, but did not render the central medical-history API data.
   - Vaccination records were rendered in the shared history features component but were browser-local.

3. **Medical history API was not represented in Profile**
   - `usePatientMedicalHistory` existed, but the Profile page did not consume it in the History view.

4. **Family history replace deleted existing detailed records**
   - `family-history.php` used `DELETE FROM family_history_risk` before reinsertion for `action=replace`.

5. **Autosave used stale/race-prone intervals**
   - The autosave interval captured broad state and could overwrite a restored draft with initial state.
   - Restoring omitted several answer arrays, including immunization and gynaecological history.

6. **Vaccination state was not server-persistent**
   - Vaccination records were loaded and saved through browser storage rather than central patient history APIs.

7. **Duplicate replay could create duplicate history rows**
   - `patient_medical_history` POST always inserted when a source key was absent or unhandled.

8. **Visit records did not reliably fan out structured History Taking fields**
   - The Visit Form assembled a large `clinicalContext`, but creating/updating a visit only stored the JSON blob and did not normalize fields into `patient_medical_history`.

## Repairs Implemented

- Added `clinicalContext` to the frontend `Visit` type.
- Added JSON/object mapping for visit clinical context.
- Decoded `clinical_context` in visit get, list, create, update, and prescription-context paths.
- Added a dedicated Patient Profile History tab section displaying central `patient_medical_history` data and visit association.
- Preserved existing HistoryFeatures UI and vaccination table.
- Added central vaccination persistence using `patient_medical_history.category=immunization_history`, including reload, add/update/delete behavior and source keys.
- Replaced family-history destructive replacement with keyed merge/upsert behavior.
- Added source-key deduplication for medical-history POST replay.
- Added a PHP sync helper that creates/updates visit-associated records for:
  - chief complaint
  - HPI
  - past/chronic medical history
  - surgical history
  - personal/social history
  - family history
  - allergies
  - drug/medication history
  - immunization
  - obstetric history
  - gynaecological history
  - examination
  - investigations
  - clinical notes/salient features/differential diagnosis/investigation advice
- Changed autosave to a reset-on-state-change 60-second draft save and restored all history answer arrays.
- Autosave keys now separate patient and saved visit identities.

## Modified Files

### Frontend

- `source_build/dr.armankabir-main/src/frontend/src/types/index.ts`
- `source_build/dr.armankabir-main/src/frontend/src/services/visits.ts`
- `source_build/dr.armankabir-main/src/frontend/src/components/VisitForm.tsx`
- `source_build/dr.armankabir-main/src/frontend/src/components/HistoryFeatures.tsx`
- `source_build/dr.armankabir-main/src/frontend/src/pages/PatientProfile.tsx`

### PHP APIs

- `public_html/api/clinical_history_helper.php`
- `public_html/api/visits/create.php`
- `public_html/api/visits/update.php`
- `public_html/api/visits/get.php`
- `public_html/api/visits/list.php`
- `public_html/api/patients/history.php`
- `public_html/api/patients/family-history.php`

### SQL

- `database/initial_schema.sql`

### Generated deployment build

- `public_html/index.html`
- `public_html/assets/*`

## API Changes

- Visit get/list/create/update now return a decoded `clinical_context` object.
- `GET /api/patients/history.php` accepts extended history categories, including immunization and gynaecological history.
- `POST /api/patients/history.php` now deduplicates records sharing `(patient_id, source_key)`.
- `POST /api/patients/family-history.php?action=replace` no longer deletes; it updates matching rows and inserts only missing relationships/conditions.
- Visit create/update now calls `syncClinicalHistoryContext()` to fan structured history into central medical-history records.

## SQL Migration

The visit-association columns are included in `database/initial_schema.sql`.
No separate migration file is required.

The migration adds only nullable visit-association columns and indexes:

- `patient_medical_history.visit_id`
- `patient_medical_history` index `(patient_id, visit_id, category)`
- `family_history_risk.visit_id`
- `family_history_risk.source_key`
- `family_history_risk` index `(patient_id, visit_id)`

It uses MariaDB `ADD COLUMN IF NOT EXISTS` / `ADD INDEX IF NOT EXISTS` syntax and contains no `DROP`, `TRUNCATE`, or row deletion.

## Rollback

The application repairs can be reverted with a git revert/restore of the modified files.

If the migration was applied and rollback is approved, remove only the added nullable columns and indexes in reverse:

```sql
ALTER TABLE family_history_risk
    DROP INDEX idx_family_history_visit,
    DROP COLUMN source_key,
    DROP COLUMN visit_id;

ALTER TABLE patient_medical_history
    DROP INDEX idx_patient_history_visit,
    DROP COLUMN visit_id;
```

Do not remove the migration file and do not run destructive SQL until the database administrator confirms the backup and approval.

## Authentication, Authorization and Ownership

- Existing auth middleware remains required for all changed APIs.
- Visit APIs continue to use `requirePatientScope`.
- Medical history read/write continues to use patient read scope and `manage_patient_records`.
- Family history read/write continues to use patient scope and management permission.
- Clinical history synchronization runs only inside authorized visit create/update APIs.
- Prepared statements are used for all changed SQL writes.
- Audit logging remains present for visit, medical-history, family-history and vaccination operations.
- Vaccination POST dedupe and updates are tied to the authenticated patient and source key.

## Role Test Coverage

The repository's executed authorization/static tests cover role policy broadly. Actual end-to-end UI/API role logins were not possible without configured accounts and a live database.

Roles covered by the repository policy model:

- Super Admin
- Admin
- Doctor
- Professor
- Assistant Professor
- Associate Professor
- Consultant
- Registrar
- Assistant Registrar
- Intern Doctor
- Nurse
- Accountant
- Student
- Patient

No role-based clinical access was added or broadened.

## Test Results

Executed:

- Frontend Vitest suite: **23 test files passed, 97 tests passed**
- Frontend production build: **passed**
- PHP syntax: changed visit/history APIs and helper: **passed**
- `authorization_test.php`: **passed**
- `admin_role_permission_policy_test.php`: **passed**
- `doctor_profile_linking_test.php`: **passed**

Not passed/failed:

- Frontend `npm run typecheck`: **failed** on numerous existing repository-wide TypeScript errors, including pre-existing `AIAssistantPanel`, `PatientProfile`, `useQueries`, and domain type mismatches.
- MariaDB migration: **not applied**, so live migration execution is unverified.
- Live role workflow tests: **not executed** because no live authenticated cPanel database/account environment was available in this session.

## cPanel Deployment Steps

1. Back up files and the MariaDB database before deployment.
2. Deploy the PHP API files and frontend build files.
3. Inspect production MariaDB schema and confirm the migration columns do not already exist.
4. Obtain explicit approval before running the migration.
5. Use `database/initial_schema.sql` as the canonical SQL source.
6. Verify `patient_medical_history.visit_id` and both indexes are visible.
7. Clear PHP OPcache and CDN/browser caches if enabled.
8. Test with one new non-production visit for Super Admin/Admin/Doctor and confirm:
   - every History Taking section appears in central history
   - old visits remain separate
   - vaccination is visible across a second browser/device
   - family history details are not deleted
   - unauthorized roles receive 403
9. Only after these checks, enable the updated PHP/UI for normal users.
