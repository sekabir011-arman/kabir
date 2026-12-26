 # Demo User Login and Test Guide

This roster reflects the accounts defined by `scripts/seed_demo.php`. It lists
synthetic login identities, not database-generated numeric row IDs.

## Before testing

1. Use only a dedicated demo database. Never enable demo seeding against production.
2. Configure the database and `DEMO_MODE=true` as described in
   [DEMO_DEPLOYMENT_GUIDE.md](./DEMO_DEPLOYMENT_GUIDE.md).
3. Run `php scripts/seed_demo.php seed`.
4. Read the generated temporary passwords from the protected credential file
   configured by `DEMO_CREDENTIAL_FILE` (default:
   `DEMO_VERSION_LOGIN_CREDENTIALS.txt` at the repository root). It is created
   with file permissions `0600`; do not commit, upload, or paste it into chat.
5. Use the actual `DEMO_APP_URL` configured for the environment. The URL shown
   in `.env.demo.example` is only an example.

At the time this guide was prepared, database credentials were not configured
in the workspace, so the accounts and passwords have not been generated or
verified here. The email domains ending in `.example.invalid` are deliberately
non-deliverable.

## Login routes

| Account type | Login route | Login identity |
|---|---|---|
| Administrator / content administrator | `/login?portal=admin` | Demo login ID (username) |
| Doctor accounts | `/login?portal=doctor` | Email |
| Staff-role accounts | `/login?portal=staff` | Email |
| Patient | `/login?portal=patient` | Phone number or register number, as accepted by the patient login form |
| Classroom student | `/login?portal=student` (classroom entry: `/classroom`) | Email or student ID |

Use the password paired with each ID in the protected credential file. Never
use a shared or guessed password.

## Account roster

| # | Demo login ID | Email / login identity | Phone | Role | Login route |
|---:|---|---|---|---|---|
| 1 | `DEMO-ADMIN-01` | `demo.admin01@example.invalid` (username: `DEMO-ADMIN-01`) | — | Administrator | `/login?portal=admin` |
| 2 | `DEMO-ADMIN-02` | `demo.admin02@example.invalid` (username: `DEMO-ADMIN-02`) | — | Administrator | `/login?portal=admin` |
| 3 | `DEMO-CONTENT-ADMIN-01` | `demo.contentadmin01@example.invalid` (username: `DEMO-CONTENT-ADMIN-01`) | — | Content administrator | `/login?portal=admin` |
| 4 | `DEMO-CONTENT-ADMIN-02` | `demo.contentadmin02@example.invalid` (username: `DEMO-CONTENT-ADMIN-02`) | — | Content administrator | `/login?portal=admin` |
| 5 | `DEMO-DOCTOR-01` | `demo.doctor01@example.invalid` | `8801700001001` | Doctor (Cardiology) | `/login?portal=doctor` |
| 6 | `DEMO-DOCTOR-02` | `demo.doctor02@example.invalid` | `8801700001002` | Doctor (Neurology) | `/login?portal=doctor` |
| 7 | `DEMO-PATIENT-01` | Register: `DEMO-PATIENT-01` | `8801800002001` | Patient | `/login?portal=patient` |
| 8 | `DEMO-PATIENT-02` | Register: `DEMO-PATIENT-02` | `8801800002002` | Patient | `/login?portal=patient` |
| 9 | `DEMO-NURSE-01` | `demo.nurse01@example.invalid` | `8801700003001` | Nurse | `/login?portal=staff` |
| 10 | `DEMO-NURSE-02` | `demo.nurse02@example.invalid` | `8801700003002` | Nurse | `/login?portal=staff` |
| 11 | `DEMO-ACCOUNTANT-01` | `demo.accountant01@example.invalid` | `8801700003003` | Accountant | `/login?portal=staff` |
| 12 | `DEMO-ACCOUNTANT-02` | `demo.accountant02@example.invalid` | `8801700003004` | Accountant | `/login?portal=staff` |
| 13 | `DEMO-REGISTRAR-01` | `demo.registrar01@example.invalid` | `8801700003005` | Registrar | `/login?portal=staff` |
| 14 | `DEMO-REGISTRAR-02` | `demo.registrar02@example.invalid` | `8801700003006` | Registrar | `/login?portal=staff` |
| 15 | `DEMO-ASSISTANT-REGISTRAR-01` | `demo.assistant.registrar01@example.invalid` | `8801700003007` | Assistant Registrar | `/login?portal=staff` |
| 16 | `DEMO-ASSISTANT-REGISTRAR-02` | `demo.assistant.registrar02@example.invalid` | `8801700003008` | Assistant Registrar | `/login?portal=staff` |
| 17 | `DEMO-STAFF-01` | `demo.staff01@example.invalid` | `8801700003009` | Staff | `/login?portal=staff` |
| 18 | `DEMO-STAFF-02` | `demo.staff02@example.invalid` | `8801700003010` | Staff | `/login?portal=staff` |
| 19 | `DEMO-RECEPTION-01` | `demo.reception01@example.invalid` | `8801700003011` | Reception | `/login?portal=staff` |
| 20 | `DEMO-RECEPTION-02` | `demo.reception02@example.invalid` | `8801700003012` | Reception | `/login?portal=staff` |
| 21 | `DEMO-MEDICAL-OFFICER-01` | `demo.medical.officer01@example.invalid` | `8801700003013` | Medical Officer | `/login?portal=staff` |
| 22 | `DEMO-MEDICAL-OFFICER-02` | `demo.medical.officer02@example.invalid` | `8801700003014` | Medical Officer | `/login?portal=staff` |
| 23 | `DEMO-INTERN-DOCTOR-01` | `demo.intern.doctor01@example.invalid` | `8801700003015` | Intern Doctor | `/login?portal=staff` |
| 24 | `DEMO-INTERN-DOCTOR-02` | `demo.intern.doctor02@example.invalid` | `8801700003016` | Intern Doctor | `/login?portal=staff` |
| 25 | `DEMO-CONSULTANT-DOCTOR-01` | `demo.consultant.doctor01@example.invalid` | `8801700003017` | Consultant Doctor | `/login?portal=doctor` |
| 26 | `DEMO-CONSULTANT-DOCTOR-02` | `demo.consultant.doctor02@example.invalid` | `8801700003018` | Consultant Doctor | `/login?portal=doctor` |
| 27 | `DEMO-ASSISTANT-PROFESSOR-01` | `demo.assistant.professor01@example.invalid` | `8801700003019` | Assistant Professor | `/login?portal=doctor` |
| 28 | `DEMO-ASSISTANT-PROFESSOR-02` | `demo.assistant.professor02@example.invalid` | `8801700003020` | Assistant Professor | `/login?portal=doctor` |
| 29 | `DEMO-ASSOCIATE-PROFESSOR-01` | `demo.associate.professor01@example.invalid` | `8801700003021` | Associate Professor | `/login?portal=doctor` |
| 30 | `DEMO-ASSOCIATE-PROFESSOR-02` | `demo.associate.professor02@example.invalid` | `8801700003022` | Associate Professor | `/login?portal=doctor` |
| 31 | `DEMO-PROFESSOR-01` | `demo.professor01@example.invalid` | `8801700003023` | Professor | `/login?portal=doctor` |
| 32 | `DEMO-PROFESSOR-02` | `demo.professor02@example.invalid` | `8801700003024` | Professor | `/login?portal=doctor` |
| 33 | `DEMO-STUDENT-01` | `demo.student1@example.invalid` | — | Classroom student | `/login?portal=student` |
| 34 | `DEMO-STUDENT-02` | `demo.student2@example.invalid` | — | Classroom student | `/login?portal=student` |

