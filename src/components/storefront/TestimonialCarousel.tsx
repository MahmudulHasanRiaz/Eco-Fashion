"use client";
import { useEffect, useRef, useState } from "react";
import { ChevronLeft, ChevronRight } from "lucide-react";
import { cardCls } from "./recipes";

export interface Testimonial { id: string; title: string; body: string | null }

function Card({ t, className = "" }: { t: Testimonial; className?: string }) {
  return (
    <figure className={`${cardCls} flex h-full flex-col lg:p-5 ${className}`}>
      <p className="text-sm text-accent">
        <span aria-hidden>★★★★★</span>
        <span className="sr-only">Rated 5 out of 5 stars</span>
      </p>
      <blockquote className="mt-2 text-sm leading-relaxed lg:text-[15px]">{t.body}</blockquote>
      <figcaption className="mt-auto pt-3 text-sm font-semibold">{t.title}</figcaption>
    </figure>
  );
}

/**
 * Customer reviews: up to 3 stay a calm static grid; more than 3 become
 * a smooth scroll-snap carousel showing every review — swipe on touch,
 * subtle arrows + dots on desktop, gentle autoplay that pauses on
 * hover/focus/touch and respects reduced motion.
 */
export function TestimonialCarousel({ items }: { items: Testimonial[] }) {
  const trackRef = useRef<HTMLDivElement>(null);
  const [paused, setPaused] = useState(false);
  const [page, setPage] = useState(0);
  const carousel = items.length > 3;

  function pageCount() {
    const el = trackRef.current;
    if (!el || el.clientWidth === 0) return 1;
    return Math.max(1, Math.round(el.scrollWidth / el.clientWidth));
  }
  function goTo(next: number) {
    const el = trackRef.current;
    if (!el) return;
    const pages = pageCount();
    const target = ((next % pages) + pages) % pages;
    el.scrollTo({ left: target * el.clientWidth, behavior: "smooth" });
    setPage(target);
  }

  useEffect(() => {
    if (!carousel || paused) return;
    if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    const t = setInterval(() => {
      const el = trackRef.current;
      if (!el) return;
      const pages = Math.max(1, Math.round(el.scrollWidth / Math.max(1, el.clientWidth)));
      const current = Math.round(el.scrollLeft / Math.max(1, el.clientWidth));
      const next = (current + 1) % pages;
      el.scrollTo({ left: next * el.clientWidth, behavior: "smooth" });
      setPage(next);
    }, 5000);
    return () => clearInterval(t);
  }, [carousel, paused]);

  if (!carousel) {
    return (
      <div className="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:gap-4">
        {items.map((t) => <Card key={t.id} t={t} />)}
      </div>
    );
  }

  const pages = Math.ceil(items.length / 3);
  return (
    <div className="relative mt-3"
      onMouseEnter={() => setPaused(true)} onMouseLeave={() => setPaused(false)}
      onFocus={() => setPaused(true)} onBlur={() => setPaused(false)}
      onTouchStart={() => setPaused(true)} onTouchEnd={() => setPaused(false)}>
      <div ref={trackRef} role="region" aria-label="Customer reviews" tabIndex={0}
        onScroll={(e) => {
          const el = e.currentTarget;
          setPage(Math.round(el.scrollLeft / Math.max(1, el.clientWidth)));
        }}
        className="flex snap-x snap-mandatory [touch-action:pan-x_pan-y] gap-3 overflow-x-auto scroll-smooth overscroll-x-contain pb-1 [scrollbar-width:none] focus-visible:outline-2 focus-visible:outline-ring xl:gap-4 [&::-webkit-scrollbar]:hidden">
        {items.map((t) => (
          <div key={t.id} className="w-[85%] shrink-0 snap-start sm:w-[calc(50%-0.375rem)] lg:w-[calc(33.333%-0.667rem)] xl:w-[calc(33.333%-1rem)]">
            <Card t={t} />
          </div>
        ))}
      </div>
      <div className="mt-2 flex items-center justify-center gap-1">
        <button type="button" aria-label="Previous reviews" onClick={() => goTo(page - 1)}
          className="hidden h-10 w-10 place-items-center rounded-md text-muted-foreground hover:bg-surface hover:text-foreground focus-visible:outline-2 focus-visible:outline-ring md:grid">
          <ChevronLeft size={17} aria-hidden />
        </button>
        {Array.from({ length: pages }).map((_, i) => (
          <button key={i} type="button" aria-label={`Reviews page ${i + 1}`}
            aria-current={i === page ? "true" : undefined} onClick={() => goTo(i)}
            className="grid min-h-10 min-w-6 place-items-center rounded-md focus-visible:outline-2 focus-visible:outline-ring">
            <span aria-hidden className={`h-1.5 rounded-full transition-all duration-(--motion-base) ${i === page ? "w-5 bg-foreground" : "w-1.5 bg-border-strong"}`} />
          </button>
        ))}
        <button type="button" aria-label="Next reviews" onClick={() => goTo(page + 1)}
          className="hidden h-10 w-10 place-items-center rounded-md text-muted-foreground hover:bg-surface hover:text-foreground focus-visible:outline-2 focus-visible:outline-ring md:grid">
          <ChevronRight size={17} aria-hidden />
        </button>
      </div>
    </div>
  );
}
