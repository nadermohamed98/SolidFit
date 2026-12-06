import type { Metadata } from "next";
import { getTranslations } from "next-intl/server";
import { AppHeader } from "@/components/app/app-header";
import { CheckoutPage } from "@/components/billing/checkout";

export async function generateMetadata({ params }: { params: Promise<{ locale: string }> }): Promise<Metadata> {
  const { locale } = await params;
  const t = await getTranslations({ locale, namespace: "meta.pages" });
  return { title: t("upgrade") };
}

export default function UpgradePage() {
  return (
    <>
      <AppHeader />
      <main className="px-4 py-8 sm:px-6">
        <CheckoutPage />
      </main>
    </>
  );
}
