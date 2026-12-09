"use client";

import { CheckoutSkeleton } from "@/components/ui/skeleton";
import { useEffect, useRef, useState } from "react";
import { AnimatePresence, motion } from "framer-motion";
import { useLocale, useTranslations } from "next-intl";
import {
  AlertTriangle, Check, CheckCircle2, Clock, Copy, Crown, ExternalLink, ImageUp, Loader2, PauseCircle, Send, ShieldCheck, X, XCircle,
} from "lucide-react";
import { ApiError } from "@/lib/api";
import { useMe } from "@/lib/auth";
import { formatDate, formatEgp, formatNumber } from "@/lib/format";
import { useCancelPayment, useCheckout, useSubmitPayment, type Checkout, type PaymentRequest } from "@/lib/payments";
import type { PlanPrice } from "@/lib/billing";
import { inputClass } from "@/components/onboarding/fields";
import { cn } from "@/lib/utils";

const MAX_BYTES = 5 * 1024 * 1024;

function CopyRow({ label, value, mono, highlight }: { label: string; value: string; mono?: boolean; highlight?: boolean }) {
  const t = useTranslations("checkout");
  const [copied, setCopied] = useState(false);
  async function copy() {
    await navigator.clipboard.writeText(value);
    setCopied(true);
    setTimeout(() => setCopied(false), 1800);
  }
  return (
    <div className={cn("flex items-center justify-between gap-3 rounded-xl border px-4 py-3", highlight ? "border-primary/50 bg-primary/10" : "border-border bg-bg/50")}>
      <div className="min-w-0">
        <p className="text-xs text-muted">{label}</p>
        <p dir="ltr" className={cn("truncate text-start font-semibold", mono && "font-mono tracking-wider")}>{value}</p>
      </div>
      <button onClick={copy} className="flex shrink-0 items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs text-subtle transition hover:bg-card hover:text-fg" aria-label={t("copy")}>
        <AnimatePresence mode="wait" initial={false}>
          <motion.span key={copied ? "y" : "n"} initial={{ scale: 0.6, opacity: 0 }} animate={{ scale: 1, opacity: 1 }} exit={{ scale: 0.6, opacity: 0 }}>
            {copied ? <Check className="size-4 text-success" /> : <Copy className="size-4" />}
          </motion.span>
        </AnimatePresence>
        {copied ? t("copied") : t("copy")}
      </button>
    </div>
  );
}

function Step({ n, title, children, done }: { n: number; title: string; children: React.ReactNode; done?: boolean }) {
  const locale = useLocale();
  return (
    <motion.section initial={{ opacity: 0, y: 16 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: n * 0.08 }} className="glass rounded-2xl p-5 sm:p-6">
      <h2 className="mb-4 flex items-center gap-3 font-semibold">
        <span className={cn("grid size-8 place-items-center rounded-full text-sm font-bold", done ? "bg-success text-on-primary" : "bg-primary text-on-primary")}>
          {done ? <Check className="size-4" /> : formatNumber(n, locale)}
        </span>
        {title}
      </h2>
      {children}
    </motion.section>
  );
}

function SendMoney({ data, price }: { data: Checkout; price: PlanPrice }) {
  const t = useTranslations("checkout");
  const locale = useLocale();
  const pay = data.instapay!;
  return (
    <Step n={2} title={t("step1", { amount: formatEgp(price.price_egp, locale) })}>
      <div className="space-y-3">
        {pay.address && <CopyRow label={t("address")} value={pay.address} />}
        {pay.phone && <CopyRow label={t("phone")} value={pay.phone} mono />}
        <CopyRow label={t("amount")} value={String(price.price_egp)} mono />
        <CopyRow label={t("reference")} value={data.reference} mono highlight />
        <p className="text-xs text-muted">{t("referenceHelp")}</p>
        {pay.account_name && (
          <p className="flex items-center gap-2 text-sm text-subtle">
            <ShieldCheck className="size-4 text-success" /> {t("accountName", { name: pay.account_name })}
          </p>
        )}
        {pay.instructions && <p className="whitespace-pre-line rounded-xl bg-bg/50 p-3 text-sm text-subtle">{pay.instructions}</p>}
        {pay.link && (
          <a href={pay.link} target="_blank" rel="noopener noreferrer" className="inline-flex items-center gap-2 rounded-xl border border-border px-4 py-2.5 text-sm font-medium transition hover:border-primary/60">
            <ExternalLink className="size-4" /> {t("openInstapay")}
          </a>
        )}
      </div>
    </Step>
  );
}

