"use client";

import { motion } from "framer-motion";
import { useTranslations } from "next-intl";
import { ArrowRight } from "lucide-react";
import { Link } from "@/i18n/navigation";
import { ease } from "./motion";

export function FinalCta() {
  const t = useTranslations("landing.cta");
  return (
    <section className="px-6 pb-28">
      <motion.div
        initial={{ opacity: 0, scale: 0.96, y: 30 }}
        whileInView={{ opacity: 1, scale: 1, y: 0 }}
        viewport={{ once: true, margin: "-60px" }}
        transition={{ duration: 0.8, ease }}
        className="relative mx-auto max-w-5xl overflow-hidden rounded-[2rem] border border-primary/30 bg-surface px-6 py-16 text-center sm:px-16"
      >
        <motion.div
          className="pointer-events-none absolute -start-24 -top-24 size-80 rounded-full bg-primary/30 blur-3xl"
          animate={{ x: [0, 60, 0], y: [0, 30, 0] }}
          transition={{ duration: 12, repeat: Infinity, ease: "easeInOut" }}
        />
        <motion.div
          className="pointer-events-none absolute -bottom-28 -end-20 size-80 rounded-full bg-secondary/25 blur-3xl"
          animate={{ x: [0, -50, 0], y: [0, -30, 0] }}
          transition={{ duration: 14, repeat: Infinity, ease: "easeInOut" }}
        />
        <h2 className="relative text-3xl font-extrabold tracking-tight sm:text-5xl">{t("title")}</h2>
        <p className="relative mx-auto mt-4 max-w-xl text-lg text-muted">{t("subtitle")}</p>
        <Link
          href="/login"
          className="group relative mt-10 inline-flex items-center gap-2 overflow-hidden rounded-full bg-gradient-to-r from-primary to-secondary px-8 py-4 text-lg font-semibold text-on-primary shadow-xl shadow-primary/30 transition hover:scale-[1.03]"
        >
          <span className="absolute inset-y-0 -start-1/2 w-1/3 -skew-x-12 bg-white/40 blur-md transition-all duration-700 group-hover:start-[120%]" />
          <span className="relative">{t("button")}</span>
          <ArrowRight className="relative size-5 transition group-hover:translate-x-1 rtl:rotate-180 rtl:group-hover:-translate-x-1" />
        </Link>
      </motion.div>
    </section>
  );
}
