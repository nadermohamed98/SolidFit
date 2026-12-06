"use client";

import { AnimatePresence, motion, useInView } from "framer-motion";
import { useLocale, useTranslations } from "next-intl";
import { useEffect, useRef, useState } from "react";
import { Bot, Check, Languages, LineChart, ShoppingBasket, Sparkles, Wallet } from "lucide-react";
import { formatEgp } from "@/lib/format";
import { cn } from "@/lib/utils";
import { ease, SectionHeading, SpotlightCard } from "./motion";

function CardHead({ icon: Icon, title, body, soon }: { icon: typeof Bot; title: string; body: string; soon?: string }) {
  return (
    <div className="relative">
      <div className="flex items-center justify-between">
        <span className="grid size-11 place-items-center rounded-xl bg-primary/15 text-primary-light transition group-hover:scale-110 group-hover:bg-primary group-hover:text-on-primary">
          <Icon className="size-5" />
        </span>
        {soon && <span className="rounded-full border border-border px-2.5 py-1 text-[11px] text-muted">{soon}</span>}
      </div>
      <h3 className="mt-4 text-lg font-bold">{title}</h3>
      <p className="mt-1.5 text-sm leading-relaxed text-muted">{body}</p>
    </div>
  );
}

function AiDemo() {
  const t = useTranslations("landing.features.ai");
  const items = [t("item1"), t("item2"), t("item3")];
  return (
    <div className="relative mt-6 space-y-2">
      {items.map((item, i) => (
        <motion.div
          key={item}
          initial={{ opacity: 0, x: -20 }}
          whileInView={{ opacity: 1, x: 0 }}
          viewport={{ once: true }}
          transition={{ delay: 0.3 + i * 0.25, ease, duration: 0.6 }}
          className="flex items-center gap-3 rounded-xl border border-border/70 bg-bg/60 px-4 py-3 text-sm"
        >
          <motion.span
            initial={{ scale: 0 }}
            whileInView={{ scale: 1 }}
            viewport={{ once: true }}
            transition={{ delay: 0.6 + i * 0.25, type: "spring", stiffness: 400, damping: 15 }}
            className="grid size-5 place-items-center rounded-full bg-primary text-on-primary"
          >
            <Check className="size-3" />
          </motion.span>
          {item}
        </motion.div>
      ))}
    </div>
  );
}

function BudgetDemo() {
  const t = useTranslations("landing.features.budget");
  const locale = useLocale();
  return (
    <div className="relative mt-6 space-y-2">
      <div className="flex justify-between text-xs text-muted">
        <span>{t("label")}</span>
        <span className="font-semibold text-subtle">
          {formatEgp(640, locale)} / {formatEgp(750, locale)}
        </span>
      </div>
      <div className="h-3 overflow-hidden rounded-full bg-border/70">
        <motion.div
          initial={{ width: 0 }}
          whileInView={{ width: "85%" }}
          viewport={{ once: true }}
          transition={{ duration: 1.4, delay: 0.3, ease }}
          className="h-full rounded-full bg-gradient-to-r from-success to-accent"
        />
      </div>
    </div>
  );
}

function GroceryDemo() {
  const t = useTranslations("landing.features.grocery");
  const ref = useRef<HTMLUListElement>(null);
  const inView = useInView(ref, { once: true });
  const [ticked, setTicked] = useState(0);
  const items = [t("item1"), t("item2"), t("item3"), t("item4")];

  useEffect(() => {
    if (!inView) return;
    const id = setInterval(() => setTicked((n) => (n >= items.length ? n : n + 1)), 550);
    return () => clearInterval(id);
  }, [inView, items.length]);

  return (
    <ul ref={ref} className="relative mt-6 space-y-2 text-sm">
      {items.map((item, i) => (
        <li key={item} className="flex items-center gap-3">
          <span className={cn("grid size-5 place-items-center rounded-md border transition duration-300", i < ticked ? "border-primary bg-primary text-on-primary" : "border-border")}>
            {i < ticked && <Check className="size-3.5" />}
          </span>
          <span className={cn("transition duration-300", i < ticked && "text-muted line-through")}>{item}</span>
        </li>
      ))}
    </ul>
  );
}

