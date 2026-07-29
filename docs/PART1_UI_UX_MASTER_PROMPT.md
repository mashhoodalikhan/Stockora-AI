# PART 1 — UI/UX MASTER PROMPT
## Enterprise UI Design System · Shopify-Level Theme Marketplace · Premium Storefront Standards

> **Scope:** This document defines the complete UI/UX design language, component architecture, visual system, and interaction rules for the Stockora Enterprise Storefront Platform. Every AI code generation session MUST read and strictly follow this document before writing a single line of HTML, CSS, or JavaScript.

---

## 0. PRIME DIRECTIVES (Read First, Enforce Always)

1. **Bootstrap is FORBIDDEN.** Do not import, reference, or class-hint Bootstrap anywhere in store-facing output. The design system is 100% custom CSS.
2. **No CDN UI Frameworks** on storefront — no Tailwind, no Bulma, no UIkit. Only Google Fonts, Bootstrap Icons (icon font only), and purpose-built CDN libraries (SortableJS, CodeMirror, Chart.js) are permitted.
3. **Every theme must have a unique design language** — not a colour swap. Different grid systems, different typography scales, different hero patterns, different card shapes, different interaction signatures.
4. **Dark-first** — all themes default to dark unless the theme is explicitly a light (e.g. Nordic Home, Minimal Zen light variant). Light themes must still pass WCAG AA contrast.
5. **No inline styles for layout** — layout is driven by CSS custom properties (`--var`) and semantic class names only. Inline style is permitted only for dynamic theme tokens injected from PHP.
6. **Every pixel must have intent** — no filler divs, no decorative-only wrappers, no `<div class="wrapper"><div class="inner"><div class="container">` chains.
7. **Accessibility is non-negotiable** — every interactive element has `aria-label`, `role`, `:focus-visible` ring, keyboard navigation support.
8. **Performance contract:** no render-blocking CSS above the fold except the critical inlined theme token block. All fonts load via `<link rel="preconnect">` + `display=swap`. All hero images have `loading="eager"` + `fetchpriority="high"`. Everything below fold is `loading="lazy"`.

---

## 1. DESIGN TOKEN SYSTEM (CSS Custom Properties)

Every theme injects a token block in `<head>` via PHP. The AI must never hardcode hex values in component CSS — only reference tokens.

```css
:root {
  /* ── Surface Tokens ── */
  --bg:          /* page background */;
  --card:        /* card/panel surface */;
  --card2:       /* elevated card (second layer) */;
  --nav-bg:      /* navigation background */;
  --overlay:     /* modal/drawer overlay */;

  /* ── Brand Tokens ── */
  --acc:         /* primary accent */;
  --acc2:        /* secondary accent / gradient end */;
  --acc-hover:   /* accent hover state — darken 8% */;
  --acc-muted:   /* accent at 12% opacity — for badges, backgrounds */;

  /* ── Typography Tokens ── */
  --txt:         /* primary text */;
  --txt2:        /* secondary text (55% opacity equivalent) */;
  --txt3:        /* tertiary / placeholder (25% opacity) */;
  --font:        /* font stack — theme-specific */;
  --font-head:   /* heading font stack (may differ from body) */;

  /* ── Border & Depth ── */
  --border:      /* default border colour */;
  --border2:     /* accent-tinted border */;
  --shadow-sm:   0 2px 8px rgba(0,0,0,.28);
  --shadow:      0 8px 32px rgba(0,0,0,.45);
  --shadow-lg:   0 20px 60px rgba(0,0,0,.6);

  /* ── Spatial Scale ── */
  --radius:      /* card border-radius — 12px to 24px per theme */;
  --radius-sm:   /* small elements — 6px to 12px */;
  --radius-pill: 9999px;

  /* ── Layout Tokens ── */
  --nav-h:       64px;
  --cart-w:      400px;
  --max-w:       1320px;
  --grid-cols:   /* product grid — resolved from PHP */;

  /* ── Hero Tokens ── */
  --hero-from:   /* hero gradient start */;
  --hero-to:     /* hero gradient end */;
  --hero-h:      /* hero height — 480px to 100vh depending on theme */;
}
```

