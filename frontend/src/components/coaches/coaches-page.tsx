"use client";

import { motion, useReducedMotion } from "framer-motion";
import { useLocale, useTranslations } from "next-intl";
import { ArrowRight, Baby, Check, ClipboardCheck, LineChart, ScanLine, ShieldCheck, Sparkles, UserPlus, Users } from "lucide-react";
import { Link } from "@/i18n/navigation";
import type { CoachPlan } from "@/lib/billing";
import { formatEgp, formatNumber } from "@/lib/format";
import { cn } from "@/lib/utils";
import { ExerciseFigure } from "@/components/workouts/exercise-figure";
import { ease, Reveal, SectionHeading } from "@/components/site/motion";

/** A "team" of stick figures warming up together; each does a different drill, slightly out of step. */
const SQUAD = ["jumping_jack", "high_knees", "squat", "lunge", "climber"] as const;

function Squad() {
  const reduce = useReducedMotion();
  return (
    <div className="flex items-end justify-center gap-1 sm:gap-3" aria-hidden>
      {SQUAD.map((pattern, i) => (
        <motion.div
          key={pattern}
          initial={{ opacity: 0, y: 30 }}
          animate={{ opacity: 1, y: 0 }}
          transition={{ delay: 0.3 + i * 0.12, duration: 0.7, ease }}
          className={cn("w-16 sm:w-24", i === 2 && "w-20 sm:w-32")}
        >
          <motion.div animate={reduce ? undefined : { y: [0, -3, 0] }} transition={{ duration: 2.4, repeat: Infinity, delay: i * 0.3, ease: "easeInOut" }}>
            <ExerciseFigure pattern={pattern} className="w-full" />
          </motion.div>
        </motion.div>
      ))}
    </div>
  );
}

const STEPS = [
  { key: "team", icon: Users, pattern: "jumping_jack" },
  { key: "player", icon: UserPlus, pattern: "high_knees" },
  { key: "inbody", icon: ScanLine, pattern: "squat" },
  { key: "plan", icon: ClipboardCheck, pattern: "pushup" },
] as const;

function Steps() {
  const t = useTranslations("coaches.steps");
  const locale = useLocale();
  return (
    <section className="py-24">
      <div className="mx-auto max-w-6xl px-6">
        <SectionHeading eyebrow={t("eyebrow")} title={t("title")} subtitle={t("subtitle")} />
        <ol className="mt-14 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
          {STEPS.map(({ key, icon: Icon, pattern }, i) => (
            <Reveal key={key} delay={i * 0.1}>
              <li className="glass relative flex h-full flex-col rounded-3xl p-6">
                <span className="absolute -top-3 start-6 rounded-full bg-gradient-to-r from-primary to-secondary px-3 py-1 text-xs font-bold text-on-primary">
                  {formatNumber(i + 1, locale)}
                </span>
                <div className="mx-auto w-28">
                  <ExerciseFigure pattern={pattern} label={t(`${key}.title`)} />
                </div>
                <div className="mt-3 flex items-center gap-2">
                  <Icon className="size-5 text-primary-light" />
                  <h3 className="font-bold">{t(`${key}.title`)}</h3>
                </div>
                <p className="mt-2 text-sm text-muted">{t(`${key}.body`)}</p>
              </li>
            </Reveal>
          ))}
        </ol>
      </div>
    </section>
  );
}

