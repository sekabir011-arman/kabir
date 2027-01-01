import { Alert, AlertDescription, AlertTitle } from "@/components/ui/alert";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Skeleton } from "@/components/ui/skeleton";
import {
	type CentralPermission,
	type CentralRole,
	adminManagementService,
} from "@/services/adminManagement";
import { AlertTriangle, LockKeyhole, Save } from "lucide-react";
import { useCallback, useEffect, useMemo, useState } from "react";
import { toast } from "sonner";

export default function AdminRolesPage() {
	const [roles, setRoles] = useState<CentralRole[]>([]);
	const [permissions, setPermissions] = useState<CentralPermission[]>([]);
	const [mappings, setMappings] = useState<
		Array<{ role_id: number; permission_id: number }>
	>([]);
	const [selectedRoleId, setSelectedRoleId] = useState<number | null>(null);
	const [selectedPermissionIds, setSelectedPermissionIds] = useState<number[]>(
		[],
	);
	const [isLoading, setIsLoading] = useState(true);
	const [isSaving, setIsSaving] = useState(false);
	const [error, setError] = useState<string | null>(null);

	const load = useCallback(async () => {
		setIsLoading(true);
		setError(null);
		try {
			const result = await adminManagementService.roles();
			const rolePermissions = result.role_permissions.map((mapping) => ({
				role_id: Number(mapping.role_id),
				permission_id: Number(mapping.permission_id),
			}));
			setRoles(result.roles);
			setPermissions(result.permissions);
			setMappings(rolePermissions);
			setSelectedRoleId((current) =>
				current && result.roles.some((role) => role.id === current)
					? current
					: (result.roles[0]?.id ?? null),
			);
		} catch (cause) {
			setError(
				cause instanceof Error ? cause.message : "Could not load roles.",
			);
		} finally {
			setIsLoading(false);
		}
	}, []);

	useEffect(() => {
		void load();
	}, [load]);

	const selectedRole = roles.find((role) => role.id === selectedRoleId) ?? null;
	const rolePermissionIds = useMemo(
		() =>
			new Set(
				mappings
					.filter((mapping) => mapping.role_id === selectedRoleId)
					.map((mapping) => mapping.permission_id),
			),
		[mappings, selectedRoleId],
	);
	const rolePermissions = useMemo(
		() =>
			permissions
				.filter(
					(permission) =>
						permission.is_editable &&
						rolePermissionIds.has(Number(permission.id)),
				)
				.map((permission) => Number(permission.id)),
		[permissions, rolePermissionIds],
	);
	const isProtectedRole = selectedRole?.slug === "super_admin";
	const isDirty =
		rolePermissions.length !== selectedPermissionIds.length ||
		rolePermissions.some((id) => !selectedPermissionIds.includes(id));

	useEffect(() => {
		setSelectedPermissionIds(rolePermissions);
	}, [rolePermissions]);

	const groupedPermissions = useMemo(() => {
		const groups = new Map<string, CentralPermission[]>();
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
				selectedPermissionIds,
			);
			toast.success("Role permissions updated.");
			await load();
		} catch (cause) {
			toast.error(
				cause instanceof Error
					? cause.message
					: "Could not update role permissions.",
			);
		} finally {
			setIsSaving(false);
		}
	};

	return (
		<div className="mx-auto max-w-7xl space-y-6 p-4 sm:p-6">
			<header>
				<p className="text-sm font-medium text-primary">Super Admin</p>
				<h1 className="text-2xl font-bold">Roles and permissions</h1>
				<p className="mt-1 text-sm text-muted-foreground">
					Review registered roles and edit permission mappings. Account creation
					and role assignment remain disabled.
				</p>
				<p className="mt-1 text-sm text-muted-foreground">
					Only Website, Staff, and Classroom permissions can be changed here.
					System, patient, clinical, and finance permissions are read-only to
					prevent privilege escalation.
				</p>
			</header>

			{error && (
				<Alert variant="destructive">
					<AlertTriangle className="size-4" aria-hidden />
					<AlertTitle>Role data unavailable</AlertTitle>
					<AlertDescription className="flex flex-wrap items-center justify-between gap-3">
						<span>{error}</span>
						<Button size="sm" variant="outline" onClick={() => void load()}>
							Retry
						</Button>
					</AlertDescription>
				</Alert>
			)}

			{isLoading ? (
				<div className="grid gap-6 lg:grid-cols-[18rem_1fr]">
					<Skeleton className="h-80" />
					<Skeleton className="h-80" />
				</div>
			) : (
				<div className="grid items-start gap-6 lg:grid-cols-[18rem_1fr]">
					<Card>
						<CardHeader>
							<CardTitle>Registered roles</CardTitle>
						</CardHeader>
						<CardContent className="space-y-2">
							{roles.map((role) => (
								<button
									key={role.id}
									type="button"
									className={`w-full rounded-md border p-3 text-left ${selectedRoleId === role.id ? "border-primary bg-primary/5" : "hover:bg-muted"}`}
									onClick={() => setSelectedRoleId(role.id)}
								>
									<span className="block font-medium">{role.name}</span>
									<span className="mt-1 block text-xs text-muted-foreground">
										{role.assigned_accounts ?? 0} assigned account
										{role.assigned_accounts === 1 ? "" : "s"}
									</span>
								</button>
							))}
							{!roles.length && (
								<p className="text-sm text-muted-foreground">
									No roles are configured.
								</p>
							)}
						</CardContent>
					</Card>

					<Card>
						<CardHeader className="flex flex-row items-start justify-between gap-4 space-y-0">
							<div>
								<CardTitle>{selectedRole?.name ?? "Select a role"}</CardTitle>
								<p className="mt-1 text-sm text-muted-foreground">
									{selectedRole?.description || selectedRole?.slug}
								</p>
							</div>
							<Button
								onClick={() => void save()}
								disabled={
									!selectedRole || isProtectedRole || !isDirty || isSaving
								}
							>
								<Save className="mr-2 size-4" aria-hidden />
								{isSaving ? "Saving…" : "Save permissions"}
							</Button>
						</CardHeader>
						<CardContent className="space-y-5">
							{isProtectedRole && (
								<Alert>
									<LockKeyhole className="size-4" aria-hidden />
									<AlertTitle>Protected role</AlertTitle>
									<AlertDescription>
										The canonical Super Admin role cannot be edited. Its
										existing permissions are shown read-only.
									</AlertDescription>
								</Alert>
							)}
							{groupedPermissions.map(([moduleName, modulePermissions]) => (
								<section key={moduleName} className="space-y-2">
									<h2 className="font-semibold">{moduleName}</h2>
									<div className="grid gap-2 sm:grid-cols-2">
										{modulePermissions.map((permission) => {
											const permissionId = Number(permission.id);
											const isAssigned = rolePermissionIds.has(permissionId);
											return (
												<label
													key={permission.id}
													className="flex items-start gap-2 rounded-md border p-3"
												>
													<input
														type="checkbox"
														checked={
															permission.is_editable
																? selectedPermissionIds.includes(permissionId)
																: isAssigned
														}
														disabled={
															!permission.is_editable ||
															isProtectedRole ||
															isSaving
														}
														onChange={(event) => {
															setSelectedPermissionIds((current) =>
																event.target.checked
																	? [...new Set([...current, permissionId])]
																	: current.filter((id) => id !== permissionId),
															);
														}}
													/>
													<span className="min-w-0">
														<span className="block text-sm font-medium">
															{permission.key_name}
														</span>
														{permission.description && (
															<span className="block text-xs text-muted-foreground">
																{permission.description}
															</span>
														)}
														{!permission.is_editable && (
															<span className="block text-xs text-muted-foreground">
																Restricted — cannot be granted here
															</span>
														)}
													</span>
												</label>
											);
										})}
									</div>
								</section>
							))}
						</CardContent>
					</Card>
				</div>
			)}
		</div>
	);
}
