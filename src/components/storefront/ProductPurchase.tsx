"use client";
import { useEffect, useMemo, useRef, useState } from "react";
import { acquireScrollLock } from "@/lib/scroll-lock";
import Link from "next/link";
import { useRouter } from "next/navigation";
import {
  Banknote,
  Check,
  Heart,
  RotateCcw,
  Share2,
  ShoppingBag,
  Truck,
  X,
  ChevronLeft,
  ChevronRight,
  Zap,
  ZoomIn,
} from "lucide-react";
import type { ProductDetail } from "@/server/catalog/queries";
import { formatMoney, discountPercent } from "@/lib/money";
import { useCart } from "@/features/cart/CartProvider";
import {
  findVariant,
  maxBuyQty,
  optionState,
  variantInStock,
} from "@/features/catalog/variant-selection";
import { formatEta, type ShippingConfig } from "@/commerce/shipping";
import { deliverySummaryLines, initialVariantChoice, priceRange } from "@/features/checkout/ux";
import {
  colourImage,
  orderVariantImages,
  variantGalleryImages,
} from "@/features/catalog/variant-images";
import { ColourChip } from "./ColourChip";
import { ProductPlaceholder } from "./ProductPlaceholder";
import { buttonClasses } from "@/components/ui/classes";
import { RichText } from "./RichText";
import { qtyBtnCls, qtyCountCls } from "./recipes";
import { sortSizes, sortVariantsBySize } from "./size-order";
import { track } from "./track";
import { PDP_SIZES, THUMB_SIZES, srcSetFor } from "@/lib/image";
import { useSiteContent } from "./SiteContentProvider";

export interface PurchaseInfo {
  codEnabled: boolean;
  freeDeliveryMin: number;
  /** Full shipping settings so delivery charge shows before checkout. */
  shipping?: ShippingConfig;
  rating?: number;
  reviewCount?: number;
  sizeChart?: React.ReactNode;
}

