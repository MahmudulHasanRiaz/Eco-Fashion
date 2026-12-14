/** Curated font set actually loaded via next/font in app/layout.tsx.
 *  The admin setting stores one of these ids — never free text.
 *  Default (Boss 2026-12-14, Shopify serif headings are the reference —
 *  "Eid collection" / "Shop by category"): Playfair Display serif for
 *  headings + Inter sans for body. The Shopify branch has no heading-font
 *  setting (only body_font inter_n4 in config/settings_schema.json), so
 *  Playfair Display is the closest open classic-fashion serif. An admin
 *  font choice always wins over this default. */
export const FONT_OPTIONS = [
  { value: "playfair", label: "Playfair Display + Inter — classic fashion serif headings (default)" },
  { value: "inter", label: "Inter — clean modern" },
  { value: "manrope", label: "Manrope — soft geometric" },
  { value: "dm-sans", label: "DM Sans — friendly compact" },
  { value: "fraunces", label: "Fraunces + Inter — editorial serif headings" },
  { value: "system", label: "System — device font, fastest" },
] as const;
export type FontId = (typeof FONT_OPTIONS)[number]["value"];
/** Heading-serif default when the admin has not chosen a font. */
export const DEFAULT_FONT_ID: FontId = "playfair";
/** Map legacy free-text values ("Inter, system-ui, sans-serif") to an id.
 *  Empty/unknown = no admin choice, so the serif-heading default applies;
 *  an explicit Inter value stays Inter. */
export function normalizeFont(value: unknown): FontId {
  const v = String(value ?? "").toLowerCase();
  if (v.includes("fraunces")) return "fraunces";
  if (v.includes("playfair")) return "playfair";
  if (v.includes("manrope")) return "manrope";
  if (v.includes("dm sans") || v.includes("dm-sans")) return "dm-sans";
  if (v.includes("inter")) return "inter";
  if (v.includes("system")) return "system";
  const exact = FONT_OPTIONS.find((o) => o.value === v.trim());
  return exact ? exact.value : DEFAULT_FONT_ID;
}
