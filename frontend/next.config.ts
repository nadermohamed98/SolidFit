import type { NextConfig } from "next";
import createNextIntlPlugin from "next-intl/plugin";

const withNextIntl = createNextIntlPlugin("./src/i18n/request.ts");

const nextConfig: NextConfig = {
  output: "standalone", // used by docker/node/Dockerfile
  poweredByHeader: false,
  images: {
    remotePatterns: [{ protocol: "https", hostname: "**" }, { protocol: "http", hostname: "localhost" }],
  },
  // Lets the dev server be opened through a Cloudflare quick tunnel (*.trycloudflare.com).
  allowedDevOrigins: ["*.trycloudflare.com"],
  // Local dev only: when API_PROXY_URL is set, Next forwards the Laravel paths to it so the site
  // and the API share one origin (needed for a single public tunnel URL). In production nginx does this.
  async rewrites() {
    const target = process.env.API_PROXY_URL;
    if (!target) return [];
    return ["/api", "/sanctum", "/admin", "/livewire", "/storage", "/css/filament", "/js/filament", "/fonts/filament"].flatMap(
      (p) => [
        { source: p, destination: `${target}${p}` },
        { source: `${p}/:path*`, destination: `${target}${p}/:path*` },
      ],
    );
  },
};

export default withNextIntl(nextConfig);
