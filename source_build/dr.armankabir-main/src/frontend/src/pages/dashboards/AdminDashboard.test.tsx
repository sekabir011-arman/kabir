// @vitest-environment jsdom

import { cleanup, render, screen } from "@testing-library/react";
import { afterEach, describe, expect, it } from "vitest";
import AdminDashboard from "./AdminDashboard";

afterEach(() => {
  cleanup();
});

describe("legacy admin dashboard", () => {
  it("directs legacy administrator sessions to the Super Admin portal", () => {
    render(<AdminDashboard />);

    expect(screen.getByRole("alert").textContent).toContain(
      "This legacy administrator dashboard is disabled.",
    );
    expect(screen.getByRole("link", { name: "Super Admin portal" }).getAttribute("href"))
      .toBe("/login?portal=admin");
    expect(screen.queryByRole("tab")).toBeNull();
  });
});
