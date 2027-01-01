# Role Registration and Approval Flow

## Boundaries

This is a source-only state-machine description. It does not create accounts, modify a database, or verify deployed cPanel routing. The canonical Super Admin bootstrap lock is a security invariant and must not be weakened.

## Staff/doctor roles

Roles covered: `professor`, `assistant_professor`, `associate_professor`, `consultant_doctor`, `registrar`, `assistant_registrar`, and `intern_doctor`.

```text
Home modal or /login registration
      │ POST /api/auth/register.php
      ▼
users.role = doctor|staff (generic)
requested_category = requested title/category
actual_role = NULL
registration_status = pending
approval_status = pending
is_active = 0
email_verified_at = NULL
      │
      ├─ login before approval → 403 pending
      │
      ▼ canonical Super Admin
POST /api/auth/approve.php {user_id, role}
      │ role must be in staffRoles(); `admin` excluded
      ▼
users.role/actual_role = final role
registration_status/approval_status = approved
is_active = 1
user_roles synchronized to admin_roles
      │
      ├─ login → user_sessions cookie
      ├─ verify → active approved user/profile response
      └─ reassign → POST /api/auth/reassign_role.php {user_id, role}
          (canonical Super Admin; updates users.role + user_roles)
```

### Frontend registration differences

* The home `/` doctor form requests the generic `doctor` role; its staff form offers a role dropdown that includes the audited role values.
* The separate `/login` registration page submits `account_type` and `requested_category`; its doctor path requests `Doctor`, while its staff categories are Receptionist, Nurse, Medical Assistant, and Other Authorized Staff. It does not offer the professor/registrar categories.
* Both paths share `/api/auth/register.php`, which persists the initial role as `doctor` or `staff`, not the final title. The final role is assigned by the approval endpoint.
* After role assignment, all seven audited non-student roles appear in PHP `doctorRoles()`. `/login`'s Staff sign-in sends `portal="staff"` and is rejected by `auth/login.php` for these roles; users must choose Doctor there. The home modal sends `portal="all"` from its staff tab, so its behavior differs.
* Neither registration nor approval creates/links a `doctor_profiles` record. Doctor-role actions that call `requireDoctorAction()` later require an active linked profile; that guard also checks `email_verified_at`. The checked-in signup inserts a null verification timestamp. Treat profile-linking/verification as a separate provisioning prerequisite until an audited workflow establishes otherwise.

### Staff transition details

| Transition | Source contract | State / side effect |
|---|---|---|
| Register | `POST /api/auth/register.php` requires `email,password,full_name`; optional requested fields include role/category, phone, specialization, designation, degree, department, hospital, BMDC number. CSRF and IP rate limit apply. | Creates inactive pending `users` row and audit event. |
| Login while pending | `POST /api/auth/login.php` requires email/password; portal may be doctor/staff/all. CSRF and login rate limit apply. | Returns 403 for pending, rejected, suspended, deactivated, or inactive accounts. |
| Approve | `POST /api/auth/approve.php` requires `user_id`, optional final `role`; calls `requireSuperAdmin()`. | Transaction updates account status and role, synchronizes `user_roles`, logs approval, commits. |
| Reassign | `POST /api/auth/reassign_role.php` requires `user_id,role`; calls `requireSuperAdmin()`. | Transaction changes `users.role`, synchronizes `user_roles`, logs change, commits. Session tokens are not inherently revoked by this endpoint; session verification/permission checks re-read current identity. |
| Verify | `GET /api/auth/verify.php`. | Requires staff session; rejects non-approved/inactive accounts. |
| Revoke current account sessions | `POST /api/auth/logout-all.php`. | Revokes all sessions for the authenticated account and clears current cookie; logs logout-all event. |
| Suspend/reactivate/deactivate | `POST /api/staff/status.php` requires an action (`suspend`, `reactivate`, `deactivate`) and permission `staff.suspend`. | Updates users status/is_active; inactive status deletes user_sessions. This is a separate lifecycle endpoint, not a registration approval substitute. |

