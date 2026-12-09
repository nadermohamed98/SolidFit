"use client";

import { startRouteProgress } from "@/components/route-progress";
import { useLocale, useTranslations } from "next-intl";
import { motion } from "framer-motion";
import { Activity, Clock, Crown, Dumbbell, LayoutDashboard, LogOut, MessageCircle, UserRound, Users, Utensils } from "lucide-react";
import { api } from "@/lib/api";
import { useMe, useSetMe } from "@/lib/auth";
import { formatNumber } from "@/lib/format";
import { Link, usePathname, useRouter } from "@/i18n/navigation";
import { LanguageSwitch } from "@/components/language-switch";
import { useUpgrade } from "@/components/billing/upgrade";
import { cn } from "@/lib/utils";

const LINKS = [
  { href: "/app", key: "dashboard", icon: LayoutDashboard },
  // Coach Bundle only (see `coachOnly` below).
  { href: "/app/team", key: "team", icon: Users },
  { href: "/app/plan", key: "plan", icon: Utensils },
  { href: "/app/workouts", key: "workouts", icon: Activity },
  { href: "/app/coach", key: "coach", icon: MessageCircle },
  { href: "/app/onboarding", key: "profile", icon: UserRound },
] as const;

/** "Free" opens the upgrade dialog; "Pro · 12 days" shows how long paid access lasts. */
function PlanBadge() {
  const t = useTranslations("appNav");
  const locale = useLocale();
  const { data: me } = useMe();
  const upgrade = useUpgrade();
  if (!me?.plan) return null;

  // A receipt is waiting for review: show it instead of "Upgrade" so the member doesn't pay twice.
  if (me.payment?.status === "pending") {
    return (
      <Link href="/app/upgrade" className="flex items-center gap-1.5 rounded-full border border-warning/50 bg-warning/10 px-3 py-1 text-xs font-semibold text-warning">
        <Clock className="size-3.5" />
        <span>{t("reviewing")}</span>
      </Link>
    );
  }

  if (me.plan.key === "free") {
    return (
      <button
        onClick={() => upgrade()}
        className="flex items-center gap-1.5 rounded-full border border-primary/40 px-3 py-1 text-xs font-semibold text-primary-light transition hover:bg-primary hover:text-on-primary"
      >
        <Crown className="size-3.5" />
        <span>{t("upgrade")}</span>
      </button>
    );
  }

  const endingSoon = me.plan.days_left !== null && me.plan.days_left <= 5;
  return (
    <Link
      href="/app/upgrade"
      title={t("renew")}
      className={cn(
        "flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold text-on-primary transition hover:opacity-90",
        endingSoon ? "bg-warning" : "bg-gradient-to-r from-primary to-secondary",
      )}
    >
      <Crown className="size-3.5" />
      {me.plan.name}
      {me.plan.days_left !== null && (
        <span className={cn("opacity-80", !endingSoon && "hidden sm:inline")}>· {t("daysLeft", { count: me.plan.days_left, days: formatNumber(me.plan.days_left, locale) })}</span>
      )}
    </Link>
  );
}

export function AppHeader() {
  const t = useTranslations("appNav");
  const locale = useLocale();
  const pathname = usePathname();
  const router = useRouter();
  const setMe = useSetMe();
  const { data: me } = useMe();
  const links = LINKS.filter((l) => l.key !== "team" || !!me?.coach);

  async function logout() {
    await api("/auth/logout", { method: "POST", locale });
    setMe(null);
    startRouteProgress();
    router.replace("/");
  }

  return (
    <header className="sticky top-0 z-30 border-b border-border/60 bg-bg/80 backdrop-blur-lg">
      <div className="mx-auto flex max-w-5xl items-center justify-between gap-3 px-4 py-3 sm:px-6">
        <div className="flex items-center gap-3">
          <Link href="/app" className="flex items-center gap-2 font-bold" aria-label="SolidFit">
            <span className="grid size-8 place-items-center rounded-lg bg-gradient-to-br from-primary to-secondary text-on-primary">
              <Dumbbell className="size-4" />
            </span>
            <span className="hidden md:inline">SolidFit</span>
          </Link>
          <PlanBadge />
        </div>

        <nav className="flex items-center gap-1 rounded-full border border-border/60 bg-surface/60 p-1">
          {links.map(({ href, key, icon: Icon }) => {
            const active = href === "/app/team" ? pathname.startsWith(href) : pathname === href;
            return (
              <Link
                key={href}
                href={href}
                aria-label={t(key)}
                className={cn("relative flex items-center gap-1.5 rounded-full px-3 py-1.5 text-sm transition", active ? "text-on-primary" : "text-muted hover:text-fg")}
              >
                {active && <motion.span layoutId="nav-pill" className="absolute inset-0 rounded-full bg-primary" transition={{ type: "spring", stiffness: 400, damping: 30 }} />}
                <Icon className="relative size-4" />
                <span className="relative hidden lg:inline">{t(key)}</span>
              </Link>
            );
          })}
        </nav>

        <div className="flex items-center gap-3">
          <LanguageSwitch compact />
          <button onClick={logout} className="flex items-center gap-1.5 text-sm text-muted hover:text-fg" title={t("logout")} aria-label={t("logout")}>
            <LogOut className="size-4 rtl:rotate-180" />
          </button>
        </div>
      </div>
    </header>
  );
}
