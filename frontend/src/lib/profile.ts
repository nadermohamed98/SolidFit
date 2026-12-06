"use client";

import { useQuery, useQueryClient } from "@tanstack/react-query";
import { useLocale } from "next-intl";
import { api } from "./api";

export const SEXES = ["male", "female"] as const;
export const GOALS = ["lose_fat", "maintain", "build_muscle", "recomp"] as const;
export const ACTIVITY_LEVELS = ["sedentary", "light", "moderate", "active", "very_active"] as const;
export const TRAINING_LOCATIONS = ["home", "gym"] as const;
export const HEALTH_FLAGS = [
  "pregnant_or_breastfeeding",
  "diabetes",
  "kidney_disease",
  "liver_disease",
  "heart_condition",
  "hypertension",
  "eating_disorder_history",
  "recent_surgery_or_injury",
] as const;
export const PREFERENCE_TYPES = ["like", "dislike", "allergy"] as const;

export type HealthFlag = (typeof HEALTH_FLAGS)[number];
export type PreferenceType = (typeof PREFERENCE_TYPES)[number];

export type Profile = {
  sex: (typeof SEXES)[number] | null;
  birthdate: string | null;
  height_cm: number | null;
  activity_level: (typeof ACTIVITY_LEVELS)[number] | null;
  goal: (typeof GOALS)[number] | null;
  target_weight_kg: number | null;
  training_days_per_week: number | null;
  training_location: (typeof TRAINING_LOCATIONS)[number] | null;
  meals_per_day: number;
  monthly_food_budget_egp: number | null;
  onboarding_completed_at: string | null;
};

export type InbodyScan = {
  id: number;
  measured_on: string;
  weight_kg: number;
  skeletal_muscle_mass_kg: number | null;
  body_fat_mass_kg: number | null;
  body_fat_percent: number | null;
  visceral_fat_level: number | null;
  bmr_kcal: number | null;
  total_body_water_l: number | null;
  inbody_score: number | null;
  source: "manual" | "photo";
};

export type Health = Record<HealthFlag, boolean> & {
  medications: string | null;
  other_allergies: string | null;
  notes: string | null;
  needs_caution: boolean;
  consult_acknowledged: boolean;
};

export type ProfilePayload = {
  name: string | null;
  profile: Profile | null;
  health: Health | null;
  latest_inbody: InbodyScan | null;
  food_preferences: Record<PreferenceType, number[]>;
  missing: ("name" | "profile" | "body" | "health")[];
  onboarded: boolean;
};

export type Food = {
  id: number;
  slug: string;
  category: string;
  name: string;
  kcal: number;
  protein_g: number;
  carbs_g: number;
  fat_g: number;
  unit: "g" | "ml";
  budget_tier: "low" | "medium" | "high";
};

export function useProfile() {
  const locale = useLocale();
  return useQuery({ queryKey: ["profile"], queryFn: () => api<ProfilePayload>("/profile", { locale }) });
}

export function useSetProfile() {
  const qc = useQueryClient();
  return (p: ProfilePayload) => qc.setQueryData(["profile"], p);
}

export function useFoods() {
  const locale = useLocale();
  return useQuery({
    queryKey: ["foods", locale],
    queryFn: () => api<{ categories: string[]; foods: Food[] }>("/foods", { locale }),
    staleTime: 60 * 60 * 1000,
  });
}
