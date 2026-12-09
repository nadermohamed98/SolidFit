"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { useLocale } from "next-intl";
import { api } from "./api";

export type MealTarget = { type: MealType; share: number; kcal: number; protein_g: number };
export type MealType = "breakfast" | "lunch" | "dinner" | "snack";

export type Targets = {
  bmr: number;
  bmr_method: "katch_mcardle" | "inbody" | "mifflin_st_jeor";
  tdee: number;
  calories: number;
  protein_g: number;
  carbs_g: number;
  fat_g: number;
  fiber_g: number;
  water_ml: number;
  daily_budget_egp: number;
  weight_kg: number;
  goal: string;
  meals: MealTarget[];
  notes: string[];
  needs_caution?: boolean;
};

/** cost_egp is null when the member's plan doesn't include budget insights. */
export type Totals = { kcal: number; protein_g: number; carbs_g: number; fat_g: number; cost_egp: number | null };

export type PlanItem = {
  id?: number;
  food_id: number;
  name: string;
  category: string;
  unit: "g" | "ml";
  grams: number;
  kcal: number;
  protein_g: number;
  carbs_g: number;
  fat_g: number;
  cost_egp: number | null;
};

export type MealReason = "tasty" | "filling" | "easy" | "good_value" | "not_tasty" | "too_much" | "too_little" | "hard_to_cook" | "too_expensive" | "not_available";
export const REASONS_UP: MealReason[] = ["tasty", "filling", "easy", "good_value"];
export const REASONS_DOWN: MealReason[] = ["not_tasty", "too_much", "too_little", "hard_to_cook", "too_expensive", "not_available"];

/** The member's own rating: meals 1 (up) / -1 (down), plans 1–5 stars. */
export type Feedback = { rating: number; reasons: MealReason[]; comment: string | null };

export type PlanMeal = {
  id: number;
  type: MealType;
  name: string;
  instructions: string | null;
  items: PlanItem[];
  totals: Totals;
  /** True once the member replaced this meal. */
  swapped: boolean;
  feedback: Feedback | null;
};
export type PlanDay = { day_index: number; meals: PlanMeal[]; totals: Totals };

export type MealPlan = {
  id: number;
  status: "queued" | "generating" | "ready" | "failed";
  /** For failed plans the reason; for ready plans an optional warning such as "over_budget". */
  error: string | null;
  targets: Targets;
  /** True when costs are hidden because budget insights is a Pro feature. */
  costs_locked: boolean;
  est_weekly_cost_egp: number | null;
  model: string | null;
  created_at: string;
  completed_at: string | null;
  feedback?: Feedback | null;
  days?: PlanDay[];
  /** Coach Bundle: made by the member's coach; hidden from the member until the coach confirms it. */
  by_coach?: boolean;
  awaiting_confirmation?: boolean;
  confirmed_at?: string | null;
  coach_name?: string | null;
};

export const isGenerating = (p?: MealPlan | null) => p?.status === "queued" || p?.status === "generating";

export function useTargets() {
  const locale = useLocale();
  return useQuery({ queryKey: ["targets", locale], queryFn: () => api<Targets>("/nutrition/targets", { locale }) });
}

/** Latest plan; polls every 3 s while it is being generated. */
export function useLatestPlan() {
  const locale = useLocale();
  return useQuery({
    queryKey: ["plan", "latest", locale],
    queryFn: () => api<MealPlan | null>("/meal-plans/latest", { locale }),
    refetchInterval: (q) => (isGenerating(q.state.data) ? 3000 : false),
  });
}

export function useGeneratePlan() {
  const locale = useLocale();
  const qc = useQueryClient();
  return useMutation({
    mutationFn: () => api<MealPlan>("/meal-plans", { method: "POST", locale }),
    onSuccess: (plan) => {
      qc.setQueriesData({ queryKey: ["plan", "latest"] }, plan);
      qc.invalidateQueries({ queryKey: ["plan", "latest"] });
      qc.invalidateQueries({ queryKey: ["me"] }); // quota used
    },
  });
}

export type GroceryItem = {
  food_id: number;
  name: string;
  category: string;
  unit: "g" | "ml";
  /** Exact amount the plan uses over the week. */
  needed: number;
  /** Rounded up to an amount you can buy. */
  amount: number;
  cost_egp: number;
  price_estimated: boolean;
};

export type GroceryList = {
  plan_id: number;
  total_cost_egp: number;
  categories: { category: string; items: GroceryItem[] }[];
};

/** Pro only: the server answers 403 upgrade_required for Free members, so only call it when enabled. */
export function useGroceryList(planId: number | undefined, enabled: boolean) {
  const locale = useLocale();
  return useQuery({
    queryKey: ["grocery", planId, locale],
    queryFn: () => api<GroceryList>(`/meal-plans/${planId}/grocery-list`, { locale }),
    enabled: enabled && !!planId,
  });
}


export type SwapHint = "any" | "protein" | "cheaper" | "quicker";

/** Replace one meal with an AI suggestion (Pro). The server answers with the whole updated plan. */
export function useSwapMeal(planId: number) {
  const locale = useLocale();
  const qc = useQueryClient();
  return useMutation({
    mutationFn: ({ mealId, hint }: { mealId: number; hint: SwapHint }) =>
      api<MealPlan>(`/meal-plans/${planId}/meals/${mealId}/swap`, { method: "POST", body: { hint }, locale }),
    onSuccess: (plan) => {
      qc.setQueriesData({ queryKey: ["plan", "latest"] }, plan);
      qc.invalidateQueries({ queryKey: ["grocery", planId] });
      qc.invalidateQueries({ queryKey: ["me"] });
    },
  });
}

/** Rate a meal (rating 0 removes the rating). Updates the cached plan in place. */
export function useRateMeal(planId: number) {
  const locale = useLocale();
  const qc = useQueryClient();
  return useMutation({
    mutationFn: ({ mealId, ...body }: { mealId: number; rating: number; reasons?: MealReason[]; comment?: string | null }) =>
      api<Feedback | null>(`/meal-plans/${planId}/meals/${mealId}/feedback`, { method: "PUT", body, locale }),
    onSuccess: (feedback, { mealId }) => {
      qc.setQueriesData<MealPlan | null>({ queryKey: ["plan", "latest"] }, (plan) =>
        plan?.days
          ? { ...plan, days: plan.days.map((d) => ({ ...d, meals: d.meals.map((m) => (m.id === mealId ? { ...m, feedback } : m)) })) }
          : plan,
      );
    },
  });
}

export function useRatePlan(planId: number) {
  const locale = useLocale();
  const qc = useQueryClient();
  return useMutation({
    mutationFn: (body: { rating: number; comment?: string | null }) => api<Feedback>(`/meal-plans/${planId}/feedback`, { method: "PUT", body, locale }),
    onSuccess: (feedback) => qc.setQueriesData<MealPlan | null>({ queryKey: ["plan", "latest"] }, (plan) => (plan ? { ...plan, feedback } : plan)),
  });
}
