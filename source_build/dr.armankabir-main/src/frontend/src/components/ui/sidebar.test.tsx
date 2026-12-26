// @vitest-environment jsdom

import {
	cleanup,
	fireEvent,
	render,
	screen,
	waitFor,
} from "@testing-library/react";
import { afterEach, describe, expect, it } from "vitest";
import {
	Sidebar,
	SidebarContent,
	SidebarHeader,
	SidebarInset,
	SidebarProvider,
	SidebarTrigger,
	useSidebar,
} from "./sidebar";

function SidebarTestControls() {
	const { isMobile, setOpenMobile } = useSidebar();

	return (
		<>
			<span data-testid="mobile-state">{String(isMobile)}</span>
			<button type="button" onClick={() => setOpenMobile(true)}>
				Open drawer
			</button>
		</>
	);
}

function renderSidebarLayout() {
	return render(
		<SidebarProvider>
			<Sidebar collapsible="icon">
				<SidebarHeader>
					<span>Brand</span>
					<SidebarTrigger />
				</SidebarHeader>
				<SidebarContent>
					<a href="/admin">Admin navigation</a>
				</SidebarContent>
			</Sidebar>
			<SidebarInset>
				<SidebarTestControls />
				<h1>Admin Dashboard</h1>
			</SidebarInset>
		</SidebarProvider>,
	);
}

afterEach(() => {
	cleanup();
	window.innerWidth = 1024;
});

describe("shared sidebar layout", () => {
	it.each([1440, 1024])(
		"reserves the expanded desktop sidebar column at %ipx",
		async (width) => {
			window.innerWidth = width;
			renderSidebarLayout();

			const wrapper = document.querySelector<HTMLElement>(
				'[data-slot="sidebar-wrapper"]',
			);
			expect(wrapper).not.toBeNull();
			expect(wrapper?.className).toContain(
				"lg:grid-cols-[var(--sidebar-width-current)_minmax(0,1fr)]",
			);
			await waitFor(() =>
				expect(wrapper?.style.getPropertyValue("--sidebar-width-current")).toBe(
					"16rem",
				),
			);
			expect(
				screen.getByRole("heading", { name: "Admin Dashboard" }),
			).toBeTruthy();
		},
	);

	it("updates the main-column width when the sidebar collapses", async () => {
		window.innerWidth = 1024;
		renderSidebarLayout();

		const wrapper = document.querySelector<HTMLElement>(
			'[data-slot="sidebar-wrapper"]',
		);
		fireEvent.click(screen.getByRole("button", { name: "Toggle Sidebar" }));

		await waitFor(() =>
			expect(wrapper?.style.getPropertyValue("--sidebar-width-current")).toBe(
				"3rem",
			),
		);
	});

	it.each([768, 390])(
		"uses a solid slide-in drawer without a layout column at %ipx",
		async (width) => {
			window.innerWidth = width;
			renderSidebarLayout();

			const wrapper = document.querySelector<HTMLElement>(
				'[data-slot="sidebar-wrapper"]',
			);
			expect(wrapper?.className).toContain("grid-cols-1");
			expect(wrapper?.className).toContain(
				"lg:grid-cols-[var(--sidebar-width-current)_minmax(0,1fr)]",
			);
			await waitFor(() =>
				expect(screen.getByTestId("mobile-state").textContent).toBe("true"),
			);
			expect(screen.queryByRole("dialog")).toBeNull();

			fireEvent.click(screen.getByRole("button", { name: "Open drawer" }));

			const drawer = await screen.findByRole("dialog", { name: "Sidebar" });
			expect(drawer.getAttribute("data-mobile")).toBe("true");
			expect(drawer.className).toContain("bg-sidebar");
			expect(
				document.querySelector('[data-slot="sheet-overlay"]'),
			).not.toBeNull();

			fireEvent.keyDown(document, { key: "Escape" });
			await waitFor(() => expect(screen.queryByRole("dialog")).toBeNull());
		},
	);
});
