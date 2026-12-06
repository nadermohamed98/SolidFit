"use client";

import { useMemo, useState } from "react";
import { AnimatePresence, motion } from "framer-motion";
import { useLocale, useTranslations } from "next-intl";
import {
  Activity,
  AlertTriangle,
  Armchair,
  Bike,
  Dumbbell,
  Flame,
  Footprints,
  Heart,
  Home,
  Mars,
  Pencil,
  Scale,
  Search,
  Sparkles,
  ThumbsDown,
  ThumbsUp,
  Venus,
  Zap,
  Ban,
} from "lucide-react";
import { cn } from "@/lib/utils";
import { ACTIVITY_LEVELS, GOALS, HEALTH_FLAGS, PREFERENCE_TYPES, useFoods, type PreferenceType } from "@/lib/profile";
import { Field, inputClass, NumberInput, OptionCard, Segmented } from "./fields";
import { InbodyPhoto, type PhotoValues } from "./inbody-photo";
import { formatNumber } from "@/lib/format";
import { healthNeedsCaution, type BodyForm, type StepProps } from "./form";

const goalIcons = { lose_fat: Flame, maintain: Scale, build_muscle: Dumbbell, recomp: Sparkles } as const;
const activityIcons = { sedentary: Armchair, light: Footprints, moderate: Activity, active: Bike, very_active: Zap } as const;

/* ───────────── 1. Basics ───────────── */
export function BasicsStep({ form, set, errors }: StepProps) {
  const t = useTranslations("onboarding.basics");
  const tc = useTranslations("onboarding");
  const maxBirthdate = useMemo(() => {
    const d = new Date();
    d.setFullYear(d.getFullYear() - 18);
    return d.toISOString().slice(0, 10);
  }, []);

  return (
    <div className="space-y-6">
      <Field label={t("name")} error={errors.name}>
        <input value={form.name} onChange={(e) => set({ name: e.target.value })} placeholder={t("namePlaceholder")} autoComplete="given-name" className={inputClass} />
      </Field>

      <div className="space-y-2">
        <span className="text-sm font-medium">{t("sex")}</span>
        <div className="grid grid-cols-2 gap-3">
          <OptionCard selected={form.sex === "male"} onClick={() => set({ sex: "male" })} title={t("male")} icon={Mars} />
          <OptionCard selected={form.sex === "female"} onClick={() => set({ sex: "female" })} title={t("female")} icon={Venus} />
        </div>
        {errors.sex && <p className="text-xs text-danger">{errors.sex}</p>}
      </div>

      <div className="grid gap-4 sm:grid-cols-2">
        <Field label={t("birthdate")} hint={t("birthdateHint")} error={errors.birthdate}>
          <input
            type="date"
            dir="ltr"
            max={maxBirthdate}
            min="1920-01-02"
            value={form.birthdate ?? ""}
            onChange={(e) => set({ birthdate: e.target.value || null })}
            className={cn(inputClass, "[color-scheme:dark]")}
          />
        </Field>
        <Field label={t("height")} error={errors.height_cm}>
          <NumberInput value={form.height_cm} onChange={(v) => set({ height_cm: v })} unit={tc("units.cm")} min={120} max={230} placeholder="175" />
        </Field>
      </div>
    </div>
  );
}

