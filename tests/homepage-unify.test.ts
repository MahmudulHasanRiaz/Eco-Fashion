import { readFileSync } from "node:fs";
import { describe, expect, it } from "vitest";

const read = (path: string) => readFileSync(path, "utf8");

// Canonical homepage spec shared by Next / Shopify / WordPress (2026-12-14).
describe("homepage unify canonical spec", () => {
  const hero = read("src/components/storefront/HeroCarousel.tsx");
  const home = read("src/app/(storefront)/page.tsx");
  const tokens = read("src/theme/tokens.css");

  it("hero full-bleed mobile, 440px, 15px subtitle, dots+pause bottom-right", () => {
    expect(hero).toContain("-mx-4 overflow-hidden");
    expect(hero).toContain("min-h-[27.5rem]");
    expect(hero).toContain("text-[15px]");
    expect(hero).toContain("bottom-2 right-4");
    expect(hero).toContain("Pause slideshow");
  });
  it("hero buttons h44 r6, rose filled white + outline transparent, gap 10", () => {
    expect(hero).toContain("gap-2.5");
    expect(hero).toContain("h-11 items-center justify-center rounded-md bg-[#e11d48] px-5");
    expect(hero).toContain("text-white");
    expect(hero).toContain("h-11 items-center justify-center rounded-md border border-white/50 px-5");
  });
  it("trust 1 = centred pill, more = grid cells, config-gated", () => {
    expect(home).toContain("trust.length === 1");
    expect(home).toContain("rounded-full");
    expect(home).toContain("grid grid-cols-2");
    expect(home).toContain("config.trust.delivery ?");
  });
  it("section heading 20px 700 serif-display left, View all underline right, no arrow box", () => {
    // Boss 2026-12-14: Shopify serif heading is the reference, not Inter.
    expect(home).toContain("font-display text-xl font-bold");
    expect(home).not.toContain("font-sans");
    expect(hero).toContain("font-display font-bold");
    expect(hero).not.toContain("font-sans");
    expect(home).toContain("underline hover:text-brand");
  });
  it("category card 4:5 r6, name 16/700 count 13, 3-card peek rail gap10 gutter16", () => {
    expect(home).toContain("aspect-[4/5] overflow-hidden rounded-md");
    expect(home).toContain("text-base font-bold");
    expect(home).toContain("text-[13px] tabular-nums text-white/85");
    expect(home).toContain("gap-2.5 overflow-x-auto");
    expect(home).toContain("px-4 pb-1");
    expect(home).toContain("w-[29%]");
    expect(home).not.toContain("aspect-square overflow-hidden rounded-md bg-surface sm:aspect-[4/5]");
  });
  it("theme colours canonical", () => {
    expect(tokens).toContain("--background: #ffffff");
    expect(tokens).toContain("--foreground: #111111");
    expect(tokens).toContain("--background: #0a0a0b");
    expect(tokens).toContain("--foreground: #fafafa");
    expect(tokens).toContain("--accent: var(--accent-custom, #e11d48)");
  });
});
