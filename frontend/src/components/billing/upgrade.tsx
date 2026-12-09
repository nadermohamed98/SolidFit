"use client";

import { createContext, useCallback, useContext, useEffect, useState } from "react";
import { AnimatePresence, motion } from "framer-motion";
import { useLocale, useTranslations } from "next-intl";
import { Check, Crown, Loader2, Lock, X } from "lucide-react";
import { usePlans, useFeature, type FeatureKey } from "@/lib/billing";
import { formatEgp, formatNumber } from "@/lib/format";
import { cn } from "@/lib/utils";
import { Link } from "@/i18n/navigation";

const UpgradeContext = createContext<(feature?: FeatureKey) => void>(() => {});

/** Open the upgrade dialog from anywhere, optionally highlighting the feature the member tried to use. */
export const useUpgrade = () => useContext(UpgradeContext);

export function UpgradeProvider({ children }: { children: React.ReactNode }) {
  const [open, setOpen] = useState(false);
  const [feature, setFeature] = useState<FeatureKey | undefined>();
  const show = useCallback((f?: FeatureKey) => {
    setFeature(f);
    setOpen(true);
  }, []);

  return (
    <UpgradeContext.Provider value={show}>
      {children}
      <AnimatePresence>{open && <UpgradeModal feature={feature} onClose={() => setOpen(false)} />}</AnimatePresence>
    </UpgradeContext.Provider>
  );
}

function UpgradeModal({ feature, onClose }: { feature?: FeatureKey; onClose: () => void }) {
  const t = useTranslations("upgrade");
  const locale = useLocale();
  const { data, isLoading } = usePlans();
  const pro = data?.plans.find((p) => p.key === "pro");
  const free = data?.plans.find((p) => p.key === "free");

  useEffect(() => {
    const onKey = (e: KeyboardEvent) => e.key === "Escape" && onClose();
    window.addEventListener("keydown", onKey);
    return () => window.removeEventListener("keydown", onKey);
  }, [onClose]);

  const limitText = (key: FeatureKey, plan = pro) => {
    const f = plan?.features[key];
    if (!f?.enabled) return null;
    if (data?.features[key].type !== "quota") return null;
    return f.limit === null ? t("unlimited") : t(f.period === "day" ? "perDay" : "perMonth", { count: formatNumber(f.limit, locale) });
  };

  return (
    <motion.div
      className="fixed inset-0 z-[100] grid place-items-center bg-bg/70 p-4 backdrop-blur-sm"
      initial={{ opacity: 0 }}
      animate={{ opacity: 1 }}
      exit={{ opacity: 0 }}
      onClick={onClose}
    >
      <motion.div
        role="dialog"
        aria-modal="true"
        aria-labelledby="upgrade-title"
        initial={{ opacity: 0, y: 24, scale: 0.97 }}
        animate={{ opacity: 1, y: 0, scale: 1 }}
        exit={{ opacity: 0, y: 16, scale: 0.97 }}
        transition={{ type: "spring", stiffness: 320, damping: 28 }}
        onClick={(e) => e.stopPropagation()}
        className="glass relative max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-3xl p-6 shadow-2xl sm:p-8"
      >
        <button onClick={onClose} className="absolute end-4 top-4 rounded-full p-1.5 text-muted hover:bg-card hover:text-fg" aria-label={t("close")}>
          <X className="size-5" />
        </button>

        <div className="mb-6 flex items-center gap-3">
          <span className="grid size-12 place-items-center rounded-2xl bg-gradient-to-br from-primary to-secondary text-on-primary">
            <Crown className="size-6" />
          </span>
          <div>
            <h2 id="upgrade-title" className="text-xl font-bold">{t("title")}</h2>
            <p className="text-sm text-muted">{pro?.description ?? t("subtitle")}</p>
          </div>
        </div>

        {feature && data && (
          <p className="mb-5 flex items-center gap-2 rounded-xl border border-primary/30 bg-primary/10 px-4 py-3 text-sm">
            <Lock className="size-4 shrink-0 text-primary-light" />
            {t("featureLocked", { feature: data.features[feature].label })}
          </p>
        )}

        {isLoading || !pro ? (
          <div className="grid h-40 place-items-center text-muted">
            <Loader2 className="size-6 animate-spin" />
          </div>
        ) : (
          <>
            <ul className="space-y-3">
              {(Object.keys(data!.features) as FeatureKey[])
                .filter((key) => pro.features[key]?.enabled)
                .map((key) => {
                  const info = data!.features[key];
                  const freeHasIt = free?.features[key]?.enabled;
                  return (
                    <li key={key} className={cn("flex gap-3 rounded-xl p-2", key === feature && "bg-card")}>
                      <Check className="mt-0.5 size-5 shrink-0 text-primary" />
                      <div className="min-w-0">
                        <p className="font-medium">
                          {info.label}
                          {limitText(key) && <span className="ms-2 text-xs font-normal text-primary-light">{limitText(key)}</span>}
                        </p>
                        <p className="text-xs text-muted">
                          {info.description}
                          {freeHasIt && limitText(key, free) && <> · {t("freeGets", { amount: limitText(key, free)! })}</>}
                        </p>
                      </div>
                    </li>
                  );
                })}
            </ul>

            <div className="mt-6 space-y-4 border-t border-border/60 pt-5">
              <div className="grid grid-cols-3 gap-2">
                {pro.prices.map((p) => (
                  <Link
                    key={p.key}
                    href={`/app/upgrade?option=${p.key}`}
                    onClick={onClose}
                    className="relative rounded-xl border border-border p-3 text-center transition hover:border-primary/60 hover:bg-card"
                  >
                    {p.savings_percent > 0 && (
                      <span className="absolute -top-2.5 start-1/2 -translate-x-1/2 whitespace-nowrap rounded-full bg-primary px-1.5 py-0.5 text-[10px] font-bold text-on-primary rtl:translate-x-1/2">
                        {t("save", { percent: formatNumber(p.savings_percent, locale) })}
                      </span>
                    )}
                    <span className="block text-xs text-muted">{p.name}</span>
                    <span className="block font-extrabold">{formatEgp(p.price_egp, locale)}</span>
                  </Link>
                ))}
              </div>
              <Link href="/coaches" onClick={onClose} className="block text-center text-xs font-semibold text-primary-light hover:underline">
                {t("areYouCoach")}
              </Link>
              <div className="flex items-center justify-between gap-4">
                <p className="text-xs text-muted">{t("viaInstapay")}</p>
                <Link
                  href="/app/upgrade"
                  onClick={onClose}
                  className="inline-flex shrink-0 items-center gap-2 rounded-xl bg-gradient-to-r from-primary to-secondary px-6 py-3 font-semibold text-on-primary shadow-lg shadow-primary/25 transition hover:opacity-90"
                >
                  <Crown className="size-4" /> {t("cta")}
                </Link>
              </div>
            </div>
          </>
        )}
      </motion.div>
    </motion.div>
  );
}

