import { existsSync, readFileSync } from "node:fs";
import { describe, expect, it } from "vitest";

const panel = readFileSync("src/components/storefront/AccountPanel.tsx", "utf8");

describe("account: overview + separate menu pages", () => {
  it("each menu item has its own route", () => {
    for (const view of ["orders", "addresses", "profile", "security", "preferences", "help"]) {
      const path = `src/app/(storefront)/account/${view}/page.tsx`;
      expect(existsSync(path), path).toBe(true);
      const src = readFileSync(path, "utf8");
      expect(src).toContain(`view="${view}"`);
      expect(src).toContain('requireStaff("staff")');
      expect(panel).toContain(`href: "/account/${view}"`);
    }
  });

  it("no anchor-scroll menu remains", () => {
    for (const hash of ["#orders", "#addresses", "#profile", "#security", "#preferences", "#help"]) {
      expect(panel).not.toContain(`"${hash}"`);
    }
  });

  it("config/settings sections render only on their own page, never stacked in overview", () => {
    for (const view of ["addresses", "profile", "security", "preferences", "help"]) {
      expect(panel).toContain(`{view === "${view}" ? (`);
    }
    // Overview shows previews only: recent orders, wishlist, default address.
    expect(panel).toContain('view === "overview" ? (orders ?? []).slice(0, 3)');
    expect(panel).toContain('title={view === "overview" ? "Recent orders" : "Orders"}');
  });
});

describe("desktop container alignment", () => {
  it("one container scale; no inner cap insets sections inside it", () => {
    const recipes = readFileSync("src/components/storefront/recipes.ts", "utf8");
    expect(recipes).toContain("xl:max-w-[86rem] 2xl:max-w-[100rem]");
    for (const f of [
      "src/components/storefront/Header.tsx", "src/components/storefront/Footer.tsx",
      "src/app/(storefront)/page.tsx", "src/app/(storefront)/checkout/page.tsx",
    ]) expect(readFileSync(f, "utf8")).toContain("containerWide");
    for (const f of [
      "src/components/storefront/CartView.tsx", "src/components/storefront/CheckoutForm.tsx",
      "src/components/storefront/ProductPurchase.tsx", "src/components/storefront/AccountPanel.tsx",
      "src/app/(storefront)/product/[slug]/page.tsx",
    ]) expect(readFileSync(f, "utf8")).not.toContain("max-w-6xl");
    // Rails must not bleed past the header content edge on desktop.
    expect(readFileSync("src/components/storefront/ProductRail.tsx", "utf8")).not.toContain("lg:-mx-8");
    expect(readFileSync("src/app/(storefront)/page.tsx", "utf8")).not.toContain("lg:-mx-8");
  });
});
