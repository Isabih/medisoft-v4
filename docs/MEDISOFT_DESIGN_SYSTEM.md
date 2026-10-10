# Medisoft Design System

**This is the canonical design-system specification for the entire Medisoft application.**

Read this document before writing or modifying any UI code in Medisoft — new page, new feature, form, table, dashboard, report, modal, navigation, filter, or a fix to an existing screen. It is self-contained: you should not need to go spelunking through `medisoft/care` to make ordinary UI decisions. When you do need implementation detail beyond what's written here, the reference files in §14 and the deeper audit in `docs/CARE_DESIGN_SYSTEM.md` are the next stop, in that order.

```
                    MEDISOFT
                       │
             ┌─────────┴─────────┐
             │                   │
        care reference      Design System
             │                   │
             └─────────┬─────────┘
                       │
                       ▼
              ALL MEDISOFT MODULES
                       │
          ┌────────────┼────────────┐
          ▼            ▼            ▼
       Existing      New         Legacy
       Features    Features      Features
          │            │            │
          └────────────┼────────────┘
                       ▼
             ONE COHERENT PRODUCT
```

---

## 0. Where this comes from

`medisoft/care` is the **reference implementation** of the Medisoft visual language — not because it is one page you should copy, but because it is the one part of the codebase where a real design system (color tokens, a naming convention, a repeatable component vocabulary) was actually built and consistently applied. This document extracts that design system from `care` so it can be applied to the rest of Medisoft:

```
medisoft/care  (concrete implementation)
      ↓
design language   (colors, type, spacing, shapes actually used)
      ↓
design system     (tokens + reusable components + page patterns, this document)
      ↓
all Medisoft modules
```

`care` itself is not perfect — the full audit (`docs/CARE_DESIGN_SYSTEM.md`) documents real inconsistencies inside `care` (multiple competing badge/card/modal implementations that grew independently over time). This document distills the **canonical** pattern out of each of those cases, not every variant that happens to exist. Where `care` has 3–6 ways of doing the same thing, this document tells you which one to build on next — don't invent a 7th.

---

## 1. Design principles

These are the principles that make `care` (and should make all of Medisoft) read as one product, derived from what its code actually does, not aspiration:

- **Information density over whitespace.** Body text runs 12–14px, table rows are tight, and a screen shows as much of a clinician's working set (queue, vitals, flags) as it can without scrolling. Don't design for a spacious marketing-site feel — this is a working clinical tool.
- **Color carries meaning, not decoration.** The palette is small and semantic (primary/success/warning/danger/info + navy/accent), and every non-neutral color used should map to one of those meanings. A new color is almost never the right answer to a visual problem.
- **Status is always visible at a glance.** Rows, badges, and dots communicate severity/state (emergency, priority, pending, done) via color + shape before the user reads any text — worklist rows use an inset colored bar, lab status uses a filled pill, IMCI triage uses a colored dot. Any new "list of things" should carry the same at-a-glance status signal.
- **Search and filtering are first-class, not an afterthought.** The pill-shaped search input with a keyboard-shortcut hint is deliberately polished — reuse it rather than a plain Bootstrap `.form-control` search box.
- **Consistency over local optimization.** The clearest failure mode observed in `care` itself is a feature team solving an already-solved problem (a card, a badge, a modal) with a new one-off class instead of reusing the existing one. Treat every new UI need as "has this already been solved somewhere in Medisoft?" first.
- **Progressive, non-destructive change.** Nothing in this system requires a framework migration or a full rewrite. It is a set of conventions layered on the existing Bootstrap + hand-authored CSS stack (§13).
- **Directory- and facility-independence.** The application must render identically regardless of the install path or which facility's database it's pointed at (§15). No visual or functional element may depend on a specific folder name.
- **Accessibility as legibility, not decoration.** The one deliberate, documented accessibility change in `care` (bumping the worklist table's type size) shows the intent — legible type sizes and sufficient contrast for a clinical, often low-connectivity, sometimes older-hardware environment take priority over visual density when the two conflict.

---

## 2. Design tokens

These are the actual values in use in `care/css/hearts.css`. A machine-readable copy also lives at `care/css/care-design-tokens.css` (not yet linked from any page — a reference/reuse copy). **Use these values. Do not invent new ones.**

### 2.1 Colors

| Role | Token | Value |
|---|---|---|
| Primary | `--hz-primary` | `#2C7BE5` |
| Primary (hover/active) | `--hz-primary-dark` | `#1B5DB8` |
| Primary (tint/fill) | `--hz-primary-light` | `#E1ECF9` |
| Brand / chrome | `--hz-navy` | `#1B3B6F` |
| Brand (darker band) | `--hz-navy-dark` | `#122C56` |
| Accent (priority emphasis) | `--hz-accent` | `#F39200` |
| Page background | `--hz-bg` | `#F5F7FA` |
| Surface (card/panel) | `--hz-surface` | `#FFFFFF` |
| Neutral fill | `--hz-gray-bg` | `#F1F3F6` |
| Border | `--hz-border` | `#E4E7EC` |
| Text | `--hz-text` | `#1F2A37` |
| Muted / secondary text | `--hz-muted` | `#6B7280` |
| Success | `--hz-success` / `--hz-success-bg` | `#28A745` / `#E6F5EB` |
| Danger | `--hz-danger` / `--hz-danger-bg` | `#E63946` / `#FDECEC` |
| Warning | `--hz-warning` / `--hz-warning-bg` | `#D97706` / `#FEF3E2` |
| Info | `--hz-info` / `--hz-info-bg` | `#2C7BE5` / `#E1ECF9` (currently identical to primary — treat info as "primary blue used in an informational context", don't diverge it without a deliberate decision) |
| Chart/data-series only | `--hz-purple` | `#8B5CF6` — **not** a status color; reserved for a data series (e.g. a trend line) that needs to be visually distinct from the semantic palette. Never use it for a badge or alert. |

Focus ring: `0 0 0 3px var(--hz-primary-light)` (or `0 0 0 4px` on the search input) around `var(--hz-primary)` border — use this exact recipe for any new focusable control's `:focus`/`:focus-visible` state.

**Known duplicate hex values to avoid reintroducing** (documented in the audit, `docs/CARE_DESIGN_SYSTEM.md` §3.1): several near-duplicate muted grays and dark-warning-text shades exist in `hearts.css` from independent one-off decisions. When you need "a darker/lighter version of an existing token," check whether one of those near-duplicates already covers it before picking a new hex — and prefer proposing a named token addition (`--hz-muted-2`, `--hz-warning-dark`) over a bare hex literal.

### 2.2 Typography

- **Font stack:** `"Segoe UI", system-ui, -apple-system, "Inter", Roboto, sans-serif` — apply with `!important` at the `html`/`body` level only (to override any legacy inherited font), not on every element.
- **Monospace:** `ui-monospace, Consolas, monospace` — for tabular/code-like fragments only.
- **Base body text:** 14px / line-height 1.45.
- **Weight scale:** 500 (default UI text), 600 (emphasis, form labels), **700 (dominant — headings, strong emphasis, active states)**, 800 (numbers/KPIs/stat callouts). Avoid 400 and 900 — both are rare in the reference implementation and read as off-system.
- **No formal H1–H6 scale exists yet in `care`.** Until one is formally adopted, use these de facto sizes for the equivalent role, taken from the highest-traffic examples:
  - Page title (e.g. "Reports", "Worklist"): **19–20px / weight 800**, `var(--hz-navy)`, tight letter-spacing (`-0.3px`).
  - Modal / section title: **17px / weight 700**.
  - Card / panel title: **14–15px / weight 700**.
  - Table column header: **9.5–12px / weight 800, uppercase, +0.6px letter-spacing**, muted color (`#7b8494`–`#98a1ae` range).
  - Body / default UI text: **13–14px / weight 500**.
  - Meta / secondary text: **11–12.5px**, `var(--hz-muted)`.
  - Micro labels (form field labels, badges): **10–11.5px**, often uppercase with letter-spacing for section labels.
- **Numeric/tabular values** (counts, wait times, KPIs) should use `font-variant-numeric: tabular-nums` so digits align in tables and stat strips.

### 2.3 Spacing

No spacing tokens are formally declared, but a real working scale exists. Use it rather than picking an arbitrary pixel value:

`4px · 8px · 12px · 14px · 16px · 18px · 20px · 24px`

- Card/panel padding: **12–16px vertical, 14–20px horizontal** (most common: `16px 18px`).
- Gap between inline elements (icon+text, chip contents): **6–10px**.
- Gap between stacked blocks/sections: **10–14px**.
- Table cell padding: **8–12px** vertical, **10px** horizontal.

### 2.4 Borders, radius, shadow

| Value | Use |
|---|---|
| `1px solid var(--hz-border)` | default border for cards, panels, table dividers, inputs |
| `1.5px solid #d8dee7` | search input border (slightly heavier + a distinct shade — this is intentional for the search component specifically) |
| `var(--hz-radius)` = `10px` | cards, panels, surfaces, larger inputs |
| `8px` | buttons, small controls, table-corner rounding |
| `999px` | pills — badges, chips, search box, pagination-adjacent controls |
| `50%` | avatars, circular icon/close buttons, status dots |
| `var(--hz-shadow)` = `0 1px 2px rgba(16,24,40,.06), 0 1px 3px rgba(16,24,40,.08)` | default elevation for any card/panel |
| `var(--hz-shadow-lg)` = `0 10px 30px rgba(16,24,40,.12)` | modals, dropdowns, anything visually "floating above" the page |

Transitions on hover/focus states: **0.12s–0.14s**, on `background`, `border-color`, `color`, or `box-shadow` — never longer than ~0.25s, and avoid animating `transform`/layout properties for simple state changes.

### 2.5 Layout dimensions

| Token | Value |
|---|---|
| `--hz-sidebar-w` | `220px` |
| `--hz-topbar-h` | `64px` (also the sticky-header `top` offset for tables under the topbar) |
| Page background | `var(--hz-bg)` |
| Content padding | `24px` desktop, `14px` at ≤992px |

### 2.6 Breakpoints

There is **one real global breakpoint**: **`992px`** — below this, the sidebar is hidden and content padding shrinks. **There is currently no mobile/tablet replacement for the sidebar** (no hamburger menu, no bottom nav) — this is a known gap, not a pattern to copy. If you need a Medisoft page to work well below 992px today, you must design that navigation replacement yourself; do not assume one exists.

Beyond the global breakpoint, reuse one of these existing component-level values rather than inventing a new one: `640, 760, 900, 1000, 1050, 1100, 1180, 1200, 1250, 1300, 1400px`.

---

## 3. Component specifications

For each component: purpose, structure, states, usage rules, and reference files. Build new instances by composing these, don't invent a new visual for a need already covered here.

### 3.1 Application shell
**Purpose:** the consistent frame every authenticated page lives inside.
**Structure:**
```html
<body class="hz-body">
  <div class="hz-app">
    <aside class="hz-sidebar">…</aside>
    <div class="hz-main">
      <header class="hz-topbar">…</header>
      <div class="hz-content">…page body…</div>
    </div>
  </div>
</body>
```
**Colors:** `--hz-bg` page background, `--hz-navy` sidebar, `--hz-surface` topbar.
**Responsive:** sidebar hides completely at ≤992px (no replacement yet, see §2.6).
**Do:** include the auth/session-timeout check (see reference files) at the top of every authenticated page.
**Don't:** invent a new page wrapper class or a different sidebar width/color.
**Reference:** `care/sections/sidebar.php`, `care/sections/navbar.php`, wrapper markup in `care/worklist.php:112-117`.

### 3.2 Header / Topbar
**Purpose:** page title, contextual chips, global actions, user identity.
**Structure:** `.hz-topbar` → `.hz-title` (muted label + bold value) → `.hz-chip`(s) → `.hz-spacer` → icon buttons (`.hz-icon-btn`) → `.hz-user` (`.hz-avatar` initials + name/role) → logout (`.hz-btn.hz-btn-primary.hz-btn-sm`).
**Typography:** title 14px muted, bold value inherits `--hz-text`.
**Do:** keep the topbar height fixed at `--hz-topbar-h` (64px) so sticky table headers elsewhere continue to line up under it.
**Don't:** add a second header row or vary topbar height per page.
**Reference:** `care/sections/navbar.php`.

### 3.3 Sidebar / Navigation
**Purpose:** primary module navigation.
**Structure:** `.hz-brand` (logo, 64px band) → repeated `.hz-menu-label` (uppercase section label) + `<ul class="hz-nav"><li><a>` — each link: inline `<svg viewBox="0 0 20 20">` icon + label, `.active` state on the current page.
**Typography:** menu label 10px uppercase +1.2px letter-spacing; nav item 13.5px.
**States:** default (translucent white text), hover (subtle white-tinted background), `.active` (stronger white-tinted background + bold + full-opacity icon).
**Do:** compute `.active` from the current page/service identity, matching the existing pattern (string comparison against a page/service variable set by the parent page).
**Don't:** build a second, differently-styled nav list for a new module — add to the existing sidebar structure.
**Reference:** `care/sections/sidebar.php`.

### 3.4 Breadcrumbs
Not present as a distinct component anywhere in `care` — page identity is instead carried by the topbar title (§3.2) and a page-level title inside the content area. **Do not invent a breadcrumb component for consistency's sake alone**; if a new deeply-nested page genuinely needs one, model it on the topbar's `.hz-title` typography (muted label style) rather than a generic Bootstrap breadcrumb.

### 3.5 Page header (in-content)
**Purpose:** the title/actions row at the top of a page's content area (distinct from the topbar, which is the app-wide chrome).
**Structure (from reports.php, the strongest example):** `.hz-rp-head` (flex, wraps) → `.hz-rp-h1` (page title, 19px/800, `--hz-navy`) → tabs/switcher if the page has modes → `.hz-rp-head-a` (`margin-left:auto`, right-aligned actions).
**Do:** put primary page actions top-right of the page header, following this pattern.
**Reference:** `care/reports.php` head markup (~line 100).

### 3.6 Buttons
**Purpose:** all clickable actions.
**Structure:** `.hz-btn` base + one modifier: `.hz-btn-primary` / `.hz-btn-success` / `.hz-btn-warning` / `.hz-btn-danger` / `.hz-btn-ghost`; add `.hz-btn-sm` for compact contexts (table rows, dialogs).
**Typography:** 13px / weight 500, 12px for `.hz-btn-sm`.
**Colors:** primary = `--hz-primary` fill; success = `--hz-success` fill; warning/danger = tinted background (`*-bg` token) + colored text/border, **not** a solid fill (this is the established convention — warning/danger buttons read as "tinted," not "loud").
**States:** hover darkens (primary/success) or deepens the tint (warning/danger); disabled = 45% opacity, no shadow, `cursor: default`.
**Icon:** either a Font Awesome `<i class="fas ...">` or an inline `<svg>` — pick one **per feature area** and stay consistent within it (don't mix both inside the same button group).
**Do:** use `.hz-btn-ghost` for a button placed on a dark background (e.g. inside the navy patient header).
**Don't:** use raw Bootstrap `.btn-primary`/`.btn-secondary` for new custom UI — reserve those only for content genuinely inside an untouched legacy Bootstrap modal you are not otherwise redesigning.
**Reference:** `care/css/hearts.css:151-175`.

### 3.7 Icon buttons / close buttons
**Purpose:** a button whose content is only an icon (topbar actions, modal close, kebab menus).
**Structure:** circular or square, `border:0`, transparent/tinted background, icon centered.
**Do:** for any new modal's close control, name the class `<component>-x` following the existing convention (e.g. `hz-yourmodal-x`) and give it a 30–36px circular hit target with `50%` radius — this matches every close button in `care` even though (per the audit) they unfortunately don't share one base class yet. If you're touching this area anyway, prefer factoring a shared `.hz-modal-close` instead of adding a fourth variant.
**Reference:** `.hz-apps-x`, `.hz-acctmodal-x`, `.hz-wl-dlg-x` in `care/css/hearts.css`.

### 3.8 Cards / panels
**Purpose:** the default container for any grouped content block.
**Canonical recipe (use this exact recipe for any new card):**
```css
background: #fff;
border: 1px solid var(--hz-border);
border-radius: var(--hz-radius);
box-shadow: var(--hz-shadow);
padding: 16px 18px;
```
A smaller "compact card" variant (used for KPI tiles) uses `9px` radius and `9px 13px`–`9px 16px` padding — use the compact variant only for small stat/KPI tiles, the full recipe for everything else.
**Structure:** optional head (title + optional right-aligned meta/actions) → body → optional foot (usually a single right- or left-aligned action).
**Do:** compose this recipe directly (there is no shared `.hz-card` base class yet in `care` — see §11 on why that's the top consolidation candidate). If you're building new shared infrastructure anyway, introducing a real `.hz-card` class and using it is **encouraged**, not just tolerated.
**Don't:** invent a different card shadow, radius, or padding scheme "because it looks a bit different for this feature."
**Reference:** `.hz-cmp-card`, `.hz-lab-card`, `.hz-triage`, `.hz-outcome` in `care/css/hearts.css`.

### 3.9 Statistic / KPI cards
**Purpose:** headline numbers on a report/dashboard page.
**Structure:** `.hz-rp-kpi` (compact card, §3.8) → bold number (19–30px/800, `tabular-nums`) → small label with optional leading icon glyph. A `.hz-rp-kpi.is-hero` variant uses a navy fill and larger (30px) number for the single most important stat in a group. `.hz-rp-grp` groups several related mini-stats (`.hz-rp-st`) inside one card with a small uppercase group label.
**Colors:** default number color `--hz-navy`; `.is-danger`/`.is-warn` modifiers recolor the number using the semantic tokens when the stat itself represents a problem count.
**Do:** use `.hz-wl-dot` (a small colored circle, §3.15) inline before a stat label when the stat has a status color, exactly as reports.php does.
**Reference:** `care/css/hearts.css` reports KPI block (~line 1493 onward), `care/reports.php`.

### 3.10 Forms — layout, inputs, labels
**Purpose:** any data-entry form.
**Structure:** label above input (`<label for="x">Label</label>` then the control), grouped 2-column on wider screens for related short fields, wrapped in a card (§3.8). Inputs/selects/textareas use plain Bootstrap `.form-control` — **this is intentional**, `care` never re-skinned form controls beyond a border-radius override (`8px`) and a border-color match to `--hz-border`. Do the same: don't invent an `.hz-input` class, just apply the same two overrides if you're styling raw Bootstrap controls in a new context.
**Read-only display fields:** rendered as a `disabled` `.form-control`, not plain text — follow this for consistency even though a `<dl>`/plain-text presentation would also be reasonable; matching the existing pattern matters more here than the abstract "best" choice.
**Required fields:** currently only marked with the invisible HTML5 `required` attribute — no visual asterisk exists in `care`. If your form needs a visible required-marker (recommended for anything beyond a short admin form), introduce one **consistently** as a small addition (e.g. a `*` in `--hz-danger` or `--hz-warning` after the label) and note it in this document's changelog (§16) so it becomes the new default rather than a one-off.
**Help / hint text:** small muted text under a card title or field — currently the same class serves both "section sub-heading" and "field help text" roles; when you have a choice, keep them visually similar (small, muted, `11.5–13px`) but you may use distinct classes if you need to target them separately in CSS.
**Validation messages:** `care` has no shared inline-field-error component. The existing patterns are (a) a page-level success/error banner after a full server round-trip (§3.19), or (b) ad hoc per-feature JS text+class toggling. For a new form, prefer a page-level banner for simple forms; for anything with live client-side validation, add an inline message directly under the field using the same typography as help text but colored `--hz-danger`, and toggle it with a class rather than removing/re-adding the DOM node.
**Reference:** `care/myaccount.php:178-271`, `care/change-password.php`.

### 3.11 Search input
**Purpose:** any live/typeahead search box — this is the most polished, most reusable component in `care`. Reuse it as-is for any new search need.
**Structure:** wrapping `div` → left search icon (inline SVG) → `<input type="search">` (999px pill radius, 40px height for a primary search bar, 30–32px for a compact/secondary one) → a keyboard-shortcut hint badge (e.g. `/`) that fades out on focus → a clear ("×") button that appears once there's input.
**States:** default border `#d8dee7`; hover darkens border slightly; focus shows `--hz-primary` border + a 4px `--hz-primary-light` glow; `.is-live` (has an active query) tints the icon and border primary-colored.
**Do:** reuse this exact structure and states for any new search box in Medisoft.
**Reference:** `care/css/hearts.css:1305-1331` (`.hz-wl-search*`), used at two sizes in `care/worklist.php` and `care/reports.php` (`.hz-rp-find`).

### 3.12 Tables
**Purpose:** any tabular data list.
**Structure:** `<table>` with a **sticky header** (`position: sticky; top: var(--hz-topbar-h)` or `top: 0` inside a scrollable panel), left-aligned uppercase column headers (weight 800, 9.5–12px, muted color), row hover = subtle background tint, an action column (if any) always last.
**Status/severity signaling:** an `inset box-shadow` colored bar on the row's first cell (not a background tint) for emergency/priority rows — reuse this technique rather than a full-row background color, which reads as noisier at scale.
**Grouping:** where rows need a group header (e.g. by triage band, by date), use a synthetic full-width `<tr>` "band" row rather than `:nth-child` zebra striping — `care` does not use zebra striping anywhere; don't introduce it as a new pattern.
**Numeric columns:** right-align, use `tabular-nums`.
**Long text:** clamp to 2–3 lines with `-webkit-line-clamp` rather than truncating with ellipsis, when the full text matters (e.g. free-text complaints) — full text should still be available on hover/print.
**Empty / error state:** replace the table body area with a centered message (icon + bold message + muted sub-text, §3.20), not an empty `<tr>`.
**Pagination:** numbered page buttons (not just prev/next), a "showing X of Y" label, and a per-page selector — see §3.13.
**Do:** match column-header type size and weight to whichever existing table (worklist vs. reports) is the closer analogue for your new table's density needs — but pick one and be consistent within your new feature; don't blend the two scales.
**Reference:** `.hz-wl-t`/`.hz-wl-r` in `care/css/hearts.css:1387-1480` (`care/worklist.php`); `.hz-rp-t` (`care/reports.php`) for a denser, report-style table; `.hz-hmis-t`/`.hz-f-t` only if you are specifically replicating a fixed government/paper form layout — not a general-purpose table pattern.

### 3.13 Pagination
**Purpose:** paging through a long table/list.
**Structure:** numbered page buttons (`.hz-wl-pg`, min 30×30px, `8px` radius) + a `…` gap indicator for skipped ranges + a "showing N–M of T" label + a per-page `<select>`.
**States:** `.is-on` (current page, primary fill); `:disabled` (muted, no pointer).
**Do:** reuse this exact control for any new paginated list rather than a bare prev/next pair or a different numbering style.
**Reference:** `care/css/hearts.css` worklist footer block (~line 1470+), `care/worklist.php:447-480`.

### 3.14 Badges / status pills
**Purpose:** a small colored label communicating category or status.
**Canonical structure:** `.hz-badge` base (999px pill, 11.5px/600, `padding: 2px 9px`) + one modifier: `-info` / `-success` / `-danger` / `-warning` / `-muted` / `-light`.
**Do:** use `.hz-badge-*` for **any new status indicator**, full stop. Map your status's meaning onto the closest existing modifier (e.g. "completed" → success, "overdue" → danger, "pending" → muted or warning depending on severity) rather than adding a new color.
**Don't:** invent a new one-off pill class for a new status set (this happened at least 6 times inside `care` itself — see the audit — don't make it a 7th). Don't use Bootstrap's bare `.badge` for new work.
**Reference:** `care/css/hearts.css:176-187`.

### 3.15 Status dots
**Purpose:** an inline colored circle indicating severity/category, used beside a stat or a patient row where a full badge would be too heavy.
**Structure:** small circle (9–14px), color fill via `currentColor`, an inset ring (`box-shadow: inset 0 0 0 1.5px rgba(16,24,40,.4)`) for definition against light or dark backgrounds.
**Reference:** `.hz-wl-dot` in `care/css/hearts.css`.

### 3.16 Alerts / notices
**Purpose:** a page- or section-level success/error/warning message.
**Structure:** left-accent-bar banner (`border-left: 4px solid <semantic-color>`, tinted background, `6px` radius) for an inline contextual notice; or a full-width top banner with an icon (Font Awesome check/exclamation) for a page-level post-action confirmation.
**Colors:** map directly to the semantic tokens (`--hz-success-bg`/`--hz-warning-bg`/`--hz-danger-bg` background + the matching solid color for text/icon).
**Do:** use the left-accent-bar style for contextual/inline notices (e.g. "this patient has an open referral") and the full-width icon banner for post-submit confirmation/error messages — `care` uses both, for those two different jobs; don't conflate them.
**Reference:** `.hz-patient-alert`, `.hz-acct-msg` in `care/css/hearts.css`; `care/myaccount.php:170-176`.

### 3.17 Modals / overlays
**Purpose:** any dialog that overlays the current page.
**Canonical anatomy:** overlay backdrop (`rgba(16,28,48,.55)`, optional blur) → centered box (`border-radius:14px`, `box-shadow: var(--hz-shadow-lg)`) → head (colored `--hz-navy` band, title + close button top-right) → scrollable body → optional footer with right-aligned actions.
**Canonical JS behavior (use this for any new overlay):**
1. Toggle a `hidden` attribute on the modal root (not a Bootstrap `.show`/`.fade` dance) + add/remove a `body.<name>-open` class (to lock page scroll).
2. Save `document.activeElement` before opening (falling back to the trigger button if it's `body`); restore focus to it on close.
3. Focus the first close/focusable element inside the modal on open.
4. Close on Escape key and on backdrop click, both via a single delegated listener.
5. Guard trigger clicks: skip `preventDefault()` when `metaKey || ctrlKey || shiftKey || altKey || button !== 0` so ctrl/cmd-click-to-new-tab still works.
6. Escape/innerHTML-sanitize any interpolated text before inserting it.
**Do:** copy `care/js/apps-modal.js` or `care/js/account-modal.js` as your starting point for a new overlay's JS — they are the cleanest, smallest implementations of this pattern in the codebase (cleaner than the equivalent logic embedded in `care-modal.js`).
**Don't:** reach for Bootstrap's modal API for a *new* overlay just because Bootstrap is on the page — the plain hidden+class pattern above is the established convention for anything `care` built itself; Bootstrap's own modal is only still used for pre-existing dialogs `care` didn't rebuild.
**Reference:** `care/js/apps-modal.js`, `care/js/account-modal.js`, `.hz-acctmodal*` in `care/css/hearts.css:1865-1936`.

### 3.18 Dropdowns
No bespoke dropdown component exists in the audited `care` files beyond native `<select>` (styled per §3.10) and the per-page-select in pagination (§3.13). For a new dropdown/menu need, use Bootstrap's dropdown component with the same border-radius/shadow overrides already applied to Bootstrap modals (`8px` radius, `var(--hz-shadow-lg)`) rather than inventing a custom one.

### 3.19 Tabs / stepper / view switcher
**Purpose:** switching between mutually-exclusive views/modes on one page.
**Two canonical variants, pick based on context:**
- **Segmented pill switcher** (`.hz-rp-tabs`): a rounded-rect container with a subtle background, individual pill buttons, the active one lifted with a white background + small shadow. Use this for switching **report/view type** on a page (few options, no deep nesting).
- **Underline stepper** (the clinical-visit stepper): horizontal tabs with a bottom border indicator and a numbered circle badge per step, active tab colored primary with a bold underline. Use this for a **sequential, multi-step process** (a form/workflow with ordered steps).
**Don't:** build a third tab visual for a need either of these already covers — the audit found a third, page-local implementation (`.hz-anc-views`) that duplicated the segmented-switcher concept for no discernible functional reason; don't repeat that.
**Reference:** `.hz-rp-tabs` in `care/css/hearts.css` / `care/reports.php`; `#v-pills-tab`/`.hz-step` stepper styling in `care/css/hearts.css:252-289`.

### 3.20 Empty / loading / error states
**Purpose:** what to show a table/panel/section when there's nothing to display, it's still loading, or it failed.
**Canonical structure (`.hz-rp-state`):** centered column — icon (20px, muted or semantic-colored) → bold message (14px/700) → muted sub-text (12.5px, max ~54 characters per line). Modifiers: `.is-idle` (soft primary icon, "nothing selected yet"), `.is-err` (danger-tinted background + colored icon/text), `.is-busy` (primary-colored icon, use with a simple "Loading…" message — no spinner animation library needed, a static icon + text is the established convention).
**Do:** use this component for any new panel/table's empty/loading/error state instead of a bespoke message div.
**Don't:** blank out an entire section on a transient error if there's a reasonable "last good" state to keep showing instead (see `care/js/apps-modal.js`'s explicit "keep the grid visible on a failed refresh" behavior) — prefer that pattern for anything that auto-refreshes.
**Reference:** `.hz-rp-state` in `care/css/hearts.css`, used throughout `care/reports.php`.

### 3.21 Reports
**Purpose:** a filterable, printable data report.
See the full Report page pattern in §4.5 — reports.php is the single most complete, well-executed page in `care` and the strongest reference for any new reporting screen, including its dedicated print stylesheet.

---

## 4. Standard page patterns

### 4.1 Application shell
Every authenticated page starts with the shell in §3.1, plus the auth/session-timeout boilerplate currently duplicated at the top of every `care` page (session check, redirect-to-login, 900s idle timeout). If you're building shared infrastructure, factoring this into one include is explicitly recommended (§11) — but every existing page does it inline today, so a new page following that same inline pattern is still "correct" by current convention.

### 4.2 List page
Directly observed in `care/worklist.php`:
```
Application shell
→ Page header (title + primary action, if any)
→ Search + filter controls (search input §3.11, quick-filter chips/day-picker)
→ Table (§3.12) — sticky header, banded grouping, status signaling, action column
→ Pagination (§3.13)
→ Empty/error state (§3.20) in place of the table when there's nothing to show
```

### 4.3 Detail page
**Not directly present** as a single-record "detail view" in the audited `care` files — the closest analogues are `myaccount.php` (a single-entity edit view) and a worklist row's "Open care" action (which opens the full clinical-visit stepper, not a lighter detail view). Until a real detail page exists in `care` to reference, synthesize one from the closest available pieces rather than inventing new visuals:
```
Application shell
→ Page header (entity name/identifier + primary actions, top-right per §3.5)
→ Summary card (§3.8) — key fields at a glance, using the disabled-form-control convention (§3.10) for read-only data
→ Additional information sections as further cards (§3.8), each with a head/body
→ Related records as a table (§3.12) if applicable
```
Flag this pattern as provisional in your PR/commit description if you build the first real instance of it, and consider adding it to `care` and back to this document (§16) once it exists.

### 4.4 Create/Edit page
Directly observed in `care/myaccount.php` and `care/change-password.php`:
```
Application shell
→ Page header
→ Single card (or a few cards, if the form has distinct sections) — head (title + optional sub/help text) → 2-column field grid (§3.10) → footer with a single right/left-aligned submit button
→ Page-level success/error banner (§3.16) after submit
→ Optional iframe-embeddable / chrome-less mode if this form needs to be opened from a modal elsewhere (see `$hz_embed` pattern in myaccount.php)
```

### 4.5 Report page
Directly observed in `care/reports.php` — the strongest, most complete pattern in `care`; use it as the template for any new reporting screen:
```
Application shell
→ Page header with a segmented tab switcher (§3.19) if the report has multiple modes
→ Filter bar (§3.8 card recipe) — date range + quick-preset chips + removable filter chips, primary "Run" action right-aligned
→ KPI strip (§3.9) summarizing the filtered result set
→ Scrollable data table (§3.12) or a form-facsimile grid if replicating a fixed external form (e.g. a government reporting form)
→ Collapsible definitions/help (`<details>`) if the report has jargon/codes to explain
→ Dedicated print stylesheet (@media print) — hide interactive chrome, show a print-only header, unclamp truncated text, tighten table padding for paper
```

### 4.6 Dashboard
**Not directly present** as a distinct page in the audited `care` files. `reports.php`'s KPI strip (§3.9, §4.5) is the closest existing analogue for "at-a-glance summary numbers." If a true multi-widget dashboard is needed, compose it from: page header (§3.5) → a KPI strip (§3.9) → one or more cards (§3.8) each containing either a table (§3.12) or a chart. For charts, note that `care` has **no charting library** — its two chart instances (growth curves, clinical trend lines) are hand-drawn inline SVG polylines. Decide deliberately whether a new dashboard's charts should follow that same hand-rolled approach (zero new dependency) or introduce a charting library (a real architectural decision, not a pure styling one — flag it for discussion rather than deciding unilaterally).

---

## 5. Rules for Building New Features

Before implementing any new UI in Medisoft:

1. **Check this document first.** Read the relevant component spec (§3) and page pattern (§4) before writing markup or CSS.
2. **Identify an existing component that matches the requirement.** Search this document, then `care/css/hearts.css`, for a class/pattern that already solves the problem.
3. **Reuse the established component/pattern whenever one exists.** Copy its structure, class names (or the equivalent naming convention scoped to your feature), and states.
4. **Do not create a new visual pattern when an existing one already solves the problem** — this includes not adding a 4th modal style, a 7th badge family, or a new card recipe.
5. **Follow the canonical design tokens (§2)** for every color, size, radius, and shadow. Never write a bare hex value or an arbitrary pixel size that isn't one of the documented scale values.
6. **Follow the established responsive behavior (§2.6)** — reuse an existing breakpoint value; if you need mobile support the sidebar doesn't yet provide, design and document that solution rather than quietly working around the gap per-page.
7. **Keep spacing, typography, borders, colors, and interaction states consistent** with the nearest equivalent component in this document.
8. **Preserve the existing Medisoft information hierarchy** — status/severity signaling before secondary detail, primary action visually dominant, muted text for meta information.
9. **Avoid introducing arbitrary styles** — no new one-off inline `style="..."` attributes for anything expressible via an existing token or class.
10. **Test the feature against this design system before considering it done** — use the checklist in §12.

---

## 6. Rules for Modifying Existing Features

When changing an existing page or feature:

1. **Preserve its business logic** unless the task explicitly requires changing it.
2. **Preserve existing functionality** — a visual/consistency pass should not change what the feature does.
3. **Identify the page's current UI pattern** — which component/page pattern in this document is it closest to?
4. **Compare it against the canonical pattern** — is it using the current card recipe? The current badge system? The current table conventions?
5. **Fix visual inconsistencies when appropriate** — but scope this deliberately; don't let a functional bug fix balloon into an unplanned visual rewrite, and don't let a visual cleanup silently touch logic.
6. **Avoid introducing another competing design** — if the page already has its own bespoke (but internally consistent) pattern and your task doesn't call for a visual pass, it's often better to leave it than to half-migrate it.
7. **Reuse existing components** for anything you do touch.
8. **Maintain responsive behavior** — don't regress whatever breakpoint behavior the page already had.
9. **Maintain accessibility** — don't remove ARIA attributes, keyboard handling, or focus management that's already there (some pages, like `complaints.php`'s combobox, are ahead of the rest of the app on this — don't downgrade them while "cleaning up").
10. **Do not unnecessarily rewrite working legacy code** — a page that looks a little dated but works and isn't part of the current task's scope does not need to be touched.

**Before changing anything that conflicts with this design system, determine whether the difference is intentional or legacy/inconsistent:**
- *Intentional* signals: a comment explaining the deviation, a genuinely different use case (e.g. a printed-form facsimile table is legitimately not a data table), or a deliberate recent change (check git history/commit messages).
- *Legacy/inconsistent* signals: no explanation, an older `git blame` date than the component it's supposed to match, or a pattern that exists nowhere else and solves a problem the design system already solves elsewhere.

Only change confirmed legacy/inconsistent patterns; leave intentional deviations alone unless the task specifically asks you to reconsider them.

---

## 7. Bringing Legacy Pages Into the Medisoft Design System

> When working on a legacy Medisoft page that does not visually feel like the rest of the application, progressively bring its UI into alignment with the canonical design system instead of creating another independent design language.

Process:
```
Current page
      ↓
Canonical care patterns (this document, §2-4)
      ↓
Identify differences
      ↓
Classify differences (intentional vs. legacy/inconsistent — §6)
      ↓
Apply appropriate design-system components to confirmed-legacy differences
      ↓
Verify functionality remains unchanged
```

**Prioritize in this order** (fix foundational/structural mismatches before cosmetic ones — each later item is easier to get right once the earlier ones are consistent):

1. Application shell (§3.1/§4.1)
2. Header/topbar (§3.2)
3. Sidebar/navigation (§3.3)
4. Page header (§3.5)
5. Typography (§2.2)
6. Colors (§2.1)
7. Spacing (§2.3)
8. Forms (§3.10)
9. Tables (§3.12)
10. Buttons (§3.6)
11. Cards (§3.8)
12. Alerts/statuses (§3.14, §3.16)
13. Responsive behavior (§2.6)
14. Remaining page-specific styling

**Do not blindly rewrite the page.** Bring it into alignment incrementally, verifying functionality at each step, and stop once the page reads as part of the same product — a legacy page doesn't need every pixel to match `care` exactly, it needs to stop looking like a different application.

---

## 8. Instructions for AI Coding Agents

> Before writing UI code for Medisoft, read this document.

> Treat this document as the canonical Medisoft design-system specification.

> When an existing component or pattern (§3, §4) satisfies the requirement, reuse it rather than creating a visually different implementation.

> When no existing component satisfies the requirement, design the new component so that it is visually and behaviorally consistent with the documented tokens (§2) and the nearest analogous component (§3) — extend the system, don't sidestep it.

> Do not introduce arbitrary colors, fonts, spacing, border radii, shadows, button styles, card styles, or layout patterns not found in §2–§3.

> Do not introduce a competing design system, even a well-intentioned one — this includes not adopting a CSS framework, utility-class system, or component library not already in use (§13).

> Do not make Medisoft pages look like unrelated modern SaaS templates. The reference is `care`'s dense, clinical, information-forward style — not a generic dashboard-template aesthetic.

> The final result should feel as though the feature was designed as part of the same Medisoft product from the beginning.

> If a task requires a genuinely new pattern this document doesn't cover, say so explicitly, propose the new pattern by composing existing tokens, and flag it for addition to this document (§16) rather than silently inventing and shipping it.

---

## 9. Decision process for new UI

```
Need a UI element?
        │
        ▼
Does this document (§3) already have a component for it?
        │
   ┌────┴────┐
   YES       NO
    │         │
    ▼         ▼
Reuse it   Check care/css/hearts.css and the
           audit (docs/CARE_DESIGN_SYSTEM.md)
           for an unconsidered existing pattern
              │
              ▼
       Is there an equivalent?
          │          │
         YES         NO
          │           │
          ▼           ▼
       Adapt it   Compose a new pattern
       (and add                │
       it to §3            strictly from
       if it's                 │
       genuinely          existing tokens (§2)
       missing)                │
                                ▼
                        Flag it for review and
                        addition to this document
                        (§16) once confirmed
```

---

## 10. Preventing Design Drift

Every new feature built without checking this document is an opportunity for Medisoft to slowly diverge into several different-looking products — this already happened *inside* `care` itself (the audit found 3–6 independent implementations of the same badge/card/modal concept, each introduced by a different feature at a different time). Left unchecked, the same drift happens at the whole-application scale:

- a slightly different blue for "primary" on a new page
- a new button shape or corner radius "because it looked fine"
- a new card style with its own shadow/padding
- new spacing values that don't match the established scale
- a new typography size introduced ad hoc instead of reusing §2.2's scale
- a new table design solving a problem §3.12 already solves
- a new modal design instead of reusing §3.17's pattern
- new form controls that don't match §3.10's conventions

**The rule:** every new visual decision must be traceable to an existing token or component in this document. If it isn't, that's a signal to either reuse something that already exists, or to deliberately extend the system and document the extension (§16) — not to quietly add a one-off.

---

## 11. Known consolidation opportunities (fix here, then reuse everywhere)

These are the specific places where `care` itself has not yet converged on one canonical implementation. If your task touches one of these areas, prefer consolidating it (inside `care` first) over adding yet another variant:

| Area | Current state | Target |
|---|---|---|
| Cards | 10+ independent declarations of the same 5-property recipe (§3.8), no shared base class | introduce a real `.hz-card` class |
| Badges/status pills | 6 independent families (§3.14) | consolidate onto `.hz-badge-*` |
| Modal chrome | 3 custom conventions + raw Bootstrap (§3.17) | one shared modal base |
| Modal open/close JS | 3 near-identical implementations (§3.17) | one shared `hzOverlay()` helper |
| Pagination | 2 independent implementations (§3.13) | one shared helper |
| Loading/empty/error state | 4–5 independent idioms (§3.20) | standardize on `.hz-rp-state` |
| Page shell + auth boilerplate | duplicated per page (§3.1) | a real shared layout include (do this last — highest blast radius) |

Full detail and file:line references for each are in `docs/CARE_DESIGN_SYSTEM.md` §8–9.

---

## 12. Medisoft UI Completion Checklist

Use this before considering any UI task complete:

```
[ ] Uses canonical Medisoft colors (§2.1) — no new hex values
[ ] Uses canonical typography (§2.2) — sizes/weights from the documented scale
[ ] Uses canonical spacing (§2.3)
[ ] Uses canonical border/radius/shadow values (§2.4)
[ ] Uses existing components where appropriate (§3), not new one-offs
[ ] Uses the standard application shell (§3.1/§4.1)
[ ] Uses the standard page-header pattern (§3.5)
[ ] Uses canonical buttons (§3.6) — correct modifier for the action's semantics
[ ] Uses canonical forms (§3.10) — Bootstrap .form-control + the two documented overrides
[ ] Uses canonical tables (§3.12) — sticky header, status-bar signaling, no zebra striping
[ ] Uses canonical cards (§3.8) — exact recipe, not an approximation
[ ] Uses canonical alerts/statuses (§3.14, §3.16)
[ ] Uses canonical modals (§3.17), including the standard open/close JS behavior
[ ] Responsive behavior matches Medisoft (§2.6) — reused breakpoint, sidebar behavior accounted for
[ ] No arbitrary visual styles introduced (no stray inline `style=`, no new hex/px values)
[ ] No competing design language introduced (no new CSS framework, no unrelated visual style)
[ ] Existing functionality preserved (for modifications to existing features)
[ ] Accessibility considered — keyboard access, focus management, ARIA where the existing pattern has it
[ ] Legacy inconsistencies addressed where in scope, left alone where out of scope (§6)
[ ] Directory/facility independence preserved — no hardcoded install-path or facility assumptions (§15)
[ ] Page feels like part of the same Medisoft product as `care`
```

---

## 13. Architectural constraint

The design system runs on Medisoft's existing stack and must stay compatible with it:

- **Bootstrap 5.3** (CSS vendored locally, JS bundle currently CDN-loaded — see the note below) + **Font Awesome** (vendored locally) + **jQuery 3.6** (currently CDN-loaded) + hand-authored `hearts.css` on top, with a small number of hand-authored vanilla-JS files for interaction (no framework).
- **No build step, bundler, or preprocessor** — everything is authored and served directly.
- **Do not introduce** React, Vue, Next.js, Tailwind, a new component framework, or any other frontend framework/rewrite to achieve design consistency. The objective is design consistency, not architectural modernization — if such a migration is ever independently justified, it is a separate decision from this document's scope.
- **Do vendor CDN-loaded libraries locally** if you're touching a page's `<head>` anyway — Bootstrap's JS bundle and jQuery currently load from CDN despite the application having facilities with no reliable internet (an existing, documented tension worth closing opportunistically, not as a mandatory blocking task).

---

## 14. Deployment and Directory Independence

Because Medisoft may be installed under different directory names, and each facility runs against its own database, the UI must not depend on any specific installation path or facility identity:

- **Never hardcode** `/medisoft/`, `/medisoft-2026/`, a facility name, or any other install-path assumption into CSS, JS, `<link>`/`<script>` `src`/`href` values, or generated URLs.
- **Do** use the project's existing dynamic base-URL mechanism (`BASE_URL`, computed per-request in `link_base_url.php`) for any server-rendered path, and `__DIR__`-relative PHP includes.
- **Do** use relative paths (`../`, or a page-templated JS base constant / `HZ.api`-style relative default) for any client-side asset or API reference — never an absolute path or a literal hostname.
- The visual system must render identically whether the application is installed as `medisoft`, `medisoft-2026`, `hospital-a`, or any other folder name.
- **One existing gap to avoid repeating:** `care/reports.php` currently hardcodes `address_id = 1` to resolve "the" facility name for a report header — a single-tenant assumption that doesn't fit the per-facility-database architecture. Don't introduce a similar assumption in new code; resolve facility identity from the current request/session context instead of a fixed row.

---

## 15. Updating the Design System

This document will need to evolve as Medisoft grows. When you introduce something genuinely new:

1. **Determine whether it is genuinely new** — re-check §3/§4 and the deeper audit (`docs/CARE_DESIGN_SYSTEM.md`) first; most "new" needs turn out to already have a component.
2. **Check whether an existing component can be extended instead** of adding a new one (e.g. a new badge color mapped onto an existing modifier, rather than a new badge family).
3. **Avoid creating duplicate components** — if you're about to add a 2nd card style or 7th badge family, stop and reconsider.
4. **If the new pattern is genuinely canonical, update this file** — add it to the relevant §3/§4 section with the same structure (purpose/structure/states/do/don't/reference) used throughout.
5. **Add its reference implementation** to §16.
6. **Make future features use the updated pattern** — treat the update as the new default, not an alternative.

This keeps the design system accurate and prevents it from becoming a stale document nobody trusts.

---

## 16. Reference Implementations

| Component / Pattern | Reference |
|---|---|
| Application shell | `care/sections/sidebar.php`, `care/sections/navbar.php`, wrapper markup in `care/worklist.php:112-117` |
| Design tokens (source of truth) | `care/css/hearts.css:5-31` (`:root`) |
| Design tokens (standalone reference copy) | `care/css/care-design-tokens.css` |
| List page | `care/worklist.php` |
| Report page (dashboard-adjacent) | `care/reports.php` (the strongest single page in `care`) |
| Create/Edit page | `care/myaccount.php`, `care/change-password.php` |
| Forms | `care/myaccount.php:178-271` |
| Tables (list/queue style) | `care/css/hearts.css:1387-1480`, `care/worklist.php` |
| Tables (report style) | `care/reports.php`, `.hz-rp-t` in `care/css/hearts.css` |
| Buttons / badges | `care/css/hearts.css:151-187` |
| Search input | `care/css/hearts.css:1305-1331` |
| Modal (JS behavior, cleanest examples) | `care/js/apps-modal.js`, `care/js/account-modal.js` |
| Modal (visual, account popup) | `care/css/hearts.css:1865-1936` |
| Tabs — segmented switcher | `care/reports.php` (`.hz-rp-tabs`) |
| Tabs — sequential stepper | `care/css/hearts.css:252-289`, clinical-visit stepper via `care/js/care-modal.js` |
| Empty/loading/error states | `.hz-rp-state` in `care/css/hearts.css`, used throughout `care/reports.php` |
| Print stylesheet | `care/css/hearts.css:1748-1780` (`@media print`), `care/reports.php` |
| Full audit (rationale, inconsistency inventory, roadmap) | `docs/CARE_DESIGN_SYSTEM.md` |

---

## 17. Final statement

Any competent developer or AI coding agent can read this document alone and build or modify a Medisoft feature without accidentally introducing a different visual language. Any existing Medisoft page that currently does not feel like it belongs to the same product as `care` can use this document to systematically bring its UI into alignment — following §7's prioritized order, verifying functionality at each step, without a wholesale rewrite.

The goal is not a superficial style guide. It is a working development standard: concrete tokens, component rules, page patterns, reference implementations, and a completion checklist — enough to make every part of Medisoft, old and new, read as **one coherent product**.