function UploadReceipt({ data, price }: { data: Checkout; price: PlanPrice }) {
  const t = useTranslations("checkout");
  const loc = useLocale();
  const { data: me } = useMe();
  const submit = useSubmitPayment();
  const inputRef = useRef<HTMLInputElement>(null);
  const [file, setFile] = useState<File | null>(null);
  const [preview, setPreview] = useState<string | null>(null);
  const [drag, setDrag] = useState(false);
  const [fileError, setFileError] = useState<string | null>(null);
  const [senderName, setSenderName] = useState(me?.name ?? "");
  const [senderAccount, setSenderAccount] = useState("");

  useEffect(() => {
    if (!file) return setPreview(null);
    const url = URL.createObjectURL(file);
    setPreview(url);
    return () => URL.revokeObjectURL(url);
  }, [file]);

  function pick(f: File | undefined) {
    if (!f) return;
    if (!["image/jpeg", "image/png", "image/webp"].includes(f.type)) return setFileError(t("errors.type"));
    if (f.size > MAX_BYTES) return setFileError(t("errors.size"));
    setFileError(null);
    setFile(f);
  }

  const err = submit.error instanceof ApiError ? submit.error : null;
  const fieldError = (k: string) => err?.errors[k]?.[0];
  const generalError = submit.error && !err?.errors.screenshot && !err?.errors.sender_name ? (err?.message ?? t("errors.generic")) : null;
  const canSend = !!file && senderName.trim().length >= 2 && !submit.isPending;

  return (
    <Step n={3} title={t("step2")}>
      <form
        onSubmit={(e) => {
          e.preventDefault();
          if (file) submit.mutate({ price: price.key, screenshot: file, sender_name: senderName.trim(), sender_account: senderAccount.trim() || undefined });
        }}
        className="space-y-4"
      >
        <button
          type="button"
          onClick={() => inputRef.current?.click()}
          onDragOver={(e) => (e.preventDefault(), setDrag(true))}
          onDragLeave={() => setDrag(false)}
          onDrop={(e) => {
            e.preventDefault();
            setDrag(false);
            pick(e.dataTransfer.files[0]);
          }}
          className={cn(
            "relative grid min-h-44 w-full place-items-center overflow-hidden rounded-2xl border-2 border-dashed p-4 text-center transition",
            drag ? "border-primary bg-primary/10" : "border-border hover:border-primary/60",
          )}
        >
          {preview ? (
            <>
              {/* eslint-disable-next-line @next/next/no-img-element -- local blob preview */}
              <img src={preview} alt={t("receiptAlt")} className="max-h-72 rounded-lg object-contain" />
              <span className="absolute bottom-3 rounded-full bg-bg/80 px-3 py-1 text-xs backdrop-blur">{t("changeImage")}</span>
            </>
          ) : (
            <span className="space-y-2 text-sm text-muted">
              <motion.span animate={{ y: [0, -6, 0] }} transition={{ repeat: Infinity, duration: 2 }} className="mx-auto block w-max">
                <ImageUp className="size-9 text-primary-light" />
              </motion.span>
              <span className="block font-medium text-subtle">{t("dropHere")}</span>
              <span className="block text-xs">{t("fileHint")}</span>
            </span>
          )}
        </button>
        <input ref={inputRef} type="file" accept="image/jpeg,image/png,image/webp" className="hidden" onChange={(e) => pick(e.target.files?.[0])} />
        {(fileError || fieldError("screenshot")) && <p className="text-sm text-danger">{fileError ?? fieldError("screenshot")}</p>}

        <div className="grid gap-4 sm:grid-cols-2">
          <label className="space-y-1.5">
            <span className="text-sm font-medium">{t("senderName")}</span>
            <input value={senderName} onChange={(e) => setSenderName(e.target.value)} maxLength={100} className={inputClass} placeholder={t("senderNamePh")} />
            {fieldError("sender_name") && <span className="block text-xs text-danger">{fieldError("sender_name")}</span>}
          </label>
          <label className="space-y-1.5">
            <span className="text-sm font-medium">
              {t("senderAccount")} <span className="text-xs font-normal text-muted">({t("optional")})</span>
            </span>
            <input value={senderAccount} onChange={(e) => setSenderAccount(e.target.value)} maxLength={100} dir="ltr" className={inputClass} placeholder="name@instapay" />
          </label>
        </div>

        {generalError && <p className="rounded-xl bg-danger/10 p-3 text-sm text-danger">{generalError}</p>}

        <motion.button
          whileTap={canSend ? { scale: 0.97 } : undefined}
          disabled={!canSend}
          className="flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-primary to-secondary px-6 py-3.5 font-semibold text-on-primary shadow-lg shadow-primary/20 transition hover:opacity-90 disabled:cursor-not-allowed disabled:opacity-50"
        >
          {submit.isPending ? <Loader2 className="size-4 animate-spin" /> : <Send className="size-4 rtl:-scale-x-100" />}
          {t("submit")}
        </motion.button>
        <p className="text-center text-xs text-muted">{t("reviewPromise", { hours: formatNumber(data.review_hours, loc) })}</p>
      </form>
    </Step>
  );
}

