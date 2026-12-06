import { cn } from "@/lib/utils";

/** A placeholder block with a light sweeping across it. */
export function Skeleton({ className }: { className?: string }) {
  return <div aria-hidden className={cn("skeleton rounded-lg", className)} />;
}

/** Wraps a page skeleton so screen readers hear "loading" once instead of many empty blocks. */
function Busy({ children, className }: { children: React.ReactNode; className?: string }) {
  return (
    <div role="status" aria-busy="true" aria-live="polite" className={cn("skeleton-in", className)}>
      {children}
    </div>
  );
}

export function HeaderSkeleton() {
  return (
    <div className="sticky top-0 z-30 border-b border-border/60 bg-bg/80 backdrop-blur-lg">
      <div className="mx-auto flex max-w-5xl items-center justify-between gap-3 px-4 py-3 sm:px-6">
        <div className="flex items-center gap-3">
          <Skeleton className="size-8 rounded-lg" />
          <Skeleton className="hidden h-4 w-20 sm:block" />
        </div>
        <div className="flex items-center gap-2">
          {Array.from({ length: 5 }, (_, i) => (
            <Skeleton key={i} className="size-9 rounded-xl lg:w-24" />
          ))}
        </div>
      </div>
    </div>
  );
}

function TitleSkeleton({ sub = true, action = false }: { sub?: boolean; action?: boolean }) {
  return (
    <div className="flex flex-wrap items-end justify-between gap-4">
      <div className="space-y-2.5">
        <Skeleton className="h-8 w-56 max-w-[70vw]" />
        {sub && <Skeleton className="h-4 w-72 max-w-[80vw]" />}
      </div>
      {action && <Skeleton className="h-11 w-36 rounded-xl" />}
    </div>
  );
}

/** The macro targets card (ring + four rows). */
export function TargetsCardSkeleton() {
  return (
    <div className="glass flex h-full min-h-80 flex-col gap-6 rounded-2xl p-6 sm:flex-row sm:items-center sm:p-8">
      <Skeleton className="mx-auto size-40 shrink-0 rounded-full" />
      <div className="flex-1 space-y-5">
        {Array.from({ length: 4 }, (_, i) => (
          <div key={i} className="space-y-2">
            <div className="flex justify-between">
              <Skeleton className="h-3.5 w-20" />
              <Skeleton className="h-3.5 w-14" />
            </div>
            <Skeleton className="h-2 w-full rounded-full" />
          </div>
        ))}
      </div>
    </div>
  );
}

/** The "your plan" card on the dashboard. */
export function PlanCardSkeleton() {
  return (
    <div className="glass flex h-full min-h-80 flex-col rounded-2xl p-6 sm:p-8">
      <Skeleton className="mb-4 size-12 rounded-xl" />
      <Skeleton className="h-6 w-40" />
      <Skeleton className="mt-2 h-4 w-56 max-w-full" />
      <div className="mt-6 space-y-3">
        <div className="flex justify-between">
          <Skeleton className="h-4 w-24" />
          <Skeleton className="h-4 w-10" />
        </div>
        <div className="flex justify-between">
          <Skeleton className="h-4 w-28" />
          <Skeleton className="h-4 w-16" />
        </div>
      </div>
      <div className="mt-auto space-y-3 pt-8">
        <Skeleton className="h-12 w-full rounded-xl" />
        <Skeleton className="h-11 w-full rounded-xl" />
      </div>
    </div>
  );
}

export function DashboardSkeleton() {
  return (
    <Busy className="space-y-6">
      <div className="space-y-2.5">
        <Skeleton className="h-9 w-64 max-w-[70vw]" />
        <Skeleton className="h-4 w-80 max-w-[85vw]" />
      </div>
      <div className="grid gap-6 lg:grid-cols-5">
        <div className="lg:col-span-3">
          <TargetsCardSkeleton />
        </div>
        <div className="lg:col-span-2">
          <PlanCardSkeleton />
        </div>
      </div>
    </Busy>
  );
}

function MealCardSkeleton() {
  return (
    <div className="glass rounded-2xl p-5">
      <div className="flex items-center gap-3">
        <Skeleton className="size-10 rounded-xl" />
        <div className="flex-1 space-y-2">
          <Skeleton className="h-4 w-32" />
          <Skeleton className="h-3 w-48 max-w-full" />
        </div>
        <Skeleton className="h-8 w-20 rounded-lg" />
      </div>
      <div className="mt-4 space-y-2.5">
        {Array.from({ length: 3 }, (_, i) => (
          <div key={i} className="flex justify-between gap-4">
            <Skeleton className="h-3.5 w-1/2" />
            <Skeleton className="h-3.5 w-16" />
          </div>
        ))}
      </div>
    </div>
  );
}

/** The meal plan: title, view switch, day tabs and meal cards. */
export function PlanSkeleton() {
  return (
    <Busy className="space-y-6">
      <TitleSkeleton action />
      <Skeleton className="h-11 w-full rounded-2xl sm:w-72" />
      <div className="flex gap-1 overflow-hidden rounded-2xl border border-border/60 bg-surface/60 p-1">
        {Array.from({ length: 7 }, (_, i) => (
          <Skeleton key={i} className="h-14 min-w-16 flex-1 rounded-xl" />
        ))}
      </div>
      <div className="grid gap-4 md:grid-cols-2">
        {Array.from({ length: 4 }, (_, i) => (
          <MealCardSkeleton key={i} />
        ))}
      </div>
    </Busy>
  );
}

