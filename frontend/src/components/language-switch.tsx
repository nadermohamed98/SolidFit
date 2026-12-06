"use client";

import { useTransition } from "react";
import { useLocale } from "next-intl";
import { useQueryClient } from "@tanstack/react-query";
import { Languages, Loader2 } from "lucide-react";
import { api } from "@/lib/api";
import type { Me } from "@/lib/auth";
import { usePathname, useRouter } from "@/i18n/navigation";
import { cn } from "@/lib/utils";

/** Each language is named in itself, so people can find theirs whatever the current language is. */
const NAMES = { ar: "العربية", en: "English" } as const;

/**
 * AR ⇄ EN. Stays on the same page (and query string) and, for logged-in members,
 * saves the choice so the app and its messages open in that language next time.
 */
export function LanguageSwitch({ className, compact = false }: { className?: string; compact?: boolean }) {
  const locale = useLocale();
  const next = locale === "ar" ? "en" : "ar";
  const pathname = usePathname();
  const router = useRouter();
  const qc = useQueryClient();
  const [pending, startTransition] = useTransition();

  async function switchLanguage() {
    const me = qc.getQueryData<Me | null>(["me", locale]);
    if (me) {
      // Best effort: the page still switches if saving fails.
      await api("/me", { method: "PATCH", body: { locale: next }, locale: next }).catch(() => undefined);
    }
    const query = window.location.search;
    startTransition(() => router.replace(`${pathname}${query}`, { locale: next, scroll: false }));
  }

  return (
    <button
      type="button"
      onClick={switchLanguage}
      disabled={pending}
      lang={next}
      title={NAMES[next]}
      className={cn(
        "inline-flex items-center gap-1.5 rounded-full text-sm text-muted transition hover:text-fg disabled:opacity-60",
        className,
      )}
    >
      {pending ? <Loader2 className="size-4 animate-spin" /> : <Languages className="size-4" />}
      <span className={cn(compact && "hidden sm:inline")}>{NAMES[next]}</span>
    </button>
  );
}
