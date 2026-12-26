import { Sidebar } from "@/components/Sidebar";
import {
	SidebarInset,
	SidebarProvider,
	useSidebar,
} from "@/components/ui/sidebar";
import { Menu } from "lucide-react";
import type { ReactNode } from "react";

export interface LayoutProps {
	children: ReactNode;
	currentPageName?: string;
}

function MobileMenuButton() {
	const { setOpenMobile } = useSidebar();

	return (
		<button
			type="button"
			className="inline-flex h-9 w-9 items-center justify-center rounded-md text-foreground hover:bg-muted lg:hidden"
			aria-label="Open navigation menu"
			onClick={() => setOpenMobile(true)}
		>
			<Menu className="h-5 w-5" aria-hidden="true" />
		</button>
	);
}

export default function Layout({ children, currentPageName }: LayoutProps) {
	return (
		<SidebarProvider
			defaultOpen
			className="h-dvh min-h-0 w-full overflow-hidden"
		>
			<Sidebar />
			<SidebarInset className="min-w-0 min-h-0 overflow-hidden">
				<header className="flex min-h-14 shrink-0 items-center gap-3 border-b border-border bg-background px-4 py-2">
					<MobileMenuButton />
					<h1 className="min-w-0 flex-1 break-words text-sm font-semibold leading-tight text-foreground">
						{currentPageName ?? "Dashboard"}
					</h1>
				</header>
				<main className="min-h-0 min-w-0 w-full flex-1 overflow-x-hidden overflow-y-auto">
					{children}
				</main>
				<footer className="hidden shrink-0 border-t border-border bg-card px-6 py-3 lg:block">
					<p className="text-center text-xs text-muted-foreground">
						© {new Date().getFullYear()} Dr. Arman Kabir Care. Healthcare
						Management System powered by PHP &amp; MySQL on cPanel.{" "}
						<a
							href="https://drarmankabir.com"
							target="_blank"
							rel="noopener noreferrer"
							className="font-medium transition-colors hover:text-primary"
						>
							Learn More
						</a>
					</p>
				</footer>
			</SidebarInset>
		</SidebarProvider>
	);
}
