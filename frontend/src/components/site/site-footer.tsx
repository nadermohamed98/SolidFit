import { useTranslations } from "next-intl";
import { Link } from "@/i18n/navigation";

export function SiteFooter() {
  const t = useTranslations("footer");
  const links = [
    ["/legal/terms", t("terms")],
    ["/legal/privacy", t("privacy")],
    ["/legal/disclaimer", t("disclaimer")],
    ["/legal/refund", t("refund")],
  ] as const;

  return (
    <footer className="border-t border-border/60 py-12">
      <div className="mx-auto max-w-7xl space-y-6 px-6 text-sm text-muted">
        <p className="max-w-3xl rounded-xl border border-warning/30 bg-warning/5 p-4 text-subtle">{t("notice")}</p>
        <div className="flex flex-wrap items-center justify-between gap-4">
          <nav className="flex flex-wrap gap-6">
            {links.map(([href, label]) => (
              <Link key={href} href={href} className="hover:text-fg">{label}</Link>
            ))}
          </nav>
          <p>© {new Date().getFullYear()} SolidFit. {t("rights")}</p>
        </div>
      </div>
    </footer>
  );
}
