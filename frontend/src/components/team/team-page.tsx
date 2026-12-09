"use client";

import { useEffect, useState } from "react";
import { AnimatePresence, motion } from "framer-motion";
import { useLocale, useTranslations } from "next-intl";
import { AlertTriangle, ArrowRight, Clock, Loader2, Lock, Pencil, Phone, Plus, RefreshCw, Trash2, TrendingDown, TrendingUp, UserPlus, Users, X } from "lucide-react";
import { ApiError } from "@/lib/api";
import { formatDate, formatNumber } from "@/lib/format";
import { GOALS } from "@/lib/profile";
import { useAddPlayer, useCreateTeam, useDeleteTeam, useRemovePlayer, useTeam, useUpdateTeam, type PlayerRow, type TeamOverview } from "@/lib/team";
import { Link, useRouter } from "@/i18n/navigation";
import { cn } from "@/lib/utils";
import { ExerciseFigure } from "@/components/workouts/exercise-figure";

const input = "w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm outline-none transition focus:border-primary";

export function errorText(e: unknown, fallback: string) {
  if (e instanceof ApiError) return Object.values(e.errors)[0]?.[0] ?? e.message ?? fallback;
  return fallback;
}

/** "+1.2" / "−0.8" with the right colour for the metric (fat going down is good, muscle going up is good). */
export function Delta({ value, unit, goodWhen }: { value: number | null | undefined; unit: string; goodWhen: "up" | "down" }) {
  const locale = useLocale();
  if (value === null || value === undefined || value === 0) return <span className="text-muted">—</span>;
  const good = goodWhen === "up" ? value > 0 : value < 0;
  const Icon = value > 0 ? TrendingUp : TrendingDown;
  return (
    <span dir="ltr" className={cn("inline-flex items-center gap-0.5 text-xs font-semibold", good ? "text-primary-light" : "text-warning")}>
      <Icon className="size-3.5" />
      {value > 0 ? "+" : "−"}
      {formatNumber(Math.abs(value), locale, 1)}
      {unit}
    </span>
  );
}

function Usage({ used, limit, label }: { used: number; limit: number | null; label: string }) {
  const locale = useLocale();
  const full = limit !== null && used >= limit;
  return (
    <span className={cn("whitespace-nowrap text-xs", full ? "text-warning" : "text-muted")} title={label}>
      {label} {formatNumber(used, locale)}/{limit === null ? "∞" : formatNumber(limit, locale)}
    </span>
  );
}

function TeamForm({ data, team, onDone }: { data: TeamOverview; team?: TeamOverview["teams"][number]; onDone: (id?: number) => void }) {
  const t = useTranslations("team");
  const create = useCreateTeam();
  const update = useUpdateTeam();
  const [name, setName] = useState(team?.name ?? "");
  const [sport, setSport] = useState(team?.sport ?? data.sports[0]?.key ?? "football");
  const [phase, setPhase] = useState<string>(team?.season_phase ?? "in");
  const busy = create.isPending || update.isPending;
  const error = create.error ?? update.error;

  async function submit(e: React.FormEvent) {
    e.preventDefault();
    if (team) {
      await update.mutateAsync({ id: team.id, name, sport, season_phase: phase });
      onDone(team.id);
    } else {
      const created = await create.mutateAsync({ name, sport, season_phase: phase });
      onDone(created.id);
    }
  }

  return (
    <form onSubmit={submit} className="glass grid gap-3 rounded-2xl p-5 sm:grid-cols-4">
      <label className="sm:col-span-2">
        <span className="mb-1 block text-xs text-muted">{t("form.teamName")}</span>
        <input className={input} value={name} onChange={(e) => setName(e.target.value)} placeholder={t("form.teamNameHint")} required minLength={2} maxLength={80} />
      </label>
      <label>
        <span className="mb-1 block text-xs text-muted">{t("form.sport")}</span>
        <select className={input} value={sport} onChange={(e) => setSport(e.target.value)}>
          {data.sports.map((s) => (
            <option key={s.key} value={s.key}>{s.label}</option>
          ))}
        </select>
      </label>
      <label>
        <span className="mb-1 block text-xs text-muted">{t("form.phase")}</span>
        <select className={input} value={phase} onChange={(e) => setPhase(e.target.value)}>
          {data.phases.map((p) => (
            <option key={p.key} value={p.key}>{p.label}</option>
          ))}
        </select>
      </label>
      {error && <p className="text-sm text-danger sm:col-span-4">{errorText(error, t("errors.generic"))}</p>}
      <div className="flex justify-end gap-2 sm:col-span-4">
        <button type="button" onClick={() => onDone()} className="rounded-xl px-4 py-2 text-sm text-muted hover:text-fg">{t("cancel")}</button>
        <button disabled={busy} className="inline-flex items-center gap-2 rounded-xl bg-primary px-5 py-2 text-sm font-semibold text-on-primary disabled:opacity-60">
          {busy && <Loader2 className="size-4 animate-spin" />} {team ? t("save") : t("createTeam")}
        </button>
      </div>
    </form>
  );
}

