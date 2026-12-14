import { describe, expect, it } from "vitest";
import { readFileSync } from "node:fs";
import { join } from "node:path";

const src = readFileSync(
  join(process.cwd(), "src/components/storefront/ProductCard.tsx"),
  "utf8",
);

describe("product card heart / quick-add visibility", () => {
  it("heart is hover-only on hover-capable (desktop) devices", () => {
    expect(src).toContain("[@media(hover:hover)]:opacity-0");
    expect(src).toContain("[@media(hover:hover)]:pointer-events-none");
    expect(src).toContain("group-hover:opacity-100");
    expect(src).toContain("group-hover:pointer-events-auto");
    // Keyboard users can still reach and see it.
    expect(src).toContain("focus-visible:opacity-100");
  });

  it("heart is always visible and smaller on mobile", () => {
    // No unconditional opacity-0: touch devices never hide the heart.
    expect(src).not.toMatch(/(?<!\]:) opacity-0/);
    // Mobile visual: 24px bent square + 14px heart; sm+ back to 28/16.
    expect(src).toContain("-ml-3 -mt-3 h-6 w-6");
    expect(src).toContain("sm:h-7 sm:w-7");
    expect(src).toContain("h-3.5 w-3.5 sm:h-4 sm:w-4");
    // 40px tap target preserved.
    expect(src).toContain("grid h-10 w-10 place-items-center rounded-full text-[#262626]");
  });

  it("quick-add plus is always visible (never hover-gated)", () => {
    const quickAdd = src.slice(src.indexOf("const quickAdd"), src.indexOf("const wishButton"));
    expect(quickAdd).not.toContain("opacity-0");
    expect(quickAdd).not.toContain("group-hover:opacity");
    expect(quickAdd).toContain("<Plus size={10}");
  });
});
