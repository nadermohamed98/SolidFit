"use client";

import { motion } from "framer-motion";
import { useTranslations } from "next-intl";
import { Dumbbell, Flame, HeartPulse, Scale } from "lucide-react";
import { Link } from "@/i18n/navigation";
import { ease, SectionHeading } from "./motion";

const GOALS = [
  { key: "lose", icon: Flame, tint: "from-accent/25 text-accent" },
  { key: "muscle", icon: Dumbbell, tint: "from-primary/25 text-primary-light" },
  { key: "maintain", icon: Scale, tint: "from-secondary/25 text-secondary" },
  { key: "health", icon: HeartPulse, tint: "from-danger/20 text-danger" },
] as const;

/** Whatever the member wants, the plan is built around them. */
export function Goals() {
  const t = useTranslations("landing.goals");
  return (
    <section className="py-24">
      <div className="mx-auto max-w-7xl px-6">
        <SectionHeading eyebrow={t("eyebrow")} title={t("title")} subtitle={t("subtitle")} />
        <div className="mt-14 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
          {GOALS.map(({ key, icon: Icon, tint }, i) => (
            <motion.div
              key={key}
              initial={{ opacity: 0, y: 30 }}
              whileInView={{ opacity: 1, y: 0 }}
              viewport={{ once: true, margin: "-60px" }}
              transition={{ delay: i * 0.1, duration: 0.7, ease }}
            >
              <Link
                href="/login"
                className="glass group relative block h-full overflow-hidden rounded-3xl p-6 transition duration-300 hover:-translate-y-1.5 hover:border-primary/40"
              >
                <div className={`pointer-events-none absolute -end-10 -top-10 size-36 rounded-full bg-gradient-to-br ${tint.split(" ")[0]} to-transparent opacity-60 blur-2xl transition duration-500 group-hover:scale-150`} />
                <span className={`relative grid size-14 place-items-center rounded-2xl bg-card transition duration-300 group-hover:rotate-[-8deg] group-hover:scale-110 ${tint.split(" ")[1]}`}>
                  <Icon className="size-7" />
                </span>
                <h3 className="relative mt-5 text-xl font-bold">{t(`${key}.title`)}</h3>
                <p className="relative mt-2 text-sm leading-relaxed text-muted">{t(`${key}.body`)}</p>
              </Link>
            </motion.div>
          ))}
        </div>
      </div>
    </section>
  );
}
