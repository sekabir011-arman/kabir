import { type Language, useLanguage } from "./LanguageProvider";

interface LanguageSelectorProps {
  inline?: boolean;
  hideOnHomepage?: boolean;
}

export default function LanguageSelector({
  inline = false,
  hideOnHomepage = false,
}: LanguageSelectorProps) {
  const { language, setLanguage } = useLanguage();
  const pathname = typeof window === "undefined" ? "" : window.location.pathname;
  const isHomepage = pathname === "/" || pathname === "/Appointments";

  const selectLanguage = (nextLanguage: Language) => {
    setLanguage(nextLanguage);
  };

  if (hideOnHomepage && isHomepage) return null;

  return (
    <nav
      className={`${inline ? "inline-flex" : "fixed right-3 top-3 z-[100] inline-flex shadow-lg"} items-center gap-1 rounded-full border border-border bg-background/95 p-1 text-sm backdrop-blur`}
      aria-label="Language"
    >
      <button
        type="button"
        onClick={() => selectLanguage("bn")}
        aria-pressed={language === "bn"}
        className={`rounded-full px-3 py-1.5 font-medium transition-colors ${
          language === "bn"
            ? "bg-primary text-primary-foreground"
            : "text-foreground hover:bg-muted"
        }`}
      >
        বাংলা
      </button>
      <span className="text-muted-foreground" aria-hidden="true">
        |
      </span>
      <button
        type="button"
        onClick={() => selectLanguage("en")}
        aria-pressed={language === "en"}
        className={`rounded-full px-3 py-1.5 font-medium transition-colors ${
          language === "en"
            ? "bg-primary text-primary-foreground"
            : "text-foreground hover:bg-muted"
        }`}
      >
        English
      </button>
    </nav>
  );
}
