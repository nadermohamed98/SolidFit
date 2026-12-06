"use client";

import { ExerciseListSkeleton } from "@/components/ui/skeleton";
import { useEffect, useState } from "react";
import { AnimatePresence, motion } from "framer-motion";
import { useLocale, useTranslations } from "next-intl";
import { Check, ChevronDown, Dumbbell, Home, Info, Loader2, RefreshCw, Sparkles, Timer } from "lucide-react";
import { ApiError } from "@/lib/api";
import { useFeature } from "@/lib/billing";
import { formatNumber } from "@/lib/format";
import { cn } from "@/lib/utils";
import { doneKey, isBuilding, useBuildWorkout, useLatestWorkout, type WorkoutDay, type WorkoutExercise, type WorkoutPlan } from "@/lib/workouts";
import { FeatureGate } from "@/components/billing/upgrade";
import { ExerciseFigure } from "./exercise-figure";

/** A sample week shown, blurred, to Free members so they can see what Pro gives them. */
const SAMPLE: WorkoutDay = {
  day_index: 0,
  name: "—",
  tip: null,
  exercises: [
    { id: 1, exercise_id: 0, name: "Goblet squat", muscle: "legs", equipment: "dumbbells", pattern: "squat", how: null, sets: 3, reps_min: 8, reps_max: 12, seconds: null, rest_seconds: 90 },
    { id: 2, exercise_id: 0, name: "Push-up", muscle: "chest", equipment: "none", pattern: "pushup", how: null, sets: 3, reps_min: 8, reps_max: 12, seconds: null, rest_seconds: 75 },
    { id: 3, exercise_id: 0, name: "Dumbbell row", muscle: "back", equipment: "dumbbells", pattern: "row", how: null, sets: 3, reps_min: 10, reps_max: 12, seconds: null, rest_seconds: 75 },
    { id: 4, exercise_id: 0, name: "Plank", muscle: "core", equipment: "none", pattern: "plank", how: null, sets: 3, reps_min: null, reps_max: null, seconds: 30, rest_seconds: 45 },
  ],
};

/** Ticks saved on this device, so a member can follow along during the session. */
function useDone(planId: number | undefined) {
  const [done, setDone] = useState<Set<number>>(new Set());
  useEffect(() => {
    if (!planId) return;
    try {
      setDone(new Set(JSON.parse(localStorage.getItem(doneKey(planId)) ?? "[]")));
    } catch {
      setDone(new Set());
    }
  }, [planId]);
  const toggle = (id: number) =>
    setDone((prev) => {
      const next = new Set(prev);
      if (next.has(id)) next.delete(id);
      else next.add(id);
      if (planId) localStorage.setItem(doneKey(planId), JSON.stringify([...next]));
      return next;
    });
  return { done, toggle };
}

