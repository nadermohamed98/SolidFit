"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { useLocale } from "next-intl";
import { api } from "./api";
import type { FeatureState } from "./billing";

export type CoachMessage = { id: number; role: "user" | "assistant"; content: string; created_at: string };
type History = { messages: CoachMessage[]; quota: FeatureState | null };

export function useCoachHistory() {
  const locale = useLocale();
  return useQuery({ queryKey: ["coach"], queryFn: () => api<History>("/coach/messages", { locale }) });
}

/** Sends a question. The question shows at once; the answer replaces the typing indicator when it arrives. */
export function useAskCoach() {
  const locale = useLocale();
  const qc = useQueryClient();
  return useMutation({
    mutationFn: (message: string) =>
      api<{ question: CoachMessage; answer: CoachMessage; quota: FeatureState | null }>("/coach/messages", { method: "POST", body: { message }, locale }),
    onMutate: async (message) => {
      await qc.cancelQueries({ queryKey: ["coach"] });
      const before = qc.getQueryData<History>(["coach"]);
      const pending: CoachMessage = { id: -Date.now(), role: "user", content: message, created_at: new Date().toISOString() };
      qc.setQueryData<History>(["coach"], (h) => ({ messages: [...(h?.messages ?? []), pending], quota: h?.quota ?? null }));
      return { before };
    },
    onError: (_e, _m, ctx) => ctx?.before && qc.setQueryData(["coach"], ctx.before),
    onSuccess: ({ question, answer, quota }) => {
      qc.setQueryData<History>(["coach"], (h) => ({
        messages: [...(h?.messages ?? []).filter((m) => m.id > 0), question, answer],
        quota,
      }));
      qc.invalidateQueries({ queryKey: ["me"] });
    },
  });
}

export function useClearCoach() {
  const locale = useLocale();
  const qc = useQueryClient();
  return useMutation({
    mutationFn: () => api("/coach/messages", { method: "DELETE", locale }),
    onSuccess: () => qc.setQueryData<History>(["coach"], (h) => ({ messages: [], quota: h?.quota ?? null })),
  });
}