/** Monthly / 6 months / yearly: the length the member pays for. */
function PickLength({ prices, selected, onSelect }: { prices: PlanPrice[]; selected: string; onSelect: (key: string) => void }) {
  const t = useTranslations("checkout");
  const loc = useLocale();
  const best = prices.reduce((a, b) => (b.savings_percent > a.savings_percent ? b : a), prices[0]);
  return (
    <Step n={1} title={t("pickLength")}>
      <div role="radiogroup" className="grid gap-3 sm:grid-cols-3">
        {prices.map((p) => {
          const active = p.key === selected;
          return (
            <button
              key={p.key}
              role="radio"
              aria-checked={active}
              onClick={() => onSelect(p.key)}
              className={cn(
                "relative rounded-2xl border p-4 text-start transition",
                active ? "border-primary bg-primary/10 shadow-lg shadow-primary/10" : "border-border hover:border-primary/50",
              )}
            >
              {p.savings_percent > 0 && (
                <span className={cn("absolute -top-2.5 end-3 rounded-full px-2 py-0.5 text-[11px] font-bold", p.key === best.key ? "bg-gradient-to-r from-primary to-secondary text-on-primary" : "bg-card text-primary-light")}>
                  {t("save", { percent: formatNumber(p.savings_percent, loc) })}
                </span>
              )}
              <span className="flex items-center justify-between">
                <span className="font-semibold">{p.name}</span>
                <span className={cn("grid size-5 place-items-center rounded-full border", active ? "border-primary bg-primary text-on-primary" : "border-border")}>
                  {active && <Check className="size-3" />}
                </span>
              </span>
              <span className="mt-2 block text-xl font-extrabold">{formatEgp(p.price_egp, loc)}</span>
              <span className="block text-xs text-muted">
                {p.duration_days > 31 ? t("perMonth", { price: formatEgp(p.monthly_egp, loc) }) : t("forDays", { days: formatNumber(p.duration_days, loc) })}
              </span>
            </button>
          );
        })}
      </div>
    </Step>
  );
}

