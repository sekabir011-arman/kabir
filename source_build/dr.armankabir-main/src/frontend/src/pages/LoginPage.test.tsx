// @vitest-environment jsdom

import { cleanup, fireEvent, render, screen } from "@testing-library/react";
import { afterEach, describe, expect, it } from "vitest";
import LoginPage from "./LoginPage";

afterEach(cleanup);

describe("LoginPage", () => {
	it("shows the protected Super Admin setup link only in the Admin sign-in portal", () => {
		render(<LoginPage />);

		expect(
			screen.queryByRole("link", { name: "First-time Super Admin setup" }),
		).toBeNull();

		fireEvent.click(screen.getByRole("button", { name: "Admin" }));

		expect(
			screen
				.getByRole("link", { name: "First-time Super Admin setup" })
				.getAttribute("href"),
		).toBe("/setup/super-admin/");
		expect(
			screen.getByText(
				"Owner-only setup protected by cPanel Directory Privacy.",
			),
		).toBeTruthy();
	});

	it("shows the Admin signup form with password fields", () => {
		render(<LoginPage />);
		fireEvent.click(screen.getByRole("button", { name: "Admin" }));
		fireEvent.click(
			screen.getByRole("button", { name: "Request Admin Access" }),
		);

		expect(
			screen.getByRole("heading", { name: "Request Administrator Access" }),
		).toBeTruthy();
		expect(screen.getByLabelText("Username")).toBeTruthy();
		expect(screen.getByLabelText("Password")).toBeTruthy();
		expect(screen.getByLabelText("Confirm Password")).toBeTruthy();
	});
});
