"use client";

import { motion } from "framer-motion";
import { Check, Lock, type LucideIcon } from "lucide-react";
import { useTranslations } from "next-intl";
import { cn } from "@/lib/utils";
import { useFeature, type FeatureKey } from "@/lib/billing";
import { useUpgrade } from "@/components/billing/upgrade";

export const inputClass =
  "w-full rounded-xl border border-border bg-bg px-4 py-3 outline-none transition placeholder:text-muted/60 focus:border-primary focus:ring-2 focus:ring-primary/30 disabled:opacity-50";

export function Field({
  label,
  hint,
  error,
  optional,
  children,
  className,
}: {
  label: string;
  hint?: string;
  error?: string;
  optional?: string;
  children: React.ReactNode;
  className?: string;
}) {
  return (
    <label className={cn("block space-y-2", className)}>
      <span className="flex items-baseline justify-between gap-2 text-sm font-medium">
        {label}
        {optional && <span className="text-xs font-normal text-muted">{optional}</span>}
      </span>
      {children}
      {hint && !error && <span className="block text-xs text-muted">{hint}</span>}
      {error && <span className="block text-xs text-danger">{error}</span>}
    </label>
  );
}

/** Number input with a unit suffix. Numbers are always shown left-to-right, also in Arabic. */
export function NumberInput({
  value,
  onChange,
  unit,
  step = "any",
  min,
  max,
  placeholder,
}: {
  value: number | null | undefined;
  onChange: (v: number | null) => void;
  unit?: string;
  step?: string;
  min?: number;
  max?: number;
  placeholder?: string;
}) {
  return (
    <div className="relative" dir="ltr">
      <input
        type="number"
        inputMode="decimal"
        step={step}
        min={min}
        max={max}
        placeholder={placeholder}
        value={value ?? ""}
        onChange={(e) => onChange(e.target.value === "" ? null : Number(e.target.value))}
        className={cn(inputClass, unit && "pe-14")}
      />
      {unit && <span className="pointer-events-none absolute inset-y-0 end-4 grid place-items-center text-sm text-muted">{unit}</span>}
    </div>
  );
}

/** A large selectable card used for single-choice questions. */
export function OptionCard({
  selected,
  onClick,
  title,
  description,
  icon: Icon,
  className,
}: {
  selected: boolean;
  onClick: () => void;
  title: string;
  description?: string;
  icon?: LucideIcon;
  className?: string;
}) {
  return (
    <motion.button
      type="button"
      onClick={onClick}
      whileTap={{ scale: 0.97 }}
      aria-pressed={selected}
      className={cn(
        "relative flex w-full items-start gap-3 rounded-xl border p-4 text-start transition",
        selected ? "border-primary bg-primary/10 shadow-lg shadow-primary/10" : "border-border bg-bg/60 hover:border-primary/50",
        className,
      )}
    >
      {Icon && (
        <span className={cn("grid size-10 shrink-0 place-items-center rounded-lg", selected ? "bg-primary text-on-primary" : "bg-card text-primary-light")}>
          <Icon className="size-5" />
        </span>
      )}
      <span className="min-w-0 flex-1">
        <span className="block font-semibold">{title}</span>
        {description && <span className="mt-0.5 block text-xs leading-relaxed text-muted">{description}</span>}
      </span>
      {selected && (
        <motion.span initial={{ scale: 0 }} animate={{ scale: 1 }} className="grid size-5 shrink-0 place-items-center rounded-full bg-primary">
          <Check className="size-3 text-on-primary" />
        </motion.span>
      )}
    </motion.button>
  );
}

/** Row of small pill buttons for compact choices (numbers, short labels). */
export function Segmented<T extends string | number>({
  options,
  value,
  onChange,
  label = (v) => String(v),
}: {
  options: readonly T[];
  value: T | null | undefined;
  onChange: (v: T) => void;
  label?: (v: T) => string;
}) {
  return (
    <div className="flex flex-wrap gap-2">
      {options.map((o) => (
        <button
          key={o}
          type="button"
          onClick={() => onChange(o)}
          aria-pressed={value === o}
          className={cn(
            "min-w-11 rounded-lg border px-3 py-2 text-sm font-medium transition",
            value === o ? "border-primary bg-primary text-on-primary" : "border-border bg-bg/60 text-subtle hover:border-primary/50",
          )}
        >
          {label(o)}
        </button>
      ))}
    </div>
  );
}

/**
 * A paid feature card. Free members see it with a Pro badge and can click it to see the upgrade
 * dialog (business rule: never hide Pro features). Members who have it see "Coming soon" until it ships.
 */
export function LockedFeature({
  feature,
  title,
  description,
  icon: Icon,
}: {
  feature: FeatureKey;
  title: string;
  description: string;
  icon: LucideIcon;
}) {
  const t = useTranslations("upgrade");
  const { enabled } = useFeature(feature);
  const upgrade = useUpgrade();

  return (
    <button
      type="button"
      disabled={enabled}
      onClick={() => upgrade(feature)}
      className={cn(
        "relative flex w-full items-start gap-3 rounded-xl border border-dashed border-border bg-bg/40 p-4 text-start transition",
        enabled ? "cursor-default opacity-80" : "opacity-70 hover:border-primary/60 hover:opacity-100",
      )}
    >
      <span className="grid size-10 shrink-0 place-items-center rounded-lg bg-card text-muted">
        <Icon className="size-5" />
      </span>
      <span className="min-w-0 flex-1">
        <span className="block font-semibold">{title}</span>
        <span className="mt-0.5 block text-xs text-muted">{description}</span>
      </span>
      {enabled ? (
        <span className="shrink-0 rounded-full bg-card px-2.5 py-1 text-xs font-semibold text-muted">{t("comingSoon")}</span>
      ) : (
        <span className="flex shrink-0 items-center gap-1 rounded-full bg-gradient-to-r from-primary to-secondary px-2.5 py-1 text-xs font-semibold text-on-primary">
          <Lock className="size-3" /> {t("pro")}
        </span>
      )}
    </button>
  );
}