function ExerciseCard({ ex, index, done, onToggle }: { ex: WorkoutExercise; index: number; done: boolean; onToggle: () => void }) {
  const t = useTranslations("workouts");
  const locale = useLocale();
  const n = (v: number) => formatNumber(v, locale);
  const [open, setOpen] = useState(false);
  const amount =
    ex.seconds !== null
      ? ex.seconds >= 120
        ? t("minutes", { count: Math.round(ex.seconds / 60), n: n(Math.round(ex.seconds / 60)) })
        : t("seconds", { n: n(ex.seconds) })
      : ex.reps_min === ex.reps_max
        ? t("reps", { n: n(ex.reps_min ?? 0) })
        : t("repsRange", { min: n(ex.reps_min ?? 0), max: n(ex.reps_max ?? 0) });

  return (
    <motion.li
      layout
      initial={{ opacity: 0, y: 14 }}
      animate={{ opacity: 1, y: 0 }}
      transition={{ delay: index * 0.05 }}
      className={cn("glass rounded-2xl p-4 transition", done && "opacity-60")}
    >
      <div className="flex items-center gap-3">
        <motion.button
          whileTap={{ scale: 0.85 }}
          onClick={onToggle}
          aria-pressed={done}
          aria-label={t("markDone")}
          className={cn(
            "grid size-9 shrink-0 place-items-center rounded-xl border-2 transition",
            done ? "border-primary bg-primary text-on-primary" : "border-border text-transparent hover:border-primary/60",
          )}
        >
          <Check className="size-4" />
        </motion.button>
        <button
          onClick={() => setOpen((o) => !o)}
          aria-label={t("how")}
          className="size-16 shrink-0 overflow-hidden rounded-xl border border-border/60 bg-bg/60 p-1 transition hover:border-primary/50 sm:size-20"
        >
          <ExerciseFigure pattern={ex.pattern} equipment={ex.equipment} label={ex.name} />
        </button>
        <div className="min-w-0 flex-1">
          <p className={cn("font-semibold", done && "line-through decoration-primary/60")}>{ex.name}</p>
          <p className="mt-0.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted">
            <span className="font-semibold text-primary-light">
              {t("sets", { n: n(ex.sets) })} × {amount}
            </span>
            <span className="flex items-center gap-1">
              <Timer className="size-3" /> {t("rest", { n: n(ex.rest_seconds) })}
            </span>
            <span className="rounded-full bg-card px-2 py-0.5">{t(`muscles.${ex.muscle}`)}</span>
          </p>
        </div>
        <button onClick={() => setOpen((o) => !o)} aria-expanded={open} aria-label={t("how")} className="grid size-8 place-items-center rounded-lg text-muted hover:text-fg">
          <ChevronDown className={cn("size-4 transition", open && "rotate-180")} />
        </button>
      </div>
      <AnimatePresence initial={false}>
        {open && (
          <motion.div initial={{ height: 0, opacity: 0 }} animate={{ height: "auto", opacity: 1 }} exit={{ height: 0, opacity: 0 }} className="overflow-hidden">
            {/* Big figure to follow along, with the how-to next to it. */}
            <div className="mt-3 grid items-center gap-4 rounded-xl bg-bg/50 p-3 sm:grid-cols-[12rem_1fr]">
              <ExerciseFigure pattern={ex.pattern} equipment={ex.equipment} label={ex.name} className="mx-auto w-44 sm:w-full" />
              {ex.how && (
                <p className="flex gap-2 text-sm leading-relaxed text-subtle">
                  <Info className="mt-1 size-4 shrink-0 text-primary-light" /> {ex.how}
                </p>
              )}
            </div>
          </motion.div>
        )}
      </AnimatePresence>
    </motion.li>
  );
}

function Week({ plan }: { plan: WorkoutPlan }) {
  const t = useTranslations("workouts");
  const locale = useLocale();
  const days = plan.days ?? [];
  const [active, setActive] = useState(0);
  const { done, toggle } = useDone(plan.id);
  const day = days[active] ?? days[0];
  if (!day) return null;
  const finished = day.exercises.filter((e) => done.has(e.id)).length;

  return (
    <div className="space-y-5">
      <div className="-mx-4 overflow-x-auto px-4 sm:mx-0 sm:px-0">
        <div className="flex min-w-max gap-1 rounded-2xl border border-border/60 bg-surface/60 p-1">
          {days.map((d, i) => {
            const allDone = d.exercises.length > 0 && d.exercises.every((e) => done.has(e.id));
            return (
              <button
                key={d.day_index}
                onClick={() => setActive(i)}
                className={cn("relative flex-1 whitespace-nowrap rounded-xl px-4 py-2.5 text-sm font-medium transition", i === active ? "text-on-primary" : "text-muted hover:text-fg")}
              >
                {i === active && <motion.span layoutId="workout-day" className="absolute inset-0 rounded-xl bg-primary" transition={{ type: "spring", stiffness: 400, damping: 32 }} />}
                <span className="relative flex items-center gap-1.5">
                  {allDone && <Check className="size-3.5" />} {t("day", { n: formatNumber(i + 1, locale) })}
                </span>
              </button>
            );
          })}
        </div>
      </div>

      <AnimatePresence mode="wait">
        <motion.div key={active} initial={{ opacity: 0, y: 10 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -10 }} transition={{ duration: 0.2 }} className="space-y-4">
          <div className="flex flex-wrap items-end justify-between gap-3">
            <div>
              <h2 className="text-xl font-bold">{day.name}</h2>
              {day.tip && <p className="mt-1 text-sm text-muted">{day.tip}</p>}
            </div>
            <span className="text-sm text-muted">
              {t("progress", { done: formatNumber(finished, locale), total: formatNumber(day.exercises.length, locale) })}
            </span>
          </div>
          <div className="h-1.5 overflow-hidden rounded-full bg-border/60">
            <motion.div className="h-full rounded-full bg-gradient-to-r from-primary to-secondary" animate={{ width: `${(finished / Math.max(1, day.exercises.length)) * 100}%` }} />
          </div>
          <ul className="space-y-3">
            {day.exercises.map((ex, i) => (
              <ExerciseCard key={ex.id} ex={ex} index={i} done={done.has(ex.id)} onToggle={() => toggle(ex.id)} />
            ))}
          </ul>
        </motion.div>
      </AnimatePresence>
    </div>
  );
}

