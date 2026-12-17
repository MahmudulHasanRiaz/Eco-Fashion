# Eco Fashion — Shopify theme

Online Store 2.0 Liquid theme carrying the same Eco Fashion design as the
Fashion Website for EcoMate starter: compact minimal layout, rose accent,
pebble quick-add button, category rail, trust pill, reviews slider,
balanced 3-part footer, mobile bottom nav and cart drawer.

## Install
Zip the contents of this `shopify-theme/` folder (so `layout/`, `sections/`,
`templates/` sit at the zip root), then Shopify admin → Online Store →
Themes → Add theme → Upload zip. Or use Shopify CLI:
`shopify theme dev --path shopify-theme` / `shopify theme push --path shopify-theme`.

## Configure
Theme editor → Theme settings: logo mode (logo only / icon + name / name
only), colours, delivery & trust text (blank hides the claim), store
address/phone/email/hours and social links. Homepage sections (hero,
category rail, featured collection, reviews) are edited in the theme editor.

Note: checkout itself is Shopify-hosted; COD/manual payment methods are
configured in Shopify admin → Settings → Payments.

## Account page (important)
Shopify's new customer accounts are hosted by Shopify
(`shopify.com/<shop>/account`) — that Orders/Profile screen cannot be
themed from this theme, only branded (Shopify admin → Settings →
Customer accounts → branding: logo, colours; same for checkout under
Settings → Checkout → Customize).

What the theme does instead:
1. Create a page titled **Account** (handle `account`) and assign the
   **account** template (`page.account`). Header, drawer, footer and
   mobile bottom-nav Account links then open this themed landing page:
   orders, profile, addresses, wishlist, bag and help cards in the
   Eco Fashion design. Without that page, links fall back to Shopify's
   hosted account.
2. Also create a page titled **Wishlist** (handle `wishlist`, template
   `page.wishlist`) — header/footer wishlist links point there.
3. Legacy customer account templates (overview, addresses, order,
   login, register, reset, activate) are themed for stores still on
   classic customer accounts.

## Order tracking (dual number)

Shoppers track with **either** their Shopify order number (`#1001`) **or**
their EcoMate order number (`ORD-…`) — always together with the phone
number used for the order. Setup:

1. Create a page titled **Track order** (handle `track-order`) and assign
   the **tracking** template (`page.tracking`). Footer and account-page
   Track order links then open it; without the page they fall back to the
   hosted account, never a dead link.
2. Install the EcoMate Shopify app — a theme alone cannot look up orders
   securely (no Admin API in Liquid), so the form posts to the app proxy
   endpoint in Theme settings → Order & thank-you → **Order tracking
   endpoint** (default `/apps/ecomate/track`). Clear it to hide the form.
   If the app is not installed/connected, shoppers see an honest
   "not connected yet" message — never a fake status.
3. Standalone stores (app installed, EcoMate not linked) track by Shopify
   number + phone; the status comes from Shopify fulfillment state
   (fulfilled = "On its way", never claimed delivered). EcoMate-connected
   stores also accept the EcoMate number and show the EcoMate status when
   the backend has written it to the order (tag `ecomate-order:<number>` +
   `ecomate-status:<status>`, metafields `ecomate.order_number` /
   `ecomate.status`); both numbers are shown when known.

A wrong phone and a missing order show the same generic message, so the
page never reveals whether an order exists. `?order=` in the page URL
prefills the order number (for thank-you/email links).

**Refund ≠ Returned (app contract):** the endpoint's `status` /
`statusLabel` is the physical order status — `returned` only when goods
physically came back. Money state travels separately as `paymentLabel`
(e.g. "Refunded", "Partially refunded"); the theme renders it as a
separate "Payment:" line. Shopify's financial status (`refunded`) must
never be mapped to `returned`, and a refund alone must never close the
timeline as a return.

## Archive filters
Collection pages (Shop / `collection/all` and every collection) have a
sticky desktop filter sidebar (or a desktop drawer, section setting
**Filter layout**), a mobile filter drawer, category chips, sort,
grid/list toggle, hybrid pagination (next 2 pages auto-load on scroll,
then a Load more button; button-only and page numbers also available),
active-filter chips and a
product count — all section settings in the theme editor.

Hybrid pagination (collection + search, section setting **Pagination**,
default): scrolling auto-loads the next 2 pages with skeleton cards,
then Load more gates each further page so the footer stays reachable.
The URL updates to the last loaded page (filters/sort preserved), and
returning from a product restores the loaded pages and scroll position.
Save-Data/2G shoppers get the button immediately; with no JS the button
is a normal next-page link.

Facet groups (brand/vendor, product type, size, colour, availability,
price) come from Shopify admin → **Search & Discovery → Filters**:
enable **Vendor, Tags, Availability, Price** (and any option/metafield
filters) there and they appear in the sidebar automatically with
counts. A facet that is not enabled there cannot be filtered by the
theme — Shopify ignores its URL parameter — so the theme never fakes
one. Two groups work without Search & Discovery:

