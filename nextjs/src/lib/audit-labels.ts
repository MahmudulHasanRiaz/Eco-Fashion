/**
 * Audit log presentation (Boss, 2026-12-14): raw action codes like
 * `product.save` / `settings.smtp-test` mean nothing at a glance. Every
 * known action gets a human label + a group; unknown/future actions are
 * humanized from the code so the log never shows raw dot-codes.
 */
export type AuditTone = "create" | "update" | "delete" | "security" | "neutral";
export interface AuditLabel { label: string; group: string; tone: AuditTone }

const L = (label: string, group: string, tone: AuditTone): AuditLabel => ({ label, group, tone });

export const AUDIT_LABELS: Record<string, AuditLabel> = {
  "product.save": L("Product saved", "Products", "update"),
  "product.delete": L("Product deleted", "Products", "delete"),
  "product.duplicate": L("Product duplicated", "Products", "create"),
  "product.status": L("Product status changed", "Products", "update"),
  "category.save": L("Category saved", "Catalogue", "update"),
  "category.delete": L("Category deleted", "Catalogue", "delete"),
  "brand.save": L("Brand saved", "Catalogue", "update"),
  "brand.delete": L("Brand deleted", "Catalogue", "delete"),
  "tag.save": L("Tag saved", "Catalogue", "update"),
  "tag.delete": L("Tag deleted", "Catalogue", "delete"),
  "taxonomy.save": L("Catalogue item saved", "Catalogue", "update"),
  "taxonomy.delete": L("Catalogue item deleted", "Catalogue", "delete"),
  "media.upload": L("Images uploaded", "Media", "create"),
  "media.delete": L("Image deleted", "Media", "delete"),
  "order.create": L("Order created", "Orders", "create"),
  "order.manual_create": L("Manual order created", "Orders", "create"),
  "order.status": L("Order status changed", "Orders", "update"),
  "order.courier": L("Courier booked", "Orders", "update"),
  "payment.verify": L("Payment verified", "Payments", "update"),
  "payment.settle": L("Payment settled", "Payments", "update"),
  "coupon.save": L("Coupon saved", "Marketing", "update"),
  "coupon.delete": L("Coupon deleted", "Marketing", "delete"),
  "review.moderate": L("Review moderated", "Marketing", "update"),
  "content.site_copy": L("Site copy saved", "Content", "update"),
  "gateway.save": L("Payment gateway saved", "Settings", "security"),
  "gateway.delete": L("Payment gateway deleted", "Settings", "delete"),
  "settings.store": L("Store settings saved", "Settings", "update"),
  "settings.storage": L("Storage settings saved", "Settings", "security"),
  "settings.smtp": L("Email (SMTP) settings saved", "Settings", "security"),
  "settings.smtp-test": L("Test email sent", "Settings", "neutral"),
  "settings.security": L("Security settings saved", "Settings", "security"),
  "staff.create": L("Staff account created", "Staff", "create"),
  "staff.role": L("Staff role changed", "Staff", "security"),
  "staff.deactivate": L("Staff deactivated", "Staff", "delete"),
  "staff.revoke-sessions": L("Staff sessions revoked", "Staff", "security"),
  "bridge.keys": L("EcoMate connection keys regenerated", "EcoMate", "security"),
  "bridge.secret-reveal": L("EcoMate secret revealed", "EcoMate", "security"),
  "bridge.disconnect": L("EcoMate disconnected", "EcoMate", "delete"),
};

/** Human label for any action code, known or not. */
export function auditLabel(action: string): AuditLabel {
  const known = AUDIT_LABELS[action];
  if (known) return known;
  const [head, ...rest] = action.split(".");
  const words = (rest.join(" ") || head || action).replace(/[-_]/g, " ").trim();
  const label = words ? words[0]!.toUpperCase() + words.slice(1) : action;
  const group = head ? head[0]!.toUpperCase() + head.slice(1) : "Other";
  const tone: AuditTone = /delete|remove|disconnect/.test(action) ? "delete"
    : /create|upload|add/.test(action) ? "create"
    : /secret|key|role|security|revoke/.test(action) ? "security" : "update";
  return { label, group, tone };
}

/** Dhaka calendar-day key + heading ("Today" / "Yesterday" / "12 Dec 2026"). */
export function auditDayHeading(date: Date, now = new Date()): { key: string; heading: string } {
  const dayKey = (d: Date) =>
    new Intl.DateTimeFormat("en-CA", { timeZone: "Asia/Dhaka" }).format(d);
  const key = dayKey(date);
  if (key === dayKey(now)) return { key, heading: "Today" };
  if (key === dayKey(new Date(now.getTime() - 86_400_000)))
    return { key, heading: "Yesterday" };
  return {
    key,
    heading: date.toLocaleDateString("en-GB", {
      weekday: "short", day: "numeric", month: "short", year: "numeric",
      timeZone: "Asia/Dhaka",
    }),
  };
}

/** Group consecutive (newest-first) rows under day headings. */
export function groupAuditRows<T extends { createdAt: Date }>(
  rows: T[], now = new Date(),
): { key: string; heading: string; rows: T[] }[] {
  const groups: { key: string; heading: string; rows: T[] }[] = [];
  for (const row of rows) {
    const { key, heading } = auditDayHeading(new Date(row.createdAt), now);
    const last = groups[groups.length - 1];
    if (last?.key === key) last.rows.push(row);
    else groups.push({ key, heading, rows: [row] });
  }
  return groups;
}
