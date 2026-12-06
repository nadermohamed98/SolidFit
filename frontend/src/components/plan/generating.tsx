"use client";

import { useEffect, useState } from "react";
import { AnimatePresence, motion } from "framer-motion";
import { useTranslations } from "next-intl";
import { Calculator, Check, Heart, Scale, Wallet, Loader2 } from "lucide-react";
import { cn } from "@/lib/utils";

const STEPS = [
  { key: "calculating", icon: Calculator },
  { key: "choosing", icon: Heart },
  { key: "balancing", icon: Scale },
  { key: "budget", icon: Wallet },
] as const;

/**
 * Animated progress while the plan is generated on the server. The steps advance on a timer
 * (the real work is one AI call plus checks), and stay on the last step until the plan is ready.
 */
export function Generating() {
  const t = useTranslations("plan.generating");
  const [step, setStep] = useState(0);

  useEffect(() => {
    const id = setInterval(() => setStep((s) => Math.min(s + 1, STEPS.length - 1)), 7000);
    return () => clearInterval(id);
  }, []);

  return (
    <motion.section initial={{ opacity: 0, scale: 0.97 }} animate={{ opacity: 1, scale: 1 }} className="glass relative overflow-hidden rounded-2xl p-8 text-center sm:p-10">
      <motion.div
        aria-hidden
        className="pointer-events-none absolute -top-24 start-1/2 size-72 -translate-x-1/2 rounded-full bg-primary/20 blur-3xl rtl:translate-x-1/2"
        animate={{ scale: [1, 1.15, 1], opacity: [0.6, 1, 0.6] }}
        transition={{ duration: 4, repeat: Infinity }}
      />
      <div className="relative mx-auto mb-6 grid size-20 place-items-center">
        <motion.span
          className="absolute inset-0 rounded-full border-4 border-primary/20 border-t-primary"
          animate={{ rotate: 360 }}
          transition={{ duration: 1.4, repeat: Infinity, ease: "linear" }}
        />
        <AnimatePresence mode="wait">
          <motion.span key={step} initial={{ opacity: 0, scale: 0.6 }} animate={{ opacity: 1, scale: 1 }} exit={{ opacity: 0, scale: 0.6 }}>
            {(() => {
              const Icon = STEPS[step].icon;
              return <Icon className="size-8 text-primary-light" />;
            })()}
          </motion.span>
        </AnimatePresence>
      </div>

      <h2 className="relative text-2xl font-bold">{t("title")}</h2>
      <p className="relative mt-2 text-sm text-muted">{t("subtitle")}</p>

      <ol className="relative mx-auto mt-8 max-w-sm space-y-3 text-start">
        {STEPS.map((s, i) => (
          <motion.li
            key={s.key}
            initial={{ opacity: 0, x: -10 }}
            animate={{ opacity: 1, x: 0 }}
            transition={{ delay: i * 0.1 }}
            className={cn("flex items-center gap-3 text-sm transition", i <= step ? "text-fg" : "text-muted/50")}
          >
            <span
              className={cn(
                "grid size-6 shrink-0 place-items-center rounded-full border",
                i < step && "border-primary bg-primary text-on-primary",
                i === step && "border-primary",
                i > step && "border-border",
              )}
            >
              {i < step ? <Check className="size-3.5" /> : i === step ? <Loader2 className="size-3.5 animate-spin text-primary-light" /> : null}
            </span>
            {t(`steps.${s.key}`)}
          </motion.li>
        ))}
      </ol>
    </motion.section>
  );
}
