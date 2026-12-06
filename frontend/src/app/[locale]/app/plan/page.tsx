"use client";

import { PlanSkeleton } from "@/components/ui/skeleton";
import { useState } from "react";
import { AnimatePresence, motion } from "framer-motion";
import { useLocale, useTranslations } from "next-intl";
import { AlertTriangle, Coffee, Cookie, Loader2, Moon, ShoppingBasket, Sun, Utensils, Wallet } from "lucide-react";
import { cn } from "@/lib/utils";
import { dirFor } from "@/i18n/routing";
import { isGenerating, useLatestPlan, useTargets, type MealPlan, type MealType, type PlanDay, type PlanMeal, type Totals } from "@/lib/plan";
import { formatEgp, formatNumber } from "@/lib/format";
import { AppHeader } from "@/components/app/app-header";
import { Generating } from "@/components/plan/generating";
import { GroceryList } from "@/components/plan/grocery-list";
import { CautionBanner, Disclaimer, FailedNotice, GenerateButton, PlanQuota } from "@/components/plan/plan-actions";
import { FeatureGate } from "@/components/billing/upgrade";
import { MealRating, RateWeek, SwapButton } from "@/components/plan/meal-feedback";

const mealIcons: Record<MealType, typeof Sun> = { breakfast: Coffee, lunch: Sun, dinner: Moon, snack: Cookie };

function Progress({ label, value, target, unit }: { label: string; value: number; target: number; unit: string }) {
  const locale = useLocale();
  const pct = target > 0 ? value / target : 0;
  const ok = Math.abs(1 - pct) <= 0.1;
  return (
    <div className="space-y-1">
      <div className="flex justify-between text-xs">
        <span className="text-muted">{label}</span>
        <span className={ok ? "text-subtle" : "text-warning"}>
          {formatNumber(value, locale)} / {formatNumber(target, locale)} {unit}
        </span>
      </div>
      <div className="h-1.5 overflow-hidden rounded-full bg-border/60">
        <motion.div
          key={`${label}-${value}`}
          className="h-full rounded-full bg-gradient-to-r from-primary to-secondary"
          initial={{ width: 0 }}
          animate={{ width: `${Math.min(100, pct * 100)}%` }}
          transition={{ duration: 0.6 }}
        />
      </div>
    </div>
  );
}

/** "≈ 45 EGP", or a locked placeholder when costs are a Pro feature for this member. */
function Cost({ value, locked, className }: { value: number | null; locked: boolean; className?: string }) {
  const t = useTranslations("plan");
  const locale = useLocale();
  if (locked) {
    return (
      <FeatureGate feature="budget_insights" variant="inline" className={className}>
        <span className="pe-12">{t("costLocked")}</span>
      </FeatureGate>
    );
  }
  return value === null ? null : <span className={className}>≈ {formatEgp(value, locale)}</span>;
}

