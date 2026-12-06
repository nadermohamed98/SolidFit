import type { Metadata } from "next";
import { getTranslations } from "next-intl/server";
import { AppHeader } from "@/components/app/app-header";
import { CoachChat } from "@/components/coach/coach-chat";

export async function generateMetadata({ params }: { params: Promise<{ locale: string }> }): Promise<Metadata> {
  const { locale } = await params;
  const t = await getTranslations({ locale, namespace: "meta.pages" });
  return { title: t("coach") };
}

export default function CoachPage() {
  return (
    <>
      <AppHeader />
      <CoachChat />
    </>
  );
}
