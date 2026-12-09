"use client";

import { useEffect, useMemo, useRef, useState } from "react";
import { motion } from "framer-motion";
import { useLocale, useTranslations } from "next-intl";
import { CartesianGrid, Line, LineChart, ResponsiveContainer, Tooltip, XAxis, YAxis } from "recharts";
import {
  ArrowLeft, Camera, Check, CheckCircle2, ClipboardCheck, Dumbbell, Loader2, Lock, Pencil, Plus, RefreshCw, Save, ScanLine, Sparkles, Trash2, Utensils, X,
} from "lucide-react";
import { ApiError } from "@/lib/api";
import { formatDate, formatEgp, formatNumber } from "@/lib/format";
import type { MealPlan } from "@/lib/plan";
import { GOALS, useFoods } from "@/lib/profile";
import type { WorkoutPlan } from "@/lib/workouts";
import {
  useAddItem, useConfirmMealPlan, useConfirmWorkout, useDeleteExercise, useDeleteItem, useEditExercise, useEditItem, useExerciseCatalog, usePlayer,
  usePlayerMealPlan, usePlayerTargets, usePlayerWorkout, useReadScanPhoto, useRenameMeal, useSaveMainData, useSaveScan, useSuggestMealPlan,
  useSuggestWorkout, useSwapPlayerMeal, type NewScan, type PlayerDetail,
} from "@/lib/team";
import { Link } from "@/i18n/navigation";
import { cn } from "@/lib/utils";
import { ExerciseFigure } from "@/components/workouts/exercise-figure";
import { Delta, errorText } from "./team-page";

const input = "w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm outline-none transition focus:border-primary";
const TABS = ["overview", "data", "nutrition", "training"] as const;
type Tab = (typeof TABS)[number];

// ---------- Overview ----------

const METRICS = [
  { key: "weight_kg", color: "var(--color-primary-light)", unit: "kg" },
  { key: "muscle_kg", color: "var(--color-secondary)", unit: "kg" },
  { key: "fat_percent", color: "var(--color-accent)", unit: "%" },
] as const;

function Overview({ player }: { player: PlayerDetail }) {
  const t = useTranslations("team");
  const locale = useLocale();
  const [metric, setMetric] = useState<(typeof METRICS)[number]["key"]>("weight_kg");
  const m = METRICS.find((x) => x.key === metric)!;
  const series = player.progress.filter((p) => p[metric] !== null).map((p) => ({ date: formatDate(p.date, locale, "short"), value: p[metric] as number }));
  const latest = player.progress[player.progress.length - 1];

  if (!player.progress.length) {
    return <p className="glass rounded-2xl p-8 text-center text-sm text-muted">{t("player.noScans")}</p>;
  }

  return (
    <div className="space-y-4">
      <div className="grid gap-3 sm:grid-cols-4">
        {[
          { label: t("metrics.weight"), value: latest.weight_kg, unit: "kg", change: player.change?.weight_kg, good: player.profile.profile?.goal === "build_muscle" ? "up" : "down" },
          { label: t("metrics.muscle"), value: latest.muscle_kg, unit: "kg", change: player.change?.muscle_kg, good: "up" },
          { label: t("metrics.fat"), value: latest.fat_percent, unit: "%", change: player.change?.fat_percent, good: "down" },
          { label: t("metrics.visceral"), value: latest.visceral, unit: "", change: null, good: "down" },
        ].map((c) => (
          <div key={c.label} className="glass rounded-2xl p-4">
            <p className="text-xs text-muted">{c.label}</p>
            <p className="mt-1 text-2xl font-bold">{c.value !== null ? `${formatNumber(c.value, locale, 1)}${c.unit === "%" ? "%" : ""}` : "—"}</p>
            <Delta value={c.change} unit={c.unit} goodWhen={c.good as "up" | "down"} />
          </div>
        ))}
      </div>
      {player.change?.since && <p className="text-xs text-muted">{t("player.since", { date: formatDate(player.change.since, locale, "medium") })}</p>}

      <div className="glass rounded-2xl p-4">
        <div className="mb-3 flex flex-wrap gap-2">
          {METRICS.map((x) => (
            <button key={x.key} onClick={() => setMetric(x.key)} className={cn("rounded-full px-3 py-1 text-xs", metric === x.key ? "bg-primary text-on-primary" : "border border-border text-muted")}>
              {t(`metrics.${x.key === "weight_kg" ? "weight" : x.key === "muscle_kg" ? "muscle" : "fat"}`)}
            </button>
          ))}
        </div>
        {series.length < 2 ? (
          <p className="py-10 text-center text-sm text-muted">{t("player.needTwo")}</p>
        ) : (
          <div dir="ltr" className="h-64">
            <ResponsiveContainer width="100%" height="100%">
              <LineChart data={series} margin={{ top: 8, right: 12, bottom: 0, left: -12 }}>
                <CartesianGrid stroke="var(--color-border)" strokeDasharray="3 3" opacity={0.5} />
                <XAxis dataKey="date" tick={{ fill: "var(--color-muted)", fontSize: 11 }} tickLine={false} axisLine={false} />
                <YAxis domain={["auto", "auto"]} tick={{ fill: "var(--color-muted)", fontSize: 11 }} tickLine={false} axisLine={false} width={44} />
                <Tooltip
                  contentStyle={{ background: "var(--color-surface)", border: "1px solid var(--color-border)", borderRadius: 12, fontSize: 12 }}
                  formatter={(v) => [`${formatNumber(Number(v), locale, 1)} ${m.unit}`, ""]}
                />
                <Line type="monotone" dataKey="value" stroke={m.color} strokeWidth={2.5} dot={{ r: 3, fill: m.color }} activeDot={{ r: 5 }} />
              </LineChart>
            </ResponsiveContainer>
          </div>
        )}
      </div>
    </div>
  );
}

