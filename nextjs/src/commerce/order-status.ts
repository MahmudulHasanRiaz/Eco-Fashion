/**
 * Order statuses are SAME-TO-SAME with EcoMate (Boss decision): the exact
 * 16 statuses, in EcoMate seed sortOrder, with EcoMate's exact labels.
 * Slug form is the label lowercased with underscores, so a status pushed
 * from EcoMate needs no translation/mapping anywhere (bridge included).
 * "Refunded" is NOT an order status — it exists only as a payment status.
 */
export const ORDER_STATUSES = [
  "pending", "payment_pending", "payment_verifying", "hold", "recall",
  "no_response", "confirmed", "packed", "packing_hold", "shipping",
  "delivered", "partial", "return_pending", "returned", "damaged",
  "cancelled",
] as const;
export type OrderStatus = (typeof ORDER_STATUSES)[number];
export const ORDER_STATUS_LABELS: Record<OrderStatus, string> = {
  pending: "Pending",
  payment_pending: "Payment Pending",
  payment_verifying: "Payment Verifying",
  hold: "Hold",
  recall: "Recall",
  no_response: "No Response",
  confirmed: "Confirmed",
  packed: "Packed",
  packing_hold: "Packing Hold",
  shipping: "Shipping",
  delivered: "Delivered",
  partial: "Partial",
  return_pending: "Return Pending",
  returned: "Returned",
  damaged: "Damaged",
  cancelled: "Cancelled",
};
export const isOrderStatus = (v: unknown): v is OrderStatus =>
  typeof v === "string" && (ORDER_STATUSES as readonly string[]).includes(v);

/**
 * Allowed transitions — exactly EcoMate's
 * apps/backend/src/orders/order-transitions.ts. Same -> same is an
 * idempotent no-op (bridge re-push). Note EcoMate allows reopening a
 * cancelled order (cancelled -> hold/confirmed); the transition service
 * re-claims stock/coupon on reopen (see shouldReclaimStock).
 */
export const ORDER_TRANSITIONS: Record<OrderStatus, readonly OrderStatus[]> = {
  pending: ["payment_pending", "hold", "recall", "no_response", "confirmed", "cancelled"],
  payment_pending: ["payment_verifying", "hold", "recall", "no_response", "confirmed", "cancelled"],
  payment_verifying: ["confirmed", "hold", "recall", "no_response", "cancelled"],
  hold: ["pending", "recall", "no_response", "confirmed", "cancelled"],
  recall: ["pending", "payment_pending", "payment_verifying", "hold", "no_response", "confirmed", "cancelled"],
  no_response: ["pending", "payment_pending", "payment_verifying", "hold", "recall", "confirmed", "cancelled"],
  confirmed: ["hold", "packed", "packing_hold", "cancelled", "delivered"],
  packed: ["shipping", "packing_hold", "cancelled"],
  packing_hold: ["packed", "cancelled"],
  shipping: ["delivered", "partial", "return_pending", "cancelled"],
  delivered: ["return_pending"],
  partial: ["return_pending"],
  return_pending: ["returned", "damaged"],
  returned: ["damaged"],
  damaged: [],
  cancelled: ["hold", "confirmed"],
};
export const canTransition = (from: string, to: string): boolean =>
  isOrderStatus(from) && isOrderStatus(to) &&
  (from === to || ORDER_TRANSITIONS[from].includes(to));
export const allowedNextStatuses = (from: string): OrderStatus[] =>
  isOrderStatus(from) ? [from, ...ORDER_TRANSITIONS[from]] : [...ORDER_STATUSES];

/**
 * Entering one of these releases the stock/coupon claim made at placement:
 * cancelled (never ships) and returned (goods back, sellable again).
 * Damaged is NOT restocked — damaged goods are not sellable stock — and
 * return_pending/partial still have goods in transit / partly delivered,
 * so the whole-order claim is not released there either.
 */
export const RESTOCK_TARGETS: readonly OrderStatus[] = ["cancelled", "returned"];
/** Pure restock decision, unit-tested; the DB service also guards with
 *  orders.stock_released_at so release happens once. */
