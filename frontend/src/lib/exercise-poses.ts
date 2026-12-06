/**
 * Poses for the animated exercise figures. A pose is a hip position plus the absolute angle (degrees, SVG
 * coordinates: 0 = right, 90 = down) of each body segment, so limbs keep their length while they move.
 * Each pattern moves between pose `a` and pose `b`. The figure faces right in a 120 × 120 box, floor at y = 110.
 * Front view patterns (`wide`) draw shoulders and hips apart.
 */

export type Pt = [number, number];

export type Pose = {
  hip: Pt;
  torso: number;
  arm: number;
  fore: number;
  thigh: number;
  shin: number;
  /** Back (or left, in front view) limbs; default to the front ones. */
  arm2?: number;
  fore2?: number;
  thigh2?: number;
  shin2?: number;
  /** Foot angle relative to the shin (-90 = flat when standing). */
  toe?: number;
};

export type Scene = "bench" | "bar" | "wall" | "seat" | "bike";

export type PatternDef = { a: Pose; b: Pose; wide?: boolean; scene?: Scene; seconds?: number; anchor?: Pt };

export const FLOOR = 110;
const L = { torso: 28, neck: 9, arm: 15, fore: 14, thigh: 19, shin: 19, toe: 6 };

// Arms hang slightly forward so they don't hide behind the body line.
const STAND: Pose = { hip: [60, 72], torso: -90, arm: 78, fore: 96, thigh: 90, shin: 90 };
const PUSHUP_UP: Pose = { hip: [52.6, 92.8], torso: -25, arm: 90, fore: 90, thigh: 155, shin: 155 };
const ALL_FOURS: Pose = { hip: [46, 91], torso: -21, arm: 90, fore: 90, thigh: 90, shin: 180 };
const HINGE_LOW: Pose = { hip: [54, 73.7], torso: -20, arm: 90, fore: 90, thigh: 66, shin: 95 };

