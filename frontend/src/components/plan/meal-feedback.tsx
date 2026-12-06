"use client";

import { useEffect, useRef, useState } from "react";
import { AnimatePresence, motion } from "framer-motion";
import { useTranslations } from "next-intl";
import { Check, Clock, Loader2, Repeat, Shuffle, Star, ThumbsDown, ThumbsUp, Wallet, Beef } from "lucide-react";
import { ApiError } from "@/lib/api";
import { useFeature } from "@/lib/billing";
import {
  REASONS_DOWN,
  REASONS_UP,
  useRateMeal,
  useRatePlan,
  useSwapMeal,
  type MealPlan,
  type MealReason,
  type PlanMeal,
  type SwapHint,
} from "@/lib/plan";
import { cn } from "@/lib/utils";
import { FeatureGate, useUpgrade } from "@/components/billing/upgrade";

/** Closes a small popover when the member clicks or taps outside it. */
function useOutside(open: boolean, close: () => void) {
  const ref = useRef<HTMLDivElement>(null);
  useEffect(() => {
    if (!open) return;
    const onDown = (e: PointerEvent) => ref.current && !ref.current.contains(e.target as Node) && close();
    const onKey = (e: KeyboardEvent) => e.key === "Escape" && close();
    document.addEventListener("pointerdown", onDown);
    document.addEventListener("keydown", onKey);
    return () => {
      document.removeEventListener("pointerdown", onDown);
      document.removeEventListener("keydown", onKey);
    };
  }, [open, close]);
  return ref;
}

const HINTS: { key: SwapHint; icon: typeof Repeat }[] = [
  { key: "any", icon: Shuffle },
  { key: "protein", icon: Beef },
  { key: "cheaper", icon: Wallet },
  { key: "quicker", icon: Clock },
];

/** "Swap" opens a small menu of what the member wants instead; the AI replaces the meal. Pro only. */
export function SwapButton({ planId, meal, onBusy }: { planId: number; meal: PlanMeal; onBusy: (busy: boolean) => void }) {
  const t = useTranslations("plan.swapMenu");
  const tp = useTranslations("plan");
  const swap = useFeature("meal_swap");
  const upgrade = useUpgrade();
  const mutation = useSwapMeal(planId);
  const [open, setOpen] = useState(false);
  const ref = useOutside(open, () => setOpen(false));
  const err = mutation.error instanceof ApiError ? mutation.error : null;

  function run(hint: SwapHint) {
    setOpen(false);
    onBusy(true);
    mutation.mutate(
      { mealId: meal.id, hint },
      {
        onSettled: () => onBusy(false),
        onError: (e) => {
          if (e instanceof ApiError && e.code === "upgrade_required") upgrade("meal_swap");
        },
      },
    );
  }

  const button = (
    <button
      onClick={() => setOpen((o) => !o)}
      disabled={mutation.isPending}
      aria-expanded={open}
      className="flex items-center gap-1.5 whitespace-nowrap rounded-lg border border-border px-2.5 py-1 text-xs text-subtle transition hover:border-primary/60 hover:text-fg disabled:opacity-60"
    >
      {mutation.isPending ? <Loader2 className="size-3.5 animate-spin" /> : <Repeat className="size-3.5" />} {tp("swap")}
    </button>
  );

  if (!swap.enabled) return <FeatureGate feature="meal_swap" variant="inline">{button}</FeatureGate>;

  return (
    <div ref={ref} className="relative">
      {button}
      <AnimatePresence>
        {open && (
          <motion.div
            initial={{ opacity: 0, y: 6, scale: 0.97 }}
            animate={{ opacity: 1, y: 0, scale: 1 }}
            exit={{ opacity: 0, y: 6, scale: 0.97 }}
            transition={{ duration: 0.15 }}
            className="absolute bottom-full end-0 z-20 mb-2 w-56 rounded-xl border border-border bg-surface p-1.5 shadow-xl"
          >
            <p className="px-2.5 pb-1.5 pt-1 text-[11px] font-semibold uppercase tracking-wide text-muted">{t("title")}</p>
            {HINTS.map(({ key, icon: Icon }) => (
              <button
                key={key}
                onClick={() => run(key)}
                className="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-start text-sm text-subtle transition hover:bg-card hover:text-fg"
              >
                <Icon className="size-4 shrink-0 text-primary-light" /> {t(key)}
              </button>
            ))}
          </motion.div>
        )}
      </AnimatePresence>
      {err && err.code !== "upgrade_required" && (
        <p role="alert" className="absolute bottom-full end-0 mb-2 w-56 rounded-lg border border-danger/40 bg-surface p-2 text-xs text-danger shadow-lg">
          {err.errors.meal?.[0] ?? err.message}
        </p>
      )}
    </div>
  );
}

