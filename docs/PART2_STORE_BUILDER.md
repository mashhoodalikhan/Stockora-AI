# PART 2 — LIVE STORE BUILDER
## Drag & Drop Builder · Monaco Editor · Full Page Control · Enterprise Visual Composer

> **Scope:** This document defines the complete architecture, UI specification, data model, and AI generation rules for the Stockora Live Store Builder. Every builder UI, page editor, section component, widget, and code editor panel must conform to these specifications exactly. Read before generating any builder-related code.

---

## 0. BUILDER PRIME DIRECTIVES

1. **Single-file compiled output** — The builder compiles each page into a single HTML blob stored in the `pages` table. No external CSS/JS dependencies are injected into the compiled output (theme tokens come from `store.php`).
2. **Theme-agnostic sections** — Every section/block built in the builder inherits the active theme's tokens (`--acc`, `--bg`, `--txt`, etc.). Hardcoded colours in builder output are FORBIDDEN.
3. **Monaco Editor (not CodeMirror)** — All custom code editors in the builder use Monaco Editor (VS Code engine) for HTML, CSS, and JavaScript. CodeMirror was used in the earlier customizer; the full builder uses Monaco.
4. **Undo/Redo stack** — Every action in the builder is reversible with Ctrl+Z / Ctrl+Y, 50 levels deep.
5. **Live preview is always in sync** — The right-panel iframe refreshes within 300ms of any change. Debounce: 200ms.
6. **Drag & Drop uses SortableJS** — Every sortable area (section list, widget tray, menu items) uses SortableJS with `animation: 180` and ghost class styling.
7. **Auto-save every 30 seconds** — Builder auto-saves to DB. Dirty indicator shows unsaved changes.
8. **No Bootstrap in builder output** — Builder-generated HTML uses Stockora's own CSS class system.

---

## 1. BUILDER ARCHITECTURE OVERVIEW

### 1.1 System Components

```
Store Builder System:
  ├── store_builder.php       — Main builder shell (PHP auth + data loader)
  ├── builder/
  │     ├── engine.js         — Builder state machine + event bus
  │     ├── canvas.js         — Live preview iframe controller
  │     ├── sections.js       — Section registry + renderer
  │     ├── blocks.js         — Block definitions
  │     ├── widgets.js        — Widget instances
  │     ├── drag-drop.js      — SortableJS integration
  │     ├── history.js        — Undo/redo stack
  │     ├── code-editor.js    — Monaco Editor wrapper
  │     ├── menu-builder.js   — Navigation builder
  │     └── export.js         — Page compile + save
  └── builder_ajax.php        — All AJAX endpoints
```

### 1.2 Database Schema

```sql
-- Pages table
CREATE TABLE pages (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  shop_id       INT NOT NULL,
  slug          VARCHAR(255) NOT NULL,
  title         VARCHAR(255) NOT NULL,
  meta_desc     TEXT,
  page_type     ENUM('home','product','category','custom','landing','blog','contact','faq') DEFAULT 'custom',
  template      VARCHAR(100) DEFAULT 'blank',
  sections_json LONGTEXT,      -- JSON array of section objects
  compiled_html LONGTEXT,      -- Pre-compiled output HTML
  custom_css    TEXT,
  custom_js     TEXT,
  custom_head   TEXT,
  status        ENUM('published','draft','archived') DEFAULT 'draft',
  og_title      VARCHAR(255),
  og_desc       TEXT,
  og_image      VARCHAR(500),
  schema_json   TEXT,
  sort_order    INT DEFAULT 0,
  views         INT DEFAULT 0,
  created_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY unique_slug (shop_id, slug)
);

-- Menu (navigation) items
CREATE TABLE menus (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  shop_id     INT NOT NULL,
  menu_key    VARCHAR(100) NOT NULL,   -- 'header', 'footer', 'mobile'
  label       VARCHAR(255) NOT NULL,
  url         VARCHAR(500) NOT NULL,
  parent_id   INT DEFAULT NULL,
  sort_order  INT DEFAULT 0,
  target      ENUM('_self','_blank') DEFAULT '_self',
  icon        VARCHAR(100),            -- Bootstrap icon class
  badge       VARCHAR(80),
  badge_color VARCHAR(30),
  mega_menu   TINYINT DEFAULT 0,
  mega_cols   INT DEFAULT 3,
  mega_json   TEXT,                    -- Mega menu column config
  is_active   TINYINT DEFAULT 1,
  created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Builder templates (saved section presets)
CREATE TABLE builder_templates (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  shop_id     INT,                     -- NULL = global system template
  name        VARCHAR(255),
  category    VARCHAR(100),
  thumbnail   VARCHAR(500),
  sections_json LONGTEXT,
  is_system   TINYINT DEFAULT 0,
  downloads   INT DEFAULT 0,
  created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Popups
CREATE TABLE popups (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  shop_id     INT NOT NULL,
  name        VARCHAR(255),
  trigger     ENUM('time','scroll','exit_intent','click') DEFAULT 'time',
  trigger_val VARCHAR(100),
  content_json TEXT,
  custom_css  TEXT,
  targeting   TEXT,                    -- JSON: pages, devices, schedule
  status      TINYINT DEFAULT 0,
  created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
);
```

