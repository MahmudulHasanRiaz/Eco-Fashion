import { describe, expect, it } from "vitest";
import sharp from "sharp";
import { optimizeImage, MASTER_MAX_SIDE } from "@/server/storage/optimize";
import { srcSetFor, thumbFor, variantUrl } from "@/lib/image";

async function photo(w: number, h: number): Promise<Buffer> {
  // Noisy gradient so JPEG bytes are realistic, not a flat colour.
  const raw = Buffer.alloc(w * h * 3);
  for (let i = 0; i < w * h; i++) {
    raw[i * 3] = (i >> 4) % 256; raw[i * 3 + 1] = (i >> 6) % 256; raw[i * 3 + 2] = (i >> 8) % 256;
  }
  return sharp(raw, { raw: { width: w, height: h, channels: 3 } }).jpeg({ quality: 95 }).toBuffer();
}

describe("smart upload optimization", () => {
  it("caps master, emits WebP variants below master, shrinks bytes", async () => {
    const buf = await photo(3000, 2000);
    const out = await optimizeImage(buf, "jpg");
    expect(out).not.toBeNull();
    expect(out!.master.width).toBe(MASTER_MAX_SIDE);
    expect(out!.master.suffix).toBe(`-opt${MASTER_MAX_SIDE}.webp`);
    expect(out!.variants.map((v) => v.width)).toEqual([320, 480, 640, 828, 1080, 1280, 1600]);
    expect(out!.totalBytes).toBeLessThan(buf.length);
    const meta = await sharp(out!.variants[0]!.body).metadata();
    expect(meta.format).toBe("webp"); expect(meta.width).toBe(320);
  }, 30_000);
  it("small image: variants only below master width", async () => {
    const out = await optimizeImage(await photo(500, 400), "jpg");
    expect(out!.master.width).toBe(500);
    expect(out!.variants.map((v) => v.width)).toEqual([320, 480]);
  });
  it("GIF and corrupt input fail open (null = store original)", async () => {
    expect(await optimizeImage(Buffer.from("GIF89a...."), "gif")).toBeNull();
    expect(await optimizeImage(Buffer.from("not an image"), "jpg")).toBeNull();
  });
});

describe("optimized srcset naming", () => {
  const url = "/uploads/abc-opt1080.webp";
  it("references only generated variants + master, any origin", () => {
    expect(srcSetFor(url, [320, 640, 1280])).toBe(
      "/uploads/abc-opt1080-320.webp 320w, /uploads/abc-opt1080-640.webp 640w, /uploads/abc-opt1080.webp 1080w");
    expect(srcSetFor("https://cdn.example.com/uploads/abc-opt640.webp", [320]))
      .toContain("https://cdn.example.com/uploads/abc-opt640-320.webp 320w");
  });
  it("thumb is the 320 variant; legacy URLs unchanged", () => {
    expect(thumbFor(url)).toBe("/uploads/abc-opt1080-320.webp");
    expect(thumbFor("/uploads/old.jpg")).toBe("/uploads/old.jpg");
    expect(variantUrl(url, 1600)).toBeNull();
  });
});
