export type AdminSection =
	| "dashboard"
	| "content"
	| "announcements"
	| "footer"
	| "classroom"
	| "cv"
	| "doctorProfiles"
	| "staff"
	| "uploads"
	| "history"
	| "archive"
	| "roles"
	| "audit"
	| "settings"
	| "administration"
	| "navigation"
	| "publicNavigation";

export type AdminPrincipal =
	| "content-admin"
	| "system-admin"
	| "super-admin"
	| "other";

export function canAccessAdminSection(
	principal: AdminPrincipal,
	section: AdminSection,
): boolean {
	if (principal === "super-admin") return true;
	return false;
}

export function getAdminPrincipal(
	isContentAdmin: boolean,
	currentRole: string | null | undefined,
): AdminPrincipal {
	if (currentRole === "super_admin") return "super-admin";
	return "other";
}

const adminSectionByPath: Record<string, AdminSection> = {
	"/Admin": "dashboard",
	"/Admin/Content": "content",
	"/Admin/Announcements": "announcements",
	"/Admin/Footer": "footer",
	"/Admin/Classroom": "classroom",
	"/Admin/CV": "cv",
	"/Admin/Administration": "administration",
	"/Admin/DoctorProfiles": "doctorProfiles",
	"/Admin/Staff": "staff",
	"/Admin/Uploads": "uploads",
	"/Admin/History": "history",
	"/Admin/Archive": "archive",
	"/Admin/Roles": "roles",
	"/Admin/Audit": "audit",
	"/Admin/Settings": "settings",
	"/Admin/Navigation": "navigation",
	"/Admin/PublicNavigation": "publicNavigation",
};

export function canAccessAdminPath(
	principal: AdminPrincipal,
	pathname: string,
): boolean {
	if (principal !== "super-admin") return false;
	const section = adminSectionByPath[pathname];
	return !section || canAccessAdminSection(principal, section);
}
