"use client";

import { useQuery, useQueryClient } from "@tanstack/react-query";
import { useLocale } from "next-intl";
import { api, ApiError } from "./api";
import type { FeatureKey, FeatureState, MemberPlan } from "./billing";
import type { MemberPayment } from "./payments";

export type PendingLegal = { id: number; type: string; version: number; title: string };

export type Me = {
  id: number;
  name: string | null;
  phone: string;
  locale: "ar" | "en";
  onboarded: boolean;
  plan: MemberPlan;
  features: Record<FeatureKey, FeatureState>;
  /** A payment waiting for review, or one answered in the last few days. */
  payment: MemberPayment | null;
  has_accepted_legal_before: boolean;
  pending_legal: PendingLegal[];
  /** Coach Bundle: set while the member has (or had, with teams left) a coach plan. */
  coach?: { active: boolean } | null;
  /** The team whose coach manages this member's plans. */
  team?: { name: string; coach_name: string | null } | null;
};

/** Current user, or null when logged out. */
export function useMe() {
  const locale = useLocale();
  return useQuery({
    queryKey: ["me", locale],
    queryFn: async () => {
      try {
        return await api<Me>("/me", { locale });
      } catch (e) {
        if (e instanceof ApiError && e.status === 401) return null;
        throw e;
      }
    },
  });
}

export function useSetMe() {
  const qc = useQueryClient();
  return (me: Me | null) => {
    qc.setQueriesData({ queryKey: ["me"] }, me);
    qc.invalidateQueries({ queryKey: ["me"] });
  };
}

/** Re-read the member (plan, quotas) after something that changes them. */
export function useRefreshMe() {
  const qc = useQueryClient();
  return () => qc.invalidateQueries({ queryKey: ["me"] });
}
