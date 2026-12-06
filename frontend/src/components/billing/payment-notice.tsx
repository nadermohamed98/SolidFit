"use client";

import { AnimatePresence, motion } from "framer-motion";
import { useTranslations } from "next-intl";
import { useState } from "react";
import { PartyPopper, X, XCircle } from "lucide-react";
import { useMe } from "@/lib/auth";
import { Link } from "@/i18n/navigation";

/** Tells the member the answer to their InstaPay payment, once, on the dashboard. */
export function PaymentNotice() {
  const t = useTranslations("checkout");
  const { data: me } = useMe();
  const payment = me?.payment;
  const key = payment ? `payment-notice:${payment.id}:${payment.status}` : null;
  // `me` only loads in the browser, so localStorage is safe to read below.
  const [hidden, setHidden] = useState(false);

  if (!payment || !key || (payment.status !== "approved" && payment.status !== "rejected")) return null;
  if (hidden || localStorage.getItem(key) === "1") return null;

  const dismiss = () => {
    localStorage.setItem(key, "1");
    setHidden(true);
  };
  const approved = payment.status === "approved";

  return (
    <AnimatePresence>
      <motion.div
        initial={{ opacity: 0, y: -12, scale: 0.98 }}
        animate={{ opacity: 1, y: 0, scale: 1 }}
        exit={{ opacity: 0 }}
        className={`relative flex items-start gap-3 overflow-hidden rounded-2xl border p-4 text-sm ${approved ? "border-primary/50 bg-primary/10" : "border-danger/40 bg-danger/10"}`}
      >
        {approved ? (
          <motion.span initial={{ rotate: -20, scale: 0.5 }} animate={{ rotate: 0, scale: 1 }} transition={{ type: "spring", stiffness: 300, damping: 12 }}>
            <PartyPopper className="size-6 text-primary-light" />
          </motion.span>
        ) : (
          <XCircle className="size-6 shrink-0 text-danger" />
        )}
        <div className="min-w-0 flex-1">
          <p className="font-semibold">{approved ? t("approvedTitle") : t("rejectedTitle")}</p>
          <p className="mt-0.5 text-subtle">{approved ? t("approvedSub") : payment.rejection_reason}</p>
          {!approved && (
            <Link href="/app/upgrade" className="mt-2 inline-block font-semibold text-primary-light hover:underline">
              {t("tryAgain")}
            </Link>
          )}
        </div>
        <button onClick={dismiss} className="rounded-full p-1 text-muted hover:text-fg" aria-label={t("dismiss")}>
          <X className="size-4" />
        </button>
      </motion.div>
    </AnimatePresence>
  );
}
