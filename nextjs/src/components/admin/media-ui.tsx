"use client";
import { useRef, useState } from "react";
import { Check, Copy, ImagePlus, Loader2, Upload, X } from "lucide-react";
import { useFormStatus } from "react-dom";
import { uploadMedia } from "@/server/media/actions";
import { btnCls, btnCompactCls } from "./ui";

export function CopyUrlButton({ url }: { url: string }) {
  const [copied, setCopied] = useState(false);
  return (
    <button type="button" className={btnCompactCls("outline")}
      onClick={async () => {
        try { await navigator.clipboard.writeText(url); setCopied(true); setTimeout(() => setCopied(false), 1600); }
        catch { /* clipboard unavailable — URL is visible on the card */ }
      }}>
      {copied ? <Check size={16} aria-hidden /> : <Copy size={16} aria-hidden />}
      {copied ? "Copied" : "Copy URL"}
    </button>
  );
}

function UploadButton({ count }: { count: number }) {
  const { pending } = useFormStatus();
  return (
    <button type="submit" className={`${btnCls} w-full sm:w-auto`} disabled={count === 0 || pending}>
      {pending ? <Loader2 size={16} className="animate-spin" aria-hidden /> : <Upload size={16} aria-hidden />}
      {pending ? "Uploading…" : `Upload${count ? ` ${count} image${count === 1 ? "" : "s"}` : ""}`}
    </button>
  );
}

const MAX_BYTES = 5 * 1024 * 1024;

/** Multi-upload with previews; submits to the uploadMedia server action. */
export function MediaUploader() {
  const [previews, setPreviews] = useState<string[]>([]);
  const [count, setCount] = useState(0);
  const [error, setError] = useState("");
  const ref = useRef<HTMLInputElement>(null);
  const clear = () => {
    previews.forEach((u) => URL.revokeObjectURL(u));
    setPreviews([]); setCount(0); setError("");
    if (ref.current) ref.current.value = "";
  };
  return (
    <form action={uploadMedia} encType="multipart/form-data" className="grid gap-3">
      <label className="grid cursor-pointer place-items-center gap-1.5 rounded-lg border border-dashed border-border-strong bg-background px-4 py-6 text-center transition hover:border-ring focus-within:ring-2 focus-within:ring-ring/40">
        <ImagePlus size={22} aria-hidden className="text-muted-foreground" />
        <span className="text-sm font-semibold">Tap to choose images</span>
        <span className="text-xs text-muted-foreground">JPG, PNG, WebP, GIF or AVIF · max 5 MB each · up to 10 at once</span>
        <input ref={ref} name="files" type="file" multiple
          accept="image/jpeg,image/png,image/webp,image/gif,image/avif"
          className="sr-only" aria-label="Images to upload"
          onChange={(e) => {
            previews.forEach((u) => URL.revokeObjectURL(u));
            const all = [...(e.target.files ?? [])];
            const files = all.slice(0, 10);
            const tooBig = files.find((f) => f.size > MAX_BYTES);
            setError(tooBig ? `${tooBig.name} is over 5 MB. Resize it and try again.`
              : all.length > 10 ? "Only the first 10 images will upload." : "");
            setCount(tooBig ? 0 : files.length);
            setPreviews(files.map((f) => URL.createObjectURL(f)));
          }} />
      </label>
      {previews.length > 0 && (
        <ul className="grid grid-cols-4 gap-2 sm:grid-cols-6 lg:grid-cols-10">
          {previews.map((src, i) => (
            <li key={i}><img src={src} alt="" className="aspect-square w-full rounded-md border border-border object-cover" /></li>
          ))}
        </ul>
      )}
      {error && <p role="alert" className="text-sm font-medium text-danger">{error}</p>}
      <div className="flex flex-col gap-2 sm:flex-row sm:items-center">
        <UploadButton count={count} />
        {count > 0 && (
          <button type="button" onClick={clear} className={btnCompactCls("outline")}>
            <X size={16} aria-hidden />Clear
          </button>
        )}
      </div>
    </form>
  );
}
