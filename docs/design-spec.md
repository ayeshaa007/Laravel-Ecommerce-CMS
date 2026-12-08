# AYZORA Color & Contrast Specification

**Version 1.1 — reviewed during Phase 2 documentation**
Source of truth: `public/css/tokens.css`.

---

## 1. Scope and source of truth

`public/css/tokens.css` is the canonical palette. It defines the shared color tokens, semantic status triads, shape, depth, type, and motion values. Component and page styles consume those tokens with `var(--token)`.

**Rule:** add or change a color in `tokens.css` first, then reference the token from other stylesheets. New hex values should not be introduced in page-level CSS or Blade templates.

**Known exceptions in the current codebase** (documented rather than silently ignored):

- `public/css/orderList.css` and `public/css/orderItemsList.css` contain six legacy fallback hex values for warning banners.
- `resources/views/admin/analytics.blade.php` declares Chart.js colors inline instead of reading the CSS custom properties.
- The PDF invoice and packing-slip views define print-only colors for DomPDF, which does not share the web layout.

These are implementation gaps, not new design decisions. Migrate them to tokens when those areas are next touched.

The type system uses two self-hosted families from `public/fonts/`:

- **Cormorant Garamond** — display face for large headings and stat values on the storefront and in selected admin headings (including the admin brand).
- **Inter** — body and interface face.

---

## 2. Shared core tokens

### Surfaces and backgrounds

| Token | Value | Usage |
|---|---|---|
| `--ivory` | `#F7F3EE` | Storefront page background |
| `--surface` | `#FFFFFF` | Cards, tables, forms (both areas) |
| `--admin-bg` | `#F2EDE6` | Admin page background (a step darker/cooler than ivory, so the storefront and admin never look like the same page) |
| `--espresso` | `#2B211D` | Dark surfaces: footer, sidebar, primary buttons |
| `--espresso-soft` | `#3D312B` | Dark surface hover |
| `--champagne` | `#D8C3A5` | Secondary accent, active nav, text/icons on dark surfaces, strong borders |
| `--champagne-soft` | `#F1E7D8` | Soft champagne tint backgrounds and admin table headers |
| `--champagne-faint` | `#FAF6F0` | Page-tint alternates, empty states |

### Text hierarchy

| Token | Value | Role | Minimum contrast requirement |
|---|---|---|---|
| `--text` | `#2B211D` | Primary text, headings | 4.5:1 everywhere — it exceeds 14:1 on ivory and 15:1 on white |
| `--text-muted` | `#5A4D45` | Secondary text: descriptions, table secondary cells | ≥4.5:1 on white/ivory |
| `--text-soft` | `#75675D` | Tertiary: timestamps, helper text | ≥4.5:1 on white/ivory; still reserved for tertiary content |
| `--on-dark` | `#F7F3EE` | Text on espresso surfaces | ≥4.5:1 on espresso |
| `--on-dark-muted` | `#CDBFAF` | Muted text on espresso | ≥4.5:1 on espresso |

### Accent states

| Token | Value | Usage |
|---|---|---|
| `--accent` | `#B86F52` | Terracotta: CTA backgrounds, borders, decorative accents, focus ring (use `--accent-strong` for normal-size text) |
| `--accent-strong` | `#A65D41` | Hover state; also accent-colored **text** on white |
| `--accent-dark` | `#8E4D34` | Active/pressed; accent text on champagne for large text or UI only |
| `--accent-soft` | `#F3E3DB` | Soft terracotta tint (chips, selected states) |
| `--accent-faint` | `#FAF0EB` | Faintest terracotta tint (row hover on admin) |

### Borders

| Token | Value | Usage |
|---|---|---|
| `--border` | `#E9DFD2` | Default 1px borders (white or ivory surfaces) |
| `--border-strong` | `#D8C3A5` | Emphasized borders, table header underline, inputs with focus |
| `--divider` | `#EFE9E0` | Row dividers in dense admin tables (subtler than `--border`) |

### Semantic status colors

Every status color ships as a triad: `--x-text` (text/icon), `--x-bg` (badge/pill background), and `--x-border` (badge border). The text tones are calibrated for text-on-tint contrast, and badges always pair the text token with the background token — never with white.

| Semantic | Text | Background | Border | Usage |
|---|---|---|---|---|
| success | `--success-text #2E5F3B` | `--success-bg #E8F1E6` | `--success-border #CFE3CC` | Delivered, In Stock, paid |
| warning | `--warning-text #8F6410` | `--warning-bg #FAF0D8` | `--warning-border #EBDCB4` | Pending, low stock |
| danger | `--danger-text #97271D` | `--danger-bg #F8E4E0` | `--danger-border #EFCBC5` | Cancelled, out of stock, errors |
| info | `--info-text #3F6585` | `--info-bg #E7EEF4` | `--info-border #CFDCE8` | Processing, informational |
| purple | `--purple-text #5F4570` | `--purple-bg #EFE8F1` | `--purple-border #DFD2E4` | Shipped status badge |

