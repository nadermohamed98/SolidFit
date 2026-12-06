import { AppHeader } from "@/components/app/app-header";
import { PlanSkeleton } from "@/components/ui/skeleton";

/** Shown at once while this page loads; the page then shows its own skeletons until its data arrives. */
export default function Loading() {
  return (
    <>
      <AppHeader />
      <main className="mx-auto max-w-5xl px-4 py-8 sm:px-6">
        <PlanSkeleton />
      </main>
    </>
  );
}
