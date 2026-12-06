import type { MetadataRoute } from "next";
import { routing } from "@/i18n/routing";
import { SITE_URL } from "@/lib/seo";

export default function robots(): MetadataRoute.Robots {
  return {
    rules: {
      userAgent: "*",
      allow: "/",
      // Admin, API, the member app and login are private.
      disallow: ["/admin", "/api", ...routing.locales.flatMap((l) => [`/${l}/app`, `/${l}/login`])],
    },
    sitemap: `${SITE_URL}/sitemap.xml`,
  };
}
