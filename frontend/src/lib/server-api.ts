import "server-only";

// Server components call Laravel directly. In Docker this is the internal nginx listener.
const BASE = process.env.INTERNAL_API_URL ?? process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8000";

export async function serverApi<T>(path: string, locale: string, revalidate = 300): Promise<T | null> {
  try {
    const res = await fetch(`${BASE}/api${path}`, {
      headers: { Accept: "application/json", "Accept-Language": locale },
      next: { revalidate },
    });
    if (!res.ok) return null;
    return (await res.json()) as T;
  } catch {
    return null;
  }
}
