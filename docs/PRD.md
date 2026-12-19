# PRD — Batik Online Store (working title; brand name TBD)

Status: DRAFT for approval · Date: 2026-12-06 · Owner: you (builder) · Client: your friend (batik maker, own label)

Legend: **[Confirmed]** = you said so. **[My call]** = I filled it in; veto freely. **[Confirm with friend]** = real-world fact only he can give; placeholder until then.

---

## 1. Why this exists

Your friend hand-makes batik under his own label and currently sells by travelling to malls in every state. He wants to reach more customers and promote his brand better **[Confirmed]**. This site lets customers find, buy and share his batik without him being physically there, and tells the story of the craft in a way the mall booth can't.

This is first a **pitch**: a fully working demo you show him. Whether it becomes the real shop is his decision **[Confirmed]**. So the project has two phases: demo, then (if he says yes) go-live.

**Important truth to verify with him:** we assume his batik is hand-drawn (batik tulis). You weren't sure **[Confirm with friend]**. Do not publish "hand-drawn" claims until he confirms; hand-drawn vs block-stamped (cap) vs printed is the biggest price and credibility factor in batik.

## 2. Goals, non-goals, anti-goals

**Goals**
1. Customers in Malaysia can browse men's and women's batik, pick a size, pay with FPX or an e-wallet, and receive a tracked order.
2. The brand story, motifs and craft are visible and shareable (Instagram, TikTok, WhatsApp).
3. Your friend can add/edit products, stock, prices, pop-up dates and order tracking numbers by himself, with no developer.
4. The site feels premium, heritage-modern, and unlike a generic template.
5. English and Bahasa Malaysia throughout.

**Non-goals (not in v1)** **[Confirmed]**: custom/made-to-order requests, workshops/bookings, customer reviews, loyalty programme, blog, international shipping, mobile app, courier API integration, marketplace/multi-vendor.

**Anti-goals (failure even if it technically works)** **[Confirmed]**: looks like a generic template; slow on a phone; admin too complicated for him to use alone.

## 3. Users

| User | Needs |
|---|---|
| **Shopper** (Malaysian, mostly on mobile, arrives from Instagram/TikTok/WhatsApp/Google) | Trust the brand fast, see real garments, know size/price/shipping, pay with FPX/e-wallet, no forced account. |
| **Owner (your friend)**, possibly one helper | Add a product with photos and sizes in minutes, see new orders, mark shipped with a tracking number, update pop-up dates, edit story text. Non-technical. |
| **You** (builder/maintainer for the demo) | Simple stack, cheap, replaceable by any WordPress freelancer later. |

## 4. Phases and plan **[Confirmed]**

0. PRD approved (this doc).
1. Design: mockups in FigCraft (MCP server registered; confirm tools load in a new session). Review with you.
2. Build the demo on your laptop (LocalWP), mock payments, placeholder content.
3. You pitch him. No date set yet.
4. If accepted: real content, real payment gateway, hosting, domain, accounts transferred to his name.

Hosting for a shareable demo link (so he can open it on his own phone) is **undecided**: you said "laptop first". A cheap one-month host (roughly RM20–50, unverified) is the likely option later.

## 5. Approaches considered

| | Shopify | **WooCommerce (chosen)** | Payload CMS + Next.js |
|---|---|---|---|
| Demo cost | Free via Partner store | Laptop: free | Free tiers |
| Owner admin | Best | Good, widely known | Good, bespoke |
| FPX/e-wallets | Third-party app + Shopify's extra fee (about 2% on Basic per one vendor source; verify) | Several ready plugins (CHIP, HitPay, toyyibPay, Bayarcash) | Write integration yourself |
| Maintainable by others | Any Shopify freelancer | Any WordPress freelancer | Mostly you |
| Design uniqueness | Theme-limited | Fully custom theme | Fully custom |
| Main downside | Monthly fee + per-sale fee, template feel | Plugin updates and security upkeep | You own all commerce logic |

Chosen: **WooCommerce on WordPress** with a custom theme **[Confirmed]**. Why: cheap hosting, local payment plugins, built-in admin, and any Malaysian WordPress freelancer can maintain it. Shopify remains the fallback if he prefers a monthly fee for zero upkeep. Plain PHP from scratch was rejected (everything built by hand, hard to maintain).

## 6. What competitors do (research summary)

Based on homepage-level review of three sites you supplied plus a few others. Product pages, checkout and fonts were NOT inspected; several well-known Malaysian batik domains were dead or parked. Treat as a thin sample.