// ---------- Data: main data + InBody ----------

function MainData({ player }: { player: PlayerDetail }) {
  const t = useTranslations("team");
  const save = useSaveMainData(player.id);
  const p = player.profile.profile;
  const [form, setForm] = useState({ name: player.name, goal: p?.goal ?? "maintain", height_cm: String(p?.height_cm ?? ""), training_location: p?.training_location ?? "home" });
  const [saved, setSaved] = useState(false);

  async function submit(e: React.FormEvent) {
    e.preventDefault();
    await save.mutateAsync({ name: form.name, goal: form.goal, height_cm: Number(form.height_cm), training_location: form.training_location });
    setSaved(true);
    setTimeout(() => setSaved(false), 2000);
  }

  return (
    <form onSubmit={submit} className="glass grid gap-3 rounded-2xl p-5 sm:grid-cols-4">
      <h3 className="font-bold sm:col-span-4">{t("player.mainData")}</h3>
      <label className="sm:col-span-2">
        <span className="mb-1 block text-xs text-muted">{t("form.name")}</span>
        <input className={input} value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} required minLength={2} />
      </label>
      <label>
        <span className="mb-1 block text-xs text-muted">{t("form.goal")}</span>
        <select className={input} value={form.goal} onChange={(e) => setForm({ ...form, goal: e.target.value as typeof form.goal })}>
          {GOALS.map((g) => <option key={g} value={g}>{t(`goals.${g}`)}</option>)}
        </select>
      </label>
      <label>
        <span className="mb-1 block text-xs text-muted">{t("form.height")}</span>
        <input className={input} type="number" min={90} max={230} value={form.height_cm} onChange={(e) => setForm({ ...form, height_cm: e.target.value })} required />
      </label>
      <label className="sm:col-span-2">
        <span className="mb-1 block text-xs text-muted">{t("form.trains")}</span>
        <select className={input} value={form.training_location} onChange={(e) => setForm({ ...form, training_location: e.target.value as typeof form.training_location })}>
          <option value="home">{t("form.home")}</option>
          <option value="gym">{t("form.gym")}</option>
        </select>
      </label>
      <div className="flex items-end justify-end gap-3 sm:col-span-2">
        {save.error && <p className="text-sm text-danger">{errorText(save.error, t("errors.generic"))}</p>}
        <button disabled={save.isPending} className="inline-flex items-center gap-2 rounded-xl bg-primary px-4 py-2 text-sm font-semibold text-on-primary disabled:opacity-60">
          {save.isPending ? <Loader2 className="size-4 animate-spin" /> : saved ? <Check className="size-4" /> : <Save className="size-4" />} {saved ? t("saved") : t("save")}
        </button>
      </div>
    </form>
  );
}

const SCAN_FIELDS = [
  { key: "weight_kg", required: true, step: "0.1" },
  { key: "skeletal_muscle_mass_kg", step: "0.1" },
  { key: "body_fat_mass_kg", step: "0.1" },
  { key: "body_fat_percent", step: "0.1" },
  { key: "visceral_fat_level", step: "1" },
] as const;