**Token Resolution Rules:**
- `--acc-hover` = `color-mix(in srgb, var(--acc) 88%, #000)`
- `--acc-muted` = `color-mix(in srgb, var(--acc) 12%, transparent)`
- `--card2` = `color-mix(in srgb, var(--card) 85%, #fff)`
- `--overlay` = `rgba(0,0,0,.72)`

---

## 2. TYPOGRAPHY SYSTEM

### 2.1 Type Scale
```
Display XL : clamp(2.8rem, 6vw, 5rem)   — Hero headlines
Display LG : clamp(2rem, 4vw, 3.2rem)   — Page titles
Heading 1  : clamp(1.5rem, 3vw, 2.2rem) — Section heads
Heading 2  : clamp(1.25rem, 2.2vw, 1.6rem)
Heading 3  : 1.15rem
Body LG    : 1rem     / line-height: 1.7
Body       : 0.9375rem / line-height: 1.65
Body SM    : 0.875rem / line-height: 1.6
Caption    : 0.75rem  / line-height: 1.5
Micro      : 0.6875rem / line-height: 1.4
```

### 2.2 Font Pairings Per Theme Category
| Theme Category | Body Font | Heading Font | Character |
|---|---|---|---|
| Luxury / Fashion | Cormorant Garamond | Bodoni Moda | Editorial serif gravitas |
| Tech / Electronics | Space Grotesk | Inter | Geometric precision |
| Furniture / Home | Nunito | Playfair Display | Warm editorial |
| Beauty / Cosmetics | DM Sans | Cormorant | Soft contemporary |
| Restaurant / Food | Lora | Playfair Display | Warm literary |
| Medical / Pharmacy | Inter | Roboto | Clinical trust |
| Sports / Fitness | Barlow Condensed | Oswald | Athletic power |
| Books / Literary | Merriweather | Libre Baskerville | Classic print |
| Kids | Nunito | Nunito | Round, joyful |
| Digital / SaaS | JetBrains Mono (code) | Inter | Developer precision |
| Minimal | Inter | Inter (weight variation only) | Restraint |
| Enterprise | Inter | Inter | Corporate clarity |

### 2.3 Typography Rules
- **Line length:** `max-width: 72ch` on body copy blocks
- **Heading tracking:** `letter-spacing: -0.03em` for Display, `-0.015em` for H1/H2
- **Weight contrast:** Never use two weights within 100 of each other in the same visual group
- **Optical sizing:** Use `font-optical-sizing: auto` on variable fonts
- **No mixed-case abuse:** UPPERCASE is reserved for labels, captions, and nav items only — never for body copy or product names

---

## 3. COLOR SYSTEM

### 3.1 Colour Architecture
Each theme defines exactly **5 colour roles**:
1. **Background** — darkest surface, page canvas
2. **Card** — elevated surface, product cards, panels
3. **Accent Primary** — CTAs, links, highlights, selected states
4. **Accent Secondary** — gradients, badges, hover states
5. **Text Base** — primary readable content

### 3.2 Contrast Requirements
- Body text on card: minimum **4.5:1** (WCAG AA)
- Large text on background: minimum **3:1**
- CTA button text on accent: minimum **4.5:1**
- Placeholder text: minimum **3:1**
- Focus ring: **3:1** against adjacent colours

### 3.3 Colour Hierarchy Rules
```
Page hierarchy:
--bg (lowest) → --card → --card2 → --acc-muted → --acc (highest)

Never:
× Place --acc on --acc2 background
× Use --txt3 for interactive labels
× Use pure #000 or #fff — use themed tokens
× Use more than 3 accent colours in one component
```

### 3.4 Theme Signature Palettes (25 themes)