export function shouldReleaseStock(from: string, to: string, alreadyReleased: boolean): boolean {
  return !alreadyReleased && isOrderStatus(from) && isOrderStatus(to) && from !== to &&
    RESTOCK_TARGETS.includes(to) && !RESTOCK_TARGETS.includes(from);
}
/**
 * Reopening a cancelled order (cancelled -> hold/confirmed, EcoMate parity)
 * re-claims the stock/coupon that cancellation released, clearing
 * stock_released_at so a later cancel/return releases exactly once again.
 */
export function shouldReclaimStock(from: string, to: string, alreadyReleased: boolean): boolean {
  return alreadyReleased && from === "cancelled" && isOrderStatus(to) &&
    to !== "cancelled" && canTransition(from, to);
}
export const PAYMENT_STATUSES = [
  "unpaid", "pending_verification", "paid", "rejected", "refund_due", "refunded",
] as const;
export type PaymentStatus = (typeof PAYMENT_STATUSES)[number];
export const PAYMENT_STATUS_LABELS: Record<PaymentStatus, string> = {
  unpaid: "Unpaid", pending_verification: "Pending verification", paid: "Paid",
  rejected: "Rejected", refund_due: "Refund due", refunded: "Refunded",
};
export const paymentStatusLabel = (v: string): string =>
  PAYMENT_STATUS_LABELS[v as PaymentStatus] ?? v.replaceAll("_", " ");
/** Payment status coupled to an order transition, or null = unchanged. */
export function coupledPaymentStatus(
  to: OrderStatus, method: string, paymentStatus: string,
): PaymentStatus | null {
  if (to === "delivered" && method === "cod" && paymentStatus === "unpaid")
    return "paid"; // COD cash collected on delivery
  // Cancelling/returning/damaging an order whose money was taken (or
  // claimed sent and awaiting verification) must not strand it as
  // "paid"/"pending": the customer is owed a refund, tracked explicitly
  // as refund_due until a manager marks the payment refunded. (Refunded
  // is a payment status only — there is no refunded order status.)
  if ((to === "cancelled" || to === "returned" || to === "damaged") &&
      (paymentStatus === "paid" || paymentStatus === "pending_verification"))
    return "refund_due";
  return null;
}
/** Kept for call-site compatibility: payment state no longer gates any
 *  order transition (the old cancelled -> refunded close-out is gone —
 *  refund close-out is payment-only now). */
export function canTransitionWithPayment(from: string, to: string, paymentStatus: string): boolean {
  void paymentStatus;
  return canTransition(from, to);
}
/**
 * Ship/deliver gate: a manual (advance) payment that is not verified paid
 * must not leave the store unless a manager explicitly overrides. COD is
 * collected on delivery, so it is never blocked here.
 */
export function unpaidManualBlock(
  to: string, method: string, paymentStatus: string, override = false,
): string | null {
  if (override) return null;
  if (!(to === "shipping" || to === "delivered")) return null;
  if (method !== "manual" || paymentStatus === "paid") return null;
  return `Manual payment is ${paymentStatusLabel(paymentStatus).toLowerCase()} — verify the payment before shipping/delivering, or use the explicit override.`;
}
/** Order states on which a COD payment can no longer be settled to paid. */
export const PAYMENT_SETTLE_BLOCKED_STATUSES: readonly OrderStatus[] = [
  "cancelled", "return_pending", "returned", "damaged",
];
/**
 * Payment settlement decision (admin "Mark COD paid" / "Mark refunded").
 * Returns the next payment status, or null when the action is not
 * available. COD cash can only be settled on a live order — a cancelled,
 * return-pending, returned or damaged order must never flip to paid. A
 * refund_due close-out stays available on those orders (that is how the
 * money owed gets marked returned), matching applyPaymentVerdict.
 */
export function settlePaymentDecision(
  status: string, method: string, paymentStatus: string, decision: string,
): PaymentStatus | null {
  if (decision === "paid")
    return method === "cod" && paymentStatus === "unpaid" &&
      !PAYMENT_SETTLE_BLOCKED_STATUSES.includes(status as OrderStatus) ? "paid" : null;
  if (decision === "refunded")
    return paymentStatus === "refund_due" ? "refunded" : null;
  return null;
}
/** Cancel is a manager+ action; staff may do other transitions. */
export const MANAGER_ONLY_TARGETS: readonly OrderStatus[] = ["cancelled"];
export function transitionRequiresManager(to: string): boolean {
  return (MANAGER_ONLY_TARGETS as readonly string[]).includes(to);
}
