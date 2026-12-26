# Login and Role Inventory

## Roles

- Administrator / super administrator
- Doctor
- Patient
- Nurse
- Accountant
- Registrar
- Staff
- Student
- Content administrator

## Entry points

| Portal | Route/API | Identity | Password storage |
|---|---|---|---|
| Staff/doctor | `/login` + `/api/auth/login.php` | Email | `password_hash` in `users.password_hash` |
| Administrator | `/login?portal=admin` + `/api/auth/admin_login.php` | Username | `password_hash` in `admin_accounts.password_hash` |
| Patient | `/login` or patient login UI + `/api/auth/patients/login.php` | Phone/register identity | `password_hash` in `patient_login.password_hash` |
| Classroom student | `/classroom` / student login + `/api/classroom/auth/login.php` | Email/student ID | `password_hash` in `users.password_hash` |
| Password recovery | `/api/auth/forgot_password.php`, validate/reset | Email | Single-use reset token flow |

The demo seeder creates at least two accounts for every existing login-role variant:

- 2 administrator accounts
- 2 content administrator accounts
- 2 doctor accounts
- 2 consultant doctor accounts
- 2 medical officer accounts
- 2 intern doctor accounts
- 2 assistant professor accounts
- 2 associate professor accounts
- 2 professor accounts
- 2 nurse accounts
- 2 accountant accounts
- 2 registrar accounts
- 2 assistant registrar accounts
- 2 staff accounts
- 2 receptionist accounts
- 2 patient accounts
- 2 classroom student accounts

Demo account credentials are generated only after a dedicated demo database is configured and the seeder runs successfully. No plaintext passwords are committed.

