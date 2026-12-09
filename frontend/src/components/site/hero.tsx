"use client";

import { useCallback, useEffect, useState } from "react";
import { motion, useMotionValue, useReducedMotion, useScroll, useSpring, useTransform, type MotionValue } from "framer-motion";
import { useLocale, useTranslations } from "next-intl";
import { Activity, ArrowRight, Check, ChevronLeft, ChevronRight, ClipboardCheck, Coffee, Flame, Moon, Salad, Sparkles, Sun, Trophy, Users, Wallet } from "lucide-react";
import { Link } from "@/i18n/navigation";
import { formatEgp, formatNumber } from "@/lib/format";
import { cn } from "@/lib/utils";
import { ExerciseFigure } from "@/components/workouts/exercise-figure";
import { ease } from "./motion";

const fadeUp = {
  hidden: { opacity: 0, y: 24 },
  show: (i: number) => ({ opacity: 1, y: 0, transition: { delay: 0.12 * i, duration: 0.7, ease } }),
};

const SLIDES = ["members", "coaches"] as const;
const AUTOPLAY_MS = 6500;

/**
 * The hero is a carousel: slide 1 is the member pitch (plan preview), slide 2 the Coach Bundle.
 * Both slides stay in the same grid cell so the height never jumps; the active one replays its entrance.
 * Moves on its own, pauses on hover/focus, and swipes; no autoplay for people who prefer reduced motion.
 */
