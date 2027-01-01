# Full Prescription and Emergency Prescription Repair Report

## Inspection Summary

Inspected the existing prescription, emergency, visit, notification, allergy, approval, printing, and database implementation. No live database was modified and no destructive database operation was executed.

## Confirmed Bugs and Root Causes

1. **Prescription visit association could be lost**
   - Patient Profile passed prescription data without consistently preserving the active visit ID.
   - VisitPage and PatientProfile callbacks now retain and forward `visitId`.

2. **Medication field mapping was incomplete**
   - Backend inserts did not persist brand, controlled justification, or several IV/IM fields consistently.
   - Frontend emergency mapping omitted generic name, strength, dose unit, loading dose, maintenance dose, infusion values, and titration in the persisted payload.
   - Created/updated/amended medication SQL now includes all existing schema-supported fields.

3. **Emergency save used frontend-only or mismatched clinical data**
   - Emergency PMH and Drug History were not written into the prescription payload.
   - GCS, RBS, and emergency time override were not fully stored in the prescription snapshot.
   - Emergency print used the original page time even when a time override was entered.

4. **Emergency registration and retry behavior could orphan visits**
   - The emergency page created a visit before prescription creation, with no stable idempotency key or cleanup on prescription failure.
   - It now uses stable visit/prescription idempotency keys and removes an unpaired visit only when prescription creation has not succeeded.

5. **Emergency notifications were browser-local**
   - `addEmergencyNotification()` stored notifications in browser storage only.
   - It did not link the server patient, visit, or prescription and was not available across devices.

6. **Emergency dispositions were frontend-only**
   - Admit, refer, discharge and observe only changed React state.
   - A server disposition endpoint now persists each action and audit event.

7. **Allergy override audit was browser-local**
   - The regular component saved overrides and audit entries in browser storage.
   - Emergency also called a no-op/browser audit shim.
   - A server allergy override endpoint now validates the actual patient allergy record and requires explicit clinical justification.

8. **Duplicate submissions were insufficiently protected**
   - Prescription and visit APIs lacked stable idempotency keys.
   - Repeated frontend clicks and network retries could create duplicate records.

9. **Approval workflow was partially present but not fully connected**
   - Server action transitions existed, but creation could issue directly without approval for some callers and frontend did not consistently expose the workflow.
   - Intern Doctor is still blocked from direct issue in server policy.

10. **Print and saved database snapshots could differ**
   - Emergency print did not use one server-preserved clinical snapshot and time override consistently.

## Repairs Implemented

- Added visit and prescription idempotency handling.
- Added complete medication field persistence for brand, generic, strength, dose unit, controlled justification, PRN, titration, loading/maintenance doses and infusion values.
- Added prescription clinical snapshot, emergency date/time, allergy warning and allergy override fields.
- Added server-side emergency disposition persistence.
- Added server-side emergency nurse notification persistence with patient, visit, prescription and source-key links.
- Added server allergy override audit endpoint that verifies patient allergies.
- Added explicit emergency PMH, Drug History, vitals, GCS, examination and clinical notes snapshot.
- Preserved effective emergency time override in print and saved data.
- Added frontend submit guards and stable request keys.
- Preserved existing prescription status transition logic and prevented Intern Doctor issuing.
- Updated list/get response mapping for medication and emergency snapshot fields.
- Added full fresh-install SQL definitions and a backward-compatible migration.

## Files Changed

### Frontend

- `source_build/dr.armankabir-main/src/frontend/src/components/UpgradedPrescriptionEMR.tsx`
- `source_build/dr.armankabir-main/src/frontend/src/pages/EmergencyPrescription.tsx`
- `source_build/dr.armankabir-main/src/frontend/src/pages/PatientProfile.tsx`
- `source_build/dr.armankabir-main/src/frontend/src/pages/VisitPage.tsx`
- `source_build/dr.armankabir-main/src/frontend/src/services/prescriptions.ts`
- `source_build/dr.armankabir-main/src/frontend/src/services/visits.ts`
- `source_build/dr.armankabir-main/src/frontend/src/types/index.ts`

### PHP APIs

- `public_html/api/prescriptions/create.php`
- `public_html/api/prescriptions/update.php`
- `public_html/api/prescriptions/action.php`
- `public_html/api/prescriptions/list.php`
- `public_html/api/prescriptions/allergy-override.php`
- `public_html/api/emergency/disposition.php`
- `public_html/api/notifications/create.php`
- `public_html/api/visits/create.php`

## API Changes

- `/api/prescriptions/create.php`
  - Accepts `idempotencyKey`, `emergencyDateTime`, `clinicalSnapshot`, `allergyWarning`, and `allergyOverride`.
  - Returns an existing prescription for the same patient/idempotency key.

- `/api/prescriptions/update.php`
  - Persists emergency snapshot and allergy fields.