## Test checklist

Complete one row for every account. Test authorization using the account role,
not the display name or job title.

| Demo login ID | Credential located (yes/no) | Login succeeds | Correct role / landing page | Allowed actions tested | Denied actions return 403 | Logout / account switch |
|---|---|---|---|---|---|---|
| `DEMO-ADMIN-01` |  |  |  |  |  |  |
| `DEMO-ADMIN-02` |  |  |  |  |  |  |
| `DEMO-CONTENT-ADMIN-01` |  |  |  |  |  |  |
| `DEMO-CONTENT-ADMIN-02` |  |  |  |  |  |  |
| `DEMO-DOCTOR-01` |  |  |  |  |  |  |
| `DEMO-DOCTOR-02` |  |  |  |  |  |  |
| `DEMO-PATIENT-01` |  |  |  |  |  |  |
| `DEMO-PATIENT-02` |  |  |  |  |  |  |
| `DEMO-NURSE-01` |  |  |  |  |  |  |
| `DEMO-NURSE-02` |  |  |  |  |  |  |
| `DEMO-ACCOUNTANT-01` |  |  |  |  |  |  |
| `DEMO-ACCOUNTANT-02` |  |  |  |  |  |  |
| `DEMO-REGISTRAR-01` |  |  |  |  |  |  |
| `DEMO-REGISTRAR-02` |  |  |  |  |  |  |
| `DEMO-ASSISTANT-REGISTRAR-01` |  |  |  |  |  |  |
| `DEMO-ASSISTANT-REGISTRAR-02` |  |  |  |  |  |  |
| `DEMO-STAFF-01` |  |  |  |  |  |  |
| `DEMO-STAFF-02` |  |  |  |  |  |  |
| `DEMO-RECEPTION-01` |  |  |  |  |  |  |
| `DEMO-RECEPTION-02` |  |  |  |  |  |  |
| `DEMO-MEDICAL-OFFICER-01` |  |  |  |  |  |  |
| `DEMO-MEDICAL-OFFICER-02` |  |  |  |  |  |  |
| `DEMO-INTERN-DOCTOR-01` |  |  |  |  |  |  |
| `DEMO-INTERN-DOCTOR-02` |  |  |  |  |  |  |
| `DEMO-CONSULTANT-DOCTOR-01` |  |  |  |  |  |  |
| `DEMO-CONSULTANT-DOCTOR-02` |  |  |  |  |  |  |
| `DEMO-ASSISTANT-PROFESSOR-01` |  |  |  |  |  |  |
| `DEMO-ASSISTANT-PROFESSOR-02` |  |  |  |  |  |  |
| `DEMO-ASSOCIATE-PROFESSOR-01` |  |  |  |  |  |  |
| `DEMO-ASSOCIATE-PROFESSOR-02` |  |  |  |  |  |  |
| `DEMO-PROFESSOR-01` |  |  |  |  |  |  |
| `DEMO-PROFESSOR-02` |  |  |  |  |  |  |
| `DEMO-STUDENT-01` |  |  |  |  |  |  |
| `DEMO-STUDENT-02` |  |  |  |  |  |  |

For each login, also verify the account's navigation, direct access to one
permitted route, rejection of a prohibited route/API operation, and clean
logout before switching accounts. Do not treat a hidden menu item alone as
authorization enforcement. Refer to [DEMO_TEST_REPORT.md](./DEMO_TEST_REPORT.md)
and [RBAC_TEST_REPORT.md](./RBAC_TEST_REPORT.md) for role-specific test scope.
