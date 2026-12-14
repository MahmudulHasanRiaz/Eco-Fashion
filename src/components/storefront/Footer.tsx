import Link from "next/link";
import { lowestFreeThreshold } from "@/commerce/shipping";
import { Banknote, Clock, Mail, MapPin, MessageCircle, Phone, RotateCcw, Truck } from "lucide-react";
import { publishedPages } from "@/server/content/queries";
import { loadStoreConfig } from "@/server/settings/load";
import { categoryTree } from "@/server/catalog/queries";
import { LEGAL_PAGES, LEGAL_SLUGS } from "@/features/content/legal-pages";
import { formatMoney } from "@/lib/money";
import { containerWide } from "./recipes";
import { normalizePhone } from "@/lib/phone";
import { BrandLogo } from "@/components/brand/BrandLogo";
import { fillTemplate } from "@/features/content/site-content";

/* Mobile footer (WordPress-theme structure): brand column CENTERED
   (logo, tagline, social icons, bordered address box, contact, trust),
   Shop|Help two columns, Policies heading centered with items in two
   row-wise columns (odd count = small muted "The end" in the empty
   cell), then
   copyright / Pay with / Built with EcoMate as three centered lines.
   Desktop = balanced 4 columns, brand column left-aligned, 14px text.
   Link text flush with its heading (-mx/px pair = focus-ring room
   without shifting text); long names wrap inside their own column. */
const linkCls =
  "-mx-1.5 flex min-h-10 min-w-0 items-center break-words rounded-md px-1.5 py-0.5 leading-snug text-muted-foreground transition-colors duration-(--motion-fast) hover:text-brand hover:underline hover:underline-offset-4 focus-visible:outline-2 focus-visible:outline-ring lg:min-h-9";
const headingCls =
  "flex h-5 items-center text-[11px] font-bold uppercase tracking-[0.1em] text-foreground";
const contactCls =
  "-mx-1.5 flex min-h-10 min-w-0 items-center gap-2 break-words rounded-md px-1.5 py-1 leading-snug text-muted-foreground lg:min-h-9";
/* Policies: two row-wise columns on mobile (1 left, 2 right, 3 left…),
   plain list rows in the desktop column. */
const policyLinkCls =
  "-mx-1.5 flex min-h-10 min-w-0 items-center break-words rounded-md px-1.5 py-0.5 leading-snug text-muted-foreground transition-colors duration-(--motion-fast) hover:text-brand hover:underline hover:underline-offset-4 focus-visible:outline-2 focus-visible:outline-ring lg:min-h-9";
const trustCls = "flex min-h-10 min-w-0 items-center gap-1.5 leading-snug";

function SocialIcon({ name }: { name: string }) {
  const common = "h-[17px] w-[17px]";
  if (name === "facebook") return (
    <svg aria-hidden viewBox="0 0 24 24" className={common} fill="currentColor"><path d="M13.5 21v-7h2.4l.4-3h-2.8V9.1c0-.9.3-1.5 1.6-1.5h1.3V4.9c-.3 0-1.1-.1-2-.1-2 0-3.4 1.2-3.4 3.5V11H8.5v3H11v7h2.5Z"/></svg>);
  if (name === "instagram") return (
    <svg aria-hidden viewBox="0 0 24 24" className={common} fill="none" stroke="currentColor" strokeWidth="1.8"><rect x="3.5" y="3.5" width="17" height="17" rx="4.5"/><circle cx="12" cy="12" r="3.8"/><circle cx="17.2" cy="6.8" r="1" fill="currentColor" stroke="none"/></svg>);
  if (name === "whatsapp") return (
    <svg aria-hidden viewBox="0 0 24 24" className={common} fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinejoin="round"><path d="M20.5 11.8a8.3 8.3 0 0 1-12.2 7.3L3.6 20.4l1.3-4.5A8.3 8.3 0 1 1 20.5 11.8Z"/><path transform="translate(5.6 5.6) scale(0.53)" fill="currentColor" stroke="none" d="M6.62 10.79c1.44 2.83 3.76 5.14 6.59 6.59l2.2-2.2c.27-.27.67-.36 1.02-.24 1.12.37 2.33.57 3.57.57.55 0 1 .45 1 1V20c0 .55-.45 1-1 1-9.39 0-17-7.61-17-17 0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.25.2 2.45.57 3.57.11.35.03.74-.25 1.02l-2.2 2.2z"/></svg>);
  if (name === "youtube") return (
    <svg aria-hidden viewBox="0 0 24 24" className={common} fill="currentColor"><path d="M21.6 7.2a2.5 2.5 0 0 0-1.8-1.8C18.3 5 12 5 12 5s-6.3 0-7.8.4A2.5 2.5 0 0 0 2.4 7.2 26 26 0 0 0 2 12a26 26 0 0 0 .4 4.8 2.5 2.5 0 0 0 1.8 1.8c1.5.4 7.8.4 7.8.4s6.3 0 7.8-.4a2.5 2.5 0 0 0 1.8-1.8A26 26 0 0 0 22 12a26 26 0 0 0-.4-4.8ZM10 15.2V8.8L15.5 12 10 15.2Z"/></svg>);
  return (
    <svg aria-hidden viewBox="0 0 24 24" className={common} fill="currentColor"><path d="M16.6 3c.4 2 1.7 3.4 3.9 3.6v3c-1.5 0-2.8-.5-3.9-1.3v6.2c0 3.4-2.4 5.5-5.4 5.5A5.2 5.2 0 0 1 6 14.8c0-3 2.4-5.3 5.6-5.1v3.1c-1.4-.3-2.6.6-2.6 2 0 1.2 1 2.1 2.2 2.1 1.3 0 2.3-1 2.3-2.6V3h3.1Z"/></svg>);
}

