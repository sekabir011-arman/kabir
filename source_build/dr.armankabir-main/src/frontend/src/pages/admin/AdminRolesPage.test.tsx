// @vitest-environment jsdom

import {
	cleanup,
	fireEvent,
	render,
	screen,
	waitFor,
} from "@testing-library/react";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import AdminRolesPage from "./AdminRolesPage";

const mocks = vi.hoisted(() => ({
	roles: vi.fn(),
	assignPermissions: vi.fn(),
}));

vi.mock("@/services/adminManagement", () => ({
	adminManagementService: {
		roles: mocks.roles,
		assignPermissions: mocks.assignPermissions,
	},
}));

beforeEach(() => {
	mocks.roles.mockResolvedValue({
		roles: [
			{
				id: 1,
				name: "Super Admin",
				slug: "super_admin",
				is_system: true,
				assigned_accounts: 1,
			},
			{
				id: 2,
				name: "Website Admin",
				slug: "website_admin",
				is_system: false,
				assigned_accounts: 1,
			},
		],
		permissions: [
			{
				id: 10,
				key_name: "manage_homepage_content",
				module_name: "Website",
				is_editable: true,
			},
			{
				id: 20,
				key_name: "view_patients",
				module_name: "Patients",
				is_editable: false,
			},
		],
		role_permissions: [
			{ role_id: 1, permission_id: 10 },
			{ role_id: 2, permission_id: 20 },
		],
	});
	mocks.assignPermissions.mockResolvedValue({
		role_id: 2,
		permission_ids: [10],
	});
});

afterEach(cleanup);

describe("AdminRolesPage", () => {
	it("keeps the canonical Super Admin role immutable", async () => {
		render(<AdminRolesPage />);
		await screen.findByText("Super Admin");
		expect(
			(
				screen.getByRole("button", {
					name: "Save permissions",
				}) as HTMLButtonElement
			).disabled,
		).toBe(true);
		expect(
			(screen.getByLabelText(/manage_homepage_content/) as HTMLInputElement)
				.disabled,
		).toBe(true);
	});

	it("does not submit restricted patient permissions when editing an allowed module", async () => {
		render(<AdminRolesPage />);
		fireEvent.click(
			await screen.findByRole("button", { name: /Website Admin/ }),
		);

		const patientPermission = await screen.findByLabelText(/view_patients/);
		expect((patientPermission as HTMLInputElement).checked).toBe(true);
		expect((patientPermission as HTMLInputElement).disabled).toBe(true);

		fireEvent.click(screen.getByLabelText(/manage_homepage_content/));
		fireEvent.click(screen.getByRole("button", { name: "Save permissions" }));

		await waitFor(() => {
			expect(mocks.assignPermissions).toHaveBeenCalledWith(2, [10]);
		});
	});
});