/* ───────────── 2. Goal & activity ───────────── */
export function GoalStep({ form, set, errors }: StepProps) {
  const t = useTranslations("onboarding.goal");
  const tc = useTranslations("onboarding");

  return (
    <div className="space-y-7">
      <div className="space-y-2">
        <span className="text-sm font-medium">{t("goal")}</span>
        <div className="grid gap-3 sm:grid-cols-2">
          {GOALS.map((g) => (
            <OptionCard key={g} selected={form.goal === g} onClick={() => set({ goal: g })} icon={goalIcons[g]} title={t(`goals.${g}.title`)} description={t(`goals.${g}.desc`)} />
          ))}
        </div>
        {errors.goal && <p className="text-xs text-danger">{errors.goal}</p>}
      </div>

      <div className="space-y-2">
        <span className="text-sm font-medium">{t("activity")}</span>
        <div className="grid gap-2">
          {ACTIVITY_LEVELS.map((a) => (
            <OptionCard
              key={a}
              selected={form.activity_level === a}
              onClick={() => set({ activity_level: a })}
              icon={activityIcons[a]}
              title={t(`activities.${a}.title`)}
              description={t(`activities.${a}.desc`)}
              className="py-3"
            />
          ))}
        </div>
        {errors.activity_level && <p className="text-xs text-danger">{errors.activity_level}</p>}
      </div>

      <div className="grid gap-6 sm:grid-cols-2">
        <div className="space-y-2">
          <span className="text-sm font-medium">{t("trainingDays")}</span>
          <Segmented options={[0, 1, 2, 3, 4, 5, 6, 7] as const} value={form.training_days_per_week} onChange={(v) => set({ training_days_per_week: v })} />
          {errors.training_days_per_week && <p className="text-xs text-danger">{errors.training_days_per_week}</p>}
        </div>
        <div className="space-y-2">
          <span className="text-sm font-medium">{t("trainingLocation")}</span>
          <div className="grid grid-cols-2 gap-2">
            <OptionCard selected={form.training_location === "gym"} onClick={() => set({ training_location: "gym" })} icon={Dumbbell} title={t("gym")} className="p-3" />
            <OptionCard selected={form.training_location === "home"} onClick={() => set({ training_location: "home" })} icon={Home} title={t("home")} className="p-3" />
          </div>
          {errors.training_location && <p className="text-xs text-danger">{errors.training_location}</p>}
        </div>
      </div>

      {form.goal && form.goal !== "maintain" && (
        <Field label={t("targetWeight")} optional={tc("optional")} error={errors.target_weight_kg} className="sm:max-w-xs">
          <NumberInput value={form.target_weight_kg} onChange={(v) => set({ target_weight_kg: v })} unit={tc("units.kg")} min={35} max={250} />
        </Field>
      )}
    </div>
  );
}

/* ───────────── 3. Body / InBody ───────────── */
const bodyFields: { key: keyof BodyForm; unit?: "kg" | "percent" | "kcal" | "liters"; step?: string }[] = [
  { key: "skeletal_muscle_mass_kg", unit: "kg" },
  { key: "body_fat_mass_kg", unit: "kg" },
  { key: "body_fat_percent", unit: "percent" },
  { key: "visceral_fat_level", step: "1" },
  { key: "bmr_kcal", unit: "kcal", step: "1" },
  { key: "total_body_water_l", unit: "liters" },
  { key: "inbody_score", step: "1" },
];