/** Exercise cards only (inside the workouts page while the plan loads). */
export function ExerciseListSkeleton({ count = 4 }: { count?: number }) {
  return (
    <Busy className="space-y-6">
      <div className="flex gap-1 overflow-hidden rounded-2xl border border-border/60 bg-surface/60 p-1">
        {Array.from({ length: 4 }, (_, i) => (
          <Skeleton key={i} className="h-12 flex-1 rounded-xl" />
        ))}
      </div>
      <ul className="space-y-3">
        {Array.from({ length: count }, (_, i) => (
          <li key={i} className="glass flex items-center gap-4 rounded-2xl p-4">
            <Skeleton className="size-16 shrink-0 rounded-xl" />
            <div className="flex-1 space-y-2">
              <Skeleton className="h-4 w-40 max-w-full" />
              <Skeleton className="h-3 w-56 max-w-full" />
            </div>
            <Skeleton className="size-9 shrink-0 rounded-full" />
          </li>
        ))}
      </ul>
    </Busy>
  );
}

export function WorkoutsSkeleton() {
  return (
    <div className="space-y-6">
      <TitleSkeleton />
      <ExerciseListSkeleton />
    </div>
  );
}

/** Chat bubbles, alternating sides. */
export function ChatSkeleton() {
  const rows: Array<["start" | "end", string]> = [
    ["end", "w-2/5"],
    ["start", "w-3/4"],
    ["end", "w-1/3"],
    ["start", "w-2/3"],
  ];
  return (
    <Busy className="space-y-4">
      {rows.map(([side, w], i) => (
        <div key={i} className={cn("flex gap-2", side === "end" && "flex-row-reverse")}>
          {side === "start" && <Skeleton className="size-8 shrink-0 rounded-full" />}
          <div className={cn("space-y-2 rounded-2xl p-3", w, side === "end" ? "bg-primary/10" : "glass")}>
            <Skeleton className="h-3.5 w-full" />
            {side === "start" && <Skeleton className="h-3.5 w-4/5" />}
          </div>
        </div>
      ))}
    </Busy>
  );
}

export function CoachSkeleton() {
  return (
    <div className="mx-auto flex min-h-[calc(100dvh-4rem)] max-w-3xl flex-col px-4 sm:px-6">
      <div className="space-y-2 py-5">
        <Skeleton className="h-7 w-44" />
        <Skeleton className="h-4 w-64 max-w-full" />
      </div>
      <div className="flex-1">
        <ChatSkeleton />
      </div>
      <Skeleton className="mb-6 h-14 w-full rounded-2xl" />
    </div>
  );
}

export function CheckoutSkeleton() {
  return (
    <Busy className="mx-auto max-w-2xl space-y-6">
      <div className="glass flex items-center gap-4 rounded-3xl p-6 sm:p-8">
        <Skeleton className="size-14 shrink-0 rounded-2xl" />
        <div className="flex-1 space-y-2">
          <Skeleton className="h-6 w-48 max-w-full" />
          <Skeleton className="h-4 w-64 max-w-full" />
        </div>
      </div>
      <div className="grid gap-3 sm:grid-cols-3">
        {Array.from({ length: 3 }, (_, i) => (
          <Skeleton key={i} className="h-28 rounded-2xl" />
        ))}
      </div>
      <div className="glass space-y-4 rounded-3xl p-6 sm:p-8">
        <Skeleton className="h-5 w-40" />
        <Skeleton className="h-12 w-full rounded-xl" />
        <Skeleton className="h-12 w-full rounded-xl" />
        <Skeleton className="h-32 w-full rounded-xl" />
        <Skeleton className="h-12 w-full rounded-xl" />
      </div>
    </Busy>
  );
}

/** Onboarding: step rail, then a form card. */
export function OnboardingSkeleton() {
  return (
    <Busy className="mx-auto max-w-2xl space-y-6">
      <div className="flex justify-between gap-2">
        {Array.from({ length: 6 }, (_, i) => (
          <Skeleton key={i} className="size-10 rounded-full" />
        ))}
      </div>
      <div className="glass space-y-5 rounded-3xl p-6 sm:p-8">
        <Skeleton className="h-7 w-52" />
        <Skeleton className="h-4 w-72 max-w-full" />
        {Array.from({ length: 4 }, (_, i) => (
          <div key={i} className="space-y-2">
            <Skeleton className="h-3.5 w-24" />
            <Skeleton className="h-12 w-full rounded-xl" />
          </div>
        ))}
        <div className="flex justify-between pt-2">
          <Skeleton className="h-11 w-28 rounded-xl" />
          <Skeleton className="h-11 w-32 rounded-xl" />
        </div>
      </div>
    </Busy>
  );
}

/** The right skeleton for an app path (used before we even know who is logged in). */
export function AppPageSkeleton({ pathname }: { pathname: string }) {
  const path = pathname.replace(/\/$/, "");
  if (path.endsWith("/app/coach")) return <CoachSkeleton />;
  const body = path.endsWith("/app/plan") ? (
    <PlanSkeleton />
  ) : path.endsWith("/app/workouts") ? (
    <WorkoutsSkeleton />
  ) : path.endsWith("/app/upgrade") ? (
    <CheckoutSkeleton />
  ) : path.includes("/app/onboarding") ? (
    <OnboardingSkeleton />
  ) : (
    <DashboardSkeleton />
  );
  const width = path.endsWith("/app/workouts") ? "max-w-3xl" : "max-w-5xl";
  return <main className={cn("mx-auto px-4 py-8 sm:px-6", width)}>{body}</main>;
}