export function Hero() {
  const t = useTranslations("hero.carousel");
  const locale = useLocale();
  const reduce = useReducedMotion();
  const rtl = locale === "ar";
  const { scrollY } = useScroll();
  const blobY = useTransform(scrollY, [0, 600], [0, 160]);
  const [active, setActive] = useState(0);
  const [visits, setVisits] = useState([0, 0]);
  const [paused, setPaused] = useState(false);
  const [dir, setDir] = useState(1);

  // Gentle 3D tilt that follows the pointer.
  const mx = useMotionValue(0);
  const my = useMotionValue(0);

  const go = useCallback((to: number, direction?: number) => {
    const next = (to + SLIDES.length) % SLIDES.length;
    setDir(direction ?? (next > active ? 1 : -1));
    setActive(next);
    setVisits((v) => v.map((n, i) => (i === next ? n + 1 : n)));
  }, [active]);

  useEffect(() => {
    if (reduce || paused) return;
    const id = setTimeout(() => go(active + 1, 1), AUTOPLAY_MS);
    return () => clearTimeout(id);
  }, [active, paused, reduce, go]);

  // Slides travel in reading direction: leftwards in English, rightwards in Arabic.
  const offset = (rtl ? -1 : 1) * 60;

  return (
    <section
      aria-roledescription="carousel"
      aria-label={t("label")}
      className="relative overflow-hidden pb-16 pt-36 lg:pt-40"
      onPointerMove={(e) => {
        mx.set(e.clientX / window.innerWidth - 0.5);
        my.set(e.clientY / window.innerHeight - 0.5);
      }}
      onMouseEnter={() => setPaused(true)}
      onMouseLeave={() => setPaused(false)}
      onFocusCapture={() => setPaused(true)}
      onBlurCapture={() => setPaused(false)}
      onKeyDown={(e) => {
        if (e.key === "ArrowRight") go(active + (rtl ? -1 : 1));
        if (e.key === "ArrowLeft") go(active + (rtl ? 1 : -1));
      }}
    >
      {/* Background glow + grid; the glow shifts colour with the slide. */}
      <motion.div style={{ y: blobY }} className="pointer-events-none absolute inset-0 -z-10">
        <div className="absolute -top-32 start-1/4 size-[32rem] animate-pulse rounded-full bg-primary/25 blur-[120px] [animation-duration:6s]" />
        <motion.div animate={{ opacity: active === 0 ? 1 : 0.35 }} transition={{ duration: 1 }} className="absolute end-1/5 top-40 size-[26rem] rounded-full bg-secondary/20 blur-[120px]" />
        <motion.div animate={{ opacity: active === 1 ? 1 : 0.4 }} transition={{ duration: 1 }} className="absolute bottom-0 start-10 size-[20rem] rounded-full bg-accent/20 blur-[100px]" />
      </motion.div>
      <div className="pointer-events-none absolute inset-0 -z-10 bg-[linear-gradient(to_right,color-mix(in_oklab,var(--color-border)_45%,transparent)_1px,transparent_1px),linear-gradient(to_bottom,color-mix(in_oklab,var(--color-border)_45%,transparent)_1px,transparent_1px)] bg-[size:56px_56px] [mask-image:radial-gradient(ellipse_at_top,black_30%,transparent_70%)]" />

      <motion.div
        className="grid touch-pan-y"
        drag={reduce ? false : "x"}
        dragConstraints={{ left: 0, right: 0 }}
        dragElastic={0.15}
        dragSnapToOrigin
        onDragEnd={(_, info) => {
          if (Math.abs(info.offset.x) < 80) return;
          // Swiping towards the start shows the next slide (mirrored in Arabic).
          const forward = rtl ? info.offset.x > 0 : info.offset.x < 0;
          go(active + (forward ? 1 : -1), forward ? 1 : -1);
        }}
      >
        {SLIDES.map((slide, i) => {
          const on = i === active;
          return (
            <motion.div
              key={slide}
              role="group"
              aria-roledescription="slide"
              aria-label={t("slide", { n: i + 1, total: SLIDES.length })}
              aria-hidden={!on}
              inert={!on}
              initial={false}
              animate={on ? { opacity: 1, x: 0 } : { opacity: 0, x: reduce ? 0 : -dir * offset }}
              transition={{ duration: reduce ? 0.2 : 0.55, ease }}
              className={cn("col-start-1 row-start-1", !on && "pointer-events-none")}
            >
              {/* Re-keyed on each visit so the entrance animations play again. */}
              {slide === "members" ? <MembersSlide key={visits[0]} mx={mx} my={my} /> : <CoachesSlide key={visits[1]} active={on} />}
            </motion.div>
          );
        })}
      </motion.div>

      <div className="mx-auto mt-12 flex max-w-7xl items-center justify-center gap-4 px-6 lg:justify-start">
        <button onClick={() => go(active - 1, -1)} aria-label={t("prev")} className="glass grid size-10 place-items-center rounded-full text-subtle transition hover:text-fg">
          <ChevronLeft className="size-5 rtl:rotate-180" />
        </button>
        <div className="flex items-center gap-2" role="tablist" aria-label={t("label")}>
          {SLIDES.map((slide, i) => (
            <button
              key={slide}
              role="tab"
              aria-selected={i === active}
              aria-label={t(`tab.${slide}`)}
              onClick={() => go(i)}
              className={cn(
                "relative h-2.5 overflow-hidden rounded-full transition-all duration-500",
                i === active ? "w-24 bg-border" : "w-2.5 bg-border hover:bg-muted",
              )}
            >
              {i === active && (
                <motion.span
                  key={`${active}-${visits[i]}-${paused}`}
                  className="absolute inset-y-0 start-0 rounded-full bg-gradient-to-r from-primary to-secondary"
                  initial={{ width: reduce || paused ? "100%" : "0%" }}
                  animate={{ width: "100%" }}
                  transition={{ duration: reduce || paused ? 0 : AUTOPLAY_MS / 1000, ease: "linear" }}
                />
              )}
            </button>
          ))}
        </div>
        <button onClick={() => go(active + 1, 1)} aria-label={t("next")} className="glass grid size-10 place-items-center rounded-full text-subtle transition hover:text-fg">
          <ChevronRight className="size-5 rtl:rotate-180" />
        </button>
        <span className="hidden text-sm text-muted sm:inline">{t(`tab.${SLIDES[active]}`)}</span>
      </div>
    </section>
  );
}