- **Tags** (fallback, section setting): native tag URLs
  (`/collections/<handle>/<tag>`), toggle on/off, combined with sort
  and any active facets. Hidden automatically once a Tags facet is
  enabled in Search & Discovery.
- **On sale**: pick a collection in the section setting, or create a
  smart collection with handle `sale` (condition: compare-at price is
  greater than price); the Offers group then links to it with a count.
  Shopify has no native compare-at-price filter parameter.

Long facet lists (over 8 values) get a search box; the list scrolls.
Desktop sidebar changes apply instantly; drawer/mobile changes apply
with **Show results**. Theme settings → Search & shop → Sticky shop
toolbar turns the sticky sort/filter bar off.


## 2026 architecture
Theme blocks in `blocks/` (text/button/group/spacer, nestable via group), `@theme`+`@app` blocks accepted in featured/product/collection/page/promo sections (hero takes its local slide blocks only — mixing `@theme` into hero broke the homepage), Search & Discovery facets, metafield dynamic sources via editor, hosted customer accounts (branding only), skip-link/reduced-motion. Rejected: full Horizon rewrite (would break proven design), checkout design (Plus/app), legacy customer accounts.

## Checkout, thank-you & order status (hosted — read this)

Shopify hosts checkout, the thank-you page, the order-status page and new
customer accounts. **No theme file can style them**: `checkout.liquid` is
retired on every plan (in-checkout steps 2024, thank-you/order-status
2025–2026) and this theme deliberately does not ship one — adding it would
do nothing. Theme settings (logo/colours/font) likewise do **not** flow
into checkout automatically. Match them once, by hand:

1. Shopify admin → **Settings → Checkout → Customize** (the checkout &
   accounts editor — one branding set now covers checkout, thank-you,
   order status, customer-account sign-in and account pages).
2. Set exactly what the theme uses, so the journey does not change face:
   - **Logo**: upload the same wide logo as Theme settings → Brand
     (or the icon + shop name); width ~160px, left aligned.
   - **Accent / buttons**: `#e11d48` (or your Theme settings accent).
   - **Background (main)**: `#ffffff`; **order summary**: `#f4f4f5`;
     **text**: `#111113`; **error**: `#dc2626`.
   - **Typography**: headings and body both **Inter** (the theme's
     default body font; if you changed Theme settings → Body font, pick
     the same family here).
   - **Corner radius**: 4px where the editor offers it (6px only for
     dialogs/popovers — matches the theme).
   - Note: hosted checkout has a single colour scheme — it cannot follow
     the storefront dark/light toggle. The values above are the light
     scheme; that is a Shopify limit, not a theme gap.
3. **Thank-you / order-status content**: in the same editor, switch the
   preview to Thank you and Order status. On **every plan** you can add
   app blocks there (tracking, survey, referral, support/help, upsell
   apps) and reorder sections. Add a help/contact block with the same
   phone/email as Theme settings → Store info so post-order help matches
   the account page. Custom fields/blocks **inside** the information,
   shipping and payment steps, and advanced branding via API, need
   **Shopify Plus** (checkout UI extensions / Functions); on non-Plus
   plans that part is branding + settings only.
4. **Payments**: Settings → Payments — enable Cash on Delivery (manual
   payment method) and any manual gateway (bKash/Nagad/bank) with clear
   instructions; the theme's COD trust text only *advertises* it, the
   method itself lives here. Delivery zones/rates: Settings → Shipping
   and delivery (the bag's free-delivery bar is display-only; the real
   free-shipping rate must exist here).
   **COD order popup**: Order now (COD) buttons open a short form
   (name, phone, address, district, thana, quantity, upsell, inside/
   outside Dhaka delivery charge, live total, thank-you step) —
   Theme settings → COD order popup. Keep its delivery charges equal
   to the shipping rates above. With no app endpoint set, the form
   saves the details as cart attributes + order note and the customer
   completes at Shopify checkout (a theme alone cannot create an
   order); set the EcoMate app endpoint there once the app can create
   COD orders and the popup places the order itself.
5. **Policies**: Settings → Policies (shipping, refund, privacy, terms)
   — footer/page links appear automatically once filled; checkout shows
   them too. Until a policy is filled, the footer falls back to a page
   with the matching handle if one exists (`terms-of-service`/`terms`,
   `privacy-policy`/`privacy`, `shipping-policy`/`delivery`,
   `refund-policy`/`returns`/`exchange-returns`, plus `payment-policy`/
   `payment` — Shopify has no payment policy, so that one is page-only).
   With neither a policy nor a page, the link is hidden rather than
   pointing at an empty/dead page. The footer never shows a Search link
   (even if the footer menu contains one).
6. **Order-status links** reach customers via Shopify's order emails
   (Settings → Notifications — add logo/accent there too) and the
   account Orders card. The themed legacy order page in this theme
   (classic accounts only) additionally shows tracking, totals, a
   thank-you note and Buy again; new customer accounts show Shopify's
   hosted equivalent, branded by step 2.
