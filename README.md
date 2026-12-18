# Eco Fashion — one design, three platforms

This repository holds **one fashion store design, built three times** for the
three ways a Bangladeshi fashion business actually sells online. The design,
the customer journey and the feature set are the same in all three; only the
platform underneath differs.

```
.
├── nextjs/      Full-stack Next.js store (standalone or EcoMate-connected)
├── wordpress/   WordPress + WooCommerce theme (eco-fashion/)
└── shopify/     Shopify theme (Online Store 2.0)
```

Each folder is a **complete, self-contained project**. Nothing in one folder
imports code from another; you can take any single folder out of this repo and
it will run on its own platform exactly as documented below.

## Why one repository (monorepo)?

Because these are not three products — they are **one product on three
platforms**. Keeping them side by side in a single repository means:

- A design change is reviewed once, against all three implementations, in one
  place. Nothing drifts quietly on a forgotten branch.
- The three customer journeys can be compared page by page, section by
  section, grid by grid — which is how parity is actually verified.
- One history shows when a feature landed on each platform, so a gap on one
  platform is visible instead of accidental.

## The parity rule

> **Every design update made in the Next.js project is implemented
> identically — at the same time — in the Shopify and WordPress themes.**
> The same applies to feature updates: when a feature is added or changed in
> one project, it is added or changed in all three in the same round of work.

The Next.js store is the design reference. Header, footer, homepage sections,
product cards and their icons, archive grid spacing, product page, bag,
checkout, account, wishlist, thank-you page, dark/light mode, typography,
button heights and motion are kept the same across all three, on mobile and
desktop.

### Where platforms differ

Parity means *the same experience within what each platform allows*, not
identical code:

- **Shopify** — checkout and customer accounts are hosted by Shopify and
  cannot be re-themed like the rest of the store. Checkout extras (COD order
  form, phone/block checks, thank-you upsell, tracking) are delivered by the
  separate **EcoMate Shopify app**, not by this theme. Some archive filters
  depend on the Search & Discovery app's facets being enabled.
- **WordPress** — the theme works with WooCommerce; checkout uses the classic
  checkout surface (block checkout is supported as an option in the
  Customizer). EcoMate connection and checkout protection come from the
  separate **EcoMate Companion plugin**.
- **Next.js** — everything is built in: storefront, admin, orders, payments,
  tracking, and the EcoMate Bridge connection. It can run fully standalone
  and connect to EcoMate later with no reinstall.

When a platform genuinely cannot do something, that limitation is documented
in that folder's README — never silently dropped.

## The three projects

### `nextjs/` — full-stack store

Next.js (App Router) + TypeScript + Tailwind, MySQL/MariaDB via Drizzle,
Better Auth for admin/customer accounts. Mobile-first fashion storefront,
one-page guest checkout (COD + manual gateways such as bKash/Nagad),
district/thana delivery, coupons, reviews with moderation, wishlist, order
tracking, full admin panel with staff roles and optional 2FA, and EcoMate
Bridge v1 connection (catalogue sync, orders, payment verification,
tracking without double-counting).

Run it:

```bash
cd nextjs
npm ci
cp .env.example .env   # then fill in database + secrets
npm run dev
```

Deploy: shared hosting with Node 24+ and MySQL, or any Node host — see
[`nextjs/docs/getting-started.md`](nextjs/docs/getting-started.md) and the
other guides in [`nextjs/docs/`](nextjs/docs/). CI runs typecheck, lint,
tests and build for this folder on every push.

### `wordpress/` — WooCommerce theme

`wordpress/eco-fashion/` is a complete WordPress theme (hybrid classic PHP +
`theme.json`, HPOS and cart/checkout-blocks compatible) with the same design:
homepage, archive with filter sidebar, product page with quick-view, bag
drawer, Next-style checkout with searchable district (WooCommerce state) and
thana, login/signup, account pages, wishlist, order tracking and thank-you
page. Everything customer-facing is configurable in the Customizer —
branding, social links, address, checkout fields, upsell/cross-sell — and
nothing is hardcoded.

Install it: zip the `eco-fashion` folder so the zip contains `eco-fashion/`
at its root, then WordPress → Appearance → Themes → Add New → Upload. Details
in [`wordpress/eco-fashion/README.md`](wordpress/eco-fashion/README.md).

### `shopify/` — Shopify theme

A complete Online Store 2.0 theme: theme blocks, sections for every template
(home, collection with filters, product, cart, search, blog, pages, account,
password, gift card, 404), predictive search, bag drawer with cross-sell,
quick-view, wishlist, dark/light mode, and full theme-editor settings for
branding, social links, address, upsell/cross-sell and checkout behaviour.
Design tokens, icons and spacing match the Next.js reference.

Install it: zip the **contents** of `shopify/` (so `layout/`, `sections/`,
`templates/` … sit at the zip root), then Shopify admin → Online Store →
Themes → Add theme → Upload zip. Details in
[`shopify/README.md`](shopify/README.md).

## Working in this repo

- One branch: `main`. All three projects live here together; there are no
  per-platform branches anymore.
- A change that touches design or features is not done until it exists in
  all three folders (or the platform limitation is documented) and has been
  compared side by side against the Next.js reference, mobile and desktop,
  dark and light.
- Each folder keeps its own README with platform-specific setup, settings
  and limitations. This file is the map; those are the manuals.

## Downloading one project as a zip

**Latest downloads (always up to date):**
https://github.com/MahmudulHasanRiaz/Eco-Fashion/releases/tag/latest

Every push to `main` runs all three CI workflows (Next.js, Shopify,
WordPress). Only when all three pass are the three zips rebuilt and
published to that rolling **latest** release, replacing the previous
files — so it always holds the newest version of each project, each
downloadable separately:

- `eco-fashion-nextjs-v<version>.zip` — the Next.js store,
  `package.json` at the zip root, no `node_modules`/`.next`. Upload
  this to your Node host (e.g. Hostinger) and redeploy.
- `eco-fashion-shopify-theme-v<version>.zip` — Shopify theme upload zip
  (theme files at the zip root).
- `eco-fashion-wordpress-theme-v<version>.zip` — WordPress theme upload
  zip (`eco-fashion/` folder at the zip root).

If any CI fails, the release is left untouched. Tagged releases
(`v*`) still create their own permanent versioned release with the
same three zips.
