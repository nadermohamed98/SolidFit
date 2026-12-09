"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { useLocale } from "next-intl";
import { api } from "./api";
import type { MealPlan, Targets } from "./plan";
import type { InbodyScan, ProfilePayload } from "./profile";
import type { WorkoutPlan } from "./workouts";

export type Option = { key: string; label: string };

export type TeamInfo = { id: number; name: string; sport: string; sport_label: string; season_phase: "off" | "pre" | "in"; phase_label: string };

export type Change = { since: string | null; weight_kg: number | null; fat_percent: number | null; muscle_kg: number | null } | null;

export type Usage = {
  meal_plans: { used: number; limit: number | null };
  inbody: { used: number; limit: number | null };
  workouts: { used: number; limit: number | null };
  resets_at: string;
};

export type PlayerFlag = "no_recent_inbody" | "awaiting_confirmation" | "no_plan" | "fat_rising";

export type PlayerRow = {
  id: number;
  name: string;
  age: number | null;
  sex: "male" | "female" | null;
  goal: string | null;
  position: string | null;
  can_log_in: boolean;
  latest: { date: string; weight_kg: number; fat_percent: number | null; muscle_kg: number | null } | null;
  change: Change;
  meal_plan: { status: MealPlan["status"]; awaiting_confirmation: boolean } | null;
  workout: { status: WorkoutPlan["status"]; awaiting_confirmation: boolean } | null;
  flags: PlayerFlag[];
  /** null while the coach plan has ended (read-only). */
  usage: Usage | null;
};

export type TeamOverview = {
  active: boolean;
  plan: { key: string; name: string } | null;
  ends_at: string | null;
  limits: {
    players: { used: number; limit: number | null };
    per_player: { meal_plans: number | null; inbody: number | null; workouts: number | null };
  } | null;
  teams: (TeamInfo & { players: PlayerRow[] })[];
  sports: Option[];
  phases: Option[];
};

export type ProgressPoint = {
  id: number;
  date: string;
  weight_kg: number;
  muscle_kg: number | null;
  fat_percent: number | null;
  fat_kg: number | null;
  visceral: number | null;
  source: InbodyScan["source"];
};

export type PlayerDetail = {
  id: number;
  name: string;
  phone: string | null;
  can_log_in: boolean;
  team: TeamInfo;
  position: string | null;
  profile: ProfilePayload;
  age: number | null;
  progress: ProgressPoint[];
  change: Change;
  usage: Usage;
};

export type CatalogExercise = { id: number; name: string; muscle: string; equipment: string; pattern: string; timed: boolean };

export type NewPlayer = {
  name: string;
  sex: "male" | "female";
  age: number;
  height_cm: number;
  goal: string;
  phone?: string;
  position?: string;
};

export type NewScan = {
  measured_on: string;
  weight_kg: number;
  skeletal_muscle_mass_kg?: number | null;
  body_fat_mass_kg?: number | null;
  body_fat_percent?: number | null;
  visceral_fat_level?: number | null;
  from_photo?: boolean;
};

const base = (playerId: number) => `/team/players/${playerId}`;

export function useTeam() {
  const locale = useLocale();
  return useQuery({ queryKey: ["team", locale], queryFn: () => api<TeamOverview>("/team", { locale }) });
}

/** Everything that changes a team or a player refreshes the overview (flags, usage). */
function useTeamMutation<I, O>(fn: (input: I, locale: string) => Promise<O>, after?: (o: O, i: I) => void) {
  const locale = useLocale();
  const qc = useQueryClient();
  return useMutation({
    mutationFn: (input: I) => fn(input, locale),
    onSuccess: (o, i) => {
      qc.invalidateQueries({ queryKey: ["team"] });
      after?.(o, i);
    },
  });
}

export const useCreateTeam = () =>
  useTeamMutation((body: { name: string; sport: string; season_phase: string }, locale) => api<TeamInfo>("/team/teams", { method: "POST", body, locale }));

