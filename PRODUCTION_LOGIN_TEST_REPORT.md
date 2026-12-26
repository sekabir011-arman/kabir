# Production Login Test Report

## Status

**No real production login testing has been performed.**

This report remains unclaimed until a reviewed production or owner-approved
staging database exists, real owner-approved accounts are created, and the
specified tests are executed through the actual HTTP application.

## Executed disposable test evidence

The following checks were executed against a disposable MariaDB database with
synthetic demo accounts:

| Account type | Login result | Role/portal verification |
|---|---|---|
| Administrator | Passed | `/login?portal=admin` |
| Doctor | Passed | `/login?portal=doctor` |
| Nurse | Passed | `/login?portal=staff` |
| Accountant | Passed | `/login?portal=staff` |
| Patient | Passed | `/login?portal=patient` |
| Classroom student | Passed | `/login?portal=student` |

These are demo results only. They do not establish production account
existence or production readiness.

## Production login checklist

| Account number | Role | Person | Login URL | Auth | Role | Dashboard | Permissions | Password change | Logout | DB persistence | Result |
|---:|---|---|---|---|---|---|---|---|---|---|---|
| 1 | Super Administrator | arman (`ARMAN KABIR`) | `https://drarmankabir.com/login?portal=admin` | Not tested | Not tested | Not tested | Not tested | Not implemented/verified | Not tested | Not tested | Not tested — owner bootstrap and production database unavailable |
| 2+ | Additional roles | Owner approval required | Not created | Not tested | Not tested | Not tested | Not tested | Not implemented/verified | Not tested | Not tested | Not tested |

## Module test matrix

| Workflow | Status | Required evidence |
|---|---|---|
| Administrator staff account management | Blocked | Real account ID, HTTP 200/403 responses, audit row |
| Doctor appointment management | Blocked | Appointment created and linked to approved doctor profile |
| Doctor profile email and appointment identity | Blocked | Stable `doctor_profile.user_id` linkage |
| Doctor/patient records | Blocked | Authorized patient linkage and cross-doctor denial |
| Nurse assigned patient care | Blocked | Isolated patient, nursing task, vitals/MAR persistence |
| Accountant billing/payment | Blocked | Isolated invoice, payment, receipt and audit record |
| Patient own records | Blocked | Patient login sees only own records |
| Doctor classroom management | Blocked | Doctor-owned course/student records |
| Student approval and assignment | Blocked | Approved student linked to selected doctor profile |
| Mandatory temporary-password change | Blocked | Schema/API/UI implementation and end-to-end test |

## Failed or unverified connections

- Production database configuration is missing.
- Owner-approved identities are missing.
- No production account has been created.
- Mandatory first-login password change is not verified in the repository.
- Staff creation creates inactive/pending accounts and does not generate or
  securely deliver a temporary password.
- Production and staging databases must be confirmed independently.
- TypeScript and database/MariaDB compatibility findings remain separate
  deployment blockers reported in `PRODUCTION_ACTIVATION_REPORT.md`.