| Theme | Primary BG | Accent | Signature |
|---|---|---|---|
| Luxury Fashion | `#0d0520` | `#C4B5FD` | Monochrome-violet editorial |
| Premium Boutique | `#0f1724` | `#F472B6` | Pastel-on-navy feminine |
| Streetwear Hub | `#0a0a0a` | `#22D3EE` | Concrete-black electric |
| Tech Pro | `#071628` | `#06B6D4` | Deep navy, cyan technical |
| Gadget Hub | `#06101c` | `#38BDF8` | Midnight-sky app-store |
| Nordic Home | `#1a1510` | `#D4B896` | Birch-warm Scandinavian |
| Interior Studio | `#0e0a18` | `#C084FC` | Dark velvet jewel |
| Diamond Jewels | `#0a0800` | `#D4AF37` | Pure black gold |
| Silver Craft | `#0a0e18` | `#94A3B8` | Moonlit silver artisan |
| Glow Beauty | `#120615` | `#F9A8D4` | Rose-black cosmetic |
| Natural Wellness | `#081208` | `#6EE7B7` | Forest botanical |
| Bistro Dark | `#0e0805` | `#D97706` | Walnut amber dining |
| Café Vibes | `#100806` | `#C2956C` | Coffee roast warm |
| Sweet Bakery | `#120810` | `#F472B6` | Pastel-pink confection |
| Pharma Care | `#030e18` | `#38BDF8` | Clinical-clean medical |
| Sport Zone | `#050505` | `#22D3EE` | Black electric sports |
| Page Turner | `#100c05` | `#D97706` | Warm amber literary |
| Kiddoland | `#080614` | `#A78BFA` | Violet-pastel joy |
| Digital Depot | `#040812` | `#6366F1` | Indigo SaaS dark |
| Obsidian Luxury | `#020202` | `#D4AF37` | Obsidian 24K gold |
| Fresh Market | `#041808` | `#22C55E` | Green-fresh grocery |
| Minimal Zen | `#050608` | `#A0AEC0` | Void grey minimal |
| Metro Store | `#060e1c` | `#6366F1` | Navy indigo universal |
| Neon City | `#080818` | `#F0ABFC` | Cyberpunk neon |
| Enterprise X | `#020812` | `#2563EB` | Corporate deep blue |

---

## 4. COMPONENT DESIGN LANGUAGE

### 4.1 Product Card System

Every product card follows the **5-layer stack**:
```
Layer 1: Card container        — background, border-radius, overflow:hidden
Layer 2: Image wrapper         — aspect-ratio lock (1/1, 4/3, or 3/4 per theme)
Layer 3: Image                 — object-fit:cover, lazy-load, placeholder
Layer 4: Overlay bar           — hover-reveal quick actions (wishlist, compare, quick view)
Layer 5: Info panel            — name, price, rating, CTA
```

**Card States:**
- Default — resting state with subtle border
- Hover — box-shadow lift + image scale(1.04) + overlay bar reveals
- Sold Out — image desaturated 40%, "Sold Out" badge, CTA disabled
- Sale — red diagonal badge top-right, original price struck through
- New — accent-colour dot badge
- Featured — card2 background, slightly larger, full-width span on certain grids

**Quick Action Bar (on image hover):**
```html
<div class="card-actions" role="toolbar" aria-label="Product actions">
  <button aria-label="Add to wishlist" class="ca-btn wishlist-btn" data-id="...">
    <i class="bi bi-heart"></i>
  </button>
  <button aria-label="Quick view" class="ca-btn quick-view-btn" data-id="...">
    <i class="bi bi-eye"></i>
  </button>
  <button aria-label="Add to compare" class="ca-btn compare-btn" data-id="...">
    <i class="bi bi-arrow-left-right"></i>
  </button>
</div>
```

### 4.2 Button System
```
Tier 1 — Primary CTA:
  background: var(--acc)
  color: determined by --is_light flag
  padding: .75rem 1.5rem
  border-radius: var(--radius-sm)
  font-weight: 700
  transition: box-shadow .18s, transform .12s

Tier 2 — Secondary:
  background: var(--acc-muted)
  color: var(--acc)
  border: 1px solid color-mix(in srgb, var(--acc) 28%, transparent)

Tier 3 — Ghost:
  background: transparent
  border: 1px solid var(--border)
  color: var(--txt2)

Tier 4 — Icon-only:
  width: 38px; height: 38px
  border-radius: var(--radius-sm)
  border: 1px solid var(--border)

States:
  :hover   → transform: translateY(-1px); box-shadow: var(--shadow-sm)
  :active  → transform: translateY(0); box-shadow: none
  :focus-visible → outline: 2px solid var(--acc); outline-offset: 3px
  :disabled → opacity: .4; cursor: not-allowed; pointer-events: none
```

