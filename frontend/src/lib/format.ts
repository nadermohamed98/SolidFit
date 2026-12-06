/**
 * One place for locale-aware formatting. Arabic uses Egyptian Arabic conventions (Arabic-Indic digits,
 * "ج.م"); English uses Egypt's region so currency and dates read naturally for local users.
 */
const tag = (locale: string) => (locale === "ar" ? "ar-EG" : "en-EG");

export function formatNumber(n: number, locale: string, digits = 0) {
  return new Intl.NumberFormat(tag(locale), { maximumFractionDigits: digits }).format(n);
}

export function formatEgp(n: number, locale: string, digits = 0) {
  return locale === "ar" ? `${formatNumber(n, locale, digits)} ج.م` : `${formatNumber(n, locale, digits)} EGP`;
}

export function formatDate(value: string | Date, locale: string, style: "long" | "medium" | "short" = "long", withTime = false) {
  const date = typeof value === "string" ? new Date(value) : value;
  return new Intl.DateTimeFormat(locale === "ar" ? "ar-EG" : "en-GB", { dateStyle: style, ...(withTime ? { timeStyle: "short" } : {}) }).format(date);
}