/** Shown while the receipt waits for an admin. */
function Waiting({ request, hours }: { request: PaymentRequest; hours: number }) {
  const t = useTranslations("checkout");
  const loc = useLocale();
  const cancel = useCancelPayment();
  return (
    <motion.div initial={{ opacity: 0, scale: 0.97 }} animate={{ opacity: 1, scale: 1 }} className="glass space-y-5 rounded-2xl p-6 text-center sm:p-8">
      <div className="relative mx-auto grid size-20 place-items-center">
        <motion.span className="absolute inset-0 rounded-full border-2 border-warning/40" animate={{ scale: [1, 1.35], opacity: [0.8, 0] }} transition={{ repeat: Infinity, duration: 1.8 }} />
        <span className="grid size-16 place-items-center rounded-full bg-warning/15 text-warning">
          <Clock className="size-8" />
        </span>
      </div>
      <div>
        <h2 className="text-xl font-bold">{t("waitingTitle")}</h2>
        <p className="mt-1 text-sm text-muted">{t("waitingSub", { hours: formatNumber(hours, loc) })}</p>
      </div>
      <dl className="mx-auto grid max-w-sm grid-cols-2 gap-3 text-start text-sm">
        <div className="rounded-xl bg-bg/50 p-3">
          <dt className="text-xs text-muted">{t("amount")}</dt>
          <dd className="font-semibold">{formatEgp(request.amount_egp, loc)}</dd>
        </div>
        <div className="rounded-xl bg-bg/50 p-3">
          <dt className="text-xs text-muted">{t("sentAt")}</dt>
          <dd className="font-semibold">{formatDate(request.created_at, loc, "short", true)}</dd>
        </div>
      </dl>
      <button
        onClick={() => cancel.mutate(request.id)}
        disabled={cancel.isPending}
        className="inline-flex items-center gap-1.5 text-xs text-muted underline-offset-4 hover:text-danger hover:underline"
      >
        {cancel.isPending ? <Loader2 className="size-3.5 animate-spin" /> : <X className="size-3.5" />} {t("cancel")}
      </button>
    </motion.div>
  );
}

function History({ requests }: { requests: PaymentRequest[] }) {
  const t = useTranslations("checkout");
  const loc = useLocale();
  if (!requests.length) return null;
  const icon = { pending: Clock, approved: CheckCircle2, rejected: XCircle, cancelled: X } as const;
  const color = { pending: "text-warning", approved: "text-success", rejected: "text-danger", cancelled: "text-muted" } as const;
  return (
    <section className="space-y-3">
      <h2 className="text-sm font-semibold uppercase tracking-wide text-muted">{t("history")}</h2>
      <ul className="glass divide-y divide-border/50 rounded-2xl px-5">
        {requests.map((r) => {
          const Icon = icon[r.status];
          return (
            <li key={r.id} className="flex items-center gap-3 py-3 text-sm">
              <Icon className={cn("size-5 shrink-0", color[r.status])} />
              <div className="min-w-0 flex-1">
                <p className="font-medium">
                  {r.plan}
                  {r.option && <> · {r.option}</>} · {formatEgp(r.amount_egp, loc)}
                </p>
                <p className="text-xs text-muted">
                  {formatDate(r.created_at, loc, "medium")}
                  {r.rejection_reason && <> · {r.rejection_reason}</>}
                </p>
              </div>
              <span className={cn("shrink-0 text-xs font-medium", color[r.status])}>{t(`status.${r.status}`)}</span>
            </li>
          );
        })}
      </ul>
    </section>
  );
}

