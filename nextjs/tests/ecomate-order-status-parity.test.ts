import { readFileSync } from "node:fs";
import { describe, expect, it } from "vitest";
import {
  ORDER_STATUSES, ORDER_STATUS_LABELS, ORDER_TRANSITIONS, RESTOCK_TARGETS,
  canTransition, coupledPaymentStatus, isOrderStatus,
  shouldReclaimStock, shouldReleaseStock,
} from "@/commerce/order-status";
import { ORDER_STATUS_UPDATE_TARGETS } from "@/bridge/extensions";
import { REVENUE_EXCLUDED_STATUSES } from "@/commerce/report";

/**
 * EcoMate parity (Boss decision): order statuses are SAME-TO-SAME with
 * EcoMate — exact 16 in seed sortOrder, exact labels, exact transitions
 * (EcoMate apps/backend/src/orders/order-transitions.ts). No mapping.
 */
const ECOMATE_LABELS = [
  "Pending", "Payment Pending", "Payment Verifying", "Hold", "Recall",
  "No Response", "Confirmed", "Packed", "Packing Hold", "Shipping",
  "Delivered", "Partial", "Return Pending", "Returned", "Damaged",
  "Cancelled",
] as const;

describe("EcoMate order-status parity", () => {
  it("exact 16 statuses in EcoMate seed order with exact labels", () => {
    expect(ORDER_STATUSES).toHaveLength(16);
    expect(ORDER_STATUSES.map((s) => ORDER_STATUS_LABELS[s])).toEqual([...ECOMATE_LABELS]);
    // Slug form = label lowercased with underscores, so EcoMate pushes
    // the same slug with no translation.
    for (const s of ORDER_STATUSES)
      expect(ORDER_STATUS_LABELS[s].toLowerCase().replaceAll(" ", "_")).toBe(s);
  });
  it("old starter statuses are gone; refunded is payment-only", () => {
    for (const old of ["processing", "on_hold", "on-hold", "shipped", "completed", "refunded"])
      expect(isOrderStatus(old), old).toBe(false);
  });
  it("transitions exactly match EcoMate order-transitions.ts", () => {
    expect(ORDER_TRANSITIONS).toEqual({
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
    });
    // Every target is itself a valid status; damaged is terminal.
    for (const targets of Object.values(ORDER_TRANSITIONS))
      for (const t of targets) expect(isOrderStatus(t)).toBe(true);
    expect(canTransition("damaged", "pending")).toBe(false);
  });
  it("bridge accepts every EcoMate status same-to-same", () => {
    expect([...ORDER_STATUS_UPDATE_TARGETS]).toEqual([...ORDER_STATUSES]);
  });
  it("restock only on cancelled/returned; reopen re-claims", () => {
    expect([...RESTOCK_TARGETS]).toEqual(["cancelled", "returned"]);
    expect(shouldReleaseStock("shipping", "cancelled", false)).toBe(true);
    expect(shouldReleaseStock("return_pending", "damaged", false)).toBe(false);
    expect(shouldReclaimStock("cancelled", "confirmed", true)).toBe(true);
    expect(shouldReclaimStock("cancelled", "hold", true)).toBe(true);
    expect(shouldReclaimStock("cancelled", "confirmed", false)).toBe(false);
    expect(shouldReclaimStock("returned", "damaged", true)).toBe(false);
  });
  it("payment coupling: delivered COD paid; cancelled paid owes refund", () => {
    expect(coupledPaymentStatus("delivered", "cod", "unpaid")).toBe("paid");
    expect(coupledPaymentStatus("cancelled", "manual", "paid")).toBe("refund_due");
    expect(coupledPaymentStatus("cancelled", "cod", "unpaid")).toBeNull();
  });
  it("revenue excludes cancelled/return-pending/returned/damaged", () => {
    expect([...REVENUE_EXCLUDED_STATUSES])
      .toEqual(["cancelled", "return_pending", "returned", "damaged"]);
  });
  it("migration 0019 converts every old status and preserves refunded payment", () => {
    const sql = readFileSync(
      new URL("../src/server/db/migrations/0019_ecomate-order-statuses.sql", import.meta.url),
      "utf8",
    );
    for (const pair of [
      "'processing' THEN 'packed'", "'on_hold' THEN 'hold'",
      "'shipped' THEN 'shipping'", "'completed' THEN 'delivered'",
      "'refunded' THEN 'cancelled'",
    ]) expect(sql).toContain(pair);
    expect(sql).toContain("`payment_status` = 'refunded'");
    // Refund is payment-only: a refunded order is NOT a returned order
    // (goods may never have come back), so migration must not say so.
    expect(sql).not.toContain("'refunded' THEN 'returned'");
    expect(sql).toContain("last_pushed_status");
  });
});