---

## 2. BUILDER SHELL LAYOUT

### 2.1 Three-Panel Layout
```
┌────────────────────────────────────────────────────────────────────┐
│  BUILDER TOPBAR                                                     │
│  [☰ Sections] [Pages ▾] [Undo] [Redo]  ←──── [Save] [Preview] [↗]│
├──────────┬─────────────────────────────────────┬───────────────────┤
│ LEFT     │                                     │ RIGHT PANEL       │
│ PANEL    │      CANVAS / IFRAME               │ (Properties)      │
│ (Tray)   │      [Desktop|Tablet|Mobile]        │                   │
│          │                                     │ Context-sensitive │
│ Sections │      Live preview of the page       │ settings for      │
│ Blocks   │      auto-refreshing               │ selected element  │
│ Widgets  │                                     │                   │
│ Pages    │                                     │                   │
│ Media    │                                     │                   │
└──────────┴─────────────────────────────────────┴───────────────────┘
│  BOTTOM STATUSBAR: Auto-saved 2m ago · 3 sections · Page: Home    │
└────────────────────────────────────────────────────────────────────┘
```

### 2.2 Topbar Specification
```
Left group:
  [☰] — Toggle left panel
  [Pages ▾] — Dropdown: all pages list + "New Page" + "Import"
  [⟲ Undo] [⟳ Redo] — History navigation
  [💾 Auto-saved] — Dirty indicator

Centre:
  Device toggle: [🖥 Desktop] [📱 Tablet] [📱 Mobile]
  Zoom: [75%] [100%] [Fit]

Right group:
  [Code] — Open global CSS/JS editor
  [SEO] — Open SEO meta editor
  [Preview ↗] — Open published preview in new tab
  [Save Draft] — Save without publishing
  [Publish] — Compile + save + publish
```

### 2.3 Left Panel Tabs
```
Tab 1: SECTIONS    — Draggable section blocks (by category)
Tab 2: BLOCKS      — Granular content blocks (text, image, button, etc.)
Tab 3: WIDGETS     — Functional widgets (cart, search, countdown, etc.)
Tab 4: PAGES       — All pages tree + templates
Tab 5: MEDIA       — Image upload/select library
Tab 6: NAVIGATION  — Menu builder
Tab 7: POPUPS      — Popup manager
```

---

## 3. SECTION SYSTEM

### 3.1 Section Definition Object
Every section is a JSON object:
```json
{
  "id": "sec_hero_001",
  "type": "hero",
  "variant": "split",
  "label": "Hero — Split Layout",
  "visible": true,
  "locked": false,
  "blocks": [],
  "settings": {
    "bg_type": "gradient",
    "bg_value": "",
    "height": "560px",
    "padding_top": "80px",
    "padding_bottom": "80px",
    "full_width": true,
    "animate": "fadeUp"
  }
}
```

### 3.2 Section Registry (18 Core Sections)

