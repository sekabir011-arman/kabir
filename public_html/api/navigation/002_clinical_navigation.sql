INSERT IGNORE INTO app_navigation_sections
  (section_key, section_label, section_order, is_active, is_system)
VALUES
  ('clinical_overview', 'Clinical Overview', 10, 1, 1),
  ('patients', 'Patients', 20, 1, 1),
  ('opd_appointments', 'OPD & Appointments', 30, 1, 1),
  ('ipd_admissions', 'IPD & Admissions', 40, 1, 1),
  ('prescriptions', 'Prescriptions', 50, 1, 1),
  ('clinical_records', 'Clinical Records', 60, 1, 1),
  ('investigations', 'Investigations', 70, 1, 1),
  ('ward_medication', 'Ward & Medication', 80, 1, 1),
  ('reports', 'Reports', 90, 1, 1),
  ('profile', 'My Profile', 100, 1, 1);

INSERT IGNORE INTO app_navigation_items
  (menu_key, label, route_path, icon_key, section_id, sort_order, required_permission, is_active, is_system)
SELECT 'dashboard', 'Dashboard', '/Dashboard', 'layout-dashboard',
       s.id, 10, NULL, 1, 1
FROM app_navigation_sections s WHERE s.section_key='clinical_overview';

INSERT IGNORE INTO app_navigation_items
  (menu_key, label, route_path, icon_key, section_id, sort_order, required_permission, is_active, is_system)
SELECT 'patients', 'My Patients', '/Patients', 'users',
       s.id, 10, 'view_assigned_patients|view_all_patients|register_patient|view_patients', 1, 1
FROM app_navigation_sections s WHERE s.section_key='patients';

INSERT IGNORE INTO app_navigation_items
  (menu_key, label, route_path, icon_key, section_id, sort_order, required_permission, is_active, is_system)
SELECT 'appointments', 'Appointment Management', '/Staff/Appointments', 'calendar-days',
       s.id, 10, 'view_appointments', 1, 1
FROM app_navigation_sections s WHERE s.section_key='opd_appointments';

INSERT IGNORE INTO app_navigation_items
  (menu_key, label, route_path, icon_key, section_id, sort_order, required_permission, is_active, is_system)
SELECT 'bed_management', 'Admission & Bed Management', '/BedManagement', 'bed-double',
       s.id, 10, 'view_beds|manage_beds|view_admissions|admit_patient', 1, 1
FROM app_navigation_sections s WHERE s.section_key='ipd_admissions';

INSERT IGNORE INTO app_navigation_items
  (menu_key, label, route_path, icon_key, section_id, sort_order, required_permission, is_active, is_system)
SELECT 'prescriptions', 'Prescriptions', '/EmergencyPrescription', 'file-text',
       s.id, 10, 'create_prescription|edit_prescription|view_prescriptions', 1, 1
FROM app_navigation_sections s WHERE s.section_key='prescriptions';

INSERT IGNORE INTO app_navigation_items
  (menu_key, label, route_path, icon_key, section_id, sort_order, required_permission, is_active, is_system)
SELECT 'clinical_records', 'Patient Records', '/PatientProfile', 'clipboard-list',
       s.id, 10, 'view_assigned_patients|view_all_patients|view_patients|manage_patient_records', 1, 1
FROM app_navigation_sections s WHERE s.section_key='clinical_records';

INSERT IGNORE INTO app_navigation_items
  (menu_key, label, route_path, icon_key, section_id, sort_order, required_permission, is_active, is_system)
SELECT 'ward_round', 'Ward Round', '/WardRound', 'activity',
       s.id, 10, 'view_assigned_patients|view_all_patients|view_patients|view_admissions', 1, 1
FROM app_navigation_sections s WHERE s.section_key='ward_medication';

INSERT IGNORE INTO app_navigation_items
  (menu_key, label, route_path, icon_key, section_id, sort_order, required_permission, is_active, is_system)
SELECT 'investigations', 'Investigations', '/InvestigationPayment', 'flask-conical',
       s.id, 10, 'view_results|order_investigations|complete_investigations|update_investigation_results', 1, 1
FROM app_navigation_sections s WHERE s.section_key='investigations';

UPDATE app_navigation_items i
JOIN app_navigation_sections s ON s.section_key='clinical_overview'
SET i.section_id=s.id
WHERE i.menu_key='dashboard' AND i.is_system=1;

UPDATE app_navigation_items i
JOIN app_navigation_sections s ON s.section_key='patients'
SET i.section_id=s.id
WHERE i.menu_key='patients' AND i.is_system=1;

UPDATE app_navigation_items i
JOIN app_navigation_sections s ON s.section_key='opd_appointments'
SET i.section_id=s.id
WHERE i.menu_key='appointments' AND i.is_system=1;

UPDATE app_navigation_items i
JOIN app_navigation_sections s ON s.section_key='ipd_admissions'
SET i.section_id=s.id
WHERE i.menu_key='bed_management' AND i.is_system=1;

UPDATE app_navigation_items i
JOIN app_navigation_sections s ON s.section_key='prescriptions'
SET i.section_id=s.id
WHERE i.menu_key='prescriptions' AND i.is_system=1;

UPDATE app_navigation_items i
JOIN app_navigation_sections s ON s.section_key='clinical_records'
SET i.section_id=s.id
WHERE i.menu_key='clinical_records' AND i.is_system=1;

UPDATE app_navigation_items i
JOIN app_navigation_sections s ON s.section_key='investigations'
SET i.section_id=s.id
WHERE i.menu_key='investigations' AND i.is_system=1;

UPDATE app_navigation_items i
JOIN app_navigation_sections s ON s.section_key='ward_medication'
SET i.section_id=s.id
WHERE i.menu_key='ward_round' AND i.is_system=1;

UPDATE app_navigation_items i
LEFT JOIN app_navigation_items existing
  ON existing.route_path='/Staff/Appointments' AND existing.id<>i.id
SET i.route_path='/Staff/Appointments', i.label='Appointment Management'
WHERE i.menu_key='appointments' AND i.is_system=1
  AND i.route_path='/Appointments' AND existing.id IS NULL;

INSERT IGNORE INTO app_navigation_items
  (menu_key, label, route_path, icon_key, section_id, sort_order, required_permission, is_active, is_system)
SELECT 'registrar_dashboard', 'Admissions & Discharge', '/RegistrarDashboard', 'bed-double',
       s.id, 10, 'view_admissions', 1, 1
FROM app_navigation_sections s WHERE s.section_key='ipd_admissions';

UPDATE app_navigation_items i
JOIN app_navigation_sections s ON s.section_key='ipd_admissions'
SET i.section_id=s.id, i.label='Admissions & Discharge',
    i.required_permission='view_admissions'
WHERE i.menu_key='registrar_dashboard' AND i.is_system=1;
