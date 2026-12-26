export type PortalDestination =
	| "/"
	| "/Dashboard"
	| "/Admin"
	| "/PatientProfile"
	| "/Student"
	| "/RegistrarDashboard";

export function isPublicWebsiteRoute(pathname: string): boolean {
	return (
		pathname === "/" ||
		pathname === "/login" ||
		pathname === "/Appointments" ||
		pathname === "/classroom" ||
		pathname === "/MedicalCalculators" ||
		pathname === "/clinic" ||
		pathname === "/reviews" ||
		pathname.startsWith("/doctors/")
	);
}

export function isPublicLandingRoute(pathname: string): boolean {
	return pathname === "/" || pathname === "/Appointments";
}

export function isInternalProtectedRoute(pathname: string): boolean {
	return pathname.startsWith("/Staff/");
}

const CLINICAL_ROUTE_MENU_PATH: Record<string, string> = {
	"/Patients": "/Patients",
	"/PatientProfile": "/PatientProfile",
	"/Visit": "/PatientProfile",
	"/Staff/Appointments": "/Staff/Appointments",
	"/WardRound": "/WardRound",
	"/BedManagement": "/BedManagement",
	"/EmergencyPrescription": "/EmergencyPrescription",
	"/InvestigationPayment": "/InvestigationPayment",
	"/RegistrarDashboard": "/RegistrarDashboard",
};

export function isClinicalNavigationRoute(pathname: string): boolean {
	return pathname in CLINICAL_ROUTE_MENU_PATH;
}

export function canAccessClinicalNavigationRoute(
	pathname: string,
	authorizedMenuRoutes: readonly string[],
): boolean {
	const requiredMenuRoute = CLINICAL_ROUTE_MENU_PATH[pathname];
	return (
		requiredMenuRoute !== undefined &&
		authorizedMenuRoutes.includes(requiredMenuRoute)
	);
}

export function getLoginDestination({
	role,
	isPatient,
	isContentAdmin,
	isStudent,
}: {
	role?: string | null;
	isPatient: boolean;
	isContentAdmin: boolean;
	isStudent: boolean;
}): PortalDestination {
	if (isStudent) return "/Student";
	if (isPatient) return "/PatientProfile";
	if (isContentAdmin || role === "admin") return "/Admin";
	if (role === "registrar") return "/RegistrarDashboard";
	if (role) return "/Dashboard";
	return "/";
}
