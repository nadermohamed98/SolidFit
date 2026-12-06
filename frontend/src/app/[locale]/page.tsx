import { setRequestLocale } from "next-intl/server";
import { serverApi } from "@/lib/server-api";
import type { PlansResponse } from "@/lib/billing";
import { SiteHeader } from "@/components/site/site-header";
import { Hero } from "@/components/site/hero";
import { Goals } from "@/components/site/goals";
import { HowItWorks } from "@/components/site/how-it-works";
import { Features } from "@/components/site/features";
import { Facts } from "@/components/site/facts";
import { Pricing } from "@/components/site/pricing";
import { Faq } from "@/components/site/faq";
import { FinalCta } from "@/components/site/final-cta";
import { SiteFooter } from "@/components/site/site-footer";

export default async function HomePage({ params }: { params: Promise<{ locale: string }> }) {
  const { locale } = await params;
  setRequestLocale(locale);
  // Prices come from the admin panel; refreshed every few minutes.
  const plans = await serverApi<PlansResponse>("/plans", locale, 300);

  return (
    <>
      <SiteHeader />
      <main>
        <Hero />
        <Goals />
        <HowItWorks />
        <Features />
        <Facts />
        <Pricing data={plans} />
        <Faq />
        <FinalCta />
      </main>
      <SiteFooter />
    </>
  );
}