7. **Gift cards** are the exception: `templates/gift_card.liquid` in
   this theme *does* style the gift-card page (balance, code, copy,
   print, QR code generated locally in the browser from
   `gift_card.qr_identifier` via the vendored MIT `assets/qrcode.js`
   (Kazuhiko Arase — no external QR service sees the code), Apple
   Wallet pass when Shopify provides one, expired/disabled state).
   Enable gift cards under Products → Gift cards.

### Honest limits (cannot be themed away)
- Checkout/thank-you/order-status layout, fields and dark mode: hosted.
- New customer accounts (orders/profile/addresses/security): hosted,
  branding only; this theme's account landing page is the themed front
  door and legacy templates cover classic accounts.
- Anything beyond branding inside checkout steps: Plus + app/extensions.

WhatsApp help links (footer, menu drawer, bag drawer/page, order page)
appear automatically when Theme settings → Store info → Phone holds a
valid mobile number (10+ digits; BD local `01…` is converted to
`8801…`). Clear the phone to hide them. The announcement bar link is
set in the announcement section; links containing `/admin` are hidden
(the theme cannot tell staff from customers).

## Upsell & cross-sell

Four placements, all configurable in the theme editor. No placement ever
shows fake products: with no data it hides itself.

| Placement | Where | Default heading | Default source |
| --- | --- | --- | --- |
| Complete your look (upsell) | Product page, after the description | Complete your look | Complementary |
| Related products | Product page, after the upsell | You may also like | Related |
| Complete your look | Bag drawer | Complete your look | Complementary |
| Cart cross-sell | Cart page, below the bag | Complete your look | Complementary |

Default product-page order is description → upsell → related → reviews:
the upsell sits closest to the buy decision (add-on intent), related
products are alternatives for browsing, and reviews close the page.
Drag any section up or down in the theme editor to change its position
(for example related before upsell) — position is template section order.
Reviews show only after review blocks are added in the editor.

### Settings

- **Theme settings → Upsell & cross-sell**: master on/off switch per
  placement. Off there hides the placement everywhere.
- **Each section** (product page sections, cart cross-sell, bag drawer):
  show/hide, heading, subheading, product source, collection, collection
  fallback on/off, product count, layout (mobile rail + desktop grid /
  rail / grid), desktop columns, card style (standard / compact /
  minimal), wishlist heart, Add to bag / Choose options button, and
  View all where a collection is used. The bag drawer rail has the same
  idea in compact form (heading, source, collection, fallback, count,
  compact/standard card).
- Cards: 3:4 image, title clamp, price + discount badge, wishlist heart,
  Add to bag for single-variant products, Choose options (goes to the
  product page) for multi-variant products. Sold-out products are skipped
  in upsell/cross-sell and shown as Out of stock in related products.
- The product itself, duplicates, and products already in the bag are
  always excluded. Products already shown in the product-page upsell are
  removed from related products.

### Product sources (native Shopify)

- **Complementary** ("pairs well"): products set per product in the
  Shopify **Search & Discovery** app (Products → Complementary products).
  When set, they render immediately; otherwise Shopify's complementary
  recommendations are fetched when the section scrolls into view.
- **Related** ("similar"): Shopify's related-product recommendations
  (tuned in Search & Discovery), fetched the same way.
- **Collection**: the collection picked in the section, else the
  product's first collection, else all products.
- **Fallback**: when complementary/related returns nothing usable, fall
  back to that collection chain. Turn it off to hide the section instead
  of showing collection products.

Tip: install Shopify's free Search & Discovery app and set complementary
products for your best sellers — that is what makes "Complete your look"
actually pair products instead of using the collection fallback.

## Theme colours

Theme settings → Brand: accent applies to both modes; background/text are
the **light-mode** colours. Dark mode uses built-in dark tokens so both
modes stay readable.

## Configurable settings (2026-12-13 audit pass)

- Theme settings: Layout (page width, section spacing, radius, bottom nav,
  animations), Product cards (vendor, badge, wishlist, quick-add, quick view,
  second image on hover, image ratio, text alignment), Search & shop
  (predictive search + limit, sticky toolbar). Upsell/cross-sell switches
  unchanged.
- Every section has editor settings. Collection/Search: products per page,
  desktop/mobile columns, grid/list toggle (persisted), quick-view dialog,
  load-more or page numbers, sort, Search & Discovery facets, filter
  sidebar/drawer, category chips, active-filter chips. Header: menu-driven
  nav, smart/always/no sticky, icon toggles. Footer first column: logo,
  description, social icons (only configured links show), then address box
  (default: Mostul, 300 Feet Purbachal Express Highway, Dhaka-1229; edit in
  Theme settings → Store info → Address).
- Theme blocks: Heading, Text, Button, Image, Divider, Spacer, Group
  (nested @theme/@app) on collection, search, product, page, blog, article,
  cart, wishlist, 404 and home sections.
