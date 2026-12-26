# Page and Route Inventory

| Route | Component/page | Public/protected | Status |
|---|---|---|---|
| `/` | LandingPage | Public | Existing; database-backed where APIs are available |
| `/login` | LoginPage | Public | Existing; staff/doctor/admin entry |
| `/Appointments` | LandingPage appointment section | Public | Existing public flow |
| `/classroom` | PublicClassroomPage | Public | Existing |
| `/MedicalCalculators` | MedicalCalculators | Public | Tested locally |
| `/clinic` | ClinicPage | Public | Tested locally |
| `/reviews` | ReviewsPage | Public | Existing review workflow |
| `/doctors/$slug` | DoctorProfilePage | Public | Existing PHP-backed profile |
| `/Dashboard` | Dashboard | Protected | PHP-backed dashboard |
| `/Patients` | Patients | Protected | PHP-backed patient list |
| `/PatientProfile` | PatientDashboard/PatientProfile | Protected | Patient and clinical records |
| `/Visit` | VisitPage | Protected | PHP-backed clinical visit |
| `/Appointments` staff | Appointments | Protected at `/Staff/Appointments` | PHP-backed |
| `/WardRound` | WardRound | Protected | PHP-backed |
| `/BedManagement` | BedManagement | Protected | PHP-backed |
| `/EmergencyPrescription` | EmergencyPrescription | Protected | PHP-backed |
| `/Staff` | Staff | Protected | PHP-backed |
| `/AppointmentPayment` | AppointmentPayment | Protected | PHP-backed |
| `/InvestigationPayment` | InvestigationPaymentPage | Protected | PHP-backed |
| `/ProcedurePayment` | ProcedurePayment | Protected | PHP-backed |
| `/TotalIncome` | TotalIncome | Protected | PHP-backed |
| `/OtherPayment` | OtherPayment | Protected | PHP-backed |
| `/OutstandingBalances` | OutstandingBalances | Protected | PHP-backed |
| `/RegistrarDashboard` | RegistrarDashboard | Protected | PHP-backed |
| `/Admin` | Admin Dashboard | Admin | Permission-gated |
| `/Admin/Content` | ContentAdminDashboard | Admin/content | Permission-gated |
| `/Admin/Announcements` | AnnouncementManagementPage | Admin | API-backed |
| `/Admin/Footer` | FooterManagementPage | Admin | API-backed |
| `/Admin/Classroom` | ClassroomManagementPage | Admin/doctor | API-backed |
| `/Admin/CV` | CvManagementPage | Admin/doctor | API-backed |
| `/Admin/Administration` | AdminManagementPage | Admin | API-backed |
| `/Admin/DoctorProfiles` | DoctorProfileManagementPage | Admin | API-backed |
| `/Admin/Staff` | Staff | Admin | API-backed |
| `/Admin/Uploads` | Admin uploads section | Admin | Requires section implementation verification |
| `/Admin/History` | Patients | Admin | API-backed |
| `/Admin/Archive` | Admin archive section | Admin | Requires section implementation verification |
| `/Admin/Roles` | Admin roles section | Admin | Requires section implementation verification |
| `/Admin/Audit` | AuditLog | Admin | API-backed |
| `/Admin/Settings` | Settings | Admin | API-backed |
| `/Admin/Navigation` | NavigationManagementPage | Admin | API-backed |
| `/Admin/PublicNavigation` | PublicNavigationManagementPage | Admin | API-backed |