function AddPlayer({ teamId, onClose }: { teamId: number; onClose: () => void }) {
  const t = useTranslations("team");
  const router = useRouter();
  const add = useAddPlayer();
  const [form, setForm] = useState({ name: "", sex: "male" as "male" | "female", age: "", height_cm: "", goal: "maintain", phone: "", position: "" });
  const set = (k: keyof typeof form) => (e: React.ChangeEvent<HTMLInputElement | HTMLSelectElement>) => setForm((f) => ({ ...f, [k]: e.target.value }));

  async function submit(e: React.FormEvent) {
    e.preventDefault();
    const { id } = await add.mutateAsync({
      teamId,
      name: form.name,
      sex: form.sex,
      age: Number(form.age),
      height_cm: Number(form.height_cm),
      goal: form.goal,
      phone: form.phone || undefined,
      position: form.position || undefined,
    });
    // Next: the InBody, then the AI suggestion, on the player's page.
    router.push(`/app/team/players/${id}?new=1`);
  }

  return (
    <motion.form
      initial={{ opacity: 0, y: -8 }}
      animate={{ opacity: 1, y: 0 }}
      exit={{ opacity: 0, y: -8 }}
      onSubmit={submit}
      className="glass rounded-2xl p-5"
    >
      <div className="mb-4 flex items-center justify-between">
        <h3 className="flex items-center gap-2 font-bold"><UserPlus className="size-5 text-primary-light" /> {t("addPlayer")}</h3>
        <button type="button" onClick={onClose} aria-label={t("cancel")} className="text-muted hover:text-fg"><X className="size-5" /></button>
      </div>
      <div className="grid gap-3 sm:grid-cols-3">
        <label className="sm:col-span-2">
          <span className="mb-1 block text-xs text-muted">{t("form.name")}</span>
          <input className={input} value={form.name} onChange={set("name")} required minLength={2} maxLength={80} />
        </label>
        <label>
          <span className="mb-1 block text-xs text-muted">{t("form.sex")}</span>
          <select className={input} value={form.sex} onChange={set("sex")}>
            <option value="male">{t("sex.male")}</option>
            <option value="female">{t("sex.female")}</option>
          </select>
        </label>
        <label>
          <span className="mb-1 block text-xs text-muted">{t("form.age")}</span>
          <input className={input} type="number" inputMode="numeric" min={5} max={80} value={form.age} onChange={set("age")} required />
        </label>
        <label>
          <span className="mb-1 block text-xs text-muted">{t("form.height")}</span>
          <input className={input} type="number" inputMode="decimal" min={90} max={230} value={form.height_cm} onChange={set("height_cm")} required />
        </label>
        <label>
          <span className="mb-1 block text-xs text-muted">{t("form.goal")}</span>
          <select className={input} value={form.goal} onChange={set("goal")}>
            {GOALS.map((g) => (
              <option key={g} value={g}>{t(`goals.${g}`)}</option>
            ))}
          </select>
        </label>
        <label>
          <span className="mb-1 block text-xs text-muted">{t("form.position")} <span className="opacity-60">({t("optional")})</span></span>
          <input className={input} value={form.position} onChange={set("position")} maxLength={40} placeholder={t("form.positionHint")} />
        </label>
        <label className="sm:col-span-2">
          <span className="mb-1 block text-xs text-muted">{t("form.phone")} <span className="opacity-60">({t("optional")})</span></span>
          <input className={input} dir="ltr" inputMode="tel" value={form.phone} onChange={set("phone")} placeholder="01xxxxxxxxx" maxLength={20} />
          <span className="mt-1 block text-xs text-muted">{t("form.phoneHint")}</span>
        </label>
      </div>
      {Number(form.age) > 0 && Number(form.age) < 18 && <p className="mt-3 rounded-xl bg-primary/10 p-3 text-xs text-primary-light">{t("form.kidNote")}</p>}
      {add.error && <p className="mt-3 text-sm text-danger">{errorText(add.error, t("errors.generic"))}</p>}
      <div className="mt-4 flex justify-end">
        <button disabled={add.isPending} className="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-primary to-secondary px-5 py-2.5 text-sm font-semibold text-on-primary disabled:opacity-60">
          {add.isPending ? <Loader2 className="size-4 animate-spin" /> : <Plus className="size-4" />} {t("addAndContinue")}
        </button>
      </div>
    </motion.form>
  );
}