| ID | Label | Category | Description |
|---|---|---|---|
| `hero` | Hero Banner | Marketing | Full hero with headline, sub, CTA |
| `featured_products` | Featured Products | Commerce | Product grid (configurable count) |
| `categories_grid` | Categories Grid | Commerce | Category tiles with image |
| `announcement_bar` | Announcement Bar | Marketing | Top bar with message + dismiss |
| `text_block` | Rich Text Block | Content | WYSIWYG text content |
| `image_text` | Image + Text | Content | Side-by-side image and text |
| `image_gallery` | Image Gallery | Media | Grid or masonry gallery |
| `video_embed` | Video Section | Media | YouTube/Vimeo/MP4 embed |
| `testimonials` | Testimonials | Social Proof | Customer quote slider/grid |
| `stats_counter` | Stats / Numbers | Trust | Animated counters row |
| `newsletter` | Newsletter Signup | Marketing | Email capture form |
| `faq_accordion` | FAQ Accordion | Content | Expandable Q&A list |
| `blog_posts` | Blog Posts Grid | Content | Latest posts grid |
| `contact_form` | Contact Form | Forms | Full contact form |
| `map_embed` | Map | Location | Google Maps embed |
| `countdown_timer` | Countdown Timer | Marketing | Flash sale countdown |
| `brand_logos` | Brand Logos | Trust | Logo carousel/grid |
| `custom_html` | Custom HTML | Code | Raw HTML/CSS/JS block |

### 3.3 Section Drag-and-Drop Rules
```javascript
// SortableJS configuration for section list
const sectionSortable = Sortable.create(sectionList, {
  group: 'sections',
  animation: 180,
  handle: '.section-drag-handle',
  ghostClass: 'section-ghost',
  dragClass: 'section-dragging',
  onEnd: function(evt) {
    BuilderEngine.reorderSection(evt.oldIndex, evt.newIndex);
    BuilderEngine.refreshCanvas();
    BuilderEngine.pushHistory('reorder_section');
  }
});
```

### 3.4 Section Controls (on hover/select)
```
Each section in the canvas has a floating control bar:
  ┌─ [⠿ Drag] [▲ Up] [▼ Down] ── Section Name ── [⚙ Settings] [⧉ Duplicate] [🗑 Delete] ─┐
```

---

## 4. BLOCK SYSTEM

### 4.1 Block Types (40+ blocks)

**Content Blocks:**
- `heading` — H1–H6 with font/size/alignment controls
- `paragraph` — Body text with WYSIWYG mini-toolbar
- `rich_text` — Full formatted content block
- `list` — Ordered/unordered list
- `quote` — Styled blockquote
- `divider` — Horizontal rule with customizable style
- `spacer` — Configurable blank space

**Media Blocks:**
- `image` — Single image with link, caption, alt text
- `image_carousel` — Multiple images, auto-play slider
- `video` — Video embed (YouTube, Vimeo, MP4)
- `icon` — Bootstrap icon with colour/size
- `svg_icon` — Custom SVG code input
- `badge` — Styled badge/label

**Commerce Blocks:**
- `product_card` — Single product card
- `products_row` — Horizontal scrolling product row
- `price_table` — Comparison pricing table
- `add_to_cart_button` — Standalone ATC widget
- `product_badge` — Sale/New/Hot badge component
- `stock_indicator` — Live stock count

**Marketing Blocks:**
- `button` — CTA button (Tier 1/2/3)
- `button_group` — Multiple buttons side by side
- `countdown` — Inline countdown timer
- `progress_bar` — Animated progress bar
- `announcement_pill` — Inline marquee announcement
- `promo_banner` — Full-width promotional strip

**Form Blocks:**
- `text_input` — Single text field
- `email_input` — Email capture
- `textarea` — Multi-line input
- `select_dropdown` — Dropdown select
- `checkbox_group` — Multiple checkboxes
- `radio_group` — Radio buttons
- `file_upload` — File picker
- `form_submit` — Submit button with loading state
- `recaptcha` — reCAPTCHA widget

**Layout Blocks:**
- `columns_2` — Two-column layout (configurable ratio)
- `columns_3` — Three-column layout
- `columns_4` — Four-column layout
- `grid_auto` — Auto-fill responsive grid
- `tabs` — Tabbed content panel
- `accordion` — Expandable accordion
- `card_container` — Styled card wrapper

**Social Proof Blocks:**
- `star_rating` — Static or dynamic star display
- `review_card` — Single review with author
- `trust_badges` — Row of trust icons
- `social_links` — Icon row for social platforms

### 4.2 Block Settings Panel
When a block is selected in the canvas, the right panel shows:

