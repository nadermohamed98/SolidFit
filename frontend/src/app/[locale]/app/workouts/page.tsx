import type { Metadata } from "next";
import { getTranslations } from "next-intl/server";
import { AppHeader } from "@/components/app/app-header";
import { WorkoutsPage } from "@/components/workouts/workouts-page";

export async function generateMetadata({ params }: { params: Promise<{ locale: string }> }): Promise<Metadata> {
  const { locale } = await params;
  const t = await getTranslations({ locale, namespace: "meta.pages" });
  return { title: t("workouts") };
}

export default function Page() {
  return (
    <>
      <AppHeader />
      <WorkoutsPage />
    </>
  );
}
