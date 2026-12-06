"use client";

import { useEffect, useMemo, useState } from "react";
import { motion } from "framer-motion";
import { useLocale, useTranslations } from "next-intl";
import { Check, ClipboardCopy, Loader2, ShoppingBasket } from "lucide-react";
import { useFeature } from "@/lib/billing";
import { formatEgp, formatNumber } from "@/lib/format";
import { useGroceryList, type GroceryItem, type MealPlan } from "@/lib/plan";
import { FeatureGate } from "@/components/billing/upgrade";
import { cn } from "@/lib/utils";

/** 1250 g → "1.3 kg", 300 ml → "300 ml". */
function useAmount() {
  const t = useTranslations("plan");
  const locale = useLocale();
  return (amount: number, unit: "g" | "ml") =>
    amount >= 1000
      ? `${formatNumber(amount / 1000, locale, 1)} ${unit === "ml" ? t("liter") : t("kg")}`
      : `${formatNumber(amount, locale)} ${unit === "ml" ? t("ml") : t("g")}`;
}

/** What a Free member sees behind the blur: the week's foods from their own plan, without costs. */
function Preview({ plan }: { plan: MealPlan }) {
  const amount = useAmount();
  const items = useMemo(() => {
    const totals = new Map<number, { name: string; unit: "g" | "ml"; grams: number }>();
    plan.days?.forEach((d) =>
      d.meals.forEach((m) =>
        m.items.forEach((i) => {
          const row = totals.get(i.food_id) ?? { name: i.name, unit: i.unit, grams: 0 };
          row.grams += i.grams;
          totals.set(i.food_id, row);
        }),
      ),
    );
    return [...totals.values()].sort((a, b) => b.grams - a.grams).slice(0, 8);
  }, [plan]);

  return (
    <ul className="glass divide-y divide-border/50 rounded-2xl p-5 text-sm">
      {items.map((i) => (
        <li key={i.name} className="flex justify-between py-2.5">
          <span>{i.name}</span>
          <span className="text-muted">{amount(i.grams, i.unit)} · ••• </span>
        </li>
      ))}
    </ul>
  );
}

export function GroceryList({ plan }: { plan: MealPlan }) {
  const t = useTranslations("plan");
  const { enabled } = useFeature("budget_insights");

  if (!enabled) {
    return (
      <FeatureGate feature="budget_insights" label={t("grocery.unlock")} className="rounded-2xl">
        <Preview plan={plan} />
      </FeatureGate>
    );
  }

  return <FullList planId={plan.id} />;
}

function FullList({ planId }: { planId: number }) {
  const t = useTranslations("plan");
  const locale = useLocale();
  const amount = useAmount();
  const { data, isLoading, isError } = useGroceryList(planId, true);
  const storageKey = `grocery:${planId}`;
  const [checked, setChecked] = useState<number[]>([]);
  const [copied, setCopied] = useState(false);

  // Ticks are kept on this device so the list works in the shop.
  useEffect(() => {
    try {
      setChecked(JSON.parse(localStorage.getItem(storageKey) ?? "[]"));
    } catch {
      setChecked([]);
    }
  }, [storageKey]);

  function toggle(id: number) {
    setChecked((prev) => {
      const next = prev.includes(id) ? prev.filter((x) => x !== id) : [...prev, id];
      localStorage.setItem(storageKey, JSON.stringify(next));
      return next;
    });
  }

  async function copy() {
    if (!data) return;
    const lines = data.categories.flatMap((c) => [
      `${t(`categories.${c.category}`)}:`,
      ...c.items.map((i: GroceryItem) => `- ${i.name}: ${amount(i.amount, i.unit)}`),
      "",
    ]);
    await navigator.clipboard.writeText(lines.join("\n").trim());
    setCopied(true);
    setTimeout(() => setCopied(false), 2000);
  }

  if (isLoading) {
    return (
      <div className="glass grid h-64 place-items-center rounded-2xl text-muted">
        <Loader2 className="size-6 animate-spin" />
      </div>
    );
  }
  if (isError || !data) return <p className="text-center text-sm text-danger">{t("errors.generic")}</p>;

  const hasEstimates = data.categories.some((c) => c.items.some((i) => i.price_estimated));

  return (
    <div className="space-y-4">
      <div className="glass flex flex-wrap items-center justify-between gap-4 rounded-2xl p-5">
        <div className="flex items-center gap-3">
          <span className="grid size-11 place-items-center rounded-xl bg-accent/15 text-accent">
            <ShoppingBasket className="size-5" />
          </span>
          <div>
            <p className="text-sm text-muted">{t("grocery.total")}</p>
            <p className="text-xl font-bold">≈ {formatEgp(data.total_cost_egp, locale)}</p>
          </div>
        </div>
        <button onClick={copy} className="flex items-center gap-2 rounded-xl border border-border px-4 py-2 text-sm text-subtle transition hover:border-primary/60 hover:text-fg">
          {copied ? <Check className="size-4 text-success" /> : <ClipboardCopy className="size-4" />}
          {copied ? t("grocery.copied") : t("grocery.copy")}
        </button>
      </div>

      <div className="grid gap-4 md:grid-cols-2">
        {data.categories.map((c, ci) => (
          <motion.section
            key={c.category}
            initial={{ opacity: 0, y: 12 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ delay: ci * 0.05 }}
            className="glass rounded-2xl p-5"
          >
            <h3 className="mb-2 text-sm font-semibold uppercase tracking-wide text-muted">{t(`categories.${c.category}`)}</h3>
            <ul className="divide-y divide-border/50">
              {c.items.map((i) => {
                const done = checked.includes(i.food_id);
                return (
                  <li key={i.food_id}>
                    <button onClick={() => toggle(i.food_id)} className="flex w-full items-center gap-3 py-2.5 text-start text-sm">
                      <span className={cn("grid size-5 shrink-0 place-items-center rounded-md border transition", done ? "border-primary bg-primary text-on-primary" : "border-border")}>
                        {done && <Check className="size-3.5" />}
                      </span>
                      <span className={cn("flex-1 transition", done && "text-muted line-through")}>{i.name}</span>
                      <span className="shrink-0 font-medium text-subtle">{amount(i.amount, i.unit)}</span>
                      <span className="w-20 shrink-0 text-end text-xs text-muted">
                        {formatEgp(i.cost_egp, locale)}
                        {i.price_estimated && "*"}
                      </span>
                    </button>
                  </li>
                );
              })}
            </ul>
          </motion.section>
        ))}
      </div>

      {hasEstimates && <p className="text-center text-xs text-muted">{t("grocery.estimated")}</p>}
    </div>
  );
}