function Included({ perPlayer }: { perPlayer?: CoachPlan["per_player"] }) {
  const t = useTranslations("coaches.included");
  const locale = useLocale();
  const n = (v: number | null | undefined, fallback: number) => formatNumber(v ?? fallback, locale);
  const items = [
    { icon: Sparkles, title: t("ai.title"), body: t("ai.body") },
    { icon: ClipboardCheck, title: t("review.title"), body: t("review.body") },
    { icon: LineChart, title: t("progress.title"), body: t("progress.body") },
    { icon: Baby, title: t("kids.title"), body: t("kids.body") },
  ];
  return (
    <section className="py-24">
      <div className="mx-auto grid max-w-6xl items-center gap-12 px-6 lg:grid-cols-2">
        <div>
          <SectionHeading eyebrow={t("eyebrow")} title={t("title")} className="text-start" />
          <ul className="mt-8 space-y-5">
            {items.map(({ icon: Icon, title, body }, i) => (
              <Reveal key={title} delay={i * 0.08}>
                <li className="flex gap-4">
                  <span className="grid size-11 shrink-0 place-items-center rounded-xl bg-primary/15 text-primary-light">
                    <Icon className="size-5" />
                  </span>
                  <div>
                    <p className="font-semibold">{title}</p>
                    <p className="text-sm text-muted">{body}</p>
                  </div>
                </li>
              </Reveal>
            ))}
          </ul>
        </div>
        <Reveal delay={0.15}>
          <div className="glass relative overflow-hidden rounded-3xl p-8">
            <div className="pointer-events-none absolute -end-20 -top-20 size-64 rounded-full bg-secondary/20 blur-3xl" />
            <p className="relative text-sm font-semibold uppercase tracking-wide text-muted">{t("perPlayer")}</p>
            <div className="relative mt-6 grid grid-cols-3 gap-4 text-center">
              {[
                { value: n(perPlayer?.meal_plans, 8), label: t("mealPlans"), pattern: "curl" },
                { value: n(perPlayer?.inbody, 4), label: t("inbody"), pattern: "calf_raise" },
                { value: n(perPlayer?.workouts, 4), label: t("workouts"), pattern: "row" },
              ].map((q) => (
                <div key={q.label} className="rounded-2xl bg-card/60 p-3">
                  <div className="mx-auto w-16">
                    <ExerciseFigure pattern={q.pattern} />
                  </div>
                  <p className="mt-1 text-3xl font-extrabold text-primary-light">{q.value}</p>
                  <p className="text-xs text-muted">{q.label}</p>
                </div>
              ))}
            </div>
            <p className="relative mt-5 text-center text-xs text-muted">{t("perMonth")}</p>
          </div>
        </Reveal>
      </div>
    </section>
  );
}

function Tiers({ plans }: { plans: CoachPlan[] }) {
  const t = useTranslations("coaches.tiers");
  const locale = useLocale();
  if (!plans.length) return null;
  const middle = plans.length >= 3 ? plans[1].key : null;

  return (
    <section id="tiers" className="scroll-mt-24 py-24">
      <div className="mx-auto max-w-6xl px-6">
        <SectionHeading eyebrow={t("eyebrow")} title={t("title")} subtitle={t("subtitle")} />
        <div className="mx-auto mt-14 grid max-w-5xl gap-6 md:grid-cols-3">
          {plans.map((plan, i) => {
            const price = plan.prices[0];
            const featured = plan.key === middle;
            const perPlayer = price && plan.players ? Math.round(price.price_egp / plan.players) : null;
            return (
              <motion.div
                key={plan.key}
                initial={{ opacity: 0, y: 40 }}
                whileInView={{ opacity: 1, y: 0 }}
                viewport={{ once: true, margin: "-60px" }}
                transition={{ delay: i * 0.1, duration: 0.7, ease }}
                whileHover={{ y: -6 }}
                className={cn("relative flex flex-col rounded-3xl p-6", featured ? "border border-primary/60 bg-surface shadow-xl shadow-primary/10" : "glass")}
              >
                {featured && (
                  <span className="absolute -top-3.5 start-1/2 -translate-x-1/2 whitespace-nowrap rounded-full bg-gradient-to-r from-primary to-secondary px-3 py-1 text-xs font-bold text-on-primary rtl:translate-x-1/2">
                    {t("popular")}
                  </span>
                )}
                <h3 className="text-lg font-bold">{plan.name}</h3>
                <p className="mt-1 flex items-center gap-1.5 text-sm text-muted">
                  <Users className="size-4" /> {t("upTo", { count: plan.players ?? 0, players: formatNumber(plan.players ?? 0, locale) })}
                </p>
                {price && (
                  <>
                    <p className="mt-5 text-4xl font-extrabold">{formatEgp(price.price_egp, locale)}</p>
                    <p className="text-sm text-muted">{t("perMonth")}</p>
                    {perPlayer !== null && <p className="mt-1 text-xs text-primary-light">{t("perPlayer", { price: formatEgp(perPlayer, locale) })}</p>}
                  </>
                )}
                <ul className="mt-6 flex-1 space-y-2 text-sm">
                  {[
                    t("featureMeals", { count: plan.per_player.meal_plans ?? 0, n: formatNumber(plan.per_player.meal_plans ?? 0, locale) }),
                    t("featureInbody", { count: plan.per_player.inbody ?? 0, n: formatNumber(plan.per_player.inbody ?? 0, locale) }),
                    t("featureWorkouts", { count: plan.per_player.workouts ?? 0, n: formatNumber(plan.per_player.workouts ?? 0, locale) }),
                    t("featurePro"),
                  ].map((line) => (
                    <li key={line} className="flex gap-2">
                      <Check className="mt-0.5 size-4 shrink-0 text-primary" /> {line}
                    </li>
                  ))}
                </ul>
                <Link
                  href={`/app/upgrade?plan=${plan.key}`}
                  className={cn(
                    "mt-6 block rounded-xl px-5 py-3 text-center font-semibold transition",
                    featured ? "bg-gradient-to-r from-primary to-secondary text-on-primary shadow-lg shadow-primary/20 hover:opacity-90" : "bg-card hover:bg-primary hover:text-on-primary",
                  )}
                >
                  {t("cta")}
                </Link>
              </motion.div>
            );
          })}
        </div>
        <Reveal delay={0.2}>
          <p className="mt-8 text-center text-sm text-muted">{t("note")}</p>
        </Reveal>
      </div>
    </section>
  );
}

