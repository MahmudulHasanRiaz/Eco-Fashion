import type { MetadataRoute } from "next";

/**
 * PWA identity is configuration, never hardcoded brand (Boss, 2026-12-19):
 * install name, short name, icons and colours all derive from the store
 * settings the merchant saved in Admin. Icons are generated server-side
 * by /pwa-icon from the configured favicon (or, when none is configured,
 * from the store-name initial on the brand colour) — the bundled demo
 * PNGs are never offered to an installer, so a merchant can never end up
 * with someone else's icon on a customer's home screen.
 */
export interface PwaConfigInput {
  storeName: string;
  description: string;
  brandColor: string;
  mode: "light" | "dark" | "system";
  favicon: string;
}

/** Home-screen label: whole words that fit ~12 chars, else first word. */
export function deriveShortName(storeName: string): string {
  const name = storeName.trim().replace(/\s+/g, " ");
  if (name.length <= 12) return name;
  let short = "";
  for (const word of name.split(" ")) {
    if (!short) { short = word; continue; }
    if ((short + " " + word).length > 12) break;
    short += " " + word;
  }
  return short.length > 12 ? short.slice(0, 12).trimEnd() : short;
}

/** Cache-buster for generated icons: changes iff identity settings change. */
export function pwaIconVersion(input: PwaConfigInput): string {
  const seed = [input.storeName, input.brandColor, input.mode, input.favicon].join("|");
  let h = 5381;
  for (let i = 0; i < seed.length; i++) h = ((h << 5) + h + seed.charCodeAt(i)) >>> 0;
  return h.toString(36);
}

export function pwaIconUrl(input: PwaConfigInput, size: 192 | 512, maskable = false): string {
  return `/pwa-icon?size=${size}${maskable ? "&purpose=maskable" : ""}&v=${pwaIconVersion(input)}`;
}

export function buildPwaManifest(input: PwaConfigInput): MetadataRoute.Manifest {
  const dark = input.mode === "dark";
  const icon = (size: 192 | 512, maskable = false) => ({
    src: pwaIconUrl(input, size, maskable),
    sizes: `${size}x${size}`,
    type: "image/png",
    purpose: maskable ? ("maskable" as const) : ("any" as const),
  });
  return {
    name: input.storeName,
    short_name: deriveShortName(input.storeName),
    description: input.description,
    id: "/", start_url: "/", scope: "/", display: "standalone",
    orientation: "portrait", lang: "en-BD", dir: "ltr", categories: ["shopping"],
    // Splash background follows the configured theme mode's surface token
    // (tokens.css --background); theme colour is the configured brand.
    background_color: dark ? "#0a0a0b" : "#ffffff",
    theme_color: input.brandColor,
    icons: [icon(192), icon(512), icon(512, true)],
    shortcuts: [
      { name: "Shop", url: "/shop", icons: [{ src: pwaIconUrl(input, 192), sizes: "192x192", type: "image/png" }] },
      { name: "Your bag", url: "/cart", icons: [{ src: pwaIconUrl(input, 192), sizes: "192x192", type: "image/png" }] },
    ],
  };
}
