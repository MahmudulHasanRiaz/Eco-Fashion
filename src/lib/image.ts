/**
 * Responsive image decision (Phase 4): keep plain <img> (product images
 * come from arbitrary origins — local uploads, R2 custom domains, EcoMate
 * URLs — and the Next optimizer on shared hosting must not become an
 * open fetch proxy for arbitrary https URLs). For SAME-ORIGIN raster
 * uploads we still get real resizing via the built-in optimizer endpoint
 * with a srcset; external/SVG/data URLs are served as-is.
 */
const LOCAL_RASTER = /^\/(uploads|demo)\/.+\.(jpe?g|png|webp|avif)$/i;
export function isLocalRaster(url: string): boolean {
  return LOCAL_RASTER.test(url.split("?")[0] ?? "");
}
export function optimizedSrc(url: string, width: number): string {
  return `/_next/image?url=${encodeURIComponent(url)}&w=${width}&q=75`;
}
/** srcset for local uploads; undefined for external/SVG (plain src). */
export function srcSetFor(url: string, widths: number[] = [320, 480, 640, 828, 1080]): string | undefined {
  if (!url || !isLocalRaster(url)) return undefined;
  return widths.map((w) => `${optimizedSrc(url, w)} ${w}w`).join(", ");
}
export const CARD_SIZES = "(max-width: 640px) 50vw, (max-width: 1024px) 33vw, 25vw";
/**
 * PDP gallery column widths (desktop audit 2026-12-13): carousel is
 * full-width below lg; 1024-1279 single image beside a 64px thumb rail
 * in a 54% column; >=1280 a 2-column grid inside a 56% column, capped
 * at 820px from 1536 (each cell ~405px). sizes mirrors the real column
 * so the browser never downloads a desktop-sized file for a grid cell.
 */
export const PDP_SIZES =
  "(max-width: 767px) 100vw, (max-width: 1023px) 52vw, (max-width: 1279px) calc(54vw - 110px), (max-width: 1535px) calc(28vw - 40px), 405px";
export const THUMB_SIZES = "(max-width: 1023px) 48px, 64px";
