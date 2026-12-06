// Thin client for the Laravel API using Sanctum SPA (cookie) authentication.

export const API_URL = process.env.NEXT_PUBLIC_API_URL ?? "";

export class ApiError extends Error {
  constructor(
    public status: number,
    message: string,
    public errors: Record<string, string[]> = {},
    /** The whole error body, e.g. { code: "quota_exceeded", resets_at, can_upgrade }. */
    public data: Record<string, unknown> = {},
  ) {
    super(message);
  }

  get code(): string | undefined {
    return typeof this.data.code === "string" ? this.data.code : undefined;
  }
}

function readCookie(name: string) {
  if (typeof document === "undefined") return null;
  const match = document.cookie.match(new RegExp(`(?:^|; )${name}=([^;]*)`));
  return match ? decodeURIComponent(match[1]) : null;
}

let csrfReady = false;
async function ensureCsrf() {
  if (csrfReady && readCookie("XSRF-TOKEN")) return;
  await fetch(`${API_URL}/sanctum/csrf-cookie`, { credentials: "include" });
  csrfReady = true;
}

type Options = Omit<RequestInit, "body"> & { body?: unknown; locale?: string };

export async function api<T = unknown>(path: string, { body, locale, headers, ...init }: Options = {}): Promise<T> {
  const method = (init.method ?? "GET").toUpperCase();
  if (method !== "GET") await ensureCsrf();

  const isForm = typeof FormData !== "undefined" && body instanceof FormData;
  const xsrf = readCookie("XSRF-TOKEN");

  const res = await fetch(`${API_URL}/api${path}`, {
    ...init,
    method,
    credentials: "include",
    headers: {
      Accept: "application/json",
      ...(isForm || body === undefined ? {} : { "Content-Type": "application/json" }),
      ...(xsrf ? { "X-XSRF-TOKEN": xsrf } : {}),
      ...(locale ? { "Accept-Language": locale } : {}),
      ...headers,
    },
    body: body === undefined ? undefined : isForm ? (body as FormData) : JSON.stringify(body),
  });

  if (res.status === 204) return undefined as T;
  const data = await res.json().catch(() => ({}));
  if (!res.ok) throw new ApiError(res.status, data.message ?? res.statusText, data.errors ?? {}, data);
  return data as T;
}
