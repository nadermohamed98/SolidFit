"use client";

import { motion, useScroll, useSpring } from "framer-motion";
import { useLocale, useTranslations } from "next-intl";
import { useRef } from "react";
import { ClipboardList, ShoppingCart, Smartphone, UserRound } from "lucide-react";
import { formatNumber } from "@/lib/format";
import { ease, SectionHeading } from "./motion";

const ICONS = [Smartphone, UserRound, ClipboardList, ShoppingCart];

export function HowItWorks() {
  const t = useTranslations("landing.how");
  const locale = useLocale();
  const steps = t.raw("steps") as { title: string; body: string }[];
  const ref = useRef<HTMLDivElement>(null);
  // The connecting line fills as the section scrolls past.
  const { scrollYProgress } = useScroll({ target: ref, offset: ["start 75%", "end 55%"] });
  const progress = useSpring(scrollYProgress, { stiffness: 90, damping: 24 });

  return (
    <section id="how" className="scroll-mt-24 py-28">
      <div className="mx-auto max-w-7xl px-6">
        <SectionHeading eyebrow={t("eyebrow")} title={t("title")} />

        <div ref={ref} className="relative mt-16">
          {/* Line: across on large screens, down the side on small ones. */}
          <div className="absolute inset-x-[12.5%] top-8 hidden h-0.5 bg-border/70 lg:block">
            <motion.div style={{ scaleX: progress }} className="h-full origin-left bg-gradient-to-r from-primary to-secondary rtl:origin-right" />
          </div>
          <div className="absolute bottom-8 start-8 top-8 w-0.5 bg-border/70 lg:hidden">
            <motion.div style={{ scaleY: progress }} className="h-full origin-top bg-gradient-to-b from-primary to-secondary" />
          </div>

          <ol className="grid gap-10 lg:grid-cols-4 lg:gap-6">
            {steps.map((step, i) => {
              const Icon = ICONS[i] ?? ClipboardList;
              return (
                <motion.li
                  key={step.title}
                  initial={{ opacity: 0, y: 30 }}
                  whileInView={{ opacity: 1, y: 0 }}
                  viewport={{ once: true, margin: "-60px" }}
                  transition={{ delay: i * 0.15, duration: 0.7, ease }}
                  className="relative flex gap-5 lg:flex-col lg:items-center lg:text-center"
                >
                  <motion.span
                    whileHover={{ scale: 1.08, rotate: -4 }}
                    className="relative z-10 grid size-16 shrink-0 place-items-center rounded-2xl border border-primary/40 bg-bg text-primary-light shadow-lg shadow-primary/10"
                  >
                    <Icon className="size-7" />
                    <span className="absolute -end-2 -top-2 grid size-6 place-items-center rounded-full bg-primary text-xs font-bold text-on-primary">
                      {formatNumber(i + 1, locale)}
                    </span>
                  </motion.span>
                  <div>
                    <h3 className="text-lg font-bold">{step.title}</h3>
                    <p className="mt-2 text-sm leading-relaxed text-muted">{step.body}</p>
                  </div>
                </motion.li>
              );
            })}
          </ol>
        </div>
      </div>
    </section>
  );
}
