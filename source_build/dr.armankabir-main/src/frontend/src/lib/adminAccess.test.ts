import { describe, expect, it } from "vitest";
import {
	type AdminSection,
	canAccessAdminPath,
	canAccessAdminSection,
	getAdminPrincipal,
} from "./adminAccess";

const adminSections: AdminSection[] = [
	"dashboard",
	"content",
	"announcements",
	"staff",
	"uploads",
	"history",
	"archive",
	"roles",
	"audit",
	"settings",
];

describe("admin section access", () => {
	it("denies ordinary Content Admin and legacy System Admin principals", () => {
		for (const section of adminSections) {
			expect(canAccessAdminSection("content-admin", section)).toBe(false);
			expect(canAccessAdminSection("system-admin", section)).toBe(false);
		}
	});

	it("denies admin sections to other principals", () => {
		for (const section of adminSections) {
			expect(canAccessAdminSection("other", section)).toBe(false);
		}
	});

	it("resolves only the canonical Super Admin as an administrator principal", () => {
		expect(getAdminPrincipal(true, null)).toBe("other");
		expect(getAdminPrincipal(false, "admin")).toBe("other");
		expect(getAdminPrincipal(false, "content_admin")).toBe("other");
		expect(getAdminPrincipal(false, "system_admin")).toBe("other");
		expect(getAdminPrincipal(true, "super_admin")).toBe("super-admin");
		expect(getAdminPrincipal(true, "doctor")).toBe("other");
	});

	it("blocks Content Admin direct URLs outside the approved routes", () => {
		expect(canAccessAdminPath("content-admin", "/Admin/Content")).toBe(false);
		expect(canAccessAdminPath("content-admin", "/Admin/Announcements")).toBe(
			false,
		);
		expect(canAccessAdminPath("content-admin", "/Admin/Staff")).toBe(false);
		expect(canAccessAdminPath("content-admin", "/Patients")).toBe(false);
		expect(canAccessAdminPath("content-admin", "/Settings")).toBe(false);
		expect(canAccessAdminPath("content-admin", "/MedicalCalculators")).toBe(
			false,
		);
		expect(canAccessAdminPath("system-admin", "/Admin/Settings")).toBe(false);
		expect(canAccessAdminPath("super-admin", "/Admin/Announcements")).toBe(
			true,
		);
		expect(canAccessAdminPath("super-admin", "/Admin/Settings")).toBe(true);
		expect(canAccessAdminPath("other", "/Admin/Settings")).toBe(false);
	});

	it("allows only Super Admin announcement management", () => {
		expect(canAccessAdminSection("super-admin", "announcements")).toBe(true);
		expect(canAccessAdminSection("content-admin", "announcements")).toBe(false);
		expect(canAccessAdminSection("system-admin", "announcements")).toBe(false);
	});
});
