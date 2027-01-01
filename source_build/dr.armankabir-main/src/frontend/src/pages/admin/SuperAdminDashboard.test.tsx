// @vitest-environment jsdom

import { cleanup, render, screen } from "@testing-library/react";
import type { ReactNode } from "react";
import { afterEach, describe, expect, it, vi } from "vitest";
import SuperAdminDashboard from "./SuperAdminDashboard";

const mocks = vi.hoisted(() => ({ dashboard: vi.fn() }));

vi.mock("@/services/adminManagement", () => ({
	adminManagementService: { dashboard: mocks.dashboard },
}));

vi.mock("@tanstack/react-router", () => ({
	Link: ({ to, children }: { to: string; children: ReactNode }) => (
		<a href={to}>{children}</a>
	),
}));

afterEach(cleanup);

describe("SuperAdminDashboard", () => {
	it("renders aggregate values, currency-specific revenue, and monitoring gaps from the API", async () => {
		mocks.dashboard.mockResolvedValue({
			generated_at: "2026-12-04T10:00:00+00:00",
			counts: {
				active_patients: 120,
				active_doctors: 8,
				active_staff: 12,
				appointments_today: 5,
				pending_appointments: 2,
				published_classrooms: 3,
				approved_classroom_students: 24,
				pending_approvals: {
					total: 4,
					staff_and_doctor_accounts: 0,
					patient_accounts: 1,
					classroom_students: 2,
					doctor_profile_links: 0,
					classroom_enrollments: 1,
					administrator_access: 0,
				},
			},
			monthly_revenue: [{ currency: "BDT", total: 1250 }],
			recent_activity: [],
			monitoring_gaps: ["External service checks are not configured."],
			not_integrated: ["Staff workflows are unavailable."],
		});

		render(<SuperAdminDashboard />);

		expect(await screen.findByText("120")).toBeTruthy();
		expect(screen.getByText("Published doctors")).toBeTruthy();
		expect(screen.getByText("BDT")).toBeTruthy();
		expect(screen.getByText("1,250.00")).toBeTruthy();
		expect(screen.getByText("Monitoring limitations")).toBeTruthy();
		expect(screen.getByText("Not integrated")).toBeTruthy();
	});
});
