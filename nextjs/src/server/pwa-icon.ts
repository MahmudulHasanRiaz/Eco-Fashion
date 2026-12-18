import { readFile } from "node:fs/promises";
import path from "node:path";
import { loadStoreConfig } from "@/server/settings/load";
import { localUploadsDir } from "@/server/storage";
import { assertPublicUrl } from "@/server/ssrf";

/**
 * Generated PWA install icons (Boss, 2026-12-19): always the merchant's
 * configured favicon rendered to PNG at the requested size — never the
 * bundled demo icon. No favicon configured (or it cannot be read) =>
 * store-name initial on the configured brand colour. Maskable gets the
 * safe-zone padding Android adaptive icons need.
 */
const MAX_SOURCE_BYTES = 5 * 1024 * 1024;

async function sourceBytes(favicon: string): Promise<Buffer | null> {
  try {
    if (favicon.startsWith("/uploads/")) {
      const name = favicon.slice("/uploads/".length);
      if (!/^[A-Za-z0-9][A-Za-z0-9._-]*$/.test(name) || name.includes("..")) return null;
      return await readFile(path.join(localUploadsDir(), name));
    }
    if (favicon.startsWith("/")) {
      // Bundled public asset (e.g. demo brand SVG) — only while configured.
      const rel = favicon.replace(/^\/+/, "");
      if (rel.includes("..")) return null;
      return await readFile(path.join(process.cwd(), "public", rel));
    }
    if (/^https:\/\//i.test(favicon)) {
      await assertPublicUrl(favicon);
      const res = await fetch(favicon, { signal: AbortSignal.timeout(8000), redirect: "error" });
      if (!res.ok) return null;
      const buf = Buffer.from(await res.arrayBuffer());
      return buf.length <= MAX_SOURCE_BYTES ? buf : null;
    }
  } catch { return null; }
  return null;
}

function initialSvg(storeName: string, brandColor: string, size: number): Buffer {
  const initial = (storeName.trim()[0] ?? "S").toUpperCase()
    .replace(/&/g, "&amp;").replace(/</g, "&lt;");
  const bg = /^#[0-9a-f]{6}$/i.test(brandColor) ? brandColor : "#111111";
  return Buffer.from(
    `<svg xmlns="http://www.w3.org/2000/svg" width="${size}" height="${size}">` +
    `<rect width="${size}" height="${size}" fill="${bg}"/>` +
    `<text x="50%" y="54%" font-family="Arial, Helvetica, sans-serif" font-size="${Math.round(size * 0.52)}" ` +
    `font-weight="700" fill="#ffffff" text-anchor="middle" dominant-baseline="middle">${initial}</text></svg>`);
}

export async function pwaIconPng(size: 192 | 512, maskable: boolean): Promise<Buffer> {
  const config = await loadStoreConfig();
  const sharp = (await import("sharp")).default;
  const source = config.theme.favicon ? await sourceBytes(config.theme.favicon) : null;
  const inner = maskable ? Math.round(size * 0.8) : size;
  try {
    const artwork = source ?? initialSvg(config.storeName, config.theme.brandColor, inner);
    const resized = await sharp(artwork, { density: 300 })
      .resize(inner, inner, { fit: "contain", background: { r: 0, g: 0, b: 0, alpha: 0 } })
      .png().toBuffer();
    if (!maskable) return resized;
    const bg = config.theme.mode === "dark" ? "#0a0a0b" : "#ffffff";
    return await sharp({ create: { width: size, height: size, channels: 4, background: bg } })
      .composite([{ input: resized, gravity: "centre" }]).png().toBuffer();
  } catch {
    // Configured source unreadable as an image: identity initial, still
    // configuration-derived — never a bundled brand.
    return sharp(initialSvg(config.storeName, config.theme.brandColor, size)).png().toBuffer();
  }
}