function NewInbody({ player, onSaved }: { player: PlayerDetail; onSaved?: () => void }) {
  const t = useTranslations("team");
  const locale = useLocale();
  const save = useSaveScan(player.id);
  const read = useReadScanPhoto(player.id);
  const file = useRef<HTMLInputElement>(null);
  const today = new Date().toISOString().slice(0, 10);
  const empty = { measured_on: today, weight_kg: "", skeletal_muscle_mass_kg: "", body_fat_mass_kg: "", body_fat_percent: "", visceral_fat_level: "" };
  const [form, setForm] = useState<Record<string, string>>(empty);
  const [fromPhoto, setFromPhoto] = useState(false);
  const used = player.usage.inbody;
  const full = used.limit !== null && used.used >= used.limit;

  async function onPhoto(f: File | undefined) {
    if (!f) return;
    const values = await read.mutateAsync(f);
    setForm((cur) => ({ ...cur, ...Object.fromEntries(Object.entries(values).filter(([, v]) => v !== null && v !== undefined).map(([k, v]) => [k, String(v)])) }));
    setFromPhoto(true);
  }

  async function submit(e: React.FormEvent) {
    e.preventDefault();
    const num = (k: string) => (form[k] === "" ? null : Number(form[k]));
    const body: NewScan = {
      measured_on: form.measured_on,
      weight_kg: Number(form.weight_kg),
      skeletal_muscle_mass_kg: num("skeletal_muscle_mass_kg"),
      body_fat_mass_kg: num("body_fat_mass_kg"),
      body_fat_percent: num("body_fat_percent"),
      visceral_fat_level: num("visceral_fat_level"),
      from_photo: fromPhoto,
    };
    await save.mutateAsync(body);
    setForm(empty);
    setFromPhoto(false);
    onSaved?.();
  }

  return (
    <form onSubmit={submit} className="glass space-y-3 rounded-2xl p-5">
      <div className="flex flex-wrap items-center justify-between gap-2">
        <h3 className="flex items-center gap-2 font-bold"><ScanLine className="size-5 text-primary-light" /> {t("player.newInbody")}</h3>
        <span className={cn("text-xs", full ? "text-warning" : "text-muted")}>
          {t("player.inbodyLeft", { used: formatNumber(used.used, locale), limit: used.limit === null ? "∞" : formatNumber(used.limit, locale) })}
        </span>
      </div>
      <input ref={file} type="file" accept="image/*" capture="environment" hidden onChange={(e) => onPhoto(e.target.files?.[0])} />
      <button
        type="button"
        disabled={read.isPending || full}
        onClick={() => file.current?.click()}
        className="flex w-full items-center justify-center gap-2 rounded-xl border border-dashed border-primary/50 py-3 text-sm text-primary-light hover:bg-primary/10 disabled:opacity-50"
      >
        {read.isPending ? <Loader2 className="size-4 animate-spin" /> : <Camera className="size-4" />} {read.isPending ? t("player.reading") : t("player.readPhoto")}
      </button>
      {read.error && <p className="text-sm text-danger">{errorText(read.error, t("errors.generic"))}</p>}
      {fromPhoto && <p className="text-xs text-primary-light">{t("player.checkValues")}</p>}
      <div className="grid gap-3 sm:grid-cols-3">
        <label>
          <span className="mb-1 block text-xs text-muted">{t("scan.measured_on")}</span>
          <input className={input} type="date" max={today} value={form.measured_on} onChange={(e) => setForm({ ...form, measured_on: e.target.value })} required />
        </label>
        {SCAN_FIELDS.map((f) => (
          <label key={f.key}>
            <span className="mb-1 block text-xs text-muted">{t(`scan.${f.key}`)}</span>
            <input className={input} type="number" inputMode="decimal" step={f.step} value={form[f.key]} onChange={(e) => setForm({ ...form, [f.key]: e.target.value })} required={"required" in f} />
          </label>
        ))}
      </div>
      {save.error && <p className="text-sm text-danger">{errorText(save.error, t("errors.generic"))}</p>}
      <div className="flex justify-end">
        <button disabled={save.isPending || full} className="inline-flex items-center gap-2 rounded-xl bg-primary px-4 py-2 text-sm font-semibold text-on-primary disabled:opacity-60">
          {save.isPending ? <Loader2 className="size-4 animate-spin" /> : <Save className="size-4" />} {t("player.saveScan")}
        </button>
      </div>
    </form>
  );
}

