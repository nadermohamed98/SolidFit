"use client";

import { OnboardingSkeleton } from "@/components/ui/skeleton";
import { startRouteProgress } from "@/components/route-progress";
import { useEffect, useState } from "react";
import { AnimatePresence, motion } from "framer-motion";
import { useLocale, useTranslations } from "next-intl";
import { ArrowLeft, ArrowRight, Check, ClipboardCheck, Dumbbell, Flame, HeartPulse, Loader2, Scale, User, Utensils, Wallet } from "lucide-react";
import { api, ApiError } from "@/lib/api";
import { useSetMe, type Me } from "@/lib/auth";
import { useProfile, useSetProfile, type ProfilePayload } from "@/lib/profile";
import { useRouter } from "@/i18n/navigation";
import { dirFor } from "@/i18n/routing";
import { cn } from "@/lib/utils";
import { formFromPayload, type Errors, type OnboardingForm } from "./form";
import { LanguageSwitch } from "@/components/language-switch";
import { BasicsStep, BodyStep, BudgetStep, FoodsStep, GoalStep, HealthStep, ReviewStep } from "./steps";

type StepDef = {
  id: "basics" | "goal" | "body" | "health" | "foods" | "budget" | "review";
  icon: typeof User;
  /** Client-side check of required fields; returns the keys that are missing. */
  required?: (f: OnboardingForm) => string[];
  save?: (f: OnboardingForm, locale: string) => Promise<ProfilePayload>;
};

const missing = (pairs: [string, unknown][]) => pairs.filter(([, v]) => v === null || v === undefined || v === "").map(([k]) => k);

const STEPS: StepDef[] = [
  {
    id: "basics",
    icon: User,
    required: (f) => missing([["name", f.name.trim()], ["sex", f.sex], ["birthdate", f.birthdate], ["height_cm", f.height_cm]]),
    save: (f, locale) =>
      api("/profile", { method: "PATCH", locale, body: { name: f.name.trim(), sex: f.sex, birthdate: f.birthdate, height_cm: f.height_cm } }),
  },
  {
    id: "goal",
    icon: Flame,
    required: (f) =>
      missing([["goal", f.goal], ["activity_level", f.activity_level], ["training_days_per_week", f.training_days_per_week], ["training_location", f.training_location]]),
    save: (f, locale) =>
      api("/profile", {
        method: "PATCH",
        locale,
        body: {
          goal: f.goal,
          activity_level: f.activity_level,
          training_days_per_week: f.training_days_per_week,
          training_location: f.training_location,
          target_weight_kg: f.goal === "maintain" ? null : f.target_weight_kg,
        },
      }),
  },
  {
    id: "body",
    icon: Scale,
    required: (f) => missing([["weight_kg", f.body.weight_kg], ["measured_on", f.body.measured_on]]),
    save: async (f, locale) => {
      if (f.bodyDirty) await api("/inbody-scans", { method: "POST", locale, body: f.body });
      return api<ProfilePayload>("/profile", { locale });
    },
  },
  {
    id: "health",
    icon: HeartPulse,
    save: (f, locale) => api("/health-screening", { method: "PUT", locale, body: f.health }),
  },
  {
    id: "foods",
    icon: Utensils,
    save: (f, locale) => api("/food-preferences", { method: "PUT", locale, body: f.prefs }),
  },
  {
    id: "budget",
    icon: Wallet,
    required: (f) => missing([["monthly_food_budget_egp", f.monthly_food_budget_egp]]),
    save: (f, locale) =>
      api("/profile", { method: "PATCH", locale, body: { monthly_food_budget_egp: f.monthly_food_budget_egp, meals_per_day: f.meals_per_day } }),
  },
  { id: "review", icon: ClipboardCheck },
];

/** First step the user still has to do, so a returning user resumes where they stopped. */
function resumeStep(p: ProfilePayload, f: OnboardingForm) {
  if (p.onboarded) return 0;
  if (STEPS[0].required!(f).length || p.missing.includes("name")) return 0;
  if (STEPS[1].required!(f).length) return 1;
  if (p.missing.includes("body")) return 2;
  if (p.missing.includes("health")) return 3;
  if (p.missing.includes("profile")) return 4;
  return STEPS.length - 1;
}

