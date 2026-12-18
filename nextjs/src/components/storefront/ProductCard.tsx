"use client";
import Link from "next/link";
import { useEffect, useRef, useState } from "react";
import dynamic from "next/dynamic";
import { Check, Eye, Heart, Plus, Star } from "lucide-react";
import { ProductPlaceholder } from "./ProductPlaceholder";
import type { ProductSummary } from "@/features/catalog/types";
import { sizeRangeLabel } from "@/features/catalog/size-order";
import { discountPercent, formatMoney } from "@/lib/money";
import { useCart } from "@/features/cart/CartProvider";
import { canQuickAdd } from "@/features/catalog/variant-selection";
import { useToast } from "@/components/ui/toast";
import { CARD_SIZES, srcSetFor } from "@/lib/image";
/**
 * Fashion-first product card: the image is king (mobile grids run
 * 6px uniform frame, see PRODUCT_GRID), info below is compact — title (1–2
 * lines, dynamic), price + discount, rating only when it exists;
 * brand/size-range noise is desktop-only. No labelled "Choose options"
 * / "Add to bag" bar: one small pebble "+" overlay bottom-right of
 * the image — single-variant adds instantly (icon flips to a check),
 * multi-variant opens the compact size/colour sheet. Image/title tap
 * goes to the PDP. Wishlist heart top-right: on hover-capable
 * (desktop) devices it appears only while the card is hovered (or
 * keyboard-focused); on touch/mobile it is always visible, smaller.
 * The "+" quick-add is always visible on every device.
 */
const QuickAddSheet = dynamic(
  () => import("./QuickAddSheet").then((m) => m.QuickAddSheet),
  { ssr: false },
);

function Placeholder({ name }: { name: string }) {
  return <ProductPlaceholder name={name} />;
}

