"use client";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { useCallback, useEffect, useRef, useState, useTransition } from "react";
import { buttonClasses } from "@/components/ui/classes";
import { Skeleton } from "@/components/ui/skeleton";
import {
  AUTO_LOAD_PAGES, nextAutoBudget, parseStoredAutoBudget, shouldAutoLoad,
  skeletonCount,
} from "@/features/shop/filter-params";

/**
 * Hybrid archive pagination (best-for-platform): the next
 * AUTO_LOAD_PAGES pages load automatically as the shopper nears the end
 * of the grid, then a Load more button gates further pages so the
 * footer stays reachable; each manual click re-arms the auto budget.
 *
 * State lives in the URL, not the client: every load is a
 * router.replace to the cumulative ?page=N archive (scroll kept), so
 * the address bar always describes everything on screen, sharing/
 * refreshing restores the same list, and Back from a product returns
 * to ?page=N with all pages rendered and scroll restored by Next.
 * Replace (not push) keeps auto-loaded pages out of history — Back
 * leaves the archive instead of stepping through each auto page.
 * The remaining auto budget is kept in sessionStorage per filter set
 * so returning from a product restores the gate exactly as left,
 * instead of auto-loading two more pages unasked.
 * No-JS / crawler fallback: the button is a real link to ?page=N+1.
 */
export function ArchivePagination({
  total, showing, hasMore, nextHref, pagesLoaded, view, storageKey,
}: {
  total: number; showing: number; hasMore: boolean;
  nextHref: string | null; pagesLoaded: number;
  view: "grid" | "list"; storageKey: string;
}) {
  const router = useRouter();
  const [pending, startTransition] = useTransition();
  // Budget/saveData never render, so reading them in the initializer
  // (browser-only) cannot cause a hydration mismatch — and the
  // restored gate is correct before the sentinel can fire.
  const [budget, setBudget] = useState(() => {
    if (typeof window === "undefined") return AUTO_LOAD_PAGES;
    try {
      return parseStoredAutoBudget(
        sessionStorage.getItem(`archive-pagination:${storageKey}`), pagesLoaded);
    } catch { return AUTO_LOAD_PAGES; }
  });
  const [saveData] = useState(() => typeof navigator !== "undefined"
    && Boolean((navigator as { connection?: { saveData?: boolean } })
      .connection?.saveData));
  const sentinelRef = useRef<HTMLDivElement>(null);
  // Lock against the observer firing twice for the same next page
  // before React commits the pending state.
  const lockedHref = useRef<string | null>(null);

  useEffect(() => {
    try {
      sessionStorage.setItem(
        `archive-pagination:${storageKey}`,
        JSON.stringify({ pagesLoaded, budget }));
    } catch { /* ignore */ }
  }, [storageKey, pagesLoaded, budget]);

  const load = useCallback((trigger: "auto" | "manual") => {
    if (!nextHref || lockedHref.current === nextHref) return;
    lockedHref.current = nextHref;
    setBudget((b) => nextAutoBudget(b, trigger));
    startTransition(() => {
      router.replace(nextHref, { scroll: false });
    });
  }, [nextHref, router]);

  // Warm the next cumulative page so the auto load lands instantly.
  useEffect(() => {
    if (hasMore && nextHref && budget > 0 && !saveData) {
      router.prefetch(nextHref);
    }
  }, [hasMore, nextHref, budget, saveData, router]);

  useEffect(() => {
    const el = sentinelRef.current;
    if (!el || typeof IntersectionObserver === "undefined") return;
    if (!shouldAutoLoad({ hasMore, budget, pending, saveData })) return;
    const io = new IntersectionObserver((entries) => {
      if (entries.some((e) => e.isIntersecting)) load("auto");
    }, { rootMargin: "800px 0px" });
    io.observe(el);
    return () => io.disconnect();
  }, [hasMore, budget, pending, saveData, load]);

  const skeletons = pending ? skeletonCount(total, showing) : 0;
  return (
    <>
      {skeletons > 0 && (
        <div role="status" aria-label="Loading more products"
          className={view === "grid"
            ? "-mx-2.5 mt-3 grid min-w-0 grid-cols-2 gap-x-1.5 gap-y-3 sm:mx-0 sm:mt-7 sm:grid-cols-3 sm:gap-x-4 sm:gap-y-7 xl:grid-cols-4 2xl:grid-cols-5"
            : "mt-3 grid max-w-3xl gap-3"}>
          {Array.from({ length: skeletons }).map((_, i) => view === "grid" ? (
            <div key={i} className="min-w-0">
              <Skeleton className="product-image w-full rounded-[2px] sm:rounded-md" />
              <div className="px-1 pt-1.5 sm:px-0 sm:pt-2">
                <Skeleton className="h-8 w-full" />
                <Skeleton className="mt-1 h-4 w-1/3" />
              </div>
            </div>
          ) : (
            <div key={i} className="flex gap-3">
              <Skeleton className="product-image w-24 shrink-0 rounded-md sm:w-32" />
              <div className="min-w-0 flex-1">
                <Skeleton className="h-5 w-2/3" />
                <Skeleton className="mt-1.5 h-4 w-1/3" />
                <Skeleton className="mt-1.5 h-5 w-1/4" />
              </div>
            </div>
          ))}
        </div>
      )}
      <div ref={sentinelRef} aria-hidden className="h-px" />
      <div className="mt-8 flex flex-col items-center gap-2">
        <p className="text-sm tabular-nums text-muted-foreground" role="status" aria-live="polite">
          Showing {showing} of {total} {total === 1 ? "product" : "products"}
          {!hasMore && pagesLoaded > 1 ? " — you've seen them all" : ""}
        </p>
        {hasMore && nextHref && (
          <Link href={nextHref} scroll={false}
            aria-disabled={pending || undefined}
            onClick={(e) => {
              if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
              e.preventDefault();
              if (!pending) load("manual");
            }}
            className={buttonClasses("outline",
              `w-full max-w-sm rounded-md ${pending ? "pointer-events-none opacity-70" : ""}`)}>
            {pending ? "Loading…" : "Load more products"}
          </Link>
        )}
      </div>
    </>
  );
}
