import { h as createLucideIcon, r as reactExports, V as Users, n as Stethoscope, A as ShieldCheck, i as CalendarDays, Q as Activity, al as GraduationCap, j as jsxRuntimeExports, N as TriangleAlert, B as Button, Y as Card, $ as CardContent, Z as CardHeader, ae as CardTitle, ap as CardDescription, aq as Earth, ar as Link } from "./index-CDSqgPiB.js";
import { A as Alert, b as AlertTitle, a as AlertDescription } from "./alert-BN4JaRLY.js";
import { S as Skeleton } from "./skeleton-BiS2x8bT.js";
import { a as adminManagementService } from "./adminManagement-DcLNKJi5.js";
import { A as ArrowRight } from "./arrow-right-DfwtRR-a.js";
/**
 * @license lucide-react v0.511.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */
const __iconNode = [
  ["path", { d: "M6 3h12", key: "ggurg9" }],
  ["path", { d: "M6 8h12", key: "6g4wlu" }],
  ["path", { d: "m6 13 8.5 8", key: "u1kupk" }],
  ["path", { d: "M6 13h3", key: "wdp6ag" }],
  ["path", { d: "M9 13c6.667 0 6.667-10 0-10", key: "1nkvk2" }]
];
const IndianRupee = createLucideIcon("indian-rupee", __iconNode);
const shortcuts = [
  { title: "Website content", to: "/Admin/Content", icon: Earth },
  { title: "Administrators", to: "/Admin/Administration", icon: ShieldCheck },
  { title: "Roles and permissions", to: "/Admin/Roles", icon: Users },
  {
    title: "Public navigation",
    to: "/Admin/PublicNavigation",
    icon: ArrowRight
  }
];
const metricSkeletonKeys = [
  "patients",
  "doctors",
  "staff",
  "appointments",
  "pending-appointments",
  "classrooms",
  "students"
];
function describeActivity(item) {
  const subject = item.entity_type.replaceAll("_", " ");
  return `${item.action.replaceAll("_", " ")} · ${subject}${item.entity_id ? ` #${item.entity_id}` : ""}`;
}
function formatDate(value) {
  const date = new Date(value);
  return Number.isNaN(date.getTime()) ? value : date.toLocaleString();
}
function SuperAdminDashboard() {
  const [data, setData] = reactExports.useState(null);
  const [isLoading, setIsLoading] = reactExports.useState(true);
  const [error, setError] = reactExports.useState(null);
  const load = reactExports.useCallback(async () => {
    setIsLoading(true);
    setError(null);
    try {
      setData(await adminManagementService.dashboard());
    } catch (cause) {
      setError(
        cause instanceof Error ? cause.message : "Could not load dashboard data."
      );
    } finally {
      setIsLoading(false);
    }
  }, []);
  reactExports.useEffect(() => {
    void load();
  }, [load]);
  const metricCards = data ? [
    {
      label: "Active patients",
      value: data.counts.active_patients,
      icon: Users
    },
    {
      label: "Published doctors",
      value: data.counts.active_doctors,
      icon: Stethoscope
    },
    {
      label: "Active staff",
      value: data.counts.active_staff,
      icon: ShieldCheck
    },
    {
      label: "Appointments today",
      value: data.counts.appointments_today,
      icon: CalendarDays
    },
    {
      label: "Pending appointments",
      value: data.counts.pending_appointments,
      icon: Activity
    },
    {
      label: "Published classrooms",
      value: data.counts.published_classrooms,
      icon: GraduationCap
    },
    {
      label: "Approved students",
      value: data.counts.approved_classroom_students,
      icon: Users
    }
  ] : [];
  return /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "mx-auto max-w-7xl space-y-6 p-4 sm:p-6", children: [
    /* @__PURE__ */ jsxRuntimeExports.jsxs("header", { className: "flex flex-wrap items-end justify-between gap-3", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm font-medium text-primary", children: "Super Admin" }),
        /* @__PURE__ */ jsxRuntimeExports.jsx("h1", { className: "text-2xl font-bold", children: "Control Centre" }),
        /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "mt-1 text-sm text-muted-foreground", children: "System-wide operational summaries and approved administration tools." })
      ] }),
      data && /* @__PURE__ */ jsxRuntimeExports.jsxs("p", { className: "text-xs text-muted-foreground", children: [
        "Updated ",
        formatDate(data.generated_at)
      ] })
    ] }),
    error && /* @__PURE__ */ jsxRuntimeExports.jsxs(Alert, { variant: "destructive", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(TriangleAlert, { className: "size-4", "aria-hidden": true }),
      /* @__PURE__ */ jsxRuntimeExports.jsx(AlertTitle, { children: "Dashboard data unavailable" }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs(AlertDescription, { className: "flex flex-wrap items-center justify-between gap-3", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx("span", { children: error }),
        /* @__PURE__ */ jsxRuntimeExports.jsx(Button, { size: "sm", variant: "outline", onClick: () => void load(), children: "Retry" })
      ] })
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsx(
      "section",
      {
        "aria-label": "System overview",
        className: "grid gap-3 sm:grid-cols-2 xl:grid-cols-4",
        children: isLoading ? metricSkeletonKeys.map((key) => /* @__PURE__ */ jsxRuntimeExports.jsx(Skeleton, { className: "h-28 rounded-lg" }, key)) : metricCards.map(({ label, value, icon: Icon }) => /* @__PURE__ */ jsxRuntimeExports.jsx(Card, { children: /* @__PURE__ */ jsxRuntimeExports.jsxs(CardContent, { className: "flex items-center justify-between gap-3 p-4", children: [
          /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
            /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm text-muted-foreground", children: label }),
            /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "mt-1 text-2xl font-semibold", children: value.toLocaleString() })
          ] }),
          /* @__PURE__ */ jsxRuntimeExports.jsx(Icon, { className: "size-5 text-primary", "aria-hidden": true })
        ] }) }, label))
      }
    ),
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "grid gap-6 lg:grid-cols-2", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsxs(Card, { children: [
        /* @__PURE__ */ jsxRuntimeExports.jsxs(CardHeader, { children: [
          /* @__PURE__ */ jsxRuntimeExports.jsxs(CardTitle, { className: "flex items-center gap-2", children: [
            /* @__PURE__ */ jsxRuntimeExports.jsx(IndianRupee, { className: "size-5", "aria-hidden": true }),
            "Monthly completed payments"
          ] }),
          /* @__PURE__ */ jsxRuntimeExports.jsx(CardDescription, { children: "Aggregate totals from completed payments this calendar month, grouped by currency." })
        ] }),
        /* @__PURE__ */ jsxRuntimeExports.jsx(CardContent, { children: isLoading ? /* @__PURE__ */ jsxRuntimeExports.jsx(Skeleton, { className: "h-8 w-40" }) : (data == null ? void 0 : data.monthly_revenue.length) ? /* @__PURE__ */ jsxRuntimeExports.jsx("ul", { className: "space-y-2", children: data.monthly_revenue.map(({ currency, total }) => /* @__PURE__ */ jsxRuntimeExports.jsxs("li", { className: "flex justify-between gap-4", children: [
          /* @__PURE__ */ jsxRuntimeExports.jsx("span", { children: currency }),
          /* @__PURE__ */ jsxRuntimeExports.jsx("strong", { children: total.toLocaleString(void 0, {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
          }) })
        ] }, currency)) }) : /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm text-muted-foreground", children: "No completed payments recorded this month." }) })
      ] }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs(Card, { children: [
        /* @__PURE__ */ jsxRuntimeExports.jsxs(CardHeader, { children: [
          /* @__PURE__ */ jsxRuntimeExports.jsxs(CardTitle, { className: "flex items-center gap-2", children: [
            /* @__PURE__ */ jsxRuntimeExports.jsx(TriangleAlert, { className: "size-5", "aria-hidden": true }),
            "Approval queue"
          ] }),
          /* @__PURE__ */ jsxRuntimeExports.jsx(CardDescription, { children: "Requests across account, classroom, and profile-link workflows." })
        ] }),
        /* @__PURE__ */ jsxRuntimeExports.jsx(CardContent, { children: isLoading ? /* @__PURE__ */ jsxRuntimeExports.jsx(Skeleton, { className: "h-8 w-24" }) : /* @__PURE__ */ jsxRuntimeExports.jsxs(jsxRuntimeExports.Fragment, { children: [
          /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-3xl font-semibold", children: (data == null ? void 0 : data.counts.pending_approvals.total.toLocaleString()) ?? "—" }),
          /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm text-muted-foreground", children: "pending requests" }),
          /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "mt-3 text-sm text-muted-foreground", children: "This is a count only. Patient and classroom approval records remain in their existing, separately authorized workflows." })
        ] }) })
      ] })
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "grid gap-6 lg:grid-cols-2", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsxs(Card, { children: [
        /* @__PURE__ */ jsxRuntimeExports.jsxs(CardHeader, { children: [
          /* @__PURE__ */ jsxRuntimeExports.jsx(CardTitle, { children: "Recent control-centre activity" }),
          /* @__PURE__ */ jsxRuntimeExports.jsx(CardDescription, { children: "Safe summary fields only; legacy audit records do not reliably retain the canonical admin actor." })
        ] }),
        /* @__PURE__ */ jsxRuntimeExports.jsx(CardContent, { children: isLoading ? /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-3", children: [
          /* @__PURE__ */ jsxRuntimeExports.jsx(Skeleton, { className: "h-6 w-full" }),
          /* @__PURE__ */ jsxRuntimeExports.jsx(Skeleton, { className: "h-6 w-4/5" }),
          /* @__PURE__ */ jsxRuntimeExports.jsx(Skeleton, { className: "h-6 w-3/5" })
        ] }) : (data == null ? void 0 : data.recent_activity.length) ? /* @__PURE__ */ jsxRuntimeExports.jsx("ul", { className: "space-y-3", children: data.recent_activity.map((item) => /* @__PURE__ */ jsxRuntimeExports.jsxs(
          "li",
          {
            className: "flex flex-wrap justify-between gap-2 border-b pb-2 last:border-0",
            children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx("span", { className: "text-sm capitalize", children: describeActivity(item) }),
              /* @__PURE__ */ jsxRuntimeExports.jsx("time", { className: "text-xs text-muted-foreground", children: formatDate(item.created_at) })
            ]
          },
          item.id
        )) }) : /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm text-muted-foreground", children: "No matching control-centre activity is recorded." }) })
      ] }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs(Card, { children: [
        /* @__PURE__ */ jsxRuntimeExports.jsxs(CardHeader, { children: [
          /* @__PURE__ */ jsxRuntimeExports.jsx(CardTitle, { children: "Quick access" }),
          /* @__PURE__ */ jsxRuntimeExports.jsx(CardDescription, { children: "Verified Super Admin workflows." })
        ] }),
        /* @__PURE__ */ jsxRuntimeExports.jsx(CardContent, { className: "grid gap-2 sm:grid-cols-2", children: shortcuts.map(({ title, to, icon: Icon }) => /* @__PURE__ */ jsxRuntimeExports.jsx(
          Button,
          {
            asChild: true,
            variant: "outline",
            className: "justify-start",
            children: /* @__PURE__ */ jsxRuntimeExports.jsxs(Link, { to, children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(Icon, { className: "mr-2 size-4", "aria-hidden": true }),
              title
            ] })
          },
          to
        )) })
      ] })
    ] }),
    (data == null ? void 0 : data.monitoring_gaps.length) ? /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "grid gap-6 lg:grid-cols-2", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsxs(Alert, { children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx(Activity, { className: "size-4", "aria-hidden": true }),
        /* @__PURE__ */ jsxRuntimeExports.jsx(AlertTitle, { children: "Monitoring limitations" }),
        /* @__PURE__ */ jsxRuntimeExports.jsx(AlertDescription, { children: /* @__PURE__ */ jsxRuntimeExports.jsx("ul", { className: "list-disc space-y-1 pl-5", children: data.monitoring_gaps.map((gap) => /* @__PURE__ */ jsxRuntimeExports.jsx("li", { children: gap }, gap)) }) })
      ] }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs(Alert, { children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx(TriangleAlert, { className: "size-4", "aria-hidden": true }),
        /* @__PURE__ */ jsxRuntimeExports.jsx(AlertTitle, { children: "Not integrated" }),
        /* @__PURE__ */ jsxRuntimeExports.jsx(AlertDescription, { children: /* @__PURE__ */ jsxRuntimeExports.jsx("ul", { className: "list-disc space-y-1 pl-5", children: data.not_integrated.map((gap) => /* @__PURE__ */ jsxRuntimeExports.jsx("li", { children: gap }, gap)) }) })
      ] })
    ] }) : null
  ] });
}
export {
  SuperAdminDashboard as default
};
