import { Alert, AlertDescription, AlertTitle } from "@/components/ui/alert";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Skeleton } from "@/components/ui/skeleton";
import {
	type AdminActivity,
	adminManagementService,
} from "@/services/adminManagement";
import { Activity, AlertTriangle } from "lucide-react";
import { useCallback, useEffect, useState } from "react";

function formatDate(value: string) {
	const date = new Date(value);
	return Number.isNaN(date.getTime()) ? value : date.toLocaleString();
}

export default function AdminAuditPage() {
	const [items, setItems] = useState<AdminActivity[]>([]);
	const [page, setPage] = useState(1);
	const [total, setTotal] = useState(0);
	const [isLoading, setIsLoading] = useState(true);
	const [error, setError] = useState<string | null>(null);

	const load = useCallback(async () => {
		setIsLoading(true);
		setError(null);
		try {
			const result = await adminManagementService.audit(page);
			setItems(result.items);
			setTotal(result.pagination.total);
		} catch (cause) {
			setError(
				cause instanceof Error
					? cause.message
					: "Could not load administrative activity.",
			);
		} finally {
			setIsLoading(false);
		}
	}, [page]);

	useEffect(() => {
		void load();
	}, [load]);

	const pageCount = Math.max(1, Math.ceil(total / 24));
	return (
		<div className="mx-auto max-w-7xl space-y-6 p-4 sm:p-6">
			<header>
				<p className="text-sm font-medium text-primary">Super Admin</p>
				<h1 className="text-2xl font-bold">Administrative activity</h1>
				<p className="mt-1 text-sm text-muted-foreground">
					Only action, module, record ID, and timestamp are displayed.
					Patient/clinical audit details are not exposed here.
				</p>
			</header>

			<Alert>
				<Activity className="size-4" aria-hidden />
				<AlertTitle>Legacy audit limitation</AlertTitle>
				<AlertDescription>
					Canonical Super Admin actor identity and failed-operation outcomes are
					not consistently stored by the legacy audit system.
				</AlertDescription>
			</Alert>

			{error && (
				<Alert variant="destructive">
					<AlertTriangle className="size-4" aria-hidden />
					<AlertTitle>Activity unavailable</AlertTitle>
					<AlertDescription className="flex flex-wrap items-center justify-between gap-3">
						<span>{error}</span>
						<Button size="sm" variant="outline" onClick={() => void load()}>
							Retry
						</Button>
					</AlertDescription>
				</Alert>
			)}

			<Card>
				<CardHeader>
					<CardTitle>Control-centre changes</CardTitle>
				</CardHeader>
				<CardContent>
					{isLoading ? (
						<div className="space-y-3">
							<Skeleton className="h-8 w-full" />
							<Skeleton className="h-8 w-full" />
							<Skeleton className="h-8 w-full" />
						</div>
					) : items.length ? (
						<div className="overflow-x-auto">
							<table className="w-full min-w-[38rem] text-left text-sm">
								<thead>
									<tr className="border-b text-muted-foreground">
										<th className="p-2 font-medium">Action</th>
										<th className="p-2 font-medium">Module</th>
										<th className="p-2 font-medium">Record</th>
										<th className="p-2 font-medium">When</th>
									</tr>
								</thead>
								<tbody>
									{items.map((item) => (
										<tr key={item.id} className="border-b last:border-0">
											<td className="p-2 capitalize">
												{item.action.replaceAll("_", " ")}
											</td>
											<td className="p-2 capitalize">
												{item.entity_type.replaceAll("_", " ")}
											</td>
											<td className="p-2">{item.entity_id ?? "—"}</td>
											<td className="p-2 whitespace-nowrap">
												{formatDate(item.created_at)}
											</td>
										</tr>
									))}
								</tbody>
							</table>
						</div>
					) : (
						<p className="text-sm text-muted-foreground">
							No administrative activity records are available.
						</p>
					)}
					<div className="mt-4 flex items-center justify-between">
						<p className="text-sm text-muted-foreground">
							{total.toLocaleString()} records
						</p>
						<div className="flex gap-2">
							<Button
								variant="outline"
								size="sm"
								disabled={page <= 1 || isLoading}
								onClick={() => setPage((current) => current - 1)}
							>
								Previous
							</Button>
							<Button
								variant="outline"
								size="sm"
								disabled={page >= pageCount || isLoading}
								onClick={() => setPage((current) => current + 1)}
							>
								Next
							</Button>
						</div>
					</div>
				</CardContent>
			</Card>
		</div>
	);
}