- **batik.com.my**: heavy promotions (Buy 2 Get 1), 4.8/5 from 900+ reviews, Men/Women hero split. No visible About/story/blog.
- **batikboutique.com**: richest story content (artisans, sustainability, blog, workshops, corporate orders, loyalty). Diluted by gifts/homeware.
- **kaptenbatik.com.my**: best merchandising and mega-menu, named collections, "Behind the Motif". Only one motif explained.
- **Gérson Batik**: custom vs ready-made explainer, size guide, care PDF, WhatsApp widget.
- **Noor Arfa**: best technique-by-technique craft content; also sells fabric by length and corporate uniforms.

**Gaps we can beat**
1. Nobody clearly explains tulis vs cap vs printed.
2. Motif meanings are almost absent.
3. Payment options shown are cards/Apple Pay/PayPal; I saw no FPX/DuitNow/Touch 'n Go.
4. Raya/CNY order cut-off dates are mostly missing.
5. No one links online shop to physical mall pop-ups.
6. Women's ranges are often the weaker side.

## 7. Scope — v1 features

### 7.1 Storefront
- Home, Men, Women collection pages; filter by size, price, motif; sort.
- Product page: gallery, price (MYR), size selector with live stock, size chart, fabric/care/shipping summary, motif story snippet, WhatsApp share and "Ask on WhatsApp" button.
- "Last piece" label for one-offs; "Sold out" state **[Confirmed stock per size and design]**.
- Cart and single-page checkout.
- Guest checkout by default; optional account (order history, saved address) **[Confirmed]**.

### 7.2 Checkout, payments, shipping
- Demo: **mock gateway** that mimics FPX bank selection and e-wallet screens, clearly labelled "DEMO — no real payment" **[Confirmed]**.
- Production candidates (FPX + e-wallets, per your answer): HitPay, CHIP, Bayarcash, toyyibPay. Card payments omitted for now; cheap to add for international later.
- Caveat: HitPay's own docs say FPX/Touch 'n Go/DuitNow have no sandbox, so real testing needs a verified business account. A registered business (SSM) and business bank account are typically required to go live **[Confirm with friend]**. Fees quoted online conflict; verify with each provider.
- Shipping **[Confirmed]**: flat rate, two zones (Peninsular, Sabah/Sarawak), free over a threshold. Rates and threshold are placeholders (**[My call]**: RM8 / RM15 / free over RM200; confirm with friend).
- Owner enters a tracking number in admin; customer sees it in the order email and order page.

### 7.3 Content pages **[Confirmed sitemap]**
Home · Men · Women · Product · Cart/Checkout · Account (optional) · Find Us · Our Story · What is Batik + Motif Dictionary · Size & Care Guide · Shipping & Returns · Contact · Bulk Order enquiry · Privacy · Terms.

- **Find Us**: list of upcoming pop-ups (mall, city, dates) plus a map; owner edits from admin.
- **What is Batik / Motif Dictionary**: tulis vs cap vs printed explainer (needs his facts); starter motifs: bunga raya, pucuk rebung, awan larat, daun sirih, bunga tanjung (placeholders until he names the motifs he actually draws) **[Confirmed approach]**.
- **Returns** placeholder: 7 days, unworn with tags; made-to-order/sale final **[Confirmed as placeholder]**.
- **Bulk Order**: simple enquiry form that goes to email/WhatsApp.
- **Support**: WhatsApp button first, email backup **[Confirmed]**.

### 7.4 Marketing and growth (because his goal is reach)
- Channels he uses: **Instagram, TikTok, WhatsApp** **[Confirmed]** (Facebook not mentioned; not prioritised).
- Instagram feed strip, TikTok links, WhatsApp share buttons, newsletter signup.
- Good link previews (Open Graph) when shared on WhatsApp/Instagram.
- SEO basics: clean URLs, meta titles/descriptions in both languages, product schema, sitemap.xml.
- Analytics: GA4 plus Meta and TikTok pixels, behind a cookie-consent banner **[My call]**.

### 7.5 Languages
English default, Bahasa Malaysia toggle on every page **[Confirmed]**. I draft both; he corrects in admin. Anything about his own process is marked "to confirm".