/** Slide 1: the original hero for members. */
function MembersSlide({ mx, my }: { mx: MotionValue<number>; my: MotionValue<number> }) {
  const t = useTranslations("hero");
  const tp = useTranslations("plan");
  const locale = useLocale();
  const { scrollY } = useScroll();
  const phoneY = useTransform(scrollY, [0, 600], [0, -60]);
  const rotateY = useSpring(useTransform(mx, [-0.5, 0.5], [-10, 10]), { stiffness: 120, damping: 18 });
  const rotateX = useSpring(useTransform(my, [-0.5, 0.5], [8, -8]), { stiffness: 120, damping: 18 });

  return (
    <div className="mx-auto grid max-w-7xl items-center gap-16 px-6 lg:grid-cols-2">
      <div>
        <motion.span variants={fadeUp} initial="hidden" animate="show" custom={0} className="glass inline-flex items-center gap-2 rounded-full px-4 py-1.5 text-xs font-medium text-subtle">
          <Sparkles className="size-3.5 text-primary-light" />
          {t("badge")}
        </motion.span>

        <motion.h1 variants={fadeUp} initial="hidden" animate="show" custom={1} className="mt-6 text-4xl font-extrabold leading-tight tracking-tight sm:text-6xl">
          {t("title")}
          <br />
          <span className="text-gradient">{t("titleAccent")}</span>
        </motion.h1>

        <motion.p variants={fadeUp} initial="hidden" animate="show" custom={2} className="mt-6 max-w-xl text-lg text-muted">
          {t("subtitle")}
        </motion.p>

        <motion.div variants={fadeUp} initial="hidden" animate="show" custom={3} className="mt-10 flex flex-wrap gap-4">
          <Link
            href="/login"
            className="group relative inline-flex items-center gap-2 overflow-hidden rounded-full bg-gradient-to-r from-primary to-secondary px-7 py-3.5 font-semibold text-on-primary shadow-xl shadow-primary/30 transition hover:scale-[1.03]"
          >
            <span className="absolute inset-y-0 -start-1/2 w-1/3 -skew-x-12 bg-white/40 blur-md transition-all duration-700 group-hover:start-[120%]" />
            <span className="relative">{t("ctaPrimary")}</span>
            <ArrowRight className="relative size-4 transition group-hover:translate-x-1 rtl:rotate-180 rtl:group-hover:-translate-x-1" />
          </Link>
          <a href="#how" className="glass rounded-full px-7 py-3.5 font-semibold text-subtle transition hover:text-fg">
            {t("ctaSecondary")}
          </a>
        </motion.div>
      </div>

      <motion.div style={{ y: phoneY }} className="relative mx-auto w-full max-w-sm [perspective:1200px]">
        <motion.div style={{ rotateX, rotateY }} className="[transform-style:preserve-3d]">
          <PlanPreview />
        </motion.div>
        <FloatChip className="-start-10 top-10 hidden sm:flex" delay={1.1} icon={<Flame className="text-accent" />} title={`${formatNumber(2140, locale)} ${t("preview.kcal")}`} label={t("preview.chipKcal")} />
        <FloatChip className="-end-12 top-1/2 hidden sm:flex" delay={1.3} icon={<Salad className="text-success" />} title={`${formatNumber(165, locale)} ${tp("g")}`} label={t("preview.chipProtein")} />
        <FloatChip className="-start-6 bottom-6 hidden sm:flex" delay={1.5} icon={<Activity className="text-secondary" />} title={t("preview.chipInbody")} label={t("preview.chipInbodySub")} />
      </motion.div>
    </div>
  );
}