function DataTab({ player }: { player: PlayerDetail }) {
  const t = useTranslations("team");
  const locale = useLocale();
  return (
    <div className="space-y-4">
      <MainData player={player} />
      <NewInbody player={player} />
      {player.progress.length > 0 && (
        <div className="glass overflow-x-auto rounded-2xl">
          <table className="w-full text-sm">
            <thead className="text-xs text-muted">
              <tr className="border-b border-border/60">
                <th className="px-4 py-3 text-start font-medium">{t("scan.measured_on")}</th>
                <th className="px-3 py-3 font-medium">{t("metrics.weight")}</th>
                <th className="px-3 py-3 font-medium">{t("metrics.muscle")}</th>
                <th className="px-3 py-3 font-medium">{t("metrics.fat")}</th>
                <th className="px-3 py-3 font-medium">{t("metrics.visceral")}</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-border/40 text-center">
              {[...player.progress].reverse().map((s) => (
                <tr key={s.id}>
                  <td className="px-4 py-2.5 text-start">
                    {formatDate(s.date, locale, "medium")}
                    {s.source === "photo" && <Camera className="ms-1.5 inline size-3.5 text-muted" />}
                  </td>
                  <td>{formatNumber(s.weight_kg, locale, 1)}</td>
                  <td>{s.muscle_kg !== null ? formatNumber(s.muscle_kg, locale, 1) : "—"}</td>
                  <td>{s.fat_percent !== null ? `${formatNumber(s.fat_percent, locale, 1)}%` : "—"}</td>
                  <td>{s.visceral ?? "—"}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </div>
  );
}

// ---------- Suggestion status shared by nutrition and training ----------

function SuggestionBar({
  plan, quota, onSuggest, suggesting, onConfirm, confirming, error, kind,
}: {
  plan: MealPlan | WorkoutPlan | null | undefined;
  quota: { used: number; limit: number | null };
  onSuggest: () => void;
  suggesting: boolean;
  onConfirm: () => void;
  confirming: boolean;
  error: unknown;
  kind: "meal" | "workout";
}) {
  const t = useTranslations("team");
  const locale = useLocale();
  const working = plan?.status === "queued" || plan?.status === "generating";
  const full = quota.limit !== null && quota.used >= quota.limit;

  return (
    <div className="glass flex flex-wrap items-center gap-4 rounded-2xl p-4">
      <div className="flex-1">
        {working ? (
          <p className="flex items-center gap-2 font-semibold"><Loader2 className="size-4 animate-spin text-primary-light" /> {t(`${kind}.working`)}</p>
        ) : plan?.status === "failed" ? (
          <p className="font-semibold text-danger">{t(`${kind}.failed`)}</p>
        ) : plan?.awaiting_confirmation ? (
          <p className="flex items-center gap-2 font-semibold text-primary-light"><Sparkles className="size-4" /> {t(`${kind}.awaiting`)}</p>
        ) : plan?.confirmed_at ? (
          <p className="flex items-center gap-2 font-semibold"><CheckCircle2 className="size-4 text-primary" /> {t(`${kind}.confirmed`, { date: formatDate(plan.confirmed_at, locale, "medium") })}</p>
        ) : (
          <p className="font-semibold">{t(`${kind}.none`)}</p>
        )}
        <p className="text-xs text-muted">
          {t("player.quota", { used: formatNumber(quota.used, locale), limit: quota.limit === null ? "∞" : formatNumber(quota.limit, locale) })}
        </p>
        {!!error && <p className="mt-1 text-sm text-danger">{errorText(error, t("errors.generic"))}</p>}
      </div>
      <div className="flex gap-2">
        <button
          onClick={onSuggest}
          disabled={suggesting || working || full}
          className="inline-flex items-center gap-2 rounded-xl border border-border px-4 py-2 text-sm font-semibold hover:border-primary/60 disabled:opacity-50"
        >
          {suggesting ? <Loader2 className="size-4 animate-spin" /> : plan ? <RefreshCw className="size-4" /> : <Sparkles className="size-4" />}
          {plan ? t("player.newSuggestion") : t("player.suggest")}
        </button>
        {plan?.status === "ready" && plan.awaiting_confirmation && (
          <button onClick={onConfirm} disabled={confirming} className="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-primary to-secondary px-4 py-2 text-sm font-semibold text-on-primary disabled:opacity-60">
            {confirming ? <Loader2 className="size-4 animate-spin" /> : <ClipboardCheck className="size-4" />} {t("player.confirm")}
          </button>
        )}
      </div>
    </div>
  );
}

// ---------- Nutrition ----------

function MealEditor({ player, plan }: { player: PlayerDetail; plan: MealPlan }) {
  const t = useTranslations("team");
  const locale = useLocale();
  const [day, setDay] = useState(0);
  const [editing, setEditing] = useState<number | null>(null);
  const [renaming, setRenaming] = useState<{ id: number; name: string } | null>(null);
  const [adding, setAdding] = useState<{ mealId: number; food: string; grams: string } | null>(null);
  const editItem = useEditItem(player.id, plan.id);
  const delItem = useDeleteItem(player.id, plan.id);
  const addItem = useAddItem(player.id, plan.id);
  const rename = useRenameMeal(player.id, plan.id);
  const swap = useSwapPlayerMeal(player.id, plan.id);
  const foods = useFoods();
  const d = plan.days?.[day];
  const error = editItem.error ?? delItem.error ?? addItem.error ?? rename.error ?? swap.error;

  return (
    <div className="space-y-4">
      <div className="grid gap-3 sm:grid-cols-4">
        {[
          { label: t("targets.kcal"), value: formatNumber(plan.targets.calories, locale) },
          { label: t("targets.protein"), value: `${formatNumber(plan.targets.protein_g, locale)} g` },
          { label: t("targets.carbs"), value: `${formatNumber(plan.targets.carbs_g, locale)} g` },
          { label: t("targets.weekly"), value: plan.est_weekly_cost_egp !== null ? formatEgp(plan.est_weekly_cost_egp, locale) : "—" },
        ].map((c) => (
          <div key={c.label} className="glass rounded-2xl p-3 text-center">
            <p className="text-xs text-muted">{c.label}</p>
            <p className="font-bold">{c.value}</p>
          </div>
        ))}
      </div>
      {plan.targets.notes.includes("youth_no_deficit") && <p className="rounded-xl bg-primary/10 p-3 text-xs text-primary-light">{t("targets.youth")}</p>}

      <div className="flex flex-wrap gap-2">
        {plan.days?.map((x, i) => (
          <button key={x.day_index} onClick={() => setDay(i)} className={cn("rounded-full px-3 py-1 text-xs", i === day ? "bg-primary text-on-primary" : "border border-border text-muted")}>
            {t("day", { n: formatNumber(i + 1, locale) })}
          </button>
        ))}
      </div>
      {!!error && <p className="text-sm text-danger">{errorText(error, t("errors.generic"))}</p>}

      {d && (
        <div className="space-y-3">
          {d.meals.map((meal) => (
            <div key={meal.id} className="glass rounded-2xl p-4">
              <div className="flex flex-wrap items-center justify-between gap-2">
                {renaming?.id === meal.id ? (
                  <form
                    onSubmit={(e) => (e.preventDefault(), rename.mutate({ mealId: meal.id, name: renaming.name }, { onSuccess: () => setRenaming(null) }))}
                    className="flex flex-1 gap-2"
                  >
                    <input className={input} value={renaming.name} onChange={(e) => setRenaming({ ...renaming, name: e.target.value })} autoFocus minLength={2} />
                    <button className="rounded-lg bg-primary px-3 text-on-primary"><Check className="size-4" /></button>
                  </form>
                ) : (
                  <div>
                    <p className="text-xs uppercase tracking-wide text-muted">{t(`mealTypes.${meal.type}`)}</p>
                    <p className="font-semibold">{meal.name}</p>
                  </div>
                )}
                <div className="flex items-center gap-1 text-muted">
                  <span className="me-2 text-xs">{formatNumber(meal.totals.kcal, locale)} kcal · {formatNumber(meal.totals.protein_g, locale)} g</span>
                  <button onClick={() => setRenaming({ id: meal.id, name: meal.name })} title={t("rename")} className="rounded-lg p-1.5 hover:bg-card hover:text-fg"><Pencil className="size-4" /></button>
                  <button onClick={() => swap.mutate(meal.id)} disabled={swap.isPending} title={t("swap")} className="rounded-lg p-1.5 hover:bg-card hover:text-fg">
                    {swap.isPending && swap.variables === meal.id ? <Loader2 className="size-4 animate-spin" /> : <RefreshCw className="size-4" />}
                  </button>
                </div>
              </div>
              <ul className="mt-3 divide-y divide-border/40 text-sm">
                {meal.items.map((item) => (
                  <li key={item.id ?? item.food_id} className="flex items-center gap-2 py-2">
                    <span className="flex-1">{item.name}</span>
                    {editing === item.id ? (
                      <input
                        type="number"
                        min={5}
                        max={1500}
                        defaultValue={item.grams}
                        autoFocus
                        className="w-20 rounded-lg border border-primary bg-surface px-2 py-1 text-sm"
                        onBlur={(e) => {
                          const grams = Number(e.target.value);
                          setEditing(null);
                          if (item.id && grams !== item.grams && grams >= 5) editItem.mutate({ itemId: item.id, grams });
                        }}
                        onKeyDown={(e) => e.key === "Enter" && (e.target as HTMLInputElement).blur()}
                      />
                    ) : (
                      <button onClick={() => setEditing(item.id ?? null)} className="rounded-lg px-2 py-1 text-muted hover:bg-card hover:text-fg" title={t("editGrams")}>
                        {formatNumber(item.grams, locale)} {item.unit}
                      </button>
                    )}
                    <span className="w-16 text-end text-xs text-muted">{formatNumber(item.kcal, locale)} kcal</span>
                    <button onClick={() => item.id && delItem.mutate(item.id)} disabled={meal.items.length <= 1} title={t("remove")} className="p-1 text-muted hover:text-danger disabled:opacity-30">
                      <Trash2 className="size-4" />
                    </button>
                  </li>
                ))}
              </ul>
              {adding?.mealId === meal.id ? (
                <form
                  onSubmit={(e) => (
                    e.preventDefault(),
                    addItem.mutate({ mealId: meal.id, food_id: Number(adding.food), grams: Number(adding.grams) }, { onSuccess: () => setAdding(null) })
                  )}
                  className="mt-2 flex flex-wrap gap-2"
                >
                  <select className={cn(input, "min-w-0 flex-1")} value={adding.food} onChange={(e) => setAdding({ ...adding, food: e.target.value })} required>
                    <option value="">{t("pickFood")}</option>
                    {foods.data?.foods.map((f) => <option key={f.id} value={f.id}>{f.name}</option>)}
                  </select>
                  <input className={cn(input, "w-24")} type="number" min={5} max={1500} value={adding.grams} onChange={(e) => setAdding({ ...adding, grams: e.target.value })} required />
                  <button disabled={addItem.isPending} className="rounded-xl bg-primary px-3 text-sm text-on-primary">{addItem.isPending ? <Loader2 className="size-4 animate-spin" /> : <Check className="size-4" />}</button>
                  <button type="button" onClick={() => setAdding(null)} className="px-2 text-muted"><X className="size-4" /></button>
                </form>
              ) : (
                <button onClick={() => setAdding({ mealId: meal.id, food: "", grams: "100" })} className="mt-2 inline-flex items-center gap-1 text-xs text-primary-light hover:underline">
                  <Plus className="size-3.5" /> {t("addFood")}
                </button>
              )}
            </div>
          ))}
          <p className="text-end text-sm text-muted">
            {t("dayTotal", { kcal: formatNumber(d.totals.kcal, locale), protein: formatNumber(d.totals.protein_g, locale) })}
          </p>
        </div>
      )}
    </div>
  );
}

function NutritionTab({ player }: { player: PlayerDetail }) {
  const t = useTranslations("team");
  const { data: plan, isLoading } = usePlayerMealPlan(player.id);
  const suggest = useSuggestMealPlan(player.id);
  const confirm = useConfirmMealPlan(player.id, plan?.id ?? 0);
  const targets = usePlayerTargets(player.id, !plan && !!player.profile.latest_inbody);

  if (isLoading) return <Loader2 className="mx-auto my-10 size-6 animate-spin text-muted" />;
  return (
    <div className="space-y-4">
      {!player.profile.latest_inbody && <p className="rounded-xl bg-warning/10 p-3 text-sm text-warning">{t("player.needInbody")}</p>}
      <SuggestionBar
        kind="meal"
        plan={plan}
        quota={player.usage.meal_plans}
        onSuggest={() => suggest.mutate()}
        suggesting={suggest.isPending}
        onConfirm={() => confirm.mutate()}
        confirming={confirm.isPending}
        error={suggest.error ?? confirm.error}
      />
      {!plan && targets.data && (
        <p className="text-sm text-muted">
          {t("targets.preview", { kcal: targets.data.calories, protein: targets.data.protein_g })}
        </p>
      )}
      {plan?.status === "ready" && <MealEditor player={player} plan={plan} />}
    </div>
  );
}

// ---------- Training ----------

function WorkoutEditor({ player, plan }: { player: PlayerDetail; plan: WorkoutPlan }) {
  const t = useTranslations("team");
  const locale = useLocale();
  const [day, setDay] = useState(0);
  const [replacing, setReplacing] = useState<number | null>(null);
  const edit = useEditExercise(player.id, plan.id);
  const del = useDeleteExercise(player.id, plan.id);
  const catalog = useExerciseCatalog(replacing !== null);
  const d = plan.days?.[day];
  const error = edit.error ?? del.error;
  const num = (v: string) => Math.max(0, Math.round(Number(v) || 0));

  return (
    <div className="space-y-4">
      <div className="flex flex-wrap gap-2">
        {plan.days?.map((x, i) => (
          <button key={x.day_index} onClick={() => setDay(i)} className={cn("rounded-full px-3 py-1 text-xs", i === day ? "bg-primary text-on-primary" : "border border-border text-muted")}>
            {x.name}
          </button>
        ))}
      </div>
      {!!error && <p className="text-sm text-danger">{errorText(error, t("errors.generic"))}</p>}
      {d?.tip && <p className="text-sm text-muted">{d.tip}</p>}
      <div className="space-y-3">
        {d?.exercises.map((ex) => (
          <div key={ex.id} className="glass flex flex-wrap items-center gap-3 rounded-2xl p-3">
            <div className="w-16 shrink-0"><ExerciseFigure pattern={ex.pattern} equipment={ex.equipment} label={ex.name} /></div>
            <div className="min-w-40 flex-1">
              {replacing === ex.id ? (
                <select
                  className={input}
                  autoFocus
                  defaultValue=""
                  onChange={(e) => e.target.value && edit.mutate({ rowId: ex.id, exercise_id: Number(e.target.value) }, { onSettled: () => setReplacing(null) })}
                  onBlur={() => setReplacing(null)}
                >
                  <option value="">{t("pickExercise")}</option>
                  {catalog.data?.filter((c) => c.timed === (ex.seconds !== null)).map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
                </select>
              ) : (
                <>
                  <p className="font-semibold">{ex.name}</p>
                  <button onClick={() => setReplacing(ex.id)} className="text-xs text-primary-light hover:underline">{t("replace")}</button>
                </>
              )}
            </div>
            <div className="flex items-center gap-2 text-xs">
              <label className="text-center">
                <span className="block text-muted">{t("sets")}</span>
                <input type="number" min={1} max={10} defaultValue={ex.sets} className="w-14 rounded-lg border border-border bg-surface px-2 py-1 text-center"
                  onBlur={(e) => num(e.target.value) !== ex.sets && edit.mutate({ rowId: ex.id, sets: num(e.target.value) })} />
              </label>
              {ex.seconds !== null ? (
                <label className="text-center">
                  <span className="block text-muted">{t("seconds")}</span>
                  <input type="number" min={5} max={600} defaultValue={ex.seconds} className="w-16 rounded-lg border border-border bg-surface px-2 py-1 text-center"
                    onBlur={(e) => num(e.target.value) !== ex.seconds && edit.mutate({ rowId: ex.id, seconds: num(e.target.value) })} />
                </label>
              ) : (
                <label className="text-center">
                  <span className="block text-muted">{t("reps")}</span>
                  <span dir="ltr" className="flex items-center gap-1">
                    <input type="number" min={1} max={50} defaultValue={ex.reps_min ?? 8} className="w-12 rounded-lg border border-border bg-surface px-1 py-1 text-center"
                      onBlur={(e) => num(e.target.value) !== ex.reps_min && edit.mutate({ rowId: ex.id, reps_min: num(e.target.value), reps_max: Math.max(num(e.target.value), ex.reps_max ?? 0) })} />
                    –
                    <input type="number" min={1} max={50} defaultValue={ex.reps_max ?? 12} className="w-12 rounded-lg border border-border bg-surface px-1 py-1 text-center"
                      onBlur={(e) => num(e.target.value) !== ex.reps_max && edit.mutate({ rowId: ex.id, reps_min: Math.min(ex.reps_min ?? 0, num(e.target.value)), reps_max: num(e.target.value) })} />
                  </span>
                </label>
              )}
              <label className="text-center">
                <span className="block text-muted">{t("rest")}</span>
                <input type="number" min={0} max={600} step={15} defaultValue={ex.rest_seconds} className="w-16 rounded-lg border border-border bg-surface px-2 py-1 text-center"
                  onBlur={(e) => num(e.target.value) !== ex.rest_seconds && edit.mutate({ rowId: ex.id, rest_seconds: num(e.target.value) })} />
              </label>
              <button onClick={() => del.mutate(ex.id)} disabled={(d?.exercises.length ?? 0) <= 1} title={t("remove")} className="p-1 text-muted hover:text-danger disabled:opacity-30">
                <Trash2 className="size-4" />
              </button>
            </div>
          </div>
        ))}
      </div>
      <p className="text-xs text-muted">{t("player.workoutFor", { days: formatNumber(plan.days_per_week, locale), place: t(`form.${plan.location}`) })}</p>
    </div>
  );
}

function TrainingTab({ player }: { player: PlayerDetail }) {
  const { data: plan, isLoading } = usePlayerWorkout(player.id);
  const suggest = useSuggestWorkout(player.id);
  const confirm = useConfirmWorkout(player.id, plan?.id ?? 0);

  if (isLoading) return <Loader2 className="mx-auto my-10 size-6 animate-spin text-muted" />;
  return (
    <div className="space-y-4">
      <SuggestionBar
        kind="workout"
        plan={plan}
        quota={player.usage.workouts}
        onSuggest={() => suggest.mutate()}
        suggesting={suggest.isPending}
        onConfirm={() => confirm.mutate()}
        confirming={confirm.isPending}
        error={suggest.error ?? confirm.error}
      />
      {plan?.status === "ready" && <WorkoutEditor player={player} plan={plan} />}
    </div>
  );
}

// ---------- Page ----------

export function PlayerPage({ id }: { id: number }) {
  const t = useTranslations("team");
  const locale = useLocale();
  const { data: player, isLoading, error } = usePlayer(id);
  const [tab, setTab] = useState<Tab>("overview");
  const isNew = useMemo(() => typeof window !== "undefined" && new URLSearchParams(window.location.search).has("new"), []);

  // A player just added: start on their data so the coach enters the InBody next.
  useEffect(() => {
    if (isNew) setTab("data");
  }, [isNew]);

  if (isLoading) return <div className="grid place-items-center py-24 text-muted"><Loader2 className="size-6 animate-spin" /></div>;

  if (error || !player) {
    const expired = error instanceof ApiError && error.code === "team_expired";
    return (
      <div className="glass mx-auto max-w-md rounded-3xl p-8 text-center">
        <Lock className="mx-auto size-8 text-muted" />
        <p className="mt-3 font-semibold">{expired ? t("expired.title") : t("player.notFound")}</p>
        {expired && <p className="mt-1 text-sm text-muted">{t("expired.body")}</p>}
        <Link href={expired ? "/app/upgrade?plan=coach_10" : "/app/team"} className="mt-5 inline-flex rounded-xl bg-primary px-5 py-2.5 text-sm font-semibold text-on-primary">
          {expired ? t("expired.renew") : t("backToTeam")}
        </Link>
      </div>
    );
  }

  const icons = { overview: ScanLine, data: Pencil, nutrition: Utensils, training: Dumbbell };

  return (
    <div className="space-y-6">
      <Link href="/app/team" className="inline-flex items-center gap-1 text-sm text-muted hover:text-fg">
        <ArrowLeft className="size-4 rtl:rotate-180" /> {player.team.name}
      </Link>
      <motion.header initial={{ opacity: 0, y: 10 }} animate={{ opacity: 1, y: 0 }}>
        <h1 className="text-3xl font-bold">{player.name}</h1>
        <p className="mt-1 text-sm text-muted">
          {[
            player.age !== null ? t("years", { count: player.age, age: formatNumber(player.age, locale) }) : null,
            player.position,
            player.profile.profile?.goal ? t(`goals.${player.profile.profile.goal}`) : null,
            player.team.sport_label,
            player.can_log_in ? t("canLogIn") : t("managedOnly"),
          ].filter(Boolean).join(" · ")}
        </p>
      </motion.header>

      {isNew && !player.profile.latest_inbody && (
        <p className="flex items-center gap-2 rounded-2xl bg-primary/10 p-4 text-sm text-primary-light">
          <Sparkles className="size-4 shrink-0" /> {t("player.nextStep")}
        </p>
      )}

      <nav className="flex gap-1 overflow-x-auto rounded-full border border-border/60 bg-surface/60 p-1">
        {TABS.map((key) => {
          const Icon = icons[key];
          return (
            <button key={key} onClick={() => setTab(key)} className={cn("relative flex flex-1 items-center justify-center gap-1.5 whitespace-nowrap rounded-full px-3 py-2 text-sm transition", tab === key ? "text-on-primary" : "text-muted hover:text-fg")}>
              {tab === key && <motion.span layoutId="player-tab" className="absolute inset-0 rounded-full bg-primary" transition={{ type: "spring", stiffness: 400, damping: 30 }} />}
              <Icon className="relative size-4" /> <span className="relative">{t(`tabs.${key}`)}</span>
            </button>
          );
        })}
      </nav>

      {tab === "overview" && <Overview player={player} />}
      {tab === "data" && <DataTab player={player} />}
      {tab === "nutrition" && <NutritionTab player={player} />}
      {tab === "training" && <TrainingTab player={player} />}
    </div>
  );
}
