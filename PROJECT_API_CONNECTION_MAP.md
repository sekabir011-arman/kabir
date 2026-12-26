# API Connection Map

## Frontend access

Frontend service modules call PHP endpoints through `src/lib/apiClient.ts`. API URLs use `/api` relative to the deployed application.

## Endpoint groups

| Group | Frontend usage | Representative PHP endpoints |
|---|---|---|
| Auth | Login/session/logout/recovery | `auth/login.php`, `auth/verify.php`, `auth/logout.php`, `auth/forgot_password.php`, `auth/reset_password.php` |
| Admin | Accounts/roles/audit/navigation | `admin/users/*`, `admin/roles/*`, `admin/audit/*`, `navigation/*` |
| Appointments | Booking and staff management | `appointments/create.php`, `public_create.php`, `list.php`, `update.php`, `delete.php` |
| Patients | Registry and clinical summaries | `patients/list.php`, `get.php`, `create.php`, `update.php`, `timeline.php`, `overview.php` |
| Classroom | Courses, lessons, exams, resources | `classroom/courses/*`, `lessons/*`, `exams/*`, `resources/*`, `students/*` |
| Content | Landing, announcements, testimonials | `frontpage/*`, `announcements/*`, `testimonials/*`, `content/*` |
| Financial | Invoices/payments/refunds | `invoices/*`, `payments/*`, `financial/*`, `investigations/*`, `procedures/*` |
| Clinical | Encounters/notes/vitals/wards | `clinical/*`, `visits/*`, `vitals/*`, `ward-round/*`, `admissions/*`, `prescriptions/*` |
| Notifications/chat | User notifications and conversations | `notifications/*`, `chat/*` |
| Public navigation/footer | Public website structure | `public-navigation/*`, `navigation/*`, `footer/*` |

All 388 PHP source files passed syntax checking. Live HTTP, database, and permission verification remains blocked until a dedicated demo database is available.