function InbodyDemo() {
  return (
    <svg viewBox="0 0 240 90" className="relative mt-6 w-full" aria-hidden>
      <defs>
        <linearGradient id="fill" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0%" stopColor="var(--color-secondary)" stopOpacity="0.35" />
          <stop offset="100%" stopColor="var(--color-secondary)" stopOpacity="0" />
        </linearGradient>
      </defs>
      <motion.path
        d="M5 20 C 40 22, 60 30, 90 38 S 150 55, 180 62 S 220 72, 235 74 L 235 90 L 5 90 Z"
        fill="url(#fill)"
        initial={{ opacity: 0 }}
        whileInView={{ opacity: 1 }}
        viewport={{ once: true }}
        transition={{ delay: 1, duration: 0.8 }}
      />
      <motion.path
        d="M5 20 C 40 22, 60 30, 90 38 S 150 55, 180 62 S 220 72, 235 74"
        fill="none"
        stroke="var(--color-secondary)"
        strokeWidth="3"
        strokeLinecap="round"
        initial={{ pathLength: 0 }}
        whileInView={{ pathLength: 1 }}
        viewport={{ once: true }}
        transition={{ duration: 1.6, ease }}
      />
      {[[5, 20], [90, 38], [180, 62], [235, 74]].map(([x, y], i) => (
        <motion.circle
          key={i}
          cx={x}
          cy={y}
          r="4"
          fill="var(--color-bg)"
          stroke="var(--color-secondary)"
          strokeWidth="2.5"
          initial={{ scale: 0 }}
          whileInView={{ scale: 1 }}
          viewport={{ once: true }}
          transition={{ delay: 0.4 * i + 0.2 }}
        />
      ))}
    </svg>
  );
}

function BilingualDemo() {
  const words = ["أهلاً بيك", "Welcome", "خطتك جاهزة", "Your plan is ready"];
  const [i, setI] = useState(0);
  useEffect(() => {
    const id = setInterval(() => setI((n) => (n + 1) % words.length), 2200);
    return () => clearInterval(id);
  }, [words.length]);
  return (
    <div className="relative mt-6 grid h-16 place-items-center overflow-hidden rounded-xl border border-border/70 bg-bg/60">
      <AnimatePresence mode="wait">
        <motion.span
          key={i}
          dir={i % 2 === 0 ? "rtl" : "ltr"}
          initial={{ y: 24, opacity: 0, filter: "blur(4px)" }}
          animate={{ y: 0, opacity: 1, filter: "blur(0px)" }}
          exit={{ y: -24, opacity: 0, filter: "blur(4px)" }}
          transition={{ duration: 0.45 }}
          className="text-xl font-bold text-gradient"
        >
          {words[i]}
        </motion.span>
      </AnimatePresence>
    </div>
  );
}

function CoachDemo() {
  const t = useTranslations("landing.features.coach");
  return (
    <div className="relative mt-6 space-y-2 text-sm">
      <motion.p
        initial={{ opacity: 0, y: 10 }}
        whileInView={{ opacity: 1, y: 0 }}
        viewport={{ once: true }}
        className="ms-auto w-max max-w-[85%] rounded-2xl rounded-ee-sm bg-primary px-4 py-2 text-on-primary"
      >
        {t("q")}
      </motion.p>
      <motion.div
        initial={{ opacity: 0, y: 10 }}
        whileInView={{ opacity: 1, y: 0 }}
        viewport={{ once: true }}
        transition={{ delay: 0.5 }}
        className="w-max max-w-[85%] rounded-2xl rounded-es-sm bg-card px-4 py-2 text-subtle"
      >
        {t("a")}
      </motion.div>
    </div>
  );
}

export function Features() {
  const t = useTranslations("landing.features");
  return (
    <section id="features" className="scroll-mt-24 py-28">
      <div className="mx-auto max-w-7xl px-6">
        <SectionHeading eyebrow={t("eyebrow")} title={t("title")} subtitle={t("subtitle")} />

        <div className="mt-16 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
          {[
            { key: "ai", icon: Sparkles, demo: <AiDemo />, className: "lg:row-span-2" },
            { key: "budget", icon: Wallet, demo: <BudgetDemo /> },
            { key: "grocery", icon: ShoppingBasket, demo: <GroceryDemo /> },
            { key: "inbody", icon: LineChart, demo: <InbodyDemo /> },
            { key: "bilingual", icon: Languages, demo: <BilingualDemo /> },
            { key: "coach", icon: Bot, demo: <CoachDemo />, soon: false, className: "md:col-span-2 lg:col-span-1" },
          ].map((f, i) => (
            <motion.div
              key={f.key}
              initial={{ opacity: 0, y: 30, scale: 0.98 }}
              whileInView={{ opacity: 1, y: 0, scale: 1 }}
              viewport={{ once: true, margin: "-60px" }}
              transition={{ delay: (i % 3) * 0.1, duration: 0.7, ease }}
              className={f.className}
            >
              <SpotlightCard className="h-full">
                <CardHead icon={f.icon} title={t(`${f.key}.title`)} body={t(`${f.key}.body`)} soon={f.soon ? t("soon") : undefined} />
                {f.demo}
              </SpotlightCard>
            </motion.div>
          ))}
        </div>
      </div>
    </section>
  );
}