/** Thumbs up / down on a meal, then quick reason chips. Pro only (Free sees it locked). */
export function MealRating({ planId, meal }: { planId: number; meal: PlanMeal }) {
  const t = useTranslations("plan.feedback");
  const feature = useFeature("plan_feedback");
  const rate = useRateMeal(planId);
  const current = meal.feedback?.rating ?? 0;
  const [chips, setChips] = useState(false);
  const ref = useOutside(chips, () => setChips(false));

  function thumb(value: 1 | -1) {
    const rating = current === value ? 0 : value;
    rate.mutate({ mealId: meal.id, rating });
    setChips(rating !== 0);
  }

  function toggleReason(r: MealReason) {
    const reasons = meal.feedback?.reasons ?? [];
    rate.mutate({ mealId: meal.id, rating: current, reasons: reasons.includes(r) ? reasons.filter((x) => x !== r) : [...reasons, r] });
  }

  const buttons = (
    <div className="flex items-center gap-1">
      {([1, -1] as const).map((v) => {
        const Icon = v === 1 ? ThumbsUp : ThumbsDown;
        const on = current === v;
        return (
          <motion.button
            key={v}
            whileTap={{ scale: 0.85 }}
            onClick={() => thumb(v)}
            aria-pressed={on}
            aria-label={t(v === 1 ? "like" : "dislike")}
            className={cn(
              "grid size-7 place-items-center rounded-lg border transition",
              on ? (v === 1 ? "border-primary bg-primary/15 text-primary-light" : "border-danger/60 bg-danger/10 text-danger") : "border-border text-muted hover:text-fg",
            )}
          >
            <Icon className={cn("size-3.5", on && "fill-current")} />
          </motion.button>
        );
      })}
    </div>
  );

  if (!feature.enabled) return <FeatureGate feature="plan_feedback" variant="inline">{buttons}</FeatureGate>;

  const reasons = current === 1 ? REASONS_UP : REASONS_DOWN;
  return (
    <div ref={ref} className="relative">
      {buttons}
      <AnimatePresence>
        {chips && current !== 0 && (
          <motion.div
            initial={{ opacity: 0, y: 6 }}
            animate={{ opacity: 1, y: 0 }}
            exit={{ opacity: 0, y: 6 }}
            className="absolute bottom-full start-0 z-20 mb-2 w-64 rounded-xl border border-border bg-surface p-3 shadow-xl"
          >
            <p className="mb-2 text-xs font-semibold text-subtle">{t(current === 1 ? "whyLike" : "whyDislike")}</p>
            <div className="flex flex-wrap gap-1.5">
              {reasons.map((r) => {
                const on = meal.feedback?.reasons.includes(r);
                return (
                  <button
                    key={r}
                    onClick={() => toggleReason(r)}
                    className={cn(
                      "flex items-center gap-1 rounded-full border px-2.5 py-1 text-xs transition",
                      on ? "border-primary bg-primary/15 text-primary-light" : "border-border text-muted hover:text-fg",
                    )}
                  >
                    {on && <Check className="size-3" />} {t(`reasons.${r}`)}
                  </button>
                );
              })}
            </div>
            <p className="mt-2.5 text-[11px] text-muted">{t("learns")}</p>
          </motion.div>
        )}
      </AnimatePresence>
    </div>
  );
}

/** Stars and an optional comment for the whole week, shown under the plan. */
export function RateWeek({ plan }: { plan: MealPlan }) {
  const t = useTranslations("plan.feedback");
  const rate = useRatePlan(plan.id);
  const saved = plan.feedback;
  const [stars, setStars] = useState(saved?.rating ?? 0);
  const [hover, setHover] = useState(0);
  const [comment, setComment] = useState(saved?.comment ?? "");
  const [done, setDone] = useState(false);

  useEffect(() => {
    setStars(plan.feedback?.rating ?? 0);
    setComment(plan.feedback?.comment ?? "");
  }, [plan.id, plan.feedback?.rating, plan.feedback?.comment]);

  function submit() {
    if (!stars) return;
    rate.mutate({ rating: stars, comment: comment.trim() || null }, { onSuccess: () => setDone(true) });
  }

  const card = (
    <div className="glass rounded-2xl p-6">
      <div className="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h2 className="text-lg font-bold">{t("weekTitle")}</h2>
          <p className="text-sm text-muted">{t("weekSub")}</p>
        </div>
        <div className="flex gap-1" onMouseLeave={() => setHover(0)} dir="ltr">
          {[1, 2, 3, 4, 5].map((n) => (
            <motion.button
              key={n}
              whileHover={{ scale: 1.15 }}
              whileTap={{ scale: 0.9 }}
              onMouseEnter={() => setHover(n)}
              onClick={() => (setStars(n), setDone(false))}
              aria-label={t("stars", { count: n })}
              className="p-0.5"
            >
              <Star className={cn("size-7 transition", n <= (hover || stars) ? "fill-accent text-accent" : "text-border")} />
            </motion.button>
          ))}
        </div>
      </div>
      <AnimatePresence initial={false}>
        {stars > 0 && (
          <motion.div initial={{ height: 0, opacity: 0 }} animate={{ height: "auto", opacity: 1 }} exit={{ height: 0, opacity: 0 }} className="overflow-hidden">
            <textarea
              value={comment}
              onChange={(e) => (setComment(e.target.value), setDone(false))}
              maxLength={500}
              rows={2}
              placeholder={t("commentPlaceholder")}
              className="mt-4 w-full resize-none rounded-xl border border-border bg-bg/60 px-4 py-3 text-sm outline-none transition focus:border-primary"
            />
            <div className="mt-3 flex items-center justify-end gap-3">
              {done && (
                <motion.span initial={{ opacity: 0 }} animate={{ opacity: 1 }} className="flex items-center gap-1 text-sm text-primary-light">
                  <Check className="size-4" /> {t("thanks")}
                </motion.span>
              )}
              <button
                onClick={submit}
                disabled={rate.isPending}
                className="flex items-center gap-2 rounded-xl bg-primary px-5 py-2 text-sm font-semibold text-on-primary transition hover:opacity-90 disabled:opacity-60"
              >
                {rate.isPending && <Loader2 className="size-4 animate-spin" />} {t(saved ? "update" : "send")}
              </button>
            </div>
          </motion.div>
        )}
      </AnimatePresence>
    </div>
  );

  return <FeatureGate feature="plan_feedback">{card}</FeatureGate>;
}
