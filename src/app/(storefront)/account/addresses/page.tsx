import { AccountPanel } from "@/components/storefront/AccountPanel";
import { containerWide } from "@/components/storefront/recipes";
import { requireStaff } from "@/server/auth/session";
export const dynamic = "force-dynamic";
export default async function AccountSavedaddressesPage() {
  const staff = await requireStaff("staff").catch(() => null);
  return <div className={containerWide}><AccountPanel isAdmin={Boolean(staff)} view="addresses" /></div>;
}
export const metadata = { robots: { index: false, follow: false }, title: "Saved addresses · Account", alternates: { canonical: "/account/addresses" } };
