"use client";

import { useEffect, useId, useMemo, useRef } from "react";
import { useInView, useReducedMotion } from "framer-motion";
import { bodyPaths, FLOOR, patternOf, solve, type Joints, type PatternDef, type Pt, type Scene } from "@/lib/exercise-poses";
import { cn } from "@/lib/utils";

const f = (n: number) => n.toFixed(1);

/** Static bits around the figure: bench, pull-up bar, wall, seat, bike. */
function SceneProps({ scene }: { scene?: Scene }) {
  const s = { stroke: "var(--color-border)", strokeWidth: 3, strokeLinecap: "round" as const, fill: "none" };
  switch (scene) {
    case "bench":
      return (
        <g {...s}>
          <rect x="26" y="86" width="52" height="5" rx="2.5" fill="var(--color-border)" stroke="none" />
          <path d="M34 91 V110 M70 91 V110" />
        </g>
      );
    case "bar":
      return <path {...s} d="M38 13 H82 M42 13 V6 M78 13 V6" />;
    case "wall":
      return <path {...s} strokeWidth={4} d="M43 30 V110" />;
    case "seat":
      return (
        <g {...s}>
          <rect x="38" y="82" width="30" height="5" rx="2.5" fill="var(--color-border)" stroke="none" />
          <path d="M40 84 L37 46 M53 87 V110 M70 110 L84 104" />
        </g>
      );
    case "bike":
      return (
        <g {...s}>
          <path d="M43 74 H57 M50 74 L58 100 L84 58 M80 57 H91 M40 108 H92 M58 100 L68 100" />
          <circle cx="68" cy="100" r="5" />
        </g>
      );
    default:
      return null;
  }
}

/**
 * An original animated line figure doing the exercise, drawn from a movement pattern (squat, push-up, row…).
 * Animates only while visible; shows a still pose for people who prefer reduced motion.
 */
export function ExerciseFigure({
  pattern,
  equipment,
  className,
  label,
}: {
  pattern?: string | null;
  equipment?: string | null;
  className?: string;
  /** Accessible name, e.g. the exercise name. */
  label?: string;
}) {
  const def: PatternDef = useMemo(() => patternOf(pattern), [pattern]);
  const svg = useRef<SVGSVGElement>(null);
  const inView = useInView(svg, { margin: "120px" });
  const reduce = useReducedMotion();
  const gid = `fig${useId().replace(/[^a-zA-Z0-9]/g, "")}`;
  const still = useMemo(() => solve(def, 1), [def]);
  const paths = bodyPaths(still, def.wide);
  const weights = equipment === "dumbbells" ? "dumbbell" : equipment === "barbell" ? "plate" : null;
  const line = equipment === "bands" ? "band" : equipment === "cable" ? "cable" : null;
  const anchor: Pt = def.anchor ?? [114, 40];

  useEffect(() => {
    const el = svg.current;
    if (!el || reduce || !inView) return;
    const q = (k: string) => el.querySelector<SVGElement>(`[data-p="${k}"]`);
    const parts = { front: q("front"), back: q("back"), head: q("head"), w1: q("w1"), w2: q("w2"), line: q("line") };

    const draw = (j: Joints) => {
      const p = bodyPaths(j, def.wide);
      parts.front?.setAttribute("d", p.front);
      parts.back?.setAttribute("d", p.back);
      parts.head?.setAttribute("cx", f(j.head[0]));
      parts.head?.setAttribute("cy", f(j.head[1]));
      parts.w1?.setAttribute("transform", `translate(${f(j.hand[0])} ${f(j.hand[1])})`);
      parts.w2?.setAttribute("transform", `translate(${f(j.hand2[0])} ${f(j.hand2[1])})`);
      parts.line?.setAttribute("d", lineD(j));
    };

    const ms = (def.seconds ?? 1.8) * 1000;
    const start = performance.now();
    let raf = 0;
    const loop = (now: number) => {
      // Smooth there-and-back: 0 → 1 → 0 with ease in/out.
      const phase = ((now - start) % ms) / ms;
      draw(solve(def, 0.5 - 0.5 * Math.cos(2 * Math.PI * phase)));
      raf = requestAnimationFrame(loop);
    };
    raf = requestAnimationFrame(loop);
    return () => cancelAnimationFrame(raf);
    // lineD only depends on values captured below.
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [def, inView, reduce, line]);

  function lineD(j: Joints) {
    if (line === "band") return `M${f(j.foot[0])} ${f(j.foot[1])} Q${f((j.foot[0] + j.hand[0]) / 2 + 8)} ${f((j.foot[1] + j.hand[1]) / 2)} ${f(j.hand[0])} ${f(j.hand[1])}`;
    if (line === "cable") return `M${f(anchor[0])} ${f(anchor[1])} L${f(j.hand[0])} ${f(j.hand[1])}`;
    return "";
  }

  const weight = (key: "w1" | "w2", at: Pt, faint = false) =>
    weights === "dumbbell" ? (
      <g data-p={key} transform={`translate(${f(at[0])} ${f(at[1])})`} opacity={faint ? 0.45 : 1}>
        <rect x="-5" y="-1" width="10" height="2" rx="1" fill="var(--color-accent)" />
        <rect x="-7" y="-3.5" width="3.5" height="7" rx="1" fill="var(--color-accent)" />
        <rect x="3.5" y="-3.5" width="3.5" height="7" rx="1" fill="var(--color-accent)" />
      </g>
    ) : weights === "plate" ? (
      <g data-p={key} transform={`translate(${f(at[0])} ${f(at[1])})`} opacity={faint ? 0 : 1}>
        <circle r="7" fill="none" stroke="var(--color-accent)" strokeWidth="3" />
        <circle r="1.6" fill="var(--color-accent)" />
      </g>
    ) : null;

  return (
    <svg
      ref={svg}
      viewBox="0 0 120 120"
      role="img"
      aria-label={label}
      className={cn("block", className)}
      strokeLinecap="round"
      strokeLinejoin="round"
    >
      <defs>
        <linearGradient id={gid} x1="0" y1="0" x2="120" y2="120" gradientUnits="userSpaceOnUse">
          <stop offset="0" stopColor="var(--color-primary-light)" />
          <stop offset="1" stopColor="var(--color-secondary)" />
        </linearGradient>
      </defs>
      <path d={`M6 ${FLOOR + 2} H114`} stroke="var(--color-border)" strokeWidth="2" opacity="0.7" />
      <SceneProps scene={def.scene} />
      {line && (
        <path
          data-p="line"
          d={lineD(still)}
          fill="none"
          stroke="var(--color-accent)"
          strokeWidth="1.6"
          strokeDasharray={line === "band" ? "3 2" : undefined}
          opacity="0.8"
        />
      )}
      <path data-p="back" d={paths.back} fill="none" stroke={`url(#${gid})`} strokeWidth="4.5" opacity={def.wide ? 1 : 0.4} />
      {weight("w2", still.hand2, !def.wide)}
      <path data-p="front" d={paths.front} fill="none" stroke={`url(#${gid})`} strokeWidth="4.5" />
      <circle data-p="head" cx={f(still.head[0])} cy={f(still.head[1])} r="6" fill={`url(#${gid})`} />
      {weight("w1", still.hand)}
    </svg>
  );
}
