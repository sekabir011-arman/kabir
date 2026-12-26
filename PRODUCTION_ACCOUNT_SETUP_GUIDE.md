# Production Account Setup Guide

## Safe setup boundary

Create accounts only after the production database is isolated, schema validation
has passed, owner-approved identities have been supplied, and `DEMO_MODE=false`.
Never use the demo credential file or synthetic identities for production.

## Required production configuration

Configure these values outside `public_html`:

```text
APP_URL=https://drarmankabir.com
DB_HOST=localhost
DB_PORT=3306
DB_NAME=<production database>
DB_USER=<production database user>
DB_PASS=<production database password>
JWT_SECRET=<independently generated secret>
SUPER_ADMIN_USERNAME=<owner-approved username>
SUPER_ADMIN_PASSWORD=<owner-approved bootstrap password>
SUPER_ADMIN_BOOTSTRAP_TOKEN=<one-time random bootstrap token>
DEMO_MODE=false
```

The application should read a `.env` file outside `public_html` or cPanel
environment variables. Do not commit or upload the file.

## Database activation

1. Use a new dedicated production database or a structure-only export reviewed
   for an existing database.
2. Import only the reviewed schema and migrations that have passed a disposable
   MariaDB/MySQL test.
3. Confirm the required RBAC, doctor, patient, staff, and classroom tables.
4. Disable public access to phpMyAdmin and remove bundled `public_html/phpmyadmin`
   from the deployment package.
5. Remove `public_html/setup.php` after bootstrap.

## Create the first Super Administrator

1. Set `SUPER_ADMIN_USERNAME`, `SUPER_ADMIN_PASSWORD`, and
   `SUPER_ADMIN_BOOTSTRAP_TOKEN` in protected server configuration.
2. POST to `/api/auth/bootstrap_super_admin.php` with
   `X-Bootstrap-Token: <one-time-random-token>`.
3. Do not include the password in the HTTP request body or application logs.
4. Verify the bootstrap response reports `created=true` or `created=false`.
5. Remove `SUPER_ADMIN_BOOTSTRAP_TOKEN` immediately after a successful run.
6. Sign in at `/login?portal=admin`.

Repeated bootstrap runs verify the locked account and do not overwrite its
password or another account.

## Create remaining accounts

Administrator accounts:

- Use `/Admin/Administration` or `/api/admin/users/create.php`.
- Only the Super Administrator may create administrator accounts.
- The username and display name must come from owner-approved information.
- A duplicate username must be rejected.

Doctor, nurse, accountant, and other staff accounts:

- Use `/api/staff/create.php`.
- Supply owner-approved `email`, `full_name`, role, optional phone, department,
  designation, and required profile fields.
- A duplicate email or phone must be rejected.
- Staff accounts are initially pending and inactive in the staff creation API;
  approval and activation must be completed through the administrator workflow.

Patient accounts:

- Create or identify the owner-approved `patients` record first.
- Link `patient_login` to the exact patient record.
- The patient login requires a phone number or register identity accepted by the
  live login form.

Classroom students:

- Create the user and classroom student record through the reviewed provisioning
  flow.
- Link the student to the owner-approved doctor profile.
- Keep the account pending until approved.

## Temporary-password requirements

The production credential utility must:

- Generate one random password per account with `random_bytes`.
- Hash it with `password_hash(..., PASSWORD_DEFAULT)`.
- Store only the hash in the database.
- Mark a temporary-password-change requirement in the account record.
- Refuse duplicate emails, usernames, phone numbers, patient IDs, and student IDs.
- Create account/profile/role records in a transaction.
- Write a private credential register outside `public_html`.
- Set credential-file permissions to owner-only access.
- Write no password to source code, SQL, API responses, or application logs.

The current repository does not yet have a complete mandatory first-login
password-change implementation. It must be implemented and tested before
production accounts are activated.

## Secure credential retrieval

After a real provisioning run, retrieve `production-login-credentials.txt`
only through cPanel File Manager or SSH as the authorized owner. It must be
outside `public_html`, such as:

```text
<home outside public_html>/private/kabir/production-login-credentials.txt
```

Set `0600` permissions and verify the owner is the authorized application
account or owner. Do not paste the file into chat, issue trackers, or Git.

## Account testing

For each account, verify:

1. Login portal and identifier
2. Authentication and role
3. Mandatory temporary-password change
4. Correct dashboard and navigation
5. Permitted CRUD/workflow operations
6. Rejection of unauthorized modules/APIs
7. Logout and session expiration
8. Database persistence
9. Audit history
