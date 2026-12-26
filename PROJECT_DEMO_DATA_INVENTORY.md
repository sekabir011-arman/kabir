# Demo Data Inventory

## Accounts

The seeder prepares at least two accounts for every existing login-role variant:

- Administrator and content administrator
- Doctor and consultant/academic doctor variants
- Patient
- Nurse
- Accountant
- Registrar and assistant registrar
- Staff and receptionist
- Medical officer and intern doctor
- Classroom student

All accounts use `.example.invalid` email addresses or synthetic phone/register identifiers.

## Records

- 2 doctor profiles
- 2 doctor chambers
- 2 classroom courses
- 2 published/draft learning videos
- 2 patient records and patient logins
- 4 appointments: pending, confirmed, completed, cancelled
- 2 invoices
- 2 approved classroom students
- 2 approved classroom enrollment requests
- Nurse and accountant staff profiles

The seeder marks records with `is_demo=1` where supported and records stable keys in `demo_markers`.

The reset command deletes only marked demo records and never real rows because every delete additionally requires `is_demo=1`.

