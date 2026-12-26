import { useEffect, useState } from "react";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Switch } from "@/components/ui/switch";
import { navigationService } from "@/services/navigation";
import { toast } from "sonner";

type NavigationSection = {
	id: number;
	section_key: string;
	section_label: string;
	section_order: number;
	is_active: number;
	is_system: number;
};

type NavigationItem = {
	id: number;
	menu_key: string;
	label: string;
	route_path: string;
	icon_key: string;
	section_id: number;
	sort_order: number;
	required_permission: string | null;
	is_active: number;
	is_system: number;
};

type RegisteredPermission = {
	key_name: string;
	module_name: string;
	description: string;
};

export default function NavigationManagementPage() {
	const [sections, setSections] = useState<NavigationSection[]>([]);
	const [items, setItems] = useState<NavigationItem[]>([]);
	const [permissions, setPermissions] = useState<RegisteredPermission[]>([]);
	const [routes, setRoutes] = useState<string[]>([]);
	const [icons, setIcons] = useState<string[]>([]);
	const [loading, setLoading] = useState(true);

	const load = async () => {
		setLoading(true);
		try {
			const data = await navigationService.adminList();
			setSections(data.sections as NavigationSection[]);
			setItems(data.items as NavigationItem[]);
			setPermissions(data.permissions as RegisteredPermission[]);
			setRoutes(data.approved_routes);
			setIcons(data.approved_icons);
		} catch (error) {
			toast.error(error instanceof Error ? error.message : "Could not load navigation.");
		} finally {
			setLoading(false);
		}
	};

	useEffect(() => {
		void load();
	}, []);

	const saveItem = async (item: NavigationItem) => {
		try {
			await navigationService.update({
				id: item.id,
				label: item.label,
				icon_key: item.icon_key,
				section_id: item.section_id,
				sort_order: item.sort_order,
				required_permission: item.required_permission ?? "",
				is_active: Boolean(item.is_active),
			});
			toast.success("Navigation item updated.");
			await load();
		} catch (error) {
			toast.error(error instanceof Error ? error.message : "Could not update item.");
		}
	};

	const setItemStatus = async (item: NavigationItem, isActive: boolean) => {
		try {
			await navigationService.status(item.id, isActive);
			setItems((current) =>
				current.map((entry) => entry.id === item.id ? { ...entry, is_active: isActive ? 1 : 0 } : entry),
			);
			toast.success("Navigation status updated.");
		} catch (error) {
			toast.error(error instanceof Error ? error.message : "Could not update status.");
		}
	};

	const restoreDefaults = async () => {
		if (!window.confirm("Restore the approved default navigation? Custom menu items will be preserved.")) return;
		try {
			await navigationService.restoreDefaults();
			toast.success("Default navigation restored.");
			await load();
		} catch (error) {
			toast.error(error instanceof Error ? error.message : "Could not restore defaults.");
		}
	};

	const updateItem = (id: number, patch: Partial<NavigationItem>) => {
		setItems((current) => current.map((item) => item.id === id ? { ...item, ...patch } : item));
	};

	const moveItem = async (item: NavigationItem, direction: -1 | 1) => {
		const siblings = items
			.filter((entry) => entry.section_id === item.section_id)
			.sort((a, b) => a.sort_order - b.sort_order);
		const index = siblings.findIndex((entry) => entry.id === item.id);
		const neighbor = siblings[index + direction];
		if (!neighbor) return;
		try {
			await navigationService.reorder([
				{ id: item.id, section_id: item.section_id, sort_order: neighbor.sort_order },
				{ id: neighbor.id, section_id: neighbor.section_id, sort_order: item.sort_order },
			]);
			await load();
			toast.success("Navigation order updated.");
		} catch (error) {
			toast.error(error instanceof Error ? error.message : "Could not reorder item.");
		}
	};

	return (
		<div className="mx-auto max-w-7xl space-y-6 p-4 sm:p-6">
			<header className="flex flex-wrap items-end justify-between gap-3">
				<div>
					<p className="text-sm font-medium text-primary">Central Administration</p>
					<h1 className="text-2xl font-bold">Navigation Management</h1>
				</div>
				<Button variant="outline" onClick={() => void restoreDefaults()} disabled={loading}>
					Restore approved defaults
				</Button>
			</header>

			<Card>
				<CardHeader>
					<CardTitle>Sections</CardTitle>
				</CardHeader>
				<CardContent className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
					{sections.map((section) => (
						<div key={section.id} className="rounded-lg border p-3">
							<p className="font-semibold">{section.section_label}</p>
							<p className="text-xs text-muted-foreground">
								{section.section_key} · Order {section.section_order}
							</p>
						</div>
					))}
				</CardContent>
			</Card>

			<Card>
				<CardHeader>
					<CardTitle>Menu Items</CardTitle>
				</CardHeader>
				<CardContent className="space-y-3">
					{loading ? (
						<p className="text-sm text-muted-foreground">Loading navigation configuration…</p>
					) : items.map((item) => (
						<div key={item.id} className="rounded-xl border bg-card p-4">
							<div className="grid gap-4 xl:grid-cols-[minmax(220px,1.3fr)_minmax(180px,1fr)_minmax(220px,1.2fr)_auto]">
								<div className="min-w-0 space-y-2">
									<div>
										<Label htmlFor={`nav-label-${item.id}`}>Menu title</Label>
										<Input id={`nav-label-${item.id}`} className="mt-1" value={item.label} onChange={(event) => updateItem(item.id, { label: event.target.value })} />
									</div>
									<p className="text-xs leading-5 text-muted-foreground">
										Description: Menu key <span className="font-medium text-foreground">{item.menu_key}</span>
									</p>
									<p className="break-all text-xs leading-5 text-muted-foreground">
										Destination: <span className="font-medium text-foreground">{item.route_path}</span>
									</p>
								</div>
								<div className="space-y-3">
									<div>
										<Label>Parent menu / section</Label>
										<select className="mt-1 h-10 w-full rounded-md border bg-background px-2 text-sm" value={item.section_id} onChange={(event) => updateItem(item.id, { section_id: Number(event.target.value) })}>
											{sections.map((section) => <option key={section.id} value={section.id}>{section.section_label}</option>)}
										</select>
									</div>
									<div>
										<Label>Icon</Label>
										<select className="mt-1 h-10 w-full rounded-md border bg-background px-2 text-sm" value={item.icon_key} onChange={(event) => updateItem(item.id, { icon_key: event.target.value })}>
											{icons.map((icon) => <option key={icon} value={icon}>{icon}</option>)}
										</select>
									</div>
								</div>
								<div className="space-y-3">
									<div>
										<Label>Permission</Label>
										<select className="mt-1 h-10 w-full rounded-md border bg-background px-2 text-sm" value={item.required_permission ?? ""} onChange={(event) => updateItem(item.id, { required_permission: event.target.value || null })}>
											<option value="">Public menu</option>
											{permissions.map((permission) => <option key={permission.key_name} value={permission.key_name}>{permission.key_name}</option>)}
										</select>
										{item.required_permission && (
											<p className="mt-1 text-xs leading-5 text-muted-foreground">
												{permissions.find((permission) => permission.key_name === item.required_permission)?.description ?? "Restricted by registered permission"}
											</p>
										)}
									</div>
									<div>
										<Label htmlFor={`nav-order-${item.id}`}>Display order</Label>
										<Input id={`nav-order-${item.id}`} className="mt-1" type="number" min="0" value={item.sort_order} onChange={(event) => updateItem(item.id, { sort_order: Number(event.target.value) })} />
									</div>
								</div>
								<div className="flex flex-wrap items-end gap-2 xl:flex-col xl:justify-start">
									<div className="flex min-h-10 items-center gap-2 rounded-md border px-3">
										<Label className="whitespace-nowrap">Visible</Label>
										<Switch checked={Boolean(item.is_active)} onCheckedChange={(checked) => void setItemStatus(item, checked)} aria-label={`Toggle ${item.label}`} />
									</div>
									<div className="flex gap-1">
										<Button size="sm" variant="outline" disabled={loading} onClick={() => void moveItem(item, -1)} aria-label={`Move ${item.label} up`}>Up</Button>
										<Button size="sm" variant="outline" disabled={loading} onClick={() => void moveItem(item, 1)} aria-label={`Move ${item.label} down`}>Down</Button>
									</div>
									<Button size="sm" onClick={() => void saveItem(item)}>Save</Button>
								</div>
							</div>
						</div>
					))}
				</CardContent>
			</Card>

			<p className="text-xs text-muted-foreground">
				Approved routes: {routes.join(", ") || "None"}.
			</p>
		</div>
	);
}