### 4.3 Input / Form System
```css
.store-input {
  background: var(--card2);
  border: 1.5px solid var(--border);
  border-radius: var(--radius-sm);
  color: var(--txt);
  padding: .65rem 1rem;
  font-size: .9rem;
  transition: border-color .18s, box-shadow .18s;
}
.store-input:focus {
  border-color: var(--acc);
  box-shadow: 0 0 0 3px var(--acc-muted);
  outline: none;
}
.store-input::placeholder { color: var(--txt3); }
```

### 4.4 Badge System
```
Size SM (18px height): category tags, metadata
Size MD (22px height): NEW, SALE, HOT, FEATURED
Size LG (28px height): ACTIVE THEME, AI PICK, BEST SELLER

Badge Variants:
  accent  — background: --acc-muted, color: --acc, border: --acc at 20%
  success — #22c55e palette
  warning — #f59e0b palette
  error   — #ef4444 palette
  info    — #38bdf8 palette
  dark    — rgba(0,0,0,.4) backdrop
```

---

## 5. NAVIGATION SYSTEM

### 5.1 Primary Navigation Architecture
```
<nav class="store-nav" role="navigation" aria-label="Main navigation">
  ├── .nav-brand      — Logo + Store Name
  ├── .nav-menu       — Category links + Mega Menu trigger
  ├── .nav-search     — Inline expandable search
  └── .nav-actions    — Wishlist count, Compare count, Cart count
</nav>
```

**Nav Rules:**
- Height: `var(--nav-h)` = 64px default (56px mobile)
- Background: `var(--nav-bg)` with `backdrop-filter: blur(16px) saturate(1.4)`
- Position: `sticky top: 0; z-index: 1000`
- Scroll > 20px: add `box-shadow: var(--shadow-sm)` + slight background opacify
- Active link: accent colour + 2px bottom border
- Mobile: hamburger → full-screen slide-in drawer

### 5.2 Mega Menu System
Trigger: hover on category with sub-items (desktop) / tap (mobile)

```
Mega Menu Panel:
  ├── Column 1: Sub-categories list
  ├── Column 2: Featured products (2 cards)
  ├── Column 3: Promotional banner (theme-styled)
  └── Footer row: "View All" CTA

Rules:
  - Max 4 columns, 3 on medium screens
  - Opens on hover with 80ms delay (prevents accidental opening)
  - CSS transition: opacity .22s + translateY(-8px→0)
  - ARIA: aria-haspopup="true", aria-expanded, aria-controls
  - Keyboard: Arrow keys navigate, Escape closes, Tab traps
```

### 5.3 Mobile Navigation
```
Hamburger → Full-screen drawer (not sidebar — full coverage on mobile)
  ├── Store branding at top
  ├── Search bar
  ├── Category accordion (expandable)
  ├── Account / Wishlist / Orders links
  └── Social links at bottom

Drawer rules:
  - transition: transform .28s cubic-bezier(.4,0,.2,1)
  - Closes on: Escape, overlay tap, close button
  - Body scroll locked while open
  - Focus trapped inside drawer
```

---

## 6. HERO SECTION SYSTEM

### 6.1 Hero Variants
Each theme selects one of these hero patterns. The PHP setting `store_hero_style` drives the active variant.

**1. `gradient`** — Full-bleed gradient with text overlay
```
Height: var(--hero-h) [580px default]
Background: linear-gradient(135deg, var(--hero-from) 0%, var(--hero-to) 100%)
Text: centered or left-aligned
CTA: two buttons (Shop Now + View Catalog)
```

**2. `split`** — Left text, right image (50/50 or 55/45)
```
Height: 520px
Left: headline + tagline + CTA stack
Right: hero image with corner accent shape
Mobile: stacks vertically, image above text
```

**3. `full-bleed`** — Image fills entire viewport width, text overlays
```
Height: clamp(480px, 60vh, 720px)
Image: object-fit:cover, fetchpriority:high
Overlay: linear-gradient (bottom-up, 72% opacity)
Text: bottom-left or bottom-center
```

**4. `cinematic`** — Video background (muted autoplay loop), text overlay
```
Fallback: static image if video fails to load
Text: centered, large display font
Overlay: rgba mask
CTA: single prominent button
```

**5. `editorial`** — Magazine-layout asymmetric grid (Luxury Fashion, Premium Boutique)
```
Grid: 7-5 column split
Left 7: headline in giant serif, subtext, CTA
Right 5: product image stack (3 images staggered)
```

