// @vitest-environment jsdom

import { cleanup, render, screen } from "@testing-library/react";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import AdminManagementPage from "./AdminManagementPage";

const mocks = vi.hoisted(() => ({
	adminManagementService: {
		list: vi.fn(),
		status: vi.fn(),
		audit: vi.fn(),
		revokeSessions: vi.fn(),
	},
}));

vi.mock("@/services/adminManagement", () => ({
	adminManagementService: mocks.adminManagementService,
}));

beforeEach(() => {
	mocks.adminManagementService.list.mockResolvedValue({
		items: [
			{
				id: 1,
				username: "root",
				display_name: "Canonical Root",
				is_active: true,
				is_canonical: true,
				roles: ["Super Admin"],
				last_login_at: "2026-12-04 10:00:00",
			},
			{
				id: 2,
				username: "content-admin",
				display_name: "Content Admin",
				is_active: true,
				is_canonical: false,
				roles: ["Content Admin"],
				last_login_at: null,
			},
		],
		pagination: { total: 2 },
	});
	mocks.adminManagementService.audit.mockResolvedValue({
		items: [],
		pagination: { total: 0 },
	});
});
afterEach(cleanup);

describe("AdminManagementPage", () => {
	it("shows administrator accounts without ordinary administrator creation controls", async () => {
		render(<AdminManagementPage />);
		expect(await screen.findByText("Content Admin")).toBeTruthy();
		expect(
			screen.queryByRole("button", { name: "Create Administrator" }),
		).toBeNull();
		expect(
			screen.getByRole("button", { name: "Revoke sessions" }),
		).toBeTruthy();
	});

	it("protects the canonical account and does not offer ordinary-admin activation", async () => {
		render(<AdminManagementPage />);
		expect(await screen.findByText("Canonical Super Admin")).toBeTruthy();
		expect(screen.getAllByRole("button", { name: "Deactivate" })).toHaveLength(
			1,
		);
		expect(screen.queryByRole("button", { name: "Activate" })).toBeNull();
	});
});