function MealCard({ meal, index, planId, costsLocked }: { meal: PlanMeal; index: number; planId: number; costsLocked: boolean }) {
  const t = useTranslations("plan");
  const locale = useLocale();
  const n = (v: number) => formatNumber(v, locale);
  const macros = (x: Totals) => `${n(x.protein_g)}${t("p")} · ${n(x.carbs_g)}${t("c")} · ${n(x.fat_g)}${t("f")}`;
  const Icon = mealIcons[meal.type] ?? Sun;
  const [busy, setBusy] = useState(false);

  return (
    <motion.article
      initial={{ opacity: 0, y: 16 }}
      animate={{ opacity: 1, y: 0 }}
      transition={{ delay: index * 0.06 }}
      className="glass relative flex flex-col rounded-2xl p-5"
    >
      {/* While the AI finds a replacement the card shimmers; the new meal fades in under the same key. */}
      <AnimatePresence>
        {busy && (
          <motion.div
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            exit={{ opacity: 0 }}
            className="absolute inset-0 z-10 grid place-items-center overflow-hidden rounded-2xl bg-bg/70 backdrop-blur-sm"
          >
            <div className="absolute inset-0 -translate-x-full animate-[shimmer_1.4s_infinite] bg-gradient-to-r from-transparent via-primary/10 to-transparent" />
            <p className="relative flex items-center gap-2 text-sm font-medium text-subtle">
              <Loader2 className="size-4 animate-spin text-primary-light" /> {t("swapMenu.working")}
            </p>
          </motion.div>
        )}
      </AnimatePresence>
      <header className="flex items-start gap-3">
        <span className="grid size-10 shrink-0 place-items-center rounded-xl bg-primary/15 text-primary-light">
          <Icon className="size-5" />
        </span>
        <div className="min-w-0 flex-1">
          <p className="flex items-center gap-2 text-xs uppercase tracking-wide text-muted">
            {t(`meals.${meal.type}`)}
            {meal.swapped && <span className="rounded-full bg-secondary/15 px-2 py-0.5 text-[10px] normal-case tracking-normal text-secondary">{t("swapMenu.swapped")}</span>}
          </p>
          <h3 className="font-semibold leading-snug">{meal.name}</h3>
        </div>
        <div className="text-end">
          <p className="font-bold">{n(meal.totals.kcal)}</p>
          <p className="text-xs text-muted">{t("kcal")}</p>
        </div>
      </header>

      <motion.ul key={meal.name} initial={{ opacity: 0 }} animate={{ opacity: 1 }} className="mt-4 divide-y divide-border/50 text-sm">
        {meal.items.map((item) => (
          <li key={item.food_id} className="flex items-center justify-between gap-3 py-2">
            <span>{item.name}</span>
            <span className="shrink-0 text-muted">
              <span className="font-medium text-subtle">{n(item.grams)}</span> {item.unit === "ml" ? t("ml") : t("g")}
            </span>
          </li>
        ))}
      </motion.ul>

      {meal.instructions && <p className="mt-3 rounded-lg bg-bg/50 p-3 text-xs leading-relaxed text-muted">{meal.instructions}</p>}
      <footer className="mt-auto flex flex-wrap items-center justify-between gap-2 pt-4 text-xs text-muted">
        <span>{macros(meal.totals)}</span>
        <div className="flex items-center gap-3">
          <Cost value={meal.totals.cost_egp} locked={costsLocked} />
          <MealRating planId={planId} meal={meal} />
          <SwapButton planId={planId} meal={meal} onBusy={setBusy} />
        </div>
      </footer>
    </motion.article>
  );
}

function DayView({ day, plan }: { day: PlanDay; plan: MealPlan }) {
  const t = useTranslations("plan");
  const { targets } = plan;

  return (
    <div className="space-y-5">
      <div className="glass space-y-4 rounded-2xl p-5">
        <div className="grid gap-4 sm:grid-cols-4">
          <Progress label={t("kcal")} value={day.totals.kcal} target={targets.calories} unit="" />
          <Progress label={t("protein")} value={day.totals.protein_g} target={targets.protein_g} unit={t("g")} />
          <Progress label={t("carbs")} value={day.totals.carbs_g} target={targets.carbs_g} unit={t("g")} />
          <Progress label={t("fat")} value={day.totals.fat_g} target={targets.fat_g} unit={t("g")} />
        </div>
        <div className="flex items-center gap-2 text-xs text-muted">
          <Wallet className="size-3.5 text-accent" /> {t("dayCost")}
          <Cost value={day.totals.cost_egp} locked={plan.costs_locked} className="font-medium text-subtle" />
        </div>
      </div>

      <div className="grid gap-4 md:grid-cols-2">
        {day.meals.map((meal, i) => (
          <MealCard key={meal.id} meal={meal} index={i} planId={plan.id} costsLocked={plan.costs_locked} />
        ))}
      </div>
    </div>
  );
}