The single-hue tokens `--success`, `--warning`, `--danger`, `--info`, and `--purple` still drive older `.pill-*` and `.status.*` classes plus icon and border uses. Those legacy classes pair the raw hue with its matching tint. Four of the five pass AA normal; `--success` on `--success-bg` measures 4.44:1 and is narrowly below the 4.5:1 floor. New components should use the `-text` triad tokens, and legacy pills should migrate when their stylesheet is next touched.

### Density and motion (admin)

```text
--radius-sm 6px / --radius 10px / --radius-lg 14px   (admin slightly tighter than storefront)
--shadow-sm, --shadow-md as defined in tokens.css
--font-heading Cormorant Garamond / --font-body Inter
--ease cubic-bezier(0.22, 0.61, 0.36, 1) / --duration 0.25s
```

---

## 3. Contrast and accessibility (WCAG 2.1)

Every pairing below was recalculated from the token hex values using the WCAG 2.1 relative-luminance formula. Targets follow WCAG 2.1 AA: **4.5:1** for normal text, **3:1** for large text (≥18.66px bold or ≥24px normal) and UI components.

### Safe text/background pairings

| Pairing | Ratio | Verdict |
|---|---|---|
| `--text` on `--ivory` | 14.21:1 | AAA |
| `--text` on `--surface` | 15.70:1 | AAA |
| `--text-muted` on `--surface` | 8.13:1 | AAA |
| `--text-muted` on `--ivory` | 7.36:1 | AAA |
| `--text-soft` on `--surface` | 5.45:1 | AA — still use for tertiary content only |
| `--on-dark` on `--espresso` | 14.21:1 | AAA |
| `--on-dark-muted` on `--espresso` | 8.72:1 | AAA |
| `--accent-strong` (`#A65D41`) as text on white | 4.93:1 | AA — this is why raw `--accent` is never normal-size link text |
| `--accent-dark` (`#8E4D34`) as text on `--champagne` | 3.76:1 | AA-large/UI only — fails AA for normal text |
| `--espresso` on `--champagne` | 9.17:1 | AAA — table headers use espresso text on champagne |
| White on `--accent` (`#B86F52`) button | 3.86:1 | AA-large/UI only — reserve for large text or non-text UI |
| White on `--accent-dark` | 6.44:1 | AA — use for small high-impact buttons |
| White on `--espresso` | 15.70:1 | AAA — default primary button |

### Additional verified pairings

| Pairing | Ratio | Verdict |
|---|---|---|
| `--accent` on `--ivory` (focus ring / UI) | 3.50:1 | Passes the 3:1 non-text UI requirement |
| `--text-muted` on `--champagne` | 4.75:1 | AA normal, but avoid dense body copy on champagne for editorial reasons |
| White on `--champagne` | 1.71:1 | Fails — never use |
| Success triad (text on tint) | 6.45:1 | AA |
| Warning triad (text on tint) | 4.63:1 | AA |
| Danger triad (text on tint) | 6.54:1 | AA |
| Info triad (text on tint) | 5.26:1 | AA |
| Purple triad (text on tint) | 6.80:1 | AA |
| Raw `--success` on `--success-bg` (legacy `.pill-delivered` / `.status.delivered`) | 4.44:1 | Fails AA normal narrowly — migrate to `--success-text` |

### Rules that prevent the common failures

1. **Terracotta is a background accent, not a normal-size text accent.** Raw `#B86F52` on white measures 3.86:1 and fails AA for normal text. Use `--accent-strong` or `--accent-dark` for text and keep raw `--accent` for backgrounds, borders, and focus rings.
2. **Champagne carries espresso text.** Espresso on champagne is 9.17:1. White on champagne fails (1.71:1). `--text-muted` measures 4.75:1, but champagne is still not the place for dense body copy. `--accent-dark` on champagne is 3.76:1, so reserve it for large text or UI, not normal text.
3. **Badges use text + background triads**, e.g. Pending = `--warning-text` on `--warning-bg` with `--warning-border`. All five semantic triads pass AA normal in the current palette.
4. **Muted text floors.** `--text-soft` measures 5.45:1 on white and 4.93:1 on ivory, so it passes AA normal, but it remains the tertiary tone. Anything a user must read at a glance should use `--text-muted` or `--text`.
5. **Buttons:** primary = espresso background + ivory text (AAA). Accent CTA = terracotta background + white, limited to large text (≥18.66px bold or ≥24px normal) or non-text UI because it measures 3.86:1. `--accent-dark` buttons with white text measure 6.44:1 and pass AA normal. Focus rings use 2px `--accent` with a 2px offset; terracotta on ivory measures 3.50:1, passing the 3:1 non-text UI requirement.
6. **Dense tables:** row text `--text`; secondary cells `--text-muted`; row hover `--accent-faint` or `--champagne-faint`; numeric columns use `font-variant-numeric: tabular-nums`.
7. **Never encode meaning by color alone.** Status badges always include the status word; low-stock rows also show a “Low” label, not just a tint.

