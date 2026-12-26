// @vitest-environment jsdom

import { cleanup, fireEvent, render, screen } from "@testing-library/react";
import { afterEach, describe, expect, it } from "vitest";
import AdminDashboard from "./AdminDashboard";

afterEach(() => {
  cleanup();
});

describe("admin dashboard section navigation", () => {
  it("switches the right-hand view from the dashboard tabs", () => {
    render(<AdminDashboard />);

    const overviewTab = screen.getByRole("tab", { name: "Overview" });
    const panel = screen.getByRole("tabpanel");
    expect(overviewTab.getAttribute("aria-selected")).toBe("true");
    expect(panel.getAttribute("aria-labelledby")).toBe(
      "admin-dashboard-tab-overview",
    );
    expect(
      screen.getByRole("heading", { name: "System Overview" }),
    ).toBeTruthy();

    const approvalsTab = screen.getByRole("tab", { name: "Approvals" });
    fireEvent.mouseDown(approvalsTab, { button: 0, ctrlKey: false });
    expect(approvalsTab.getAttribute("aria-selected")).toBe("true");
    expect(
      screen.getByRole("heading", { name: "Staff / Doctor Approvals" }),
    ).toBeTruthy();
    expect(screen.getByRole("heading", { name: "Pending Staff Applications" }))
      .toBeTruthy();
    expect(
      screen
        .getByRole("heading", { name: "System Overview" })
        .closest(".hidden"),
    ).not.toBeNull();

    const activityTab = screen.getByRole("tab", { name: "Activity" });
    fireEvent.mouseDown(activityTab, { button: 0, ctrlKey: false });
    expect(activityTab.getAttribute("aria-selected")).toBe("true");
    expect(
      screen.getByRole("heading", { name: "Recent Audit Log" }),
    ).toBeTruthy();
    expect(
      screen.getByRole("heading", { name: "Top Actions This Week" }),
    ).toBeTruthy();
    expect(
      screen
        .getByRole("heading", { name: "Staff / Doctor Approvals" })
        .closest(".hidden"),
    ).not.toBeNull();
  });
});