```
[Block: Heading]
├── Content
│     └── Text input (inline edit or panel)
├── Typography
│     ├── Font family selector
│     ├── Font size slider (rem)
│     ├── Font weight (100–900)
│     ├── Line height
│     ├── Letter spacing
│     └── Alignment (L/C/R/J)
├── Colours
│     ├── Text colour (token picker or custom hex)
│     └── Background colour
├── Spacing
│     ├── Padding (T/R/B/L with link toggle)
│     └── Margin (T/R/B/L)
├── Animation
│     ├── Entry effect (none, fadeIn, fadeUp, slideIn, zoomIn)
│     ├── Duration
│     └── Delay
└── Advanced
      ├── Custom CSS class
      ├── Element ID
      ├── Hide on: [desktop] [tablet] [mobile]
      └── Custom CSS (Monaco mini-editor)
```

---

## 5. WIDGET SYSTEM

Widgets are interactive, functional blocks that connect to live store data.

### 5.1 Core Widgets

| Widget | Function | Live Data |
|---|---|---|
| `search_bar` | Full search with autocomplete | AJAX → products |
| `cart_mini` | Mini cart summary | sessionStorage + AJAX |
| `wishlist_count` | Badge showing wishlist count | localStorage |
| `product_slider` | Auto-play product carousel | DB query |
| `countdown_deal` | Flash sale countdown timer | settings table |
| `currency_switcher` | Multi-currency dropdown | config table |
| `language_switcher` | Language selector | config table |
| `live_chat_trigger` | Chat button (WhatsApp/Tawk) | settings key |
| `back_to_top` | Floating scroll-to-top button | JS scroll |
| `cookie_consent` | GDPR cookie bar | localStorage |
| `newsletter_popup` | Email signup trigger | popup table |
| `recently_viewed` | Products viewed in session | localStorage |
| `social_proof_ticker` | "X bought this" notifications | DB orders |

### 5.2 Widget Configuration
```json
{
  "type": "countdown_deal",
  "id": "wgt_cd_001",
  "settings": {
    "end_datetime": "2025-12-31 23:59:59",
    "label": "Flash Sale Ends In",
    "show_days": true,
    "style": "boxed",
    "bg": "var(--acc-muted)",
    "text": "var(--acc)",
    "expired_action": "hide",
    "expired_text": "Sale Ended"
  }
}
```

---

## 6. HERO BUILDER (Visual Hero Editor)

### 6.1 Hero Builder Panels
```
Selected Section: Hero
Right Panel:
  ├── Layout
  │     ├── Variant: [Gradient | Split | Full-bleed | Cinematic | Editorial | Minimal]
  │     ├── Height: slider (320px → 100vh)
  │     ├── Alignment: [Left | Center | Right]
  │     └── Vertical alignment: [Top | Middle | Bottom]
  ├── Background
  │     ├── Type: [Gradient | Image | Video | Solid | Pattern]
  │     ├── Image: Media picker
  │     ├── Video URL: input
  │     ├── Gradient: from/to colour pickers + angle
  │     └── Overlay opacity: slider
  ├── Content
  │     ├── Headline text + typography
  │     ├── Sub-headline text + typography
  │     ├── CTA 1: text + URL + style
  │     └── CTA 2: text + URL + style
  ├── Product Spotlight
  │     └── Feature a product in hero (selector)
  └── Animation
        ├── Content entry: fadeUp | slideIn | none
        └── Background: static | parallax | kenBurns
```

---

## 7. FORM BUILDER

### 7.1 Form Configuration
```json
{
  "type": "contact_form",
  "id": "frm_contact_001",
  "settings": {
    "title": "Contact Us",
    "subtitle": "We reply within 24 hours",
    "fields": [
      {"id": "name",    "type": "text",    "label": "Full Name",  "required": true, "placeholder": "Your name"},
      {"id": "email",   "type": "email",   "label": "Email",      "required": true},
      {"id": "phone",   "type": "tel",     "label": "Phone",      "required": false},
      {"id": "subject", "type": "select",  "label": "Subject",    "options": ["Order Inquiry","Returns","General"]},
      {"id": "message", "type": "textarea","label": "Message",    "required": true, "rows": 5}
    ],
    "submit_label": "Send Message",
    "success_msg": "Thank you! We'll get back to you soon.",
    "email_to": "",
    "notify_email": true,
    "store_in_db": true,
    "recaptcha": false
  }
}
```

