import { describe, expect, it } from "vitest";
import { readFileSync } from "node:fs";
import { renderToString } from "react-dom/server";
import { createElement } from "react";
import { PDP_SIZES, THUMB_SIZES, srcSetFor } from "@/lib/image";
import { ColourChip } from "@/components/storefront/ColourChip";

const read = (p: string) => readFileSync(p, "utf8");
const purchase = read("src/components/storefront/ProductPurchase.tsx");
const page = read("src/app/(storefront)/product/[slug]/page.tsx");

describe("PDP desktop geometry (audit 2026-12-13)", () => {
  it("breakpoint columns: 52/48, 54/46, 56/44, 1536+ capped edges", () => {
    expect(purchase).toContain("md:grid-cols-[minmax(0,52fr)_minmax(340px,48fr)] md:gap-8");
    expect(purchase).toContain("lg:grid-cols-[minmax(0,54fr)_minmax(420px,46fr)] lg:gap-10");
    expect(purchase).toContain("xl:grid-cols-[minmax(0,56fr)_minmax(460px,44fr)] xl:gap-12");
    expect(purchase).toContain(
      "2xl:grid-cols-[minmax(0,820px)_minmax(460px,560px)] 2xl:justify-between",
    );
    expect(purchase).toContain("2xl:max-w-[820px]");
    expect(purchase).toContain("2xl:max-w-[560px] 2xl:justify-self-end");
  });

  it("sticky buy-box, not sticky gallery; CTA row never wraps", () => {
    expect(purchase).toContain("md:sticky md:top-20");
    expect(purchase).not.toContain("lg:sticky lg:top-24");
    expect(purchase).toContain("flex flex-nowrap items-center gap-2.5");
    expect(purchase).not.toContain("min-w-32 flex-1");
  });

  it("gallery modes: carousel <lg, thumb rail lg, 2-col grid xl+", () => {
    expect(purchase).toContain('className="lg:hidden"');
    expect(purchase).toContain("hidden lg:flex lg:gap-3 xl:hidden");
    expect(purchase).toContain("w-16 shrink-0 flex-col");
    expect(purchase).toContain("hidden xl:grid xl:gap-2.5");
    expect(purchase).toContain("xl:grid-cols-2");
    expect(purchase).toContain("1600");
  });

  it("description below buy-box in 7/12 + 5/12; trust capped at 3", () => {
    expect(purchase).toContain("lg:grid-cols-12 lg:gap-12");
    expect(purchase).toContain("lg:col-span-7");
    expect(purchase).toContain("lg:col-span-5");
    expect(purchase).toContain("].slice(0, 3)");
    // Share beside the title, never between sections/accordions.
    expect(purchase).toContain('aria-label={linkCopied ? "Link copied" : "Share this product"}');
  });

  it("page order: related before reviews; reviews 7/12 + sticky 5/12 form", () => {
    expect(page.indexOf('id="related"')).toBeLessThan(page.indexOf('id="reviews"'));
    expect(page).toContain("reviews.slice(0, 6)");
    expect(page).toContain("lg:col-span-7");
    expect(page).toContain("lg:sticky lg:top-20 lg:col-span-5");
    expect(page).toContain("heading={<h2");
    // Breadcrumb does not repeat the product name.
    const crumbStart = page.indexOf('aria-label="Breadcrumb"');
    const crumb = page.slice(crumbStart, page.indexOf("</nav>", crumbStart));
    expect(crumb).not.toContain("{product.name}");
    expect(crumb).toContain("h-8");
  });

  it("PDP_SIZES mirrors real columns; srcSet reaches 1600", () => {
    expect(PDP_SIZES).toContain("52vw");
    expect(PDP_SIZES).toContain("calc(54vw - 110px)");
    expect(PDP_SIZES).toContain("405px");
    expect(THUMB_SIZES).toContain("64px");
    expect(srcSetFor("/uploads/a.jpg", [480, 1600])).toContain("w=1600&q=75 1600w");
    expect(read("next.config.ts")).toContain("1600");
  });

  it("colour chip wraps long names instead of truncating", () => {
    const html = renderToString(
      createElement(ColourChip, {
        colour: "Deep Burgundy Maroon With Golden Border",
        selected: false,
        onClick: () => {},
      }),
    );
    expect(html).toContain("Deep Burgundy Maroon With Golden Border");
    expect(html).not.toContain("truncate");
    expect(html).toContain("[overflow-wrap:anywhere]");
  });
});
