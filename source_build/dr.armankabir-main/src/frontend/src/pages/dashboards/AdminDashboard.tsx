export default function AdminDashboard() {
	return (
		<div className="p-6 text-center text-sm text-muted-foreground" role="alert">
			This legacy administrator dashboard is disabled. Sign in through the{" "}
			<a className="underline" href="/login?portal=admin">
				Super Admin portal
			</a>
			.
		</div>
	);
}
