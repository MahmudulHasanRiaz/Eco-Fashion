import { describe, expect, it } from "vitest";
import { readFileSync } from "node:fs";
import { join } from "node:path";
import {
  DEMO_SOCIAL, DEMO_STORE_ADDRESS, planDemoFooter, stripDemoFooter,
} from "@/server/demo/seed-demo";

const src = readFileSync(
  join(process.cwd(), "src/components/storefront/Footer.tsx"),
  "utf8",
);

describe("storefront footer layout", () => {
  it("has no Appearance row and no WhatsApp deep link", () => {
    expect(src).not.toContain("Appearance");
    expect(src).toContain("https://wa.me/");
    expect(src).not.toContain("theme-toggle");
  });

  it("mobile: centered brand, Shop|Help, centered Policies heading, desktop 4-col", () => {
    expect(src).toContain("grid grid-cols-2");
    expect(src).toContain("lg:grid-cols-[1.5fr_0.8fr_0.9fr_1.1fr]");
    // Brand column centered on mobile (logo/tagline/socials/address
    // box), left-aligned desktop column; hairline on mobile only.
    expect(src).toContain("flex-col items-center border-b border-border pb-4 text-center lg:col-span-1 lg:items-start lg:border-0 lg:pb-0 lg:text-left");
    expect(src).toContain("justify-center text-foreground lg:justify-start"); // logo
    expect(src).toContain("flex-wrap justify-center gap-1.5 lg:justify-start"); // socials
    // Address = bordered box under the social icons, expanded
    // full-width to the container gutters (no narrow max-width cap).
    expect(src.indexOf('aria-label="Social links"')).toBeLessThan(src.indexOf("config.storeAddress"));
    expect(src).toContain("mt-3 flex w-full items-start justify-center gap-2 self-stretch rounded-md border border-border bg-background px-3 py-2.5");
    expect(src).not.toContain("max-w-md");
    // Policies: full-width mobile section, heading centered on mobile,
    // items two row-wise columns, odd count = small muted "The end".
    expect(src).toContain('aria-label="Policies" className="col-span-2 min-w-0 border-t border-border pt-3 lg:col-span-1 lg:border-0 lg:pt-0"');
    expect(src).toContain("justify-center text-center lg:justify-start lg:text-left");
    expect(src).toContain("grid grid-cols-2 gap-x-5 lg:flex lg:flex-col");
    expect(src).toContain("LEGAL_PAGES.length % 2 === 1");
    expect(src).toContain('text-xs text-muted-foreground">The end</span>');
    expect(src).not.toContain(">—</span>");
    expect(src).toContain("policyLinkCls");
  });

  it("bottom bar: copyright, Pay with, Built with — three centered lines on mobile", () => {
    expect(src).toContain('className="order-1 w-full leading-snug md:w-auto md:text-left"');
    expect(src).toContain('className="order-2 flex flex-wrap items-center justify-center');
    expect(src).toContain('className="order-3 w-full leading-snug md:w-auto md:text-right"');
    expect(src.indexOf("order-1")).toBeLessThan(src.indexOf("order-2"));
    expect(src.indexOf("order-2")).toBeLessThan(src.indexOf("order-3"));
  });

  it("WhatsApp is a config-gated social icon with an admin field + save", () => {
    expect(src).toContain('label: "WhatsApp", href: config.social.whatsapp');
    const settings = readFileSync(join(process.cwd(), "src/app/admin/(panel)/settings/page.tsx"), "utf8");
    expect(settings).toContain('name="whatsappUrl"');
    expect(settings).toContain("config.social.whatsapp");
    const actions = readFileSync(join(process.cwd(), "src/server/admin/actions.ts"), "utf8");
    expect(actions).toContain('whatsapp: socialUrl(str(f, "whatsappUrl"))');
    const load = readFileSync(join(process.cwd(), "src/server/settings/load.ts"), "utf8");
    expect(load).toContain("whatsapp: string");
  });

  it("keeps compact targets, bottom-nav safe padding and a tidy trust line", () => {
    expect(src).toContain("min-h-10");
    expect(src).toContain("h-10 w-10"); // social icon buttons
    expect(src).not.toContain("min-h-11");
    expect(src).toContain("pb-(--bottom-nav-h)");
    expect(src).toContain("md:pb-0");
    // Copyright sits in the flex flow, not pushed by a stray ml-auto.
    expect(src).not.toContain("ml-auto");
    expect(src).toContain("c.footerCopyright"); // copy is admin-editable (site-content defaults)
  });

  it("caps dynamic links so many/few categories and pages stay balanced", () => {
    expect(src).toContain(".slice(0, 3)");
    expect(src).toContain(".slice(0, 2)");
    expect(src).toContain("min-w-0");
  });
});

describe("demo footer placeholders (social + address)", () => {
  it("fills empty social/address with generic EcoMate placeholders", () => {
    const patch = planDemoFooter(null, null);
    expect(patch?.social).toEqual(DEMO_SOCIAL);
    expect(patch?.address).toBe(DEMO_STORE_ADDRESS);
    expect(DEMO_SOCIAL).toEqual({
      facebook: "https://www.facebook.com/",
      instagram: "https://www.instagram.com/",
      tiktok: "https://www.tiktok.com/",
      youtube: "https://www.youtube.com/",
      whatsapp: "https://wa.me/",
    });
    expect(DEMO_STORE_ADDRESS).toBe("Mostul, 300 Feet Purbachal Express Highway, Dhaka-1229");
  });

  it("insert-only: merchant values are never overwritten, empties fill", () => {
    const patch = planDemoFooter(
      { facebook: "https://www.facebook.com/myshop", instagram: "  " },
      "House 1, Dhaka",
    );
    expect(patch?.social?.facebook).toBe("https://www.facebook.com/myshop");
    expect(patch?.social?.instagram).toBe(DEMO_SOCIAL.instagram);
    expect(patch?.social?.whatsapp).toBe(DEMO_SOCIAL.whatsapp);
    expect(patch?.address).toBeUndefined();
    expect(planDemoFooter({ ...DEMO_SOCIAL }, DEMO_STORE_ADDRESS)).toBeNull();
  });

  it("strip clears only exact demo placeholders", () => {
    const patch = stripDemoFooter(
      { ...DEMO_SOCIAL, facebook: "https://www.facebook.com/myshop" },
      DEMO_STORE_ADDRESS,
    );
    expect(patch?.social?.facebook).toBe("https://www.facebook.com/myshop");
    expect(patch?.social?.whatsapp).toBe("");
    expect(patch?.address).toBe("");
    expect(stripDemoFooter({ facebook: "https://www.facebook.com/myshop" }, "House 1, Dhaka")).toBeNull();
  });

  it("existing demo installs pick it up once; clearing stays cleared (flag)", () => {
    const seed = readFileSync(join(process.cwd(), "src/server/demo/seed-demo.ts"), "utf8");
    expect(seed).toContain('"demo_footer_applied"');
    expect(seed).toContain("if (!footerApplied)");
    expect(seed).toContain('await saveSetting("demo_footer_applied", true)');
  });
});
