"use client";

import { useState } from "react";
import { motion } from "framer-motion";
import { useLocale, useTranslations } from "next-intl";
import { ShieldCheck, ExternalLink, Loader2 } from "lucide-react";
import { api } from "@/lib/api";
import { useSetMe, type Me } from "@/lib/auth";
import { Link } from "@/i18n/navigation";

/** Blocks the app until the user accepts every current legal document. */
export function LegalGate({ me }: { me: Me }) {
  const t = useTranslations("legal");
  const locale = useLocale();
  const setMe = useSetMe();
  const [agreeAll, setAgreeAll] = useState(false);
  const [agreeMedical, setAgreeMedical] = useState(false);
  const [busy, setBusy] = useState(false);

  const isUpdate = me.has_accepted_legal_before;
  const needsMedical = me.pending_legal.some((d) => d.type === "disclaimer");

  async function accept() {
    setBusy(true);
    try {
      await api("/legal/accept", { method: "POST", body: { document_ids: me.pending_legal.map((d) => d.id) }, locale });
      setMe({ ...me, has_accepted_legal_before: true, pending_legal: [] });
    } finally {
      setBusy(false);
    }
  }

  return (
    <main className="grid min-h-screen place-items-center px-6 py-16">
      <motion.div
        initial={{ opacity: 0, y: 24 }}
        animate={{ opacity: 1, y: 0 }}
        className="glass w-full max-w-xl space-y-6 rounded-2xl p-8 shadow-2xl"
      >
        <div className="flex items-start gap-4">
          <span className="grid size-12 shrink-0 place-items-center rounded-xl bg-primary/15">
            <ShieldCheck className="size-6 text-primary-light" />
          </span>
          <div>
            <h1 className="text-2xl font-bold">{t("gateTitle")}</h1>
            <p className="mt-1 text-sm text-muted">{isUpdate ? t("gateUpdated") : t("gateSubtitle")}</p>
          </div>
        </div>

        <ul className="divide-y divide-border/60 rounded-xl border border-border/60">
          {me.pending_legal.map((doc) => (
            <li key={doc.id} className="flex items-center justify-between gap-4 px-4 py-3">
              <span className="font-medium">{doc.title}</span>
              <Link
                href={`/legal/${doc.type}`}
                target="_blank"
                className="flex items-center gap-1 text-sm text-primary-light hover:underline"
              >
                {t("read")} <ExternalLink className="size-3.5" />
              </Link>
            </li>
          ))}
        </ul>

        <div className="space-y-3 text-sm">
          {needsMedical && (
            <label className="flex cursor-pointer gap-3 rounded-xl border border-warning/30 bg-warning/5 p-4">
              <input type="checkbox" checked={agreeMedical} onChange={(e) => setAgreeMedical(e.target.checked)} className="mt-0.5 size-4 accent-primary" />
              <span className="text-subtle">{t("agreeMedical")}</span>
            </label>
          )}
          <label className="flex cursor-pointer gap-3 p-1">
            <input type="checkbox" checked={agreeAll} onChange={(e) => setAgreeAll(e.target.checked)} className="mt-0.5 size-4 accent-primary" />
            <span className="text-subtle">{t("agreeAll")}</span>
          </label>
        </div>

        <button
          onClick={accept}
          disabled={!agreeAll || (needsMedical && !agreeMedical) || busy}
          className="flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-primary to-secondary py-3.5 font-semibold text-on-primary transition hover:opacity-90 disabled:opacity-40"
        >
          {busy && <Loader2 className="size-4 animate-spin" />}
          {t("accept")}
        </button>
      </motion.div>
    </main>
  );
}
