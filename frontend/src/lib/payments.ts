"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { useLocale } from "next-intl";
import { api } from "./api";
import type { PlanPrice } from "./billing";

export type PaymentStatus = "pending" | "approved" | "rejected" | "cancelled";

export type PaymentRequest = {
  id: number;
  status: PaymentStatus;
  plan: string | null;
  /** The length bought, e.g. "Yearly". */
  option: string | null;
  amount_egp: number;
  days: number;
  reference: string;
  sender_name: string;
  rejection_reason: string | null;
  created_at: string;
  reviewed_at: string | null;
};

/** The payment shown in the member's header and dashboard (`/me`). */
export type MemberPayment = Pick<PaymentRequest, "id" | "status" | "rejection_reason" | "created_at" | "reviewed_at">;

export type Checkout = {
  available: boolean;
  plan: { key: string; name: string };
  prices: PlanPrice[];
  instapay: { address: string | null; phone: string | null; account_name: string | null; link: string | null; instructions: string | null } | null;
  reference: string;
  review_hours: number;
  requests: PaymentRequest[];
};

export function useCheckout(plan = "pro") {
  const locale = useLocale();
  return useQuery({
    queryKey: ["checkout", plan, locale],
    queryFn: () => api<Checkout>(`/payments/checkout?plan=${plan}`, { locale }),
    // While a payment waits, check now and then so approval shows up without a reload.
    refetchInterval: (q) => (q.state.data?.requests.some((r) => r.status === "pending") ? 60_000 : false),
  });
}

function useInvalidateBilling() {
  const qc = useQueryClient();
  return () => {
    qc.invalidateQueries({ queryKey: ["checkout"] });
    qc.invalidateQueries({ queryKey: ["me"] });
  };
}

export function useSubmitPayment() {
  const locale = useLocale();
  const done = useInvalidateBilling();
  return useMutation({
    mutationFn: (input: { price: string; screenshot: File; sender_name: string; sender_account?: string }) => {
      const form = new FormData();
      form.append("price", input.price);
      form.append("screenshot", input.screenshot);
      form.append("sender_name", input.sender_name);
      if (input.sender_account) form.append("sender_account", input.sender_account);
      return api<PaymentRequest>("/payments", { method: "POST", body: form, locale });
    },
    onSuccess: done,
  });
}

export function useCancelPayment() {
  const locale = useLocale();
  const done = useInvalidateBilling();
  return useMutation({
    mutationFn: (id: number) => api<PaymentRequest>(`/payments/${id}/cancel`, { method: "POST", locale }),
    onSuccess: done,
  });
}