**6. `minimal`** — Ultra-clean, text-only or near-text-only
```
Background: --bg only
Text: centred display headline
CTA: ghost button or underline link
Zero decorative elements
```

### 6.2 Hero Content Rules
- Headline: `clamp(2.2rem, 5vw, 4.2rem)`, weight 800–900
- Subhead: `clamp(1rem, 2vw, 1.3rem)`, weight 400
- Max text width: 640px
- CTA stack gap: `1rem`
- Announcement bar (if enabled): sits above nav, accent background, dismissable

---

## 7. SEARCH SYSTEM

### 7.1 Search Architecture
```
States:
  Collapsed — icon button in nav
  Expanded  — full-width bar slides in (nav-width)
  Results   — floating panel below bar (max-height: 480px, overflow-y: auto)
  Empty     — "No results for X" + suggested categories

Result item anatomy:
  ├── Product thumbnail (48×48, border-radius)
  ├── Product name (bold, matched term highlighted)
  ├── Category label
  ├── Price
  └── "View" arrow CTA

Keyboard behaviour:
  Arrow ↓ / ↑ navigates results
  Enter → navigates to product
  Escape → collapses search
  "/" global shortcut → opens search (desktop)
```

### 7.2 Search Panel CSS
```css
.search-panel {
  position: absolute;
  top: calc(var(--nav-h) + 4px);
  left: 0; right: 0;
  background: var(--card);
  border: 1px solid var(--border);
  border-top: none;
  border-radius: 0 0 var(--radius) var(--radius);
  box-shadow: var(--shadow);
  overflow: hidden;
  animation: slideDown .18s ease;
}
```

---

## 8. PRODUCT PAGE DESIGN

### 8.1 Product Page Layout
```
Desktop (≥1024px):
  ├── Column A (55%): Image gallery
  │     ├── Main image (aspect-ratio: 1/1 or 4/5)
  │     ├── Thumbnails row (horizontal scroll)
  │     └── Zoom trigger on hover
  └── Column B (45%): Product info
        ├── Breadcrumb
        ├── Category badge
        ├── Product name (H1)
        ├── Rating row (stars + count + "Write Review")
        ├── Price block (current + original + savings %)
        ├── Short description (3 lines max, "Read more" expander)
        ├── Variant selectors (colour swatches / size pills)
        ├── Quantity stepper
        ├── CTA group (Add to Cart + Wishlist + Compare)
        ├── Trust badges row (Secure, Returns, Shipping)
        └── Accordion (Description, Specs, Reviews, Shipping)

Mobile:
  ├── Full-width image carousel (swipe-enabled)
  ├── Sticky bottom bar: price + ATC button
  └── All info below the fold (stacked)
```

### 8.2 Product Gallery Rules
- Main image: WebP with JPEG fallback, max 1200px wide
- Thumbnails: 80×80, `object-fit:cover`, border on active
- Zoom: CSS `transform: scale(2)` on hover at cursor position
- Mobile swipe: touch events, `overflow-x: scroll` with `scroll-snap-type: x mandatory`

---

## 9. COLLECTION / CATEGORY PAGE

### 9.1 Page Layout
```
├── Collection Hero (theme-styled banner with name + count)
├── Filter Sidebar (desktop) / Filter Drawer (mobile)
│     ├── Category tree
│     ├── Price range (dual-handle slider)
│     ├── Ratings filter (star checkboxes)
│     └── Attribute filters (colour, size, brand)
├── Sort Bar (results count + sort dropdown + view toggle)
└── Product Grid (fluid responsive)
```

### 9.2 Grid Rules
```
4 columns:  ≥1200px — repeat(4, 1fr)
3 columns:  ≥900px  — repeat(3, 1fr)
2 columns:  ≥540px  — repeat(2, 1fr)
1 column:   <540px  — 1fr

Gap: clamp(12px, 2vw, 24px)
```

### 9.3 Filter System
```css
/* Price Range Slider */
.price-slider {
  appearance: none;
  height: 4px;
  background: linear-gradient(to right, var(--acc) 0%, var(--acc) var(--low), var(--border) var(--low), var(--border) var(--high), var(--acc) var(--high), var(--acc) 100%);
}
```

---

## 10. WISHLIST & COMPARE SYSTEMS