async function enabledGatewayNames(): Promise<string[]> {
  try {
    const { getDb, isDbConfigured } = await import("@/server/db");
    if (!isDbConfigured()) return [];
    const { manualGateways } = await import("@/server/db/schema");
    const { and, eq, asc } = await import("drizzle-orm");
    const rows = await getDb().select({ name: manualGateways.name }).from(manualGateways)
      .where(and(eq(manualGateways.enabled, true), eq(manualGateways.isDemo, false)))
      .orderBy(asc(manualGateways.sortOrder));
    return rows.map((r) => r.name);
  } catch { return []; }
}

export async function Footer() {
  const [config, pages, categories, gateways] = await Promise.all([
    loadStoreConfig(), publishedPages(), categoryTree().catch(() => []), enabledGatewayNames(),
  ]);
  /* Caps balance Shop vs Help row-for-row (max 7 each) however many
     categories/pages exist; with none, the fixed links still fill them. */
  const roots = categories.filter((c) => !c.parentId && c.count > 0).slice(0, 3);
  const otherPages = pages.filter((p) => !LEGAL_SLUGS.has(p.slug)).slice(0, 2);
  const socials = [
    { label: "Facebook", href: config.social.facebook, Icon: "facebook" },
    { label: "Instagram", href: config.social.instagram, Icon: "instagram" },
    { label: "TikTok", href: config.social.tiktok, Icon: "tiktok" },
    { label: "YouTube", href: config.social.youtube, Icon: "youtube" },
    { label: "WhatsApp", href: config.social.whatsapp, Icon: "whatsapp" },
  ].filter((s) => s.href);
  const year = new Date().getFullYear();
  const c = config.content; // admin-editable copy; empty hides the element
  const rawTagline = config.codEnabled ? c.footerTaglineCod : c.footerTagline;
  const tagline = config.trust.delivery ? rawTagline
    : rawTagline.replace(/,?\s*delivered all over Bangladesh/i, "").replace(/\s{2,}/g, " ");
  return (
    <footer className="mt-6 border-t border-border bg-surface pb-(--bottom-nav-h) md:mt-10 md:pb-0 print:hidden">
      {/* Mobile: centered brand, Shop|Help, Policies — hairline between
          each, no giant gaps. Desktop: 4 balanced columns. */}
      <div className={`${containerWide} grid grid-cols-2 gap-x-5 gap-y-3 pb-3 pt-4 text-[13px] sm:gap-x-8 lg:grid-cols-[1.5fr_0.8fr_0.9fr_1.1fr] lg:gap-x-8 lg:gap-y-0 lg:py-7 lg:text-sm`}>
        {/* Brand column: centered on mobile, left column on desktop. */}
        <div className="col-span-2 flex min-w-0 flex-col items-center border-b border-border pb-4 text-center lg:col-span-1 lg:items-start lg:border-0 lg:pb-0 lg:text-left">
          <div className="flex min-h-6 w-full items-center justify-center text-foreground lg:justify-start">
            <BrandLogo storeName={config.storeName} brand={config.theme} size="footer" />
          </div>
          {tagline ? (
            <p className="mx-auto mt-1 max-w-[38ch] leading-snug text-muted-foreground lg:mx-0">{tagline}</p>
          ) : null}
          {socials.length > 0 && (
            <ul className="mt-2.5 flex flex-wrap justify-center gap-1.5 lg:justify-start" aria-label="Social links">
              {socials.map((s) => (
                <li key={s.label}>
                  <a href={s.href} target="_blank" rel="noopener noreferrer" aria-label={`${config.storeName} on ${s.label}`}
                    className="grid h-10 w-10 place-items-center rounded-md border border-border bg-background text-foreground transition-colors duration-(--motion-fast) hover:border-brand hover:text-brand focus-visible:outline-2 focus-visible:outline-ring">
                    <SocialIcon name={s.Icon} />
                  </a>
                </li>
              ))}
            </ul>
          )}
          {/* Address box: full-width to the container gutters on
              mobile (no narrow max-width cap), brand column on lg. */}
          {config.storeAddress ? (
            <address className="mt-3 flex w-full items-start justify-center gap-2 self-stretch rounded-md border border-border bg-background px-3 py-2.5 leading-snug text-muted-foreground not-italic lg:justify-start lg:text-left">
              <MapPin size={15} aria-hidden className="mt-0.5 shrink-0" />
              <span className="min-w-0">{config.storeAddress}</span>
            </address>
          ) : null}
          {(config.storePhone || config.storeEmail || config.openingHours) && (
            <address className="mt-1.5 w-full not-italic">
              {/* Contact rows wrap centered on mobile; single left
                  column on desktop. All config-gated, empty = hidden. */}
              <ul className="flex flex-wrap items-center justify-center gap-x-5 lg:flex-col lg:items-start lg:justify-start">
                {config.storePhone ? (
                  <li>
                    <a href={`tel:${config.storePhone.replace(/[^+\d]/g, "")}`}
                      className={`${contactCls} tabular-nums transition-colors duration-(--motion-fast) hover:text-brand hover:underline hover:underline-offset-4 focus-visible:outline-2 focus-visible:outline-ring`}>
                      <Phone size={15} aria-hidden className="shrink-0" />
                      <span className="min-w-0">{config.storePhone}</span>
                    </a>
                  </li>
                ) : null}
                {config.storePhone && c.footerWhatsappLabel ? (
                  <li>
                    <a href={`https://wa.me/${normalizePhone(config.storePhone).replace("+", "")}`} target="_blank" rel="noreferrer"
                      className={`${contactCls} transition-colors duration-(--motion-fast) hover:text-brand hover:underline hover:underline-offset-4 focus-visible:outline-2 focus-visible:outline-ring`}>
                      <MessageCircle size={15} aria-hidden className="shrink-0" />
                      <span className="min-w-0">{c.footerWhatsappLabel}</span>
                    </a>
                  </li>
                ) : null}
                {config.storeEmail ? (
                  <li className="min-w-0 max-w-full">
                    <a href={`mailto:${config.storeEmail}`}
                      className={`${contactCls} [overflow-wrap:anywhere] transition-colors duration-(--motion-fast) hover:text-brand hover:underline hover:underline-offset-4 focus-visible:outline-2 focus-visible:outline-ring`}>
                      <Mail size={15} aria-hidden className="shrink-0" />
                      <span className="min-w-0">{config.storeEmail}</span>
                    </a>
                  </li>
                ) : null}
                {config.openingHours ? (
                  <li className={contactCls}>
                    <Clock size={15} aria-hidden className="shrink-0" />
                    <span className="min-w-0">{config.openingHours}</span>
                  </li>
                ) : null}
              </ul>
            </address>
          )}
          {(config.trust.delivery || (config.trust.exchange && c.footerExchangeLabel)) ? (
            <ul className="mt-3 flex flex-col items-center space-y-1 text-[13px] text-muted-foreground lg:items-start lg:text-sm">
              {config.trust.delivery && (lowestFreeThreshold(config.shipping) > 0 ? c.footerFreeDeliveryLabel : c.footerDeliveryLabel) ? (
                <li className="flex min-h-9 items-center gap-2">
                  <Truck size={15} aria-hidden className="shrink-0" />
                  {lowestFreeThreshold(config.shipping) > 0
                    ? fillTemplate(c.footerFreeDeliveryLabel, { amount: formatMoney(lowestFreeThreshold(config.shipping), config.currency.symbol) })
                    : c.footerDeliveryLabel}
                </li>
              ) : null}
              {config.trust.exchange && c.footerExchangeLabel ? (
                <li>
                  <Link href="/pages/returns-and-refunds" className="-mx-1.5 flex min-h-9 items-center gap-2 rounded-md px-1.5 transition-colors duration-(--motion-fast) hover:text-brand hover:underline hover:underline-offset-4 focus-visible:outline-2 focus-visible:outline-ring">
                    <RotateCcw size={15} aria-hidden className="shrink-0" /> {c.footerExchangeLabel}
                  </Link>
                </li>
              ) : null}
            </ul>
          ) : null}
        </div>

        <nav aria-label="Shop" className="min-w-0">
          {c.footerShopHeading ? <p className={headingCls}>{c.footerShopHeading}</p> : null}
          <ul className="mt-0.5">
            {roots.map((c) => (
              <li key={c.id}><Link href={`/shop?category=${c.slug}`} className={linkCls}>{c.name}</Link></li>
            ))}
            <li><Link href="/shop" className={linkCls}>Shop all</Link></li>
            <li><Link href="/categories" className={linkCls}>Categories</Link></li>
            <li><Link href="/shop?sale=1" className={`${linkCls} font-semibold text-accent`}>Sale</Link></li>
          </ul>
        </nav>

        <nav aria-label="Help" className="min-w-0">
          {c.footerHelpHeading ? <p className={headingCls}>{c.footerHelpHeading}</p> : null}
          <ul className="mt-0.5">
            <li><Link href="/orders" className={linkCls}>Track order</Link></li>
            <li><Link href="/contact" className={linkCls}>Contact us</Link></li>
            <li><Link href="/account" className={linkCls}>My account</Link></li>
            <li><Link href="/wishlist" className={linkCls}>Wishlist</Link></li>
            <li><Link href="/cart" className={linkCls}>My bag</Link></li>
            {otherPages.map((p) => (
              <li key={p.id}><Link href={`/pages/${p.slug}`} className={linkCls}>{p.title}</Link></li>
            ))}
          </ul>
        </nav>

        {/* Policies: own full-width section on mobile — heading centered,
            items two row-wise columns (1 left, 2 right, 3 left…); an odd
            count leaves a small muted "The end" in the empty cell.
            Desktop: column. */}
        <nav aria-label="Policies" className="col-span-2 min-w-0 border-t border-border pt-3 lg:col-span-1 lg:border-0 lg:pt-0">
          {c.footerPoliciesHeading ? (
            <p className={`${headingCls} justify-center text-center lg:justify-start lg:text-left`}>{c.footerPoliciesHeading}</p>
          ) : null}
          <ul className="mt-0.5 grid grid-cols-2 gap-x-5 lg:flex lg:flex-col">
            {LEGAL_PAGES.map((p) => (
              <li key={p.slug} className="min-w-0 max-w-full">
                <Link href={`/pages/${p.slug}`} className={policyLinkCls}>{p.title}</Link>
              </li>
            ))}
            {LEGAL_PAGES.length % 2 === 1 ? (
              <li aria-hidden className="min-w-0 lg:hidden">
                <span className="-mx-1.5 flex min-h-10 items-center px-1.5 text-xs text-muted-foreground">The end</span>
              </li>
            ) : null}
          </ul>
        </nav>
      </div>

      <div className="border-t border-border">
        {/* Mobile: copyright / Pay with / Built with EcoMate as three
            centered lines. Desktop: same order across three columns. */}
        <div className={`${containerWide} flex flex-col items-center gap-1 py-2.5 text-center text-xs text-muted-foreground md:grid md:grid-cols-3 md:items-center md:gap-x-6`}>
          {c.footerCopyright ? (
            <p className="order-1 w-full leading-snug md:w-auto md:text-left">
              {fillTemplate(c.footerCopyright, { year, store: config.storeName })
                // Older saved copy: "© 2026 Store. All rights reserved."
                // reads as two sentences — one line, comma form (Boss).
                .replace(/\.\s+All rights reserved\.?$/i, ", all rights reserved")
                .replace(/\.$/, "")}
            </p>
          ) : null}
          {(config.codEnabled || gateways.length > 0) ? (
            <ul className="order-2 flex flex-wrap items-center justify-center gap-x-4 gap-y-0.5 tabular-nums">
              <li className={`${trustCls} whitespace-nowrap`}><Banknote size={14} aria-hidden className="shrink-0" />
                Pay with {[config.codEnabled ? "COD" : null, ...gateways.slice(0, 4)].filter(Boolean).join(", ")}{gateways.length > 4 ? ` +${gateways.length - 4} more` : ""}
              </li>
            </ul>
          ) : null}
          <p className="order-3 w-full leading-snug md:w-auto md:text-right">
            Built with <a href="https://ecomate.bd" target="_blank" rel="noreferrer" className="font-semibold hover:text-brand hover:underline hover:underline-offset-4">EcoMate</a>
          </p>
        </div>
      </div>
    </footer>
  );
}
