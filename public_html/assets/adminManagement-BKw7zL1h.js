import { p as post, g as get } from "./index-BWrNAi00.js";
const adminManagementService = {
  list: (page = 1, search = "") => get(
    "/admin/users/list.php",
    { page, limit: 24, search }
  ),
  status: (id, action, reason = "") => post("/admin/users/status.php", { id, action, reason }),
  roles: () => get("/admin/roles/list.php"),
  assignPermissions: (roleId, permissionIds) => post(
    "/admin/roles/assign_permissions.php",
    { role_id: roleId, permission_ids: permissionIds }
  ),
  audit: (page = 1, entityType, entityId) => get(
    "/admin/audit/list.php",
    { page, limit: 24, entity_type: entityType, entity_id: entityId }
  ),
  dashboard: () => get("/admin/dashboard.php"),
  revokeSessions: (id) => post("/admin/users/revoke_sessions.php", { id })
};
export {
  adminManagementService as a
};
