# Role Database Relationship Map

## Evidence boundary

This map follows the checked-in [initial_schema.sql](database/initial_schema.sql) and the relevant PHP queries. It does **not** describe an uninspected live database. No production database was queried or changed. SQL migrations found in scope include [006_super_admin_canonical.sql](public_html/api/auth/006_super_admin_canonical.sql); it seeds/protects the canonical Super Admin, not the clinical user roles.

## Identity and authorization

```text
users
 ├─ role (string role used by staff/student sessions)
 ├─ user_roles.user_id → user_roles.role_id → admin_roles.id
 │                                      └→ admin_role_permissions
 │                                           └→ admin_permissions.id
 ├─ doctor_profiles.user_id (nullable, unique FK)
 ├─ classroom_students.user_id (unique FK)
 └─ user_sessions.user_id

admin_accounts (separate administrator identity)
 ├─ admin_account_roles → admin_roles
 ├─ admin_sessions.admin_id
 └─ super_admin_bootstrap_lock.account_id
```

* `users` stores email/password hash, full name, `role`, active/registration/approval status, requested and actual role, email verification timestamp, and audit actor fields. It is not the administrator account table ([initial_schema.sql](database/initial_schema.sql#L981)).
* `admin_roles`/`admin_permissions` are the central role/permission registry; `admin_role_permissions` joins them. `user_roles` links a staff `user_id` to `admin_roles.role_id`, but the checked-in table declares an FK only for `role_id`, not `user_id` ([initial_schema.sql](database/initial_schema.sql#L59), [initial_schema.sql](database/initial_schema.sql#L1159), [initial_schema.sql](database/initial_schema.sql#L1723)).
* `user_permission_overrides` and `admin_permission_overrides` are additional authorization inputs. Backend permission checks can consult per-user overrides ([initial_schema.sql](database/initial_schema.sql#L1710), [middleware.php](public_html/api/auth/middleware.php#L324)).
* The checked-in role seed inserts `super_admin`, `system_admin`, `content_admin`, and `admin`; it does not insert `professor`, `assistant_professor`, `associate_professor`, `consultant_doctor`, `registrar`, `assistant_registrar`, or `intern_doctor` ([initial_schema.sql](database/initial_schema.sql#L1186)). Yet approval and reassignment call `syncUserRoleAssignment()`, which throws when the requested slug is absent ([middleware.php](public_html/api/auth/middleware.php#L267), [approve.php](public_html/api/auth/approve.php#L36), [reassign_role.php](public_html/api/auth/reassign_role.php#L24)). This is a schema-to-workflow dependency, not evidence of live DB contents.
* The canonical administrator identity uses `admin_accounts`/`admin_account_roles`, `admin_sessions`, and the single-row `super_admin_bootstrap_lock`. `isCanonicalSuperAdmin()` checks the session type, role, lock owner, active/approved account, and exactly one active approved Super Admin assignment ([middleware.php](public_html/api/auth/middleware.php#L185), [initial_schema.sql](database/initial_schema.sql#L1136)). This invariant must remain authoritative.

## Doctor identity

```text
users.id  ──< doctor_profiles.user_id (nullable, unique)
doctor_profiles.id ──< appointments.doctor_profile_id
                   ├─< admissions.responsible_doctor_profile_id
                   ├─< visits.responsible_doctor_profile_id
                   └─< classroom_enrollment_requests.doctor_profile_id
```

`doctor_profiles.id` is a separate profile identity; it is not interchangeable with `users.id`. The profile's `user_id` references `users.id`, is nullable and unique. Login returns this profile only if one is linked; staff signup/approval does not create or link it ([initial_schema.sql](database/initial_schema.sql#L1025), [login.php](public_html/api/auth/login.php#L123)).

`appointments` has both `doctor_id → users.id` and required `doctor_profile_id → doctor_profiles.id`; `visits` references a patient, optional appointment, optional responsible doctor profile, and creator user ([initial_schema.sql](database/initial_schema.sql#L1916), [initial_schema.sql](database/initial_schema.sql#L2348)). Admissions similarly store `admitting_doctor → users.id` and `responsible_doctor_profile_id → doctor_profiles.id` ([initial_schema.sql](database/initial_schema.sql#L1752)).

## Student/classroom identities and approvals

```text
users (role='student')
 └─ classroom_students.user_id → users.id
      ├─ requested_doctor_profile_id (nullable; no FK declared here)
      ├─ classroom_enrollment_requests.student_id → classroom_students.id
      │       └─ doctor_profile_id → doctor_profiles.id
      └─ classroom_enrollments.student_id → classroom_students.id
              ├─ course_id → classroom_courses.id
              └─ classroom_lesson_progress.enrollment_id → classroom_enrollments.id
                      └─ lesson_id → classroom_lessons.id
```

There are two separate decisions:

1. **Account approval:** `users.registration_status/approval_status/is_active` and `classroom_students.status`/approval metadata.
2. **Doctor-classroom approval:** `classroom_enrollment_requests.status/is_active`, connecting a classroom student to a specific doctor profile.

`classroom_students.user_id` references `users.id`; `requested_doctor_profile_id` is present but no FK is declared in this table definition. `classroom_enrollment_requests` has declared FKs to `classroom_students`, `doctor_profiles`, and the deciding `users` row. `classroom_enrollments` is a separate actual course enrollment with FKs to classroom student/course; it is not the doctor approval request ([initial_schema.sql](database/initial_schema.sql#L1320), [initial_schema.sql](database/initial_schema.sql#L2093), [initial_schema.sql](database/initial_schema.sql#L3118)).

`classroom_courses` carries `instructor_id` and nullable `doctor_profile_id`, but its checked-in definition has no declared FK for either field ([initial_schema.sql](database/initial_schema.sql#L218)). Lessons and resources are course content; progress references enrollment and lesson. `classroom_access_audit` records actor/profile/student/action/entity/reason but the checked-in definition declares indexes and no FK constraints ([initial_schema.sql](database/initial_schema.sql#L3140)).

There is no `student_records` table in the checked-in SQL. Student identity is `users` plus `classroom_students`; requests and course enrollments are separate tables.

## Patient and clinical records

```text
patients.id
 ├─< appointments.patient_id
 ├─< admissions.patient_id
 │      └─ bed assignment stored as admissions.bed_number (text; no bed FK)
 ├─< visits.patient_id
 │      ├─< clinical_notes.visit_id
 │      └─< prescriptions.visit_id
 ├─< clinical_notes.patient_id
 ├─< prescriptions.patient_id
 ├─< beds.current_patient_id
 └─< patient_login.patient_id → patient_sessions.patient_login_id
```

* `patients` is the normalized patient identity/registration table with register number, demographic/contact fields, patient type/status, allergies and conditions, and creator user ID ([initial_schema.sql](database/initial_schema.sql#L1518)).
* `beds` has a **composite** unique key `(ward, bed_number)` and `current_patient_id → patients.id`. A bed number alone is not a unique identifier ([initial_schema.sql](database/initial_schema.sql#L2043)).
* `admissions` references `patients`, optional admitting user and optional responsible doctor profile. It stores `bed_number` and `ward`, not a bed ID/FK. Its status enum is only `admitted`, `discharged`, or `transferred` ([initial_schema.sql](database/initial_schema.sql#L1752)).
* `visits` references `patients`, optional `appointments`, optional doctor profile, and creator/deleting users. `clinical_notes` references `patients`, optional visits/admissions, author/finalizer/signer/deleter users, and its own prior note for amendments ([initial_schema.sql](database/initial_schema.sql#L2348), [initial_schema.sql](database/initial_schema.sql#L2468)).
* `prescriptions` references patient, optional visit/appointment/admission, draft/prescribing/signing/approval/rejection/creator user identities, and optional doctor profiles ([initial_schema.sql](database/initial_schema.sql#L2863)).
* There is no `patient_records` table in the checked-in SQL. Patient data is split across `patients`, `visits`, `clinical_notes`, `prescriptions`, admissions, appointments, and related tables.

Patient login is a separate record (`patient_login.patient_id → patients.id`) with its own status; `patient_sessions.patient_login_id → patient_login.id` is separate from the staff/student `user_sessions` flow ([initial_schema.sql](database/initial_schema.sql#L2283), [initial_schema.sql](database/initial_schema.sql#L2834)).

## Session and audit storage

* `user_sessions` stores staff and classroom student session tokens; the student login endpoint creates a normal user session with role `student`.
* `admin_sessions` is for administrator content/control sessions. `patient_sessions` is for the patient portal.
* `auth_sessions` is a central token-hash registry used by middleware when present; the middleware also reads the corresponding session table. A central row does not replace the per-account session relation ([initial_schema.sql](database/initial_schema.sql#L164), [initial_schema.sql](database/initial_schema.sql#L1168), [initial_schema.sql](database/initial_schema.sql#L1734), [middleware.php](public_html/api/auth/middleware.php#L60)).
* `audit_logs` relates optional user and patient identities to action/entity/value snapshots. Classroom teacher enrollment decisions additionally write `classroom_access_audit`; student account approval/rejection writes `audit_logs` ([initial_schema.sql](database/initial_schema.sql#L2021), [initial_schema.sql](database/initial_schema.sql#L3140)).
* `user_preferences` stores opaque key/value data by `owner_key`, without a declared FK from the key/value row to clinical entities or an embedded patient-ownership relation ([initial_schema.sql](database/initial_schema.sql#L977)). The PHP preference helper maps every non-personal preference key for `session_type='user'` to the shared owner `clinic:1`, including student user sessions. Since the API exposes the clinic owner without role/permission checks, this is not a record-level patient/clinical ownership boundary; see R-16 in [ROLE_PERMISSION_MISMATCH_REPORT.md](ROLE_PERMISSION_MISMATCH_REPORT.md#r-16).

## Frontend-to-schema divergence

The consultant and intern dashboards read keys from `user_preferences` through a synchronous compatibility cache. Those keys include legacy clinical objects; they are not rows in `patients`, `prescriptions`, or `clinical_notes`. Therefore the dashboard rendering path is not evidence that the normalized clinical records are loaded or synchronized. The source path is [storageAdapter.ts](source_build/dr.armankabir-main/src/frontend/src/lib/storageAdapter.ts#L1) and its server endpoints are `preferences/*`; the normalized schema remains as documented above.