export default function PlanPage() {
  const t = useTranslations("plan");
  const locale = useLocale();
  const rtl = dirFor(locale) === "rtl";
  const { data: plan, isLoading } = useLatestPlan();
  const targets = useTargets();
  const [view, setView] = useState<"meals" | "grocery">("meals");
  const [dayIndex, setDayIndex] = useState(0);
  const [direction, setDirection] = useState(1);

  const days = plan?.days ?? [];
  const day = days.find((d) => d.day_index === dayIndex) ?? days[0];
  const weeklyBudget = (plan?.targets.daily_budget_egp ?? 0) * 7;

  function selectDay(i: number) {
    setDirection(i > dayIndex ? 1 : -1);
    setDayIndex(i);
  }

  return (
    <>
      <AppHeader />
      <main className="mx-auto max-w-5xl space-y-6 px-4 py-8 sm:px-6">
        {targets.data?.needs_caution && <CautionBanner />}

        {isLoading ? (
          <PlanSkeleton />
        ) : isGenerating(plan) ? (
          <Generating />
        ) : plan?.status === "failed" ? (
          <FailedNotice reason={plan.error} />
        ) : !plan || !day ? (
          <div className="glass mx-auto max-w-md space-y-4 rounded-2xl p-8 text-center">
            <h1 className="text-2xl font-bold">{t("emptyTitle")}</h1>
            <p className="text-sm text-muted">{t("emptySub")}</p>
            <GenerateButton />
            <PlanQuota />
          </div>
        ) : (
          <>
            <div className="flex flex-wrap items-end justify-between gap-4">
              <div>
                <h1 className="text-3xl font-bold">{t("title")}</h1>
                <div className="mt-1 flex flex-wrap items-center gap-2 text-sm text-muted">
                  <Wallet className="size-4 text-accent" />
                  {plan.costs_locked ? (
                    <>
                      <Cost value={null} locked />
                      <span>{t("weeklyBudget", { budget: formatEgp(weeklyBudget, locale) })}</span>
                    </>
                  ) : (
                    plan.est_weekly_cost_egp != null &&
                    t("weeklyCost", { cost: formatEgp(plan.est_weekly_cost_egp, locale), budget: formatEgp(weeklyBudget, locale) })
                  )}
                </div>
              </div>
              <div className="space-y-1 text-end">
                <GenerateButton variant="secondary" />
                <PlanQuota />
              </div>
            </div>

            {plan.error === "over_budget" && (
              <div className="flex gap-3 rounded-xl border border-accent/40 bg-accent/10 p-4 text-sm">
                <AlertTriangle className="size-5 shrink-0 text-accent" />
                <p className="text-subtle">{t("overBudget")}</p>
              </div>
            )}

            {/* Meals / grocery list */}
            <div className="flex gap-1 rounded-2xl border border-border/60 bg-surface/60 p-1 sm:w-max">
              {(
                [
                  ["meals", Utensils],
                  ["grocery", ShoppingBasket],
                ] as const
              ).map(([key, Icon]) => (
                <button
                  key={key}
                  onClick={() => setView(key)}
                  className={cn(
                    "relative flex flex-1 items-center justify-center gap-2 whitespace-nowrap rounded-xl px-4 py-2 text-sm font-medium transition sm:flex-none sm:px-5",
                    view === key ? "text-on-primary" : "text-muted hover:text-fg",
                  )}
                >
                  {view === key && <motion.span layoutId="view-pill" className="absolute inset-0 rounded-xl bg-primary" transition={{ type: "spring", stiffness: 400, damping: 32 }} />}
                  <Icon className="relative size-4 shrink-0" />
                  <span className="relative">{t(`views.${key}`)}</span>
                </button>
              ))}
            </div>

            {view === "grocery" ? (
              <GroceryList plan={plan} />
            ) : (
              <>
                {/* Day tabs */}
                <div className="-mx-4 overflow-x-auto px-4 sm:mx-0 sm:px-0">
                  <div className="flex min-w-max gap-1 rounded-2xl border border-border/60 bg-surface/60 p-1">
                    {days.map((d) => (
                      <button
                        key={d.day_index}
                        onClick={() => selectDay(d.day_index)}
                        className={cn(
                          "relative flex-1 rounded-xl px-4 py-2.5 text-sm font-medium transition",
                          d.day_index === day.day_index ? "text-on-primary" : "text-muted hover:text-fg",
                        )}
                      >
                        {d.day_index === day.day_index && (
                          <motion.span layoutId="day-pill" className="absolute inset-0 rounded-xl bg-primary" transition={{ type: "spring", stiffness: 400, damping: 32 }} />
                        )}
                        <span className="relative">{t(`days.${d.day_index}`)}</span>
                      </button>
                    ))}
                  </div>
                </div>

                <AnimatePresence mode="wait" custom={direction}>
                  <motion.div
                    key={day.day_index}
                    initial={{ opacity: 0, x: direction * 30 * (rtl ? -1 : 1) }}
                    animate={{ opacity: 1, x: 0 }}
                    exit={{ opacity: 0, x: -direction * 30 * (rtl ? -1 : 1) }}
                    transition={{ duration: 0.22 }}
                  >
                    <DayView day={day} plan={plan} />
                  </motion.div>
                </AnimatePresence>

                <RateWeek plan={plan} />
              </>
            )}
          </>
        )}

        <Disclaimer />
      </main>
    </>
  );
}