- `/api/prescriptions/action.php`
  - Keeps server-authoritative draft, submit, approval, issue, amend and cancel transitions.
  - Extends amendment replacement with IV/IM, brand, titration and controlled fields.

- `/api/prescriptions/allergy-override.php`
  - Validates the actual patient allergy record.
  - Requires drug, allergen and explicit justification.
  - Writes prescription event and authenticated audit log.

- `/api/emergency/disposition.php`
  - Persists admit, refer, discharge and observe actions.
  - Uses patient/visit ownership validation and source-key dedupe.

- `/api/notifications/create.php`
  - Hardened server creation for emergency notifications.
  - Links patient, visit, prescription and source key.
  - Supports authorized clinical/nursing roles and audit logging.

- `/api/visits/create.php`
  - Accepts `idempotencyKey`.
  - Normalizes emergency timestamp values into a valid MariaDB date.
  - Returns an existing visit for identical patient/key retries.

## Database Changes

Fresh-install changes in `database/initial_schema.sql`:

- `prescriptions.idempotency_key`
- `prescriptions.emergency_date_time`
- `prescriptions.clinical_snapshot`
- `prescriptions.allergy_warning`
- `prescriptions.allergy_override`
- `prescription_medications.controlled_justification`
- `prescription_medications.brand_name`
- `visits.idempotency_key`
- Notification visit/prescription/source-key links
- `emergency_dispositions` table

The schema changes are included in `database/initial_schema.sql`.
No separate migration file is required.

## Rollback SQL

```sql
ALTER TABLE visits
    DROP INDEX idx_visits_idempotency,
    DROP COLUMN idempotency_key;

ALTER TABLE notifications
    DROP INDEX uq_notifications_source_key,
    DROP INDEX idx_notif_visit,
    DROP INDEX idx_notif_prescription,
    DROP COLUMN source_key,
    DROP COLUMN prescription_id,
    DROP COLUMN visit_id;

ALTER TABLE prescription_medications
    DROP COLUMN brand_name,
    DROP COLUMN controlled_justification;

ALTER TABLE prescriptions
    DROP INDEX idx_prescriptions_idempotency,
    DROP COLUMN allergy_override,
    DROP COLUMN allergy_warning,
    DROP COLUMN clinical_snapshot,
    DROP COLUMN emergency_date_time,
    DROP COLUMN idempotency_key;

DROP TABLE IF EXISTS emergency_dispositions;
```

Run rollback only after explicitly approved database review and backup.

## Approval and Permission Behavior

- Intern Doctors cannot issue prescriptions.
- Issue requires `issue_prescription`.
- Approval/rejection/request-changes require `approve_prescription`.
- Draft editing remains owner/edit-permission controlled.
- Amend requires `amend_prescription`.
- Cancel requires `cancel_prescription` or creator ownership.
- Allergies require clinical access and patient ownership.
- Emergency dispositions require visit editing/clinical management permission.
- Notifications require clinical scope or authorized nursing/clinical role.

No Student, Accountant, Patient or unrelated role received clinical-write permission.

## Tests Executed

Passed:

- Frontend production build.
- 23 Vitest test files.
- 97 Vitest tests.
- PHP syntax checks for all changed prescription, emergency, notification and visit APIs.
- `authorization_test.php`.
- `admin_role_permission_policy_test.php`.
- `doctor_profile_linking_test.php`.

Not executed:

- Live cPanel/MariaDB prescription workflows.
- Real cross-device emergency notification delivery.
- Live print/PDF visual comparison.
- Live role login matrices.
- Live failed-network retry tests.

These require a configured cPanel database, authenticated accounts and browser/device sessions.

## Remaining Warnings

- The existing interaction database coverage is static and may not cover every drug. Warnings distinguish known configured pairs but do not prove complete clinical safety.
- Allergy matching is a frontend/patient-record check plus server record verification; the server does not maintain a complete external interaction database.
- Migration must be applied before the new columns are queried in production.
- The frontend build reports an outdated Browserslist database warning.
- The full live workflow matrix could not be executed without configured production accounts and a live MariaDB instance.

## cPanel Deployment

1. Back up files and the MariaDB database.
2. Deploy modified PHP APIs and frontend build files.
3. Inspect the production schema to confirm each column/table is absent or already compatible.
4. Obtain explicit approval before applying SQL.
5. Use `database/initial_schema.sql` as the canonical SQL source.
6. Verify the migration by inspecting:
   - prescription idempotency columns
   - medication controlled/brand fields
   - visit idempotency column
   - notification link columns
   - `emergency_dispositions`
7. Clear PHP OPcache and CDN/browser caches.
8. Test regular and emergency creation, approval, amendment, cancellation and print with non-production records.
9. Test one authorized nurse account across two devices.
10. Test unauthorized Student, Accountant and Patient writes receive 403.
11. Confirm no duplicate records are created on retry.
