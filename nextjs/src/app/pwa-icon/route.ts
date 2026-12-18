import { pwaIconPng } from "@/server/pwa-icon";

// Generated from configuration (see server/pwa-icon.ts); the manifest's
// ?v= hash changes with identity settings, so long caching is safe.
export async function GET(req: Request) {
  const url = new URL(req.url);
  const size = url.searchParams.get("size") === "512" ? 512 : 192;
  const maskable = url.searchParams.get("purpose") === "maskable";
  const png = await pwaIconPng(size, maskable);
  return new Response(new Uint8Array(png), {
    headers: {
      "Content-Type": "image/png",
      "Cache-Control": "public, max-age=2592000, immutable",
      "X-Content-Type-Options": "nosniff",
    },
  });
}
