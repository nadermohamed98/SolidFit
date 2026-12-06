import { AppHeader } from "@/components/app/app-header";
import { CoachSkeleton } from "@/components/ui/skeleton";

/** Shown at once while this page loads; the page then shows its own skeletons until its data arrives. */
export default function Loading() {
  return (
    <>
      <AppHeader />
      <CoachSkeleton />
    </>
  );
}
