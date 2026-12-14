import { and, count, desc, eq, gte, like, lte, or } from "drizzle-orm";
import { formatDhakaTime } from "@/lib/date";
import { auditLabel, groupAuditRows, type AuditTone } from "@/lib/audit-labels";
import { getDb } from "@/server/db";
import { adminAuditLog } from "@/server/db/schema";
import { requireStaffPage } from "@/server/auth/session";
import { ADMIN_PER_PAGE, clampPage, parsePage } from "@/lib/admin-list";
import { AdminEmptyState, Card, Field, PageHeader, SubmitButton, filterFieldCls, filterSearchCls, inputCls, selectCls } from "@/components/admin/ui";
import { ClearFilters, FilterDrawer, Pagination, ResultsSummary } from "@/components/admin/list-ui";
import { escapeLikePattern } from "@/lib/validate";
const TONE_DOT: Record<AuditTone, string> = {
  create: "bg-emerald-500", update: "bg-sky-500", delete: "bg-rose-500",
  security: "bg-amber-500", neutral: "bg-zinc-400",
};
export const dynamic = "force-dynamic";
export const metadata = { title: "Audit log" };
/** Owner-only admin audit log (audit M7): who changed gateways, coupons,
 *  payment verdicts, staff, settings and bridge secrets. */
