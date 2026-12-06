"use client";

import { motion } from "framer-motion";
import { useLocale, useTranslations } from "next-intl";
import { Droplets, Info, Wallet } from "lucide-react";
import { type Targets } from "@/lib/plan";
import { formatNumber } from "@/lib/format";

/** Animated calorie ring. */
function CalorieRing({ calories, label }: { calories: number; label: string }) {
  const locale = useLocale();
  const r = 70;
  const c = 2 * Math.PI * r;

  return (
    <div className="relative grid size-44 shrink-0 place-items-center">
      <svg viewBox="0 0 160 160" className="absolute inset-0 -rotate-90">
        <defs>
          <linearGradient id="ring" x1="0" x2="1" y1="0" y2="1">
            <stop offset="0%" stopColor="var(--color-primary)" />
            <stop offset="100%" stopColor="var(--color-secondary)" />
          </linearGradient>
        </defs>
        <circle cx="80" cy="80" r={r} fill="none" stroke="var(--color-border)" strokeWidth="12" />
        <motion.circle
          cx="80"
          cy="80"
          r={r}
          fill="none"
          stroke="url(#ring)"
          strokeWidth="12"
          strokeLinecap="round"
          strokeDasharray={c}
          initial={{ strokeDashoffset: c }}
          animate={{ strokeDashoffset: 0 }}
          transition={{ duration: 1.4, ease: "easeOut" }}
        />
      </svg>
      <div className="text-center">
        <motion.p initial={{ opacity: 0, scale: 0.8 }} animate={{ opacity: 1, scale: 1 }} transition={{ delay: 0.4 }} className="text-4xl font-extrabold">
          {formatNumber(calories, locale)}
        </motion.p>
        <p className="text-xs text-muted">{label}</p>
      </div>
    </div>
  );
}

function MacroBar({ label, grams, kcalShare, color, delay }: { label: string; grams: number; kcalShare: number; color: string; delay: number }) {
  const locale = useLocale();
  const t = useTranslations("dashboard");
  return (
    <div className="space-y-1.5">
      <div className="flex items-baseline justify-between text-sm">
        <span className="font-medium">{label}</span>
        <span className="text-subtle">
          {formatNumber(grams, locale)} {t("g")} <span className="text-xs text-muted">· {formatNumber(kcalShare * 100, locale)}%</span>
        </span>
      </div>
      <div className="h-2 overflow-hidden rounded-full bg-border/60">
        <motion.div
          className="h-full rounded-full"
          style={{ background: color }}
          initial={{ width: 0 }}
          animate={{ width: `${Math.min(100, kcalShare * 100)}%` }}
          transition={{ duration: 1, delay, ease: "easeOut" }}
        />
      </div>
    </div>
  );
}

export function TargetsCard({ targets }: { targets: Targets }) {
  const t = useTranslations("dashboard");
  const locale = useLocale();
  const kcal = targets.calories || 1;

  return (
    <motion.section initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} className="glass rounded-2xl p-6 sm:p-8">
      <header className="mb-6 flex items-center justify-between gap-4">
        <div>
          <h2 className="text-xl font-bold">{t("targetsTitle")}</h2>
          <p className="text-sm text-muted">{t(`goals.${targets.goal}`)}</p>
        </div>
        <span className="flex items-center gap-1.5 rounded-full bg-card px-3 py-1 text-xs text-muted" title={t(`bmrMethods.${targets.bmr_method}`)}>
          <Info className="size-3.5" /> {t("tdee", { tdee: formatNumber(targets.tdee, locale) })}
        </span>
      </header>

      <div className="flex flex-col items-center gap-8 sm:flex-row">
        <CalorieRing calories={targets.calories} label={t("kcalPerDay")} />
        <div className="w-full space-y-4">
          <MacroBar label={t("protein")} grams={targets.protein_g} kcalShare={(targets.protein_g * 4) / kcal} color="var(--color-primary)" delay={0.2} />
          <MacroBar label={t("carbs")} grams={targets.carbs_g} kcalShare={(targets.carbs_g * 4) / kcal} color="var(--color-secondary)" delay={0.35} />
          <MacroBar label={t("fat")} grams={targets.fat_g} kcalShare={(targets.fat_g * 9) / kcal} color="var(--color-accent)" delay={0.5} />
        </div>
      </div>

      <div className="mt-6 grid grid-cols-2 gap-3">
        <div className="flex items-center gap-3 rounded-xl bg-bg/50 p-3">
          <Droplets className="size-5 text-secondary" />
          <div>
            <p className="text-xs text-muted">{t("water")}</p>
            <p className="font-semibold">{t("liters", { value: formatNumber(targets.water_ml / 1000, locale, 1) })}</p>
          </div>
        </div>
        <div className="flex items-center gap-3 rounded-xl bg-bg/50 p-3">
          <Wallet className="size-5 text-accent" />
          <div>
            <p className="text-xs text-muted">{t("dailyBudget")}</p>
            <p className="font-semibold">{t("egp", { value: formatNumber(targets.daily_budget_egp, locale) })}</p>
          </div>
        </div>
      </div>

      {targets.notes.length > 0 && (
        <ul className="mt-5 space-y-1.5 text-xs text-muted">
          {targets.notes.map((n) => (
            <li key={n} className="flex gap-2">
              <Info className="mt-0.5 size-3.5 shrink-0 text-warning" /> {t(`notes.${n}`)}
            </li>
          ))}
        </ul>
      )}
    </motion.section>
  );
}
