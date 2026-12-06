"use client";

import { AppPageSkeleton, HeaderSkeleton } from "@/components/ui/skeleton";
import { useEffect } from "react";
import { useTranslations } from "next-intl";
import { useMe } from "@/lib/auth";
import { usePathname, useRouter } from "@/i18n/navigation";
import { LegalGate } from "@/components/auth/legal-gate";

/** Everything under /app requires login and accepted legal documents. */
export function AppShell({ children }: { children: React.ReactNode }) {
  const t = useTranslations("app");
  const router = useRouter();
  const pathname = usePathname();
  const { data: me, isLoading } = useMe();
  const onOnboarding = pathname.startsWith("/app/onboarding");
  // New users go through onboarding (after the legal gate) before anything else.
  const mustOnboard = !!me && me.pending_legal.length === 0 && !me.onboarded && !onOnboarding;

  useEffect(() => {
    // Come back here after logging in (e.g. a Pro price picked on the home page).
    if (!isLoading && me === null) router.replace(`/login?next=${encodeURIComponent(pathname + window.location.search)}`);
    else if (mustOnboard) router.replace("/app/onboarding");
  }, [isLoading, me, mustOnboard, router, pathname]);

  if (isLoading || !me || mustOnboard) {
    return (
      <div aria-label={t("loading")}>
        {!onOnboarding && <HeaderSkeleton />}
        <AppPageSkeleton pathname={pathname} />
      </div>
    );
  }

  if (me.pending_legal.length > 0) return <LegalGate me={me} />;

  return <>{children}</>;
}
