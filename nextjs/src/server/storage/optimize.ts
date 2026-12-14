import { VARIANT_WIDTHS } from "@/lib/image";

/**
 * Smart upload optimization (Boss, 2026-12-14): what is uploaded is NOT
 * what is stored. Every raster upload is processed once, at upload time,
 * so the storefront never pays runtime resizing CPU on shared hosting:
 *
 * - EXIF auto-rotate, metadata stripped (privacy + bytes)
 * - Master capped at 2048px longest side, re-encoded WebP q82 — the
 *   original file is NOT kept (disk policy: optimized master + variants
 *   only; a 5 MB phone photo typically lands at 200-400 KB total)
 * - Responsive WebP variants for every VARIANT_WIDTHS below the master
 *   (320 = thumbnail), named per src/lib/image.ts so srcset is exact
 * - PNG with transparency stays WebP-with-alpha; GIF (possibly animated)
 *   is stored untouched; AVIF input is decoded to the same WebP set
 *   (AVIF *encoding* at upload is too CPU-heavy for shared hosting and
 *   WebP q82 is visually equivalent at these sizes)
 * - Fail-open: if sharp cannot load/run on the host, the caller stores
 *   the original — an upload must never fail because optimization did.
 */
export const MASTER_MAX_SIDE = 2048;
export const WEBP_QUALITY = 82;

export interface OptimizedImage {
  /** Master file body + name suffix (`-opt<width>.webp`). */
  master: { suffix: string; body: Buffer; width: number; height: number };
  variants: { suffix: string; body: Buffer; width: number }[];
  totalBytes: number;
}

export async function optimizeImage(
  buf: Buffer,
  ext: string,
): Promise<OptimizedImage | null> {
  if (ext === "gif") return null; // may be animated — keep as-is
  type SharpFactory = (input: Buffer, options?: { failOn?: string }) => import("sharp").Sharp;
  let sharp: SharpFactory;
  try {
    sharp = (await import("sharp")).default as unknown as SharpFactory;
  } catch {
    return null; // native binary unavailable on this host — fail open
  }
  try {
    const base = sharp(buf, { failOn: "error" }).rotate(); // EXIF orient
    const meta = await base.metadata();
    if (!meta.width || !meta.height) return null;
    const scale = Math.min(1, MASTER_MAX_SIDE / Math.max(meta.width, meta.height));
    const masterW = Math.max(1, Math.round(meta.width * scale));
    const encode = (w: number) =>
      sharp(buf, { failOn: "error" })
        .rotate()
        .resize({ width: w, withoutEnlargement: true })
        .webp({ quality: WEBP_QUALITY, effort: 4 })
        .toBuffer({ resolveWithObject: true });
    const master = await encode(masterW);
    // Never store something bigger than the upload: a tiny already-tight
    // file (e.g. small WebP) keeps its original bytes instead.
    if (master.data.length >= buf.length && masterW >= meta.width) return null;
    const variants = await Promise.all(
      VARIANT_WIDTHS.filter((w) => w < master.info.width).map(async (w) => {
        const v = await encode(w);
        return { suffix: `-opt${master.info.width}-${w}.webp`, body: v.data, width: w };
      }),
    );
    return {
      master: {
        suffix: `-opt${master.info.width}.webp`,
        body: master.data,
        width: master.info.width,
        height: master.info.height,
      },
      variants,
      totalBytes:
        master.data.length + variants.reduce((n, v) => n + v.body.length, 0),
    };
  } catch {
    return null; // corrupt/unsupported decode — caller stores original
  }
}
