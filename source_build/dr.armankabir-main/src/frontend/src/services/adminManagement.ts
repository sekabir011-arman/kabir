import { get, post } from "@/lib/apiClient";

export interface CentralAdminAccount {
	id: number;
	username: string;
	display_name: string;
	is_active: boolean;
	is_canonical: boolean;
	roles: string[];
	last_login_at?: string | null;
	created_at?: string;
}

export interface CentralRole {
	id: number;
	name: string;
	slug: string;
	description?: string;
	is_system: number | boolean;
	assigned_accounts?: number | string;
	is_active?: boolean;
}

export interface CentralPermission {
	id: number;
	key_name: string;
	module_name: string;
	description?: string;
	is_editable: boolean;
}

export interface CentralRolePermission {
	role_id: number;
	permission_id: number;
}

export interface AdminActivity {
	id: number;
	action: string;
	entity_type: string;
	entity_id: number | null;
	created_at: string;
}

export const adminManagementService = {
	list: (page = 1, search = "") =>
		get<{ items: CentralAdminAccount[]; pagination: { total: number } }>(
			"/admin/users/list.php",
			{ page, limit: 24, search },
		),
	status: (id: number, action: "suspend" | "deactivate", reason = "") =>
		post("/admin/users/status.php", { id, action, reason }),
	roles: () =>
		get<{
			roles: CentralRole[];
			permissions: CentralPermission[];
			role_permissions: CentralRolePermission[];
		}>("/admin/roles/list.php"),
	assignPermissions: (roleId: number, permissionIds: number[]) =>
		post<{ role_id: number; permission_ids: number[] }>(
			"/admin/roles/assign_permissions.php",
			{ role_id: roleId, permission_ids: permissionIds },
		),
	audit: (page = 1, entityType?: string, entityId?: number) =>
		get<{ items: AdminActivity[]; pagination: { total: number } }>(
			"/admin/audit/list.php",
			{ page, limit: 24, entity_type: entityType, entity_id: entityId },
		),
	dashboard: () =>
		get<{
			generated_at: string;
			counts: {
				active_patients: number;
				active_doctors: number;
				active_staff: number;
				appointments_today: number;
				pending_appointments: number;
				published_classrooms: number;
				approved_classroom_students: number;
				pending_approvals: {
					total: number;
					staff_and_doctor_accounts: number;
					patient_accounts: number;
					classroom_students: number;
					doctor_profile_links: number;
					classroom_enrollments: number;
					administrator_access: number;
				};
			};
			monthly_revenue: Array<{ currency: string; total: number }>;
			recent_activity: AdminActivity[];
			monitoring_gaps: string[];
			not_integrated: string[];
		}>("/admin/dashboard.php"),
	revokeSessions: (id: number) =>
		post<{ revoked: number }>("/admin/users/revoke_sessions.php", { id }),
};