### 7.2 Form Rendering Rules
- All inputs inherit `.store-input` CSS from theme
- Submit button uses `.btn-primary` from theme
- Validation is dual: HTML5 native + JS custom
- Error messages appear below each field (not in alert)
- Success state: entire form fades out, success message fades in
- Email notification: PHP `mail()` or SMTP via settings

---

## 8. POPUP BUILDER

### 8.1 Popup Triggers
```
time         — Opens after N seconds on page load
scroll       — Opens after user scrolls N% of page
exit_intent  — Opens when mouse moves toward browser top (desktop)
click        — Opens when a specific element is clicked (data-popup-id)
```

### 8.2 Popup Types
```
newsletter — Email signup with incentive (discount code)
promo      — Full promotional message + CTA
video      — Embedded video popup
survey     — Quick feedback form (1-3 questions)
age_verify — Age verification gate
cookie     — GDPR consent
announcement — Important store notice
```

### 8.3 Popup Configuration Object
```json
{
  "id": "pop_newsletter_001",
  "name": "Newsletter Welcome",
  "type": "newsletter",
  "trigger": "time",
  "trigger_val": "5",
  "width": "520px",
  "close_on_overlay": true,
  "show_once": true,
  "frequency_days": 30,
  "targeting": {
    "pages": ["home"],
    "devices": ["desktop", "tablet"],
    "new_visitors_only": true,
    "schedule": null
  },
  "content": {
    "headline": "Get 10% Off Your First Order",
    "body": "Subscribe to our newsletter for exclusive deals.",
    "image": "",
    "form": {"placeholder": "Your email address", "button": "Claim 10% Off"},
    "footnote": "Unsubscribe anytime. No spam."
  },
  "style": {
    "position": "center",
    "bg": "var(--card)",
    "border_radius": "var(--radius)",
    "accent_bar": "var(--acc)"
  },
  "status": 1
}
```

---

## 9. MENU BUILDER

### 9.1 Menu Builder UI
```
Navigation: [Header Menu] [Footer Menu] [Mobile Menu]

Header Menu editor:
┌──────────────────────────────────────────────┐
│ + Add Item                    [Save Menu]     │
├──────────────────────────────────────────────┤
│ ≡ Home                           [⚙][🗑]    │
│ ≡ Shop                           [⚙][🗑]    │
│   └── ≡ Men's Fashion          [⚙][🗑]      │
│   └── ≡ Women's Fashion        [⚙][🗑]      │
│   └── ≡ Accessories            [⚙][🗑]      │
│ ≡ About                          [⚙][🗑]    │
│ ≡ Contact                        [⚙][🗑]    │
└──────────────────────────────────────────────┘
```

### 9.2 Menu Item Settings
```
Label       : text input
URL         : text input (supports /path or https://... or #anchor)
Open in     : Self / New Tab
Icon        : Bootstrap icon picker (optional)
Badge text  : text input (e.g. "NEW", "SALE")
Badge colour: colour picker
Has mega menu: toggle → opens mega menu column editor
Sort order  : drag handle
Is active   : toggle
```

### 9.3 Mega Menu Column Editor
```
Columns: [1] [2] [3] [4]
Per column:
  ├── Column heading
  ├── Links list (label + URL each, drag-sortable)
  └── Column type: Links | Featured Product | Banner Image

Banner Image column:
  ├── Image picker
  ├── Overlay text
  └── CTA button
```

---

## 10. MONACO EDITOR INTEGRATION

### 10.1 Code Editors in Builder
```
Global editors (accessible from topbar [Code] button):
  1. Custom CSS       — Applied to entire page, scoped to .store-page-{id}
  2. Custom JS        — Runs after DOM ready, sandboxed
  3. <head> code      — Meta tags, schema, analytics, GTM
  4. Body Start code  — Inject immediately after <body>
  5. Body End code    — Inject before </body>

Per-section editor:
  - Available in "Advanced" tab of section settings
  - Custom CSS for that section only
  - Custom JS for that section only
```

