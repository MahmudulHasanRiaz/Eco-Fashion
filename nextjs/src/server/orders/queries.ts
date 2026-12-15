import { sql } from "drizzle-orm";
import { getDb, isDbConfigured } from "@/server/db";
import { parseBdPhone } from "@/lib/phone";
import { normalizeTrackingNumber } from "@/commerce/order-number";
export interface OrderView {
  number: string; ecomateOrderNumber: string | null; status: string; paymentMethod: string; paymentStatus: string;
  customerName: string; phone: string; district: string | null; thana: string | null; addressLine: string;
  subtotal: number; discount: number; deliveryCharge: number; total: number; createdAt: string; couponCode: string | null;
  courierName: string | null; courierTrackingId: string | null; courierTrackingUrl: string | null; statusNote: string | null;
  purchaseOwner: string | null;
  items: { name: string; sku: string; size: string | null; colour: string | null; price: number; qty: number; image: string; slug: string | null }[];
}

/**
 * Guest tracking lookup (dual-number, Boss decision 2026-12-15):
 * accepts the starter order number (with/without "#") OR the EcoMate
 * order number, always with the matching phone. Phone accepts every
 * BD format (017…, +88017…, 88017…, bare 17…, spaces/dashes/dots/
 * parens, Bangla digits — lib/phone parity) and matches the stored
 * phone in canonical, national or 880… form. Any mismatch returns
 * null, so callers show one generic not-found (no existence leak).
 */
export async function getOrder(number: string, phone: string): Promise<OrderView | null> {
  if (!isDbConfigured()) return null;
  const lookup = normalizeTrackingNumber(number);
  const canonical = parseBdPhone(phone ?? "");
  if (!lookup) return null;
  // Stored-phone variants: +8801…, 01…, 8801… (legacy rows). A stored
  // phone outside BD-mobile form (legacy import) still matches only
  // when typed exactly — never a partial/fuzzy match.
  const phoneForms = canonical
    ? [canonical, `0${canonical.slice(4)}`, canonical.slice(1)]
    : [String(phone).trim(), String(phone).trim(), String(phone).trim()];
  if (!phoneForms[0]) return null;
  let o: Record<string, unknown> | undefined;
  try {
    // Starter-number match wins if an EcoMate number ever collides
    // with another order's starter number.
    const [rows] = await getDb().execute(sql`SELECT * FROM orders
      WHERE is_demo = 0
        AND (UPPER(number) = ${lookup} OR UPPER(ecomate_order_number) = ${lookup})
        AND phone IN (${phoneForms[0]}, ${phoneForms[1]}, ${phoneForms[2]})
      ORDER BY (UPPER(number) = ${lookup}) DESC LIMIT 1`);
    o = (rows as unknown as Record<string, unknown>[])[0];
  } catch {
    // Pre-migration-0020 database (deploy window): starter number only.
    const [rows] = await getDb().execute(sql`SELECT * FROM orders
      WHERE is_demo = 0 AND UPPER(number) = ${lookup}
        AND phone IN (${phoneForms[0]}, ${phoneForms[1]}, ${phoneForms[2]}) LIMIT 1`);
    o = (rows as unknown as Record<string, unknown>[])[0];
  }
  if (!o) return null;
  const [itemRows] = await getDb().execute(sql`
    SELECT oi.name,oi.sku,oi.size,oi.colour,oi.price,oi.qty,p.slug AS slug,
      (SELECT m.url FROM media m WHERE m.product_id = oi.product_id ORDER BY m.sort_order LIMIT 1) AS image
    FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id
    WHERE oi.order_id = ${Number(o.id)}`);
  return {
    number: String(o.number),
    ecomateOrderNumber: o.ecomate_order_number ? String(o.ecomate_order_number) : null,
    status: String(o.status), paymentMethod: String(o.payment_method),
    paymentStatus: String(o.payment_status), customerName: String(o.customer_name), phone: String(o.phone),
    district: o.district ? String(o.district) : null, thana: o.thana ? String(o.thana) : null,
    addressLine: String(o.address_line), subtotal: Number(o.subtotal), discount: Number(o.discount),
    deliveryCharge: Number(o.delivery_charge), total: Number(o.total),
    couponCode: o.coupon_code ? String(o.coupon_code) : null,
    createdAt: new Date(String(o.created_at)).toISOString(),
    courierName: o.courier_name ? String(o.courier_name) : null,
    courierTrackingId: o.courier_tracking_id ? String(o.courier_tracking_id) : null,
    courierTrackingUrl: o.courier_tracking_url ? String(o.courier_tracking_url) : null,
    statusNote: o.status_note ? String(o.status_note) : null,
    purchaseOwner: o.purchase_owner ? String(o.purchase_owner) : null,
    items: (itemRows as unknown as Record<string, unknown>[]).map((i) => ({
      name: String(i.name), sku: String(i.sku), size: i.size ? String(i.size) : null,
      colour: i.colour ? String(i.colour) : null, price: Number(i.price), qty: Number(i.qty),
      image: i.image ? String(i.image) : "", slug: i.slug ? String(i.slug) : null,
    })),
  };
}

/** Order by starter number only — caller MUST verify the signed access
 *  token against order.phone before rendering (see order-access.ts). */
export async function getOrderByNumber(number: string): Promise<OrderView | null> {
  if (!isDbConfigured()) return null;
  const [rows] = await getDb().execute(sql`SELECT phone FROM orders WHERE number = ${number} AND is_demo = 0 LIMIT 1`);
  const o = (rows as unknown as Record<string, unknown>[])[0];
  if (!o) return null;
  return getOrder(number, String(o.phone));
}
