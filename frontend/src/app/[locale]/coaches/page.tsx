import type { Metadata } from "next";
import { getTranslations, setRequestLocale } from "next-intl/server";
import type { PlansResponse } from "@/lib/billing";
import { serverApi } from "@/lib/server-api";
import { alternates } from "@/lib/seo";
import { SiteHeader } from "@/components/site/site-header";
import { SiteFooter } from "@/components/site/site-footer";
import { CoachesPage } from "@/components/coaches/coaches-page";

type Params = { params: Promise<{ locale: string }> };

export async function generateMetadata({ params }: Params): Promise<Metadata> {
  const { locale } = await params;
  const t = await getTranslations({ locale, namespace: "coaches.meta" });
  return { title: t("title"), description: t("description"), alternates: alternates(locale, "/coaches") };
}

/** "Are you a coach?": what the Coach Bundle does, with the monthly tiers from the admin panel. */
export default async function Page({ params }: Params) {
  const { locale } = await params;
  setRequestLocale(locale);
  const plans = await serverApi<PlansResponse>("/plans", locale, 300);

  return (
    <>
      <SiteHeader />
      <main>
        <CoachesPage plans={plans?.coach_plans ?? []} />
      </main>
      <SiteFooter />
    </>
  );
}