export const PATTERNS = {
  squat: {
    a: { ...STAND, hip: [62, 72] },
    b: { hip: [51.3, 89.5], torso: -60, arm: 0, fore: 0, thigh: 10, shin: 115 },
  },
  wall_sit: {
    a: { hip: [49, 91], torso: -90, arm: 60, fore: 0, thigh: 0, shin: 90 },
    b: { hip: [49, 90.5], torso: -91, arm: 58, fore: -2, thigh: -1, shin: 91 },
    scene: "wall",
    seconds: 3,
  },
  lunge: {
    a: { ...STAND, hip: [68, 72] },
    b: { hip: [50.8, 89.4], torso: -90, arm: 90, fore: 90, thigh: 5, shin: 95, thigh2: 115, shin2: 170 },
    seconds: 2.2,
  },
  hinge: { a: STAND, b: HINGE_LOW, seconds: 2.2 },
  pushup: {
    a: PUSHUP_UP,
    b: { hip: [55.5, 101.5], torso: -11.4, arm: 165.3, fore: 46.7, thigh: 168.6, shin: 168.6 },
  },
  bench_press: {
    a: { hip: [40, 82], torso: 0, arm: 270, fore: 270, thigh: 150, shin: 90 },
    b: { hip: [40, 82], torso: 0, arm: 160, fore: 290, thigh: 150, shin: 90 },
    scene: "bench",
  },
  row: { a: HINGE_LOW, b: { ...HINGE_LOW, arm: 210, fore: 90 }, anchor: [114, 70] },
  pullup: {
    a: { hip: [60, 72], torso: -90, arm: -90, fore: -90, thigh: 90, shin: 105 },
    b: { hip: [60, 58], torso: -90, arm: -34.4, fore: -152.3, thigh: 90, shin: 105 },
    scene: "bar",
    anchor: [60, 2],
    seconds: 2.2,
  },
  overhead_press: { a: { ...STAND, arm: 70, fore: -100 }, b: { ...STAND, arm: -85, fore: -88 } },
  lateral_raise: {
    a: { ...STAND, arm: 80, fore: 80, arm2: 100, fore2: 100 },
    b: { ...STAND, arm: 5, fore: 0, arm2: 175, fore2: 180 },
    wide: true,
    anchor: [112, 108],
  },
  curl: { a: { ...STAND, arm: 82, fore: 88 }, b: { ...STAND, arm: 82, fore: -62 }, anchor: [112, 108] },
  triceps: { a: { ...STAND, arm: -112, fore: 125 }, b: { ...STAND, arm: -112, fore: 255 }, anchor: [100, 4] },
  plank: {
    a: { hip: [50.6, 100.9], torso: -12.2, arm: 90, fore: 0, thigh: 167.8, shin: 167.8 },
    b: { hip: [50.6, 99.4], torso: -15, arm: 90, fore: 0, thigh: 165.5, shin: 165.5 },
    seconds: 3,
  },
  superman: {
    a: { hip: [52, 104], torso: 0, arm: 0, fore: 0, thigh: 180, shin: 180 },
    b: { hip: [52, 104], torso: -8, arm: -12, fore: -12, thigh: 172, shin: 172 },
    seconds: 2.4,
  },
  all_fours: {
    a: ALL_FOURS,
    b: { ...ALL_FOURS, arm: -5, fore: -5, thigh: 178, shin: 178, arm2: 90, fore2: 90, thigh2: 90, shin2: 180 },
    seconds: 2.4,
  },
  donkey_kick: { a: ALL_FOURS, b: { ...ALL_FOURS, thigh: 200, shin: 270, thigh2: 90, shin2: 180 } },
  climber: { a: PUSHUP_UP, b: { ...PUSHUP_UP, thigh: 30, shin: 160, thigh2: 155, shin2: 155 }, seconds: 0.8 },
  crunch: {
    a: { hip: [50, 104], torso: 180, arm: -150, fore: 20, thigh: -55, shin: 60 },
    b: { hip: [50, 104], torso: 210, arm: -120, fore: 60, thigh: -55, shin: 60 },
  },
  leg_raise: {
    a: { hip: [60, 104], torso: 180, arm: 0, fore: 0, thigh: 0, shin: 0 },
    b: { hip: [60, 104], torso: 180, arm: 0, fore: 0, thigh: -80, shin: -80 },
    seconds: 2.2,
  },
  bridge: {
    a: { hip: [60, 105], torso: 180, arm: 10, fore: 0, thigh: -46.3, shin: 68.7 },
    b: { hip: [58, 90], torso: 152, arm: 25, fore: 0, thigh: 0.8, shin: 80.9 },
  },
  leg_extension: {
    a: { hip: [55, 80], torso: -95, arm: 100, fore: 90, thigh: 0, shin: 90 },
    b: { hip: [55, 80], torso: -95, arm: 100, fore: 90, thigh: 0, shin: 5 },
    scene: "seat",
  },
  calf_raise: { a: { ...STAND, toe: -90 }, b: { ...STAND, hip: [60, 66.5], toe: -30 }, seconds: 1.4 },
  jumping_jack: {
    a: { ...STAND, arm: 80, fore: 80, arm2: 100, fore2: 100, thigh: 88, shin: 88, thigh2: 92, shin2: 92 },
    b: { hip: [60, 73], torso: -90, arm: -55, fore: -60, arm2: 235, fore2: 240, thigh: 72, shin: 72, thigh2: 108, shin2: 108 },
    wide: true,
    seconds: 1,
  },
  high_knees: {
    a: { hip: [60, 72], torso: -90, arm: 60, fore: -20, arm2: 120, fore2: 80, thigh: 5, shin: 95, thigh2: 90, shin2: 92 },
    b: { hip: [60, 72], torso: -90, arm: 120, fore: 80, arm2: 60, fore2: -20, thigh: 90, shin: 92, thigh2: 5, shin2: 95 },
    seconds: 0.7,
  },
  walk: {
    a: { hip: [60, 73], torso: -88, arm: 110, fore: 80, arm2: 70, fore2: 100, thigh: 70, shin: 100, thigh2: 110, shin2: 80 },
    b: { hip: [60, 73], torso: -88, arm: 70, fore: 100, arm2: 110, fore2: 80, thigh: 110, shin: 80, thigh2: 70, shin2: 100 },
    seconds: 1.3,
  },
  bike: {
    a: { hip: [50, 72], torso: -70, arm: 30, fore: 15, thigh: 20, shin: 100, thigh2: 50, shin2: 60 },
    b: { hip: [50, 72], torso: -70, arm: 30, fore: 15, thigh: 50, shin: 60, thigh2: 20, shin2: 100 },
    scene: "bike",
    seconds: 1,
  },
} satisfies Record<string, PatternDef>;

export type PatternName = keyof typeof PATTERNS;