/** Small "Pro" badge. */
export function ProBadge({ className }: { className?: string }) {
  const t = useTranslations("upgrade");
  return (
    <span className={cn("inline-flex items-center gap-1 rounded-full bg-gradient-to-r from-primary to-secondary px-2 py-0.5 text-[11px] font-semibold text-on-primary", className)}>
      <Lock className="size-3" /> {t("pro")}
    </span>
  );
}

/**
 * Pro features stay visible for Free members: the content is shown dimmed and blurred, can't be used,
 * and clicking it opens the upgrade dialog. Members who have the feature see the content as is.
 */
export function FeatureGate({
  feature,
  children,
  className,
  label,
  variant = "overlay",
}: {
  feature: FeatureKey;
  children: React.ReactNode;
  className?: string;
  /** Text on the unlock button; defaults to "Unlock with Pro". */
  label?: string;
  /** overlay: blur with a centred unlock button. inline: small elements, a badge in the corner. */
  variant?: "overlay" | "inline";
}) {
  const t = useTranslations("upgrade");
  const { enabled } = useFeature(feature);
  const upgrade = useUpgrade();

  if (enabled) return <>{children}</>;

  return (
    <div
      role="button"
      tabIndex={0}
      aria-label={label ?? t("unlock")}
      onClick={() => upgrade(feature)}
      onKeyDown={(e) => (e.key === "Enter" || e.key === " ") && (e.preventDefault(), upgrade(feature))}
      className={cn("group relative cursor-pointer select-none rounded-[inherit] outline-none focus-visible:ring-2 focus-visible:ring-primary/60", className)}
    >
      <div aria-hidden inert className={cn("pointer-events-none transition", variant === "overlay" ? "opacity-50 blur-[3px]" : "opacity-50")}>
        {children}
      </div>
      {variant === "overlay" ? (
        <div className="absolute inset-0 grid place-items-center">
          <span className="flex items-center gap-2 rounded-full border border-primary/40 bg-bg/80 px-4 py-2 text-sm font-semibold shadow-lg backdrop-blur transition group-hover:border-primary group-hover:text-primary-light">
            <Lock className="size-4" /> {label ?? t("unlock")}
          </span>
        </div>
      ) : (
        <ProBadge className="absolute -top-2 end-0" />
      )}
    </div>
  );
}
