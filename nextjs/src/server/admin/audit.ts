import { headers } from "next/headers";
import { getDb } from "@/server/db";
import { adminAuditLog } from "@/server/db/schema";
import { deriveClientIp } from "@/server/rate-limit";
import { scrubSecretText } from "@/bridge/crypto";
import { logEvent } from "@/server/http";

/**
 * Admin audit log (audit M7): sensitive actions record actor/action/target.
 * Best-effort — an audit write failure must never break the action itself,
 * but it is logged loudly. Detail is scrubbed + truncated; secret values
 * must never be passed in.
 */
export interface AuditActor { id: string; email?: string | null; role?: string | null }
export async function auditLog(
  actor: AuditActor, action: string, target?: string, detail?: string,
): Promise<void> {
  try {
    const h = await headers().catch(() => null);
    const ip = h ? deriveClientIp(h) : null;
    await getDb().insert(adminAuditLog).values({
      actorId: actor.id.slice(0, 36), actorEmail: actor.email?.slice(0, 255) ?? null,
      actorRole: actor.role?.slice(0, 32) ?? null, action: action.slice(0, 64),
      target: target?.slice(0, 255) ?? null,
      detail: detail ? scrubSecretText(detail).slice(0, 500) : null,
      ipAddress: ip?.slice(0, 64) ?? null, createdAt: new Date(),
    });
  } catch (e) {
    logEvent("error", "audit.write_failed", {
      action, message: e instanceof Error ? e.message.slice(0, 200) : "unknown",
    });
  }
}