### 10.1 Wishlist
- Stored in `localStorage` (guest) + `settings` table (logged in)
- Count bubble on nav icon (animated on add)
- Add: heart icon fills with animation on click (scale 1→1.4→1)
- Wishlist page: same product card grid with "Move to Cart" CTA

### 10.2 Compare
- Max 4 products simultaneously
- Floating compare bar (bottom of viewport) when ≥2 items selected
- Compare table: product columns, spec rows, value cells, highlighted winner

---

## 11. ANIMATION & MOTION RULES

### 11.1 Duration Scale
```
Instant : 0ms    — State resets (CSS only)
Fast    : 80ms   — Button press feedback
Normal  : 180ms  — Hover transitions, reveals
Medium  : 280ms  — Drawer open/close, modal show
Slow    : 420ms  — Page transitions, hero reveals
```

### 11.2 Easing Library
```css
--ease-out  : cubic-bezier(0.16, 1, 0.3, 1)    /* Spring-feel exits */
--ease-in   : cubic-bezier(0.4, 0, 1, 1)        /* Entries */
--ease-std  : cubic-bezier(0.4, 0, 0.2, 1)      /* Standard Material */
--ease-spring: cubic-bezier(0.34, 1.56, 0.64, 1) /* Bouncy CTAs */
```

### 11.3 Animation Rules
- **Never animate layout properties** (width, height, top, left, margin) — only `transform` and `opacity`
- **Respect `prefers-reduced-motion`**: all non-essential animations disable
- **No infinite loops** in production UI — only loaders and explicit video
- **Cart add animation**: product image flies to cart icon (getBoundingClientRect + fixed clone)
- **Stagger effect**: product cards animate in with 40ms delay between each (IntersectionObserver)

```css
@keyframes fadeUp {
  from { opacity: 0; transform: translateY(20px); }
  to   { opacity: 1; transform: translateY(0); }
}
@media (prefers-reduced-motion: reduce) {
  *, *::before, *::after {
    animation-duration: .01ms !important;
    transition-duration: .01ms !important;
  }
}
```

---

## 12. HEADER & FOOTER DESIGN

### 12.1 Header Architecture
```
<header class="store-header" role="banner">
  ├── Announcement Bar (optional, dismissable, accent bg)
  └── <nav class="store-nav">
        ├── .nav-logo      (image or text logo)
        ├── .nav-links     (primary categories)
        ├── .nav-search    (expandable)
        └── .nav-actions   (wishlist | compare | cart | account)
```

### 12.2 Footer Architecture
```
<footer class="store-footer" role="contentinfo">
  ├── .footer-main (grid: 4 cols desktop, 2 tablet, 1 mobile)
  │     ├── Brand column: logo, description, social links
  │     ├── Shop column: category links
  │     ├── Help column: policies, contact, FAQ
  │     └── Contact column: phone, email, address, hours
  ├── .footer-newsletter (email signup if enabled)
  └── .footer-bottom
        ├── Copyright text
        ├── Payment icons
        └── Policy links

Footer Rules:
  - Background: slightly lighter than --bg or same (never darker)
  - Top border: 1px solid var(--border)
  - Links: var(--txt2), hover: var(--acc)
  - Social icons: 36×36 pill buttons
```

---

## 13. CSS ARCHITECTURE RULES

### 13.1 CSS Class Naming Convention
```
BEM-inspired but simplified:
  .block          — Component root
  .block__element — Child element
  .block--modifier— State or variant

Examples:
  .product-card
  .product-card__image
  .product-card__info
  .product-card__price
  .product-card--featured
  .product-card--sold-out

Utility prefixes (single-use):
  .is-*   — State (is-active, is-loading, is-open)
  .has-*  — Contains something (has-badge, has-video)
  .js-*   — JavaScript hooks only (never styled)
```

### 13.2 CSS File Structure
```
1. :root tokens           — Theme custom properties
2. Reset & Base           — Minimal browser reset
3. Typography             — Type scale, font-face
4. Layout primitives      — Grid, flex helpers
5. Navigation             — Header, mega menu, mobile nav
6. Hero                   — All hero variants
7. Product Cards          — Base + modifiers
8. Collection Page        — Grid, filters, sort
9. Product Page           — Gallery, info, variants
10. Cart / Checkout       — Sidebar cart, checkout form
11. Modals & Overlays     — Base modal system
12. Wishlist / Compare    — Floating bars, pages
13. Footer                — Footer grid, newsletter
14. Utilities             — Single-purpose helpers
15. Theme overrides       — Per-theme design language rules
16. Responsive            — Mobile-first breakpoints
17. Dark mode variants    — Explicit dark mode patches
18. Animations            — Keyframes, transition helpers
19. Print                 — Print-friendly rules
```

