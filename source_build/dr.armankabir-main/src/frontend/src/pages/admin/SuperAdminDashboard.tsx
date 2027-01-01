import { Alert, AlertDescription, AlertTitle } from "@/components/ui/alert";
import { Button } from "@/components/ui/button";
import {
	Card,
	CardContent,
	CardDescription,
	CardHeader,
	CardTitle,
} from "@/components/ui/card";
import { Skeleton } from "@/components/ui/skeleton";
import { adminManagementService } from "@/services/adminManagement";
import type { AdminActivity } from "@/services/adminManagement";
import { Link } from "@tanstack/react-router";
import {
	Activity,
	AlertTriangle,
	ArrowRight,
	CalendarDays,
	Globe2,
	GraduationCap,
	IndianRupee,
	ShieldCheck,
	Stethoscope,
	Users,
} from "lucide-react";
import { useCallback, useEffect, useState } from "react";

const shortcuts = [
	{ title: "Website content", to: "/Admin/Content", icon: Globe2 },
	{ title: "Administrators", to: "/Admin/Administration", icon: ShieldCheck },
	{ title: "Roles and permissions", to: "/Admin/Roles", icon: Users },
	{
		title: "Public navigation",
		to: "/Admin/PublicNavigation",
		icon: ArrowRight,
	},
] as const;
const metricSkeletonKeys = [
	"patients",
	"doctors",
	"staff",
	"appointments",
	"pending-appointments",
	"classrooms",
	"students",
];

function describeActivity(item: AdminActivity) {
	const subject = item.entity_type.replaceAll("_", " ");
	return `${item.action.replaceAll("_", " ")} · ${subject}${item.entity_id ? ` #${item.entity_id}` : ""}`;
}

function formatDate(value: string) {
	const date = new Date(value);
	return Number.isNaN(date.getTime()) ? value : date.toLocaleString();
}