function Building() {
  const t = useTranslations("workouts");
  return (
    <div className="glass mx-auto max-w-md space-y-4 rounded-3xl p-10 text-center">
      <motion.span
        animate={{ rotate: [0, -12, 12, 0] }}
        transition={{ duration: 1.4, repeat: Infinity }}
        className="mx-auto grid size-16 place-items-center rounded-2xl bg-gradient-to-br from-primary to-secondary text-on-primary"
      >
        <Dumbbell className="size-8" />
      </motion.span>
      <h2 className="text-xl font-bold">{t("building")}</h2>
      <p className="text-sm text-muted">{t("buildingSub")}</p>
    </div>
  );
}

export function WorkoutsPage() {
  const t = useTranslations("workouts");
  const feature = useFeature("personal_workouts");
  const latest = useLatestWorkout(feature.enabled && !feature.loading);
  const build = useBuildWorkout();
  const plan = latest.data;
  const err = build.error instanceof ApiError ? build.error : null;

  const buildButton = (variant: "primary" | "secondary") => (
    <button
      onClick={() => build.mutate({})}
      disabled={build.isPending || isBuilding(plan)}
      className={cn(
        "flex items-center gap-2 rounded-xl px-5 py-2.5 text-sm font-semibold transition disabled:opacity-60",
        variant === "primary" ? "bg-gradient-to-r from-primary to-secondary text-on-primary shadow-lg shadow-primary/20 hover:opacity-90" : "border border-border text-subtle hover:border-primary/60 hover:text-fg",
      )}
    >
      {build.isPending ? <Loader2 className="size-4 animate-spin" /> : variant === "primary" ? <Sparkles className="size-4" /> : <RefreshCw className="size-4" />}
      {t(variant === "primary" ? "build" : "rebuild")}
    </button>
  );

  return (
    <main className="mx-auto max-w-3xl space-y-6 px-4 py-8 sm:px-6">
      <div className="flex flex-wrap items-end justify-between gap-4">
        <div>
          <h1 className="text-3xl font-bold">{t("title")}</h1>
          <p className="mt-1 flex items-center gap-2 text-sm text-muted">
            {plan?.status === "ready" ? (
              <>
                {plan.location === "gym" ? <Dumbbell className="size-4" /> : <Home className="size-4" />}
                {t("summary", { days: plan.days_per_week, place: t(`places.${plan.location}`) })}
              </>
            ) : (
              t("subtitle")
            )}
          </p>
        </div>
        {feature.enabled && plan?.status === "ready" && buildButton("secondary")}
      </div>

      {err && <p className="rounded-xl border border-danger/40 bg-danger/10 p-3 text-sm text-danger">{err.message}</p>}

      {!feature.enabled && !feature.loading ? (
        <FeatureGate feature="personal_workouts" label={t("unlock")}>
          <ul className="space-y-3">
            {SAMPLE.exercises.map((ex, i) => (
              <ExerciseCard key={ex.id} ex={ex} index={i} done={false} onToggle={() => {}} />
            ))}
          </ul>
        </FeatureGate>
      ) : latest.isLoading || feature.loading ? (
        <ExerciseListSkeleton />
      ) : isBuilding(plan) ? (
        <Building />
      ) : plan?.status === "ready" ? (
        <Week plan={plan} />
      ) : (
        <div className="glass mx-auto max-w-md space-y-4 rounded-3xl p-8 text-center">
          <span className="mx-auto grid size-14 place-items-center rounded-2xl bg-primary/15 text-primary-light">
            <Dumbbell className="size-7" />
          </span>
          <h2 className="text-xl font-bold">{plan?.status === "failed" ? t("failed") : t("emptyTitle")}</h2>
          <p className="text-sm text-muted">{t("emptySub")}</p>
          <div className="flex justify-center">{buildButton("primary")}</div>
        </div>
      )}

      <p className="text-center text-xs text-muted">{t("disclaimer")}</p>
    </main>
  );
}
