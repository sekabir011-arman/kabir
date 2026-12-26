import { useEffect, useState } from "react";
import { publicNavigationService } from "@/services/publicNavigation";
import type { PublicNavigationItem, PublicNavigationSettings } from "@/types/publicNavigation";

const fallbackItems: PublicNavigationItem[] = [
  { menu_key:"home",label_en:"Home",label_bn:"হোম",destination_type:"section",destination_value:"top",display_order:1,is_active:1,show_desktop:1,show_mobile:1 },
  { menu_key:"hero",label_en:"Hero",label_bn:"প্রধান পরিচিতি",destination_type:"section",destination_value:"hero",display_order:2,is_active:1,show_desktop:1,show_mobile:1 },
  { menu_key:"about",label_en:"About",label_bn:"ক্লিনিক সম্পর্কে",destination_type:"internal",destination_value:"/clinic",display_order:3,is_active:1,show_desktop:1,show_mobile:1 },
  { menu_key:"doctors",label_en:"Doctors",label_bn:"ডাক্তারবৃন্দ",destination_type:"section",destination_value:"doctors-section",display_order:4,is_active:1,show_desktop:1,show_mobile:1 },
  { menu_key:"chambers",label_en:"Chambers",label_bn:"চেম্বার",destination_type:"section",destination_value:"chamber",display_order:5,is_active:1,show_desktop:1,show_mobile:1 },
  { menu_key:"appointments",label_en:"Appointments",label_bn:"অ্যাপয়েন্টমেন্ট",destination_type:"section",destination_value:"appointments",display_order:6,is_active:1,show_desktop:1,show_mobile:1 },
  { menu_key:"education",label_en:"Patient Education",label_bn:"রোগী শিক্ষা",destination_type:"section",destination_value:"patient-education",display_order:7,is_active:1,show_desktop:1,show_mobile:1 },
  { menu_key:"classroom",label_en:"Classroom",label_bn:"ক্লাসরুম",destination_type:"section",destination_value:"classroom",display_order:8,is_active:1,show_desktop:1,show_mobile:1 },
  { menu_key:"testimonials",label_en:"Reviews",label_bn:"রিভিউ",destination_type:"section",destination_value:"testimonials",display_order:9,is_active:1,show_desktop:1,show_mobile:1 },
  { menu_key:"faqs",label_en:"FAQs",label_bn:"প্রশ্নোত্তর",destination_type:"section",destination_value:"faqs",display_order:10,is_active:1,show_desktop:1,show_mobile:1 },
  { menu_key:"cv",label_en:"CV",label_bn:"জীবনবৃত্তান্ত",destination_type:"section",destination_value:"cv",display_order:11,is_active:1,show_desktop:1,show_mobile:1 },
  { menu_key:"contact",label_en:"Contact",label_bn:"যোগাযোগ",destination_type:"section",destination_value:"contact-emergency",display_order:12,is_active:1,show_desktop:1,show_mobile:1 },
];

const fallbackSettings: PublicNavigationSettings = {
  appointment_enabled: true,
  appointment_label_en: "Book Appointment",
  appointment_label_bn: "অ্যাপয়েন্টমেন্ট নিন",
  appointment_url: "#appointments",
  emergency_enabled: true,
  emergency_label_en: "Emergency",
  emergency_label_bn: "জরুরি",
  emergency_phone: "",
  emergency_whatsapp: "",
  staff_login_enabled: true,
  staff_login_label_en: "Staff Login",
  staff_login_label_bn: "স্টাফ লগইন",
  staff_login_url: "/login",
  admin_login_enabled: true,
  admin_login_label_en: "Admin Login",
  admin_login_label_bn: "অ্যাডমিন লগইন",
  admin_login_url: "/login?portal=admin",
};

export function usePublicNavigation() {
  const [items, setItems] = useState<PublicNavigationItem[]>([]);
  const [settings, setSettings] = useState<PublicNavigationSettings | null>(null);
  const [itemsLoading, setItemsLoading] = useState(true);
  const [settingsLoading, setSettingsLoading] = useState(true);
  const [itemsError, setItemsError] = useState("");
  const [settingsError, setSettingsError] = useState("");

  useEffect(() => {
    let active = true;
    if (new URLSearchParams(window.location.search).get("nav_preview") === "1") {
      try {
        const preview = JSON.parse(sessionStorage.getItem("publicNavigationDraftPreview") ?? "null") as { items?: PublicNavigationItem[]; settings?: PublicNavigationSettings } | null;
        if (preview) {
          setItems(Array.isArray(preview.items) ? preview.items : []);
          setSettings(preview.settings ?? null);
          setItemsLoading(false);
          setSettingsLoading(false);
          return () => { active = false; };
        }
      } catch {
        // Ignore malformed preview state and continue to the published API.
      }
    }
    void publicNavigationService.list()
      .then((menu) => {
        if (!active) return;
        setItems(Array.isArray(menu.items) ? menu.items : []);
        setItemsError("");
      })
      .catch((cause) => {
        if (!active) return;
        setItems(fallbackItems);
        setItemsError("Could not load the configured navigation.");
      })
      .finally(() => { if (active) setItemsLoading(false); });

    void publicNavigationService.settings()
      .then((action) => {
        if (!active) return;
        setSettings(action.settings);
        setSettingsError("");
      })
      .catch((cause) => {
        if (!active) return;
        setSettings(fallbackSettings);
        setSettingsError("Could not load navigation actions.");
      })
      .finally(() => { if (active) setSettingsLoading(false); });

    return () => { active = false; };
  }, []);

  const loading = itemsLoading || settingsLoading;
  const error = [itemsError, settingsError].filter(Boolean).join(" ");
  return { items, settings, loading, itemsLoading, settingsLoading, error };
}