export function CheckoutPage() {
  const t = useTranslations("checkout");
  const loc = useLocale();
  const { data: me } = useMe();
  // The coaches page links here with ?plan=coach_25; otherwise Pro.
  const [planKey] = useState(() => (typeof window === "undefined" ? "pro" : new URLSearchParams(window.location.search).get("plan") ?? "pro"));
  const { data, isLoading, isError } = useCheckout(planKey);
  const [selected, setSelected] = useState<string | null>(null);

  // Pricing cards link here with ?option=yearly; otherwise start on the first option.
  useEffect(() => {
    if (!data?.prices.length || selected) return;
    const wanted = new URLSearchParams(window.location.search).get("option");
    setSelected(data.prices.some((p) => p.key === wanted) ? wanted : data.prices[0].key);
  }, [data, selected]);

  if (isLoading) return <CheckoutSkeleton />;
  if (isError || !data) return <p className="py-20 text-center text-danger">{t("errors.generic")}</p>;

  const price = data.prices.find((p) => p.key === selected) ?? data.prices[0];
  const pending = data.requests.find((r) => r.status === "pending");
  const lastRejected = !pending && data.requests[0]?.status === "rejected" ? data.requests[0] : null;
  // Renewing the plan they already have, rather than buying a new one.
  const isPro = me?.plan.key === data.plan.key;

  return (
    <div className="mx-auto max-w-2xl space-y-6">
      <motion.header initial={{ opacity: 0, y: -10 }} animate={{ opacity: 1, y: 0 }} className="glass relative overflow-hidden rounded-3xl p-6 sm:p-8">
        <div className="pointer-events-none absolute -end-16 -top-16 size-56 rounded-full bg-primary/20 blur-3xl" />
        <div className="relative flex flex-wrap items-center justify-between gap-4">
          <div className="flex items-center gap-4">
            <span className="grid size-14 place-items-center rounded-2xl bg-gradient-to-br from-primary to-secondary text-on-primary">
              <Crown className="size-7" />
            </span>
            <div>
              <h1 className="text-2xl font-bold">{isPro ? t("renewTitle") : t("title", { plan: data.plan.name })}</h1>
              <p className="text-sm text-muted">
                {isPro && me?.plan.ends_at ? t("renewSub", { date: formatDate(me.plan.ends_at, loc, "medium") }) : t("subtitle")}
              </p>
            </div>
          </div>
          <div className="text-end">
            <AnimatePresence mode="wait">
              <motion.p key={price.key} initial={{ opacity: 0, y: -8 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: 8 }} className="text-3xl font-extrabold">
                {formatEgp(price.price_egp, loc)}
              </motion.p>
            </AnimatePresence>
            <p className="text-xs text-muted">{price.name} · {t("forDays", { days: formatNumber(price.duration_days, loc) })}</p>
          </div>
        </div>
      </motion.header>

      {pending ? (
        <Waiting request={pending} hours={data.review_hours} />
      ) : !data.available ? (
        <div className="glass flex gap-3 rounded-2xl p-6 text-sm">
          <PauseCircle className="size-6 shrink-0 text-warning" />
          <div>
            <p className="font-semibold">{t("pausedTitle")}</p>
            <p className="mt-1 text-muted">{t("pausedSub")}</p>
          </div>
        </div>
      ) : (
        <>
          {lastRejected && (
            <div className="flex gap-3 rounded-2xl border border-danger/40 bg-danger/10 p-4 text-sm">
              <AlertTriangle className="size-5 shrink-0 text-danger" />
              <div>
                <p className="font-semibold">{t("rejectedTitle")}</p>
                {lastRejected.rejection_reason && <p className="mt-1 text-subtle">{lastRejected.rejection_reason}</p>}
                <p className="mt-1 text-muted">{t("rejectedSub")}</p>
              </div>
            </div>
          )}
          <PickLength prices={data.prices} selected={price.key} onSelect={setSelected} />
          <SendMoney data={data} price={price} />
          <UploadReceipt data={data} price={price} />
        </>
      )}

      <History requests={data.requests} />
    </div>
  );
}
