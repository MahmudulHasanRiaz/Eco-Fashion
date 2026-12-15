/** Pure order-journey logic for the tracking page. Statuses are EcoMate's
 *  16 same-to-same; the customer journey collapses them onto 5 steps. */
export interface TimelineStep { key: string; label: string; state: "done" | "current" | "upcoming" }
const JOURNEY = [
  { key: "pending", label: "Order placed" },
  { key: "confirmed", label: "Confirmed" },
  { key: "packed", label: "Preparing" },
  { key: "shipping", label: "On its way" },
  { key: "delivered", label: "Delivered" },
] as const;
/** No honest journey to show: the page shows a terminal banner instead. */
const TERMINAL_BAD = new Set(["cancelled", "return_pending", "returned", "damaged"]);
/** EcoMate status -> journey step it sits on. Pre-confirmation states
 *  (payment/hold/recall/no-response) are still "order placed"; packing
 *  hold is still preparing; partial is still with the courier. */
const STEP_OF: Record<string, string> = {
  pending: "pending", payment_pending: "pending", payment_verifying: "pending",
  hold: "pending", recall: "pending", no_response: "pending",
  confirmed: "confirmed",
  packed: "packed", packing_hold: "packed",
  shipping: "shipping", partial: "shipping",
  delivered: "delivered",
};
export function isTerminalStatus(status: string): boolean {
  return TERMINAL_BAD.has(status) || status === "delivered";
}
/** Steps with done/current/upcoming. Terminal-bad statuses return [] — the
 *  page shows an honest terminal banner instead of a fake journey. */
export function orderTimeline(status: string): TimelineStep[] {
  if (TERMINAL_BAD.has(status)) return [];
  const effective = STEP_OF[status] ?? "pending";
  const idx = JOURNEY.findIndex((s) => s.key === effective);
  const current = idx === -1 ? 0 : idx;
  return JOURNEY.map((s, i) => ({
    key: s.key, label: s.label,
    state: status === "delivered" || i < current
      ? "done" : i === current ? "current" : "upcoming",
  }));
}
/** Honest estimate window (calendar days), never a promise. Null when the
 *  order is already delivered/terminal. */
export function deliveryEstimate(status: string, createdAtIso: string, etaText?: string | null): string | null {
  if (isTerminalStatus(status)) return null;
  if (status === "shipping" || status === "partial") return etaText ?? "Your parcel is with the courier.";
  const created = new Date(createdAtIso);
  if (Number.isNaN(created.getTime())) return etaText ?? null;
  const fmt = (d: Date) => d.toLocaleDateString("en-GB", { day: "numeric", month: "short", timeZone: "Asia/Dhaka" });
  const from = new Date(created.getTime() + 2 * 86400000);
  const to = new Date(created.getTime() + 4 * 86400000);
  return etaText ?? `Estimated delivery ${fmt(from)} – ${fmt(to)}.`;
}
