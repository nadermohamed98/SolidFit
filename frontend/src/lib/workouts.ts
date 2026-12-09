"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { useLocale } from "next-intl";
import { api } from "./api";

export type WorkoutExercise = {
  id: number;
  exercise_id: number;
  name: string;
  muscle: string;
  equipment: string;
  /** Which animated figure shows the movement. */
  pattern: string;
  how: string | null;
  sets: number;
  /** Reps exercises; null for timed ones. */
  reps_min: number | null;
  reps_max: number | null;
  /** Timed exercises (plank, walking); null for reps. */
  seconds: number | null;
  rest_seconds: number;
};

export type WorkoutDay = { day_index: number; name: string; tip: string | null; exercises: WorkoutExercise[] };

export type WorkoutPlan = {
  id: number;
  status: "queued" | "generating" | "ready" | "failed";
  error: string | null;
  days_per_week: number;
  location: "home" | "gym";
  goal: string;
  created_at: string;
  completed_at: string | null;
  days?: WorkoutDay[];
  by_coach?: boolean;
  awaiting_confirmation?: boolean;
  confirmed_at?: string | null;
  coach_name?: string | null;
};

export const isBuilding = (p?: WorkoutPlan | null) => p?.status === "queued" || p?.status === "generating";

/** Pro only: the server answers 403 for Free members, so only fetch when the feature is on. */
export function useLatestWorkout(enabled: boolean) {
  const locale = useLocale();
  return useQuery({
    queryKey: ["workout", "latest", locale],
    queryFn: () => api<WorkoutPlan | null>("/workouts/latest", { locale }),
    enabled,
    refetchInterval: (q) => (isBuilding(q.state.data) ? 3000 : false),
  });
}

export function useBuildWorkout() {
  const locale = useLocale();
  const qc = useQueryClient();
  return useMutation({
    mutationFn: (body: { days_per_week?: number; location?: "home" | "gym" }) => api<WorkoutPlan>("/workouts", { method: "POST", body, locale }),
    onSuccess: (plan) => {
      qc.setQueriesData({ queryKey: ["workout", "latest"] }, plan);
      qc.invalidateQueries({ queryKey: ["workout", "latest"] });
    },
  });
}

/** "Done" ticks are kept on this device only, per plan. */
export function doneKey(planId: number) {
  return `solidfit:workout-done:${planId}`;
}