**Schema blocker:** The checked-in `initial_schema.sql` seeds no audited clinical/registrar slugs in `admin_roles`. `approve.php`/`reassign_role.php` call `syncUserRoleAssignment()`, which throws for a missing slug and rolls back the transaction. This is confirmed for a database built only from the checked-in seed, not for an unqueried live database. See [ROLE_PERMISSION_MISMATCH_REPORT.md](ROLE_PERMISSION_MISMATCH_REPORT.md#r-01).

## Student account plus doctor-classroom approval

Student access has two independent gates; neither should be collapsed into a single boolean:

```text
Student submits:
  name, email, password, student_id, doctor_profile_id
      │
      ├─ users: role=student, registration_status=pending,
      │         approval_status=pending, is_active=0
      ├─ classroom_students: status=pending,
      │         requested_doctor_profile_id=selected profile
      └─ classroom_enrollment_requests: status=pending, is_active=1
             │
             ├─ Gate A: canonical Super Admin approves account
             │   classroom_students.status=approved
             │   users.registration_status/approval_status=approved
             │   users.is_active=1
             │
             └─ Gate B: owning doctor approves classroom request
                 classroom_enrollment_requests.status=approved
                 is_active=1
                    │
                    ▼
               Student may enter the requested classroom
```

### Student transition matrix

| Step | Endpoint / required input | Source effects and current behavior |
|---|---|---|
| Signup | `POST /api/classroom/auth/signup.php` with `name,email,password,student_id,doctor_profile_id`; selected doctor must be published/available. | Writes `users`, `classroom_students`, and `classroom_enrollment_requests`. The new-account writes are not enclosed in a transaction. Both active frontend registration forms omit `doctor_profile_id`, and the public classroom selection is discarded when navigating to login/signup. |
| Login before Gate A | `POST /api/classroom/auth/login.php` with email/password. | Pending/rejected/suspended classroom-student status is denied. It creates a normal user session only for approved classroom student records. |
| Gate A account approval | `POST /api/classroom/students/approve.php` with `student_id` (the classroom_students row ID). | Updates classroom-student and users approval state and writes an audit event. It currently requires `manage_users`, not the explicit canonical Super Admin guard. |
| Gate A rejection | `POST /api/classroom/students/reject.php` with `student_id,reason`. | Marks classroom student and user rejected/inactive; re-registration can reset the matching records and enrollment request. It currently requires `manage_users`, not a hard canonical guard. |
| Gate A suspension | `POST /api/classroom/students/suspend.php` with `student_id`. | Intended to set classroom status suspended and users inactive. In the checked-in file, `requireSuperAdmin()` is called without loading middleware, so the endpoint cannot be treated as working. |
| Gate B teacher approval | `POST /api/classroom/students/doctor-approve.php` with enrollment/student ID, doctor profile ID, optional reason. | Intended to set enrollment request approved and add `classroom_access_audit`; the current actor/profile fallback allows any ordinary authenticated non-patient user to choose a profile. |
| Gate B rejection/revocation | `POST /api/classroom/students/doctor-reject.php` with ID, profile, optional reason/action. | Sets request rejected/revoked and inactive and writes `classroom_access_audit`; it shares the overly permissive profile actor helper. |
| Dashboard | `GET /api/classroom/dashboard.php`. | Enforces both approval gates and returns courses, progress, exam schedule, announcements, quiz summaries. |
| Session restore | `GET /api/classroom/auth/verify.php`. | Checks classroom student status only and returns course enrollment rows; it does not enforce Gate B. |

### Rejection and re-registration

The student signup endpoint supports re-registration when the prior `users.registration_status` is `rejected`. It resets the user to pending/inactive, updates or creates the classroom student row, and upserts the same student/profile request to pending. It checks student ID uniqueness. These separate SQL writes are not protected by one transaction; partial failure can leave inconsistent state.

### Approval controls currently mounted

The active app mounts `ClassroomManagementPage` for classroom course/exam administration, but no active route was found for the older student approval list. `pages/admin/classroom/Index.tsx` references a missing `useListStudents` hook and its approve/reject handlers navigate with GET, while the PHP endpoints require POST. The active student-account approval and doctor-classroom approval flow therefore lacks a verified, mounted frontend workflow.

## Session and Super Admin invariants

* Student sessions use `user_sessions` and role `student`; they are not a separate classroom session table.
* Staff session restore checks active/approved status. Reassignment changes role mappings but does not, by itself, call logout-all.
* Canonical Super Admin protection remains rooted in the administrator session, `super_admin` role, bootstrap-lock account match, active/approved status, and exactly one Super Admin assignment. Staff `users.role='admin'` is not an equivalent authority.
* Student account approval, role approval, role reassignment, and website Super Admin bootstrap are distinct operations. Do not authorize one through a broad ordinary-admin or clinical permission.
