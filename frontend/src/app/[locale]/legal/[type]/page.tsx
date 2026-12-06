import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { getTranslations, setRequestLocale } from "next-intl/server";
import { SiteHeader } from "@/components/site/site-header";
import { SiteFooter } from "@/components/site/site-footer";
import { Markdown } from "@/components/markdown";
import { serverApi } from "@/lib/server-api";
import { alternates } from "@/lib/seo";
import { formatDate } from "@/lib/format";

type LegalDoc = { id: number; type: string; version: number; title: string; body: string; published_at: string };
type Params = { params: Promise<{ locale: string; type: string }> };

const TYPES = ["terms", "privacy", "disclaimer", "refund"];

async function load(locale: string, type: string) {
  if (!TYPES.includes(type)) return null;
  return serverApi<LegalDoc>(`/legal/${type}`, locale);
}

export async function generateMetadata({ params }: Params): Promise<Metadata> {
  const { locale, type } = await params;
  const doc = await load(locale, type);
  return { title: doc?.title, alternates: alternates(locale, `/legal/${type}`) };
}

export default async function LegalPage({ params }: Params) {
  const { locale, type } = await params;
  setRequestLocale(locale);
  const doc = await load(locale, type);
  if (!doc) notFound();

  const t = await getTranslations("legal");
  const date = formatDate(doc.published_at, locale);

  return (
    <>
      <SiteHeader />
      <main className="mx-auto max-w-3xl px-6 pt-36 pb-24">
        <h1 className="text-3xl font-extrabold sm:text-4xl">{doc.title}</h1>
        <p className="mt-3 text-sm text-muted">
          {t("version", { version: doc.version })} · {t("updated", { date })}
        </p>
        <article className="mt-8">
          <Markdown>{doc.body}</Markdown>
        </article>
      </main>
      <SiteFooter />
    </>
  );
}