/** Slide 2: the Coach Bundle, with a squad of animated stick figures and a sample team board. */
function CoachesSlide({ active }: { active: boolean }) {
  const t = useTranslations("hero.coach");
  const locale = useLocale();

  return (
    <div className="mx-auto grid max-w-7xl items-center gap-16 px-6 lg:grid-cols-2">
      <div>
        <motion.span variants={fadeUp} initial="hidden" animate="show" custom={0} className="inline-flex items-center gap-2 rounded-full border border-accent/40 bg-accent/10 px-4 py-1.5 text-xs font-semibold text-accent">
          <Trophy className="size-3.5" />
          {t("badge")}
        </motion.span>

        <motion.h2 variants={fadeUp} initial="hidden" animate="show" custom={1} className="mt-6 text-4xl font-extrabold leading-tight tracking-tight sm:text-6xl">
          {t("title")}
          <br />
          <span className="text-gradient">{t("titleAccent")}</span>
        </motion.h2>

        <motion.p variants={fadeUp} initial="hidden" animate="show" custom={2} className="mt-6 max-w-xl text-lg text-muted">
          {t("subtitle")}
        </motion.p>

        <motion.ul variants={fadeUp} initial="hidden" animate="show" custom={3} className="mt-6 flex flex-wrap gap-2 text-sm">
          {(["kids", "noLogin", "review"] as const).map((k) => (
            <li key={k} className="glass inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-subtle">
              <Check className="size-4 text-primary" /> {t(`points.${k}`)}
            </li>
          ))}
        </motion.ul>

        <motion.div variants={fadeUp} initial="hidden" animate="show" custom={4} className="mt-10 flex flex-wrap gap-4">
          <Link
            href="/coaches"
            className="group relative inline-flex items-center gap-2 overflow-hidden rounded-full bg-gradient-to-r from-accent to-primary px-7 py-3.5 font-semibold text-on-primary shadow-xl shadow-accent/30 transition hover:scale-[1.03]"
          >
            <span className="absolute inset-y-0 -start-1/2 w-1/3 -skew-x-12 bg-white/40 blur-md transition-all duration-700 group-hover:start-[120%]" />
            <span className="relative">{t("cta")}</span>
            <ArrowRight className="relative size-4 transition group-hover:translate-x-1 rtl:rotate-180 rtl:group-hover:-translate-x-1" />
          </Link>
          <Link href="/coaches#tiers" className="glass rounded-full px-7 py-3.5 font-semibold text-subtle transition hover:text-fg">
            {t("ctaSecondary")}
          </Link>
        </motion.div>
      </div>

      <div className="relative mx-auto w-full max-w-md">
        <TeamPreview animate={active} />
        <FloatChip className="-end-8 -top-4 hidden sm:flex" delay={1.2} icon={<ClipboardCheck className="text-primary-light" />} title={t("chipConfirm")} label={t("chipConfirmSub")} />
        <FloatChip
          className="-start-10 bottom-10 hidden sm:flex"
          delay={1.4}
          icon={<Users className="text-accent" />}
          title={t("chipQuota", { meals: formatNumber(8, locale), inbody: formatNumber(4, locale) })}
          label={t("chipQuotaSub")}
        />
      </div>
    </div>
  );
}

