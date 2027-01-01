# Patient Dashboard Source Audit and Repair Report

## Inspection Summary

Audited the Patient Dashboard pages, inner dashboard, shared dashboard types, summary service, API summary endpoint, hooks, patient identity flow, role permissions, investigation handling, storage usage and related patient APIs.

No destructive database operation was executed. No database migration was required for this audit.

## Confirmed Bugs

1. **Missing viewer role defaulted to doctor permissions**
   - `PatientDashboardInner` used `getPermissionsForRole(viewerRole ?? "doctor")`.
   - A missing role therefore inherited full doctor-level frontend permissions.
   - Fixed to use `patient` for patient sessions and deny all unknown/missing roles.

2. **Patient URL identity could override linked patient account**
   - The route-level dashboard accepted `?id=` or a prop and could differ from the authenticated patient account.
   - Patient sessions now ignore supplied route/prop IDs and use `currentPatient.patient_id`.

3. **Investigation failures were rendered as empty**
   - The investigation query used `.catch(() => setCentralInvestigations([]))`.
   - Added loading, API error and Retry states.
   - Genuine zero-result responses now use a separate empty state.
   - Patient identity changes cancel stale investigation state.

4. **Summary endpoint was disconnected**
   - `patientDashboardService.getSummary()` existed but was not used by React Query.
   - Added `usePatientDashboardSummary()` and integrated it with a summary error/Retry state.
   - Existing detailed hooks remain authoritative for detailed UI data.

5. **Summary investigation access was not explicit**
   - Investigations were queried without checking view-results permissions.
   - Patients could receive unreleased investigation metadata.
   - Added view-results permission checks and patient-only released-result filtering.

6. **Summary referral access was not explicitly checked**
   - Referrals were returned when the table existed, without category-specific permission checks.
   - Added view-patient/assigned-patient/all-patient or patient-session guards.

7. **Complaint submission could be browser-only**
   - Complaints were loaded/saved in localStorage and could show success before server persistence.
   - Complaint submit now calls `/api/patients/submissions.php`.
   - Server data refreshes and maps complaint submissions into the dashboard.

8. **Patient switch stale complaint state**
   - Complaint state initialized once and could survive a patient-ID change.
   - Added patient-ID reset and server refresh mapping.

9. **Dashboard mutations did not consistently refresh summary**
   - Patient, visit, prescription and vital mutations only invalidated category queries.
   - Added `patient-dashboard-summary` invalidation for those writes.

10. **Browser-local clinical helpers remained in shared dashboard code**
   - Vaccination, emergency notification and allergy override browser helpers existed.
   - Vaccination and allergy/emergency server APIs from the separate prescription repair are now used by current workflows.
   - Remaining legacy complaint cache is not treated as authoritative; server submissions are primary.

## Permission Fix

`getPermissionsForRole()` now:

- Returns `patient` permissions for patients.
- Returns explicit `super_admin` and `admin` profiles.
- Returns restricted deny-by-default permissions for Accountant and Student.
- Returns restricted permissions for missing, null or unknown roles.
- Does not return doctor permissions when a role is absent.

Patient sessions never receive the frontend patient dashboard role fallback.

## Patient Identity Fix

- Patient portal uses `currentPatient.patient_id`.
- Route `?id=` and component prop IDs are ignored for patient sessions.
- Backend summary forces the patient session ID instead of trusting the supplied ID.
- Existing patient get/list/overview/visit/prescription APIs continue to enforce session ownership or assignment scope.

## Summary API Contract

The summary endpoint returns:

- `patient`
- `current_admission`
- `appointments`
- `latest_vitals`
- `prescriptions`
- `investigations`
- `procedures`
- `referrals`
- `financial`

It is integrated through React Query as a secondary summary refresh. Detailed patient, visit, prescription, vitals, investigations and history hooks remain the source for detailed tabs.

## Investigation UX

The investigations tab now distinguishes:

- Loading
- API error
- Retry
- Genuine empty result

No API failure is presented as an empty clinical record.

## Local Storage Audit

Temporary UI preferences may remain in browser storage.

Clinical data from existing local-only dashboard helpers is no longer the primary authority for:

- Complaints
- Allergy overrides
- Emergency notifications
- Vaccinations

The dashboard still has legacy cache helpers for backwards compatibility and UI migration. They must not be treated as authoritative clinical records.

## Database Changes

No database migration was required.

All summary queries use prepared statements and existing tables. The summary endpoint now checks category permissions and patient visibility.

## API Changes

- Integrated `GET /api/patient-dashboard/summary.php` through `usePatientDashboardSummary()`.
- `/api/patient-dashboard/summary.php`
  - For patient sessions, ignores submitted patient ID and uses session patient ID.
  - Adds investigation view permission checks.
  - Restricts patient investigation metadata to released investigation results.
  - Adds explicit referral category scope checks.
- Complaint submission remains via `POST /api/patients/submissions.php`.

## Files Changed

### Frontend

- `source_build/dr.armankabir-main/src/frontend/src/pages/PatientDashboard.tsx`
- `source_build/dr.armankabir-main/src/frontend/src/components/PatientDashboard.tsx`
- `source_build/dr.armankabir-main/src/frontend/src/hooks/useRolePermissions.tsx`
- `source_build/dr.armankabir-main/src/frontend/src/hooks/useQueries.ts`
- `source_build/dr.armankabir-main/src/frontend/src/components/UpgradedPrescriptionEMR.tsx`

### Backend

- `public_html/api/patient-dashboard/summary.php`

## Tests Executed

Passed:

- Frontend production build.
- 23 Vitest test files.
- 97 Vitest tests.
- PHP syntax check for `patient-dashboard/summary.php`.
- `authorization_test.php`.
- `admin_role_permission_policy_test.php`.

Not executed:

- Live Patient IDOR attempts with authenticated patient accounts.
- Live cross-device dashboard refresh tests.
- Live role-account matrix for all requested roles.
- Desktop/mobile browser visual verification against a running server.

## Remaining Risks

- Some dashboard tabs still contain legacy browser-backed UI/cache fields; live migration should be treated as a follow-up for any clinical helper not yet covered by a server endpoint.
- Live API authorization must be verified with configured cPanel accounts and a database.
- Browser-only medication and pregnancy helpers may exist outside the audited summary flow and require separate migration if they represent permanent clinical records.
- The summary endpoint is integrated as a refresh/overview source, while detailed tabs continue to use their specialized APIs to avoid silently changing response contracts.