### 10.2 Monaco Editor Configuration
```javascript
const editorConfig = {
  theme: 'vs-dark',
  fontSize: 13,
  fontFamily: "'JetBrains Mono', 'Fira Code', 'Cascadia Code', monospace",
  fontLigatures: true,
  lineNumbers: 'on',
  wordWrap: 'on',
  minimap: { enabled: false },
  scrollBeyondLastLine: false,
  tabSize: 2,
  insertSpaces: true,
  autoClosingBrackets: 'always',
  autoClosingQuotes: 'always',
  formatOnPaste: true,
  formatOnType: false,
  suggest: { snippetsPreventQuickSuggestions: false }
};

// CSS editor: custom completions for Stockora tokens
const cssTokenCompletions = [
  '--bg', '--card', '--card2', '--nav-bg', '--acc', '--acc2',
  '--acc-muted', '--acc-hover', '--txt', '--txt2', '--txt3',
  '--font', '--border', '--shadow', '--radius', '--radius-sm',
  '--hero-from', '--hero-to'
].map(token => ({
  label: `var(${token})`,
  kind: monaco.languages.CompletionItemKind.Variable,
  insertText: `var(${token})`
}));
```

### 10.3 Code Validation Rules
```
CSS validation:
  - Check for Bootstrap class references → warn
  - Check for !important overuse → warn
  - Check for hardcoded hex colours → suggest token replacement

JS validation:
  - Forbidden: document.write, eval(), innerHTML with user data
  - Required: DOMContentLoaded wrapper or deferred execution
  - Lint: ESLint config (no-var, prefer-const, no-alert)

HTML validation:
  - Check for script src CDN links → warn about performance
  - Check for inline onclick → warn
  - Check for missing alt attributes → error
```

---

## 11. PAGE TEMPLATES

### 11.1 Template Categories

**Blank Templates:**
- Blank (empty canvas)
- One Column (simple centred layout)
- Landing Page (no nav/footer, full-screen sections)

**Commerce Templates:**
- Standard Home (Hero + Categories + Featured + Newsletter)
- Fashion Home (Editorial hero + Lookbook + New Arrivals)
- Food & Drink Home (Chef special + Menu grid + Reservation)
- Tech Store Home (Hero with specs + Deals + Reviews)
- Minimal Home (Text-first, ultra-clean)

**Marketing Templates:**
- Flash Sale Page (Countdown + product grid)
- Coming Soon Page (Launch countdown + email capture)
- Thank You Page (Order confirmation)
- Under Construction Page

**Content Templates:**
- About Us Page (Story + Team + Values)
- Contact Page (Map + Form + Social)
- FAQ Page (Accordion)
- Policy Page (Terms, Privacy, Returns)
- Blog Page (Grid layout)

### 11.2 Template Save & Import
```
Save as Template:
  1. User completes a page
  2. Clicks "Save as Template" in Pages menu
  3. Names it + selects category + uploads thumbnail
  4. Saved to builder_templates table with shop_id

Import Template:
  1. Open Templates panel
  2. Browse by category or search
  3. Click "Use Template" → loads sections_json into current page
  4. All tokens remain live (theme-safe)
```

---

## 12. DRAG-AND-DROP ARCHITECTURE

### 12.1 Drop Zones
```
Zone A: Section List (left panel)
  → Drop: adds section to canvas at that position

Zone B: Canvas (iframe mirror)
  → Not directly draggable — canvas shows rendered output
  → Instead, section highlights in canvas when list item is hovered

Zone C: Block Tray → Section
  → Drag from block tray onto canvas section highlights the target section
  → Drop adds block to that section's block list

Zone D: Within Section Block List
  → Reorder blocks within a section via SortableJS
```

### 12.2 Drag States
```css
.section-item.sortable-ghost {
  opacity: .4;
  background: var(--acc-muted);
  border: 2px dashed var(--acc);
  border-radius: var(--radius-sm);
}
.section-item.sortable-drag {
  cursor: grabbing;
  box-shadow: var(--shadow-lg);
  transform: rotate(1.5deg);
}
.drop-zone.drag-over {
  background: var(--acc-muted);
  border: 2px dashed var(--acc);
  height: 60px;
  display: flex;
  align-items: center;
  justify-content: center;
}
```

---

## 13. CANVAS CONTROLLER