export function ProductCard({ product, layout = "grid" }: { product: ProductSummary; layout?: "grid" | "list" }) {
  const { add, wishlist, toggleWishlist, currencySymbol } = useCart();
  const [sheetOpen, setSheetOpen] = useState(false);
  const [sheetMode, setSheetMode] = useState<"quick-add" | "quick-view">("quick-add");
  const [added, setAdded] = useState(false);
  const addedTimer = useRef<ReturnType<typeof setTimeout> | null>(null);
  useEffect(() => () => { if (addedTimer.current) clearTimeout(addedTimer.current); }, []);
  const sheet = sheetOpen ? (
    <QuickAddSheet product={product} mode={sheetMode} onClose={() => setSheetOpen(false)} />
  ) : null;
  const toast = useToast();
  // Single-variant quick-add adds the default variant: show ITS price, not a
  // possibly different base price (default-variant mismatch).
  const single = canQuickAdd(product.variantCount);
  const displayPrice = single && product.defaultVariantPrice
    ? product.defaultVariantPrice : product.price;
  const off = discountPercent(displayPrice, product.compareAtPrice);
  const wished = wishlist.includes(product.id);
  const sizes = sizeRangeLabel(product.sizes);
  const hasRange = !single && product.priceMin != null && product.priceMax != null
    && product.priceMax > product.priceMin;
  const meta = [product.brand, sizes ? `Sizes ${sizes}` : null].filter(Boolean).join(" · ");

  const priceBlock = (
    <p className="flex flex-wrap items-baseline gap-x-1.5 gap-y-0.5 text-[13px] tabular-nums sm:text-sm">
      {hasRange ? (
        <span className="min-w-0 break-words font-bold">
          {formatMoney(product.priceMin!, currencySymbol)} – {formatMoney(product.priceMax!, currencySymbol)}
        </span>
      ) : (
        <>
          <span className="font-bold">{formatMoney(displayPrice, currencySymbol)}</span>
          {product.compareAtPrice ? (
            <span className="text-xs text-muted-foreground line-through sm:text-[13px]">{formatMoney(product.compareAtPrice, currencySymbol)}</span>
          ) : null}
          {off ? <span className="text-xs font-semibold text-accent sm:text-[13px]">-{off}%</span> : null}
        </>
      )}
    </p>
  );
  const ratingBlock = product.rating != null && (product.ratingCount ?? 0) > 0 ? (
    <span className="inline-flex items-center gap-1 tabular-nums">
      <Star size={11} aria-hidden className="fill-accent text-accent" />
      <span className="font-medium text-foreground">{product.rating.toFixed(1)}</span>
      <span>({product.ratingCount})</span>
      <span className="sr-only">average rating from {product.ratingCount} reviews</span>
    </span>
  ) : null;
  // Brand/sizes are desktop-only; on mobile the line exists only for rating.
  const metaBlock = (meta || ratingBlock) ? (
    <p className={`mt-0.5 flex-wrap items-center gap-x-2 text-xs text-muted-foreground ${ratingBlock ? "flex" : "hidden sm:flex"}`}>
      {meta ? <span className="hidden min-w-0 truncate sm:inline">{meta}</span> : null}
      {ratingBlock}
    </p>
  ) : null;

  const quickAdd = (overlay: boolean) => {
    if (!product.inStock) return overlay ? (
      <span className="absolute left-1.5 top-1.5 rounded-sm bg-background/90 px-1.5 py-0.5 text-[11px] font-semibold text-danger backdrop-blur sm:left-2 sm:top-2">
        Out of stock
      </span>
    ) : (
      <span className="inline-flex h-9 items-center text-[13px] font-medium text-danger">Out of stock</span>
    );
    const instant = single && product.defaultVariantId;
    return (
      <button
        aria-label={instant ? `Add ${product.name} to bag` : `Quick add ${product.name}`}
        title="Quick add"
        onClick={(e) => {
          if (!instant) { setSheetMode("quick-add"); setSheetOpen(true); return; }
          add({
            variantId: product.defaultVariantId!, productId: product.id, slug: product.slug,
            name: product.name, sku: product.defaultVariantSku ?? product.sku,
            size: product.defaultVariantSize ?? null, colour: product.defaultVariantColour ?? null,
            price: product.defaultVariantPrice ?? product.price, image: product.image, qty: 1,
          }, e.currentTarget);
          setAdded(true);
          if (addedTimer.current) clearTimeout(addedTimer.current);
          addedTimer.current = setTimeout(() => setAdded(false), 1600);
        }}
        className={`group/add ${overlay ? "absolute bottom-0.5 right-0.5 sm:bottom-1 sm:right-1" : "shrink-0"} grid h-10 w-10 place-items-center rounded-full focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring`}>
        {/* Boss-approved shape (preview cart-button-preview): small smooth
            bent rounded square, lean baked into the SVG transform
            (skew + tilt, no CSS rotation/wobble), ~30px visual inside
            the preserved 40px tap target, plus ~10px. */}
        <span aria-hidden className={`relative grid h-[29px] w-[30px] place-items-center transition-transform duration-(--motion-fast) group-hover/add:scale-105 group-active/add:scale-95 motion-reduce:transform-none ${
          added ? "text-brand-foreground" : "text-neutral-800 group-hover/add:text-brand-foreground"
        }`}>
          <svg viewBox="0 0 30 29" className="absolute inset-0 h-full w-full drop-shadow-[0_2px_6px_rgb(0_0_0/0.16)]" aria-hidden>
            <rect
              x="1.25" y="0.75" width="27.5" height="27.5" rx="9.2"
              transform="translate(15 14.5) rotate(-5) skewX(-11) translate(-15 -14.5)"
              strokeWidth="1"
              className={`stroke-black/10 transition-[fill] duration-(--motion-fast) dark:stroke-white/15 ${
                added ? "fill-brand" : "fill-[#fff7ea] group-hover/add:fill-brand"
              }`}
            />
          </svg>
          <span className="relative">
            {added
              ? <Check size={10} strokeWidth={2} aria-hidden />
              : <Plus size={10} strokeWidth={1.8} aria-hidden />}
          </span>
        </span>
        <span role="status" className="sr-only">{added ? "Added to bag" : ""}</span>
      </button>
    );
  };
  const wishButton = (overlay: boolean) => (
    <button aria-label={wished ? `Remove ${product.name} from wishlist` : `Save ${product.name} to wishlist`}
      aria-pressed={wished}
      onClick={() => { toggleWishlist(product.id); toast(wished ? "Removed from wishlist" : "Saved to wishlist", "info"); }}
      className={overlay
        // Desktop (hover-capable): heart hidden until the card is hovered
        // or the button is keyboard-focused; invisible = not clickable.
        // Touch/mobile: always visible. Tap target stays 40px everywhere.
        ? "absolute right-0.5 top-0.5 grid h-10 w-10 place-items-center rounded-full text-[#262626] transition-[opacity,transform] duration-(--motion-fast) hover:scale-110 focus-visible:outline-2 focus-visible:outline-ring focus-visible:opacity-100 focus-visible:pointer-events-auto sm:right-1 sm:top-1 [@media(hover:hover)]:opacity-0 [@media(hover:hover)]:pointer-events-none group-hover:opacity-100 group-hover:pointer-events-auto"
        : "grid h-10 w-10 shrink-0 place-items-center rounded-full hover:bg-surface focus-visible:outline-2 focus-visible:outline-ring "}>
      {overlay ? <span aria-hidden className="absolute left-1/2 top-1/2 -ml-3 -mt-3 h-6 w-6 -rotate-[5deg] -skew-x-[11deg] rounded-[8px] border border-black/10 bg-[#fff7ea] shadow-[0_1px_3px_rgb(0_0_0/0.16)] dark:border-white/15 sm:-ml-[14px] sm:-mt-[14px] sm:h-7 sm:w-7 sm:rounded-[9px]" /> : null}
      <Heart size={16} strokeWidth={1.6} className={`relative ${overlay ? "h-3.5 w-3.5 sm:h-4 sm:w-4" : ""} ${wished ? "fill-accent text-accent" : ""}`} />
    </button>
  );

  // Quick view eye below the heart — desktop hover only, same as the
  // WP/Shopify themes (mobile keeps heart + plus only).
  const eyeButton = (
    <button aria-label={`Quick view ${product.name}`} title="Quick view"
      onClick={() => { setSheetMode("quick-view"); setSheetOpen(true); }}
      className="absolute right-0.5 top-10 hidden h-10 w-10 place-items-center rounded-full text-[#262626] transition-[opacity,transform] duration-(--motion-fast) hover:scale-110 focus-visible:outline-2 focus-visible:outline-ring focus-visible:opacity-100 focus-visible:pointer-events-auto sm:right-1 [@media(hover:hover)]:grid [@media(hover:hover)]:opacity-0 [@media(hover:hover)]:pointer-events-none group-hover:opacity-100 group-hover:pointer-events-auto">
      <span aria-hidden className="absolute left-1/2 top-1/2 -ml-3 -mt-3 h-6 w-6 -rotate-[5deg] -skew-x-[11deg] rounded-[8px] border border-black/10 bg-[#fff7ea] shadow-[0_1px_3px_rgb(0_0_0/0.16)] dark:border-white/15 sm:-ml-[14px] sm:-mt-[14px] sm:h-7 sm:w-7 sm:rounded-[9px]" />
      <Eye size={16} strokeWidth={1.6} className="relative h-3.5 w-3.5 sm:h-4 sm:w-4" />
    </button>
  );

  if (layout === "list") {
    return (<>
      <article className="flex min-w-0 gap-3 border-b border-border py-3 sm:gap-4 sm:py-4">
        <Link href={`/product/${product.slug}`} aria-label={product.name} className="product-image relative w-28 shrink-0 overflow-hidden rounded-sm bg-surface sm:w-32 sm:rounded-md">
          {product.image
            ? <img src={product.image} srcSet={srcSetFor(product.image, [320, 480, 640])} sizes="(max-width: 640px) 112px, 128px" alt={product.name} loading="lazy" decoding="async" className="absolute inset-0 h-full w-full object-cover" />
            : <Placeholder name={product.name} />}
        </Link>
        <div className="min-w-0 flex-1">
          <Link href={`/product/${product.slug}`} className="block text-sm font-medium leading-snug hover:text-brand hover:underline">
            <span className="line-clamp-2 break-words">{product.name}</span>
          </Link>
          {metaBlock}
          <div className="mt-1">{priceBlock}</div>
          <div className="mt-2 flex items-center gap-2">
            {quickAdd(false)}
            {wishButton(false)}
          </div>
        </div>
      </article>{sheet}</>
    );
  }
  return (<>
    <article className="group flex h-full min-w-0 flex-col">
      <div className="product-image relative overflow-hidden rounded-[2px] bg-surface sm:rounded-md">
        <Link href={`/product/${product.slug}`} aria-label={product.name} className="absolute inset-0">
          {product.image
            ? <img src={product.image} srcSet={srcSetFor(product.image)} sizes={CARD_SIZES} alt={product.name} loading="lazy" decoding="async" className={`h-full w-full object-cover transition-transform duration-(--motion-slow) ease-out group-hover:scale-105 motion-reduce:transform-none ${product.inStock ? "" : "opacity-75 saturate-50"}`} />
            : <Placeholder name={product.name} />}
        </Link>
        {wishButton(true)}
        {eyeButton}
        {quickAdd(true)}
      </div>
      {/* Small mobile inset so text aligns inside the image edge. */}
      <div className="flex flex-1 flex-col px-1 pt-1.5 sm:px-0 sm:pt-2">
        <Link href={`/product/${product.slug}`} className="block text-[13px] font-medium leading-[1.3] hover:text-brand hover:underline sm:text-sm sm:leading-snug">
          <span className="line-clamp-2 break-words">{product.name}</span>
        </Link>
        {metaBlock}
        <div className="mt-auto pt-1">{priceBlock}</div>
      </div>
    </article>{sheet}</>
  );
}
