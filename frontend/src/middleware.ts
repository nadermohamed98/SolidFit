import createMiddleware from "next-intl/middleware";
import { routing } from "./i18n/routing";

export default createMiddleware(routing);

export const config = {
  // Skip API/admin paths served by Laravel, Next internals and static files.
  matcher: ["/((?!api|sanctum|admin|livewire|storage|_next|_vercel|.*\\..*).*)"],
};
