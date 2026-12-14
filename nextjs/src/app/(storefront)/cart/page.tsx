import { CartView } from "@/components/storefront/CartView";
import { loadStoreConfig } from "@/server/settings/load";
import { containerWide } from "@/components/storefront/recipes";
import { CheckoutSteps } from "@/components/storefront/CheckoutSteps";
export const dynamic = "force-dynamic";
export const metadata = { robots: { index: false, follow: false }, title: "Your bag" };
export default async function CartPage() {
  const config = await loadStoreConfig();
  return (
    <div className={`${containerWide} py-4 sm:py-6`}>
      {/* Steps take the title's place (Boss 2026-12-14); h1 stays for a11y/SEO. */}
      <h1 className="sr-only">Your bag</h1>
      <CheckoutSteps current={1} className="mb-2" />
      <CartView
        codEnabled={config.codEnabled}
        shipping={config.shipping}
        storePhone={config.storePhone}
      />
    </div>
  );
}