export function BodyStep({ form, set, errors }: StepProps) {
  const t = useTranslations("onboarding.body");
  const tc = useTranslations("onboarding");
  const [full, setFull] = useState(() => bodyFields.some((f) => form.body[f.key] !== null));

  const setBody = (patch: Partial<BodyForm>) => set({ body: { ...form.body, ...patch }, bodyDirty: true });
  // Fields filled from a photo are highlighted until the member edits them, so each number gets checked.
  const [fromPhoto, setFromPhoto] = useState<Set<string>>(new Set());
  const mark = (key: string) => (fromPhoto.has(key) ? "[&_input]:border-accent [&_input]:bg-accent/5" : undefined);
  const edited = (key: string) => fromPhoto.has(key) && setFromPhoto((s) => new Set([...s].filter((k) => k !== key)));

  function fillFromPhoto(values: PhotoValues) {
    setBody(values as Partial<BodyForm>);
    setFromPhoto(new Set(Object.keys(values)));
    if (bodyFields.some((f) => values[f.key] !== undefined)) setFull(true);
  }

  return (
    <div className="space-y-6">
      <InbodyPhoto onRead={fillFromPhoto} />
      <AnimatePresence>
        {fromPhoto.size > 0 && (
          <motion.p
            initial={{ opacity: 0, height: 0 }}
            animate={{ opacity: 1, height: "auto" }}
            exit={{ opacity: 0, height: 0 }}
            className="rounded-xl border border-accent/40 bg-accent/10 p-3 text-sm text-subtle"
          >
            {t("photoCheck", { count: fromPhoto.size })}
          </motion.p>
        )}
      </AnimatePresence>

      <div className="grid gap-4 sm:grid-cols-2">
        <Field label={t("weight")} error={errors.weight_kg} className={mark("weight_kg")}>
          <NumberInput value={form.body.weight_kg} onChange={(v) => (edited("weight_kg"), setBody({ weight_kg: v }))} unit={tc("units.kg")} min={30} max={300} placeholder="80" />
        </Field>
        <Field label={t("measuredOn")} error={errors.measured_on} className={mark("measured_on")}>
          <input
            type="date"
            dir="ltr"
            max={new Date().toISOString().slice(0, 10)}
            value={form.body.measured_on}
            onChange={(e) => (edited("measured_on"), setBody({ measured_on: e.target.value }))}
            className={cn(inputClass, "[color-scheme:dark]")}
          />
        </Field>
      </div>

      <div className="flex items-center justify-between gap-4 rounded-xl border border-border/60 bg-bg/40 p-4">
        <div>
          <p className="font-medium">{t("haveInbody")}</p>
          <p className="text-xs text-muted">{t("haveInbodyHint")}</p>
        </div>
        <button
          type="button"
          role="switch"
          aria-checked={full}
          onClick={() => setFull(!full)}
          className={cn("relative h-7 w-12 shrink-0 rounded-full transition", full ? "bg-primary" : "bg-border")}
        >
          <motion.span layout className={cn("absolute top-1 size-5 rounded-full bg-white", full ? "end-1" : "start-1")} />
        </button>
      </div>

      <AnimatePresence initial={false}>
        {full && (
          <motion.div initial={{ height: 0, opacity: 0 }} animate={{ height: "auto", opacity: 1 }} exit={{ height: 0, opacity: 0 }} className="overflow-hidden">
            <div className="grid gap-4 pt-1 sm:grid-cols-2">
              {bodyFields.map((f) => (
                <Field key={f.key} label={t(`fields.${f.key}`)} error={errors[f.key]} className={mark(f.key)}>
                  <NumberInput
                    value={form.body[f.key] as number | null}
                    onChange={(v) => (edited(f.key), setBody({ [f.key]: v } as Partial<BodyForm>))}
                    unit={f.unit ? tc(`units.${f.unit}`) : undefined}
                    step={f.step}
                  />
                </Field>
              ))}
            </div>
          </motion.div>
        )}
      </AnimatePresence>
    </div>
  );
}

/* ───────────── 4. Health screening ───────────── */
export function HealthStep({ form, set, errors }: StepProps) {
  const t = useTranslations("onboarding.health");
  const tc = useTranslations("onboarding");
  const h = form.health;
  const setHealth = (patch: Partial<typeof h>) => set({ health: { ...h, ...patch } });
  const caution = healthNeedsCaution(h);

  return (
    <div className="space-y-6">
      <div className="space-y-2">
        <span className="text-sm font-medium">{t("conditions")}</span>
        <div className="grid gap-2 sm:grid-cols-2">
          {HEALTH_FLAGS.filter((f) => f !== "pregnant_or_breastfeeding" || form.sex !== "male").map((flag) => (
            <label
              key={flag}
              className={cn(
                "flex cursor-pointer items-center gap-3 rounded-xl border p-3.5 text-sm transition",
                h[flag] ? "border-warning/60 bg-warning/10" : "border-border bg-bg/60 hover:border-warning/40",
              )}
            >
              <input type="checkbox" checked={h[flag]} onChange={(e) => setHealth({ [flag]: e.target.checked })} className="size-4 accent-warning" />
              {t(`flags.${flag}`)}
            </label>
          ))}
        </div>
        <p className="text-xs text-muted">{t("noneHint")}</p>
      </div>

      <div className="grid gap-4 sm:grid-cols-2">
        <Field label={t("medications")} optional={tc("optional")}>
          <textarea rows={2} value={h.medications} onChange={(e) => setHealth({ medications: e.target.value })} placeholder={t("medicationsPh")} className={inputClass} />
        </Field>
        <Field label={t("otherAllergies")} optional={tc("optional")}>
          <textarea rows={2} value={h.other_allergies} onChange={(e) => setHealth({ other_allergies: e.target.value })} placeholder={t("otherAllergiesPh")} className={inputClass} />
        </Field>
      </div>
      <Field label={t("notes")} optional={tc("optional")}>
        <textarea rows={2} value={h.notes} onChange={(e) => setHealth({ notes: e.target.value })} placeholder={t("notesPh")} className={inputClass} />
      </Field>

      <AnimatePresence>
        {caution && (
          <motion.div
            initial={{ opacity: 0, y: 10 }}
            animate={{ opacity: 1, y: 0 }}
            exit={{ opacity: 0, y: 10 }}
            className="space-y-3 rounded-xl border border-warning/40 bg-warning/10 p-4"
          >
            <p className="flex items-center gap-2 font-semibold text-warning">
              <AlertTriangle className="size-5" /> {t("cautionTitle")}
            </p>
            <p className="text-sm leading-relaxed text-subtle">{t("cautionBody")}</p>
            <label className="flex cursor-pointer gap-3 text-sm">
              <input
                type="checkbox"
                checked={h.consult_acknowledged}
                onChange={(e) => setHealth({ consult_acknowledged: e.target.checked })}
                className="mt-0.5 size-4 accent-warning"
              />
              <span className="font-medium">{t("acknowledge")}</span>
            </label>
            {errors.consult_acknowledged && <p className="text-xs text-danger">{errors.consult_acknowledged}</p>}
          </motion.div>
        )}
      </AnimatePresence>
    </div>
  );
}