export function ProductPurchase({ product, info }: { product: ProductDetail; info: PurchaseInfo }) {
  const { add, wishlist, toggleWishlist, currencySymbol } = useCart();
  const content = useSiteContent();
  const router = useRouter();
  // Canonical size order (S, M, L, XL…), not SQL alphabetical (L, M, S, XL).
  // Size and colour are NOT preselected when there is a real choice
  // (wrong-size / wrong-colour COD orders); a single size / single colour
  // (or none) resolves immediately.
  const sortedVariants = useMemo(() => sortVariantsBySize(product.variants), [product]);
  const sizes = useMemo(
    () => sortSizes([...new Set(product.variants.map((v) => v.size).filter(Boolean))] as string[]),
    [product],
  );
  const colours = useMemo(
    () => [...new Set(sortedVariants.map((v) => v.colour).filter(Boolean))] as string[],
    [sortedVariants],
  );
  const initial = useMemo(() => initialVariantChoice(sortedVariants), [sortedVariants]);
  const colourRequired = colours.length > 1;
  const [size, setSize] = useState<string | null>(initial.size);
  // initialVariantChoice preselects the first colour; override so a real
  // colour choice starts unselected, exactly like size. A single colour
  // (initial.colour) still auto-resolves.
  const [colour, setColour] = useState<string | null>(colourRequired ? null : initial.colour);
  const [sizePrompt, setSizePrompt] = useState(false);
  const [colourPrompt, setColourPrompt] = useState(false);
  const sizeGroupRef = useRef<HTMLDivElement>(null);
  const colourGroupRef = useRef<HTMLDivElement>(null);
  const [qty, setQty] = useState(1);
  const [img, setImg] = useState(0);
  const [zoomOpen, setZoomOpen] = useState(false);
  const [zoomed, setZoomed] = useState(false);
  const [ctaVisible, setCtaVisible] = useState(true);
  const [nearEnd, setNearEnd] = useState(false);
  const galleryRef = useRef<HTMLDivElement>(null);
  const ctaRef = useRef<HTMLDivElement>(null);
  // Exact combination only — never fall back to a different variant.
  const variant = findVariant(product.variants, size, colour);
  const pendingSize = initial.sizeRequired && !size;
  const pendingColour = colourRequired && !colour;
  const pendingChoice = pendingSize || pendingColour;
  const pendingLabel =
    pendingSize && pendingColour ? "size and colour" : pendingSize ? "size" : "colour";
  const comboMissing = product.variants.length > 0 && !variant && !pendingChoice;
  const inStock = variant ? variantInStock(variant) : false;
  const anyInStock = product.variants.some(variantInStock);
  const range = useMemo(() => priceRange(sortedVariants), [sortedVariants]);
  const maxQty = variant ? maxBuyQty(variant) : 1;
  // Compare/discount shows before a variant is chosen too, but only
  // when every variant shares the same compare-at price (otherwise a
  // single struck price would misrepresent the range).
  const uniformCompare = (() => {
    const values = [...new Set(sortedVariants.map((v) => v.compareAtPrice ?? 0))];
    return values.length === 1 && values[0]! > 0 ? values[0]! : null;
  })();
  const compareAt = variant?.compareAtPrice ?? uniformCompare;
  const off = discountPercent(variant?.price ?? range?.min ?? product.price, compareAt);
  const wished = wishlist.includes(product.id);
  const lowStock = inStock && variant && variant.stockQty > 0 && variant.stockQty <= 5;
  // Smart variant images. With colour variants and a colour chosen, the
  // main gallery holds only that colour's photos (count reads 1/3 for
  // three reds; shared/full gallery is the fallback when unlinked).
  // Before a colour is chosen — and for no/single-colour products — the
  // full gallery shows, selected-variant photos first.
  const hasColourVariants = colours.length > 1;
  const gallery =
    hasColourVariants && colour
      ? variantGalleryImages(
          product.imageMeta,
          { variantId: variant?.id, variantExternalId: variant?.externalId, colour },
          product.variants,
        )
      : orderVariantImages(
          product.imageMeta,
          { variantId: variant?.id, variantExternalId: variant?.externalId, colour },
          product.variants,
        );
  const selectColour = (c: string) => {
    setColour(c);
    setColourPrompt(false);
    setQty(1);
  };
  // Eager-load each colour's first photo so switching colour never flashes
  // a blank frame; the rest stay lazy.
  const eagerUrls = new Set<string>(gallery[0] ? [gallery[0].url] : []);
  for (const c of colours) {
    const first = colourImage(product.imageMeta, c, product.variants);
    if (first) eagerUrls.add(first.url);
  }
  const activeImage = gallery[Math.min(img, Math.max(0, gallery.length - 1))];

  const viewedRef = useRef("");
  useEffect(() => {
    if (viewedRef.current === product.id) return;
    viewedRef.current = product.id;
    const v = product.variants.find(variantInStock) ?? product.variants[0];
    track("ViewContent", [
      {
        sku: v?.sku ?? product.sku,
        name: product.name,
        pricePoisha: v?.price ?? product.price,
        qty: 1,
      },
    ]);
  }, [product]);
  const selectionKey = `${colour ?? ""}|${size ?? ""}`;
  const prevSelectionRef = useRef(selectionKey);
  useEffect(() => {
    if (prevSelectionRef.current === selectionKey) return;
    prevSelectionRef.current = selectionKey;
    setImg(0);
    if (galleryRef.current) galleryRef.current.scrollLeft = 0;
  }, [selectionKey]);
  // Sticky bar must never cover the review submit / footer links: hide
  // it while the reviews section or footer is on screen.
  useEffect(() => {
    const targets = [
      document.getElementById("reviews"),
      document.getElementById("related"),
      document.querySelector("footer"),
    ]
      .filter((el): el is HTMLElement => Boolean(el));
    if (!targets.length) return;
    const seen = new Map<Element, boolean>();
    const obs = new IntersectionObserver(
      (entries) => {
        for (const e of entries) seen.set(e.target, e.isIntersecting);
        setNearEnd([...seen.values()].some(Boolean));
      },
      { threshold: 0.05 },
    );
    targets.forEach((el) => obs.observe(el));
    return () => obs.disconnect();
  }, []);
  useEffect(() => {
    const el = ctaRef.current;
    if (!el) return;
    const obs = new IntersectionObserver(([e]) => setCtaVisible(Boolean(e?.isIntersecting)), {
      threshold: 0.2,
    });
    obs.observe(el);
    return () => obs.disconnect();
  }, []);
  useEffect(() => {
    if (!zoomOpen) return;
    const releaseScroll = acquireScrollLock();
    const onKey = (e: KeyboardEvent) => {
      if (e.key === "Escape") setZoomOpen(false);
      if (e.key === "ArrowRight") setImg((i) => Math.min(gallery.length - 1, i + 1));
      if (e.key === "ArrowLeft") setImg((i) => Math.max(0, i - 1));
    };
    document.addEventListener("keydown", onKey);
    return () => {
      releaseScroll();
      document.removeEventListener("keydown", onKey);
    };
  }, [zoomOpen, gallery.length]);

  const goToImage = (i: number) => {
    setImg(i);
    galleryRef.current?.scrollTo({ left: i * galleryRef.current.clientWidth, behavior: "smooth" });
  };
  /** Returns true when the item went in; prompts for the missing
   *  size and/or colour (highlight + scroll + focus) otherwise. */
  const addToBag = (el: HTMLElement | null): boolean => {
    if (pendingChoice) {
      if (pendingSize) setSizePrompt(true);
      if (pendingColour) setColourPrompt(true);
      // Size group sits above colour: scroll to the first missing choice;
      // the other stays highlighted so it is the obvious next tap.
      const target = pendingSize ? sizeGroupRef.current : colourGroupRef.current;
      target?.scrollIntoView({ behavior: "smooth", block: "center" });
      target
        ?.querySelector<HTMLElement>("button:not(:disabled)")
        ?.focus({ preventScroll: true });
      return false;
    }
    if (!variant || !inStock) return false;
    add(
      {
        variantId: variant.id,
        productId: product.id,
        slug: product.slug,
        name: product.name,
        sku: variant.sku,
        size: variant.size,
        colour: variant.colour,
        price: variant.price,
        image: gallery[0]?.url ?? product.images[0] ?? "",
        qty: Math.min(qty, maxQty),
      },
      el,
    );
    return true;
  };
  const orderNow = (el: HTMLElement | null) => {
    if (addToBag(el)) router.push("/checkout");
  };
  const ctaDisabled = !anyInStock || (Boolean(variant) && !inStock);
  const ctaLabel = !anyInStock
    ? "Out of stock"
    : comboMissing
      ? "Choose another option"
      : "Add to bag";
  const priceLabel = variant
    ? formatMoney(variant.price, currencySymbol)
    : range && range.min !== range.max
      ? `${formatMoney(range.min, currencySymbol)} – ${formatMoney(range.max, currencySymbol)}`
      : formatMoney(range?.min ?? product.price, currencySymbol);
  // Sticky bar is one compact row: a price range collapses to "from …"
  // there (full range stays by the title) so long prices never squeeze
  // the buttons or wrap their labels.
  const stickyPrice = variant
    ? formatMoney(variant.price * qty, currencySymbol)
    : range && range.min !== range.max
      ? `from ${formatMoney(range.min, currencySymbol)}`
      : priceLabel;
  const stickyMeta = pendingChoice
    ? `Select ${pendingLabel}`
    : [size, colour].filter(Boolean).join(" · ") || product.name;
  const deliveryLines = deliverySummaryLines(info.shipping, {
    codEnabled: info.codEnabled,
    format: (poisha) => formatMoney(poisha, currencySymbol),
    content,
  });
  // Buy-box trust: at most 3 compact lines — one delivery SUMMARY line
  // (charge range + ETA range from settings), COD only while enabled,
  // exchange only while configured. Full per-area detail lives once, in
  // the Delivery block below the fold; claims never hardcode.
  const codLine = info.codEnabled ? content.codLine.trim() : "";
  const deliveryDetailLines = deliveryLines.filter((l) => l !== codLine);
  const deliverySummary = (() => {
    const ship = info.shipping;
    if (!ship) return deliveryDetailLines[0] ?? "";
    const charges =
      ship.mode === "options" && ship.options.length
        ? ship.options.map((o) => o.charge)
        : [ship.defaultCharge, ...Object.values(ship.districtCharges)];
    const etas =
      ship.mode === "options" && ship.options.length
        ? ship.options.map((o) => o.eta ?? ship.defaultEta)
        : [ship.defaultEta, ...Object.values(ship.districtEtas)];
    const lo = Math.min(...charges);
    const hi = Math.max(...charges);
    const charge =
      hi === 0
        ? "Free delivery"
        : lo === hi
          ? `Delivery ${formatMoney(lo, currencySymbol)}`
          : `Delivery ${formatMoney(lo, currencySymbol)}–${formatMoney(hi, currencySymbol)}`;
    const eta = formatEta({
      min: Math.min(...etas.map((e) => e.min)),
      max: Math.max(...etas.map((e) => e.max)),
      unit: etas[0]?.unit ?? "days",
    });
    return `${charge} · ${eta}`;
  })();
  const trustLines = [
    ...(deliverySummary ? [{ icon: Truck, text: deliverySummary }] : []),
    ...(codLine ? [{ icon: Banknote, text: codLine }] : []),
    ...(content.pdpExchangeLine.trim()
      ? [{ icon: RotateCcw, text: content.pdpExchangeLine.trim() }]
      : []),
  ].slice(0, 3);
  const sizeCls = (selected: boolean, state: string) =>
    `min-h-11 min-w-11 rounded-[4px] border px-3 py-2 text-sm font-medium [overflow-wrap:anywhere] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring ${
      selected
        ? "border-brand bg-brand text-brand-foreground"
        : "border-border hover:border-border-strong"
    } ${state === "out-of-stock" ? "text-muted-foreground line-through opacity-60" : ""} disabled:cursor-not-allowed`;
  const openZoom = (i: number) => {
    setImg(i);
    setZoomOpen(true);
    setZoomed(false);
  };
  const galleryAlt = (image: (typeof gallery)[number] | null, i: number) =>
    image?.alt ||
    (image?.colour
      ? `${product.name} — ${image.colour}`
      : i === 0
        ? product.name
        : `${product.name} — image ${i + 1}`);
  const galleryImages: ((typeof gallery)[number] | null)[] = gallery.length ? gallery : [null];
  const [linkCopied, setLinkCopied] = useState(false);
  // Share sits beside the title (never between accordions/sections):
  // native share sheet where available, copy-link fallback elsewhere.
  const shareProduct = async () => {
    const url = window.location.href;
    if (navigator.share) {
      try {
        await navigator.share({ title: product.name, url });
        return;
      } catch {
        return; // user dismissed the sheet
      }
    }
    try {
      await navigator.clipboard.writeText(url);
      setLinkCopied(true);
      window.setTimeout(() => setLinkCopied(false), 2000);
    } catch {
      /* clipboard unavailable: nothing sensible to fall back to */
    }
  };
  const wishlistButton = (extra: string) => (
    <button
      aria-label={wished ? "Remove from wishlist" : "Add to wishlist"}
      aria-pressed={wished}
      onClick={() => toggleWishlist(product.id)}
      className={`grid min-h-11 min-w-11 shrink-0 place-items-center rounded-[4px] border border-border hover:bg-surface focus-visible:outline-2 focus-visible:outline-ring ${extra}`}
    >
      <Heart size={16} className={wished ? "fill-accent text-accent" : ""} />
    </button>
  );

  return (
    <>
    {/* Desktop geometry (audit 2026-12-13): 768-1023 gallery 52% /
        info 48% (min 340), 1024-1279 54/46 (min 420), 1280-1535
        56/44 (min 460), 1536+ gallery capped 820 at the left container
        edge and info capped 560 at the RIGHT edge with breathing
        space between — both edges always align with the header
        container, no dead space, no wrap at any breakpoint. */}
    <div className="grid w-full gap-5 md:grid-cols-[minmax(0,52fr)_minmax(340px,48fr)] md:gap-8 lg:grid-cols-[minmax(0,54fr)_minmax(420px,46fr)] lg:gap-10 xl:grid-cols-[minmax(0,56fr)_minmax(460px,44fr)] xl:gap-12 2xl:grid-cols-[minmax(0,820px)_minmax(460px,560px)] 2xl:justify-between">
      <div className="min-w-0 w-full 2xl:max-w-[820px]">
        {/* Mobile + tablet (<1024): swipe carousel + thumb row. */}
        <div className="lg:hidden">
          <div className="relative">
            <div
              ref={galleryRef}
              onScroll={(e) =>
                setImg(
                  Math.round(e.currentTarget.scrollLeft / Math.max(1, e.currentTarget.clientWidth)),
                )
              }
              className="-mx-4 flex snap-x snap-mandatory [touch-action:pan-x_pan-y] overflow-x-auto [scrollbar-width:none] sm:mx-0 sm:rounded-[4px] [&::-webkit-scrollbar]:hidden"
              aria-label="Product images"
            >
              {galleryImages.map((image, i) => {
                const src = image?.url ?? "";
                return (
                  <div
                    key={image?.id ?? i}
                    className="product-image relative w-full shrink-0 snap-center overflow-hidden bg-surface"
                  >
                    {src ? (
                      <img
                        src={src}
                        srcSet={srcSetFor(src, [480, 640, 828, 1080, 1280, 1600])}
                        sizes={PDP_SIZES}
                        alt={galleryAlt(image, i)}
                        fetchPriority={i === 0 ? "high" : undefined}
                        loading={eagerUrls.has(src) ? "eager" : "lazy"}
                        decoding="async"
                        className="absolute inset-0 h-full w-full object-cover"
                      />
                    ) : (
                      <ProductPlaceholder name={product.name} />
                    )}
                  </div>
                );
              })}
            </div>
            {gallery.length > 0 && (
              <button
                aria-label="Zoom image"
                onClick={() => openZoom(Math.min(img, gallery.length - 1))}
                className="absolute bottom-3 right-3 grid min-h-11 min-w-11 place-items-center rounded-[4px] bg-background/90 hover:bg-background focus-visible:outline-2 focus-visible:outline-ring"
              >
                <ZoomIn size={18} aria-hidden />
              </button>
            )}
            {gallery.length > 0 && (gallery.length > 1 || (hasColourVariants && colour)) && (
              <span className="absolute bottom-3 left-3 rounded-[4px] bg-black/60 px-2 py-0.5 text-[11px] font-semibold tabular-nums text-white">
                {Math.min(img, gallery.length - 1) + 1}/{gallery.length}
              </span>
            )}
          </div>
          {gallery.length > 1 ? (
            <div className="mt-3 flex gap-2 overflow-x-auto pb-1" aria-label="Choose image">
              {gallery.map((image, i) => (
                <button
                  key={image.id}
                  onClick={() => goToImage(i)}
                  aria-label={image.colour ? `Image ${i + 1} (${image.colour})` : `Image ${i + 1}`}
                  aria-pressed={i === img}
                  className={`h-16 w-12 shrink-0 overflow-hidden rounded-[4px] border-2 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring ${i === img ? "border-brand" : "border-transparent"}`}
                >
                  <img
                    src={image.url}
                    srcSet={srcSetFor(image.url, [96, 192])}
                    sizes={THUMB_SIZES}
                    alt=""
                    loading="lazy"
                    decoding="async"
                    className="h-full w-full object-cover"
                  />
                </button>
              ))}
            </div>
          ) : null}
        </div>

        {/* Laptop (1024-1279): single image + 64px vertical thumb rail
            + prev/next. Height capped to the viewport (minus header /
            breadcrumb) so thumbs and the buy-box CTA stay in view. */}
        <div className="hidden lg:flex lg:gap-3 xl:hidden">
          {gallery.length > 1 ? (
            <div
              className="flex max-h-[calc(100svh-10rem)] w-16 shrink-0 flex-col gap-2 overflow-y-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
              aria-label="Choose image"
            >
              {gallery.map((image, i) => (
                <button
                  key={image.id}
                  onClick={() => setImg(i)}
                  aria-label={image.colour ? `Image ${i + 1} (${image.colour})` : `Image ${i + 1}`}
                  aria-pressed={i === img}
                  className={`product-image relative w-16 shrink-0 overflow-hidden rounded-[4px] border-2 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring ${i === img ? "border-brand" : "border-transparent"}`}
                >
                  <img
                    src={image.url}
                    srcSet={srcSetFor(image.url, [96, 192])}
                    sizes={THUMB_SIZES}
                    alt=""
                    loading="lazy"
                    decoding="async"
                    className="absolute inset-0 h-full w-full object-cover"
                  />
                </button>
              ))}
            </div>
          ) : null}
          <div className="relative min-w-0 flex-1">
            <button
              type="button"
              aria-label="Zoom image"
              disabled={!activeImage}
              onClick={() => openZoom(Math.min(img, Math.max(0, gallery.length - 1)))}
              className="product-image relative block max-h-[calc(100svh-10rem)] w-full cursor-zoom-in overflow-hidden rounded-[4px] bg-surface focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring disabled:cursor-default"
            >
              {activeImage ? (
                <img
                  src={activeImage.url}
                  srcSet={srcSetFor(activeImage.url, [480, 640, 828, 1080, 1280, 1600])}
                  sizes={PDP_SIZES}
                  alt={galleryAlt(activeImage, Math.min(img, gallery.length - 1))}
                  fetchPriority="high"
                  loading="eager"
                  decoding="async"
                  className="absolute inset-0 h-full w-full object-cover"
                />
              ) : (
                <ProductPlaceholder name={product.name} />
              )}
            </button>
            {gallery.length > 1 && (
              <>
                <button
                  aria-label="Previous image"
                  disabled={img <= 0}
                  onClick={() => setImg(Math.max(0, img - 1))}
                  className="absolute left-3 top-1/2 grid min-h-11 min-w-11 -translate-y-1/2 place-items-center rounded-[4px] bg-background/90 hover:bg-background focus-visible:outline-2 focus-visible:outline-ring disabled:opacity-40"
                >
                  <ChevronLeft size={20} aria-hidden />
                </button>
                <button
                  aria-label="Next image"
                  disabled={img >= gallery.length - 1}
                  onClick={() => setImg(Math.min(gallery.length - 1, img + 1))}
                  className="absolute right-3 top-1/2 grid min-h-11 min-w-11 -translate-y-1/2 place-items-center rounded-[4px] bg-background/90 hover:bg-background focus-visible:outline-2 focus-visible:outline-ring disabled:opacity-40"
                >
                  <ChevronRight size={20} aria-hidden />
                </button>
                <span className="absolute bottom-3 left-3 rounded-[4px] bg-black/60 px-2 py-0.5 text-[11px] font-semibold tabular-nums text-white">
                  {Math.min(img, gallery.length - 1) + 1}/{gallery.length}
                </span>
              </>
            )}
          </div>
        </div>

        {/* Desktop >=1280: 2-column image grid, click = zoom. A single
            image spans the column with a viewport-capped height. */}
        <div className={`hidden xl:grid xl:gap-2.5 ${gallery.length > 1 ? "xl:grid-cols-2" : "xl:grid-cols-1"}`}>
          {galleryImages.map((image, i) => {
            const src = image?.url ?? "";
            return (
              <button
                key={image?.id ?? i}
                type="button"
                aria-label={src ? `Zoom image ${i + 1}` : undefined}
                disabled={!src}
                onClick={() => openZoom(i)}
                className={`product-image group relative block w-full overflow-hidden rounded-[4px] bg-surface focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring ${src ? "cursor-zoom-in" : "cursor-default"} ${gallery.length <= 1 ? "max-h-[calc(100svh-9rem)]" : ""}`}
              >
                {src ? (
                  <img
                    src={src}
                    srcSet={srcSetFor(src, [480, 640, 828, 1080, 1280, 1600])}
                    sizes={PDP_SIZES}
                    alt={galleryAlt(image, i)}
                    fetchPriority={i === 0 ? "high" : undefined}
                    loading={eagerUrls.has(src) ? "eager" : "lazy"}
                    decoding="async"
                    className="absolute inset-0 h-full w-full object-cover transition-transform duration-(--motion-slow) ease-out group-hover:scale-[1.03] motion-reduce:transform-none"
                  />
                ) : (
                  <ProductPlaceholder name={product.name} />
                )}
              </button>
            );
          })}
        </div>
      </div>

      {/* Sticky buy-box (gallery scrolls, buy-box stays): top 80px
          under the header, capped to the viewport with its own
          scrollbar-free scroll so the CTA is never stranded. */}
      <div className="min-w-0 w-full md:sticky md:top-20 md:self-start lg:max-h-[calc(100svh-6rem)] lg:overflow-y-auto lg:[scrollbar-width:none] lg:[&::-webkit-scrollbar]:hidden 2xl:max-w-[560px] 2xl:justify-self-end">
        {product.brand ? (
          <p className="text-sm font-semibold uppercase tracking-wide text-muted-foreground">
            {product.brand}
          </p>
        ) : null}
        <div className="mt-1 flex items-start gap-3">
          <h1 className="min-w-0 flex-1 text-xl font-bold leading-snug [overflow-wrap:anywhere] sm:text-2xl lg:text-[1.75rem] xl:text-[2rem]">
            {product.name}
          </h1>
          {wishlistButton("xl:hidden")}
          <button
            aria-label={linkCopied ? "Link copied" : "Share this product"}
            onClick={shareProduct}
            className="grid min-h-11 min-w-11 shrink-0 place-items-center rounded-[4px] border border-border hover:bg-surface focus-visible:outline-2 focus-visible:outline-ring"
          >
            {linkCopied ? (
              <Check size={16} aria-hidden className="text-success" />
            ) : (
              <Share2 size={16} aria-hidden />
            )}
          </button>
          <span aria-live="polite" className="sr-only">
            {linkCopied ? "Link copied" : ""}
          </span>
        </div>
        {info.reviewCount ? (
          <p className="mt-1.5 text-sm tabular-nums">
            <a
              href="#reviews"
              className="inline-flex min-h-10 items-center gap-1.5 font-medium underline-offset-2 hover:underline"
            >
              <span aria-hidden className="text-accent">
                {"★".repeat(Math.round(info.rating ?? 0))}
                {"☆".repeat(Math.max(0, 5 - Math.round(info.rating ?? 0)))}
              </span>
              {(info.rating ?? 0).toFixed(1)} · {info.reviewCount} review
              {info.reviewCount === 1 ? "" : "s"}
            </a>
          </p>
        ) : null}
        <p className="mt-2 flex flex-wrap items-baseline gap-2 tabular-nums">
          <span className="text-2xl font-bold lg:text-3xl">{priceLabel}</span>
          {compareAt ? (
            <span className="text-muted-foreground line-through">
              {formatMoney(compareAt, currencySymbol)}
            </span>
          ) : null}
          {off ? (
            <span className="rounded bg-accent px-1.5 py-0.5 text-xs font-bold text-accent-foreground">
              -{off}%
            </span>
          ) : null}
        </p>
        <p
          role="status"
          className={`mt-2 text-sm font-medium tabular-nums ${pendingChoice ? "text-muted-foreground" : inStock ? "text-success" : "text-danger"}`}
        >
          {pendingChoice
            ? `Select your ${pendingLabel} below`
            : comboMissing
              ? "This size and colour combination is not available. Please choose another size or colour."
              : inStock
                ? lowStock
                  ? `Only ${variant!.stockQty} left in this size / colour`
                  : "In stock — ready to dispatch"
                : "Out of stock in this size / colour"}
        </p>

        {sizes.length > 0 && (
          <div
            ref={sizeGroupRef}
            className={`mt-4 ${sizePrompt && pendingSize ? "-mx-2 rounded-md p-2 ring-2 ring-warning" : ""}`}
          >
            <div className="flex flex-wrap items-center justify-between gap-2">
              <p className="min-w-0 text-sm font-semibold [overflow-wrap:anywhere]" id="pdp-size-label">
                Size{size ? `: ${size}` : initial.sizeRequired ? " — please select" : ""}
              </p>
            </div>
            {sizePrompt && pendingSize ? (
              <p role="alert" className="mt-1 text-sm font-semibold text-warning">
                Please select a size first
              </p>
            ) : null}
            <div
              className="mt-2 flex flex-wrap gap-2"
              role="group"
              aria-labelledby="pdp-size-label"
            >
              {sizes.map((s) => {
                const state = optionState(product.variants, "size", s);
                return (
                  <button
                    key={s}
                    disabled={state !== "available"}
                    aria-pressed={size === s}
                    aria-label={state === "out-of-stock" ? `Size ${s}, out of stock` : `Size ${s}`}
                    onClick={() => {
                      setSize(s);
                      setSizePrompt(false);
                      setQty(1);
                    }}
                    className={sizeCls(size === s, state)}
                  >
                    {s}
                  </button>
                );
              })}
            </div>
            {info.sizeChart ? (
              <details id="pdp-size-chart" className="mt-1">
                <summary className="flex min-h-11 cursor-pointer list-none items-center text-sm font-semibold underline underline-offset-2 [&::-webkit-details-marker]:hidden">
                  Size guide ▾
                </summary>
                <div className="pb-2">{info.sizeChart}</div>
              </details>
            ) : null}
          </div>
        )}

        {colours.length > 0 && (
          <div
            ref={colourGroupRef}
            className={`mt-4 ${colourPrompt && pendingColour ? "-mx-2 rounded-md p-2 ring-2 ring-warning" : ""}`}
          >
            <p className="text-sm font-semibold [overflow-wrap:anywhere]" id="pdp-colour-label">
              Colour{colour ? `: ${colour}` : colourRequired ? " — please select" : ""}
            </p>
            {colourPrompt && pendingColour ? (
              <p role="alert" className="mt-1 text-sm font-semibold text-warning">
                Please select a colour first
              </p>
            ) : null}
            <div
              className="mt-2 flex flex-wrap gap-2"
              role="group"
              aria-labelledby="pdp-colour-label"
            >
              {colours.map((c) => {
                const state = optionState(product.variants, "colour", c);
                const thumb = colourImage(product.imageMeta, c, product.variants);
                return (
                  <ColourChip
                    key={c}
                    colour={c}
                    image={thumb?.url}
                    selected={colour === c}
                    disabled={state !== "available"}
                    onClick={() => selectColour(c)}
                  />
                );
              })}
            </div>
          </div>
        )}

        <div ref={ctaRef} className="mt-5 flex flex-nowrap items-center gap-2.5">
          <div className="flex shrink-0 items-center gap-1">
            <button
              aria-label="Decrease quantity"
              disabled={qty <= 1}
              onClick={() => setQty(Math.max(1, qty - 1))}
              className={qtyBtnCls}
            >
              −
            </button>
            <span className={qtyCountCls} aria-live="polite" aria-label={`Quantity ${qty}`}>
              {qty}
            </span>
            <button
              aria-label="Increase quantity"
              disabled={qty >= maxQty}
              onClick={() => setQty(Math.min(maxQty, qty + 1))}
              className={qtyBtnCls}
            >
              +
            </button>
          </div>
          <button
            disabled={ctaDisabled}
            onClick={(e) => addToBag(e.currentTarget)}
            className={buttonClasses(
              "outline",
              `min-w-0 flex-1 whitespace-nowrap !rounded-[4px] !px-2 ${ctaLabel.length > 12 ? "!text-xs" : ""}`,
            )}
          >
            <ShoppingBag size={16} aria-hidden className="shrink-0" />
            {ctaLabel}
          </button>
          <button
            disabled={ctaDisabled}
            onClick={(e) => orderNow(e.currentTarget)}
            className={buttonClasses("primary", "min-w-0 flex-1 whitespace-nowrap !rounded-[4px] !px-2")}
          >
            <Zap size={16} aria-hidden className="shrink-0" />
            {!anyInStock ? "Out of stock" : "Order now"}
          </button>
          {wishlistButton("hidden xl:grid")}
        </div>
        {qty >= maxQty && inStock && variant && variant.stockQty > 0 ? (
          <p className="mt-2 text-xs text-muted-foreground">Maximum available quantity selected.</p>
        ) : null}

        {trustLines.length > 0 && (
          <ul className="mt-4 flex flex-wrap gap-x-4 gap-y-1.5 border-y border-border py-2.5 text-sm tabular-nums">
            {trustLines.map(({ icon: Icon, text }) => (
              <li key={text} className="flex min-w-0 items-center gap-1.5">
                <Icon size={16} aria-hidden className="shrink-0 text-muted-foreground" />
                <span className="min-w-0 [overflow-wrap:anywhere]">{text}</span>
              </li>
            ))}
          </ul>
        )}

      </div>
    </div>

    {/* Description / Details / Delivery below the buy-box: full
        container width, 7/12 + 5/12 on desktop, both edges aligned
        with the header container. */}
    <section
      aria-label="Product information"
      className="mt-10 grid gap-8 border-t border-border pt-8 md:mt-12 lg:mt-14 lg:grid-cols-12 lg:gap-12"
    >
      <div className="min-w-0 lg:col-span-7">
        {product.description || product.shortDescription ? (
          <>
            <h2 className="text-base font-bold lg:text-lg">Description</h2>
            <div className="mt-3 text-sm leading-relaxed">
              {product.description ? (
                <RichText body={product.description} />
              ) : (
                <p className="text-muted-foreground [overflow-wrap:anywhere]">
                  {product.shortDescription}
                </p>
              )}
            </div>
          </>
        ) : (
          <>
            <h2 className="text-base font-bold lg:text-lg">Details</h2>
            <dl className="mt-3 grid gap-1.5 text-sm [overflow-wrap:anywhere]">
              <div className="flex gap-2">
                <dt className="w-24 shrink-0 text-muted-foreground">SKU</dt>
                <dd>{variant?.sku ?? product.sku}</dd>
              </div>
              {product.brand ? (
                <div className="flex gap-2">
                  <dt className="w-24 shrink-0 text-muted-foreground">Brand</dt>
                  <dd>{product.brand}</dd>
                </div>
              ) : null}
              {product.category ? (
                <div className="flex gap-2">
                  <dt className="w-24 shrink-0 text-muted-foreground">Category</dt>
                  <dd>{product.category}</dd>
                </div>
              ) : null}
              {product.tags.length > 0 ? (
                <div className="flex gap-2">
                  <dt className="w-24 shrink-0 text-muted-foreground">Tags</dt>
                  <dd>{product.tags.join(", ")}</dd>
                </div>
              ) : null}
            </dl>
          </>
        )}
      </div>
      <div className="grid min-w-0 content-start gap-8 lg:col-span-5">
        {product.description || product.shortDescription ? (
          <div>
            <h2 className="text-base font-bold lg:text-lg">Details</h2>
            <dl className="mt-3 grid gap-1.5 text-sm [overflow-wrap:anywhere]">
              <div className="flex gap-2">
                <dt className="w-24 shrink-0 text-muted-foreground">SKU</dt>
                <dd>{variant?.sku ?? product.sku}</dd>
              </div>
              {product.brand ? (
                <div className="flex gap-2">
                  <dt className="w-24 shrink-0 text-muted-foreground">Brand</dt>
                  <dd>{product.brand}</dd>
                </div>
              ) : null}
              {product.category ? (
                <div className="flex gap-2">
                  <dt className="w-24 shrink-0 text-muted-foreground">Category</dt>
                  <dd>{product.category}</dd>
                </div>
              ) : null}
              {product.tags.length > 0 ? (
                <div className="flex gap-2">
                  <dt className="w-24 shrink-0 text-muted-foreground">Tags</dt>
                  <dd>{product.tags.join(", ")}</dd>
                </div>
              ) : null}
            </dl>
          </div>
        ) : null}
        <div>
          <h2 className="text-base font-bold lg:text-lg">Delivery &amp; returns</h2>
          {deliveryDetailLines.length > 0 && (
            <ul className="mt-3 grid gap-1.5 text-sm text-muted-foreground tabular-nums">
              {deliveryDetailLines.map((line) => (
                <li key={line} className="[overflow-wrap:anywhere]">{line}</li>
              ))}
            </ul>
          )}
          <p className="mt-2 flex flex-wrap gap-x-4">
            <Link
              href="/pages/shipping-and-delivery"
              className="inline-flex min-h-11 items-center text-sm font-semibold underline"
            >
              Shipping policy
            </Link>
            <Link
              href="/pages/returns-and-refunds"
              className="inline-flex min-h-11 items-center text-sm font-semibold underline"
            >
              Returns &amp; refunds
            </Link>
          </p>
        </div>
      </div>
    </section>

      {/* Sticky mobile add-to-bag (above bottom nav, hides when main CTA
          visible). One compact row at any width: price block shrinks its
          meta line first, both buttons share the rest equally, labels
          never wrap (fluid size + icons only when there is room). */}
      {!ctaVisible && !nearEnd && (
        <div className="fixed inset-x-0 bottom-(--bottom-nav-h) z-(--z-sticky) border-t border-border bg-background/95 px-3 py-2 backdrop-blur md:hidden print:hidden">
          <div className="flex items-center gap-2">
            <p className="min-w-0 shrink" title={stickyMeta}>
              <span className="block max-w-36 break-words text-xs leading-tight text-muted-foreground [display:-webkit-box] [-webkit-box-orient:vertical] [-webkit-line-clamp:2] overflow-hidden">
                {stickyMeta}
              </span>
              <span className="block whitespace-nowrap font-bold leading-tight tabular-nums text-[clamp(0.8125rem,4vw,1rem)]">
                {stickyPrice}
              </span>
            </p>
            <button
              disabled={ctaDisabled}
              onClick={(e) => addToBag(e.currentTarget)}
              className={buttonClasses(
                "outline",
                "min-w-0 flex-1 basis-0 whitespace-nowrap !gap-1.5 !px-2 !text-[clamp(0.75rem,3.7vw,0.875rem)]",
              )}
            >
              <ShoppingBag size={15} aria-hidden className="hidden shrink-0 min-[420px]:block" />
              {!anyInStock ? "Out of stock" : "Add to bag"}
            </button>
            <button
              disabled={ctaDisabled}
              onClick={(e) => orderNow(e.currentTarget)}
              className={buttonClasses(
                "primary",
                "min-w-0 flex-1 basis-0 whitespace-nowrap !gap-1.5 !px-2 !text-[clamp(0.75rem,3.7vw,0.875rem)]",
              )}
            >
              <Zap size={15} aria-hidden className="hidden shrink-0 min-[420px]:block" />
              {!anyInStock ? "Out of stock" : "Order now"}
            </button>
          </div>
        </div>
      )}

      {zoomOpen && activeImage && (
        <div
          role="dialog"
          aria-modal="true"
          aria-label={`${product.name} image zoom`}
          className="fixed inset-0 z-(--z-dialog) grid place-items-center bg-black/90 p-4"
        >
          <button
            aria-label="Close zoom"
            onClick={() => setZoomOpen(false)}
            className="absolute right-4 top-4 grid min-h-11 min-w-11 place-items-center rounded-full bg-white/10 text-white hover:bg-white/20 focus-visible:outline-2 focus-visible:outline-white"
          >
            <X size={20} aria-hidden />
          </button>
          <div className="max-h-full overflow-auto">
            <img
              src={activeImage.url}
              alt={activeImage.alt || product.name}
              onClick={() => setZoomed((z) => !z)}
              className={`max-h-[86svh] w-auto cursor-zoom-in rounded-md object-contain transition-transform duration-(--motion-base) motion-reduce:transition-none ${zoomed ? "scale-150 cursor-zoom-out" : ""}`}
            />
          </div>
          {gallery.length > 1 && (
            <>
              <button
                aria-label="Previous image"
                disabled={img <= 0}
                onClick={() => { setImg(Math.max(0, img - 1)); setZoomed(false); }}
                className="absolute left-3 top-1/2 grid min-h-11 min-w-11 -translate-y-1/2 place-items-center rounded-full bg-white/10 text-white hover:bg-white/20 disabled:opacity-40 focus-visible:outline-2 focus-visible:outline-white"
              >
                <ChevronLeft size={20} aria-hidden />
              </button>
              <button
                aria-label="Next image"
                disabled={img >= gallery.length - 1}
                onClick={() => { setImg(Math.min(gallery.length - 1, img + 1)); setZoomed(false); }}
                className="absolute right-3 top-1/2 grid min-h-11 min-w-11 -translate-y-1/2 place-items-center rounded-full bg-white/10 text-white hover:bg-white/20 disabled:opacity-40 focus-visible:outline-2 focus-visible:outline-white"
              >
                <ChevronRight size={20} aria-hidden />
              </button>
            </>
          )}
          <p className="absolute bottom-4 text-xs text-white/70">
            Tap image to {zoomed ? "zoom out" : "zoom in"}
            {gallery.length > 1 ? ` · ${Math.min(img, gallery.length - 1) + 1} / ${gallery.length}` : ""}
          </p>
        </div>
      )}
    </>
  );
}
