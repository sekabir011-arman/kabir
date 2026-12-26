# Database Relationship Map

## Core identity

- `users` central staff/doctor/student identity
- `admin_accounts` separate content/admin identity
- `patient_login` separate approved patient identity
- `classroom_students` student profile linked to `users`

## Clinical

- `doctor_profiles` identifies published doctors and links to `users`
- `doctor_chambers` belongs to a doctor profile
- `appointments` links patient, doctor user/profile, and chamber
- `visits` links patients and clinical staff
- `prescriptions` links patient/doctor/visit
- `clinical_notes`, `investigations`, `procedure_orders`, and `vitals` link to encounters/patients/visits

## Classroom

- `classroom_courses` belongs to an instructor
- `classroom_modules`, `lessons`, `resources`, quizzes, and schedules belong to courses
- `classroom_students` belongs to a user and requests a doctor profile
- `classroom_enrollment_requests` links student approval to a doctor-owned classroom

## Financial

- `invoices` and `payments` link to patients
- payment allocations and refunds record transaction history
- appointment/investigation/procedure financial links connect clinical transactions

## Audit

- `audit_logs`, announcement lifecycle, testimonial history, navigation audit, gallery audit, and access audit tables record sensitive state changes.

The initial schema contains 136 `CREATE TABLE` statements. Additional migration folders create or modify tables. Missing live database metadata prevents authoritative verification of whether every migration has already been applied.