/** A sample team board: a squad warming up, then players with their latest change and status. */
function TeamPreview({ animate }: { animate: boolean }) {
  const t = useTranslations("hero.coach.preview");
  const locale = useLocale();
  const n = (v: number) => formatNumber(Math.abs(v), locale, 1);
  const players = [
    { name: t("p1"), meta: t("p1meta"), change: -1.4, unit: "%", flag: "ready" as const },
    { name: t("p2"), meta: t("p2meta"), change: 0.8, unit: "kg", flag: "waiting" as const },
    { name: t("p3"), meta: t("p3meta"), change: -0.6, unit: "%", flag: "inbody" as const },
  ];
  const flagStyle = { ready: "bg-primary/15 text-primary-light", waiting: "bg-accent/15 text-accent", inbody: "bg-warning/15 text-warning" };

  return (
    <motion.div
      initial={{ opacity: 0, y: 40, rotate: 2 }}
      animate={{ opacity: 1, y: 0, rotate: 0 }}
      transition={{ duration: 0.9, delay: 0.3, ease }}
      className="relative overflow-hidden rounded-[2rem] border border-border bg-surface p-5 shadow-[0_40px_120px_-30px] shadow-accent/30"
    >
      <div className="flex items-center justify-between text-xs">
        <span className="flex items-center gap-2 font-semibold"><Users className="size-4 text-accent" /> {t("team")}</span>
        <span className="rounded-full bg-card px-2.5 py-1 text-muted">{t("count", { n: formatNumber(18, locale), limit: formatNumber(25, locale) })}</span>
      </div>

      {/* The squad only animates while its slide is showing. */}
      <div className="mt-3 flex items-end justify-center gap-1 rounded-2xl bg-bg/60 px-2 pt-2" aria-hidden>
        {animate &&
          (["jumping_jack", "high_knees", "squat", "lunge", "climber"] as const).map((p, i) => (
            <motion.div key={p} initial={{ opacity: 0, y: 16 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.5 + i * 0.1, duration: 0.5, ease }} className={i === 2 ? "w-20" : "w-14"}>
              <ExerciseFigure pattern={p} />
            </motion.div>
          ))}
        {!animate && <div className="h-20" />}
      </div>

      <div className="mt-4 space-y-2.5">
        {players.map((p, i) => (
          <motion.div
            key={p.name}
            initial={{ opacity: 0, x: 30 }}
            animate={{ opacity: 1, x: 0 }}
            transition={{ delay: 1 + i * 0.2, duration: 0.6, ease }}
            className="flex items-center gap-3 rounded-2xl border border-border/70 bg-card/70 p-3"
          >
            <span className="grid size-9 shrink-0 place-items-center rounded-full bg-gradient-to-br from-primary/30 to-accent/30 text-sm font-bold">{p.name.charAt(0)}</span>
            <div className="min-w-0 flex-1">
              <p className="truncate text-sm font-medium">{p.name}</p>
              <p className="text-[11px] text-muted">{p.meta}</p>
            </div>
            <span dir="ltr" className={cn("text-xs font-semibold", p.change < 0 ? "text-primary-light" : "text-secondary")}>
              {p.change < 0 ? "−" : "+"}{n(p.change)}{p.unit}
            </span>
            <span className={cn("rounded-full px-2 py-0.5 text-[10px] font-semibold", flagStyle[p.flag])}>{t(`flag.${p.flag}`)}</span>
          </motion.div>
        ))}
      </div>
    </motion.div>
  );
}

function FloatChip({ className, delay, icon, label, title }: { className: string; delay: number; icon: React.ReactNode; label: string; title: string }) {
  return (
    <motion.div
      initial={{ opacity: 0, scale: 0.85, y: 20 }}
      animate={{ opacity: 1, scale: 1, y: 0 }}
      transition={{ delay, duration: 0.7, ease }}
      className={`absolute z-10 ${className}`}
    >
      <div className="glass flex animate-float items-center gap-3 rounded-2xl px-4 py-3 shadow-2xl" style={{ animationDelay: `${delay}s` }}>
        <span className="grid size-9 place-items-center rounded-xl bg-card [&>svg]:size-5">{icon}</span>
        <div>
          <p className="text-sm font-bold">{title}</p>
          <p className="text-[11px] text-muted">{label}</p>
        </div>
      </div>
    </motion.div>
  );
}

