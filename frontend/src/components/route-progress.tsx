"use client";

import { Suspense, useEffect, useRef, useState } from "react";
import { usePathname, useSearchParams } from "next/navigation";
import { AnimatePresence, motion } from "framer-motion";
import { Dumbbell } from "lucide-react";

const START = "solidfit:route-start";

/** Call before a programmatic router.push/replace so the top loader shows while the next page loads. */
export function startRouteProgress() {
  window.dispatchEvent(new Event(START));
}

/** Should a click on this link start the loader? Only plain clicks on internal links to another page. */
function isPageLink(e: MouseEvent): boolean {
  // Runs in the capture phase (before next/link cancels the click), so defaultPrevented is not usable here.
  if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return false;
  const a = (e.target as Element | null)?.closest?.("a");
  if (!a || !a.href || a.hasAttribute("download") || (a.target && a.target !== "_self")) return false;
  const url = new URL(a.href, location.href);
  if (url.origin !== location.origin) return false;
  // Laravel paths (admin, API) are full page loads the browser shows itself.
  if (/^\/(admin|api|sanctum|livewire|storage)(\/|$)/.test(url.pathname)) return false;
  // Same page (incl. #anchors) — nothing to load.
  return url.pathname !== location.pathname || url.search !== location.search;
}

function Bar() {
  const pathname = usePathname();
  const search = useSearchParams().toString();
  const [progress, setProgress] = useState<number | null>(null);
  const timer = useRef<ReturnType<typeof setInterval>>(undefined);
  const hide = useRef<ReturnType<typeof setTimeout>>(undefined);
  const first = useRef(true);

  useEffect(() => {
    const start = () => {
      clearTimeout(hide.current);
      clearInterval(timer.current);
      setProgress(8);
      // Creep toward 90% and wait there until the new page has rendered.
      timer.current = setInterval(() => setProgress((p) => (p === null ? p : p + (90 - p) * 0.08)), 200);
      // Safety net: never leave the bar stuck if a navigation is cancelled.
      hide.current = setTimeout(() => {
        clearInterval(timer.current);
        setProgress(null);
      }, 30_000);
    };
    const onClick = (e: MouseEvent) => isPageLink(e) && start();
    document.addEventListener("click", onClick, true);
    window.addEventListener(START, start);
    return () => {
      document.removeEventListener("click", onClick, true);
      window.removeEventListener(START, start);
      clearInterval(timer.current);
      clearTimeout(hide.current);
    };
  }, []);

  // The URL changed and the new page rendered: finish the bar, then fade it out.
  useEffect(() => {
    if (first.current) {
      first.current = false;
      return;
    }
    clearInterval(timer.current);
    clearTimeout(hide.current);
    setProgress((p) => (p === null ? p : 100));
    hide.current = setTimeout(() => setProgress(null), 300);
  }, [pathname, search]);

  const active = progress !== null;
  return (
    <div aria-hidden className="pointer-events-none fixed inset-x-0 top-0 z-[9999]">
      {/* The bar: a flowing gradient that grows toward the end, with a glowing head. */}
      <div className="h-[3px] w-full" style={{ opacity: active ? 1 : 0, transition: active ? "opacity 100ms" : "opacity 350ms ease 150ms" }}>
        <div
          className="route-bar relative h-full rounded-e-full"
          // Stays full while fading out; jumps back to the start (no animation) when a new page load begins.
          style={{ width: `${progress ?? 100}%`, transition: progress === null || progress <= 8 ? "none" : "width 250ms ease-out" }}
        >
          <span className="route-head absolute -end-2 top-1/2 size-4 -translate-y-1/2 rounded-full" />
        </div>
      </div>

      {/* A small spinning badge under the bar so the wait is obvious even on long pages. */}
      <AnimatePresence>
        {active && progress < 100 && (
          <motion.div
            initial={{ opacity: 0, y: -12, scale: 0.8 }}
            animate={{ opacity: 1, y: 0, scale: 1 }}
            exit={{ opacity: 0, y: -12, scale: 0.8 }}
            transition={{ type: "spring", stiffness: 420, damping: 28 }}
            className="absolute end-3 top-3 grid size-10 place-items-center rounded-full border border-border/70 bg-surface/90 shadow-lg shadow-primary/20 backdrop-blur-md"
          >
            <span
              className="absolute inset-1 animate-spin rounded-full"
              style={{
                background: "conic-gradient(from 0deg, transparent 0deg, var(--color-primary) 260deg, var(--color-secondary) 360deg)",
                mask: "radial-gradient(farthest-side, transparent calc(100% - 3px), black calc(100% - 3px))",
                WebkitMask: "radial-gradient(farthest-side, transparent calc(100% - 3px), black calc(100% - 3px))",
              }}
            />
            <Dumbbell className="size-4 animate-pulse text-primary-light" />
          </motion.div>
        )}
      </AnimatePresence>
    </div>
  );
}

/** An animated top loader for page changes (dev builds pages on first visit, so this matters there too). */
export function RouteProgress() {
  return (
    <Suspense fallback={null}>
      <Bar />
    </Suspense>
  );
}
