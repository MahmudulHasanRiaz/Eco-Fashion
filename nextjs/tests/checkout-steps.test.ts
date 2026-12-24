import { readFileSync } from "node:fs";
import { describe, expect, it } from "vitest";

const steps = readFileSync("src/components/storefront/CheckoutSteps.tsx", "utf8");
const cart = readFileSync("src/app/(storefront)/cart/page.tsx", "utf8");
const checkout = readFileSync("src/app/(storefront)/checkout/page.tsx", "utf8");
const order = readFileSync("src/app/(storefront)/order/[number]/page.tsx", "utf8");

describe("checkout 3-step progress in the title's place", () => {
  it("labels Cart -> Checkout -> Thank you with done check + aria-current", () => {
    expect(steps).toContain('["Cart", "Checkout", "Thank you"]');
    expect(steps).toContain("<Check");
    expect(steps).toContain('aria-current={active ? "step" : undefined}');
    expect(steps).toContain('aria-label="Checkout progress"');
  });
  it("token colours only (dark/light follow), compact 6px-radius markers", () => {
    expect(steps).toContain("bg-success text-success-foreground");
    expect(steps).toContain("bg-brand text-brand-foreground");
    expect(steps).toContain("text-muted-foreground");
    expect(steps).toContain("rounded-md");
    expect(steps).not.toMatch(/#[0-9a-fA-F]{3,8}\b/);
  });
  it("cart = step 1, checkout = step 2, thank-you = step 3", () => {
    expect(cart).toContain("<CheckoutSteps current={1}");
    expect(checkout).toContain("<CheckoutSteps current={2}");
    expect(steps).toContain("mx-auto w-full max-w-md");
    expect(checkout).not.toContain("Guest checkout");
    expect(order).toContain("<CheckoutSteps current={3}");
  });
  it("h1s stay for a11y/SEO; steps hidden on cancelled/returned/damaged", () => {
    expect(cart).toContain('<h1 className="sr-only">Your bag</h1>');
    expect(checkout).toContain('<h1 className="sr-only">Checkout</h1>');
    expect(order).toContain("{!badTerminal ? <CheckoutSteps current={3}");
  });
});
