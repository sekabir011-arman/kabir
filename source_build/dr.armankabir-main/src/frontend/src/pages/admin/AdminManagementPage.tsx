import { Alert, AlertDescription, AlertTitle } from "@/components/ui/alert";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import {
	type AdminActivity,
	type CentralAdminAccount,
	adminManagementService,
} from "@/services/adminManagement";
import { AlertTriangle, History, ShieldCheck } from "lucide-react";
import { useCallback, useEffect, useState } from "react";
import { toast } from "sonner";

export default function AdminManagementPage() {
	const [admins, setAdmins] = useState<CentralAdminAccount[]>([]);
	const [search, setSearch] = useState("");
	const [expandedAccountId, setExpandedAccountId] = useState<number | null>(
		null,
	);
	const [accountActivity, setAccountActivity] = useState<AdminActivity[]>([]);
	const [isLoadingActivity, setIsLoadingActivity] = useState(false);
	const [error, setError] = useState<string | null>(null);

	const load = useCallback(async () => {
		setError(null);
		try {
			setAdmins((await adminManagementService.list(1, search)).items);
		} catch (cause) {
			setError(
				cause instanceof Error
					? cause.message
					: "Could not load administrators.",
			);
		}
	}, [search]);

	useEffect(() => {
		void load();
	}, [load]);

	const changeStatus = async (account: CentralAdminAccount) => {
		if (
			account.is_canonical ||
			!account.is_active ||
			!window.confirm(
				`Deactivate ${account.username}? Their active sessions will be revoked.`,
			)
		)
			return;
		try {
			await adminManagementService.status(account.id, "deactivate");
			toast.success("Administrator deactivated; active sessions were revoked.");
			await load();
		} catch (cause) {
			toast.error(
				cause instanceof Error
					? cause.message
					: "Could not update administrator.",
			);
		}
	};

	const toggleHistory = async (account: CentralAdminAccount) => {
		if (expandedAccountId === account.id) {
			setExpandedAccountId(null);
			return;
		}
		setExpandedAccountId(account.id);
		setIsLoadingActivity(true);
		try {
			const result = await adminManagementService.audit(1, "admin", account.id);
			setAccountActivity(result.items);
		} catch (cause) {
			setAccountActivity([]);
			toast.error(
				cause instanceof Error
					? cause.message
					: "Could not load account activity.",
			);
		} finally {
			setIsLoadingActivity(false);
		}
	};

	return (
		<div className="mx-auto max-w-7xl space-y-6 p-4 sm:p-6">
			<header>
				<p className="text-sm font-medium text-primary">Super Admin</p>
				<h1 className="text-2xl font-bold">Administrator accounts</h1>
				<p className="mt-1 text-sm text-muted-foreground">
					Review account roles, activity, and session status. Creating accounts,
					assigning roles, and ordinary-admin activation are disabled.
				</p>
			</header>

			{error && (
				<Alert variant="destructive">
					<AlertTriangle className="size-4" aria-hidden />
					<AlertTitle>Administrator data unavailable</AlertTitle>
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
					<CardTitle>Administrators</CardTitle>
				</CardHeader>
				<CardContent className="space-y-4">
					<div className="flex flex-wrap gap-2">
						<Input
							aria-label="Search administrators"
							value={search}
							onChange={(event) => setSearch(event.target.value)}
							placeholder="Search username or name"
							className="max-w-sm"
						/>
						<Button size="sm" variant="outline" onClick={() => void load()}>
							Refresh
						</Button>
					</div>
					<div className="space-y-3">
						{admins.map((account) => (
							<div key={account.id} className="rounded-lg border p-3">
								<div className="flex flex-wrap items-center justify-between gap-3">
									<div>
										<p className="flex items-center gap-2 font-semibold">
											{account.display_name || account.username}
											{account.is_canonical && (
												<span className="inline-flex items-center gap-1 rounded-full bg-primary/10 px-2 py-0.5 text-xs text-primary">
													<ShieldCheck className="size-3" aria-hidden />{" "}
													Canonical Super Admin
												</span>
											)}
										</p>
										<p className="text-xs text-muted-foreground">
											@{account.username} ·{" "}
											{account.is_active ? "Active" : "Inactive"} · Last login:{" "}
											{account.last_login_at || "Never"}
										</p>
										<p className="mt-1 text-xs text-muted-foreground">
											Roles:{" "}
											{account.roles.length
												? account.roles.join(", ")
												: "None assigned"}
										</p>
									</div>
									<div className="flex flex-wrap gap-2">
										<Button
											size="sm"
											variant="outline"
											onClick={() => void toggleHistory(account)}
										>
											<History className="mr-2 size-4" aria-hidden />
											{expandedAccountId === account.id
												? "Hide activity"
												: "View activity"}
										</Button>
										{account.is_active && !account.is_canonical ? (
											<Button
												size="sm"
												variant="destructive"
												onClick={() => void changeStatus(account)}
											>
												Deactivate
											</Button>
										) : !account.is_active ? (
											<span className="self-center text-xs text-muted-foreground">
												Activation is disabled
											</span>
										) : (
											<span className="self-center text-xs text-muted-foreground">
												Protected account
											</span>
										)}
										{!account.is_canonical && (
											<Button
												size="sm"
												variant="outline"
												onClick={() => {
													if (
														!window.confirm(
															`Revoke all sessions for ${account.username}?`,
														)
													)
														return;
													void adminManagementService
														.revokeSessions(account.id)
														.then(() => toast.success("Sessions revoked."))
														.catch((cause) =>
															toast.error(
																cause instanceof Error
																	? cause.message
																	: "Could not revoke sessions.",
															),
														);
												}}
											>
												Revoke sessions
											</Button>
										)}
									</div>
								</div>
								{expandedAccountId === account.id && (
									<div className="mt-3 border-t pt-3">
										<p className="mb-2 text-sm font-medium">
											Recorded account activity
										</p>
										{isLoadingActivity ? (
											<p className="text-sm text-muted-foreground">
												Loading activity…
											</p>
										) : accountActivity.length ? (
											<ul className="space-y-1 text-sm">
												{accountActivity.map((activity) => (
													<li
														key={activity.id}
														className="flex flex-wrap justify-between gap-2"
													>
														<span>{activity.action.replaceAll("_", " ")}</span>
														<time className="text-xs text-muted-foreground">
															{activity.created_at}
														</time>
													</li>
												))}
											</ul>
										) : (
											<p className="text-sm text-muted-foreground">
												No activity records are available for this account.
											</p>
										)}
										<p className="mt-2 text-xs text-muted-foreground">
											Actor identity is not reliably stored in the legacy audit
											log.
										</p>
									</div>
								)}
							</div>
						))}
						{admins.length === 0 && !error && (
							<p className="text-sm text-muted-foreground">
								No administrator accounts matched this search.
							</p>
						)}
					</div>
				</CardContent>
			</Card>
		</div>
	);
}
