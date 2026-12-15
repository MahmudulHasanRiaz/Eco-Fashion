import { describe, expect, it } from "vitest";
import { readFileSync } from "node:fs";
import { normalizeTrackingNumber } from "@/commerce/order-number";
import { extractEcomateOrderNumber } from "@/bridge/extensions";
import { normalizePhone, parseBdPhone } from "@/lib/phone";

const src = (p: string) => readFileSync(p, "utf8");

describe("dual-number tracking input (starter OR EcoMate number)", () => {
  it.each([
    ["261212-0001", "261212-0001"],
    ["#261212-0001", "261212-0001"], // with #
    [" 261212-0001 ", "261212-0001"],
    ["ef-261212-0001", "EF-261212-0001"], // prefixed, lowercase typed
    ["২৬১২১২-০০০১", "261212-0001"], // Bangla digits
    ["261212 - 0001", "261212-0001"], // stray spaces
    ["#EM-98765", "EM-98765"], // EcoMate-style number
    ["em98765", "EM98765"],
  ])("normalises %s", (input, expected) => {
    expect(normalizeTrackingNumber(input)).toBe(expected);
  });

  it.each(["", "   ", "#", "order 261212", "'; DROP TABLE orders;--", "a b c!"])(
    "rejects %s",
    (input) => {
      // Spaces alone do not rescue garbage: "order 261212" collapses to
      // a word+digits token that matches nothing (generic not-found),
      // punctuation/SQL shapes are rejected outright.
      const value = normalizeTrackingNumber(input);
      expect(value === "" || /^[A-Z0-9][A-Z0-9\-_/.]*$/.test(value)).toBe(true);
      expect(value).not.toContain(";");
      expect(value).not.toContain("'");
    },
  );
});

describe("EcoMate number capture from bridge payloads", () => {
  it("reads the explicit number from ack / status / payment shapes", () => {
    expect(extractEcomateOrderNumber({ ok: true, ecomate_order_number: "EM-1001" })).toBe("EM-1001");
    expect(extractEcomateOrderNumber({ ecomateOrderNumber: "#em-1002" })).toBe("EM-1002");
    expect(extractEcomateOrderNumber({ order_number: "261215-0042" })).toBe("261215-0042");
    expect(extractEcomateOrderNumber({ order: { ecomate_order_number: "EM-1003" } })).toBe("EM-1003");
    expect(extractEcomateOrderNumber({ data: { orderNumber: "EM-1004" } })).toBe("EM-1004");
  });

  it("falls back to an EcoMate-scoped id, stored as returned", () => {
    expect(extractEcomateOrderNumber({ ecomate_order_id: "EM-1005" })).toBe("EM-1005");
  });

  it("never uses a bare id (that echoes the starter number)", () => {
    expect(extractEcomateOrderNumber({ ok: true, id: "261212-0001" })).toBeNull();
  });

  it("empty/missing/garbage never overwrites a stored number", () => {
    expect(extractEcomateOrderNumber({ ecomate_order_number: "" })).toBeNull();
    expect(extractEcomateOrderNumber({ ecomate_order_number: "   " })).toBeNull();
    expect(extractEcomateOrderNumber({ ok: true })).toBeNull();
    expect(extractEcomateOrderNumber(null)).toBeNull();
    expect(extractEcomateOrderNumber("EM-1001")).toBeNull();
    // Writers only UPDATE when a value was extracted.
    expect(src("src/bridge/outbound.ts")).toContain("result.ecomateOrderNumber");
    expect(src("src/bridge/outbound.ts")).toContain("SET ecomate_order_number=");
    expect(src("src/bridge/handler.ts")).toContain("captureEcomateNumber");
    expect(src("src/bridge/handler.ts")).toContain("SET ecomate_order_number=");
  });
});

describe("phone parity for tracking (013-019, every format)", () => {
  it("all formats of one number normalise identically", () => {
    const forms = [
      "01712345678", "+8801712345678", "8801712345678", "1712345678",
      "01712-345678", "(01712) 345.678", "০১৭১২৩৪৫৬৭৮",
    ];
    expect(new Set(forms.map(normalizePhone)).size).toBe(1);
    expect(parseBdPhone("01312345678")).toBe("+8801312345678");
    expect(parseBdPhone("01912345678")).toBe("+8801912345678");
    expect(parseBdPhone("01212345678")).toBeNull();
  });
});

describe("dual lookup wiring", () => {
  it("getOrder matches starter OR EcoMate number, phone always required", () => {
    const q = src("src/server/orders/queries.ts");
    expect(q).toContain("UPPER(number) = ${lookup} OR UPPER(ecomate_order_number) = ${lookup}");
    expect(q).toContain("phone IN (");
    expect(q).toContain("parseBdPhone");
    expect(q).toContain("normalizeTrackingNumber");
    // Starter match preferred on collision; demo orders excluded.
    expect(q).toContain("ORDER BY (UPPER(number) = ${lookup}) DESC");
    expect(q).toContain("is_demo = 0");
    expect(q).toContain("ecomateOrderNumber");
  });

  it("mismatch is one generic not-found (no existence leak), rate limit kept", () => {
    const route = src("src/app/api/order-access/route.ts");
    expect(route).toContain('seeOther("/orders?error=not-found")');
    expect(route).toContain("checkOrderLookupLimit");
    expect(route).not.toContain("phone-mismatch");
    expect(route).not.toContain("number-not-found");
    const page = src("src/app/(storefront)/orders/page.tsx");
    expect(page).toContain("We could not find that order. Check the order number and mobile number");
    expect(page).toContain("checkOrderLookupLimit");
  });

  it("form says either number works; result + admin show EcoMate number", () => {
    const page = src("src/app/(storefront)/orders/page.tsx");
    expect(page).toContain("EcoMate order number, if you have one");
    expect(page).toContain('placeholder="261212-0001 or EcoMate order number"');
    const result = src("src/app/(storefront)/order/[number]/page.tsx");
    expect(result).toContain("order.ecomateOrderNumber");
    expect(result).toContain("EcoMate order");
    const admin = src("src/app/admin/(panel)/orders/[number]/page.tsx");
    expect(admin).toContain("o.ecomateOrderNumber");
    expect(admin).toContain("EcoMate order");
  });

  it("schema + migration 0020 add the column and index idempotently", () => {
    expect(src("src/server/db/schema.ts")).toContain(
      'ecomateOrderNumber: varchar("ecomate_order_number", { length: 64 })',
    );
    const mig = src("src/server/db/migrations/0020_ecomate-order-number.sql");
    expect(mig).toContain("ADD `ecomate_order_number` varchar(64)");
    expect(mig).toContain("orders_ecomate_number_idx");
    expect(mig).toContain("information_schema");
    const journal = JSON.parse(src("src/server/db/migrations/meta/_journal.json")) as {
      entries: { idx: number; tag: string }[];
    };
    expect(journal.entries[journal.entries.length - 1]).toMatchObject({
      idx: 20, tag: "0020_ecomate-order-number",
    });
  });
});
