import { r as reactExports, j as jsxRuntimeExports, Q as Activity, N as TriangleAlert, B as Button, Y as Card, Z as CardHeader, ae as CardTitle, $ as CardContent } from "./index-ryMFcu4g.js";
import { A as Alert, b as AlertTitle, a as AlertDescription } from "./alert-B0pY0tLq.js";
import { S as Skeleton } from "./skeleton-C17GR83F.js";
import { a as adminManagementService } from "./adminManagement-DOLX5tGc.js";
function formatDate(value) {
  const date = new Date(value);
  return Number.isNaN(date.getTime()) ? value : date.toLocaleString();
}
function AdminAuditPage() {
  const [items, setItems] = reactExports.useState([]);
  const [page, setPage] = reactExports.useState(1);
  const [total, setTotal] = reactExports.useState(0);
  const [isLoading, setIsLoading] = reactExports.useState(true);
  const [error, setError] = reactExports.useState(null);
  const load = reactExports.useCallback(async () => {
    setIsLoading(true);
    setError(null);
    try {
      const result = await adminManagementService.audit(page);
      setItems(result.items);
      setTotal(result.pagination.total);
    } catch (cause) {
      setError(
        cause instanceof Error ? cause.message : "Could not load administrative activity."
      );
    } finally {
      setIsLoading(false);
    }
  }, [page]);
  reactExports.useEffect(() => {
    void load();
  }, [load]);
  const pageCount = Math.max(1, Math.ceil(total / 24));
  return /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "mx-auto max-w-7xl space-y-6 p-4 sm:p-6", children: [
    /* @__PURE__ */ jsxRuntimeExports.jsxs("header", { children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm font-medium text-primary", children: "Super Admin" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("h1", { className: "text-2xl font-bold", children: "Administrative activity" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "mt-1 text-sm text-muted-foreground", children: "Only action, module, record ID, and timestamp are displayed. Patient/clinical audit details are not exposed here." })
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs(Alert, { children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(Activity, { className: "size-4", "aria-hidden": true }),
      /* @__PURE__ */ jsxRuntimeExports.jsx(AlertTitle, { children: "Legacy audit limitation" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx(AlertDescription, { children: "Canonical Super Admin actor identity and failed-operation outcomes are not consistently stored by the legacy audit system." })
    ] }),
    error && /* @__PURE__ */ jsxRuntimeExports.jsxs(Alert, { variant: "destructive", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(TriangleAlert, { className: "size-4", "aria-hidden": true }),
      /* @__PURE__ */ jsxRuntimeExports.jsx(AlertTitle, { children: "Activity unavailable" }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs(AlertDescription, { className: "flex flex-wrap items-center justify-between gap-3", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx("span", { children: error }),
        /* @__PURE__ */ jsxRuntimeExports.jsx(Button, { size: "sm", variant: "outline", onClick: () => void load(), children: "Retry" })
      ] })
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs(Card, { children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(CardHeader, { children: /* @__PURE__ */ jsxRuntimeExports.jsx(CardTitle, { children: "Control-centre changes" }) }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs(CardContent, { children: [
        isLoading ? /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-3", children: [
          /* @__PURE__ */ jsxRuntimeExports.jsx(Skeleton, { className: "h-8 w-full" }),
          /* @__PURE__ */ jsxRuntimeExports.jsx(Skeleton, { className: "h-8 w-full" }),
          /* @__PURE__ */ jsxRuntimeExports.jsx(Skeleton, { className: "h-8 w-full" })
        ] }) : items.length ? /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "overflow-x-auto", children: /* @__PURE__ */ jsxRuntimeExports.jsxs("table", { className: "w-full min-w-[38rem] text-left text-sm", children: [
          /* @__PURE__ */ jsxRuntimeExports.jsx("thead", { children: /* @__PURE__ */ jsxRuntimeExports.jsxs("tr", { className: "border-b text-muted-foreground", children: [
            /* @__PURE__ */ jsxRuntimeExports.jsx("th", { className: "p-2 font-medium", children: "Action" }),
            /* @__PURE__ */ jsxRuntimeExports.jsx("th", { className: "p-2 font-medium", children: "Module" }),
            /* @__PURE__ */ jsxRuntimeExports.jsx("th", { className: "p-2 font-medium", children: "Record" }),
            /* @__PURE__ */ jsxRuntimeExports.jsx("th", { className: "p-2 font-medium", children: "When" })
          ] }) }),
          /* @__PURE__ */ jsxRuntimeExports.jsx("tbody", { children: items.map((item) => /* @__PURE__ */ jsxRuntimeExports.jsxs("tr", { className: "border-b last:border-0", children: [
            /* @__PURE__ */ jsxRuntimeExports.jsx("td", { className: "p-2 capitalize", children: item.action.replaceAll("_", " ") }),
            /* @__PURE__ */ jsxRuntimeExports.jsx("td", { className: "p-2 capitalize", children: item.entity_type.replaceAll("_", " ") }),
            /* @__PURE__ */ jsxRuntimeExports.jsx("td", { className: "p-2", children: item.entity_id ?? "—" }),
            /* @__PURE__ */ jsxRuntimeExports.jsx("td", { className: "p-2 whitespace-nowrap", children: formatDate(item.created_at) })
          ] }, item.id)) })
        ] }) }) : /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm text-muted-foreground", children: "No administrative activity records are available." }),
        /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "mt-4 flex items-center justify-between", children: [
          /* @__PURE__ */ jsxRuntimeExports.jsxs("p", { className: "text-sm text-muted-foreground", children: [
            total.toLocaleString(),
            " records"
          ] }),
          /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex gap-2", children: [
            /* @__PURE__ */ jsxRuntimeExports.jsx(
              Button,
              {
                variant: "outline",
                size: "sm",
                disabled: page <= 1 || isLoading,
                onClick: () => setPage((current) => current - 1),
                children: "Previous"
              }
            ),
            /* @__PURE__ */ jsxRuntimeExports.jsx(
              Button,
              {
                variant: "outline",
                size: "sm",
                disabled: page >= pageCount || isLoading,
                onClick: () => setPage((current) => current + 1),
                children: "Next"
              }
            )
          ] })
        ] })
      ] })
    ] })
  ] });
}
export {
  AdminAuditPage as default
};