### 13.3 Specificity Rules
```
Max specificity: 2 classes (0,2,0)
Never use !important except:
  - Utility classes
  - Accessibility overrides
  - Third-party resets
Never use ID selectors in component CSS
```

---

## 14. RESPONSIVE DESIGN RULES

### 14.1 Breakpoints
```
xs  : <480px    — Single column, stacked layout
sm  : 480-767px — 2-column grids, compact nav
md  : 768-1023px — Tablet, condensed nav, sidebar collapses
lg  : 1024-1279px — Desktop baseline
xl  : 1280-1535px — Wide desktop
2xl : ≥1536px   — Ultra-wide, max-width container
```

### 14.2 Mobile-First Rule
All base CSS is written for mobile. Desktop enhancements use `@media (min-width: N)`.

```css
/* CORRECT */
.product-grid { grid-template-columns: 1fr; }
@media (min-width: 540px) { .product-grid { grid-template-columns: repeat(2, 1fr); } }
@media (min-width: 1024px) { .product-grid { grid-template-columns: repeat(4, 1fr); } }

/* WRONG — desktop-first */
.product-grid { grid-template-columns: repeat(4, 1fr); }
@media (max-width: 540px) { ... }
```

### 14.3 Touch Targets
- Minimum 44×44px tap target on all interactive elements
- On mobile, CTA buttons: full-width (`width: 100%`)
- Sticky add-to-cart bar on product page (mobile only)

---

## 15. THEME MARKETPLACE UI RULES

### 15.1 Theme Card Anatomy
```
┌─────────────────────────────┐
│  [PREVIEW AREA — 260px]      │  ← Unique per-theme mock (not screenshot)
│  Browser chrome mock         │
│  [BADGE: Active/Popular/New] │
│  [FAV BUTTON top-right]      │
│                              │
│  [HOVER OVERLAY]             │
│    [Install] [Preview] [♥]   │
└─────────────────────────────┘
│ Name         v2.1.0          │
│ 👗 Fashion · Boutique        │
│ Description (2 lines)        │
│ [●][●][●][●][●] swatches     │
│ [R][S][A][D] badges          │
│ Developer  · Downloads       │
│ Updated    · Version         │
│ ★★★★★ 4.9  (142 reviews)    │
│ [Install]  [▶] [ℹ] [⧉]      │
└─────────────────────────────┘
```

### 15.2 Preview Area Rules
- Each theme's preview is a **generative CSS mock** — NOT a screenshot
- Must visually represent the theme's actual colour palette and layout style
- Uses `::before`, `::after`, and multiple `div` layers to simulate storefront anatomy
- Must be unique per theme (different grid shapes, different header silhouettes)

### 15.3 Filter Bar Rules
```
Pills: All | Fashion | Electronics | Furniture | ...
Search: Instant filter as user types (no debounce delay on short strings)
Sort: Popular | Highest Rated | Most Installed | Newest
View: Grid (3-4 col) | List (1 col with wider preview)
```

---

## 16. ACCESSIBILITY RULES

### 16.1 Required ARIA Attributes
```
Navigation: role="navigation", aria-label="Main navigation"
Search: role="search", aria-label="Search products"
Cart: aria-live="polite" for count updates
Modal: role="dialog", aria-modal="true", aria-labelledby
Product grid: role="list", each card role="listitem"
Prices: aria-label="Price: Rs 1,200" (screen reader friendly)
Images: alt text always present, decorative images alt=""
Buttons: aria-label if icon-only
```

### 16.2 Keyboard Navigation
- Tab order follows visual reading order
- All modals trap focus while open
- Mega menu navigable with arrow keys
- ESC closes any open overlay/modal/drawer
- Search opens with `/` key (desktop)

### 16.3 Colour Blind Safe
- Never rely on colour alone to convey meaning
- Sale badges have text ("SALE") not just red colour
- Error states have icon + text, not just red border