### 7.6 Admin (owner experience)
Built on WooCommerce admin, trimmed for a non-technical user **[My call]**:
- A "Shop Manager" role with developer/plugin/theme menus hidden; optional second helper account.
- Add product: title (EN/BM), photos, price, sizes with stock per size, motif tag, last-piece flag.
- Orders list with one-click "Mark shipped + tracking number".
- Custom sections: **Pop-up Events**, **Motifs**, **Story blocks**.
- Target: owner adds a product in under 5 minutes after a 15-minute walkthrough.

## 8. Design direction **[Confirmed: Option B]**

- **Mood**: heritage-modern, earthy and handmade. Warm brown, terracotta, sand, with the wax-resist hand-drawn line as a recurring element.
- **Palette (proposal, contrast to be checked in mockups)**: sand/cream backgrounds, deep sogan brown text, terracotta accent, one indigo secondary.
- **Type**: Fraunces (headlines, OFL, free), Caveat (small handwritten notes, OFL), a clean sans for body (to be chosen; must support Malay/English and be free to use). Paid batik-specific fonts (Batikaya, Hustle Batik, Batik Blend) were found but their licences are unverified, so excluded. Motifs are delivered as SVG patterns, not fonts.
- **Photography**: large, editorial, close-ups of line work; placeholders until real photos exist **[Confirmed]**.
- **Layout**: mobile-first, generous whitespace, motif textures as section dividers and hover states. Homepage sketch: announcement bar, header, hero with Shop Men/Shop Women, two category tiles, new arrivals, motif story, Find Us pop-ups, social strip + email signup, footer with payment icons.
- All brand name, logo and photos are placeholders **[Confirmed]**.

## 9. Technical design (all [My call] unless noted)

- **Stack**: WordPress + WooCommerce **[Confirmed]**, custom theme, MySQL/MariaDB.
- **Local dev**: LocalWP on your laptop **[Confirmed]**.
- **Plugins to evaluate at build time (verify licences/updates)**: a translation plugin (Polylang or TranslatePress), an SEO plugin, a caching/image plugin, a security/2FA plugin, a backup plugin; a small custom plugin for the mock gateway and custom post types.
- **Data model**: Product with size variations and per-variation stock; Order; Customer (optional); custom types: Pop-up Event (mall, city, start/end date, map link), Motif (name, meaning, image), Story block.
- **Payments**: gateway abstraction so the mock can be swapped for HitPay/CHIP/etc. with no theme changes.
- **Security**: automatic minor updates, admin 2FA, backups, no unused plugins.
- **Privacy**: PDPA-aware privacy policy and consent banner; legal page text is placeholder, not legal advice **[Confirm with friend/advisor]**. SST registration: assumed not required at his size; confirm with an accountant.

## 10. Non-functional targets **[My call]**
- Mobile Lighthouse performance ≥ 85 on key pages; images served in modern formats and lazy-loaded.
- WCAG 2.1 AA colour contrast and keyboard navigation.
- Works on current Chrome, Safari (iOS), Samsung Internet, Firefox, Edge.
- Cost: demo RM0 on laptop; optional shareable-demo hosting about RM20–50/month (unverified); production hosting, domain and gateway fees decided only if he accepts.

## 11. Success criteria
Demo (pitch): a full guest checkout works end-to-end in mock mode; owner can add a product, change stock and ship an order himself during the pitch; the homepage and a product page look premium on a phone.
Go-live (later, to be set with him): first online orders, social-driven traffic, newsletter signups, % of orders from outside the states he visits.

## 12. Risks and open items
| Item | Owner | Status |
|---|---|---|
| Is the batik hand-drawn (tulis)? | Friend | Unknown; blocks marketing copy |
| Brand name, logo, photos | Friend | Placeholders for now |
| Signature motifs he actually draws | Friend | Starter list is placeholder |
| Garment list, prices, size charts | Friend | Placeholder (men's shirts; women's tops/dresses) |
| Shipping rates and free-shipping threshold | Friend | Placeholder |
| SSM + business bank account (needed for live payments) | Friend | Unknown |
| Which gateway; real fees | You/Friend | Verify with providers |
| Demo hosting link and pitch date | You | Undecided |
| WooCommerce plugin upkeep burden | You | Mitigate via minimal plugins, updates, backups |
| Claims verified only at homepage level | — | Competitor details, fees and licences unverified |

## 13. Next steps
1. You approve or edit this PRD.
2. Mockups in FigCraft (home, collection, product, cart/checkout, Find Us, motif page, admin sample, mobile and desktop).
3. Implementation plan (task breakdown), then build.
