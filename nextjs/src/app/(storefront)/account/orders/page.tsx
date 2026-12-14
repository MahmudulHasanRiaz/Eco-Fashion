import { AccountPanel } from "@/components/storefront/AccountPanel";
import { containerWide } from "@/components/storefront/recipes";
import { requireStaff } from "@/server/auth/session";
export const dynamic = "force-dynamic";
export default async function AccountOrdersPage() {
  const staff = await requireStaff("staff").catch(() => null);
  return <div className={containerWide}><AccountPanel isAdmin={Boolean(staff)} view="orders" /></div>;
}
export const metadata = { robots: { index: false, follow: false }, title: "Orders · Account", alternates: { canonical: "/account/orders" } };
