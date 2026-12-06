import { OnboardingSkeleton } from "@/components/ui/skeleton";

/** Shown at once while onboarding loads. */
export default function Loading() {
  return (
    <main className="px-4 py-8 sm:px-6">
      <OnboardingSkeleton />
    </main>
  );
}
