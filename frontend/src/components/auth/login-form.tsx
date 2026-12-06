"use client";

import { startRouteProgress } from "@/components/route-progress";
import { useEffect, useMemo, useRef, useState } from "react";
import { AnimatePresence, motion } from "framer-motion";
import { useLocale, useTranslations } from "next-intl";
import { useQuery } from "@tanstack/react-query";
import { Loader2, MessageCircle, MessageSquareText, ArrowLeft } from "lucide-react";
import { api, ApiError } from "@/lib/api";
import { useSetMe, type Me } from "@/lib/auth";
import { useRouter } from "@/i18n/navigation";
import { cn } from "@/lib/utils";

type Channel = "whatsapp" | "sms";
type PublicConfig = { otp: { channels: Channel[]; length: number } };

const slide = {
  initial: { opacity: 0, x: 40 },
  animate: { opacity: 1, x: 0, transition: { duration: 0.35 } },
  exit: { opacity: 0, x: -40, transition: { duration: 0.2 } },
};

function firstError(e: unknown, fallback: string) {
  if (e instanceof ApiError) return Object.values(e.errors)[0]?.[0] ?? e.message;
  return fallback;
}

export function LoginForm() {
  const t = useTranslations("auth");
  const locale = useLocale();
  const router = useRouter();
  const setMe = useSetMe();

  const { data: config } = useQuery({ queryKey: ["config"], queryFn: () => api<PublicConfig>("/config", { locale }) });
  const channels = useMemo<Channel[]>(() => config?.otp.channels ?? ["whatsapp", "sms"], [config]);
  const length = config?.otp.length ?? 6;

  const [step, setStep] = useState<"phone" | "code">("phone");
  const [phone, setPhone] = useState("");
  const [normalized, setNormalized] = useState("");
  const [channel, setChannel] = useState<Channel>("whatsapp");
  const [code, setCode] = useState("");
  const [cooldown, setCooldown] = useState(0);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const codeRef = useRef<HTMLInputElement>(null);

  useEffect(() => {
    if (!channels.includes(channel) && channels[0]) setChannel(channels[0]);
  }, [channels, channel]);

  useEffect(() => {
    if (cooldown <= 0) return;
    const id = setTimeout(() => setCooldown((c) => c - 1), 1000);
    return () => clearTimeout(id);
  }, [cooldown]);

  async function sendCode(e?: React.FormEvent) {
    e?.preventDefault();
    setBusy(true);
    setError(null);
    try {
      const res = await api<{ phone: string; resend_in: number }>("/auth/otp/request", {
        method: "POST",
        body: { phone, channel },
        locale,
      });
      setNormalized(res.phone);
      setCooldown(res.resend_in);
      setStep("code");
      setTimeout(() => codeRef.current?.focus(), 350);
    } catch (err) {
      setError(firstError(err, t("genericError")));
    } finally {
      setBusy(false);
    }
  }

  async function verify(value = code) {
    if (value.length !== length) return;
    setBusy(true);
    setError(null);
    try {
      const me = await api<Me>("/auth/otp/verify", { method: "POST", body: { phone: normalized, code: value }, locale });
      setMe(me);
      // Back to the page that sent them here (only pages inside the app), in the language they chose last time.
      const next = new URLSearchParams(window.location.search).get("next");
      const target = next && /^\/app(\/|\?|$)/.test(next) ? next : "/app";
      startRouteProgress();
      router.replace(target, { locale: me.locale ?? locale });
    } catch (err) {
      setError(firstError(err, t("genericError")));
      setCode("");
      setBusy(false);
    }
  }

  return (
    <div className="glass w-full max-w-md overflow-hidden rounded-2xl p-8 shadow-2xl">
      <AnimatePresence mode="wait">
        {step === "phone" ? (
          <motion.form key="phone" {...slide} onSubmit={sendCode} className="space-y-6">
            <div>
              <h1 className="text-2xl font-bold">{t("title")}</h1>
              <p className="mt-2 text-sm text-muted">{t("subtitle")}</p>
            </div>

            <label className="block space-y-2">
              <span className="text-sm font-medium">{t("phone")}</span>
              <input
                type="tel"
                inputMode="tel"
                autoComplete="tel"
                dir="ltr"
                required
                value={phone}
                onChange={(e) => setPhone(e.target.value)}
                placeholder="010 1234 5678"
                className="w-full rounded-xl border border-border bg-bg px-4 py-3 text-lg tracking-wide outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/30"
              />
              <span className="block text-xs text-muted">{t("phoneHint")}</span>
            </label>

            <div className="space-y-2">
              <span className="text-sm font-medium">{t("channel")}</span>
              <div className="grid grid-cols-2 gap-3">
                {(["whatsapp", "sms"] as const).map((c) => {
                  const enabled = channels.includes(c);
                  const Icon = c === "whatsapp" ? MessageCircle : MessageSquareText;
                  return (
                    <button
                      key={c}
                      type="button"
                      disabled={!enabled}
                      onClick={() => setChannel(c)}
                      className={cn(
                        "flex items-center justify-center gap-2 rounded-xl border px-4 py-3 text-sm font-medium transition",
                        channel === c ? "border-primary bg-primary/15 text-fg" : "border-border text-muted hover:text-fg",
                        !enabled && "cursor-not-allowed opacity-40",
                      )}
                    >
                      <Icon className={cn("size-4", c === "whatsapp" && "text-success")} />
                      {t(c)}
                    </button>
                  );
                })}
              </div>
            </div>

            {error && <p className="rounded-lg bg-danger/10 px-3 py-2 text-sm text-danger">{error}</p>}

            <button
              disabled={busy || !phone}
              className="flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-primary to-secondary py-3.5 font-semibold text-on-primary transition hover:opacity-90 disabled:opacity-50"
            >
              {busy && <Loader2 className="size-4 animate-spin" />}
              {t("send")}
            </button>
          </motion.form>
        ) : (
          <motion.div key="code" {...slide} className="space-y-6">
            <button
              type="button"
              onClick={() => { setStep("phone"); setError(null); setCode(""); }}
              className="flex items-center gap-1 text-sm text-muted hover:text-fg"
            >
              <ArrowLeft className="size-4 rtl:rotate-180" /> {t("changePhone")}
            </button>
            <div>
              <h1 className="text-2xl font-bold">{t("codeTitle")}</h1>
              <p className="mt-2 text-sm text-muted">
                {t("codeSent", { length })}{" "}
                <span dir="ltr" className="font-medium text-subtle">{normalized}</span>
              </p>
            </div>

            <input
              ref={codeRef}
              value={code}
              onChange={(e) => {
                const v = e.target.value.replace(/\D/g, "").slice(0, length);
                setCode(v);
                if (v.length === length) verify(v);
              }}
              inputMode="numeric"
              autoComplete="one-time-code"
              dir="ltr"
              maxLength={length}
              placeholder={"•".repeat(length)}
              className="w-full rounded-xl border border-border bg-bg px-4 py-4 text-center font-mono text-3xl tracking-[0.6em] outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/30"
            />

            {error && <p className="rounded-lg bg-danger/10 px-3 py-2 text-sm text-danger">{error}</p>}

            <button
              onClick={() => verify()}
              disabled={busy || code.length !== length}
              className="flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-primary to-secondary py-3.5 font-semibold text-on-primary transition hover:opacity-90 disabled:opacity-50"
            >
              {busy && <Loader2 className="size-4 animate-spin" />}
              {t("verify")}
            </button>

            <button
              type="button"
              disabled={cooldown > 0 || busy}
              onClick={() => sendCode()}
              className="w-full text-sm text-muted transition hover:text-fg disabled:hover:text-muted"
            >
              {cooldown > 0 ? t("resendIn", { seconds: cooldown }) : t("resend")}
            </button>
          </motion.div>
        )}
      </AnimatePresence>
    </div>
  );
}