/* ───────────── 5. Foods ───────────── */
const modeStyle: Record<PreferenceType, { icon: typeof ThumbsUp; chip: string; button: string }> = {
  like: { icon: ThumbsUp, chip: "border-success/60 bg-success/15 text-success", button: "bg-success text-on-primary" },
  dislike: { icon: ThumbsDown, chip: "border-muted/60 bg-muted/15 text-muted line-through", button: "bg-muted text-bg" },
  allergy: { icon: Ban, chip: "border-danger/60 bg-danger/15 text-danger", button: "bg-danger text-on-primary" },
};

export function FoodsStep({ form, set }: StepProps) {
  const t = useTranslations("onboarding.foods");
  const locale = useLocale();
  const { data, isLoading } = useFoods();
  const [mode, setMode] = useState<PreferenceType>("like");
  const [category, setCategory] = useState<string>("all");
  const [query, setQuery] = useState("");

  const stateOf = useMemo(() => {
    const map = new Map<number, PreferenceType>();
    for (const type of PREFERENCE_TYPES) for (const id of form.prefs[type]) map.set(id, type);
    return map;
  }, [form.prefs]);

  const foods = useMemo(() => {
    const q = query.trim().toLocaleLowerCase(locale);
    return (data?.foods ?? []).filter((f) => (category === "all" || f.category === category) && (!q || f.name.toLocaleLowerCase(locale).includes(q)));
  }, [data, category, query, locale]);

  function toggle(id: number) {
    const current = stateOf.get(id);
    const prefs = {
      like: form.prefs.like.filter((x) => x !== id),
      dislike: form.prefs.dislike.filter((x) => x !== id),
      allergy: form.prefs.allergy.filter((x) => x !== id),
    };
    if (current !== mode) prefs[mode] = [...prefs[mode], id];
    set({ prefs });
  }

  return (
    <div className="space-y-5">
      <div className="space-y-2">
        <span className="text-sm font-medium">{t("mode")}</span>
        <div className="grid grid-cols-3 gap-2">
          {PREFERENCE_TYPES.map((p) => {
            const Icon = modeStyle[p].icon;
            return (
              <button
                key={p}
                type="button"
                onClick={() => setMode(p)}
                aria-pressed={mode === p}
                className={cn(
                  "flex items-center justify-center gap-2 rounded-xl border py-2.5 text-sm font-semibold transition",
                  mode === p ? cn("border-transparent", modeStyle[p].button) : "border-border bg-bg/60 text-subtle hover:border-primary/50",
                )}
              >
                <Icon className="size-4" /> {t(p)}
                <span className="rounded-full bg-black/20 px-1.5 text-xs">{form.prefs[p].length}</span>
              </button>
            );
          })}
        </div>
      </div>

      <div className="relative">
        <Search className="pointer-events-none absolute start-4 top-1/2 size-4 -translate-y-1/2 text-muted" />
        <input value={query} onChange={(e) => setQuery(e.target.value)} placeholder={t("search")} className={cn(inputClass, "ps-11")} />
      </div>

      <div className="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1">
        {["all", ...(data?.categories ?? [])].map((c) => (
          <button
            key={c}
            type="button"
            onClick={() => setCategory(c)}
            className={cn(
              "shrink-0 rounded-full border px-3.5 py-1.5 text-xs font-medium transition",
              category === c ? "border-primary bg-primary/15 text-primary-light" : "border-border text-muted hover:text-fg",
            )}
          >
            {t(`categories.${c}`)}
          </button>
        ))}
      </div>

      <motion.div layout className="flex min-h-40 flex-wrap content-start gap-2">
        {isLoading && <p className="text-sm text-muted">{t("loading")}</p>}
        {foods.map((f) => {
          const s = stateOf.get(f.id);
          const Icon = s ? modeStyle[s].icon : null;
          return (
            <motion.button
              layout
              key={f.id}
              type="button"
              onClick={() => toggle(f.id)}
              whileTap={{ scale: 0.92 }}
              className={cn(
                "flex items-center gap-1.5 rounded-full border px-3.5 py-2 text-sm transition",
                s ? modeStyle[s].chip : "border-border bg-bg/60 text-subtle hover:border-primary/50",
              )}
            >
              {Icon && <Icon className="size-3.5" />}
              {f.name}
            </motion.button>
          );
        })}
        {!isLoading && foods.length === 0 && <p className="text-sm text-muted">{t("empty")}</p>}
      </motion.div>
      <p className="text-xs text-muted">{t("hint")}</p>
    </div>
  );
}