export function OnboardingWizard() {
  const t = useTranslations("onboarding");
  const locale = useLocale();
  const rtl = dirFor(locale) === "rtl";
  const router = useRouter();
  const setMe = useSetMe();
  const setProfile = useSetProfile();
  const { data: profile, isError, refetch } = useProfile();

  const [form, setForm] = useState<OnboardingForm | null>(null);
  const [step, setStep] = useState(0);
  const [direction, setDirection] = useState(1);
  const [errors, setErrors] = useState<Errors>({});
  const [formError, setFormError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  // Initialise once from the server copy; later refetches must not overwrite what the user is typing.
  useEffect(() => {
    if (profile && !form) {
      const f = formFromPayload(profile);
      setForm(f);
      setStep(resumeStep(profile, f));
    }
  }, [profile, form]);

  if (isError) {
    return (
      <div className="grid min-h-[60vh] place-items-center text-center">
        <div className="space-y-3">
          <p className="text-muted">{t("errors.load")}</p>
          <button onClick={() => refetch()} className="text-primary-light hover:underline">
            {t("errors.retry")}
          </button>
        </div>
      </div>
    );
  }
  if (!form || !profile) return <OnboardingSkeleton />;

  const current = STEPS[step];
  const isLast = step === STEPS.length - 1;
  const set = (patch: Partial<OnboardingForm>) => setForm((f) => (f ? { ...f, ...patch } : f));

  function goTo(next: number) {
    setDirection(next > step ? 1 : -1);
    setErrors({});
    setFormError(null);
    setStep(next);
    window.scrollTo({ top: 0, behavior: "smooth" });
  }

  function handleError(e: unknown) {
    if (e instanceof ApiError && e.status === 422) {
      const mapped: Errors = {};
      for (const [k, v] of Object.entries(e.errors)) mapped[k] = v[0];
      setErrors(mapped);
      setFormError(Object.keys(mapped).length ? null : e.message);
      // A section reported as incomplete on finish: jump back to it.
      const sections = e.errors.sections as string[] | undefined;
      if (sections?.length) {
        const target = { name: 0, profile: 0, body: 2, health: 3 }[sections[0] as "name"];
        if (target !== undefined) goTo(target);
        setFormError(e.errors.missing?.[0] ?? e.message);
      }
    } else {
      setFormError(t("errors.generic"));
    }
  }

  async function next() {
    if (!form) return;
    const req = current.required?.(form) ?? [];
    if (req.length) {
      setErrors(Object.fromEntries(req.map((k) => [k, t("errors.required")])));
      return;
    }

    setBusy(true);
    setErrors({});
    setFormError(null);
    try {
      if (isLast) {
        const me = await api<Me>("/onboarding/complete", { method: "POST", locale });
        setMe(me);
        startRouteProgress();
        router.replace("/app");
        return;
      }
      const saved = await current.save?.(form, locale);
      if (saved) {
        setProfile(saved);
        if (current.id === "body") set({ bodyDirty: false });
      }
      goTo(step + 1);
    } catch (e) {
      handleError(e);
    } finally {
      setBusy(false);
    }
  }

  const progress = ((step + 1) / STEPS.length) * 100;
  const slide = 48 * (rtl ? -1 : 1);
  const StepBody = { basics: BasicsStep, goal: GoalStep, body: BodyStep, health: HealthStep, foods: FoodsStep, budget: BudgetStep }[
    current.id as Exclude<StepDef["id"], "review">
  ];

  return (
    <div className="mx-auto w-full max-w-3xl px-4 pb-32 pt-6 sm:px-6">
      {/* Header + stepper */}
      <header className="mb-8 space-y-5">
        <div className="flex items-center justify-between">
          <span className="flex items-center gap-2 text-lg font-bold">
            <span className="grid size-9 place-items-center rounded-xl bg-gradient-to-br from-primary to-secondary text-on-primary">
              <Dumbbell className="size-5" />
            </span>
            SolidFit
          </span>
          <div className="flex items-center gap-4">
            <span className="text-sm text-muted">{t("stepOf", { current: step + 1, total: STEPS.length })}</span>
            <LanguageSwitch compact />
          </div>
        </div>

        <div className="relative h-1.5 overflow-hidden rounded-full bg-border/60">
          <motion.div
            className="absolute inset-y-0 start-0 rounded-full bg-gradient-to-r from-primary to-secondary"
            animate={{ width: `${progress}%` }}
            transition={{ type: "spring", stiffness: 120, damping: 20 }}
          />
        </div>

        <ol className="hidden justify-between sm:flex">
          {STEPS.map((s, i) => {
            const Icon = s.icon;
            const done = i < step;
            const active = i === step;
            return (
              <li key={s.id}>
                <button
                  type="button"
                  disabled={i > step || busy}
                  onClick={() => goTo(i)}
                  className={cn("flex flex-col items-center gap-1.5 text-xs transition", active ? "text-fg" : done ? "text-primary-light" : "text-muted/60")}
                >
                  <span
                    className={cn(
                      "grid size-9 place-items-center rounded-full border transition",
                      active && "border-primary bg-primary text-on-primary shadow-lg shadow-primary/30",
                      done && "border-primary/50 bg-primary/15",
                      !active && !done && "border-border",
                    )}
                  >
                    {done ? <Check className="size-4" /> : <Icon className="size-4" />}
                  </span>
                  {t(`steps.${s.id}`)}
                </button>
              </li>
            );
          })}
        </ol>
      </header>

      {/* Step */}
      <AnimatePresence mode="wait" custom={direction} initial={false}>
        <motion.section
          key={current.id}
          custom={direction}
          initial={{ opacity: 0, x: direction * slide }}
          animate={{ opacity: 1, x: 0 }}
          exit={{ opacity: 0, x: -direction * slide }}
          transition={{ duration: 0.28, ease: "easeOut" }}
          className="glass rounded-2xl p-6 shadow-2xl sm:p-8"
        >
          <div className="mb-7">
            <h1 className="text-2xl font-bold sm:text-3xl">{t(`${current.id}.title`)}</h1>
            <p className="mt-2 text-sm leading-relaxed text-muted">{t(`${current.id}.subtitle`)}</p>
          </div>

          {current.id === "review" ? (
            <ReviewStep form={form} set={set} errors={errors} goTo={goTo} />
          ) : (
            <StepBody form={form} set={set} errors={errors} />
          )}

          {formError && <p className="mt-6 rounded-lg bg-danger/10 px-3 py-2 text-sm text-danger">{formError}</p>}
        </motion.section>
      </AnimatePresence>

      {/* Footer actions */}
      <div className="fixed inset-x-0 bottom-0 z-20 border-t border-border/60 bg-bg/80 backdrop-blur-lg">
        <div className="mx-auto flex max-w-3xl items-center justify-between gap-4 px-4 py-4 sm:px-6">
          <button
            type="button"
            onClick={() => goTo(step - 1)}
            disabled={step === 0 || busy}
            className="flex items-center gap-2 rounded-xl px-4 py-3 text-sm font-medium text-muted transition hover:text-fg disabled:invisible"
          >
            <ArrowLeft className="size-4 rtl:rotate-180" /> {t("back")}
          </button>
          <motion.button
            type="button"
            onClick={next}
            disabled={busy}
            whileTap={{ scale: 0.97 }}
            className="flex min-w-40 items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-primary to-secondary px-6 py-3.5 font-semibold text-on-primary shadow-lg shadow-primary/20 transition hover:opacity-90 disabled:opacity-60"
          >
            {busy && <Loader2 className="size-4 animate-spin" />}
            {isLast ? t("finish") : current.id === "foods" && !Object.values(form.prefs).some((l) => l.length) ? t("skip") : t("next")}
            {!busy && !isLast && <ArrowRight className="size-4 rtl:rotate-180" />}
          </motion.button>
        </div>
      </div>
    </div>
  );
}
