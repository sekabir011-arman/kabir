# Project Complete Audit

## Audit scope

The repository contains a React/Vite frontend under `source_build/dr.armankabir-main/src/frontend`, PHP APIs under `public_html/api`, and SQL setup/migrations under `database` and module migration folders.

## Inventory

| Area | Inventory |
|---|---:|
| Frontend page components | 53 |
| Registered application routes | 37 |
| PHP API source files | 388 |
| SQL migration/schema files | 74 |
| Initial-schema SQL tables | 136 CREATE TABLE statements |
| Demo/seed source files | 2 |

## Public routes

- `/` — landing website
- `/login` — staff, doctor, and administrator login entry
- `/Appointments` — public booking/landing flow
- `/classroom` — public classroom page
- `/MedicalCalculators` — public calculator tools
- `/clinic` — clinic information
- `/reviews` — public review workflow
- `/doctors/$slug` — public doctor profile

## Protected application routes

- `/Dashboard`
- `/Patients`
- `/PatientProfile`
- `/Settings`
- `/Staff/Appointments`
- `/AuditLog`
- `/WardRound`
- `/BedManagement`
- `/Visit`
- `/EmergencyPrescription`
- `/Staff`
- `/AppointmentPayment`
- `/InvestigationPayment`
- `/ProcedurePayment`
- `/TotalIncome`
- `/OtherPayment`
- `/OutstandingBalances`
- `/RegistrarDashboard`
- `/Admin`
- `/Admin/Content`
- `/Admin/Announcements`
- `/Admin/Footer`
- `/Admin/Classroom`
- `/Admin/CV`
- `/Admin/Administration`
- `/Admin/DoctorProfiles`
- `/Admin/Staff`
- `/Admin/Uploads`
- `/Admin/History`
- `/Admin/Archive`
- `/Admin/Roles`
- `/Admin/Audit`
- `/Admin/Settings`
- `/Admin/Navigation`
- `/Admin/PublicNavigation`

## Authentication entry points

1. `/login` — email/password staff and doctor authentication through `/api/auth/login.php`.
2. `/login?portal=admin` — content/admin authentication through `/api/auth/admin_login.php`.
3. Patient authentication — `/api/auth/patients/login.php`, `/verify.php`, and registration APIs.
4. Classroom — `/api/classroom/auth/login.php`, `/signup.php`, `/verify.php`, `/logout.php`.
5. Password recovery — forgot, validate, reset, and staff admin-password endpoints.

Sessions use PHP cookies. The frontend contains no password or token local-storage authentication.

## Main modules

- Administration and RBAC
- Announcements and public content
- Appointments
- Beds and admissions
- Chat and notifications
- Classroom and student enrollment
- Clinic gallery
- Clinical encounters, notes, observations, orders, and progress
- Doctor profiles and CV
- Doctor chambers and schedules
- Investigations and procedures
- Patients and referrals
- Prescriptions
- Public navigation and footer
- Reviews/testimonials
- Staff
- Visits and ward rounds
- Invoices, payments, refunds, and receipts

## Frontend/API connection state

The application uses `src/lib/apiClient.ts` and service modules for PHP API calls. Public and private routes are separated in `routeAccess.ts`, `App.tsx`, and `Sidebar.tsx`.

`/Appointments` is rendered as a public landing-page appointment flow rather than the protected staff appointment page. Staff appointments are served by `/Staff/Appointments`.

## Database relationships

The initial schema is the primary central schema. It defines core users, roles, staff, patients, doctor profiles, chambers, appointments, visits, clinical notes, prescriptions, classroom, invoices, payments, and audit tables.

Major relationships include:

- `users` → `user_roles` → `admin_roles` / central RBAC
- `users` → `doctor_profiles` → `doctor_chambers`
- `users` → `staff_profiles`
- `patients` → `patient_login`
- `patients` → `appointments` → `doctor_profiles` / `doctor_chambers`
- `patients` → `visits` / `prescriptions` / `investigations`
- `classroom_students` → `classroom_enrollment_requests` → `doctor_profiles`
- `doctor_profiles` → classroom courses and content
- `patients` → invoices/payments/receipts

## Findings

### Security and authentication

- `PARTIALLY WORKING`: demo seeding is opt-in and refuses real account overwrite, but actual database login testing is blocked without `DEMO_MODE`, database credentials, and a dedicated demo database.
- `SECURITY ISSUE`: the repository contains `public_html/phpmyadmin`; it must not be deployed in the demo or production environment unless separately protected and patched.
- `PARTIALLY WORKING`: CSRF is used by authentication and many mutation APIs; endpoint-by-endpoint enforcement must be confirmed against an active database.

### Frontend

- `WORKING`: 85 frontend tests pass and the production build passes.
- `BUG`: `npm run typecheck` fails on existing TypeScript errors, including mismatched bigint/number and string/unknown casts in clinical components.
- `NOT TESTABLE`: browser-level UI, upload/download, and login workflows require a running PHP/MySQL environment.

### Backend

- `WORKING`: PHP syntax check passes for all 388 API PHP files.
- `NOT TESTABLE`: endpoint behavior and role/permission enforcement require a live MySQL database.
- `NOT TESTABLE`: SQL migration execution requires a MySQL/MariaDB server and dedicated demo database.

### Demo data

- Verified local seeder creates 34 accounts across all configured login-role variants, 2 doctor profiles, 2 chambers, 2 classroom courses, and financial/learning records.
- Seeder safety is additive and idempotent; real records with matching identities are rejected rather than overwritten.
- Updated seeder preparation adds 2 approved synthetic classroom students and 4 appointment statuses.
- A credential file is excluded from Git and receives restricted permissions.

