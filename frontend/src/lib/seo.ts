import type { Metadata } from "next";
import { routing } from "@/i18n/routing";

/** Public site address, for canonical links, hreflang and the sitemap. */
export const SITE_URL = (process.env.NEXT_PUBLIC_SITE_URL ?? "http://localhost:3000").replace(/\/$/, "");

/**
 * Canonical + hreflang links for a page that exists in every language.
 * `path` is the page path without the locale, e.g. "" or "/legal/terms".
 */
export function alternates(locale: string, path = ""): Metadata["alternates"] {
  return {
    canonical: `/${locale}${path}`,
    languages: {
      ...Object.fromEntries(routing.locales.map((l) => [l, `/${l}${path}`])),
      "x-default": `/${routing.defaultLocale}${path}`,
    },
  };
}

/** Logged-in screens and login: useful to people, not to search engines. */
export const privatePage: Metadata["robots"] = { index: false, follow: false };