### 13.1 Canvas Architecture
```
The canvas is an <iframe> pointing to:
  /store.php?s={slug}&builder_preview=1&page_id={id}&_ts={timestamp}

The outer builder script communicates with the iframe via:
  - postMessage() API for data push
  - The iframe listens for messages and applies live patches

Live update flow:
  1. User changes a setting in right panel
  2. BuilderEngine.patchSetting(sectionId, key, value)
  3. Debounce 200ms
  4. Either: postMessage to iframe (for CSS/text changes)
  5. Or: Full iframe src refresh (for structural changes)

Section highlighting:
  When user clicks a section in left panel:
  → postMessage({action:'highlight', sectionId}) to iframe
  → iframe adds .builder-selected class to section
  → Section shows edit outline + drag handle
```

### 13.2 Device Preview Modes
```javascript
const deviceConfigs = {
  desktop: { width: '100%',  height: '100%', scale: 1 },
  tablet:  { width: '768px', height: '1024px', scale: 0.8 },
  mobile:  { width: '390px', height: '844px',  scale: 0.7 }
};

function setDevice(device) {
  const iframe = document.getElementById('builderCanvas');
  const cfg = deviceConfigs[device];
  iframe.style.width = cfg.width;
  iframe.style.height = cfg.height;
  iframe.style.transform = `scale(${cfg.scale})`;
  iframe.style.transformOrigin = 'top center';
}
```

---

## 14. HISTORY (UNDO/REDO) SYSTEM

### 14.1 History Stack
```javascript
class HistoryStack {
  constructor(maxSize = 50) {
    this.stack = [];
    this.pointer = -1;
    this.maxSize = maxSize;
  }

  push(snapshot) {
    // Remove future states
    this.stack = this.stack.slice(0, this.pointer + 1);
    // Add snapshot (deep clone of sections JSON)
    this.stack.push(JSON.parse(JSON.stringify(snapshot)));
    if (this.stack.length > this.maxSize) this.stack.shift();
    this.pointer = this.stack.length - 1;
    this.updateUI();
  }

  undo() {
    if (this.pointer <= 0) return null;
    this.pointer--;
    return JSON.parse(JSON.stringify(this.stack[this.pointer]));
  }

  redo() {
    if (this.pointer >= this.stack.length - 1) return null;
    this.pointer++;
    return JSON.parse(JSON.stringify(this.stack[this.pointer]));
  }

  updateUI() {
    document.getElementById('btnUndo').disabled = this.pointer <= 0;
    document.getElementById('btnRedo').disabled = this.pointer >= this.stack.length - 1;
  }
}
```

### 14.2 Snapshot Triggers
```
Push to history on:
  - Section added
  - Section deleted
  - Section reordered
  - Section duplicated
  - Block added / deleted / reordered
  - Any setting changed (debounced, group nearby changes)
  - Template applied
  - Page cleared
```

---

## 15. AUTO-SAVE SYSTEM

```javascript
const AutoSave = {
  dirty: false,
  timer: null,
  interval: 30000, // 30 seconds

  markDirty() {
    this.dirty = true;
    document.getElementById('saveStatus').textContent = '⬤ Unsaved changes';
    document.getElementById('saveStatus').style.color = '#FBBF24';
    clearTimeout(this.timer);
    this.timer = setTimeout(() => this.save(), this.interval);
  },

  async save() {
    if (!this.dirty) return;
    const sections = BuilderEngine.getSectionsJSON();
    const res = await fetch('/shop/builder_ajax.php', {
      method: 'POST',
      body: new URLSearchParams({
        action: 'save_page',
        page_id: CURRENT_PAGE_ID,
        sections_json: JSON.stringify(sections)
      }),
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' }
    });
    const data = await res.json();
    if (data.success) {
      this.dirty = false;
      document.getElementById('saveStatus').textContent =
        '✓ Auto-saved ' + new Date().toLocaleTimeString();
      document.getElementById('saveStatus').style.color = '#34D399';
    }
  }
};
```

---

## 16. PAGE COMPILER

### 16.1 Compile Pipeline
```
Step 1: sections_json → normalize sections order
Step 2: Per-section, call section.render(settings, blocks)
Step 3: Wrap each section output in:
        <section class="builder-section sec-{type}" id="sec-{id}" data-section-id="{id}">
          {rendered HTML}
        </section>
Step 4: Concatenate all sections
Step 5: Prepend custom_css in <style> block (scoped to .store-page-{id})
Step 6: Append custom_js in <script> block
Step 7: Store as compiled_html in pages table
```

