import { poishaToPrice } from "./crypto";
import { normalizeTrackingNumber } from "@/commerce/order-number";

/**
 * Bridge extension shapes/validation (docs/ecomate-bridge-extensions.md).
 * Pure helpers so unit tests cover them without a database.
 */
/**
 * Every EcoMate order status is an accepted push target, same slug
 * same-to-same (no mapping/translation): pending, payment_pending,
 * payment_verifying, hold, recall, no_response, confirmed, packed,
 * packing_hold, shipping, delivered, partial, return_pending, returned,
 * damaged, cancelled.
 */
export const ORDER_STATUS_UPDATE_TARGETS = [
  "pending", "payment_pending", "payment_verifying", "hold", "recall",
  "no_response", "confirmed", "packed", "packing_hold", "shipping",
  "delivered", "partial", "return_pending", "returned", "damaged",
  "cancelled",
] as const;
export const WEBHOOK_TOPICS = [
  "order.created", "order.updated", "product.updated", "checkout.lead", "review.created",
] as const;

type Row = Record<string, unknown>;
const str = (v: unknown, max: number): string | null => {
  const s = typeof v === "string" ? v.trim() : "";
  return s ? s.slice(0, max) : null;
};

export interface CourierInfo { name: string | null; trackingId: string | null; trackingUrl: string | null }
/** Validate courier block from a status push. tracking_url is shown to the
 *  customer as a link, so only https URLs survive; anything else is dropped. */
export function sanitizeCourier(raw: unknown): CourierInfo {
  const c = (raw && typeof raw === "object" ? raw : {}) as Row;
  let trackingUrl = str(c.tracking_url, 512);
  if (trackingUrl) {
    try { if (new URL(trackingUrl).protocol !== "https:") trackingUrl = null; }
    catch { trackingUrl = null; }
  }
  return { name: str(c.name, 128), trackingId: str(c.tracking_id, 128), trackingUrl };
}
export const sanitizeStatusNote = (raw: unknown): string | null => str(raw, 500);

/**
 * EcoMate's own order number from a bridge ack / status / payment
 * payload (dual-number tracking, docs §7). Explicit number fields win;
 * an EcoMate-scoped id is the fallback (stored as returned). A bare
 * `id` is NEVER used — on order payloads that echoes the starter
 * number. Empty/garbage returns null so a stored number is never
 * overwritten with nothing.
 */
const ECOMATE_NUMBER_KEYS = [
  "ecomate_order_number", "ecomateOrderNumber", "order_number",
  "orderNumber", "external_order_number", "externalOrderNumber",
  "ecomate_order_id", "ecomateOrderId", "external_order_id",
] as const;
export function extractEcomateOrderNumber(payload: unknown): string | null {
  if (!payload || typeof payload !== "object") return null;
  const body = payload as Row;
  for (const key of ECOMATE_NUMBER_KEYS) {
    const value = normalizeTrackingNumber(body[key] as string);
    if (value) return value;
  }
  for (const nest of ["order", "data", "result"]) {
    const inner = body[nest];
    if (inner && typeof inner === "object") {
      const value = extractEcomateOrderNumber(inner);
      if (value) return value;
    }
  }
  return null;
}

export interface ReviewInput {
  externalId: string; productSku: string; authorName: string;
  rating: number; title: string | null; body: string; status: "approved" | "pending" | "rejected";
}
export function validateReviewInput(body: Row): { ok: true; value: ReviewInput } | { ok: false; message: string } {
  const externalId = str(body.id, 128);
  const productSku = str(body.product_sku, 64);
  const authorName = str(body.author_name, 255);
  const reviewBody = str(body.body, 5000);
  const rating = Number(body.rating);
  const status = String(body.status ?? "pending");
  if (!externalId) return { ok: false, message: "id is required" };
  if (!productSku) return { ok: false, message: "product_sku is required" };
  if (!authorName) return { ok: false, message: "author_name is required" };
  if (!reviewBody) return { ok: false, message: "body is required" };
  if (!Number.isInteger(rating) || rating < 1 || rating > 5) return { ok: false, message: "rating must be an integer 1-5" };
  if (!["approved", "pending", "rejected"].includes(status)) return { ok: false, message: "status must be approved|pending|rejected" };
  return { ok: true, value: { externalId, productSku, authorName, rating, title: str(body.title, 255), body: reviewBody, status: status as ReviewInput["status"] } };
}

/** Outbound gating: only send when EcoMate-connected (webhook registered).
 *  Standalone stores keep leads/reviews local only. */
export const shouldEnqueueBridgeWebhook = (webhookUrl: string | null | undefined): boolean =>
  Boolean(webhookUrl && webhookUrl.startsWith("https://"));

const jsonObj = (v: unknown): Row => {
  if (typeof v === "string") { try { return JSON.parse(v || "{}") as Row; } catch { return {}; } }
  return (v && typeof v === "object" ? v : {}) as Row;
};

/** checkout.lead payload (spec §4). Items stored as [{sku,quantity,pricePoisha}]. */
export function checkoutLeadShape(lead: Row): Row {
  const items = Array.isArray(lead.items) ? (lead.items as Row[]) : [];
  return {
    id: String(lead.id), name: lead.name ?? null, phone: lead.phone ?? null, email: lead.email ?? null,
    items: items.map((i) => ({ sku: String(i.sku ?? ""), quantity: Number(i.quantity ?? 1), price: poishaToPrice(Number(i.pricePoisha ?? i.price ?? 0)) })),
    subtotal: poishaToPrice(Number(lead.subtotal ?? 0)),
    status: String(lead.status ?? "open"), // converted = shopper placed the order
    attribution: jsonObj(lead.attribution),
    created_at: new Date(lead.created_at as string).toISOString(),
    updated_at: lead.updated_at ? new Date(lead.updated_at as string).toISOString() : null,
  };
}

/** review.created payload (spec §5). No phone/PII beyond the public review. */
export function reviewShape(review: Row, productSku: string): Row {
  return {
    id: String(review.external_id ?? review.id), product_sku: productSku,
    author_name: review.author_name, rating: Number(review.rating),
    title: review.title ?? null, body: review.body, status: review.status,
  };
}