/* ───────────── 6. Budget & meals ───────────── */
const BUDGET_MIN = 1500;
const BUDGET_MAX = 20000;

export function BudgetStep({ form, set, errors }: StepProps) {
  const t = useTranslations("onboarding.budget");
  const locale = useLocale();
  const budget = form.monthly_food_budget_egp ?? 4000;
  const fmt = (n: number) => formatNumber(n, locale);
  const tier = budget < 3500 ? "low" : budget < 8000 ? "medium" : "high";
  const pct = ((Math.min(Math.max(budget, BUDGET_MIN), BUDGET_MAX) - BUDGET_MIN) / (BUDGET_MAX - BUDGET_MIN)) * 100;

  return (
    <div className="space-y-8">
      <div className="space-y-5 rounded-2xl border border-border/60 bg-bg/40 p-6 text-center">
        <span className="text-sm text-muted">{t("monthly")}</span>
        <motion.p key={budget} initial={{ scale: 0.95, opacity: 0.6 }} animate={{ scale: 1, opacity: 1 }} className="text-5xl font-extrabold">
          <span className="text-gradient">{fmt(budget)}</span> <span className="text-lg font-semibold text-muted">{t("currency")}</span>
        </motion.p>
        <p className="text-sm text-subtle">{t("perDay", { amount: fmt(budget / 30) })}</p>

        <input
          type="range"
          dir="ltr"
          min={BUDGET_MIN}
          max={BUDGET_MAX}
          step={250}
          value={Math.min(Math.max(budget, BUDGET_MIN), BUDGET_MAX)}
          onChange={(e) => set({ monthly_food_budget_egp: Number(e.target.value) })}
          className="w-full accent-primary"
          style={{ background: `linear-gradient(to right, var(--color-primary) ${pct}%, var(--color-border) ${pct}%)` }}
          aria-label={t("monthly")}
        />
        <div className="flex justify-between text-xs text-muted" dir="ltr">
          <span>{fmt(BUDGET_MIN)}</span>
          <span>{fmt(BUDGET_MAX)}+</span>
        </div>

        <div className="mx-auto max-w-xs">
          <NumberInput value={form.monthly_food_budget_egp} onChange={(v) => set({ monthly_food_budget_egp: v })} unit={t("currency")} step="50" min={500} />
        </div>
        {errors.monthly_food_budget_egp && <p className="text-xs text-danger">{errors.monthly_food_budget_egp}</p>}

        <p className="rounded-lg bg-card/60 px-4 py-3 text-sm text-subtle">{t(`tiers.${tier}`)}</p>
      </div>

      <div className="space-y-2">
        <span className="text-sm font-medium">{t("meals")}</span>
        <Segmented options={[2, 3, 4, 5, 6] as const} value={form.meals_per_day} onChange={(v) => set({ meals_per_day: v })} />
        <p className="text-xs text-muted">{t("mealsHint")}</p>
      </div>
    </div>
  );
}

