# Eco Fashion — WordPress + WooCommerce theme

Same Eco Fashion design as the Custom Store starter: fashion-first mobile grid,
pebble quick-add, cart drawer, config-gated trust/delivery claims, balanced footer.

## Install
1. Zip this `eco-fashion` folder, upload in wp-admin → Appearance → Themes.
2. Install + activate WooCommerce, create Shop/Cart/Checkout/My Account pages.
3. Customizer → Eco Fashion design / hero / delivery & trust / footer.
   Empty trust/payment/social fields stay hidden — nothing is assumed.
4. Menus: assign Primary + Footer.

## Notes
- Quick-add: simple products add via AJAX; variable products open the quick-add sheet (size/colour, Add to bag / Order now).
- Wishlist hearts are device-local (localStorage) in this first version.
- Compatibility/EcoMate connection work comes after design preview approval.


## 2026 architecture
Hybrid theme (classic PHP + theme.json v3 tokens/fluid type/spacing), HPOS + cart/checkout blocks compatibility declared, editor styles, deferred scripts, Store API used for wishlist. Rejected for now: full block-theme/FSE rewrite and Interactivity API rewrite — bespoke Woo PDP/archive/checkout flows are proven in PHP; rewriting risks regression. Adopt Interactivity API incrementally for new blocks.

## v1.6.0 parity
Announcement bar + home promo strip (Customizer, empty = hidden), trust sub-lines,
deduped Featured/New-in home sections, Eid section only with a real Eid collection,
search suggestions + recents, archive size/colour/brand filters + price bands +
search-in-results + grid/list + load more, PDP zoom/share/size-chart/reviews form,
bag free-delivery progress (from Woo free-shipping minimum) + WhatsApp + undo,
checkout notes/thumbs/sticky mobile CTA, account Preferences/Security/Help,
Categories + guest Order-tracking page templates (create pages with those slugs),
footer/header/bottom-nav parity, dark-mode Woo surfaces, overflow guards.

## v1.7.0 upsell / cross-sell
Customizer → **Upsell & cross-sell**: product-page upsell ("Complete your
look") + related, bag-drawer cross-sell rail, cart-page cross-sell — each
with enable, heading and product count, plus shared source (Woo linked
products first / linked only / same category-tag), upsell position
(before/after related), card style (standard Add/Choose-options button,
compact pebble, minimal), layout (mobile rail + desktop grid / rail /
grid), wishlist + rating visibility, hide-in-bag and hide-out-of-stock.
Set linked products per product in WooCommerce → Product data → Linked
products (upsells/cross-sells). A section with no real products to show
stays hidden; duplicates, the current product and bag items never repeat.

## v1.10.0 deep audit
Footer first column: logo (Customizer logo mode, same as header) + description
(Customizer → Footer & contact, empty = site tagline) → social icons (only
configured URLs render) → address box (address + phone/WhatsApp/email/hours,
each config-gated; address defaults to Mostul, 300 Feet Purbachal
Express Highway, Dhaka-1229 — clear the field to hide it).
Shop: filters for every Woo attribute taxonomy, rating filter (3★+/4★+),
products-per-page (12/24/48; Customizer → Shop page sets the default),
quick view eye button on cards (toggle in Customizer → Shop page).
Homepage sections can be toggled in Customizer → Homepage sections;
reviews show real approved reviews only (demo reviews removed).
Radius 4px (dialogs 6px), buttons 40/44px, sticky shop toolbar.

## v1.13.0 quick view + checkout + breadcrumb/footer guards

- Quick view: compact mobile bottom-sheet / desktop two-column dialog,
  settings image ratio with max-height, variant pills selectable inside,
  qty stepper, Add to bag / Order now / View product, sticky footer,
  scrollable body with safe-area, 40px mobile / 44px desktop actions,
  no SKU. Add opens the cart drawer.
- Checkout (Next parity): classic shortcode checkout is the custom
  surface (Contact/Delivery/Payment, compact top summary, delivery (i)
  from Woo shipping zones, searchable district/thana, BD phone in every
  format stored as +8801…, payment/shipping cards, sticky CTA only
  while Place order is out of view). Field order, district/thana
  show/required, email-optional and delivery-info are Customizer →
  Checkout settings; charges stay in Woo shipping zones, gateways stay
  Woo payment methods. Block checkout uses the supported Additional
  Checkout Fields API (district select + thana text with searchable
  datalist), location validation and Store API order hooks, plus theme
  styling/sticky CTA — classic hooks cannot reshape the block form.
- Breadcrumb: left, vertically middle, equal tiny gap (mobile ~5px)
  on all templates. Footer: body bottom padding is exactly bottom-nav
  height + safe-area, no intrinsic-size blank scroll.
- Card icons: one fixed geometry on grid/rail/list/search/rec cards —
  quick-add plus bottom-right cream pebble (30×29 visual, 40px hit),
  wishlist top-right and quick-view eye bottom-left as small cream
  soft chips, Lucide plus 10/1.8, heart 16/1.6, eye 16/1.8.

## v1.19.0 EcoMate order statuses
The theme registers the EcoMate statuses WooCommerce lacks — Recall,
No Response, Confirmed, Packed, Packing Hold, Shipping, Partial,
Return Pending, Returned, Damaged — with EcoMate slugs. The rest map
onto Woo defaults: Pending + Payment Verifying → Processing, Payment
Pending → Pending payment (labelled "Payment pending"), Hold → On
hold, Delivered → Completed, Cancelled → Cancelled.
If WooMate is active, or the EcoMate Companion plugin has already
registered these statuses, the theme registers nothing (no conflict,
no duplicate labels). Stock: entering a stock-held custom status
deducts stock like Processing; editing line items in those statuses
adjusts stock by the difference; Returned triggers Cancelled first
(stock restored by Woo) then lands on Returned; Damaged does not
restore stock. Note: orders left in a custom status need this theme
(or the companion/WooMate) active to stay visible in order lists.

## v1.20.0 dual-number order tracking
Guest tracking (`/order-tracking/`, POST + nonce) accepts EITHER the
WooCommerce order number (with or without `#`) OR the EcoMate order
number, always with the matching billing mobile (BD formats
017…/+88017…/88017…/bare 17…, Bangla digits accepted). A wrong phone
gets the same generic not-found message as an unknown number.
Meta contract: the EcoMate Companion plugin / EcoMate backend stores
the EcoMate order number on the Woo order as `_ecomate_order_number`
(canonical, writers use this key only); the theme also reads
`_ecomate_order_id` and `ecomate_order_number` as fallbacks. When
present, the result card shows both numbers. Standalone stores
without EcoMate simply track by WooCommerce number + phone.
