import { describe, expect, it } from "vitest";
import { readFileSync } from "node:fs";
import path from "node:path";
import { buildPwaManifest, deriveShortName, pwaIconVersion, type PwaConfigInput } from "@/lib/pwa";

const read = (f: string) => readFileSync(path.join(process.cwd(), f), "utf8");
const base: PwaConfigInput = {
  storeName: "Eco Fashion", description: "d", brandColor: "#111111",
  mode: "light", favicon: "/uploads/abc.webp",
};

describe("PWA identity from configuration (Boss 2026-12-19)", () => {
  it("name + derived short_name follow the configured store name", () => {
    const m = buildPwaManifest({ ...base, storeName: "Zammam Premium Panjabi House" });
    expect(m.name).toBe("Zammam Premium Panjabi House");
    expect(m.short_name).toBe("Zammam");
    expect(deriveShortName("Eco Fashion")).toBe("Eco Fashion");
    expect(deriveShortName("Panjabi Club BD")).toBe("Panjabi Club");
    expect(deriveShortName("Supercalifragilistic")).toBe("Supercalifra");
  });
  it("colours follow brand colour + theme mode, not hardcoded brand", () => {
    const light = buildPwaManifest({ ...base, brandColor: "#7c2d12" });
    expect(light.theme_color).toBe("#7c2d12");
    expect(light.background_color).toBe("#ffffff");
    const dark = buildPwaManifest({ ...base, brandColor: "#7c2d12", mode: "dark" });
    expect(dark.theme_color).toBe("#7c2d12");
    expect(dark.background_color).toBe("#0a0a0b");
  });
  it("icons are generated from configuration — never bundled demo PNGs", () => {
    for (const favicon of ["/uploads/abc.webp", ""]) {
      const m = buildPwaManifest({ ...base, favicon });
      const srcs = (m.icons ?? []).map((i: { src: string }) => i.src);
      expect(srcs).toHaveLength(3);
      for (const src of srcs) {
        expect(src.startsWith("/pwa-icon?")).toBe(true);
        expect(src).not.toContain("/icons/");
      }
      expect(m.icons?.map((i: { sizes?: string }) => i.sizes)).toEqual(["192x192", "512x512", "512x512"]);
      expect(m.icons?.[2]?.purpose).toBe("maskable");
    }
  });
  it("icon version changes when identity settings change", () => {
    const v = pwaIconVersion(base);
    expect(pwaIconVersion({ ...base, storeName: "Other" })).not.toBe(v);
    expect(pwaIconVersion({ ...base, favicon: "/uploads/xyz.webp" })).not.toBe(v);
    expect(pwaIconVersion({ ...base, brandColor: "#123456" })).not.toBe(v);
    expect(pwaIconVersion(base)).toBe(v);
  });
  it("manifest + layout wire configuration through (no bundled fallback)", () => {
    const manifest = read("src/app/manifest.ts");
    expect(manifest).toContain("buildPwaManifest");
    expect(manifest).toContain("config.theme.favicon");
    expect(manifest).not.toContain("/icons/icon-");
    const layout = read("src/app/layout.tsx");
    expect(layout).toContain("appleWebApp");
    expect(layout).toContain("deriveShortName(config.storeName)");
    expect(layout).not.toContain("/icons/icon-");
    const route = read("src/server/pwa-icon.ts");
    expect(route).toContain("config.theme.favicon");
    expect(route).toContain("initialSvg");
    expect(route).not.toContain("/icons/icon-");
  });
});
