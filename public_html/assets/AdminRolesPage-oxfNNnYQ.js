import { r as reactExports, j as jsxRuntimeExports, N as TriangleAlert, B as Button, Y as Card, Z as CardHeader, af as CardTitle, $ as CardContent, ad as LockKeyhole, u as ue } from "./index-BWrNAi00.js";
import { A as Alert, b as AlertTitle, a as AlertDescription } from "./alert-DbDJhFjA.js";
import { S as Skeleton } from "./skeleton-C1oKgMHW.js";
import { a as adminManagementService } from "./adminManagement-BKw7zL1h.js";
import { S as Save } from "./save-1PI1V8Ki.js";
function AdminRolesPage() {
  const [roles, setRoles] = reactExports.useState([]);
  const [permissions, setPermissions] = reactExports.useState([]);
  const [mappings, setMappings] = reactExports.useState([]);
  const [selectedRoleId, setSelectedRoleId] = reactExports.useState(null);
  const [selectedPermissionIds, setSelectedPermissionIds] = reactExports.useState(
    []
  );
  const [isLoading, setIsLoading] = reactExports.useState(true);
  const [isSaving, setIsSaving] = reactExports.useState(false);
  const [error, setError] = reactExports.useState(null);
  const load = reactExports.useCallback(async () => {
    setIsLoading(true);
    setError(null);
    try {
      const result = await adminManagementService.roles();
      const rolePermissions2 = result.role_permissions.map((mapping) => ({
        role_id: Number(mapping.role_id),
        permission_id: Number(mapping.permission_id)
      }));
      setRoles(result.roles);
      setPermissions(result.permissions);
      setMappings(rolePermissions2);
      setSelectedRoleId(
        (current) => {
          var _a;
          return current && result.roles.some((role) => role.id === current) ? current : ((_a = result.roles[0]) == null ? void 0 : _a.id) ?? null;
        }
      );
    } catch (cause) {
      setError(
        cause instanceof Error ? cause.message : "Could not load roles."
      );
    } finally {
      setIsLoading(false);
    }
  }, []);
  reactExports.useEffect(() => {
    void load();
  }, [load]);
  const selectedRole = roles.find((role) => role.id === selectedRoleId) ?? null;
  const rolePermissionIds = reactExports.useMemo(
    () => new Set(
      mappings.filter((mapping) => mapping.role_id === selectedRoleId).map((mapping) => mapping.permission_id)
    ),
    [mappings, selectedRoleId]
  );
  const rolePermissions = reactExports.useMemo(
    () => permissions.filter(
      (permission) => permission.is_editable && rolePermissionIds.has(Number(permission.id))
    ).map((permission) => Number(permission.id)),
    [permissions, rolePermissionIds]
  );
  const isProtectedRole = (selectedRole == null ? void 0 : selectedRole.slug) === "super_admin";
  const isDirty = rolePermissions.length !== selectedPermissionIds.length || rolePermissions.some((id) => !selectedPermissionIds.includes(id));
  reactExports.useEffect(() => {
    setSelectedPermissionIds(rolePermissions);
  }, [rolePermissions]);
  const groupedPermissions = reactExports.useMemo(() => {
    const groups = /* @__PURE__ */ new Map();
    for (const permission of permissions) {
      const group = groups.get(permission.module_name) ?? [];
      group.push(permission);
      groups.set(permission.module_name, group);
    }
    return [...groups.entries()];
  }, [permissions]);
  const save = async () => {
    if (!selectedRole || isProtectedRole || !isDirty) return;
    setIsSaving(true);
    try {
      await adminManagementService.assignPermissions(
        selectedRole.id,
        selectedPermissionIds
      );
      ue.success("Role permissions updated.");
      await load();
    } catch (cause) {
      ue.error(
        cause instanceof Error ? cause.message : "Could not update role permissions."
      );
    } finally {
      setIsSaving(false);
    }
  };
  return /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "mx-auto max-w-7xl space-y-6 p-4 sm:p-6", children: [
    /* @__PURE__ */ jsxRuntimeExports.jsxs("header", { children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm font-medium text-primary", children: "Super Admin" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("h1", { className: "text-2xl font-bold", children: "Roles and permissions" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "mt-1 text-sm text-muted-foreground", children: "Review registered roles and edit permission mappings. Account creation and role assignment remain disabled." }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "mt-1 text-sm text-muted-foreground", children: "Only Website, Staff, and Classroom permissions can be changed here. System, patient, clinical, and finance permissions are read-only to prevent privilege escalation." })
    ] }),
    error && /* @__PURE__ */ jsxRuntimeExports.jsxs(Alert, { variant: "destructive", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(TriangleAlert, { className: "size-4", "aria-hidden": true }),
      /* @__PURE__ */ jsxRuntimeExports.jsx(AlertTitle, { children: "Role data unavailable" }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs(AlertDescription, { className: "flex flex-wrap items-center justify-between gap-3", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx("span", { children: error }),
        /* @__PURE__ */ jsxRuntimeExports.jsx(Button, { size: "sm", variant: "outline", onClick: () => void load(), children: "Retry" })
      ] })
    ] }),
    isLoading ? /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "grid gap-6 lg:grid-cols-[18rem_1fr]", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(Skeleton, { className: "h-80" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx(Skeleton, { className: "h-80" })
    ] }) : /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "grid items-start gap-6 lg:grid-cols-[18rem_1fr]", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsxs(Card, { children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx(CardHeader, { children: /* @__PURE__ */ jsxRuntimeExports.jsx(CardTitle, { children: "Registered roles" }) }),
        /* @__PURE__ */ jsxRuntimeExports.jsxs(CardContent, { className: "space-y-2", children: [
          roles.map((role) => /* @__PURE__ */ jsxRuntimeExports.jsxs(
            "button",
            {
              type: "button",
              className: `w-full rounded-md border p-3 text-left ${selectedRoleId === role.id ? "border-primary bg-primary/5" : "hover:bg-muted"}`,
              onClick: () => setSelectedRoleId(role.id),
              children: [
                /* @__PURE__ */ jsxRuntimeExports.jsx("span", { className: "block font-medium", children: role.name }),
                /* @__PURE__ */ jsxRuntimeExports.jsxs("span", { className: "mt-1 block text-xs text-muted-foreground", children: [
                  role.assigned_accounts ?? 0,
                  " assigned account",
                  role.assigned_accounts === 1 ? "" : "s"
                ] })
              ]
            },
            role.id
          )),
          !roles.length && /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm text-muted-foreground", children: "No roles are configured." })
        ] })
      ] }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs(Card, { children: [
        /* @__PURE__ */ jsxRuntimeExports.jsxs(CardHeader, { className: "flex flex-row items-start justify-between gap-4 space-y-0", children: [
          /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
            /* @__PURE__ */ jsxRuntimeExports.jsx(CardTitle, { children: (selectedRole == null ? void 0 : selectedRole.name) ?? "Select a role" }),
            /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "mt-1 text-sm text-muted-foreground", children: (selectedRole == null ? void 0 : selectedRole.description) || (selectedRole == null ? void 0 : selectedRole.slug) })
          ] }),
          /* @__PURE__ */ jsxRuntimeExports.jsxs(
            Button,
            {
              onClick: () => void save(),
              disabled: !selectedRole || isProtectedRole || !isDirty || isSaving,
              children: [
                /* @__PURE__ */ jsxRuntimeExports.jsx(Save, { className: "mr-2 size-4", "aria-hidden": true }),
                isSaving ? "Saving…" : "Save permissions"
              ]
            }
          )
        ] }),
        /* @__PURE__ */ jsxRuntimeExports.jsxs(CardContent, { className: "space-y-5", children: [
          isProtectedRole && /* @__PURE__ */ jsxRuntimeExports.jsxs(Alert, { children: [
            /* @__PURE__ */ jsxRuntimeExports.jsx(LockKeyhole, { className: "size-4", "aria-hidden": true }),
            /* @__PURE__ */ jsxRuntimeExports.jsx(AlertTitle, { children: "Protected role" }),
            /* @__PURE__ */ jsxRuntimeExports.jsx(AlertDescription, { children: "The canonical Super Admin role cannot be edited. Its existing permissions are shown read-only." })
          ] }),
          groupedPermissions.map(([moduleName, modulePermissions]) => /* @__PURE__ */ jsxRuntimeExports.jsxs("section", { className: "space-y-2", children: [
            /* @__PURE__ */ jsxRuntimeExports.jsx("h2", { className: "font-semibold", children: moduleName }),
            /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "grid gap-2 sm:grid-cols-2", children: modulePermissions.map((permission) => {
              const permissionId = Number(permission.id);
              const isAssigned = rolePermissionIds.has(permissionId);
              return /* @__PURE__ */ jsxRuntimeExports.jsxs(
                "label",
                {
                  className: "flex items-start gap-2 rounded-md border p-3",
                  children: [
                    /* @__PURE__ */ jsxRuntimeExports.jsx(
                      "input",
                      {
                        type: "checkbox",
                        checked: permission.is_editable ? selectedPermissionIds.includes(permissionId) : isAssigned,
                        disabled: !permission.is_editable || isProtectedRole || isSaving,
                        onChange: (event) => {
                          setSelectedPermissionIds(
                            (current) => event.target.checked ? [.../* @__PURE__ */ new Set([...current, permissionId])] : current.filter((id) => id !== permissionId)
                          );
                        }
                      }
                    ),
                    /* @__PURE__ */ jsxRuntimeExports.jsxs("span", { className: "min-w-0", children: [
                      /* @__PURE__ */ jsxRuntimeExports.jsx("span", { className: "block text-sm font-medium", children: permission.key_name }),
                      permission.description && /* @__PURE__ */ jsxRuntimeExports.jsx("span", { className: "block text-xs text-muted-foreground", children: permission.description }),
                      !permission.is_editable && /* @__PURE__ */ jsxRuntimeExports.jsx("span", { className: "block text-xs text-muted-foreground", children: "Restricted — cannot be granted here" })
                    ] })
                  ]
                },
                permission.id
              );
            }) })
          ] }, moduleName))
        ] })
      ] })
    ] })
  ] });
}
export {
  AdminRolesPage as default
};
