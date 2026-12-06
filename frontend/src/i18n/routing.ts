import { defineRouting } from "next-intl/routing";

export const routing = defineRouting({
  locales: ["ar", "en"],
  defaultLocale: "ar",
  localePrefix: "always",
  // Arabic is the main language: the site always opens in Arabic, whatever the browser language.
  // English stays one click away in the language switch (and logged-in members get their saved language).
  localeDetection: false,
});

export type Locale = (typeof routing.locales)[number];

export const rtlLocales: Locale[] = ["ar"];
export const dirFor = (locale: string) => (rtlLocales.includes(locale as Locale) ? "rtl" : "ltr");