### 16.2 Section Renderer Contract
```javascript
// Every section type exports a render function
SectionRegistry.hero.render = function(settings, blocks) {
  const variant = settings.variant || 'gradient';
  const height  = settings.height  || '560px';
  const headline = blocks.find(b => b.type === 'heading')?.content || '';
  const subhead  = blocks.find(b => b.type === 'paragraph')?.content || '';
  const cta1     = blocks.find(b => b.type === 'button' && b.settings.tier === 1) || null;

  return `
    <div class="hero hero--${variant}" style="--hero-h:${height}">
      <div class="hero__inner">
        ${headline ? `<h1 class="hero__headline">${headline}</h1>` : ''}
        ${subhead  ? `<p  class="hero__sub">${subhead}</p>` : ''}
        ${cta1     ? `<a href="${cta1.settings.url}" class="btn-primary">${cta1.content}</a>` : ''}
      </div>
    </div>
  `;
};
```

---

## 17. BUILDER SECURITY RULES

1. **Custom JS sandbox** — Custom JS added via builder is wrapped in a try/catch IIFE. Global scope pollution is prevented.
2. **HTML sanitization** — Any user-authored HTML (via rich text block) passes through server-side DOMPurify equivalent before storing.
3. **CSS sanitization** — Custom CSS strips: `expression()`, `url(javascript:)`, `behavior:`, `@import` from external domains.
4. **File uploads in Media Library** — Only image MIME types (image/jpeg, image/png, image/webp, image/gif, image/svg+xml). Max 10MB. Stored in `/assets/uploads/pages/`.
5. **CSRF protection** — All builder AJAX endpoints verify `X-Requested-With: XMLHttpRequest` header.
6. **Auth guard** — `requireShop()` on every builder endpoint. Shop ID injected from session, never from POST data.

---

## 18. BUILDER PERFORMANCE RULES

1. **Monaco Editor lazy load** — Load Monaco only when code editor tab is opened
2. **SortableJS** — Load once on builder init
3. **Section thumbnails** — Pregenerated PNG thumbnails, not live renders
4. **Canvas refresh** — Full iframe reload only on structural changes; CSS/text patches via postMessage
5. **Left panel** — Virtual scroll for sections list if > 50 items
6. **Media library** — Paginated (20 per page), lazy-loaded thumbnails
7. **Undo stack** — JSON diff compression if snapshots exceed 500KB

---

## 19. BUILDER UI CSS RULES

```css
/* Builder shell — NOT themed, always dark professional */
.builder-shell {
  --b-bg: #0d1117;
  --b-panel: #161b22;
  --b-panel2: #1c2128;
  --b-border: rgba(255,255,255,.08);
  --b-accent: #6366F1;
  --b-txt: #e6edf3;
  --b-txt2: rgba(230,237,243,.55);
  background: var(--b-bg);
  font-family: 'Inter', system-ui, sans-serif;
}

/* Builder is SEPARATE from store theme — never inherit --bg, --card etc. */
.builder-shell * {
  box-sizing: border-box;
}
```

---

## 20. BUILDER COMPLETION CHECKLIST

Before marking builder complete, verify:

- [ ] All 18 section types render correctly in canvas
- [ ] Drag-and-drop reorder works (section list + block within section)
- [ ] All 40+ block types have working settings panels
- [ ] Monaco editor loads CSS/JS/HTML with correct syntax highlighting
- [ ] Undo/Redo: 50 levels deep, keyboard shortcuts work
- [ ] Auto-save: triggers every 30s, dirty indicator shows on change
- [ ] Device preview: desktop/tablet/mobile renders correctly
- [ ] Page compile: published page loads without builder dependencies
- [ ] Template save/load: round-trips correctly (save → reload → apply)
- [ ] Menu builder: drag-to-reorder, nested sub-items, mega menu toggle
- [ ] Popup builder: all 5 trigger types work, frequency control works
- [ ] Media library: upload, select, remove functionality works
- [ ] All AJAX endpoints return JSON with `{success, message}` pattern
- [ ] No builder CSS leaks into the compiled store page output
- [ ] Mobile: builder is accessible at 768px (not intended for <768px)

---

*End of Part 2 — Store Builder*
*Word count: ~5,500 words*