---

## 17. PERFORMANCE RULES

### 17.1 Critical Rendering Path
```
<head> order:
1. <meta charset> + <viewport>
2. <title> + SEO meta
3. <link rel="preconnect"> for fonts
4. <style> — Inlined critical CSS (theme tokens + nav + hero)
5. <link rel="preload"> for hero image
6. <link rel="stylesheet"> — Main CSS (deferred if possible)
```

### 17.2 Image Rules
- Format: WebP primary, JPEG fallback via `<picture>`
- Above fold (hero): `loading="eager"` + `fetchpriority="high"`
- Below fold: `loading="lazy"` + `decoding="async"`
- Product thumbnails: max 400×400px
- Hero: max 1920×800px
- Always specify `width` + `height` to prevent CLS

### 17.3 JavaScript Rules
- No blocking `<script>` in `<head>`
- All scripts at end of `<body>` or `defer`/`async`
- Event delegation for dynamic content (no per-card listeners)
- Debounce search input: 120ms
- Throttle scroll handlers: 16ms (rAF)
- No jQuery — vanilla ES6+
- `fetch()` not `XMLHttpRequest`

---

## 18. ANTI-PATTERNS & FORBIDDEN PATTERNS

### 18.1 Forbidden CSS
```
× Bootstrap classes (col-*, row, container-fluid, btn-primary, etc.)
× !important outside utility/accessibility context
× px-only font sizes (use clamp() or rem)
× float-based layouts
× position: absolute for primary layout
× z-index > 9999 (use layering system: 1-10 content, 100 sticky, 1000 nav, 9000 modal, 9999 toast)
```

### 18.2 Forbidden HTML
```
× <div class="row"><div class="col-md-6"> — Bootstrap grid
× <table> for layout
× <br> for spacing (use margin/padding)
× Multiple consecutive <div> wrappers with no semantic role
× Empty <alt> on product images
× onclick="..." inline handlers (use data-* + addEventListener)
```

### 18.3 Forbidden JavaScript
```
× document.write()
× innerHTML for user-generated content (use textContent or sanitize)
× Global variable pollution (wrap in IIFE or ES6 modules)
× Synchronous XHR
× alert() / confirm() for UI (use custom modal)
× jQuery (no CDN inclusion)
```

---

## 19. SHOPIFY-PARITY RULES

The storefront must meet or exceed these Shopify-standard experiences:

| Feature | Shopify Standard | Stockora Requirement |
|---|---|---|
| Hero | Full-bleed, responsive | ✅ 6 hero variants |
| Product zoom | Hover zoom | ✅ CSS transform zoom |
| Quick view | Modal product panel | ✅ AJAX modal |
| Sticky cart | Slide-in panel | ✅ Full cart sidebar |
| Search | Predictive search | ✅ AJAX instant search |
| Mobile nav | Full-screen drawer | ✅ Animated drawer |
| Loading states | Skeleton screens | ✅ CSS skeleton animation |
| Trust badges | Customizable | ✅ SVG badge row |
| Social proof | Reviews, ratings | ✅ Star system |
| Announcement bar | Dismissable | ✅ LocalStorage dismiss |

---

## 20. DESIGN QUALITY CHECKLIST

Before marking any storefront UI as complete, verify every item:

- [ ] All design tokens used (no hardcoded hex values in component CSS)
- [ ] Dark theme tested with contrast checker (all text ≥4.5:1)
- [ ] Mobile tested at 375px, 390px, 430px viewport widths
- [ ] Hover states on all interactive elements
- [ ] Focus-visible rings on all interactive elements
- [ ] Loading states for all async content (skeleton or spinner)
- [ ] Empty states for cart, wishlist, search, category (0 products)
- [ ] Error states for failed API calls
- [ ] Announcement bar dismisses and stays dismissed (localStorage)
- [ ] Mega menu opens/closes correctly with keyboard
- [ ] Cart count badge updates without page reload
- [ ] All images have alt text
- [ ] No horizontal scroll at any viewport width
- [ ] CLS score: no layout shifts after initial load
- [ ] Page title, meta description, OG tags present
- [ ] No console errors in production mode

---

*End of Part 1 — UI/UX Master Prompt*
*Word count: ~4,800 words*
