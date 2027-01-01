import { r as reactExports, j as jsxRuntimeExports, N as TriangleAlert, B as Button, Y as Card, Z as CardHeader, ae as CardTitle, $ as CardContent, I as Input, A as ShieldCheck, ao as History, u as ue } from "./index-CDSqgPiB.js";
import { A as Alert, b as AlertTitle, a as AlertDescription } from "./alert-BN4JaRLY.js";
import { a as adminManagementService } from "./adminManagement-DcLNKJi5.js";
function AdminManagementPage() {
  const [admins, setAdmins] = reactExports.useState([]);
  const [search, setSearch] = reactExports.useState("");
  const [expandedAccountId, setExpandedAccountId] = reactExports.useState(
    null
  );
  const [accountActivity, setAccountActivity] = reactExports.useState([]);
  const [isLoadingActivity, setIsLoadingActivity] = reactExports.useState(false);
  const [error, setError] = reactExports.useState(null);
  const load = reactExports.useCallback(async () => {
    setError(null);
    try {
      setAdmins((await adminManagementService.list(1, search)).items);
    } catch (cause) {
      setError(
        cause instanceof Error ? cause.message : "Could not load administrators."
      );
    }
  }, [search]);
  reactExports.useEffect(() => {
    void load();
  }, [load]);
  const changeStatus = async (account) => {
    if (account.is_canonical || !account.is_active || !window.confirm(
      `Deactivate ${account.username}? Their active sessions will be revoked.`
    ))
      return;
    try {
      await adminManagementService.status(account.id, "deactivate");
      ue.success("Administrator deactivated; active sessions were revoked.");
      await load();
    } catch (cause) {
      ue.error(
        cause instanceof Error ? cause.message : "Could not update administrator."
      );
    }
  };
  const toggleHistory = async (account) => {
    if (expandedAccountId === account.id) {
      setExpandedAccountId(null);
      return;
    }
    setExpandedAccountId(account.id);
    setIsLoadingActivity(true);
    try {
      const result = await adminManagementService.audit(1, "admin", account.id);
      setAccountActivity(result.items);
    } catch (cause) {
      setAccountActivity([]);
      ue.error(
        cause instanceof Error ? cause.message : "Could not load account activity."
      );
    } finally {
      setIsLoadingActivity(false);
    }
  };
  return /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "mx-auto max-w-7xl space-y-6 p-4 sm:p-6", children: [
    /* @__PURE__ */ jsxRuntimeExports.jsxs("header", { children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm font-medium text-primary", children: "Super Admin" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("h1", { className: "text-2xl font-bold", children: "Administrator accounts" }),
      /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "mt-1 text-sm text-muted-foreground", children: "Review account roles, activity, and session status. Creating accounts, assigning roles, and ordinary-admin activation are disabled." })
    ] }),
    error && /* @__PURE__ */ jsxRuntimeExports.jsxs(Alert, { variant: "destructive", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(TriangleAlert, { className: "size-4", "aria-hidden": true }),
      /* @__PURE__ */ jsxRuntimeExports.jsx(AlertTitle, { children: "Administrator data unavailable" }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs(AlertDescription, { className: "flex flex-wrap items-center justify-between gap-3", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx("span", { children: error }),
        /* @__PURE__ */ jsxRuntimeExports.jsx(Button, { size: "sm", variant: "outline", onClick: () => void load(), children: "Retry" })
      ] })
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs(Card, { children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(CardHeader, { children: /* @__PURE__ */ jsxRuntimeExports.jsx(CardTitle, { children: "Administrators" }) }),
      /* @__PURE__ */ jsxRuntimeExports.jsxs(CardContent, { className: "space-y-4", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex flex-wrap gap-2", children: [
          /* @__PURE__ */ jsxRuntimeExports.jsx(
            Input,
            {
              "aria-label": "Search administrators",
              value: search,
              onChange: (event) => setSearch(event.target.value),
              placeholder: "Search username or name",
              className: "max-w-sm"
            }
          ),
          /* @__PURE__ */ jsxRuntimeExports.jsx(Button, { size: "sm", variant: "outline", onClick: () => void load(), children: "Refresh" })
        ] }),
        /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-3", children: [
          admins.map((account) => /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "rounded-lg border p-3", children: [
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex flex-wrap items-center justify-between gap-3", children: [
              /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
                /* @__PURE__ */ jsxRuntimeExports.jsxs("p", { className: "flex items-center gap-2 font-semibold", children: [
                  account.display_name || account.username,
                  account.is_canonical && /* @__PURE__ */ jsxRuntimeExports.jsxs("span", { className: "inline-flex items-center gap-1 rounded-full bg-primary/10 px-2 py-0.5 text-xs text-primary", children: [
                    /* @__PURE__ */ jsxRuntimeExports.jsx(ShieldCheck, { className: "size-3", "aria-hidden": true }),
                    " ",
                    "Canonical Super Admin"
                  ] })
                ] }),
                /* @__PURE__ */ jsxRuntimeExports.jsxs("p", { className: "text-xs text-muted-foreground", children: [
                  "@",
                  account.username,
                  " ·",
                  " ",
                  account.is_active ? "Active" : "Inactive",
                  " · Last login:",
                  " ",
                  account.last_login_at || "Never"
                ] }),
                /* @__PURE__ */ jsxRuntimeExports.jsxs("p", { className: "mt-1 text-xs text-muted-foreground", children: [
                  "Roles:",
                  " ",
                  account.roles.length ? account.roles.join(", ") : "None assigned"
                ] })
              ] }),
              /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex flex-wrap gap-2", children: [
                /* @__PURE__ */ jsxRuntimeExports.jsxs(
                  Button,
                  {
                    size: "sm",
                    variant: "outline",
                    onClick: () => void toggleHistory(account),
                    children: [
                      /* @__PURE__ */ jsxRuntimeExports.jsx(History, { className: "mr-2 size-4", "aria-hidden": true }),
                      expandedAccountId === account.id ? "Hide activity" : "View activity"
                    ]
                  }
                ),
                account.is_active && !account.is_canonical ? /* @__PURE__ */ jsxRuntimeExports.jsx(
                  Button,
                  {
                    size: "sm",
                    variant: "destructive",
                    onClick: () => void changeStatus(account),
                    children: "Deactivate"
                  }
                ) : !account.is_active ? /* @__PURE__ */ jsxRuntimeExports.jsx("span", { className: "self-center text-xs text-muted-foreground", children: "Activation is disabled" }) : /* @__PURE__ */ jsxRuntimeExports.jsx("span", { className: "self-center text-xs text-muted-foreground", children: "Protected account" }),
                !account.is_canonical && /* @__PURE__ */ jsxRuntimeExports.jsx(
                  Button,
                  {
                    size: "sm",
                    variant: "outline",
                    onClick: () => {
                      if (!window.confirm(
                        `Revoke all sessions for ${account.username}?`
                      ))
                        return;
                      void adminManagementService.revokeSessions(account.id).then(() => ue.success("Sessions revoked.")).catch(
                        (cause) => ue.error(
                          cause instanceof Error ? cause.message : "Could not revoke sessions."
                        )
                      );
                    },
                    children: "Revoke sessions"
                  }
                )
              ] })
            ] }),
            expandedAccountId === account.id && /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "mt-3 border-t pt-3", children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "mb-2 text-sm font-medium", children: "Recorded account activity" }),
              isLoadingActivity ? /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm text-muted-foreground", children: "Loading activity…" }) : accountActivity.length ? /* @__PURE__ */ jsxRuntimeExports.jsx("ul", { className: "space-y-1 text-sm", children: accountActivity.map((activity) => /* @__PURE__ */ jsxRuntimeExports.jsxs(
                "li",
                {
                  className: "flex flex-wrap justify-between gap-2",
                  children: [
                    /* @__PURE__ */ jsxRuntimeExports.jsx("span", { children: activity.action.replaceAll("_", " ") }),
                    /* @__PURE__ */ jsxRuntimeExports.jsx("time", { className: "text-xs text-muted-foreground", children: activity.created_at })
                  ]
                },
                activity.id
              )) }) : /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm text-muted-foreground", children: "No activity records are available for this account." }),
              /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "mt-2 text-xs text-muted-foreground", children: "Actor identity is not reliably stored in the legacy audit log." })
            ] })
          ] }, account.id)),
          admins.length === 0 && !error && /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm text-muted-foreground", children: "No administrator accounts matched this search." })
        ] })
      ] })
    ] })
  ] });
}
export {
  AdminManagementPage as default
};
