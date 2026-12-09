"use client";

import { useQuery } from "@tanstack/react-query";
import { useLocale } from "next-intl";
import { api } from "./api";
import { useMe } from "./auth";

export type FeatureKey =
  | "meal_plan_generation"
  | "budget_insights"
  | "meal_swap"
  | "inbody_photo"
  | "coach_chat"
  | "personal_workouts"
  | "plan_feedback"
  | "advanced_analytics";

/** A feature as the current member can use it. Quota fields are only present for quota features. */
export type FeatureState = {
  enabled: boolean;
  /** null = unlimited */
  limit?: number | null;
  used?: number;
  /** null = unlimited */
  remaining?: number | null;
  period?: "month" | "day";
  resets_at?: string;
};

export type MemberPlan = { key: "free" | "pro" | string; name: string; ends_at: string | null; days_left: number | null };

/** One length a paid plan can be bought for (monthly, 6 months, yearly), with its price. */
export type PlanPrice = {
  key: string;
  name: string;
  price_egp: number;
  duration_days: number;
  /** What a month costs on this option. */
  monthly_egp: number;
  /** Saving per month compared with the priciest option (0 = none). */
  savings_percent: number;
};

export type PublicPlan = {
  key: string;
  name: string;
  description: string | null;
  /** Empty for Free. */
  prices: PlanPrice[];
  features: Record<FeatureKey, { enabled: boolean; limit: number | null; period: "month" | "day" | null }>;
};

/** A Coach Bundle tier: team size, monthly price and what each player gets a month. */
export type CoachPlan = {
  key: string;
  name: string;
  description: string | null;
  prices: PlanPrice[];
  players: number | null;
  per_player: { meal_plans: number | null; inbody: number | null; workouts: number | null };
};

export type PlansResponse = {
  plans: PublicPlan[];
  coach_plans?: CoachPlan[];
  features: Record<FeatureKey, { type: "switch" | "quota"; label: string; description: string }>;
};

/** The current member's access to one feature. While loading, features count as enabled to avoid a locked flash. */
export function useFeature(key: FeatureKey): FeatureState & { loading: boolean } {
  const { data: me, isLoading } = useMe();
  const state = me?.features?.[key];
  return { ...(state ?? { enabled: isLoading }), loading: isLoading };
}

export function usePlans() {
  const locale = useLocale();
  return useQuery({
    queryKey: ["plans", locale],
    queryFn: () => api<PlansResponse>("/plans", { locale }),
    staleTime: 10 * 60_000,
  });
}