export function patternOf(name: string | null | undefined): PatternDef {
  return (PATTERNS as Record<string, PatternDef>)[name ?? ""] ?? PATTERNS.squat;
}

export type Joints = {
  head: Pt;
  sh: Pt;
  sh2: Pt;
  hip: Pt;
  hip2: Pt;
  elbow: Pt;
  hand: Pt;
  knee: Pt;
  foot: Pt;
  toe: Pt;
  elbow2: Pt;
  hand2: Pt;
  knee2: Pt;
  foot2: Pt;
  toe2: Pt;
};

const rad = (d: number) => (d * Math.PI) / 180;
const step = ([x, y]: Pt, angle: number, len: number): Pt => [x + len * Math.cos(rad(angle)), y + len * Math.sin(rad(angle))];
const mix = (a: number, b: number, t: number) => a + (b - a) * t;

/** Joint positions at progress t (0 = pose a, 1 = pose b). */
export function solve(def: PatternDef, t: number): Joints {
  const { a, b } = def;
  type Angle = "torso" | "arm" | "fore" | "thigh" | "shin";
  const f = (k: keyof Omit<Pose, "hip" | "toe">, fallback: Angle) => mix(a[k] ?? a[fallback], b[k] ?? b[fallback], t);
  const p = {
    torso: f("torso", "torso"),
    arm: f("arm", "arm"),
    fore: f("fore", "fore"),
    thigh: f("thigh", "thigh"),
    shin: f("shin", "shin"),
    arm2: f("arm2", "arm"),
    fore2: f("fore2", "fore"),
    thigh2: f("thigh2", "thigh"),
    shin2: f("shin2", "shin"),
    toe: mix(a.toe ?? -90, b.toe ?? -90, t),
  };
  const hipC: Pt = [mix(a.hip[0], b.hip[0], t), mix(a.hip[1], b.hip[1], t)];
  const shC = step(hipC, p.torso, L.torso);
  const head = step(shC, p.torso, L.neck);
  const off = def.wide ? 7 : 0;
  const hipOff = def.wide ? 4 : 0;
  const sh: Pt = [shC[0] + off, shC[1]];
  const sh2: Pt = [shC[0] - off, shC[1]];
  const hip: Pt = [hipC[0] + hipOff, hipC[1]];
  const hip2: Pt = [hipC[0] - hipOff, hipC[1]];

  const elbow = step(sh, p.arm, L.arm);
  const elbow2 = step(sh2, p.arm2, L.arm);
  const knee = step(hip, p.thigh, L.thigh);
  const knee2 = step(hip2, p.thigh2, L.thigh);
  const foot = step(knee, p.shin, L.shin);
  const foot2 = step(knee2, p.shin2, L.shin);
  // Front view: feet point outwards; side view: forward, relative to the shin.
  const toeAngle = def.wide ? 0 : p.shin + p.toe;
  const toe2Angle = def.wide ? 180 : p.shin2 + p.toe;

  return {
    head,
    sh,
    sh2,
    hip,
    hip2,
    elbow,
    hand: step(elbow, p.fore, L.fore),
    knee,
    foot,
    toe: step(foot, toeAngle, L.toe),
    elbow2,
    hand2: step(elbow2, p.fore2, L.fore),
    knee2,
    foot2,
    toe2: step(foot2, toe2Angle, L.toe),
  };
}

const pt = ([x, y]: Pt) => `${x.toFixed(1)} ${y.toFixed(1)}`;

/** SVG path data for the body: front limbs + torso, and the back limbs (drawn fainter). */
export function bodyPaths(j: Joints, wide = false) {
  const torso = wide
    ? `M${pt(j.sh2)} L${pt(j.sh)} M${pt([(j.sh[0] + j.sh2[0]) / 2, j.sh[1]])} L${pt([(j.hip[0] + j.hip2[0]) / 2, j.hip[1]])} M${pt(j.hip2)} L${pt(j.hip)}`
    : `M${pt(j.hip)} L${pt(j.sh)}`;
  return {
    front: `${torso} M${pt(j.sh)} L${pt(j.elbow)} L${pt(j.hand)} M${pt(j.hip)} L${pt(j.knee)} L${pt(j.foot)} L${pt(j.toe)}`,
    back: `M${pt(j.sh2)} L${pt(j.elbow2)} L${pt(j.hand2)} M${pt(j.hip2)} L${pt(j.knee2)} L${pt(j.foot2)} L${pt(j.toe2)}`,
  };
}