function PlayerCard({ p, teamId, active }: { p: PlayerRow; teamId: number; active: boolean }) {
  const t = useTranslations("team");
  const locale = useLocale();
  const remove = useRemovePlayer();
  const [confirming, setConfirming] = useState(false);

  const body = (
    <>
      <div className="flex items-start justify-between gap-3">
        <div className="min-w-0">
          <p className="truncate font-semibold">{p.name}</p>
          <p className="text-xs text-muted">
            {[p.age !== null ? t("years", { count: p.age, age: formatNumber(p.age, locale) }) : null, p.position, p.goal ? t(`goals.${p.goal}`) : null].filter(Boolean).join(" · ")}
          </p>
        </div>
        {p.can_log_in && <Phone className="size-4 shrink-0 text-muted" aria-label={t("canLogIn")} />}
      </div>
      <div className="mt-3 grid grid-cols-3 gap-2 text-center">
        <div className="rounded-xl bg-card/60 p-2">
          <p className="text-[11px] text-muted">{t("metrics.weight")}</p>
          <p className="font-bold">{p.latest ? formatNumber(p.latest.weight_kg, locale, 1) : "—"}</p>
          <Delta value={p.change?.weight_kg} unit="kg" goodWhen={p.goal === "build_muscle" ? "up" : "down"} />
        </div>
        <div className="rounded-xl bg-card/60 p-2">
          <p className="text-[11px] text-muted">{t("metrics.fat")}</p>
          <p className="font-bold">{p.latest?.fat_percent != null ? `${formatNumber(p.latest.fat_percent, locale, 1)}%` : "—"}</p>
          <Delta value={p.change?.fat_percent} unit="%" goodWhen="down" />
        </div>
        <div className="rounded-xl bg-card/60 p-2">
          <p className="text-[11px] text-muted">{t("metrics.muscle")}</p>
          <p className="font-bold">{p.latest?.muscle_kg != null ? formatNumber(p.latest.muscle_kg, locale, 1) : "—"}</p>
          <Delta value={p.change?.muscle_kg} unit="kg" goodWhen="up" />
        </div>
      </div>
      {p.flags.length > 0 && (
        <div className="mt-3 flex flex-wrap gap-1.5">
          {p.flags.map((f) => (
            <span key={f} className={cn("rounded-full px-2 py-0.5 text-[11px] font-semibold", f === "awaiting_confirmation" ? "bg-primary/15 text-primary-light" : "bg-warning/15 text-warning")}>
              {t(`flags.${f}`)}
            </span>
          ))}
        </div>
      )}
      {p.usage && (
        <div className="mt-3 flex flex-wrap gap-x-3 gap-y-1 border-t border-border/50 pt-2">
          <Usage label={t("usage.meals")} {...p.usage.meal_plans} />
          <Usage label={t("usage.inbody")} {...p.usage.inbody} />
          <Usage label={t("usage.workouts")} {...p.usage.workouts} />
        </div>
      )}
    </>
  );

  if (!active) {
    // Read-only after the plan ends: the list stays, the player pages are locked.
    return (
      <div className="glass relative rounded-2xl p-4 opacity-80" aria-disabled>
        <Lock className="absolute end-3 top-3 size-4 text-muted" />
        {body}
      </div>
    );
  }

  return (
    <div className="glass group relative rounded-2xl p-4 transition hover:border-primary/50">
      <Link href={`/app/team/players/${p.id}`} className="absolute inset-0 rounded-2xl" aria-label={p.name} />
      {body}
      <div className="relative mt-2 flex justify-end">
        {confirming ? (
          <span className="flex items-center gap-2 text-xs">
            {t("removeConfirm")}
            <button onClick={() => remove.mutate({ teamId, playerId: p.id })} className="font-semibold text-danger">{t("remove")}</button>
            <button onClick={() => setConfirming(false)} className="text-muted">{t("cancel")}</button>
          </span>
        ) : (
          <button onClick={() => setConfirming(true)} className="text-xs text-muted opacity-0 transition hover:text-danger group-hover:opacity-100 focus:opacity-100">
            {t("remove")}
          </button>
        )}
      </div>
    </div>
  );
}

