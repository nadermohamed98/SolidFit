"use client";

import { motion } from "framer-motion";
import { useLocale, useTranslations } from "next-intl";
import { Check, Crown, Minus } from "lucide-react";
import { Link } from "@/i18n/navigation";
import type { FeatureKey, PlanPrice, PlansResponse, PublicPlan } from "@/lib/billing";
import { formatEgp, formatNumber } from "@/lib/format";
import { cn } from "@/lib/utils";
import { ease, Reveal, SectionHeading } from "./motion";

type Card = { key: string; name: string; price: number; sub: string; savings: number; best: boolean; href: string; cta: string };

function PriceCard({ card, index }: { card: Card; index: number }) {
  const t = useTranslations("landing.pricing");
  const locale = useLocale();

  const body = (
    <div className={cn("relative flex h-full flex-col rounded-[calc(1.5rem-1px)] p-6", card.best ? "bg-surface" : "glass")}>
      {card.best && (
        <span className="absolute -top-3.5 start-1/2 flex -translate-x-1/2 items-center gap-1 whitespace-nowrap rounded-full bg-gradient-to-r from-primary to-secondary px-3 py-1 text-xs font-bold text-on-primary shadow-lg rtl:translate-x-1/2">
          <Crown className="size-3.5" /> {t("bestValue")}
        </span>
      )}
      <div className="flex items-center justify-between gap-2">
        <h3 className="text-lg font-bold">{card.name}</h3>
        {card.savings > 0 && (
          <span className="rounded-full bg-primary/15 px-2.5 py-1 text-xs font-bold text-primary-light">
            {t("save", { percent: formatNumber(card.savings, locale) })}
          </span>
        )}
      </div>
      <p className="mt-5 text-4xl font-extrabold">{formatEgp(card.price, locale)}</p>
      <p className="mt-1 min-h-5 text-sm text-muted">{card.sub}</p>
      <Link
        href={card.href}
        className={cn(
          "mt-6 block rounded-xl px-5 py-3 text-center font-semibold transition",
          card.best
            ? "bg-gradient-to-r from-primary to-secondary text-on-primary shadow-lg shadow-primary/20 hover:opacity-90"
            : card.key === "free"
              ? "border border-border text-subtle hover:border-primary/60 hover:text-fg"
              : "bg-card text-fg hover:bg-primary hover:text-on-primary",
        )}
      >
        {card.cta}
      </Link>
    </div>
  );

  return (
    <motion.div
      initial={{ opacity: 0, y: 40 }}
      whileInView={{ opacity: 1, y: 0 }}
      viewport={{ once: true, margin: "-60px" }}
      transition={{ delay: index * 0.1, duration: 0.7, ease }}
      whileHover={{ y: -6 }}
      className={cn("relative rounded-3xl", card.best && "p-px")}
    >
      {card.best && (
        <>
          <div className="absolute inset-0 overflow-hidden rounded-3xl">
            <div className="absolute -inset-[100%] animate-[spin_6s_linear_infinite] bg-[conic-gradient(from_0deg,var(--color-primary),var(--color-secondary),var(--color-accent),var(--color-primary))]" />
          </div>
          <div className="pointer-events-none absolute -inset-6 -z-10 rounded-[2rem] bg-primary/15 blur-2xl" />
        </>
      )}
      {body}
    </motion.div>
  );
}

/** Free vs Pro, feature by feature. */
function Comparison({ data, free, pro }: { data: PlansResponse; free?: PublicPlan; pro?: PublicPlan }) {
  const t = useTranslations("landing.pricing");
  const locale = useLocale();
  const cell = (plan: PublicPlan | undefined, key: FeatureKey) => {
    const f = plan?.features[key];
    if (!f?.enabled) return <Minus className="mx-auto size-4 text-muted/60" />;
    if (data.features[key].type !== "quota") return <Check className="mx-auto size-5 text-primary" />;
    const text = f.limit === null ? t("unlimited") : t(f.period === "day" ? "perDay" : "perMonth", { count: formatNumber(f.limit, locale) });
    return <span className="text-xs font-semibold text-primary-light">{text}</span>;
  };

  return (
    <Reveal className="glass mx-auto mt-14 max-w-3xl overflow-hidden rounded-3xl">
      <table className="w-full text-sm">
        <thead>
          <tr className="border-b border-border/60 text-xs uppercase tracking-wide text-muted">
            <th className="px-5 py-4 text-start font-semibold">{t("compare")}</th>
            <th className="w-24 px-3 py-4 font-semibold">{free?.name}</th>
            <th className="w-24 px-3 py-4 font-semibold text-primary-light">{pro?.name}</th>
          </tr>
        </thead>
        <tbody className="divide-y divide-border/40">
          {(Object.keys(data.features) as FeatureKey[]).map((key) => (
            <tr key={key} className="transition hover:bg-card/40">
              <td className="px-5 py-3.5">
                <p className="font-medium">{data.features[key].label}</p>
                <p className="text-xs text-muted">{data.features[key].description}</p>
              </td>
              <td className="px-3 text-center">{cell(free, key)}</td>
              <td className="px-3 text-center">{cell(pro, key)}</td>
            </tr>
          ))}
        </tbody>
      </table>
    </Reveal>
  );
}

export function Pricing({ data }: { data: PlansResponse | null }) {
  const t = useTranslations("landing.pricing");
  const locale = useLocale();
  if (!data?.plans.length) return null;

  const free = data.plans.find((p) => p.key === "free");
  const pro = data.plans.find((p) => p.key !== "free" && p.prices.length);
  const best = pro?.prices.reduce<PlanPrice | null>((a, b) => (!a || b.savings_percent > a.savings_percent ? b : a), null);

  const cards: Card[] = [
    ...(free
      ? [{ key: "free", name: free.name, price: 0, sub: t("forever"), savings: 0, best: false, href: "/login", cta: t("ctaFree") }]
      : []),
    ...(pro?.prices ?? []).map((p) => ({
      key: p.key,
      name: `${pro!.name} · ${p.name}`,
      price: p.price_egp,
      sub: p.duration_days > 31 ? t("perMonthEq", { price: formatEgp(p.monthly_egp, locale) }) : t("perDays", { days: formatNumber(p.duration_days, locale) }),
      savings: p.savings_percent,
      best: !!best && best.savings_percent > 0 && p.key === best.key,
      href: `/app/upgrade?option=${p.key}`,
      cta: t("ctaPro"),
    })),
  ];

  return (
    <section id="pricing" className="scroll-mt-24 py-28">
      <div className="mx-auto max-w-7xl px-6">
        <SectionHeading eyebrow={t("eyebrow")} title={t("title")} subtitle={t("subtitle")} />
        <div className={cn("mx-auto mt-16 grid gap-6 sm:grid-cols-2", cards.length >= 4 ? "lg:grid-cols-4" : "lg:grid-cols-3")}>
          {cards.map((card, i) => (
            <PriceCard key={card.key} card={card} index={i} />
          ))}
        </div>
        <Comparison data={data} free={free} pro={pro} />
        <Reveal delay={0.2}>
          <p className="mt-10 text-center text-sm text-muted">{t("note")}</p>
        </Reveal>
      </div>
    </section>
  );
}
