"use client";

import { motion } from "framer-motion";
import { useLocale, useTranslations } from "next-intl";
import { AlertTriangle, Crown, Loader2, RefreshCw, Sparkles, Stethoscope } from "lucide-react";
import { ApiError } from "@/lib/api";
import { useMe } from "@/lib/auth";
import { useFeature } from "@/lib/billing";
import { formatDate, formatNumber } from "@/lib/format";
import { useGeneratePlan } from "@/lib/plan";
import { useUpgrade } from "@/components/billing/upgrade";
import { cn } from "@/lib/utils";

/** "1 of 2 plans used this month" or "Unlimited plans". */
export function PlanQuota({ className }: { className?: string }) {
  const t = useTranslations("plan.quota");
  const locale = useLocale();
  const quota = useFeature("meal_plan_generation");
  if (quota.loading || quota.limit === undefined) return null;

  return (
    <p className={cn("text-xs text-muted", className)}>
      {quota.limit === null
        ? t("unlimited")
        : t("used", { used: formatNumber(quota.used ?? 0, locale), limit: formatNumber(quota.limit, locale) })}
    </p>
  );
}

/** "Build my plan" / "Regenerate", aware of the member's monthly allowance. */
export function GenerateButton({ variant = "primary", className }: { variant?: "primary" | "secondary"; className?: string }) {
  const t = useTranslations("plan");
  const locale = useLocale();
  const generate = useGeneratePlan();
  const quota = useFeature("meal_plan_generation");
  const upgrade = useUpgrade();

  const err = generate.error instanceof ApiError ? generate.error : null;
  const quotaError = err?.code === "quota_exceeded";
  const usedUp = quota.remaining === 0 || quotaError;
  const resetsAt = (err?.data.resets_at as string | undefined) ?? quota.resets_at;
  const { data: me } = useMe();
  const canUpgrade = quotaError ? err?.data.can_upgrade !== false : me?.plan.key === "free";
  const message = generate.error && !quotaError ? (err && err.status === 409 ? err.message : t("errors.generic")) : null;

  return (
    <div className={cn("space-y-2", className)}>
      <motion.button
        whileTap={usedUp ? undefined : { scale: 0.97 }}
        onClick={() => generate.mutate()}
        disabled={generate.isPending || usedUp}
        className={cn(
          "flex items-center justify-center gap-2 rounded-xl px-6 py-3.5 font-semibold transition disabled:cursor-not-allowed disabled:opacity-60",
          variant === "primary"
            ? "w-full bg-gradient-to-r from-primary to-secondary text-on-primary shadow-lg shadow-primary/20 hover:opacity-90"
            : "border border-border text-subtle hover:border-primary/60 hover:text-fg",
        )}
      >
        {generate.isPending ? <Loader2 className="size-4 animate-spin" /> : variant === "primary" ? <Sparkles className="size-4" /> : <RefreshCw className="size-4" />}
        {variant === "primary" ? t("build") : t("regenerate")}
      </motion.button>

      {usedUp ? (
        <div className="space-y-1.5 text-center text-xs">
          <p className="text-warning">
            {resetsAt ? t("quota.usedUp", { date: formatDate(resetsAt, locale, "medium") }) : t("quota.usedUpNoDate")}
          </p>
          {canUpgrade && (
            <button onClick={() => upgrade("meal_plan_generation")} className="inline-flex items-center gap-1 font-semibold text-primary-light hover:underline">
              <Crown className="size-3.5" /> {t("quota.upgrade")}
            </button>
          )}
        </div>
      ) : (
        message && <p className="text-center text-xs text-danger">{message}</p>
      )}
    </div>
  );
}

/** Persistent reminder when the health screening flagged a condition. */
export function CautionBanner() {
  const t = useTranslations("plan");
  return (
    <motion.div initial={{ opacity: 0, y: -8 }} animate={{ opacity: 1, y: 0 }} className="flex gap-3 rounded-xl border border-warning/40 bg-warning/10 p-4 text-sm">
      <Stethoscope className="size-5 shrink-0 text-warning" />
      <p className="leading-relaxed text-subtle">{t("caution")}</p>
    </motion.div>
  );
}

export function FailedNotice({ reason }: { reason: string | null }) {
  const t = useTranslations("plan");
  const known = ["ai_error", "validation_failed"].includes(reason ?? "");
  return (
    <div className="glass space-y-4 rounded-2xl p-8 text-center">
      <AlertTriangle className="mx-auto size-10 text-warning" />
      <h2 className="text-xl font-bold">{t("failedTitle")}</h2>
      <p className="text-sm text-muted">{known ? t(`failed.${reason}`) : t("failed.other")}</p>
      <GenerateButton className="mx-auto max-w-xs" />
    </div>
  );
}

export function Disclaimer() {
  const t = useTranslations("plan");
  return <p className="mx-auto max-w-2xl text-center text-xs leading-relaxed text-muted">{t("disclaimer")}</p>;
}