/* ───────────── 7. Review ───────────── */
export function ReviewStep({ form, goTo }: StepProps & { goTo: (step: number) => void }) {
  const t = useTranslations("onboarding");
  const locale = useLocale();
  const { data } = useFoods();
  const nameOf = (id: number) => data?.foods.find((f) => f.id === id)?.name;
  const flags = HEALTH_FLAGS.filter((f) => form.health[f]);
  const sep = locale === "ar" ? "، " : ", ";
  const num = (n: number | null | undefined) => (n == null ? "—" : formatNumber(n, locale, 1));

  const sections: { step: number; title: string; icon: typeof Heart; rows: [string, string][] }[] = [
    {
      step: 0,
      title: t("steps.basics"),
      icon: Heart,
      rows: [
        [t("basics.name"), form.name],
        [t("basics.sex"), form.sex ? t(`basics.${form.sex}`) : "—"],
        [t("basics.birthdate"), form.birthdate ?? "—"],
        [t("basics.height"), `${num(form.height_cm)} ${t("units.cm")}`],
      ],
    },
    {
      step: 1,
      title: t("steps.goal"),
      icon: Flame,
      rows: [
        [t("goal.goal"), form.goal ? t(`goal.goals.${form.goal}.title`) : "—"],
        [t("goal.activity"), form.activity_level ? t(`goal.activities.${form.activity_level}.title`) : "—"],
        [t("goal.trainingDays"), num(form.training_days_per_week)],
        [t("goal.trainingLocation"), form.training_location ? t(`goal.${form.training_location}`) : "—"],
      ],
    },
    {
      step: 2,
      title: t("steps.body"),
      icon: Scale,
      rows: [
        [t("body.weight"), `${num(form.body.weight_kg)} ${t("units.kg")}`],
        [t("body.fields.body_fat_percent"), form.body.body_fat_percent == null ? "—" : `${num(form.body.body_fat_percent)}%`],
        [t("body.fields.skeletal_muscle_mass_kg"), form.body.skeletal_muscle_mass_kg == null ? "—" : `${num(form.body.skeletal_muscle_mass_kg)} ${t("units.kg")}`],
      ],
    },
    {
      step: 3,
      title: t("steps.health"),
      icon: AlertTriangle,
      rows: [[t("health.conditions"), flags.length ? flags.map((f) => t(`health.flags.${f}`)).join(sep) : t("review.none")]],
    },
    {
      step: 4,
      title: t("steps.foods"),
      icon: ThumbsUp,
      rows: PREFERENCE_TYPES.map((p) => [
        t(`foods.${p}`),
        form.prefs[p].length ? form.prefs[p].map(nameOf).filter(Boolean).slice(0, 8).join(sep) + (form.prefs[p].length > 8 ? "…" : "") : "—",
      ]),
    },
    {
      step: 5,
      title: t("steps.budget"),
      icon: Sparkles,
      rows: [
        [t("budget.monthly"), `${num(form.monthly_food_budget_egp)} ${t("budget.currency")}`],
        [t("budget.meals"), num(form.meals_per_day)],
      ],
    },
  ];

  return (
    <div className="grid gap-3 sm:grid-cols-2">
      {sections.map(({ step, title, icon: Icon, rows }, i) => (
        <motion.section
          key={step}
          initial={{ opacity: 0, y: 12 }}
          animate={{ opacity: 1, y: 0 }}
          transition={{ delay: i * 0.05 }}
          className="rounded-xl border border-border/60 bg-bg/40 p-4"
        >
          <header className="mb-3 flex items-center justify-between">
            <h3 className="flex items-center gap-2 font-semibold">
              <Icon className="size-4 text-primary-light" /> {title}
            </h3>
            <button type="button" onClick={() => goTo(step)} className="flex items-center gap-1 text-xs text-muted hover:text-primary-light">
              <Pencil className="size-3" /> {t("review.edit")}
            </button>
          </header>
          <dl className="space-y-1.5 text-sm">
            {rows.map(([k, v]) => (
              <div key={k} className="flex justify-between gap-3">
                <dt className="text-muted">{k}</dt>
                <dd className="text-end font-medium text-subtle">{v}</dd>
              </div>
            ))}
          </dl>
        </motion.section>
      ))}
    </div>
  );
}
