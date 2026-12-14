import { describe, expect, it } from "vitest";
import { auditLabel, groupAuditRows } from "@/lib/audit-labels";

describe("audit human labels", () => {
  it("known actions get label + group + tone, never raw codes", () => {
    expect(auditLabel("product.save")).toEqual({ label: "Product saved", group: "Products", tone: "update" });
    expect(auditLabel("media.delete").tone).toBe("delete");
    expect(auditLabel("bridge.secret-reveal").tone).toBe("security");
    expect(auditLabel("order.manual_create").label).toBe("Manual order created");
  });
  it("unknown future actions are humanized", () => {
    const l = auditLabel("loyalty.points-adjust");
    expect(l.label).toBe("Points adjust"); expect(l.group).toBe("Loyalty");
    expect(auditLabel("thing.delete").tone).toBe("delete");
  });
  it("rows group under Today/Yesterday/date in Dhaka time", () => {
    const now = new Date("2026-12-14T16:00:00Z"); // 22:00 Dhaka
    const groups = groupAuditRows([
      { createdAt: new Date("2026-12-14T15:00:00Z") },
      { createdAt: new Date("2026-12-13T20:00:00Z") }, // 02:00 Dhaka 14th
      { createdAt: new Date("2026-12-13T10:00:00Z") },
      { createdAt: new Date("2026-12-10T10:00:00Z") },
    ], now);
    expect(groups.map((g) => [g.heading, g.rows.length])).toEqual([
      ["Today", 2], ["Yesterday", 1], ["Thu, 10 Dec 2026", 1],
    ]);
  });
});