function Expired({ data }: { data: TeamOverview }) {
  const t = useTranslations("team");
  return (
    <div className="flex flex-wrap items-center gap-4 rounded-2xl border border-warning/40 bg-warning/10 p-5">
      <AlertTriangle className="size-6 shrink-0 text-warning" />
      <div className="flex-1">
        <p className="font-semibold">{t("expired.title")}</p>
        <p className="text-sm text-muted">{t("expired.body")}</p>
      </div>
      <Link href={`/app/upgrade?plan=${data.plan?.key ?? "coach_10"}`} className="inline-flex items-center gap-2 rounded-xl bg-primary px-5 py-2.5 text-sm font-semibold text-on-primary">
        <RefreshCw className="size-4" /> {t("expired.renew")}
      </Link>
    </div>
  );
}

function Empty() {
  const t = useTranslations("team");
  return (
    <div className="glass mx-auto max-w-xl rounded-3xl p-8 text-center">
      <div className="mx-auto flex w-56 items-end justify-center">
        {["jumping_jack", "squat", "high_knees"].map((p) => (
          <div key={p} className="w-1/3"><ExerciseFigure pattern={p} /></div>
        ))}
      </div>
      <h2 className="mt-4 text-xl font-bold">{t("noCoachPlan.title")}</h2>
      <p className="mt-2 text-sm text-muted">{t("noCoachPlan.body")}</p>
      <Link href="/coaches" className="mt-6 inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-primary to-secondary px-6 py-3 font-semibold text-on-primary">
        {t("noCoachPlan.cta")} <ArrowRight className="size-4 rtl:rotate-180" />
      </Link>
    </div>
  );
}

