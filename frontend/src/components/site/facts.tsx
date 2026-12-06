"use client";

import { useLocale, useTranslations } from "next-intl";
import { formatEgp, formatNumber } from "@/lib/format";
import { CountUp, Reveal } from "./motion";

/** Plain facts about the product (no invented user numbers). */
export function Facts() {
  const t = useTranslations("landing.facts");
  const locale = useLocale();
  const facts = [
    { to: 80, format: (n: number) => `${formatNumber(n, locale)}+`, label: t("foods") },
    { to: 7, format: (n: number) => formatNumber(n, locale), label: t("days") },
    { to: 2, format: (n: number) => formatNumber(n, locale), label: t("languages") },
    { to: 0, format: () => formatEgp(0, locale), label: t("start") },
  ];

  return (
    <section className="py-12">
      <div className="mx-auto max-w-7xl px-6">
        <Reveal className="glass relative overflow-hidden rounded-3xl px-6 py-10 sm:px-12">
          <div className="pointer-events-none absolute -start-20 -top-20 size-64 rounded-full bg-primary/15 blur-3xl" />
          <div className="pointer-events-none absolute -bottom-24 -end-10 size-64 rounded-full bg-secondary/15 blur-3xl" />
          <h2 className="relative text-center text-sm font-semibold uppercase tracking-wider text-muted">{t("title")}</h2>
          <dl className="relative mt-8 grid grid-cols-2 gap-8 text-center lg:grid-cols-4">
            {facts.map((f) => (
              <div key={f.label}>
                <dt className="sr-only">{f.label}</dt>
                <dd>
                  <span className="block text-4xl font-extrabold text-gradient sm:text-5xl">
                    <CountUp to={f.to} format={f.format} />
                  </span>
                  <span className="mt-2 block text-sm text-muted">{f.label}</span>
                </dd>
              </div>
            ))}
          </dl>
        </Reveal>
      </div>
    </section>
  );
}