export const useUpdateTeam = () =>
  useTeamMutation(({ id, ...body }: { id: number; name?: string; sport?: string; season_phase?: string }, locale) =>
    api<TeamInfo>(`/team/teams/${id}`, { method: "PATCH", body, locale }),
  );

export const useDeleteTeam = () => useTeamMutation((id: number, locale) => api(`/team/teams/${id}`, { method: "DELETE", locale }));

export const useAddPlayer = () =>
  useTeamMutation(({ teamId, ...body }: NewPlayer & { teamId: number }, locale) =>
    api<{ id: number }>(`/team/teams/${teamId}/players`, { method: "POST", body, locale }),
  );

export const useRemovePlayer = () =>
  useTeamMutation(({ teamId, playerId }: { teamId: number; playerId: number }, locale) =>
    api(`/team/teams/${teamId}/players/${playerId}`, { method: "DELETE", locale }),
  );

export function usePlayer(id: number) {
  const locale = useLocale();
  return useQuery({ queryKey: ["team", "player", id, locale], queryFn: () => api<PlayerDetail>(base(id), { locale }), retry: false });
}

export function usePlayerTargets(id: number, enabled: boolean) {
  const locale = useLocale();
  return useQuery({ queryKey: ["team", "targets", id, locale], queryFn: () => api<Targets>(`${base(id)}/nutrition/targets`, { locale }), enabled, retry: false });
}

/** Polls while the AI is still working on the suggestion. */
export function usePlayerMealPlan(id: number) {
  const locale = useLocale();
  return useQuery({
    queryKey: ["team", "meal", id, locale],
    queryFn: () => api<MealPlan | Record<string, never>>(`${base(id)}/meal-plans/latest`, { locale }).then((p) => ("id" in p ? (p as MealPlan) : null)),
    refetchInterval: (q) => (q.state.data && (q.state.data.status === "queued" || q.state.data.status === "generating") ? 3000 : false),
  });
}

export function usePlayerWorkout(id: number) {
  const locale = useLocale();
  return useQuery({
    queryKey: ["team", "workout", id, locale],
    queryFn: () => api<WorkoutPlan | Record<string, never>>(`${base(id)}/workouts/latest`, { locale }).then((p) => ("id" in p ? (p as WorkoutPlan) : null)),
    refetchInterval: (q) => (q.state.data && (q.state.data.status === "queued" || q.state.data.status === "generating") ? 3000 : false),
  });
}

export function useExerciseCatalog(enabled: boolean) {
  const locale = useLocale();
  return useQuery({ queryKey: ["team", "exercises", locale], queryFn: () => api<CatalogExercise[]>("/team/exercises", { locale }), enabled, staleTime: 30 * 60_000 });
}

/** A change to one player's data, plans or scans: refresh that player and the overview. */
function usePlayerMutation<I, O>(id: number, fn: (input: I, locale: string) => Promise<O>, after?: (o: O, qc: ReturnType<typeof useQueryClient>) => void) {
  const locale = useLocale();
  const qc = useQueryClient();
  return useMutation({
    mutationFn: (input: I) => fn(input, locale),
    onSuccess: (o) => {
      qc.invalidateQueries({ queryKey: ["team"] });
      after?.(o, qc);
    },
  });
}

export const useSaveScan = (id: number) =>
  usePlayerMutation(id, (body: NewScan, locale) => api<InbodyScan>(`${base(id)}/inbody-scans`, { method: "POST", body, locale }));

export const useReadScanPhoto = (id: number) =>
  usePlayerMutation(id, (photo: File, locale) => {
    const body = new FormData();
    body.append("photo", photo);
    return api<Partial<NewScan>>(`${base(id)}/inbody-scans/read-photo`, { method: "POST", body, locale });
  });