export function TeamPage() {
  const t = useTranslations("team");
  const locale = useLocale();
  const { data, isLoading, isError } = useTeam();
  const del = useDeleteTeam();
  const [teamId, setTeamId] = useState<number | null>(null);
  const [mode, setMode] = useState<"none" | "newTeam" | "editTeam" | "addPlayer">("none");

  useEffect(() => {
    if (data && (teamId === null || !data.teams.some((x) => x.id === teamId))) setTeamId(data.teams[0]?.id ?? null);
  }, [data, teamId]);

  if (isLoading) {
    return (
      <div className="grid place-items-center py-24 text-muted">
        <Loader2 className="size-6 animate-spin" />
      </div>
    );
  }
  if (isError || !data) return <p className="py-20 text-center text-danger">{t("errors.generic")}</p>;
  if (!data.active && !data.teams.length) return <Empty />;

  const team = data.teams.find((x) => x.id === teamId) ?? data.teams[0];
  const limits = data.limits;
  const full = !!limits && limits.players.limit !== null && limits.players.used >= limits.players.limit;

  return (
    <div className="space-y-6">
      <motion.header initial={{ opacity: 0, y: 10 }} animate={{ opacity: 1, y: 0 }} className="flex flex-wrap items-end justify-between gap-4">
        <div>
          <h1 className="flex items-center gap-2 text-3xl font-bold"><Users className="size-7 text-primary-light" /> {t("title")}</h1>
          <p className="mt-1 text-sm text-muted">
            {data.plan?.name}
            {data.ends_at && <> · {t("until", { date: formatDate(data.ends_at, locale, "medium") })}</>}
          </p>
        </div>
        {limits && (
          <div className="glass flex items-center gap-4 rounded-2xl px-4 py-3 text-sm">
            <span>
              <span className="text-muted">{t("players")} </span>
              <b>{formatNumber(limits.players.used, locale)}</b>
              <span className="text-muted">/{limits.players.limit === null ? "∞" : formatNumber(limits.players.limit, locale)}</span>
            </span>
            <span className="text-xs text-muted">
              {t("perPlayerMonth", {
                meals: formatNumber(limits.per_player.meal_plans ?? 0, locale),
                inbody: formatNumber(limits.per_player.inbody ?? 0, locale),
              })}
            </span>
          </div>
        )}
      </motion.header>

      {!data.active && <Expired data={data} />}

      {/* Team switcher */}
      <div className="flex flex-wrap items-center gap-2">
        {data.teams.map((x) => (
          <button
            key={x.id}
            onClick={() => (setTeamId(x.id), setMode("none"))}
            className={cn("rounded-full px-4 py-1.5 text-sm transition", x.id === team?.id ? "bg-primary text-on-primary" : "border border-border text-muted hover:text-fg")}
          >
            {x.name} <span className="opacity-70">· {formatNumber(x.players.length, locale)}</span>
          </button>
        ))}
        {data.active && (
          <button onClick={() => setMode(mode === "newTeam" ? "none" : "newTeam")} className="inline-flex items-center gap-1 rounded-full border border-dashed border-primary/50 px-4 py-1.5 text-sm text-primary-light hover:bg-primary/10">
            <Plus className="size-4" /> {t("newTeam")}
          </button>
        )}
      </div>

      <AnimatePresence mode="wait">
        {mode === "newTeam" && <TeamForm key="new" data={data} onDone={(id) => (id && setTeamId(id), setMode("none"))} />}
        {mode === "editTeam" && team && <TeamForm key="edit" data={data} team={team} onDone={() => setMode("none")} />}
      </AnimatePresence>

      {!team ? (
        data.active && mode !== "newTeam" && (
          <div className="glass rounded-3xl p-8 text-center">
            <p className="font-semibold">{t("firstTeam.title")}</p>
            <p className="mt-1 text-sm text-muted">{t("firstTeam.body")}</p>
            <button onClick={() => setMode("newTeam")} className="mt-4 inline-flex items-center gap-2 rounded-xl bg-primary px-5 py-2.5 text-sm font-semibold text-on-primary">
              <Plus className="size-4" /> {t("newTeam")}
            </button>
          </div>
        )
      ) : (
        <section className="space-y-4">
          <div className="flex flex-wrap items-center justify-between gap-3">
            <p className="text-sm text-muted">{team.sport_label} · {team.phase_label}</p>
            {data.active && (
              <div className="flex items-center gap-2">
                <button onClick={() => setMode("editTeam")} className="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs text-muted hover:text-fg"><Pencil className="size-3.5" /> {t("editTeam")}</button>
                {team.players.length === 0 && (
                  <button onClick={() => del.mutate(team.id)} className="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs text-muted hover:text-danger"><Trash2 className="size-3.5" /> {t("deleteTeam")}</button>
                )}
                <button
                  onClick={() => setMode(mode === "addPlayer" ? "none" : "addPlayer")}
                  disabled={full}
                  title={full ? t("teamFull") : undefined}
                  className="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-primary to-secondary px-4 py-2 text-sm font-semibold text-on-primary disabled:opacity-50"
                >
                  <UserPlus className="size-4" /> {t("addPlayer")}
                </button>
              </div>
            )}
          </div>
          {full && data.active && <p className="flex items-center gap-2 text-xs text-warning"><Clock className="size-3.5" /> {t("teamFull")}</p>}

          <AnimatePresence>{mode === "addPlayer" && <AddPlayer teamId={team.id} onClose={() => setMode("none")} />}</AnimatePresence>

          {team.players.length === 0 ? (
            <p className="rounded-2xl border border-dashed border-border p-8 text-center text-sm text-muted">{t("noPlayers")}</p>
          ) : (
            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
              {team.players.map((p) => (
                <PlayerCard key={p.id} p={p} teamId={team.id} active={data.active} />
              ))}
            </div>
          )}
        </section>
      )}
    </div>
  );
}