export default async function AuditPage({ searchParams }: {
  searchParams: Promise<{ page?: string; q?: string; action?: string; actor?: string; from?: string; to?: string }>;
}) {
  await requireStaffPage("owner");
  const sp = await searchParams;
  const db = getDb();
  let rows: (typeof adminAuditLog.$inferSelect)[] = [];
  let total = 0;
  let unavailable = false;
  const q = sp.q ?? "", action = sp.action ?? "", actor = sp.actor ?? "";
  const from = sp.from ? new Date(`${sp.from}T00:00:00+06:00`) : null;
  const to = sp.to ? new Date(`${sp.to}T23:59:59+06:00`) : null;
  const conds = [
    q ? or(like(adminAuditLog.action, `%${escapeLikePattern(q)}%`), like(adminAuditLog.target, `%${escapeLikePattern(q)}%`),
      like(adminAuditLog.detail, `%${escapeLikePattern(q)}%`), like(adminAuditLog.actorEmail, `%${escapeLikePattern(q)}%`)) : undefined,
    action ? eq(adminAuditLog.action, action) : undefined,
    actor ? like(adminAuditLog.actorEmail, `%${escapeLikePattern(actor)}%`) : undefined,
    from && !Number.isNaN(from.getTime()) ? gte(adminAuditLog.createdAt, from) : undefined,
    to && !Number.isNaN(to.getTime()) ? lte(adminAuditLog.createdAt, to) : undefined,
  ].filter(Boolean);
  const where = conds.length ? and(...conds) : undefined;
  let actions: string[] = [];
  try {
    const [totalRows, actionRows] = await Promise.all([
      db.select({ c: count() }).from(adminAuditLog).where(where),
      db.selectDistinct({ action: adminAuditLog.action }).from(adminAuditLog).limit(100),
    ]);
    actions = actionRows.map((r) => r.action).sort();
    total = totalRows[0]?.c ?? 0;
    const page = clampPage(parsePage(sp.page), total);
    rows = await db.select().from(adminAuditLog).where(where)
      .orderBy(desc(adminAuditLog.id)).limit(ADMIN_PER_PAGE).offset((page - 1) * ADMIN_PER_PAGE);
  } catch {
    unavailable = true;
  }
  const page = clampPage(parsePage(sp.page), total);
  if (unavailable) {
    return (
      <div>
        <PageHeader title="Audit log" />
        <AdminEmptyState title="Audit log unavailable"
          body="The audit table is created by the latest database migration — reload after the update finishes migrating." />
      </div>
    );
  }
  return (
    <div>
      <PageHeader title="Audit log" />
      <p className="mb-3 text-sm text-muted-foreground">
        Admin actions — products, media, categories, orders, payments, coupons,
        staff, settings and bridge changes. Kept for 12 months.
      </p>
      <FilterDrawer active={Boolean(q || action || actor || sp.from || sp.to)}>
        <Field label="Search" className={filterSearchCls}>
          <input name="q" defaultValue={q} placeholder="Action, entity, detail or user" className={inputCls} />
        </Field>
        <Field label="Action" className={filterFieldCls}>
          <select name="action" defaultValue={action} className={selectCls}>
            <option value="">All actions</option>
            {[...new Set(actions.map((a) => auditLabel(a).group))].sort().map((g) => (
              <optgroup key={g} label={g}>
                {actions.filter((a) => auditLabel(a).group === g)
                  .map((a) => <option key={a} value={a}>{auditLabel(a).label}</option>)}
              </optgroup>
            ))}
          </select>
        </Field>
        <Field label="User" className={filterFieldCls}>
          <input name="actor" defaultValue={actor} placeholder="Email contains" className={inputCls} />
        </Field>
        <Field label="From" className={filterFieldCls}><input type="date" name="from" defaultValue={sp.from ?? ""} className={`${inputCls} min-w-0`} /></Field>
        <Field label="To" className={filterFieldCls}><input type="date" name="to" defaultValue={sp.to ?? ""} className={`${inputCls} min-w-0`} /></Field>
        <SubmitButton admin variant="outline">Filter</SubmitButton>
      </FilterDrawer>
      <div className="mb-2 flex items-center justify-between gap-2">
        <ResultsSummary page={page} total={total} noun="entries" />
        <ClearFilters href="/admin/audit" active={Boolean(q || action || actor || sp.from || sp.to)} />
      </div>
      {rows.length === 0 ? (
        (q || action || actor || sp.from || sp.to) ? (
          <AdminEmptyState title="No audit entries match" body="Try a different search, or clear the filters to see every entry."
            actionHref="/admin/audit" actionLabel="Clear filters" />
        ) : (
          <AdminEmptyState title="No audit entries yet"
            body="Admin actions — products, media, categories, orders, payments, settings and staff changes — will be recorded here as they happen." />
        )
      ) : (
        <div className="space-y-4">
          {groupAuditRows(rows).map((group) => (
            <section key={group.key} aria-label={group.heading}>
              <h2 className="mb-1.5 flex items-baseline gap-2 text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                {group.heading}
                <span className="font-normal normal-case">{group.rows.length} {group.rows.length === 1 ? "entry" : "entries"}</span>
              </h2>
              <Card>
                <ul className="divide-y divide-border text-sm">
                  {group.rows.map((r) => {
                    const { label, group: area, tone } = auditLabel(r.action);
                    return (
                      <li key={r.id} className="flex items-baseline gap-2 py-1.5">
                        <span aria-hidden className={`h-2 w-2 shrink-0 translate-y-px rounded-full ${TONE_DOT[tone]}`} />
                        <span className="min-w-0 flex-1">
                          <span className="font-medium">{label}</span>
                          {r.target && <span className="text-muted-foreground"> · {r.target}</span>}
                          {r.detail && <span className="block truncate text-xs text-muted-foreground" title={r.detail}>{r.detail}</span>}
                          <span className="block truncate text-xs text-muted-foreground">
                            {area} · {r.actorEmail ?? "unknown"}{r.actorRole ? ` (${r.actorRole})` : ""}{r.ipAddress ? ` · ${r.ipAddress}` : ""}
                          </span>
                        </span>
                        <time className="shrink-0 text-xs text-muted-foreground tabular-nums">
                          {formatDhakaTime(r.createdAt)}
                        </time>
                      </li>
                    );
                  })}
                </ul>
              </Card>
            </section>
          ))}
        </div>
      )}
      <Pagination basePath="/admin/audit" params={{ q, action, actor, from: sp.from ?? "", to: sp.to ?? "" }} page={page} total={total} label="Audit pages" />
    </div>
  );
}