### Verification note

The ratios above were recalculated during the Phase 2 documentation review (December 2026) from the official token values. They supersede the stale ratios in earlier revisions. Rounding is to two decimal places. Re-run the check whenever a token value changes; there is no automated CSS contrast test in the repository.

---

## 4. Storefront vs admin visual balance

Same tokens, two moods, achieved through **usage rules**, not different colors.

### Storefront — warm, airy, editorial

- Background `--ivory`, generous `--radius-lg`, `--shadow-md` on cards, wide line-height (1.7), Cormorant Garamond headings at large sizes.
- Accents used sparingly and softly: champagne-soft section bands; terracotta reserved for CTAs and price emphasis.
- Low density: 24–32px card padding, few borders, photography-led.

### Admin — calm, flat, scannable

- Background `--admin-bg`; radius tightened to `--radius-sm`/`--radius`; **flat**: `--shadow-sm` only; tables bordered with `--divider`; headers underlined with `--border-strong`.
- Inter is the default body/UI face; Cormorant is the display face for large headings and stat values, including the admin brand, dashboard counts, and staff/customer headings. Line-height 1.4.
- High density: 10–14px cell padding, `font-variant-numeric: tabular-nums` on price/quantity/date columns, sticky table headers where implemented, and optional zebra striping via `--champagne-faint`.
- Status badges always use the triads from §2.
- Charts currently use the same palette values, but the Chart.js configuration declares them inline in `analytics.blade.php`; it does not read CSS variables. If chart styling grows, move those values into tokens or read them with `getComputedStyle`.
- Admin pages set `<body class="admin-layout">`, which overrides the density tokens. Per-page admin styles are loaded by their Blade views and are not all nested under `.admin-layout`; use admin-specific class names to avoid collisions with storefront rules.

---

## 5. Current CSS architecture

1. `tokens.css` is the canonical file for color, shape, depth, type, and motion values.
2. Both layouts load `tokens.css` first, then their area layout stylesheet, then the shared styles (`theme.css`, `components.css`, `motion.css`):
   - Storefront: `userLayout.css` plus page styles.
   - Admin: `adminLayout.css` plus page styles.
3. `.admin-layout` re-declares density tokens (`--radius-*`, `--shadow-md`) on `<body>`; it does not introduce new colors.
4. Component classes (`.btn`, `.badge`, `.table-admin`) reference tokens. Badge variants map to the triads.
5. Blade templates use `asset('css/...')`. The current views do not depend on `@vite`, so the prebuilt assets in `public/` are enough to run the application.
6. Any future color addition must land in `tokens.css` first with a contrast check against its intended background.

### Known implementation gaps

- Six legacy warning-banner hex literals (two distinct values) remain in `orderList.css` and `orderItemsList.css`.
- Chart.js colors are inline in the analytics Blade view.
- Admin page styles are not fully namespaced under `.admin-layout`.
- PDF templates use print-only hex values because DomPDF does not share the web layout.
- Legacy `.pill-*` and `.status.*` classes use raw semantic hues on tints; the delivered/success variant measures 4.44:1, just below AA normal.

---

## 6. Delivery phases and current status

This section records the original phase plan and what is actually present in the repository.

| Phase | Scope | Status |
|---|---|---|
| **Phase 1** | Token upgrade, RBAC + audit log, inventory ledger, low stock, reservation expiry, admin navigation/badges | **Shipped.** `robots.txt` exists; no sitemap or SEO meta partial is present. |
| **Phase 2** | Analytics command center (KPI cards, date ranges, Chart.js), CSV exports, DomPDF invoices/packing slips | **Shipped.** |
| **Phase 3** | Fulfillment workflow, REST API (`routes/api.php` + Sanctum), webhook dispatcher | **Partial.** Status-transition guardrails and the archive/read-only workflow are shipped. Order filters/search, bulk actions, queued notifications, a REST API, Sanctum, and webhooks are not implemented. |

This table is descriptive, not a commitment. Update it when a phase ships or is descoped.
