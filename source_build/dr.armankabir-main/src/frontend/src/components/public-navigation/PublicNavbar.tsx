import { useEffect, useRef, useState } from "react";
import { AlertTriangle, Menu, ShieldCheck, Stethoscope, X } from "lucide-react";
import { AnimatePresence, motion } from "motion/react";
import { useLanguage } from "@/i18n/LanguageProvider";
import LanguageSelector from "@/i18n/LanguageSelector";
import { usePublicNavigation } from "@/hooks/usePublicNavigation";
import type { PublicNavigationItem } from "@/types/publicNavigation";
import {
  navigateActionUrl,
  navigatePublicDestination,
  navigateToSection,
  emergencyTelephoneUrl,
  whatsappUrl,
} from "@/lib/publicNavigation";

interface Props {
  onStaffLogin: () => void;
  onAdminLogin: () => void;
  onEmergency: () => void;
}

export default function PublicNavbar({ onStaffLogin, onAdminLogin, onEmergency }: Props) {
  const { language } = useLanguage();
  const { items, settings, loading } = usePublicNavigation();
  const [open, setOpen] = useState(false);
  const menuButtonRef = useRef<HTMLButtonElement>(null);
  const mobileMenuRef = useRef<HTMLElement>(null);

  useEffect(() => {
    if (window.location.hash) {
      const timer = window.setTimeout(() => navigateToSection(window.location.hash), 100);
      return () => window.clearTimeout(timer);
    }
  }, []);

  useEffect(() => {
    if (!open) return;
    const previousOverflow = document.body.style.overflow;
    document.body.style.overflow = "hidden";
    mobileMenuRef.current?.querySelector<HTMLButtonElement>("button")?.focus();
    const onKeyDown = (event: KeyboardEvent) => {
      if (event.key === "Escape") {
        setOpen(false);
        menuButtonRef.current?.focus();
      }
    };
    window.addEventListener("keydown", onKeyDown);
    return () => {
      document.body.style.overflow = previousOverflow;
      window.removeEventListener("keydown", onKeyDown);
    };
  }, [open]);
  const desktopItems = items.filter((item) => item.is_active && Boolean(Number(item.show_desktop)));
  const mobileItems = items.filter((item) => item.is_active && Boolean(Number(item.show_mobile)));
  const label = (item: PublicNavigationItem) => language === "bn" ? item.label_bn : item.label_en;
  const showStaffLogin = settings?.staff_login_enabled ?? true;
  const showAdminLogin = settings?.admin_login_enabled ?? true;
  const showEmergency = settings?.emergency_enabled ?? true;
  const isHomepage = window.location.pathname === "/" || window.location.pathname === "/Appointments";

  const goTo = (item: PublicNavigationItem) => {
    setOpen(false);
    navigatePublicDestination(item);
  };

  const staffAction = () => {
    setOpen(false);
    if (settings?.staff_login_url) navigateActionUrl("staff", settings);
    else onStaffLogin();
  };
  const adminAction = () => {
    setOpen(false);
    if (settings?.admin_login_url) navigateActionUrl("admin", settings);
    else onAdminLogin();
  };
  const emergencyAction = () => {
    setOpen(false);
    const phoneUrl = emergencyTelephoneUrl(settings?.emergency_phone ?? "");
    const whatsAppUrl = whatsappUrl(settings?.emergency_whatsapp ?? "");
    if (whatsAppUrl) window.open(whatsAppUrl, "_blank", "noopener,noreferrer");
    else if (phoneUrl) window.location.href = phoneUrl;
    else onEmergency();
  };

  return (
    <header className="sticky top-0 z-50 border-b border-border bg-background/95 shadow-sm backdrop-blur">
      <div className="mx-auto flex min-h-16 max-w-7xl items-center gap-3 px-3 sm:px-6">
        <button type="button" onClick={() => navigateToSection("top")} className="flex min-w-0 items-center gap-2 text-left" aria-label="Return to homepage">
          <div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-primary"><Stethoscope className="h-5 w-5 text-primary-foreground" /></div>
          <span className="hidden truncate font-display text-sm font-bold text-foreground sm:block">Dr. Arman Kabir&apos;s Care</span>
        </button>

        <nav className="hidden min-w-0 flex-1 flex-wrap items-center justify-end gap-1 lg:flex" aria-label="Public navigation">
          {loading ? <span className="text-xs text-muted-foreground">Loading…</span> : desktopItems.map((item) => (
            <button type="button" key={item.menu_key} onClick={() => goTo(item)} className="max-w-32 rounded-lg px-2 py-1.5 text-left text-xs font-medium leading-4 text-foreground break-words transition-colors hover:bg-accent hover:text-foreground">
              {label(item)}
            </button>
          ))}
        </nav>

        <button ref={menuButtonRef} type="button" className="ml-auto min-h-11 min-w-11 rounded-lg p-2 hover:bg-accent lg:hidden" aria-expanded={open} aria-controls="mobile-public-navigation" aria-label={open ? "Close navigation menu" : "Open navigation menu"} onClick={() => setOpen((value) => !value)}>
          {open ? <X className="h-5 w-5" /> : <Menu className="h-5 w-5" />}
        </button>
      </div>

      <div className="border-t border-border/70">
        <div className="mx-auto flex min-h-12 max-w-7xl items-center justify-between gap-2 px-3 py-1 sm:px-6">
          <div>
            {showEmergency && (
              <button type="button" onClick={emergencyAction} className="inline-flex items-center gap-1 rounded-lg border border-destructive/30 px-2.5 py-1.5 text-xs font-semibold text-destructive hover:bg-destructive/5" data-ocid="public.emergency.button">
                <AlertTriangle className="h-4 w-4" />{language === "bn" ? settings?.emergency_label_bn ?? "জরুরি" : settings?.emergency_label_en ?? "Emergency"}
              </button>
            )}
          </div>
          <div className="flex shrink-0 items-center gap-1.5">
            {showStaffLogin && (
              <button type="button" onClick={staffAction} className="inline-flex items-center gap-1 rounded-lg border px-2.5 py-1.5 text-xs font-semibold hover:bg-accent" data-ocid="public.staff.button">
                <Stethoscope className="h-4 w-4" />{language === "bn" ? settings?.staff_login_label_bn ?? "স্টাফ লগইন" : settings?.staff_login_label_en ?? "Staff Login"}
              </button>
            )}
            {showAdminLogin && (
              <button type="button" onClick={adminAction} className="inline-flex items-center gap-1 rounded-lg border border-amber-300 px-2.5 py-1.5 text-xs font-semibold text-amber-700 hover:bg-amber-50" data-ocid="public.admin.button">
                <ShieldCheck className="h-4 w-4" />{language === "bn" ? settings?.admin_login_label_bn ?? "অ্যাডমিন লগইন" : settings?.admin_login_label_en ?? "Admin Login"}
              </button>
            )}
            {isHomepage && <LanguageSelector inline />}
          </div>
        </div>
      </div>
      <AnimatePresence>
        {open && (
          <motion.nav ref={mobileMenuRef} id="mobile-public-navigation" initial={{ opacity:0,height:0 }} animate={{ opacity:1,height:"auto" }} exit={{ opacity:0,height:0 }} className="max-h-[70vh] overflow-y-auto border-t border-border bg-background px-4 pb-4 md:hidden" aria-label="Mobile public navigation">
            {mobileItems.map((item) => (
              <button type="button" key={item.menu_key} onClick={() => goTo(item)} className="block w-full border-b border-border/60 py-3 text-left text-sm font-medium">{label(item)}</button>
            ))}
          </motion.nav>
        )}
      </AnimatePresence>
    </header>
  );
}