const FAQ = ["kids", "login", "edit", "limits", "expired", "sports"] as const;

function Faq() {
  const t = useTranslations("coaches.faq");
  return (
    <section className="py-24">
      <div className="mx-auto max-w-3xl px-6">
        <SectionHeading eyebrow={t("eyebrow")} title={t("title")} />
        <div className="mt-10 space-y-3">
          {FAQ.map((key, i) => (
            <Reveal key={key} delay={i * 0.05}>
              <details className="glass group rounded-2xl p-5 [&_summary::-webkit-details-marker]:hidden">
                <summary className="flex cursor-pointer items-center justify-between gap-4 font-semibold">
                  {t(`${key}.q`)}
                  <ArrowRight className="size-4 shrink-0 text-muted transition group-open:rotate-90 rtl:rotate-180 rtl:group-open:rotate-90" />
                </summary>
                <p className="mt-3 text-sm text-muted">{t(`${key}.a`)}</p>
              </details>
            </Reveal>
          ))}
        </div>
      </div>
    </section>
  );
}

export function CoachesPage({ plans }: { plans: CoachPlan[] }) {
  const t = useTranslations("coaches");
  return (
    <>
      <section className="relative overflow-hidden pb-16 pt-36">
        <div className="pointer-events-none absolute -start-32 top-10 size-96 rounded-full bg-primary/15 blur-3xl" />
        <div className="pointer-events-none absolute -end-32 top-40 size-96 rounded-full bg-secondary/15 blur-3xl" />
        <div className="relative mx-auto max-w-4xl px-6 text-center">
          <motion.span
            initial={{ opacity: 0, y: -10 }}
            animate={{ opacity: 1, y: 0 }}
            className="inline-flex items-center gap-2 rounded-full border border-primary/40 bg-primary/10 px-4 py-1.5 text-sm font-semibold text-primary-light"
          >
            <ShieldCheck className="size-4" /> {t("hero.badge")}
          </motion.span>
          <motion.h1 initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.1, duration: 0.7, ease }} className="mt-6 text-4xl font-extrabold leading-tight sm:text-6xl">
            {t("hero.title")} <span className="bg-gradient-to-r from-primary-light via-secondary to-accent bg-clip-text text-transparent">{t("hero.accent")}</span>
          </motion.h1>
          <motion.p initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.2, duration: 0.7, ease }} className="mx-auto mt-6 max-w-2xl text-lg text-muted">
            {t("hero.subtitle")}
          </motion.p>
          <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.3, duration: 0.7, ease }} className="mt-8 flex flex-wrap justify-center gap-3">
            <a href="#tiers" className="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-primary to-secondary px-6 py-3 font-semibold text-on-primary shadow-lg shadow-primary/25 transition hover:opacity-90">
              {t("hero.cta")} <ArrowRight className="size-4 rtl:rotate-180" />
            </a>
            <Link href="/#pricing" className="rounded-xl border border-border px-6 py-3 font-semibold text-subtle transition hover:border-primary/60 hover:text-fg">
              {t("hero.personal")}
            </Link>
          </motion.div>
          <div className="mt-14">
            <Squad />
          </div>
        </div>
      </section>
      <Steps />
      <Included perPlayer={plans[0]?.per_player} />
      <Tiers plans={plans} />
      <Faq />
    </>
  );
}
