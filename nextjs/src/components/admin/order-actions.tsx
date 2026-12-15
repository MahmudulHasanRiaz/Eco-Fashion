"use client";
import { useState } from "react";
import { ORDER_STATUS_LABELS, allowedNextStatuses, transitionRequiresManager, type OrderStatus } from "@/commerce/order-status";
import { updateOrderStatus, verifyManualPayment } from "@/server/admin/actions";
import { ConfirmButton, Field, SearchableSelect, SubmitButton } from "./ui";
import { StepUpField } from "./step-up-field";

const DESTRUCTIVE = new Set(["cancelled", "return_pending", "returned", "damaged"]);

/**
 * Order status update with a searchable select (EcoMate's 16 statuses,
 * filtered to the transitions allowed from the current one). Moving to
 * Cancelled / Return Pending / Returned / Damaged asks for confirmation.
 */
export function OrderStatusForm({ number, status, canCancel = true, paymentMethod, paymentStatus }: {
  number: string; status: string; canCancel?: boolean;
  paymentMethod?: string; paymentStatus?: string;
}) {
  const [selected, setSelected] = useState(status);
  const destructive = DESTRUCTIVE.has(selected) && selected !== status;
  // Staff cannot cancel (manager+); server enforces the same rule.
  // Refunded is a payment status only — refund close-out is the separate
  // "Mark refunded" payment action, never an order status.
  const options = allowedNextStatuses(status)
    .filter((s) => canCancel || s === status || !transitionRequiresManager(s));
  const unpaidManual = paymentMethod === "manual" && paymentStatus !== "paid" &&
    ["shipping", "delivered"].includes(selected) && selected !== status;
  return (
    <form action={updateOrderStatus} className="grid gap-2">
      <input type="hidden" name="number" value={number} />
      <Field label="Order status">
        <SearchableSelect name="status" defaultValue={status} onValueChange={setSelected}
          placeholder="Select status"
          options={options.map((s: OrderStatus) => ({ value: s, label: ORDER_STATUS_LABELS[s] }))} />
      </Field>
      {unpaidManual && (
        <label className="flex min-h-10 items-center gap-2 text-sm font-medium">
          <input type="checkbox" name="allowUnpaidManual" className="h-5 w-5" />
          Ship/deliver anyway — manual payment not verified (override)
        </label>
      )}
      {destructive ? (
        <ConfirmButton label={`Update to ${ORDER_STATUS_LABELS[selected as keyof typeof ORDER_STATUS_LABELS]}`}
          confirmLabel="Confirm update" variant="danger"
          title={`Mark order #${number} as ${ORDER_STATUS_LABELS[selected as keyof typeof ORDER_STATUS_LABELS]}?`}
          body="This changes the order state for the customer and syncs to EcoMate when connected. Make sure this is intended." />
      ) : (
        <SubmitButton admin>Update status</SubmitButton>
      )}
    </form>
  );
}

/** Manual-payment approve (direct) / reject (confirmed). */
export function PaymentVerifyForm({ number }: { number: string }) {
  return (
    <div className="mt-3 flex flex-wrap gap-2">
      <form action={verifyManualPayment} className="grid gap-2">
        <StepUpField />
        <input type="hidden" name="number" value={number} />
        <input type="hidden" name="decision" value="approve" />
        <SubmitButton admin>Approve payment</SubmitButton>
      </form>
      <form action={verifyManualPayment} className="grid gap-2">
        <StepUpField />
        <input type="hidden" name="number" value={number} />
        <input type="hidden" name="decision" value="reject" />
        <ConfirmButton label="Reject" confirmLabel="Confirm reject"
          title={`Reject payment for order #${number}?`}
          body="The customer will see the payment as rejected and may need to pay again or contact you." />
      </form>
    </div>
  );
}
