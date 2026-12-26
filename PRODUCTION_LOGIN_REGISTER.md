# Production Login Register

## Current status

**No production accounts have been created or tested.**

The 34 demo accounts must never be imported into or reused by a production
database. Names, emails, usernames, phone numbers, patient identities, and
credentials below are intentionally blank until owner-approved data is supplied.

No plain-text passwords are stored in this repository.

## Supported login portals

| Portal | Login URL | Identifier | Destination |
|---|---|---|---|
| Super Administrator / administrator | `${APP_URL}/login?portal=admin` | Admin username | `/Admin` |
| Doctor | `${APP_URL}/login?portal=doctor` | Email | `/Dashboard` |
| Hospital staff | `${APP_URL}/login?portal=staff` | Email | `/Dashboard` |
| Patient | `${APP_URL}/login?portal=patient` | Phone or accepted register identity | `/PatientProfile` |
| Classroom student | `${APP_URL}/login?portal=student` | Email or student ID | `/Student` |

## Account register template

| Account number | Role | Person's name | User ID | Email | Login URL | Temporary password | First login | Password change | Login test | Account status |
|---:|---|---|---|---|---|---|---|---|---|---|
| 1 | Super Administrator | arman | ARMAN KABIR | drarmankabir@gmail.com | `https://drarmankabir.com/login?portal=admin` | Not created — private credential file only | Pending | Required | Not tested | Pending — owner bootstrap credentials not supplied |
| 2 | Administrator | OWNER APPROVAL REQUIRED | OWNER APPROVAL REQUIRED | OWNER APPROVAL REQUIRED | `https://drarmankabir.com/login?portal=admin` | Secure generated password — private credential file only | Pending | Required | Not tested | Pending |
| 3 | Doctor | OWNER APPROVAL REQUIRED | OWNER APPROVAL REQUIRED | OWNER APPROVAL REQUIRED | `https://drarmankabir.com/login?portal=doctor` | Secure generated password — private credential file only | Pending | Required | Not tested | Pending |
| 4 | Doctor | OWNER APPROVAL REQUIRED | OWNER APPROVAL REQUIRED | OWNER APPROVAL REQUIRED | `https://drarmankabir.com/login?portal=doctor` | Secure generated password — private credential file only | Pending | Required | Not tested | Pending |
| 5 | Nurse | OWNER APPROVAL REQUIRED | OWNER APPROVAL REQUIRED | OWNER APPROVAL REQUIRED | `https://drarmankabir.com/login?portal=staff` | Secure generated password — private credential file only | Pending | Required | Not tested | Pending |
| 6 | Nurse | OWNER APPROVAL REQUIRED | OWNER APPROVAL REQUIRED | OWNER APPROVAL REQUIRED | `https://drarmankabir.com/login?portal=staff` | Secure generated password — private credential file only | Pending | Required | Not tested | Pending |
| 7 | Accountant | OWNER APPROVAL REQUIRED | OWNER APPROVAL REQUIRED | OWNER APPROVAL REQUIRED | `https://drarmankabir.com/login?portal=staff` | Secure generated password — private credential file only | Pending | Required | Not tested | Pending |
| 8 | Accountant | OWNER APPROVAL REQUIRED | OWNER APPROVAL REQUIRED | OWNER APPROVAL REQUIRED | `https://drarmankabir.com/login?portal=staff` | Secure generated password — private credential file only | Pending | Required | Not tested | Pending |
| 9 | Patient | OWNER APPROVAL REQUIRED | OWNER APPROVAL REQUIRED | OWNER APPROVAL REQUIRED | `https://drarmankabir.com/login?portal=patient` | Secure generated password — private credential file only | Pending | Required | Not tested | Pending |
| 10 | Patient | OWNER APPROVAL REQUIRED | OWNER APPROVAL REQUIRED | OWNER APPROVAL REQUIRED | `https://drarmankabir.com/login?portal=patient` | Secure generated password — private credential file only | Pending | Required | Not tested | Pending |
| 11 | Classroom student | OWNER APPROVAL REQUIRED | OWNER APPROVAL REQUIRED | OWNER APPROVAL REQUIRED | `https://drarmankabir.com/login?portal=student` | Secure generated password — private credential file only | Pending | Required | Not tested | Pending |
| 12 | Classroom student | OWNER APPROVAL REQUIRED | OWNER APPROVAL REQUIRED | OWNER APPROVAL REQUIRED | `https://drarmankabir.com/login?portal=student` | Secure generated password — private credential file only | Pending | Required | Not tested | Pending |

## Additional supported application roles

These roles exist in the repository but are not production accounts until owner
approval and database assignment:

- Administrator variants: `super_admin`, `system_admin`, `admin`,
  `content_admin`, `appointment_admin`, `finance_admin`,
  `medical_education_admin`
- Clinical/staff variants: `consultant_doctor`, `doctor`,
  `assistant_professor`, `associate_professor`, `professor`,
  `assistant_registrar`, `registrar`, `medical_officer`, `intern_doctor`,
  `nurse`, `reception`, `staff`
- Patient
- Classroom `student`

## Required owner information

Before account provisioning, provide:

- `APP_URL`
- Production database name and application database username
- Production database password
- JWT/session secret
- Super Administrator approved username
- Super Administrator display name
- Owner-approved real names and emails for every administrator and staff role
- Approved doctor details, including doctor profile linkage
- Approved patient names, register numbers, and phone numbers
- Approved classroom student names, student IDs, emails, and assigned doctor
  profile

Do not send passwords or database secrets through Copilot chat. Configure secrets
directly in cPanel or an external `.env` protected from web access.
