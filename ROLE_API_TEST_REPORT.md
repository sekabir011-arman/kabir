# Role API Regression Test Report

## Test safety and result interpretation

No real accounts were created, no production database or API was contacted, and no deployment was performed. The repository does not provide a verified disposable database fixture for end-to-end account lifecycle tests. Therefore **no endpoint is claimed to work**. Items marked `NOT RUN` are not passed tests; they require an isolated staging database and test identities.

## Executed local checks

| Check | Result | What it proves / does not prove |
|---|---|---|
| `php public_html/api/tests/authorization_test.php main suite` | **PASS** — “MAIN authorization checks passed.” | Static policy/permission assertions with local stubs. It covers professor, assistant professor, associate professor, consultant doctor, registrar, assistant registrar, and intern doctor default permission cases. It does not contact PHP endpoints, MySQL, or test the student role. |
| `php -l` on 29 traced auth/classroom/preferences/dashboard/patient/admission/bed PHP files | **PASS** — no syntax errors. | PHP parser syntax only. It does not detect the unloaded `requireSuperAdmin()` calls in classroom student list/suspend, evaluate runtime includes, or execute SQL. |
| Focused Vitest: `LoginPage.test.tsx`, `services/admissions.test.ts`, `lib/routeAccess.test.ts` | **PASS** — 3 files, 8 tests. | Existing frontend unit tests only. No role lifecycle or HTTP/browser integration test was present in the selected tests. |
| `npm run typecheck` | **FAIL** — 527 TypeScript diagnostics. | Existing frontend tree does not currently type-check. Relevant classroom diagnostics include unresolved `services/classroomService.ts` API-client import and types, missing classroom exports/hooks, and `storageAdapter.ts`'s `Promise<unknown>`/`Promise<void>` mismatch. The report does not attribute unrelated errors to this audit. |
| Live PHP/API + MySQL request/response tests | **NOT RUN** | No staging URL/database credentials or disposable test fixture was established. |
| Production/cPanel document-root routing test | **NOT RUN** | Repository `.htaccess` is not proof of deployed routing. |

The typecheck diagnostics include, among others, `src/services/classroomService.ts(1,55)` unresolved `./lib/apiClient`, missing `Lesson`/status/enrollment types, `src/hooks/useClassroom.ts(2,10)` missing exports, `src/pages/admin/classroom/Index.tsx(25,58)` missing `useListStudents`, `src/pages/student/Dashboard.tsx(19,42)` missing `useStudentDashboard`, and `src/lib/storageAdapter.ts(58,3)` returning the wrong Promise type.

## Per-role regression matrix

Each cell below is the requested live regression case. The static authorization test is not a substitute for these tests.

| Role | Signup | Login before approval | Login after approval | Session verify | Dashboard render/data | Allowed API | Forbidden API | Reassign role | Session revoke | Suspend/deactivate |
|---|---|---|---|---|---|---|---|---|---|---|
| `professor` | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN |
| `assistant_professor` | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN |
| `associate_professor` | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN |
| `consultant_doctor` | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN |
| `registrar` | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN |
| `assistant_registrar` | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN |
| `intern_doctor` | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN |
| `student` | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN | NOT RUN |

Source review predicts staff pending login is denied with 403 and that staff verification requires an approved active account. It also finds a checked-in-schema role-row gap that may make approval/reassignment roll back. These are static observations, not outcomes from the matrix.

## Student-specific regression matrix

| Scenario requested | Status | Source observation (not a test result) |
|---|---|---|
| Doctor classroom selection | NOT RUN | Public page can select `doctor_profile_id`, but its Join button does not carry the selection to signup. |
| Super Admin account approval | NOT RUN | API exists, but it is permission-gated with `manage_users` rather than a hard canonical Super Admin guard; list/suspend source also has missing middleware inclusion. No active approval UI was found. |
| Doctor classroom approval | NOT RUN | API exists; actor/profile fallback allows any ordinary authenticated non-patient account to select a profile. No active approval UI was found. |
| Access before both approvals | NOT RUN | Dashboard enforces both gates, but login/verify and lesson/quiz/progress access do not consistently check the doctor approval. StudentPortal silently ignores dashboard failure and can render login-response course names. |
| Access to shared preference endpoints | NOT RUN | Source review shows an authenticated student user session meets `requireAuth()` and receives the `clinic:1` owner for non-personal keys; `/preferences/list.php` and `set.php` have no role/permission check. This is a source finding, not a live request result. |
| Rejection and re-registration | NOT RUN | Signup endpoint supports rejected-account reapplication and upserts the request. The multi-table operation is not transactional. |
| Course access | NOT RUN | Active course detail endpoint is public for published courses; login payload and dashboard use distinct course enrollment records. |
| Lesson access | NOT RUN | Lesson endpoint requires approved classroom-student status and a course enrollment, but not an approved doctor-classroom request. |
| Resource access | NOT RUN | `classroom/resources/download.php` calls `classroomStudentCanAccess()` for student downloads, which checks both account and doctor-classroom approval. This source check is not a runtime denial test. |
| Exam access | NOT RUN | Public schedule/exam data is intentionally returned only where marked public; the student dashboard has a separate authenticated query. Neither path was exercised. |
| Quiz/progress access | NOT RUN | Quiz and progress handlers check approved classroom-student status and course enrollment but omit the second approval helper. No request was sent. |

## Suggested safe integration-test prerequisites

Before running the `NOT RUN` cases, establish a disposable staging environment with:

1. A database cloned from the current migration chain (not production), with clinical role seeds verified.
2. One synthetic identity per audited role and separate student identities for each approval state.
3. A published doctor profile owned by a synthetic doctor, one classroom course, one existing course enrollment, and non-public test resource/quiz fixtures.
4. A reset/cleanup plan that does not touch real accounts or the canonical Super Admin.
5. HTTP-level assertions for status, response envelope, DB row transitions, permissions, CSRF, audit actor/subject, session revocation, and patient/bed ownership.

Do not use the canonical Super Admin credentials or mutate the production bootstrap lock. Verify the deployed document root independently before treating either API tree as production-active or removing a duplicate.
