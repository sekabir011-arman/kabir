import { r as reactExports, j as jsxRuntimeExports, B as Button, Y as Card, Z as CardHeader, an as CardTitle, _ as CardContent, L as Label, I as Input, av as Switch, ax as navigationService, u as ue } from "./index-DkMZQN7b.js";
function NavigationManagementPage() {
  const [sections, setSections] = reactExports.useState([]);
  const [items, setItems] = reactExports.useState([]);
  const [permissions, setPermissions] = reactExports.useState([]);
  const [routes, setRoutes] = reactExports.useState([]);
  const [icons, setIcons] = reactExports.useState([]);
  const [loading, setLoading] = reactExports.useState(true);
  const load = async () => {
    setLoading(true);
    try {
      const data = await navigationService.adminList();
      setSections(data.sections);
      setItems(data.items);
      setPermissions(data.permissions);
      setRoutes(data.approved_routes);
      setIcons(data.approved_icons);
    } catch (error) {
      ue.error(error instanceof Error ? error.message : "Could not load navigation.");
    } finally {
      setLoading(false);
    }
  };
  reactExports.useEffect(() => {
    void load();
  }, []);
  const saveItem = async (item) => {
    try {
      await navigationService.update({
        id: item.id,
        label: item.label,
        icon_key: item.icon_key,
        section_id: item.section_id,
        sort_order: item.sort_order,
        required_permission: item.required_permission ?? "",
        is_active: Boolean(item.is_active)
      });
      ue.success("Navigation item updated.");
      await load();
    } catch (error) {
      ue.error(error instanceof Error ? error.message : "Could not update item.");
    }
  };
  const setItemStatus = async (item, isActive) => {
    try {
      await navigationService.status(item.id, isActive);
      setItems(
        (current) => current.map((entry) => entry.id === item.id ? { ...entry, is_active: isActive ? 1 : 0 } : entry)
      );
      ue.success("Navigation status updated.");
    } catch (error) {
      ue.error(error instanceof Error ? error.message : "Could not update status.");
    }
  };
  const restoreDefaults = async () => {
    if (!window.confirm("Restore the approved default navigation? Custom menu items will be preserved.")) return;
    try {
      await navigationService.restoreDefaults();
      ue.success("Default navigation restored.");
      await load();
    } catch (error) {
      ue.error(error instanceof Error ? error.message : "Could not restore defaults.");
    }
  };
  const updateItem = (id, patch) => {
    setItems((current) => current.map((item) => item.id === id ? { ...item, ...patch } : item));
  };
  const moveItem = async (item, direction) => {
    const siblings = items.filter((entry) => entry.section_id === item.section_id).sort((a, b) => a.sort_order - b.sort_order);
    const index = siblings.findIndex((entry) => entry.id === item.id);
    const neighbor = siblings[index + direction];
    if (!neighbor) return;
    try {
      await navigationService.reorder([
        { id: item.id, section_id: item.section_id, sort_order: neighbor.sort_order },
        { id: neighbor.id, section_id: neighbor.section_id, sort_order: item.sort_order }
      ]);
      await load();
      ue.success("Navigation order updated.");
    } catch (error) {
      ue.error(error instanceof Error ? error.message : "Could not reorder item.");
    }
  };
  return /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "mx-auto max-w-7xl space-y-6 p-4 sm:p-6", children: [
    /* @__PURE__ */ jsxRuntimeExports.jsxs("header", { className: "flex flex-wrap items-end justify-between gap-3", children: [
      /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm font-medium text-primary", children: "Central Administration" }),
        /* @__PURE__ */ jsxRuntimeExports.jsx("h1", { className: "text-2xl font-bold", children: "Navigation Management" })
      ] }),
      /* @__PURE__ */ jsxRuntimeExports.jsx(Button, { variant: "outline", onClick: () => void restoreDefaults(), disabled: loading, children: "Restore approved defaults" })
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs(Card, { children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(CardHeader, { children: /* @__PURE__ */ jsxRuntimeExports.jsx(CardTitle, { children: "Sections" }) }),
      /* @__PURE__ */ jsxRuntimeExports.jsx(CardContent, { className: "grid gap-3 sm:grid-cols-2 lg:grid-cols-3", children: sections.map((section) => /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "rounded-lg border p-3", children: [
        /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "font-semibold", children: section.section_label }),
        /* @__PURE__ */ jsxRuntimeExports.jsxs("p", { className: "text-xs text-muted-foreground", children: [
          section.section_key,
          " · Order ",
          section.section_order
        ] })
      ] }, section.id)) })
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs(Card, { children: [
      /* @__PURE__ */ jsxRuntimeExports.jsx(CardHeader, { children: /* @__PURE__ */ jsxRuntimeExports.jsx(CardTitle, { children: "Menu Items" }) }),
      /* @__PURE__ */ jsxRuntimeExports.jsx(CardContent, { className: "space-y-3", children: loading ? /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "text-sm text-muted-foreground", children: "Loading navigation configuration…" }) : items.map((item) => {
        var _a;
        return /* @__PURE__ */ jsxRuntimeExports.jsx("div", { className: "rounded-xl border bg-card p-4", children: /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "grid gap-4 xl:grid-cols-[minmax(220px,1.3fr)_minmax(180px,1fr)_minmax(220px,1.2fr)_auto]", children: [
          /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "min-w-0 space-y-2", children: [
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { htmlFor: `nav-label-${item.id}`, children: "Menu title" }),
              /* @__PURE__ */ jsxRuntimeExports.jsx(Input, { id: `nav-label-${item.id}`, className: "mt-1", value: item.label, onChange: (event) => updateItem(item.id, { label: event.target.value }) })
            ] }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs("p", { className: "text-xs leading-5 text-muted-foreground", children: [
              "Description: Menu key ",
              /* @__PURE__ */ jsxRuntimeExports.jsx("span", { className: "font-medium text-foreground", children: item.menu_key })
            ] }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs("p", { className: "break-all text-xs leading-5 text-muted-foreground", children: [
              "Destination: ",
              /* @__PURE__ */ jsxRuntimeExports.jsx("span", { className: "font-medium text-foreground", children: item.route_path })
            ] })
          ] }),
          /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-3", children: [
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { children: "Parent menu / section" }),
              /* @__PURE__ */ jsxRuntimeExports.jsx("select", { className: "mt-1 h-10 w-full rounded-md border bg-background px-2 text-sm", value: item.section_id, onChange: (event) => updateItem(item.id, { section_id: Number(event.target.value) }), children: sections.map((section) => /* @__PURE__ */ jsxRuntimeExports.jsx("option", { value: section.id, children: section.section_label }, section.id)) })
            ] }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { children: "Icon" }),
              /* @__PURE__ */ jsxRuntimeExports.jsx("select", { className: "mt-1 h-10 w-full rounded-md border bg-background px-2 text-sm", value: item.icon_key, onChange: (event) => updateItem(item.id, { icon_key: event.target.value }), children: icons.map((icon) => /* @__PURE__ */ jsxRuntimeExports.jsx("option", { value: icon, children: icon }, icon)) })
            ] })
          ] }),
          /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "space-y-3", children: [
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { children: "Permission" }),
              /* @__PURE__ */ jsxRuntimeExports.jsxs("select", { className: "mt-1 h-10 w-full rounded-md border bg-background px-2 text-sm", value: item.required_permission ?? "", onChange: (event) => updateItem(item.id, { required_permission: event.target.value || null }), children: [
                /* @__PURE__ */ jsxRuntimeExports.jsx("option", { value: "", children: "Public menu" }),
                permissions.map((permission) => /* @__PURE__ */ jsxRuntimeExports.jsx("option", { value: permission.key_name, children: permission.key_name }, permission.key_name))
              ] }),
              item.required_permission && /* @__PURE__ */ jsxRuntimeExports.jsx("p", { className: "mt-1 text-xs leading-5 text-muted-foreground", children: ((_a = permissions.find((permission) => permission.key_name === item.required_permission)) == null ? void 0 : _a.description) ?? "Restricted by registered permission" })
            ] }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { htmlFor: `nav-order-${item.id}`, children: "Display order" }),
              /* @__PURE__ */ jsxRuntimeExports.jsx(Input, { id: `nav-order-${item.id}`, className: "mt-1", type: "number", min: "0", value: item.sort_order, onChange: (event) => updateItem(item.id, { sort_order: Number(event.target.value) }) })
            ] })
          ] }),
          /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex flex-wrap items-end gap-2 xl:flex-col xl:justify-start", children: [
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex min-h-10 items-center gap-2 rounded-md border px-3", children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(Label, { className: "whitespace-nowrap", children: "Visible" }),
              /* @__PURE__ */ jsxRuntimeExports.jsx(Switch, { checked: Boolean(item.is_active), onCheckedChange: (checked) => void setItemStatus(item, checked), "aria-label": `Toggle ${item.label}` })
            ] }),
            /* @__PURE__ */ jsxRuntimeExports.jsxs("div", { className: "flex gap-1", children: [
              /* @__PURE__ */ jsxRuntimeExports.jsx(Button, { size: "sm", variant: "outline", disabled: loading, onClick: () => void moveItem(item, -1), "aria-label": `Move ${item.label} up`, children: "Up" }),
              /* @__PURE__ */ jsxRuntimeExports.jsx(Button, { size: "sm", variant: "outline", disabled: loading, onClick: () => void moveItem(item, 1), "aria-label": `Move ${item.label} down`, children: "Down" })
            ] }),
            /* @__PURE__ */ jsxRuntimeExports.jsx(Button, { size: "sm", onClick: () => void saveItem(item), children: "Save" })
          ] })
        ] }) }, item.id);
      }) })
    ] }),
    /* @__PURE__ */ jsxRuntimeExports.jsxs("p", { className: "text-xs text-muted-foreground", children: [
      "Approved routes: ",
      routes.join(", ") || "None",
      "."
    ] })
  ] });
}
export {
  NavigationManagementPage as default
};
