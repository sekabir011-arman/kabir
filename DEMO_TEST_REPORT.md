# Demo Test Report

## Passed

- Frontend production build: passed
- Frontend unit tests: 18 files, 85 tests passed
- PHP API syntax: 388 PHP files passed syntax checking
- Git working tree remains free of credential files
- Dedicated local MariaDB demo database created and seeded
- 34 demo accounts created across all configured login-role variants
- All 34 demo accounts passed real PHP login endpoint tests
- Repeated seeding created 0 duplicates
- Demo reset deleted 78 explicitly marked demo records
- Reset followed by re-seeding restored 72 demo records and 34 accounts
- Credential file exists with mode `600`

## Failed

- Frontend typecheck: fails on existing TypeScript bigint/number and unknown-cast errors
- Dependency audit: npm reports 9 vulnerabilities

## Blocked / not tested

- Re-running the demo seeder and all-account login matrix against the dedicated database
- Database migration execution against external cPanel/MySQL hosting
- Login verification outside the local PHP server
- PHP HTTP endpoint testing
- Role permission bypass testing
- SQL injection and XSS testing
- File upload/download testing
- Browser desktop/mobile testing
- Demo reset safety against a live database

## Latest rerun attempt

- Timestamp: 2026-12-26 14:47 UTC
- `php scripts/seed_demo.php status` was attempted.
- Result: blocked because `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASS` are not configured in the shell or `/workspaces/kabir/.env`.
- No demo database was created, changed, reset, or seeded by this attempt.
- No account credentials were generated or disclosed.

The configured demo seeder defines these synthetic ID prefixes:

- Administrators: `DEMO-ADMIN-01`, `DEMO-ADMIN-02`
- Content administrators: `DEMO-CONTENT-ADMIN-01`, `DEMO-CONTENT-ADMIN-02`
- Doctors: `DEMO-DOCTOR-01`, `DEMO-DOCTOR-02`
- Patients: `DEMO-PATIENT-01`, `DEMO-PATIENT-02`
- Classroom students: `DEMO-STUDENT-01`, `DEMO-STUDENT-02`
- Staff roles: two accounts each for Nurse, Accountant, Registrar, Assistant Registrar, Staff, Reception, Medical Officer, Intern Doctor, Consultant Doctor, Assistant Professor, Associate Professor, and Professor, using `DEMO-<ROLE>-01` and `DEMO-<ROLE>-02`

The blockers require a dedicated demo database and PHP runtime. No live production database was accessed or modified.
