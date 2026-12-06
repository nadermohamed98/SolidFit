import { HEALTH_FLAGS, type HealthFlag, type PreferenceType, type Profile, type ProfilePayload } from "@/lib/profile";

export type BodyForm = {
  measured_on: string;
  weight_kg: number | null;
  skeletal_muscle_mass_kg: number | null;
  body_fat_mass_kg: number | null;
  body_fat_percent: number | null;
  visceral_fat_level: number | null;
  bmr_kcal: number | null;
  total_body_water_l: number | null;
  inbody_score: number | null;
};

export type HealthForm = Record<HealthFlag, boolean> & {
  medications: string;
  other_allergies: string;
  notes: string;
  consult_acknowledged: boolean;
};

export type OnboardingForm = Omit<Profile, "onboarding_completed_at"> & {
  name: string;
  body: BodyForm;
  /** True when the user edited the body step, so a new scan is saved. */
  bodyDirty: boolean;
  health: HealthForm;
  prefs: Record<PreferenceType, number[]>;
};

export type Errors = Record<string, string | undefined>;

export type StepProps = {
  form: OnboardingForm;
  set: (patch: Partial<OnboardingForm>) => void;
  errors: Errors;
};

export const today = () => new Date().toISOString().slice(0, 10);

export function formFromPayload(p: ProfilePayload): OnboardingForm {
  const pr = p.profile;
  const scan = p.latest_inbody;
  const h = p.health;

  return {
    name: p.name ?? "",
    sex: pr?.sex ?? null,
    birthdate: pr?.birthdate ?? null,
    height_cm: pr?.height_cm ?? null,
    activity_level: pr?.activity_level ?? null,
    goal: pr?.goal ?? null,
    target_weight_kg: pr?.target_weight_kg ?? null,
    training_days_per_week: pr?.training_days_per_week ?? null,
    training_location: pr?.training_location ?? null,
    meals_per_day: pr?.meals_per_day ?? 3,
    monthly_food_budget_egp: pr?.monthly_food_budget_egp ?? 4000,
    body: {
      measured_on: scan?.measured_on ?? today(),
      weight_kg: scan?.weight_kg ?? null,
      skeletal_muscle_mass_kg: scan?.skeletal_muscle_mass_kg ?? null,
      body_fat_mass_kg: scan?.body_fat_mass_kg ?? null,
      body_fat_percent: scan?.body_fat_percent ?? null,
      visceral_fat_level: scan?.visceral_fat_level ?? null,
      bmr_kcal: scan?.bmr_kcal ?? null,
      total_body_water_l: scan?.total_body_water_l ?? null,
      inbody_score: scan?.inbody_score ?? null,
    },
    bodyDirty: !scan,
    health: {
      ...(Object.fromEntries(HEALTH_FLAGS.map((f) => [f, h?.[f] ?? false])) as Record<HealthFlag, boolean>),
      medications: h?.medications ?? "",
      other_allergies: h?.other_allergies ?? "",
      notes: h?.notes ?? "",
      consult_acknowledged: h?.consult_acknowledged ?? false,
    },
    prefs: {
      like: p.food_preferences.like ?? [],
      dislike: p.food_preferences.dislike ?? [],
      allergy: p.food_preferences.allergy ?? [],
    },
  };
}

export function healthNeedsCaution(h: HealthForm) {
  return HEALTH_FLAGS.some((f) => h[f]) || h.medications.trim() !== "";
}

export function ageFrom(birthdate: string | null) {
  if (!birthdate) return null;
  const b = new Date(birthdate);
  const now = new Date();
  let age = now.getFullYear() - b.getFullYear();
  if (now.getMonth() < b.getMonth() || (now.getMonth() === b.getMonth() && now.getDate() < b.getDate())) age--;
  return age;
}
