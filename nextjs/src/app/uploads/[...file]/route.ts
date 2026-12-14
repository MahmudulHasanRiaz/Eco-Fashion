import { readFile } from "node:fs/promises";
import path from "node:path";
import { localUploadsDir } from "@/server/storage";

// Serves local uploads from localUploadsDir() so runtime-written files work
// even when they live outside public/ (UPLOADS_DIR on shared hosting) and
// never depend on the static public folder being refreshed after upload.
const TYPES: Record<string, string> = {
  jpg: "image/jpeg", png: "image/png", webp: "image/webp",
  gif: "image/gif", avif: "image/avif",
};
export async function GET(_req: Request, { params }: { params: Promise<{ file: string[] }> }) {
  const { file } = await params;
  const name = file.length === 1 ? file[0]! : "";
  // Stored names are <uuid>.<ext>; anything else is not ours to serve.
  if (!/^[A-Za-z0-9][A-Za-z0-9._-]*\.(jpg|png|webp|gif|avif)$/.test(name) || name.includes(".."))
    return new Response("Not found", { status: 404 });
  try {
    const buf = await readFile(path.join(localUploadsDir(), name));
    return new Response(new Uint8Array(buf), {
      headers: {
        "Content-Type": TYPES[name.split(".").pop()!] ?? "application/octet-stream",
        "Cache-Control": "public, max-age=2592000, immutable",
        "Content-Security-Policy": "sandbox",
        "X-Content-Type-Options": "nosniff",
      },
    });
  } catch {
    return new Response("Not found", { status: 404 });
  }
}
