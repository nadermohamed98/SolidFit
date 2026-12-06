import type { Metadata } from "next";
import { getTranslations, setRequestLocale } from "next-intl/server";
import { alternates, privatePage } from "@/lib/seo";
import { Dumbbell } from "lucide-react";
import { Link } from "@/i18n/navigation";
import { LoginForm } from "@/components/auth/login-form";
import { LanguageSwitch } from "@/components/language-switch";

export async function generateMetadata({ params }: { params: Promise<{ locale: string }> }): Promise<Metadata> {
  const { locale } = await params;
  const t = await getTranslations({ locale, namespace: "meta.pages" });
  return { title: t("login"), alternates: alternates(locale, "/login"), robots: privatePage };
}

export default async function LoginPage({ params }: { params: Promise<{ locale: string }> }) {
  const { locale } = await params;
  setRequestLocale(locale);

  return (
    <main className="relative grid min-h-screen place-items-center overflow-hidden px-6 py-16">
      <LanguageSwitch className="absolute end-6 top-6" />
      <div className="pointer-events-none absolute inset-0 -z-10">
        <div className="absolute -top-40 start-1/3 size-[30rem] rounded-full bg-primary/25 blur-[120px]" />
        <div className="absolute bottom-0 end-1/4 size-[24rem] rounded-full bg-secondary/20 blur-[120px]" />
      </div>
      <div className="flex w-full flex-col items-center gap-8">
        <Link href="/" className="flex items-center gap-2 text-xl font-bold">
          <span className="grid size-10 place-items-center rounded-xl bg-gradient-to-br from-primary to-secondary text-on-primary">
            <Dumbbell className="size-5" />
          </span>
          SolidFit
        </Link>
        <LoginForm />
      </div>
    </main>
  );
}