export const useSaveMainData = (id: number) =>
  usePlayerMutation(id, (body: Record<string, unknown>, locale) => api(`${base(id)}/profile`, { method: "PATCH", body, locale }));

export const useSuggestMealPlan = (id: number) =>
  usePlayerMutation(id, (_: void, locale) => api<MealPlan>(`${base(id)}/meal-plans`, { method: "POST", locale }));

export const useSuggestWorkout = (id: number) =>
  usePlayerMutation(id, (_: void, locale) => api<WorkoutPlan>(`${base(id)}/workouts`, { method: "POST", body: {}, locale }));

const setMeal = (id: number) => (plan: MealPlan, qc: ReturnType<typeof useQueryClient>) => qc.setQueriesData({ queryKey: ["team", "meal", id] }, plan);
const setWorkout = (id: number) => (plan: WorkoutPlan, qc: ReturnType<typeof useQueryClient>) => qc.setQueriesData({ queryKey: ["team", "workout", id] }, plan);

export const useEditItem = (id: number, planId: number) =>
  usePlayerMutation(
    id,
    ({ itemId, ...body }: { itemId: number; grams?: number; food_id?: number }, locale) =>
      api<MealPlan>(`${base(id)}/meal-plans/${planId}/items/${itemId}`, { method: "PATCH", body, locale }),
    setMeal(id),
  );

export const useAddItem = (id: number, planId: number) =>
  usePlayerMutation(
    id,
    ({ mealId, ...body }: { mealId: number; food_id: number; grams: number }, locale) =>
      api<MealPlan>(`${base(id)}/meal-plans/${planId}/meals/${mealId}/items`, { method: "POST", body, locale }),
    setMeal(id),
  );

export const useDeleteItem = (id: number, planId: number) =>
  usePlayerMutation(id, (itemId: number, locale) => api<MealPlan>(`${base(id)}/meal-plans/${planId}/items/${itemId}`, { method: "DELETE", locale }), setMeal(id));

export const useRenameMeal = (id: number, planId: number) =>
  usePlayerMutation(
    id,
    ({ mealId, name }: { mealId: number; name: string }, locale) =>
      api<MealPlan>(`${base(id)}/meal-plans/${planId}/meals/${mealId}`, { method: "PATCH", body: { name }, locale }),
    setMeal(id),
  );

export const useSwapPlayerMeal = (id: number, planId: number) =>
  usePlayerMutation(id, (mealId: number, locale) => api<MealPlan>(`${base(id)}/meal-plans/${planId}/meals/${mealId}/swap`, { method: "POST", body: { hint: "any" }, locale }), setMeal(id));

export const useConfirmMealPlan = (id: number, planId: number) =>
  usePlayerMutation(id, (_: void, locale) => api(`${base(id)}/meal-plans/${planId}/confirm`, { method: "POST", locale }), (_, qc) =>
    qc.invalidateQueries({ queryKey: ["team", "meal", id] }),
  );

export const useEditExercise = (id: number, planId: number) =>
  usePlayerMutation(
    id,
    ({ rowId, ...body }: { rowId: number; exercise_id?: number; sets?: number; reps_min?: number; reps_max?: number; seconds?: number; rest_seconds?: number }, locale) =>
      api<WorkoutPlan>(`${base(id)}/workouts/${planId}/exercises/${rowId}`, { method: "PATCH", body, locale }),
    setWorkout(id),
  );

export const useDeleteExercise = (id: number, planId: number) =>
  usePlayerMutation(id, (rowId: number, locale) => api<WorkoutPlan>(`${base(id)}/workouts/${planId}/exercises/${rowId}`, { method: "DELETE", locale }), setWorkout(id));

export const useConfirmWorkout = (id: number, planId: number) =>
  usePlayerMutation(id, (_: void, locale) => api(`${base(id)}/workouts/${planId}/confirm`, { method: "POST", locale }), (_, qc) =>
    qc.invalidateQueries({ queryKey: ["team", "workout", id] }),
  );
