"use client";

import { PlanCardSkeleton, TargetsCardSkeleton } from "@/components/ui/skeleton";
import { motion } from "framer-motion";
import { useLocale, useTranslations } from "next-intl";
import { ArrowRight, CalendarDays, Users, Utensils, Wallet } from "lucide-react";
import { useMe } from "@/lib/auth";
import { isGenerating, useLatestPlan, useTargets } from "@/lib/plan";
import { formatEgp, formatNumber } from "@/lib/format";
import { Link } from "@/i18n/navigation";
import { AppHeader } from "@/components/app/app-header";
import { TargetsCard } from "@/components/plan/targets-card";
import { Generating } from "@/components/plan/generating";
import { CautionBanner, Disclaimer, FailedNotice, GenerateButton, PlanQuota } from "@/components/plan/plan-actions";
import { FeatureGate } from "@/components/billing/upgrade";
import { PaymentNotice } from "@/components/billing/payment-notice";

export default function Dashboard() {
  const t = useTranslations("dashboard");
  const locale = useLocale();
  const { data: me } = useMe();
  const targets = useTargets();
  const plan = useLatestPlan();
  const p = plan.data;

  return (
    <>
      <AppHeader />
      <main className="mx-auto max-w-5xl space-y-6 px-4 py-8 sm:px-6">
        <motion.div initial={{ opacity: 0, y: 10 }} animate={{ opacity: 1, y: 0 }}>
          <h1 className="text-3xl font-bold">{t("hello", { name: me?.name ?? "" })}</h1>
          <p className="mt-1 text-muted">{t("subtitle")}</p>
        </motion.div>

        {me?.team && (
          <p className="flex items-center gap-3 rounded-2xl border border-primary/30 bg-primary/10 p-4 text-sm">
            <Users className="size-5 shrink-0 text-primary-light" />
            {t("byCoach", { coach: me.team.coach_name ?? "", team: me.team.name })}
          </p>
        )}
        <PaymentNotice />
        {targets.data?.needs_caution && <CautionBanner />}

        <div className="grid gap-6 lg:grid-cols-5">
          <div className="lg:col-span-3">
            {targets.data ? (
              <TargetsCard targets={targets.data} />
            ) : (
              <TargetsCardSkeleton />
            )}
          </div>

          <div className="lg:col-span-2">
            {plan.isLoading ? (
              <PlanCardSkeleton />
            ) : isGenerating(p) ? (
              <Generating />
            ) : p?.status === "failed" ? (
              <FailedNotice reason={p.error} />
            ) : p?.status === "ready" ? (
              <motion.section initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} className="glass flex h-full flex-col rounded-2xl p-6 sm:p-8">
                <span className="mb-4 grid size-12 place-items-center rounded-xl bg-gradient-to-br from-primary to-secondary text-on-primary">
                  <Utensils className="size-6" />
                </span>
                <h2 className="text-xl font-bold">{t("planReady")}</h2>
                <p className="mt-1 text-sm text-muted">{t("planReadySub")}</p>
                <dl className="mt-6 space-y-3 text-sm">
                  <div className="flex items-center justify-between">
                    <dt className="flex items-center gap-2 text-muted">
                      <CalendarDays className="size-4" /> {t("days")}
                    </dt>
                    <dd className="font-semibold">{formatNumber(7, locale)}</dd>
                  </div>
                  <div className="flex items-center justify-between">
                    <dt className="flex items-center gap-2 text-muted">
                      <Wallet className="size-4" /> {t("weeklyCost")}
                    </dt>
                    <dd className="font-semibold">
                      {p.costs_locked ? (
                        <FeatureGate feature="budget_insights" variant="inline">
                          <span className="pe-10">{t("egp", { value: "•••" })}</span>
                        </FeatureGate>
                      ) : (
                        p.est_weekly_cost_egp != null && formatEgp(p.est_weekly_cost_egp, locale)
                      )}
                    </dd>
                  </div>
                </dl>
                <div className="mt-auto space-y-3 pt-8">
                  <PlanQuota className="text-center" />
                  <Link
                    href="/app/plan"
                    className="flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-primary to-secondary px-6 py-3.5 font-semibold text-on-primary shadow-lg shadow-primary/20 transition hover:opacity-90"
                  >
                    {t("viewPlan")} <ArrowRight className="size-4 rtl:rotate-180" />
                  </Link>
                  <GenerateButton variant="secondary" className="[&>button]:w-full" />
                </div>
              </motion.section>
            ) : (
              <motion.section initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} className="glass flex h-full flex-col justify-center rounded-2xl p-6 text-center sm:p-8">
                <motion.span
                  animate={{ y: [0, -8, 0] }}
                  transition={{ duration: 3, repeat: Infinity }}
                  className="mx-auto mb-5 grid size-16 place-items-center rounded-2xl bg-gradient-to-br from-primary to-secondary text-on-primary"
                >
                  <Utensils className="size-8" />
                </motion.span>
                <h2 className="text-xl font-bold">{t("noPlan")}</h2>
                <p className="mb-6 mt-2 text-sm text-muted">{t("noPlanSub")}</p>
                <GenerateButton />
                <PlanQuota className="mt-3" />
              </motion.section>
            )}
          </div>
        </div>

        <Disclaimer />
      </main>
    </>
  );
}