/** A phone showing a sample day: a calorie ring, macro bars and meals that arrive one by one. */
function PlanPreview() {
  const t = useTranslations("hero.preview");
  const locale = useLocale();
  const n = (v: number) => formatNumber(v, locale);
  const target = 2140;
  const eaten = 1890;
  const r = 52;
  const c = 2 * Math.PI * r;

  const macros = [
    { label: t("protein"), value: 152, target: 165, color: "bg-primary" },
    { label: t("carbs"), value: 205, target: 230, color: "bg-secondary" },
    { label: t("fat"), value: 58, target: 70, color: "bg-accent" },
  ];
  const meals = [
    { icon: Coffee, type: t("breakfast"), name: t("meal1"), kcal: 520 },
    { icon: Sun, type: t("lunch"), name: t("meal2"), kcal: 760 },
    { icon: Moon, type: t("dinner"), name: t("meal3"), kcal: 610 },
  ];

  return (
    <motion.div
      initial={{ opacity: 0, y: 40, rotate: -2 }}
      animate={{ opacity: 1, y: 0, rotate: 0 }}
      transition={{ duration: 0.9, delay: 0.3, ease }}
      className="relative rounded-[2.75rem] border border-border bg-surface p-3 shadow-[0_40px_120px_-30px] shadow-primary/30"
    >
      <div className="absolute start-1/2 top-3 z-10 h-5 w-24 -translate-x-1/2 rounded-full bg-bg rtl:translate-x-1/2" />
      <div className="space-y-4 overflow-hidden rounded-[2.25rem] bg-bg px-5 pb-6 pt-10">
        <div className="flex items-center justify-between text-xs">
          <span className="font-semibold">{t("today")}</span>
          <span className="rounded-full bg-card px-2.5 py-1 text-muted">{t("day")}</span>
        </div>

        <div className="flex items-center gap-5">
          <div className="relative size-32 shrink-0">
            <svg viewBox="0 0 120 120" className="size-full -rotate-90">
              <circle cx="60" cy="60" r={r} fill="none" stroke="var(--color-border)" strokeWidth="10" />
              <motion.circle
                cx="60" cy="60" r={r} fill="none" stroke="url(#ring)" strokeWidth="10" strokeLinecap="round"
                strokeDasharray={c}
                initial={{ strokeDashoffset: c }}
                animate={{ strokeDashoffset: c * (1 - eaten / target) }}
                transition={{ duration: 1.6, delay: 0.8, ease }}
              />
              <defs>
                <linearGradient id="ring" x1="0" y1="0" x2="1" y2="1">
                  <stop offset="0%" stopColor="var(--color-primary)" />
                  <stop offset="100%" stopColor="var(--color-secondary)" />
                </linearGradient>
              </defs>
            </svg>
            <div className="absolute inset-0 grid place-items-center text-center">
              <div>
                <p className="text-2xl font-extrabold">{n(eaten)}</p>
                <p className="text-[10px] text-muted">{t("of", { target: n(target) })} {t("kcal")}</p>
              </div>
            </div>
          </div>
          <div className="w-full space-y-3">
            {macros.map((m, i) => (
              <div key={m.label} className="space-y-1">
                <div className="flex justify-between text-[11px]">
                  <span className="text-muted">{m.label}</span>
                  <span className="text-subtle">{n(m.value)}/{n(m.target)}</span>
                </div>
                <div className="h-1.5 overflow-hidden rounded-full bg-border/70">
                  <motion.div
                    className={`h-full rounded-full ${m.color}`}
                    initial={{ width: 0 }}
                    animate={{ width: `${(m.value / m.target) * 100}%` }}
                    transition={{ duration: 1.2, delay: 1 + i * 0.15, ease }}
                  />
                </div>
              </div>
            ))}
          </div>
        </div>

        <div className="space-y-2.5">
          {meals.map((m, i) => (
            <motion.div
              key={m.type}
              initial={{ opacity: 0, x: 30 }}
              animate={{ opacity: 1, x: 0 }}
              transition={{ delay: 1.4 + i * 0.2, duration: 0.6, ease }}
              className="flex items-center gap-3 rounded-2xl border border-border/70 bg-card/70 p-3"
            >
              <span className="grid size-9 shrink-0 place-items-center rounded-xl bg-primary/15 text-primary-light">
                <m.icon className="size-4" />
              </span>
              <div className="min-w-0 flex-1">
                <p className="text-[10px] uppercase tracking-wide text-muted">{m.type}</p>
                <p className="truncate text-sm font-medium">{m.name}</p>
              </div>
              <span className="text-xs font-semibold text-subtle">{n(m.kcal)}</span>
            </motion.div>
          ))}
        </div>

        <motion.div
          initial={{ opacity: 0 }}
          animate={{ opacity: 1 }}
          transition={{ delay: 2.1 }}
          className="flex items-center justify-between rounded-2xl bg-accent/10 px-4 py-3 text-xs"
        >
          <span className="flex items-center gap-2 font-semibold">
            <Wallet className="size-4 text-accent" /> {t("budget", { cost: formatEgp(95, locale) })}
          </span>
          <span className="text-success">{t("withinBudget")}</span>
        </motion.div>
      </div>
    </motion.div>
  );
}