export default function SuperAdminDashboard() {
	const [data, setData] = useState<Awaited<
		ReturnType<typeof adminManagementService.dashboard>
	> | null>(null);
	const [isLoading, setIsLoading] = useState(true);
	const [error, setError] = useState<string | null>(null);

	const load = useCallback(async () => {
		setIsLoading(true);
		setError(null);
		try {
			setData(await adminManagementService.dashboard());
		} catch (cause) {
			setError(
				cause instanceof Error
					? cause.message
					: "Could not load dashboard data.",
			);
		} finally {
			setIsLoading(false);
		}
	}, []);

	useEffect(() => {
		void load();
	}, [load]);

	const metricCards = data
		? [
				{
					label: "Active patients",
					value: data.counts.active_patients,
					icon: Users,
				},
				{
					label: "Published doctors",
					value: data.counts.active_doctors,
					icon: Stethoscope,
				},
				{
					label: "Active staff",
					value: data.counts.active_staff,
					icon: ShieldCheck,
				},
				{
					label: "Appointments today",
					value: data.counts.appointments_today,
					icon: CalendarDays,
				},
				{
					label: "Pending appointments",
					value: data.counts.pending_appointments,
					icon: Activity,
				},
				{
					label: "Published classrooms",
					value: data.counts.published_classrooms,
					icon: GraduationCap,
				},
				{
					label: "Approved students",
					value: data.counts.approved_classroom_students,
					icon: Users,
				},
			]
		: [];

	return (
		<div className="mx-auto max-w-7xl space-y-6 p-4 sm:p-6">
			<header className="flex flex-wrap items-end justify-between gap-3">
				<div>
					<p className="text-sm font-medium text-primary">Super Admin</p>
					<h1 className="text-2xl font-bold">Control Centre</h1>
					<p className="mt-1 text-sm text-muted-foreground">
						System-wide operational summaries and approved administration tools.
					</p>
				</div>
				{data && (
					<p className="text-xs text-muted-foreground">
						Updated {formatDate(data.generated_at)}
					</p>
				)}
			</header>

			{error && (
				<Alert variant="destructive">
					<AlertTriangle className="size-4" aria-hidden />
					<AlertTitle>Dashboard data unavailable</AlertTitle>
					<AlertDescription className="flex flex-wrap items-center justify-between gap-3">
						<span>{error}</span>
						<Button size="sm" variant="outline" onClick={() => void load()}>
							Retry
						</Button>
					</AlertDescription>
				</Alert>
			)}

			<section
				aria-label="System overview"
				className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4"
			>
				{isLoading
					? metricSkeletonKeys.map((key) => (
							<Skeleton key={key} className="h-28 rounded-lg" />
						))
					: metricCards.map(({ label, value, icon: Icon }) => (
							<Card key={label}>
								<CardContent className="flex items-center justify-between gap-3 p-4">
									<div>
										<p className="text-sm text-muted-foreground">{label}</p>
										<p className="mt-1 text-2xl font-semibold">
											{value.toLocaleString()}
										</p>
									</div>
									<Icon className="size-5 text-primary" aria-hidden />
								</CardContent>
							</Card>
						))}
			</section>

			<div className="grid gap-6 lg:grid-cols-2">
				<Card>
					<CardHeader>
						<CardTitle className="flex items-center gap-2">
							<IndianRupee className="size-5" aria-hidden />
							Monthly completed payments
						</CardTitle>
						<CardDescription>
							Aggregate totals from completed payments this calendar month,
							grouped by currency.
						</CardDescription>
					</CardHeader>
					<CardContent>
						{isLoading ? (
							<Skeleton className="h-8 w-40" />
						) : data?.monthly_revenue.length ? (
							<ul className="space-y-2">
								{data.monthly_revenue.map(({ currency, total }) => (
									<li key={currency} className="flex justify-between gap-4">
										<span>{currency}</span>
										<strong>
											{total.toLocaleString(undefined, {
												minimumFractionDigits: 2,
												maximumFractionDigits: 2,
											})}
										</strong>
									</li>
								))}
							</ul>
						) : (
							<p className="text-sm text-muted-foreground">
								No completed payments recorded this month.
							</p>
						)}
					</CardContent>
				</Card>

				<Card>
					<CardHeader>
						<CardTitle className="flex items-center gap-2">
							<AlertTriangle className="size-5" aria-hidden />
							Approval queue
						</CardTitle>
						<CardDescription>
							Requests across account, classroom, and profile-link workflows.
						</CardDescription>
					</CardHeader>
					<CardContent>
						{isLoading ? (
							<Skeleton className="h-8 w-24" />
						) : (
							<>
								<p className="text-3xl font-semibold">
									{data?.counts.pending_approvals.total.toLocaleString() ?? "—"}
								</p>
								<p className="text-sm text-muted-foreground">
									pending requests
								</p>
								<p className="mt-3 text-sm text-muted-foreground">
									This is a count only. Patient and classroom approval records
									remain in their existing, separately authorized workflows.
								</p>
							</>
						)}
					</CardContent>
				</Card>
			</div>

			<div className="grid gap-6 lg:grid-cols-2">
				<Card>
					<CardHeader>
						<CardTitle>Recent control-centre activity</CardTitle>
						<CardDescription>
							Safe summary fields only; legacy audit records do not reliably
							retain the canonical admin actor.
						</CardDescription>
					</CardHeader>
					<CardContent>
						{isLoading ? (
							<div className="space-y-3">
								<Skeleton className="h-6 w-full" />
								<Skeleton className="h-6 w-4/5" />
								<Skeleton className="h-6 w-3/5" />
							</div>
						) : data?.recent_activity.length ? (
							<ul className="space-y-3">
								{data.recent_activity.map((item) => (
									<li
										key={item.id}
										className="flex flex-wrap justify-between gap-2 border-b pb-2 last:border-0"
									>
										<span className="text-sm capitalize">
											{describeActivity(item)}
										</span>
										<time className="text-xs text-muted-foreground">
											{formatDate(item.created_at)}
										</time>
									</li>
								))}
							</ul>
						) : (
							<p className="text-sm text-muted-foreground">
								No matching control-centre activity is recorded.
							</p>
						)}
					</CardContent>
				</Card>

				<Card>
					<CardHeader>
						<CardTitle>Quick access</CardTitle>
						<CardDescription>Verified Super Admin workflows.</CardDescription>
					</CardHeader>
					<CardContent className="grid gap-2 sm:grid-cols-2">
						{shortcuts.map(({ title, to, icon: Icon }) => (
							<Button
								key={to}
								asChild
								variant="outline"
								className="justify-start"
							>
								<Link to={to}>
									<Icon className="mr-2 size-4" aria-hidden />
									{title}
								</Link>
							</Button>
						))}
					</CardContent>
				</Card>
			</div>

			{data?.monitoring_gaps.length ? (
				<div className="grid gap-6 lg:grid-cols-2">
					<Alert>
						<Activity className="size-4" aria-hidden />
						<AlertTitle>Monitoring limitations</AlertTitle>
						<AlertDescription>
							<ul className="list-disc space-y-1 pl-5">
								{data.monitoring_gaps.map((gap) => (
									<li key={gap}>{gap}</li>
								))}
							</ul>
						</AlertDescription>
					</Alert>
					<Alert>
						<AlertTriangle className="size-4" aria-hidden />
						<AlertTitle>Not integrated</AlertTitle>
						<AlertDescription>
							<ul className="list-disc space-y-1 pl-5">
								{data.not_integrated.map((gap) => (
									<li key={gap}>{gap}</li>
								))}
							</ul>
						</AlertDescription>
					</Alert>
				</div>
			) : null}
		</div>
	);
}
