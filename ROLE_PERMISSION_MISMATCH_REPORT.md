# Role Permission and API Mismatch Report

## Severity scale

* **High** — core role workflow is blocked, access control can be bypassed, or another patient's operational state may be changed.
* **Medium** — visible UI is denied by the server, results are truncated, an audit trail is misattributed, or a stale API implementation is unusable.
* **Low** — misleading filter/contract behavior without evidence of unauthorized access.

Findings below are source-verified. They are not confirmed against a live database or deployed host.

## Findings

### R-01 — Fresh-schema role approval/reassignment fails on missing clinical role rows

**Severity: High (conditional on the checked-in schema being the source schema).**

* **Source/function:** [initial_schema.sql seed](database/initial_schema.sql#L1186), [syncUserRoleAssignment()](public_html/api/auth/middleware.php#L267), [approve.php](public_html/api/auth/approve.php#L36), [reassign_role.php](public_html/api/auth/reassign_role.php#L24).
* **Root cause:** The checked-in `admin_roles` seed contains only `super_admin`, `system_admin`, `content_admin`, and `admin`. Staff approval/reassignment accepts the eight audited clinical/registrar roles and then calls `syncUserRoleAssignment()`. That function throws if the chosen `admin_roles.slug` is missing; the surrounding transaction rolls back.
* **Impact:** On a database created strictly from the checked-in schema, the listed roles cannot complete approval/reassignment, even though their `users.role` strings are supported elsewhere. A live database may have out-of-band rows; this audit did not query it.
* **Recommended fix:** Add the canonical clinical role rows and their least-privilege role-permission mappings in a reviewed migration and the fresh-install schema; verify the seed/migration is idempotent. Do not grant extra clinical permissions to make assignments succeed.

### R-02 — Any ordinary authenticated user can select a doctor profile for classroom enrollment approval

**Severity: High.**

* **Source/function:** [classroomRequireProfileForActor()](public_html/api/classroom/common.php#L32), [requireDoctorAction()](public_html/api/doctor_identity.php#L131), [doctor-approve.php](public_html/api/classroom/students/doctor-approve.php#L9), [doctor-reject.php](public_html/api/classroom/students/doctor-reject.php#L8).
* **Root cause:** For doctor roles, `requireDoctorAction()` checks an active verified account and exact linked profile. Its fallback at line 179 accepts any `session_type=user` actor whose role is not `patient`, and returns the requested profile without checking that the actor is a doctor, owns that profile, or has a classroom-management permission. The classroom approval/rejection endpoints call `requireAuth()` but no additional permission gate. The API policy has no explicit classroom teacher-action rule.
* **Impact:** A student or unrelated staff user with a valid session can provide a published doctor profile ID and target enrollment ID to approve/reject that classroom request, subject to the endpoint's record checks. This defeats doctor ownership.
* **Recommended fix:** Fail closed: only canonical Super Admin or an active, verified doctor-role user linked to the exact profile may act. Keep classroom approval as a distinct bounded permission only if product policy requires it; do not expand clinical roles or let generic non-patient users act.

### R-03 — Student login/session/content checks do not consistently enforce both approvals

**Severity: High when a course enrollment exists.**

* **Source/function:** [classroom/auth/login.php](public_html/api/classroom/auth/login.php#L72), [classroom/auth/verify.php](public_html/api/classroom/auth/verify.php#L20), [classroom/dashboard.php](public_html/api/classroom/dashboard.php#L14), [classroom/lessons/get.php](public_html/api/classroom/lessons/get.php#L10), [classroom/quizzes/get.php](public_html/api/classroom/quizzes/get.php#L34), [classroom/quizzes/submit.php](public_html/api/classroom/quizzes/submit.php#L19), [classroom/progress/save.php](public_html/api/classroom/progress/save.php#L14), [classroomStudentCanAccess()](public_html/api/classroom/common.php#L62).
* **Root cause:** The dashboard checks user active/approved state, `classroom_students.status`, and an approved active `classroom_enrollment_requests` row. Login and verify check the classroom-student status but not the doctor request; lesson, quiz, and progress handlers check approved classroom-student status plus a `classroom_enrollments` course row, but not the second approval. A dual-approval helper exists and is used by resource downloads, but not these endpoints.
* **Impact:** After account approval but before doctor approval, login/verify may return enrolled-course data. If a course enrollment row exists, lesson/quiz/progress access can proceed without a matching approved doctor enrollment request. Dashboard failure is silently ignored in `StudentPortal`, which then renders course names from the login response.
* **Recommended fix:** Apply the same dual-approval helper to login/verify, lesson/quiz/progress and every protected course-content endpoint. Only expose login payload course data after both approvals. Display dashboard errors instead of silently falling back to less-authorized session data. Keep public schedule/exam announcements explicitly public.

### R-04 — Active student registration cannot supply a required doctor classroom

**Severity: High (registration blocked).**

* **Source/function:** [StudentAuthContent.handleSignUp()](source_build/dr.armankabir-main/src/frontend/src/App.tsx#L688), [`/login` student submitSignUp()](source_build/dr.armankabir-main/src/frontend/src/pages/LoginPage.tsx#L140), [PublicClassroomPage](source_build/dr.armankabir-main/src/frontend/src/pages/PublicClassroomPage.tsx#L35), [classroom/auth/signup.php](public_html/api/classroom/auth/signup.php#L22).
* **Root cause:** Both active student forms send `name,email,password,student_id` only. The PHP endpoint requires `doctor_profile_id`. The public classroom selector's “Student Login / Join Classroom” button navigates to `/` without carrying the selected profile ID.
* **Impact:** The active frontend signup payload fails backend required-field validation. It cannot create the student and pending doctor-classroom request from the selected classroom.
* **Recommended fix:** Preserve the selected doctor profile through login/signup navigation and include its ID in the POST; validate it server-side as the endpoint already does.

### R-05 — Student account approval/rejection is permission-based, not hard-bound to canonical Super Admin

**Severity: High policy gap.**

* **Source/function:** [classroom/students/approve.php](public_html/api/classroom/students/approve.php#L15), [classroom/students/reject.php](public_html/api/classroom/students/reject.php#L15), [hasPermission()](public_html/api/auth/middleware.php#L324).
* **Root cause:** These routes call `requirePermission('manage_users')`, not `requireSuperAdmin()`. `hasPermission()` can honor an explicit `user_permission_overrides` allow for a normal user session. The student approval routes are not subject to an explicit canonical-role rule in `auth/policy.php`.
* **Impact:** The code does not enforce the requested invariant that only the bootstrap-locked canonical Super Admin can approve/reject student accounts. The default role matrix may deny ordinary clinical roles, but that is not an equivalent hard boundary.
* **Recommended fix:** Require the canonical Super Admin at the endpoint and retain the bootstrap-lock check. Do not rely on mutable role permissions for this protected approval action.

### R-06 — Student approval list and suspension call an unloaded middleware function

**Severity: High (endpoints fail closed as PHP fatal errors).**

* **Source/function:** [classroom/students/list.php](public_html/api/classroom/students/list.php#L9), [classroom/students/suspend.php](public_html/api/classroom/students/suspend.php#L9), [helpers.php include list](public_html/api/helpers.php#L1).
* **Root cause:** Both files include `config_loader.php` and `helpers.php`, then call `requireSuperAdmin()`; neither includes `auth/middleware.php`, and `helpers.php` does not include it. The call occurs before the endpoint's `try` block.
* **Impact:** The checked-in include graph leaves `requireSuperAdmin()` undefined; PHP syntax lint does not detect this runtime failure. Student list/suspension cannot be relied on to work.
* **Recommended fix:** Explicitly include the auth middleware and exercise both endpoints with a test server, or use a shared endpoint bootstrap that guarantees middleware inclusion.

### R-07 — Bed transfer can clear the wrong bed when bed numbers repeat across wards

**Severity: High (cross-patient data integrity risk).**

* **Source/function:** [beds/transfer.php](public_html/api/beds/transfer.php#L34), [beds schema](database/initial_schema.sql#L2043).
* **Root cause:** The schema uniquely identifies a bed by `(ward, bed_number)`, while the transfer query selects the source with `WHERE bed_number=:number` only. The query does not scope by ward or verify `current_patient_id` matches the admission patient. If another ward has the same bed number, `fetch()` may select that row; the subsequent update clears that bed by ID without a patient predicate.
* **Impact:** A transfer may mark a different patient's bed as cleaning and clear its current patient.
* **Recommended fix:** Resolve the source bed by both admission ward and bed number (or persist a bed FK); lock it and require `current_patient_id` to equal the admission patient before clearing. Preserve the transaction and audit event.

### R-08 — Frontend exposes patient registration/bed controls that backend role defaults deny

**Severity: Medium; backend remains authoritative.**

* **Source/function:** [ROLE_PERMISSIONS](source_build/dr.armankabir-main/src/frontend/src/hooks/useRolePermissions.tsx#L389), [clinicalRolePermissionDefaults()](public_html/api/auth/clinical_role_permissions.php#L36), [patients/create.php](public_html/api/auth/policy.php#L313), [beds/transfer.php policy](public_html/api/auth/policy.php#L379).
* **Root cause:** The frontend gives `canRegisterPatients=true` and `canManageBeds=true` to consultant/professor-family roles (including professor, associate professor, and assistant professor). The backend fallback defaults for those roles grant neither `register_patient` nor `manage_beds`; the central endpoint policy requires those permissions. Registrar has the backend bed-management grant; assistant registrar does not.
* **Impact:** Visible patient registration/bed controls can receive 403 from the API. This is not a reason to broaden clinical permissions.
* **Recommended fix:** Align the UI controls with backend policy or explicitly grant only approved role-specific permissions through reviewed RBAC data. Keep server checks authoritative and test both allowed and forbidden roles.

### R-09 — Registrar admissions list is further restricted to a linked doctor profile

**Severity: Medium to High (registrar dashboard may be empty or denied).**

* **Source/function:** [doctorRoles()](public_html/api/helpers.php#L390), [admissions/list.php ownership filter](public_html/api/admissions/list.php#L50), [RegistrarDashboard](source_build/dr.armankabir-main/src/frontend/src/pages/RegistrarDashboard.tsx#L80), [frontend registrar permissions](source_build/dr.armankabir-main/src/frontend/src/hooks/useRolePermissions.tsx#L355).
* **Root cause:** `registrar` is included in `doctorRoles()`. After `view_admissions` and patient-scope checks, the endpoint requires a unique linked active doctor profile and further filters admissions to that profile's responsible/admitting doctor. The frontend advertises all-admitted-patient access for registrar.
* **Impact:** A registrar without a doctor-profile link gets 403; a linked registrar sees only admissions attributed to that profile rather than all admissions expected by the dashboard.
* **Recommended fix:** Preserve doctor ownership scoping for doctor roles. If registrar operational policy requires all-admission visibility, implement a separate narrow admissions-wide permission/scope for registrar rather than removing the ownership predicate for clinical roles.

### R-10 — Requested pagination exceeds server cap; status filters do not match schema

**Severity: Medium / Low.**

* **Source/function:** [RegistrarDashboard list calls](source_build/dr.armankabir-main/src/frontend/src/pages/RegistrarDashboard.tsx#L80), [getPaginationParams()](public_html/api/helpers.php#L439), [admissions status enum](database/initial_schema.sql#L1764), [registrar filters](source_build/dr.armankabir-main/src/frontend/src/pages/RegistrarDashboard.tsx#L294).
* **Root cause:** The page asks for up to 200 admissions and 500 beds, while the shared API helper caps every page at 100. The UI also offers `pending` and `discharging`, but the schema permits only `admitted`, `discharged`, and `transferred`.
* **Impact:** The UI may show only the first 100 records and unsupported filters return no matching rows. This is not a MySQL syntax error.
* **Recommended fix:** Implement pagination/infinite loading or align requested limits to API contract; replace filters with persisted enum statuses or add an explicit migration/API state model if pending/discharging are required.

### R-11 — Parallel classroom API client and approval page are stale and unusable

**Severity: Medium.**

* **Source/function:** [classroomService.ts](source_build/dr.armankabir-main/src/frontend/src/services/classroomService.ts#L1), [useClassroom.ts](source_build/dr.armankabir-main/src/frontend/src/hooks/useClassroom.ts#L1), [old classroom Index](source_build/dr.armankabir-main/src/frontend/src/pages/admin/classroom/Index.tsx#L25), [old approve handler](source_build/dr.armankabir-main/src/frontend/src/pages/admin/classroom/Index.tsx#L271).
* **Root cause:** The service imports nonexistent `./lib/apiClient`, declares REST-style routes that do not correspond to checked-in PHP endpoint files, and has missing model/type exports. The old approval page uses `window.location.href` (GET) for endpoints that require POST plus CSRF; it is not mounted in the active routes. TypeScript typecheck reports the unresolved client/types/hooks.
* **Impact:** The parallel portal cannot be considered an operational fallback or tested registration/approval UI. The active admin classroom page does not expose student account approval controls.
* **Recommended fix:** Choose one mounted classroom client, route it through the shared `/api` client, use PHP route contracts/methods and CSRF, restore tested types/hooks, and provide a mounted approval UI only after the server authorization boundary is fixed.

### R-12 — Newly approved doctor roles are not automatically linked to a doctor profile

**Severity: Medium (doctor-specific actions fail until separately provisioned).**

* **Source/function:** [auth/register.php](public_html/api/auth/register.php#L47), [auth/approve.php](public_html/api/auth/approve.php#L29), [doctor_profiles schema](database/initial_schema.sql#L1025), [requireDoctorAction()](public_html/api/doctor_identity.php#L157).
* **Root cause:** Signup writes a generic user record; approval updates role/status and `user_roles`, but neither operation creates or links a `doctor_profiles` row. `requireDoctorAction()` also requires an active linked profile and non-empty `email_verified_at` for doctor-role users. The signup insert sets `email_verified_at=NULL`; no verification completion path was found in the reviewed auth routes.
* **Impact:** Approval alone does not prepare a doctor role for profile-owned classroom/clinical actions; such requests can fail with 403/422 until profile linkage and verification are separately completed.
* **Recommended fix:** Document and enforce the profile-link and verification provisioning step, or add it to a reviewed Super-Admin workflow. Do not silently substitute a user ID for a doctor-profile ID.

### R-13 — Student account lifecycle audit rows name the student as the actor

**Severity: Medium (audit integrity).**

* **Source/function:** [approve.php audit call](public_html/api/classroom/students/approve.php#L80), [reject.php audit call](public_html/api/classroom/students/reject.php#L76), [suspend.php audit call](public_html/api/classroom/students/suspend.php#L66), [logAudit() signature](public_html/api/helpers.php#L559).
* **Root cause:** These endpoints pass the target student's `user_id` as `logAudit()`'s first (`user_id`/actor) argument. The approving/rejecting/suspending actor is available as `$admin` in approve/reject, but not passed; suspension uses the literal `"admin"` only in metadata.
* **Impact:** `audit_logs.user_id` attributes account lifecycle events to the subject rather than the actor, undermining attribution and incident review.
* **Recommended fix:** Pass the authenticated administrator ID as actor and retain target student ID in entity fields/metadata. Add tests that assert both actor and subject.

### R-14 — Doctor approval query has an unparenthesized OR

**Severity: Low to Medium (false denial, not an observed authorization bypass).**

* **Source/function:** [doctor-approve.php](public_html/api/classroom/students/doctor-approve.php#L21).
* **Root cause:** The predicate is `cer.id=:id OR cer.student_id=:student_id AND cer.doctor_profile_id=:doctor_profile_id`; SQL evaluates `AND` before `OR`. The endpoint later compares the fetched profile ID and denies a mismatch, so this source alone does not prove cross-profile update.
* **Impact:** When the caller supplies a student ID that collides with another enrollment row's ID, the first OR branch may select the wrong row and produce a false 403 instead of finding the intended request.
* **Recommended fix:** Parenthesize the alternatives as `(cer.id=:id OR cer.student_id=:student_id) AND cer.doctor_profile_id=:doctor_profile_id` and add collision cases to tests.

### R-15 — `/login` staff portal rejects every audited non-student role after assignment

**Severity: Medium (duplicate sign-in path inconsistency).**

* **Source/function:** [doctorRoles()](public_html/api/helpers.php#L390), [LoginPage.submitSignIn()](source_build/dr.armankabir-main/src/frontend/src/pages/LoginPage.tsx#L80), [auth/login.php portal check](public_html/api/auth/login.php#L49), [home StaffAuthContent](source_build/dr.armankabir-main/src/frontend/src/App.tsx#L1078).
* **Root cause:** All seven audited non-student roles are members of `doctorRoles()`. `/login` sends `portal="staff"` for its Staff option, and `auth/login.php` rejects that portal when the stored role is in `doctorRoles()`. The home-page staff tab instead uses portal `all`; `/login`'s Doctor option uses portal `doctor`.
* **Impact:** After approval, registrar/professor-family users signing in through `/login`'s Staff portal receive invalid credentials despite a valid account. The UI has a working alternate portal, but the role/category presentation is inconsistent.
* **Recommended fix:** Align frontend portal choices with final role classification or make the backend's portal policy unambiguous; add tests for each final role on both `/login` and home-modal paths. Do not weaken account approval or role checks.

### R-16 — Any authenticated user session can access clinic-wide preference data

**Severity: High (cross-role access to clinical-looking data and shared writes).**

* **Source/function:** [student login session creation](public_html/api/classroom/auth/login.php#L105), [getAuthUser() user-session lookup](public_html/api/auth/middleware.php#L73), [preferenceOwner()](public_html/api/preferences/bootstrap.php#L129), [preferenceOwners()](public_html/api/preferences/bootstrap.php#L164), [preferences/list.php](public_html/api/preferences/list.php#L13), [preferences/set.php](public_html/api/preferences/set.php#L17), [legacy key consumers](source_build/dr.armankabir-main/src/frontend/src/pages/dashboards/ConsultantDashboard.tsx#L76).
* **Root cause:** Classroom students receive ordinary `user_sessions`, which `getAuthUser()` returns with `session_type='user'`. The preference API endpoints require authentication but no role or permission. For any `user` session, every non-personal key maps to `clinic:1`; `preferences/list.php` selects the clinic owner and returns its values, while `set.php` writes there. The frontend uses keys such as `patients_*` and `prescriptions_*` for clinical-looking dashboard data.
* **Impact:** An approved student or other authenticated user account can request the shared preference list and write shared compatibility keys without a clinical permission or patient-ownership check. This exposes or alters shared data regardless of the caller's clinical role. This is established by the source contract; no live request or database contents were tested.
* **Recommended fix:** Do not expose the clinic-wide compatibility store to student or otherwise unauthorized sessions. Enforce role/permission checks server-side and move patient/clinical records to domain endpoints with record-level ownership/scope checks. Do not treat a frontend role gate as authorization.

### R-17 — Student registration writes multiple rows without a transaction

**Severity: Medium (partial account state on failure).**

* **Source/function:** [classroom/auth/signup.php new-account path](public_html/api/classroom/auth/signup.php#L163).
* **Root cause:** The new-account path inserts `users`, then `classroom_students`, then `classroom_enrollment_requests`, and finally logs the audit event without wrapping the writes in a transaction. The rejected-account re-registration path also performs multiple related writes before returning.
* **Impact:** A later SQL/audit failure can leave a pending user without its classroom student/request row, or leave partially reset re-registration state. No DB failure was induced during this audit.
* **Recommended fix:** Enclose each related account/student/request transition in a transaction and roll back on any failure; verify audit semantics and exercise rollback cases against a disposable database.

## Other verified architecture mismatches

* `StudentPortal` silently ignores dashboard API errors and falls back to courses from login response ([App.tsx](source_build/dr.armankabir-main/src/frontend/src/App.tsx#L861)). This makes the UI appear successful when the stricter authorization endpoint denies access.
* Clinician/intern dashboard clinical-looking data is loaded from `user_preferences` compatibility keys rather than the normalized clinical endpoints/tables. It is not proof that canonical patient/clinical data is synced; see R-16 for the shared-owner authorization boundary.
* No confirmed malformed SQL syntax was established by source review. The PHP parser checks passed, but SQL statements were not run against MySQL. The `bed_number` and OR-precedence problems above are query correctness/ownership issues, not syntax errors.

## Routing and production boundary

The root `.htaccess` blocks requests under `/public_html/` and calls that nested subtree a stale copy ([.htaccess](public_html/.htaccess#L29)). The repository cannot establish cPanel's actual document root, rewrite configuration, or deployed files. Neither `public_html/api` nor `public_html/public_html/api` was deleted or modified.
