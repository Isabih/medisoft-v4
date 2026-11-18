# Medisoft Design System

**The design authority for all Medisoft UI work.**

Read this document before you build or change anything a user sees in Medisoft: a page, a feature, a form,
a table, a dashboard, a report, a modal, navigation, filters or search, a new module, a refactor, a fix, or
the modernisation of a legacy page. It is self-contained: the tokens, component recipes, page patterns and
rules you need are all here. You should not have to open `care/` to make an ordinary design decision.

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

**Companion documents.** `docs/CARE_DESIGN_SYSTEM.md` is the audit behind this file: counts, every
inconsistency found, defects, dependency traces. `care/css/care-design-tokens.css` is the machine-readable
token list (a reference file, not linked by any page). When this document and the code disagree on a value,
the code (`care/css/hearts.css`) wins — then fix this document (§15).

---

## Quick start (read this if nothing else)

1. Every page sits in the **application shell**: navy sidebar, 64px white topbar, content on `#F5F7FA` (§3.1).
2. Colours come from the **`--hz-*` tokens** in `care/css/hearts.css`. Never write a new hex value (§2.1).
3. Containers use the **card recipe**: white, 1px `#E4E7EC` border, 10px radius, `--hz-shadow`, `16px 18px` padding (§3.8).
4. Actions use **`.hz-btn`** + one modifier; warning/danger buttons are *tinted*, not solid (§3.6).
5. Status uses **`.hz-badge-*`**, **status dots** and the **3px inset row bar** — colour plus shape/text (§3.14–3.15).
6. Type is the **system font at 14px**; UI text 11–13px; 700 is the main weight; labels are small uppercase (§2.2).
7. Empty/loading/error states use **`.hz-rp-state`**; never leave a blank area (§3.20).
8. Overlays follow **one behaviour**: `hidden` attribute, body scroll-lock class, focus save/restore, Escape and backdrop close (§3.17).
9. URLs come from the app's **path helpers**, never from a folder name (§14).
10. Before you finish, run the **checklist** (§12).

---

## 0. Where this comes from

`medisoft/care` (the clinical worklist, the reports page and the clinical-visit modal) is the **reference
implementation** of the Medisoft visual language. It is the one part of the codebase where a real design
system was built and applied: one stylesheet (`care/css/hearts.css`), one namespace (`.hz-*`), 22 colour and
layout tokens, and a repeatable component vocabulary.

```
medisoft/care  (concrete implementation)
      ↓
design language   (colours, type, spacing, shapes actually used)
      ↓
design system     (tokens + reusable components + page patterns — this document)
      ↓
all Medisoft modules
```

The goal is **not** to make every page look like one `care` page. The goal is that every page is built
from the same tokens and components, so the whole application reads as one product.

`care` is not perfect. Over time it grew 2–5 variants of several components (cards, badges, segmented
controls, overlays, close buttons). This document names the **canonical** form of each and treats the rest
as drift (§10). Two things inside `care/` are explicitly **not** part of the system:

- the **legacy override layer** in `hearts.css` that restyles old Bootstrap consultation markup by id and
  `!important` (`#v-pills-tab`, `#nav-tabContent`, `.questions table`, `.hz-triage .col-md-*`);
- the **dashboard stylesheets** `care/css/anc-dash.css` and `care/css/mat-dash.css` — a generated copy of
  another application's CSS with its own unprefixed tokens, `.btn`, `.badge`, `.panel` and `.stat`.

Do not copy either into new work.

---

## 1. Design principles

These principles are what the code of `care` consistently does.

- **Information density over whitespace.** Base text is 14px, most UI text 11–13px, table rows ~40px,
  card padding 16px. A clinician should see their working set (queue, vitals, flags) without scrolling.
  Medisoft is a working clinical tool, not a marketing site.
- **A navy frame, a quiet surface, one blue.** Navy (`#1B3B6F`) frames the app and carries headings and
  figures. The work surface is near-white. One blue (`#2C7BE5`) marks primary actions, focus and the current
  selection. Everything else that is coloured means something.
- **Colour carries meaning, never decoration.** The palette is semantic: primary, success, warning, danger,
  accent (priority), navy. A new colour is almost never the answer to a visual problem.
- **Status is visible before text is read.** Emergency/priority rows carry a 3px inset bar; triage bands are
  colour dots; lab, payment and outcome states are tinted pills. Status always pairs colour with a shape,
  a letter or a word, so it survives black-and-white printing and colour-blindness.
- **Figures are first-class.** Counts, waits and KPIs are bold, navy and set in tabular figures so columns
  align.
- **Search and filtering are part of the page, not an add-on.** The pill search box with its `/` shortcut and
  the segmented filters with live counts are the most polished parts of `care`; reuse them.
- **Honest states.** Every panel has an explicit idle, loading, empty and error state. A failed refresh keeps
  the last good data and says it is stale — it never silently shows an empty list.
- **Quiet motion.** 0.12–0.15s colour/border/shadow transitions only. Nothing slides, bounces or animates
  layout.
- **Consistency over local optimisation.** The main failure seen in `care` itself is a feature solving an
  already-solved problem with a new class. Always ask "does Medisoft already have this?" first.
- **Progressive, non-destructive change.** The system is a set of conventions layered on the existing PHP +
  Bootstrap + hand-written CSS stack. Nothing here requires a framework or a rewrite.
- **Location independence.** The UI must render identically under any install folder and against any
  facility database (§14).
- **Legibility is accessibility.** Readable sizes, sufficient contrast, visible focus and keyboard access take
  priority over density when they conflict.

---

## 2. Design tokens

Tokens are CSS custom properties declared once in the `:root` of `care/css/hearts.css` (lines 3–29). Use
`var(--hz-…)` in all new CSS. **Do not invent values.**

### 2.1 Colours

**Live tokens**

| Role | Token | Value | Use |
|---|---|---|---|
| Primary | `--hz-primary` | `#2C7BE5` | primary buttons, links, focus border, current/selected state |
| Primary hover / active | `--hz-primary-dark` | `#1B5DB8` | primary hover; text on primary-light |
| Primary tint | `--hz-primary-light` | `#E1ECF9` | selected/hover fill, focus ring, info badge background |
| Brand / chrome ("secondary") | `--hz-navy` | `#1B3B6F` | sidebar, page titles, figures, navy bands |
| Brand dark | `--hz-navy-dark` | `#122C56` | sidebar brand band |
| Accent (priority) | `--hz-accent` | `#F39200` | priority rows/flags, yellow triage band, "result back" — emphasis, not error |
| Page background | `--hz-bg` | `#F5F7FA` | page and modal-body background |
| Surface | `--hz-surface` | `#FFFFFF` | cards, panels, topbar, dialogs |
| Neutral fill | `--hz-gray-bg` | `#F1F3F6` | segment tracks, band rows, muted badges, hover on white buttons |
| Border | `--hz-border` | `#E4E7EC` | every default border and divider |
| Text | `--hz-text` | `#1F2A37` | body text |
| Muted text | `--hz-muted` | `#6B7280` | secondary text, labels, captions |
| Success | `--hz-success` / `--hz-success-bg` | `#28A745` / `#E6F5EB` | done, paid, ready, negative test |
| Warning | `--hz-warning` / `--hz-warning-bg` | `#D97706` / `#FEF3E2` | caution, awaiting, stale |
| Danger | `--hz-danger` / `--hz-danger-bg` | `#E63946` / `#FDECEC` | emergency, error, high value, destructive |
| Info | `--hz-info` / `--hz-info-bg` | `#2C7BE5` / `#E1ECF9` | identical to primary/primary-light; "primary blue in an informational role" |

**State colours (derived, already in use)**

| State | Recipe |
|---|---|
| Hover on a white control | background `--hz-gray-bg` |
| Hover on a primary control | background/border `--hz-primary-dark` |
| Hover on an interactive outline (chip, tile, pager) | border `--hz-primary` |
| Row hover | `#fafbfd` |
| Active / selected (segment, page, tab) | white button on grey track with navy text, or primary fill (pager), or primary underline (tabs) |
| Focus | border `--hz-primary` + ring `0 0 0 3px var(--hz-primary-light)`; or `outline: 2px solid var(--hz-primary); outline-offset: 2px` |
| Disabled | `opacity: .45; cursor: default; box-shadow: none` |
| On navy | white text; muted `rgba(255,255,255,.72)`; fills `rgba(255,255,255,.12–.16)`, borders `.22–.25` |

**Recurring values that are not tokens yet** (use these exact values; they are proposed for promotion in
`care/css/care-design-tokens.css`)

| Value | Proposed name | Use |
|---|---|---|
| `#1e7d38` | `--hz-success-text` | text on `--hz-success-bg` |
| `#7c3d00` | `--hz-warning-text` | text on `--hz-warning-bg` when amber `#D97706` is too light |
| `#98a1ae` | `--hz-faint` | table column headers, placeholders, hints |
| `#b6bdc8` | `--hz-faintest` | zero values, disabled figures |
| `#eef0f4` | `--hz-divider` | row dividers inside tables |
| `#fafbfd` | `--hz-row-hover` | row hover, sub-panel background |
| `#fcfdfe` | `--hz-footer-bg` | panel and dialog footers |
| `#c9dcf5` | `--hz-primary-border` | border on primary-light surfaces |

`--hz-purple` does **not** exist. If a chart needs a series colour outside the semantic palette, raise it as
a design decision (§15) instead of picking one.

### 2.2 Typography

- **Font family:** `"Segoe UI", system-ui, -apple-system, "Inter", Roboto, sans-serif`, set once with
  `!important` on `html, body.hz-body`. System fonts only — nothing is downloaded. Monospace (rare):
  `ui-monospace, Consolas, monospace`.
- **Base:** 14px, line-height 1.45, colour `--hz-text`.
- **Weights:** 500 (buttons, default UI), 600 (emphasis, chips, menu items, form labels in legacy forms),
  **700 (headings, active states — the workhorse)**, 800 (figures, page titles, micro-labels). Avoid 400 for
  UI labels and avoid 900.
- **Tabular figures:** `font-variant-numeric: tabular-nums` on every count, wait time, money value and KPI.
- **Uppercase** only for micro-labels and column headers, always with positive letter-spacing.

**Type scale (roles)** — there are no global `h1–h6` styles; roles are carried by component classes.

| Role | Size / weight | Other | Example class |
|---|---|---|---|
| Page title | 19px / 800 | `--hz-navy`, letter-spacing −0.3px | `.hz-rp-h1`, `.hz-wl-h1` |
| Patient name (navy header) | 20px / 700 | white | `.hz-patient-name` |
| Large overlay title (navy band) | 17px / 700 | white | `.hz-apps-head h2` |
| Dialog title | 15px / 700 | `--hz-navy` | `.hz-wl-dlg-head h2` |
| Card / section title | 14–15px / 700 | `--hz-text` or navy | `.hz-launch-title` |
| Body / table text | 13px | line-height 1.45 | `.hz-wl-t`, `.hz-rp-t` |
| Dense table cell | 12.5px | line-height 1.4 | `.hz-rp-t td` |
| Button | 13px / 500 (small 12px) | | `.hz-btn`, `.hz-btn-sm` |
| Meta / sub-line / help | 11.5–12.5px | `--hz-muted` | `.hz-wl-sub`, `.hz-rp-note` |
| Badge | 11.5px / 600 | | `.hz-badge` |
| Form field label | 11px / 700 | uppercase, +0.5px, muted | `.hz-wl-f > span` |
| Section micro-label | 10–11px / 700–800 | uppercase, +0.5–1.2px, muted/faint | `.hz-menu-label`, `.hz-rp-fld-l` |
| Table column header | 9.5px / 800 | uppercase, +0.6px, `#98a1ae` | `.hz-wl-t thead th` |
| KPI figure | 19px / 800 (hero 30px) | navy (hero: white on navy), tabular | `.hz-rp-kpi b` |

Line heights: 1.45 base; 1.5–1.55 for paragraphs and notes; 1–1.15 for figures; 1.2–1.25 for buttons and
names.

### 2.3 Spacing

There are no spacing tokens; use this scale (it is what the code uses):

`2 · 4 · 6 · 8 · 10 · 12 · 14 · 16 · 18 · 20 · 24 px`

| Role | Value |
|---|---|
| Gap between icon and text, chip contents | 6–8px |
| Gap between controls in a toolbar | 8px |
| Gap between groups in a bar | 10–16px |
| Vertical rhythm between stacked blocks | **14px** (`margin-bottom: 14px`) |
| Card padding | **16px 18px** (bars and compact cards 9–12px × 13–16px) |
| Content padding | 20px 24px 40px (14px at ≤992px) |
| Table cells | 10px (queue rows), 8px 10px (headers and report cells) |
| Badge / chip padding | 2px 9px (badge), 3px 10px (chip), 4px 11px (date/quick chip) |

### 2.4 Borders, radius, shadows

**Borders:** 1px `--hz-border` for cards, panels, inputs and dividers; row dividers `#eef0f4`; the search box
uses `1.5px solid #d8dee7` (intentional); status bars are `inset 3px` box-shadows, not borders; inline notices
use a 4px left border.

| Radius | Use |
|---|---|
| `var(--hz-radius)` = 10px | cards, panels, bars, segment tracks |
| 9px | compact/KPI cards, dialog form fields, date field |
| 8px | buttons, inputs, selects, small controls, pager buttons |
| 7px | buttons inside a segmented track, menu items, small square icon buttons |
| 6px | inline notices, tiny delete buttons |
| 12–14px | dialogs and overlays |
| 999px | pills: badges, chips, the search box |
| 50% | avatars, status dots, round close buttons |

| Shadow | Value | Use |
|---|---|---|
| `--hz-shadow` | `0 1px 2px rgba(16,24,40,.06), 0 1px 3px rgba(16,24,40,.08)` | every card and panel |
| `--hz-shadow-lg` | `0 10px 30px rgba(16,24,40,.12)` | dropdown/suggestion lists, Bootstrap modals |
| Focus ring | `0 0 0 3px var(--hz-primary-light)` (4px on the search box) | focused inputs |
| Segment lift | `0 1px 2px rgba(16,24,40,.12)` | the "on" button of a segmented control |
| Floating menu | `0 10px 30px rgba(16,24,40,.16)` | row action menu |
| Dialog | `0 22px 60px rgba(16,24,40,.28)` | dialogs |
| Status bar | `inset 3px 0 0 <colour>` | row emergency/priority marker |

Shadow colour is always `rgba(16,24,40,…)`. Transitions: 0.12–0.15s on `color`, `background`,
`border-color`, `box-shadow` — never on layout.

### 2.5 Layout dimensions

| Token / value | Meaning |
|---|---|
| `--hz-sidebar-w` 220px | sidebar width |
| `--hz-topbar-h` 64px | topbar height, and the `top` offset for sticky table headers |
| Page / content width | fluid — no global max-width; limit width per component when a line would get too long (forms ~1040px, dialogs 400–460px, prose ~92ch) |
| Content padding | 20px 24px 40px; 14px at ≤992px |
| Grid | CSS flex/grid per component (`display:grid; grid-template-columns: repeat(auto-fill, minmax(…,1fr))` for tiles); no 12-column grid in new `.hz-*` code |
| Layers (z-index) | sticky header 3 → topbar 1030 → full-screen modal 1040 → Bootstrap modal 1065 → overlay 1080 → menu 1200 → dialog 1300 |

### 2.6 Breakpoints

Desktop-first, `max-width` queries only.

- **992px — the one structural breakpoint:** sidebar hidden, content padding 14px.
- **Component breakpoints in use** (reuse one of these): 1400, 1300, 1250, 1200, 1100, 1050, 1000, 900, 760,
  700, 640px.

**Known gap:** below 992px there is no navigation replacement (no menu button, no drawer). A page that must
work on tablets or phones needs that designed and added to the system (§15), not improvised per page.

---

## 3. Component specifications

Every component: purpose · appearance · structure · spacing · typography · colours · states · responsive ·
usage · do · don't · reference. Class names are the real ones in `care/css/hearts.css`; build new instances
with them. Several components carry a `wl` (worklist) prefix for historical reasons but are **global**
(`.hz-wl-panel`, `.hz-wl-listhead`, `.hz-wl-search*`, `.hz-wl-fg`, `.hz-wl-seg`, `.hz-wl-dot`, `.hz-wl-date`,
`.hz-wl-msg`, `.hz-wl-dlg*`, `.hz-wl-menu`, `.hz-wl-pg`); `care/reports.php` already reuses them.

### 3.1 Application shell

- **Purpose:** the frame every authenticated page lives in.
- **Appearance:** navy sidebar on the left, white topbar across the top of the content column, content on
  the pale page background.
- **Structure:**
  ```html
  <body class="hz-body">
    <div class="hz-app">                     <!-- flex row, min-height 100vh -->
      <aside class="hz-sidebar">…</aside>    <!-- §3.3 -->
      <div class="hz-main">                  <!-- flex column, min-width 0 -->
        <header class="hz-topbar">…</header> <!-- §3.2 -->
        <div class="hz-content">…</div>      <!-- page body -->
      </div>
    </div>
  </body>
  ```
- **Spacing:** `.hz-content` padding 20px 24px 40px (14px at ≤992px).
- **Colours:** body `--hz-bg`; sidebar `--hz-navy`; topbar `--hz-surface`.
- **Responsive:** sidebar hidden at ≤992px (no replacement yet — §2.6).
- **Usage:** start every authenticated page with the session check, the redirect to login and the 900s idle
  timeout, each followed by `exit` (see `care/worklist.php:1-16` — note it is missing the `exit` after the
  logout redirect; add it in new code). There is no breadcrumb, footer or page container.
- **Do:** keep the order sidebar → main → topbar → content; include `care/css/hearts.css` before any
  module stylesheet that builds on it.
- **Don't:** invent another page wrapper, change the sidebar width/colour, or add a second header row.
- **Reference:** `care/worklist.php:65-70`, `care/sections/sidebar.php`, `care/sections/navbar.php`,
  `care/css/hearts.css:32-118, 413-417`.

### 3.2 Header (topbar)

- **Purpose:** page identity, context chips, global shortcuts, the user, logout.
- **Appearance:** 64px white bar with a bottom border, sticky at the top.
- **Structure:** `header.hz-topbar` → `.hz-title` (muted module name + `<b>` page name) → `.hz-chip` context
  chips → `.hz-spacer` → `a.hz-icon-btn` shortcuts → `.hz-user` (`.hz-avatar` initials, `.hz-user-name`,
  `.hz-user-role`) → `a.hz-btn.hz-btn-primary.hz-btn-sm` Logout.
- **Spacing:** padding 0 24px; gap 14px.
- **Typography:** title 14px muted, page name 600 in `--hz-text`; chips 12px; name 13px/600; role 11px muted.
- **Colours:** chips `--hz-gray-bg` with border, muted text; icon buttons white with border, muted → primary
  on hover; avatar `--hz-primary-light` / `--hz-primary-dark`.
- **States:** icon button hover = primary icon and border.
- **Responsive:** does not wrap; keep the number of chips and icons small.
- **Usage:** height is fixed at `--hz-topbar-h` because sticky table headers are offset by it.
- **Do:** give icon links a `title` and `aria-label`.
- **Don't:** vary the height, add a second row, or place page-specific actions here (they go in the page
  header, §3.5).
- **Reference:** `care/sections/navbar.php`, `care/css/hearts.css:90-116`.

### 3.3 Sidebar and navigation

- **Purpose:** primary navigation of a module.
- **Appearance:** navy column, brand band at the top, grouped links as rounded rows, foot text pinned to the
  bottom.
- **Structure:** `aside.hz-sidebar` → `.hz-brand` (64px, `--hz-navy-dark`, logo on a white 6px-radius plate +
  module name) → repeated `.hz-menu-label` + `ul.hz-nav > li > a` (icon + label) → `.hz-sidebar-foot`.
- **Spacing:** nav list padding 0 10px; item padding 10px 12px, gap 10px, 2px between items; label padding
  18px 20px 6px.
- **Typography:** item 13.5px; brand 15px/700; menu label 10px uppercase +1.2px; foot 11px.
- **Colours:** item `rgba(255,255,255,.85)`; label `.55`; foot `.5`.
- **States:** hover `rgba(255,255,255,.08)`; `.active` `rgba(255,255,255,.14)` + weight 600; icons 0.8 → 1
  opacity on hover/active.
- **Responsive:** hidden at ≤992px.
- **Usage:** icons are inline SVG, 20×20 viewBox, rendered 18px, `stroke: currentColor`, stroke-width 1.6.
  Compute `.active` on the server by comparing the current page (`basename($_SERVER['SCRIPT_NAME'])`) with
  the item. List top-level destinations only, not every action.
- **Do:** add new destinations to the existing structure.
- **Don't:** build a second, differently styled navigation; link to pages that do not exist.
- **Reference:** `care/sections/sidebar.php`, `care/css/hearts.css:50-87`.

### 3.4 Breadcrumbs

Not used anywhere in `care`. Page identity is carried by the topbar title and the page header. **Do not add
breadcrumbs for decoration.** If a deeply nested page genuinely needs one, style it like `.hz-title` (14px
muted, current item bold) and add it to this document (§15).

### 3.5 Page header

- **Purpose:** the title row of the content area, with page-level tools.
- **Appearance:** title (and optional sub-line) on the left, tools pushed right; wraps on narrow widths.
- **Structure:**
  ```html
  <div class="hz-rp-head">                 <!-- or .hz-wl-head for title + sub-line + tools -->
    <h1 class="hz-rp-h1">Reports</h1>
    <nav class="hz-rp-tabs">…</nav>        <!-- optional mode switch, §3.19 -->
    <div class="hz-rp-head-a">…buttons…</div>  <!-- margin-left:auto -->
  </div>
  ```
- **Spacing:** flex, gap 16px, `margin-bottom` 10–14px.
- **Typography:** title 19px/800 navy, letter-spacing −0.3px; sub-line 12.5px muted.
- **States:** page actions that need data start `disabled`.
- **Responsive:** wraps; tools drop below the title.
- **Usage:** the primary page action is the last (right-most) button and uses `.hz-btn-primary`.
- **Do:** keep one `<h1>` per page.
- **Don't:** put the page title in the topbar only, or style titles ad hoc.
- **Reference:** `care/reports.php` (`header.hz-rp-head`), `care/worklist.php` (`.hz-wl-head`),
  `care/css/hearts.css:1197-1211, 1440-1448`.

### 3.6 Buttons

- **Purpose:** every clickable action.
- **Appearance:** compact rounded rectangle, optional leading icon.
- **Structure:** `<button class="hz-btn [modifier] [hz-btn-sm]"><i class="fas fa-…"></i> Label</button>`
  (also on `<a>`).
- **Spacing:** padding 7px 12px (small 5px 9px); icon gap 6px.
- **Typography:** 13px/500 (small 12px), line-height 1.2, no wrapping.
- **Colours:**

  | Modifier | Background | Text | Border | Hover |
  |---|---|---|---|---|
  | (default) | `#fff` | `--hz-text` | `--hz-border` | `--hz-gray-bg` |
  | `.hz-btn-primary` | `--hz-primary` | `#fff` | primary | `--hz-primary-dark` |
  | `.hz-btn-success` | `--hz-success` | `#fff` | success | `#1f8a3a` |
  | `.hz-btn-warning` | `--hz-warning-bg` | `--hz-warning` | `#f5d0a0` | `#fde7c7` |
  | `.hz-btn-danger` | `--hz-danger-bg` | `--hz-danger` | `#f5b5bb` | — |
  | `.hz-btn-ghost` (on navy) | `rgba(255,255,255,.12)` | `#fff` | `rgba(255,255,255,.25)` | `.22` |

- **States:** hover as above; disabled `opacity:.45; cursor:default; box-shadow:none`; focus-visible
  `outline: 2px solid var(--hz-primary); outline-offset: 2px`; loading = replace the label with
  `<i class="fas fa-circle-notch fa-spin"></i> Running…` and disable the button.
- **Responsive:** in a bar that stacks at ≤760px, the main action becomes full width (`.hz-rp-run`).
- **Usage:** one primary button per area; warning/danger are **tinted, not solid**. Row actions use
  `.hz-btn-sm`; the row "Open" action may use the outlined-then-filled variant (`.hz-wl-go`).
- **Do:** use a verb label; pick one icon set per button group.
- **Don't:** use Bootstrap `.btn-primary` / `.btn-secondary` in new UI; make destructive buttons solid red;
  mix Font Awesome and SVG icons in one group.
- **Reference:** `care/css/hearts.css:120-138, 1400-1405, 1447-1448`; loading state `care/js/reports.js:66-69`.

### 3.7 Icon buttons and close buttons

- **Purpose:** a button whose content is only an icon (topbar shortcuts, row menus, close controls).
- **Appearance / structure:**
  - Topbar shortcut `a.hz-icon-btn`: 36×36, radius 8px, 1px border, white, muted icon.
  - Row kebab `button.hz-wl-more`: 28×28, radius 7px, transparent until hover.
  - **Close (canonical):** a round 30–36px button with a `×` glyph at 20–22px, `aria-label="Close"`:
    on a navy band `background: rgba(255,255,255,.16); color:#fff` (hover `.3`) — `.hz-apps-x`, `.hz-care-close`;
    on white `background: var(--hz-gray-bg); color: var(--hz-text)` (hover `--hz-danger-bg` / danger) —
    the unified Bootstrap close at `hearts.css:903-918`.
- **States:** hover tints; focus-visible outline as §3.6.
- **Do:** always give an accessible name (`aria-label`); keep the hit target ≥28px.
- **Don't:** add a sixth close-button style. Several exist today (`.hz-wl-dlg-x` square 28px, `.hz-ref-x`
  32px); new code uses the round canonical form.
- **Reference:** `care/css/hearts.css:112-116, 1274-1279, 1740-1745, 903-918`.

### 3.8 Cards and panels

- **Purpose:** the default container for any group of content.
- **Appearance:** white surface, hairline border, 10px corners, a barely visible shadow.
- **Canonical recipe (use exactly):**
  ```css
  background: var(--hz-surface);
  border: 1px solid var(--hz-border);
  border-radius: var(--hz-radius);   /* 10px */
  box-shadow: var(--hz-shadow);
  padding: 16px 18px;                /* bars: 9–12px 14px */
  ```
- **Structure:** optional head (title left, meta/actions right) → body → optional foot. **Panel with chrome**
  (for lists): `.hz-wl-panel` (no padding, `overflow: clip`) containing `.hz-wl-listhead` (9px 16px, bottom
  border, caption + tools), the content, and `.hz-wl-foot` (10px 16px, top border, `#fcfdfe`).
- **Spacing:** 14px between cards.
- **Typography:** card title 14–15px/700; list-head caption 12.5px muted with the count in navy 800.
- **Variants:** compact KPI card (radius 9px, padding 9px 13px, §3.9); launcher card on
  `--hz-primary-light` with a `#c9dcf5` border (`.hz-launch`); navy band header for formal sections
  (`.hz-hmis-title`, `.hz-f-band`: navy background, white 13.5px/700); collapsible card = native
  `<details>` with a CSS chevron (`.hz-rp-defs`).
- **Responsive:** cards are fluid; grids of cards collapse columns at a component breakpoint.
- **Usage:** there is no shared `.hz-card` class yet — compose the recipe in your component's class. If you
  are building shared infrastructure, introducing `.hz-card` with exactly this recipe is encouraged (§11).
- **Do:** nest a lighter inner panel as `--hz-gray-bg` with a border and no shadow.
- **Don't:** change the shadow, radius or padding "because this card is different"; put shadows on cards
  inside cards; build on the dashboard `.panel`/`.stat` classes.
- **Reference:** `.hz-wl-panel` `care/css/hearts.css:1245-1248`, `.hz-rp-bar` 1463, `.hz-actions` 209,
  `.hz-diag-col` 590.

### 3.9 Statistic / KPI cards

- **Purpose:** headline figures on a report or dashboard.
- **Appearance:** small card with a large bold figure and a muted label; one hero variant in navy.
- **Structure:**
  ```html
  <div class="hz-rp-kpi"><b>128</b><span><i class="hz-wl-dot is-red"></i> Children seen</span></div>
  <div class="hz-rp-kpi is-hero"><b>412</b><span>Visits</span></div>
  <div class="hz-rp-grp">
    <span class="hz-rp-grp-l">Triage</span>
    <div class="hz-rp-grp-r"><span class="hz-rp-st"><b>4</b><span>Emergency</span></span>…</div>
  </div>
  ```
- **Spacing:** padding 9px 13px (hero 11px 18px); radius 9px; min-width 92px (hero 132px); group stats gap 18px.
- **Typography:** figure 19px/800 navy tabular (hero 30px white); label 11px/600 muted; group label 9.5px/800
  uppercase.
- **States:** `.is-danger` / `.is-warn` recolour the figure; `.is-zero` greys it (`#c5cbd4`).
- **Responsive:** wraps; the hero goes full width at ≤760px. Inside a list head the strip flattens to inline
  figures separated by 1px dividers.
- **Do:** use a status dot when the figure has a status colour.
- **Don't:** add icons in coloured squares, gradients or trend arrows that the system does not have.
- **Reference:** `care/css/hearts.css:1478-1525`, `care/js/reports.js:71-83`.

### 3.10 Forms

There are two form contexts and both are canonical where they apply.

**New `.hz-*` forms** (dialogs, pickers, new pages):

- **Structure:**
  ```html
  <label class="hz-wl-f">
    <span>Reason</span>                       <!-- label above the control -->
    <textarea rows="3"></textarea>
  </label>
  <div class="hz-wl-dlg-msg is-err" hidden></div>   <!-- message box, §3.16 -->
  ```
- **Spacing:** 13px between fields; label 5px above the control; control padding 9px 11px.
- **Typography:** label 11px/700 uppercase +0.5px muted; control 13px `--hz-text`.
- **Colours / states:** 1px `--hz-border`, radius 9px, white; focus = `--hz-primary` border + 3px
  primary-light ring, no outline.
- **Layout:** fields stacked; group short related fields in two columns on wide screens; wrap a page form in a
  card (§3.8) with the submit button in the card foot.

**Legacy Bootstrap forms** (inside old pages you are not redesigning): keep `.form-control` and apply only
the two overrides `border-radius: 8px; border-color: var(--hz-border)` plus the focus ring.

**3.10.1 Inputs** — as above. Search inputs use §3.11.
**3.10.2 Selects** — same recipe as inputs (`.hz-wl-f select`); a standalone picker is 38px high, radius 9px
(`.hz-rp-sel`); a compact toolbar select is 30px, radius 8px, 12px/700 navy (`.hz-wl-per select`).
**3.10.3 Checkboxes and radio buttons** — native controls with `accent-color: var(--hz-primary)`; label
beside the control. A choice of 2–5 exclusive options that the user must see together is drawn as segmented
option tiles (`.hz-seg` / `.hz-seg-opt`) or pill options (`.hz-outcome-opt`: 1px border, 999px, 4px 10px).
**3.10.4 Date inputs** — native `<input type="date">` inside a bordered label:
`<label class="hz-wl-date"><span>Date</span><input type="date"></label>` (white, 1px border, radius 9px,
padding 5px 10px, 12px/600 muted label, 13px/600 value). A range = two date fields with a muted "to"
(`.hz-rp-to`) and quick chips (§3.22).
**3.10.5 Required fields** — mark with a small amber word, not an asterisk: `<small class="hz-req">required</small>`
(11px/500, `--hz-accent`); keep the HTML `required` attribute.
**3.10.6 Validation messages** — for a simple form, one message box after submit (§3.16); for live
validation, an inline message under the field in `--hz-danger`, 12.5px, toggled with a class or `hidden`
(not by removing the node). Example: `.hz-rx-guard` (8px 12px, radius 8px, `--hz-danger-bg`, 12.5px/600).
**3.10.7 Help text** — 11.5–12.5px `--hz-muted` under the field or the card title.

- **Do:** validate on the server as well; keep labels visible (no placeholder-only fields); show read-only
  values as disabled controls inside legacy forms.
- **Don't:** invent an `.hz-input` look different from the recipe; use red borders without a message.
- **Reference:** `care/worklist.php:116-145` (dialog form), `care/css/hearts.css:1310-1315, 1631-1633,
  1204-1206, 747-754, 262-266, 1809, 1194`; legacy overrides 335-338.

### 3.11 Search input

- **Purpose:** any live search or type-ahead. The most reusable component in the system.
- **Appearance:** pill field with a search icon on the left, a `/` key hint on the right that fades when the
  field is used, and a round × that appears when there is text.
- **Structure:**
  ```html
  <div class="hz-wl-searchwrap">
    <svg class="hz-wl-searchico" viewBox="0 0 20 20" aria-hidden="true"><circle cx="8.8" cy="8.8" r="5.4"/><path d="m12.8 12.8 4 4"/></svg>
    <input type="search" class="hz-wl-search" autocomplete="off" placeholder="Search…">
    <kbd class="hz-wl-kbd">/</kbd>
    <button type="button" class="hz-wl-clear" hidden aria-label="Clear search">&times;</button>
  </div>
  ```
- **Spacing / size:** 40px high (compact 32px via `.hz-rp-find`), width 400px max 52vw; text padding
  0 74px 0 39px.
- **Colours / states:** border `1.5px solid #d8dee7`; hover `#c3ccda`; focus primary border + 4px primary-light
  ring; `.is-live` (query active) keeps the primary border and icon; placeholder `#98a1ae`.
- **Behaviour:** instant filtering of the visible list; server search debounced 180–250ms with a 2-character
  minimum and stale responses ignored; `/` focuses the box unless a modifier is held or focus is already in a
  field; Escape clears.
- **Do:** say in the placeholder what is searched.
- **Don't:** use a plain square `.form-control` for search.
- **Reference:** `care/worklist.php:99-107`, `care/css/hearts.css:1250-1272, 1533-1537`,
  `care/js/worklist.js:520-543, 720-730`.

### 3.12 Tables

- **Purpose:** every tabular list.
- **Appearance:** clean rows with light dividers, small uppercase headers, no zebra stripes, status shown at
  the row edge.
- **Queue/list table** (`table.hz-wl-t`): 13px; header 9.5px/800 uppercase +0.6px `#98a1ae` on white,
  **sticky** at `top: var(--hz-topbar-h)`; cells 10px; dividers `#eef0f4`; hover `#fafbfd`;
  `tr.is-emergency td:first-child { box-shadow: inset 3px 0 0 var(--hz-danger) }`, `.is-priority` accent;
  completed rows `.is-done` muted; group headers are sticky **band rows**
  (`tr.hz-wl-band td`: 9.5px/800 uppercase on `--hz-gray-bg`, red/amber tints for the top two bands).
- **Report table** (`table.hz-rp-t`): denser — header on `--hz-gray-bg`, `#7b8494` text, cells 8px 10px at
  12.5px/1.4; numeric tables right-align fixed 84px columns (`.hz-rp-t-num`); totals row with a 2px top
  border (`tr.is-total`); long text clamped to 2–3 lines (`.hz-rp-clamp`) with the full text in print;
  horizontal scroll inside `.hz-rp-scroll`.
- **Form facsimile** (`table.hz-f-t`): full 1px `#c9d0da` cell borders — only for reproducing a paper
  government form.
- **States:** hover tint; empty/error replaces the table with §3.20; loading caption "Loading…".
- **Responsive:** hide low-priority columns with `nth-child` at a component breakpoint (worklist hides
  columns 4 and 6 at 1250/1050px), or scroll horizontally inside the panel.
- **Usage:** actions are the last column, right-aligned; numeric columns right-aligned and tabular; pick the
  queue or report density per feature and stay with it.
- **Do:** put tables inside a panel (§3.8); give the header `position: sticky`.
- **Don't:** zebra-stripe; colour whole rows; add sortable-column chrome (no sorting exists in the system —
  sort with a segmented control, as the worklist does).
- **Reference:** `care/css/hearts.css:1336-1415` (queue), `1572-1620` (report), `1853-1899` (facsimile);
  `care/js/worklist.js:305-337`.

### 3.13 Pagination

- **Purpose:** paging through a long list.
- **Structure:** in the panel foot: `.hz-wl-showing` ("Showing **1–7** of **42**") · `.hz-wl-pages`
  (`button.hz-wl-pg` numbers, `span.hz-wl-gap` "…", Prev/Next) · `label.hz-wl-per` with a `<select>`
  (7/10/25/50/100/All).
- **Spacing:** buttons min 30×30, padding 0 9px, gap 4px, radius 8px.
- **Typography:** 12px/700 navy, tabular.
- **States:** `.is-on` primary fill white text; hover primary border; `:disabled` `#c2c8d2` on gray-bg.
- **Behaviour:** window = first, last, current ±1; changing page scrolls back to the panel.
- **Do:** add `aria-current="page"` to the current page button (missing today).
- **Don't:** use bare prev/next only.
- **Reference:** `care/css/hearts.css:1417-1432`, `care/js/worklist.js:236-269`.

### 3.14 Badges and status pills

- **Purpose:** a small coloured label for category or state.
- **Structure:** `<span class="hz-badge hz-badge-success">Paid</span>`.
- **Spacing / type:** padding 2px 9px, radius 999px, 11.5px/600, line-height 1.6, no wrap.
- **Colours:**

  | Modifier | Background | Text | Meaning |
  |---|---|---|---|
  | `-info` | `--hz-info-bg` | `--hz-primary-dark` | informational, neutral highlight |
  | `-success` | `--hz-success-bg` | `#1e7d38` | done, paid, ready, negative |
  | `-warning` | `--hz-warning-bg` | `--hz-warning` | pending attention, awaiting, back |
  | `-danger` | `--hz-danger-bg` | `--hz-danger` | emergency, failed, high, positive |
  | `-muted` | `--hz-gray-bg` | `--hz-muted` | pending, not set, inactive |
  | `-light` | `rgba(255,255,255,.16)` | `#fff` | on a navy band |

- **Usage:** map any new status onto an existing modifier. Lab values may use the letter + arrow chips
  (`.hz-lab-v.is-high/.is-low/.is-pos/.is-neg`) so the flag survives printing.
- **Do:** pair the colour with a word or letter.
- **Don't:** create a new pill family (`care` already has ten near-duplicates — §10); use Bootstrap `.badge`.
- **Reference:** `care/css/hearts.css:145-155, 1979-1994`.

### 3.15 Status indicators (dots, bars, flags)

- **Status dot** `.hz-wl-dot` — 14px box with an inner circle in `currentColor` and a 1.5px inset ring;
  `.is-white` (white), `.is-red` (danger), `.is-yellow` (accent), `.is-adult`/`.is-unknown` (`#dfe3e9`),
  `.is-emergency`, `.is-priority`. Scale to 9–12px inside stats and pills.
- **Row bar** — `inset 3px 0 0` on the first cell (§3.12).
- **Flag** `.hz-wl-flag` — 11px/600 text with a 6px dot in `currentColor`; `.is-emergency` danger,
  `.is-priority` accent.
- **Wait time** — 12.5px/700 tabular; `.is-long` (≥120 min) `#b45309`.
- **Stale marker** — amber pill beside the title (`.hz-wl-stale`).
- **Do:** use a dot where a badge would be too heavy (beside a name or a figure).
- **Reference:** `care/css/hearts.css:1237-1243, 1380-1398, 1200-1202, 1816-1817`.

### 3.16 Alerts and notices

- **Inline contextual notice** (something the user should know while working): left 4px bar in the semantic
  colour, tinted background, radius 6px, padding 8px 12px, 13px. Reference `.hz-patient-alert`.
- **Message box** (result of an action, inside a form or dialog): tinted box, radius 8px, padding 9px 11px,
  12.5px, line-height 1.45; `is-err` danger. Reference `.hz-wl-dlg-msg`.
- **Result panel** (payment, irreversible actions): tinted block with a bold first line; confirmation panels
  in `--hz-warning-bg` with a `#f0dcb8` border and `#7c3d00` text. Reference `.hz-inv-paid/-fail/-confirm`.
- **Colours:** success-bg/`#1e7d38`, warning-bg/warning (or `#7c3d00`), danger-bg/danger, info-bg/primary-dark.
- **Behaviour:** no toasts exist; transient confirmations clear themselves (about 4s). Never use `alert()`.
- **Do:** say what happened and what to do next.
- **Don't:** use Bootstrap `.alert` boxes in new UI; stack several alerts for one action.
- **Reference:** `care/css/hearts.css:177-181, 1316-1318, 1148-1159`.

### 3.17 Modals and overlays

- **Purpose:** a dialog over the page.
- **Appearance:** dark translucent backdrop, centred box with 12–14px corners and a large shadow; a white
  head with a bottom border (small dialogs) or a navy band (large overlays); scrolling body; footer with
  right-aligned actions.
- **Structure (small dialog — canonical):**
  ```html
  <div class="hz-wl-dlg" id="myDlg" hidden>
    <div class="hz-wl-dlg-box" role="dialog" aria-modal="true" aria-labelledby="myDlgTitle">
      <div class="hz-wl-dlg-head"><h2 id="myDlgTitle">Title</h2>
        <button type="button" class="hz-wl-dlg-x" data-close aria-label="Close">&times;</button></div>
      <div class="hz-wl-dlg-body">…</div>
      <div class="hz-wl-dlg-foot"><button class="hz-btn" data-close>Cancel</button>
        <button class="hz-btn hz-btn-primary">Confirm</button></div>
    </div>
  </div>
  ```
- **Sizes:** dialog max 460px (`.is-narrow` 400px); large overlay up to 1020px (`.hz-apps-box`); full-screen
  work modal `min(1720px,100%) × (100vh − 28px)` (`.hz-care-dialog`).
- **Spacing:** head 15px 18px 13px; body 16px 18px; foot 13px 18px on `#fcfdfe`.
- **Typography:** title 15px/700 navy (navy band: 17px/700 white).
- **Colours:** backdrop `rgba(16,24,40,.45)`; box shadow `0 22px 60px rgba(16,24,40,.28)`.
- **Behaviour (required for every new overlay):**
  1. Show/hide with the `hidden` attribute; add a `body.<name>-open` class that sets `overflow: hidden`.
  2. Save `document.activeElement` on open (fall back to the trigger if it is `body`); restore it on close.
  3. Move focus to the close button (or the first field) on open; keep focus inside while open.
  4. Close on Escape and on a click on the backdrop itself — one delegated listener. If the overlay holds a
     widget that also uses Escape (a suggestion list), that widget must `stopPropagation()`.
  5. On the trigger, skip `preventDefault()` when `metaKey || ctrlKey || shiftKey || altKey || button !== 0`,
     and keep a real `href`, so open-in-new-tab still works.
  6. Escape or sanitise any text you insert.
- **Do:** start from `care/js/apps-modal.js:145-178` — the only overlay that already implements 1, 2, 4 and 5.
- **Don't:** use Bootstrap's modal API for new overlays; add a fifth backdrop colour; close a work modal in a
  way that discards unsaved input without warning.
- **Reference:** `care/worklist.php:116-162`, `care/css/hearts.css:1294-1320, 1719-1796, 447-599`,
  `care/js/apps-modal.js`.

### 3.18 Dropdowns and menus

- **Purpose:** a short list of actions or suggestions anchored to a control.
- **Structure:** `div.hz-wl-menu[role=menu]` with `a`/`button[role=menuitem]` items (15px SVG + label) and an
  optional `.hz-wl-menu-note`; trigger `button.hz-wl-more[aria-haspopup=menu][aria-expanded]`.
- **Appearance:** white, 1px border, radius 11px, padding 5px, min-width 218px, shadow
  `0 10px 30px rgba(16,24,40,.16)`; positioned `fixed` so a clipping panel cannot cut it.
- **Typography:** items 12.5px/600, radius 7px, padding 8px 10px.
- **States:** item hover `--hz-gray-bg`, navy text, primary icon.
- **Suggestion lists** (type-ahead) use the same box with `--hz-shadow-lg`, radius 9–10px, max-height
  260–300px, item hover `--hz-primary-light` (`.hz-rp-dxlist`, `.hz-cmp-sug`).
- **Behaviour:** close on outside click, Escape, scroll and resize. Add arrow-key navigation and move focus
  into the menu (missing today).
- **Don't:** use native `<select>` for actions; build another menu style.
- **Reference:** `care/css/hearts.css:1274-1292, 1637-1643, 1934-1939`, `care/js/worklist.js:547-615`.

### 3.19 Tabs and view switchers

| Variant | Use | Recipe | Reference |
|---|---|---|---|
| **Segmented control** | switching mode, report type, sort, filters (2–7 options) | grey track (`--hz-gray-bg`, 1px border, radius 10px, padding 3px, gap 2px); buttons transparent, radius 7px, 6px 13px, 12.5px/600 muted; `.is-on` white, navy, 700, segment lift shadow; optional 15px SVG icon, primary when on | `.hz-rp-tabs` `hearts.css:1451-1460` |
| **Underline stepper** | ordered steps of one process | tabs with a 3px bottom border, numbered 20px circle `.hz-step` (primary when active), 13px/500 → 600 primary when active | `hearts.css:222-246`, care modal 487-502 |
| **Page tabs** | sibling pages of one area | links with a 2px underline, 13.5px/600 muted → primary | `.hz-pagetabs` `hearts.css:2099-2107` |

- **Accessibility:** `role=tablist`/`tab`, `aria-selected`, Left/Right arrow keys (as `reports.js` does);
  segmented filters expose `aria-pressed`.
- **Don't:** build another tab look (`care` already has extra variants — `.hz-wl-seg`, `.hz-wl-fg`, `.hz-seg`,
  uppercase `#nav-tab`; prefer the three above); remove the focus outline (`hearts.css:430` does — don't copy).

### 3.20 Empty, loading and error states

- **Purpose:** what a panel shows when it has nothing, is working, or failed.
- **Structure:** `<div class="hz-rp-state is-idle"><i class="fas fa-info-circle"></i><b>Nothing selected</b><span>Choose a period and press Run.</span></div>`
- **Appearance:** centred column; 20px icon `#c6cdd8`; title 14px/700; text 12.5px muted max 54ch;
  padding 46px 24px (in-panel variant `.hz-wl-msg`: 34px 20px, 13px).
- **Variants:** `.is-idle` (primary icon at 0.5 — nothing chosen yet), `.is-busy` (primary icon,
  "Loading…" / spinner icon), `.is-err` (danger background and text), default = empty.
- **Behaviour:** an empty list can offer a way forward (the worklist offers recent days with data as
  `.hz-wl-day` pills). A failed auto-refresh keeps the last good data and shows a stale marker; only a failed
  first load shows the error state, and it says not to assume the list is empty.
- **Don't:** leave a blank area, an empty `<tbody>`, or a bare "No data".
- **Reference:** `care/css/hearts.css:1562-1569, 1407-1413`, `care/js/worklist.js:364-375, 433-445`.

### 3.21 Reports

A report is a page (§4.5) assembled from: page header with a segmented report switcher, a filter bar
(§3.22), a KPI strip (§3.9), a report table (§3.12) or a form facsimile, collapsible definitions
(`<details class="hz-rp-defs">`), and a **dedicated print stylesheet**:

- `@page { size: A4 landscape; margin: 10mm; }`;
- hide sidebar, topbar, controls, pickers, search;
- show a print-only header (`.hz-rp-print-head`: facility 11px uppercase, title 16px/800 navy, period 11px,
  2px navy rule);
- remove shadows; unclamp text; table cells 4px 6px at 10.5px; `thead` repeats per page; rows avoid breaks;
- force tints that carry meaning with `print-color-adjust: exact`; status chips print grey with letter +
  arrow.

CSV export and Print stay disabled until data is shown. Reference: `care/reports.php`, `care/js/reports.js`,
`care/css/hearts.css:1435-1715, 1825-1914`.

### 3.22 Filters and filter bars

- **Purpose:** narrowing what a list or report shows.
- **Report filter bar** — a card (§3.8) `div.hz-rp-bar` (padding 9px 14px, gap 14px) containing
  `.hz-rp-fld` groups (label visually hidden inside the bar, 10px/800 uppercase when shown), date range
  (§3.10.4), quick chips, a segmented band filter, and the Run button pushed right (`.hz-rp-run`, 34px high,
  700). At ≤760px it stacks and Run goes full width.
- **List filter bar** — `div.hz-wl-bar` (gap 10px, margin-bottom 14px) of segmented filter groups
  (`.hz-wl-fg`) with live counts `<b>` (11.5px/700 tabular; `.is-danger` red, `.is-back` accent), status
  dots or 14px icons, divided by `.hz-wl-div` (1px × 22px).
- **Quick chips** — `button.hz-chip` (1px border, white, 999px, 3px 10px, 12px/600 navy; hover primary-light).
- **Removable chips** — `.hz-rp-chip` (primary-light, primary-dark text, 4px 6px 4px 11px, round 20px ×).
- **Behaviour:** cheap filters apply instantly; expensive reports wait for Run.
- **Reference:** `care/reports.php` (`.hz-rp-bar`), `care/css/hearts.css:1213-1230, 1462-1475, 890-891,
  1644-1650`, `care/js/worklist.js:70-118`.

### 3.23 Icons

- **Inline SVG** (navigation, filters, menus — preferred for new code): 20×20 viewBox, `fill: none;
  stroke: currentColor; stroke-width: 1.6–1.8; stroke-linecap: round; stroke-linejoin: round`, rendered
  14–18px, opacity 0.65–0.8 → 1 on hover/active, `aria-hidden="true"`.
- **Font Awesome 5** (local, `dist/css/icons/font-awesome/`): button glyphs (`fa-sync-alt`, `fa-print`,
  `fa-download`, `fa-plus`), state icons, the spinner `fa-circle-notch fa-spin`. Icon inside a button: 12px.
- **Colour:** inherit (`currentColor`); muted at rest, primary when active.
- **Don't:** add another icon library; use icons without a text label for anything but universally
  understood actions (close, search, refresh) — and then give them an `aria-label`.

### 3.24 Patient header (clinical identity)

Navy card (radius 10px, padding 18px 20px 16px): 52px white avatar with navy initials, name 20px/700, meta
line 13px `rgba(255,255,255,.85)` separated by `·`, actions as `.hz-btn-ghost` on the right, a white
key-value strip of `.hz-kv` cells (label 10.5px uppercase muted, value 13.5px/600, `.is-danger` red), and an
amber left-bar alert for warnings. Use it wherever a page is about one patient. Reference
`care/css/hearts.css:157-181`.

---

## 4. Standard page patterns

### 4.1 Application shell
Every page: §3.1 + the auth/idle-timeout boilerplate (each redirect followed by `exit`).

### 4.2 List page — reference `care/worklist.php`
```
Application shell
→ Page header: title + live sub-line | tools (date field, sort segment, Today, Refresh = primary)
→ Filter bar: segmented filter groups with live counts and status dots
→ Panel
   ├── List head: caption with navy count | search box (§3.11)
   ├── Table (§3.12): sticky header, sticky band rows, status bars, row menu, row action last
   ├── Foot: showing N–M of T · pager · rows per page (§3.13)
   └── (optional) extended results in a second head + table inside the same panel
→ Dialogs as siblings of the panel (§3.17)
```
Behaviour: poll every 30s only while the tab is visible; redraw only when data changed; postpone while a menu
or dialog is open or the search box is in use; after 3 failed refreshes show the stale marker.

### 4.3 Detail page
`care` has no standalone detail page; its detail view is the clinical-visit modal (a navy patient header, a
numbered stepper, white step cards on `--hz-bg`, a footer with status note and actions). For a standalone
detail page compose:
```
Application shell
→ Page header (entity name + primary actions right)
→ Summary: patient header (§3.24) or a summary card with key–value pairs
→ Information sections: cards (§3.8), each with a head and body; collapsible with <details> if long
→ Related records: panel + table (§3.12)
→ Actions: in the page header or the card foot, never floating
```

### 4.4 Create / edit page
```
Application shell
→ Page header (what is being created/edited)
→ Form card(s) (§3.8), one per section: title + help → fields (§3.10) → foot with Cancel + primary action
→ Validation: inline under fields for live checks; one message box after submit (§3.16)
```
The small canonical form is the worklist dialog (`care/worklist.php:116-145`).

### 4.5 Report page — reference `care/reports.php`
```
Application shell
→ Page header: title · segmented report switcher · facility chip · CSV · Print (disabled until data)
→ Print-only header
→ One section per report (only the active one visible)
   ├── Filter bar card: date range + quick chips · band filter · Run (primary, right)
   ├── Panel: list head = inline KPI strip + caption + find box | scrolling report table
   ├── idle / busy / empty / error state in place of the table (§3.20)
   └── <details> definitions
→ Print stylesheet (§3.21)
```

### 4.6 Dashboard
There is no canonical dashboard in the design system (the ANC dashboard uses the separate `anc-dash.css`
system and must not be copied). Compose:
```
Application shell
→ Page header (title, period, refresh)
→ Summary: KPI strip or KPI cards (§3.9)
→ Main content: grid of panels (§3.8) holding tables or charts
→ Secondary content: smaller panels / lists
```
Charts: `care` uses no charting library — its charts are hand-drawn inline SVG with token colours
(`care/js/care-modal.js`, growth curves). Adding a chart library is an architectural decision; raise it (§15).

### 4.7 Search / filter page
A list or report page whose filter bar (§3.22) and search box (§3.11) lead: instant filters for what is
loaded, debounced server search beyond it, explicit Run for expensive queries.

---

## 5. Rules for Building New Features

Before implementing any new UI in Medisoft:

1. **Check `docs/MEDISOFT_DESIGN_SYSTEM.md` first** — the component specs (§3) and page patterns (§4).
2. **Identify the existing component that matches the requirement** — here, then in `care/css/hearts.css`.
3. **Reuse the established component or pattern whenever possible** — same classes, same structure, same
   states.
4. **Do not create a new visual pattern when an existing pattern already solves the problem** — no fifth
   modal, eleventh badge, new card recipe.
5. **Follow the canonical design tokens** (§2) for every colour, size, radius and shadow.
6. **Follow the established responsive behaviour** (§2.6) — reuse an existing breakpoint; if you need
   sub-992px navigation, design it once for the system.
7. **Keep spacing, typography, borders, colours and interaction states consistent** with the nearest
   component.
8. **Preserve the Medisoft information hierarchy** — status first, figures bold and navy, primary action
   dominant, meta muted.
9. **Avoid arbitrary styles** — no inline `style=""` and no new hex/px values for anything a token or class
   covers.
10. **Test the feature against the design system** — the checklist (§12), keyboard use, print if it is a
    report, and the widths 1440/1024/768/390px.

---

## 6. Rules for Modifying Existing Features

When changing an existing page or feature:

- **Preserve its business logic** unless the task explicitly requires changing it.
- **Preserve existing functionality** — a visual change must not change what the feature does.
- **Identify the page's current UI pattern** (which §3/§4 entry is it closest to?).
- **Compare it with the canonical pattern** (card recipe, badge system, table conventions…).
- **Fix visual inconsistencies when appropriate** and in scope — do not let a bug fix grow into an unplanned
  redesign, and do not let a visual clean-up touch logic.
- **Avoid introducing another competing design.** If the page has its own consistent style and the task is
  not a visual pass, leave it rather than half-migrate it.
- **Reuse existing components** for anything you touch.
- **Maintain responsive behaviour** and **maintain accessibility** — never remove ARIA attributes, keyboard
  handling or focus management that is already there.
- **Do not rewrite working legacy code unnecessarily.**

**Intentional or legacy?** Before changing something that conflicts with this document, decide which it is:

- *Intentional* — a comment explains it; the use case genuinely differs (a paper-form facsimile is not a data
  table; a navy patient header is not a card); it is a recent deliberate change (check `git log`).
- *Legacy / inconsistent* — no explanation; it solves a problem the system already solves; it duplicates a
  component with slightly different values; it is older than the canonical component.

Only change confirmed legacy/inconsistent patterns. Leave intentional deviations unless the task asks.

---

## 7. Bringing Legacy Pages Into the Medisoft Design System

> When working on a legacy Medisoft page that does not visually feel like the rest of the application,
> progressively bring its UI into alignment with the canonical design system instead of creating another
> independent design language.

```
Current page
      ↓
Canonical care patterns (this document, §2–4)
      ↓
Identify differences
      ↓
Classify differences (intentional vs. legacy/inconsistent — §6)
      ↓
Apply the appropriate design-system components to the legacy differences
      ↓
Verify functionality remains unchanged
```

**Priority order** (structure before cosmetics):

1. Application shell (§3.1)
2. Header / topbar (§3.2)
3. Sidebar / navigation (§3.3)
4. Page header (§3.5)
5. Typography (§2.2)
6. Colours (§2.1)
7. Spacing (§2.3)
8. Forms (§3.10)
9. Tables (§3.12)
10. Buttons (§3.6)
11. Cards (§3.8)
12. Alerts / statuses (§3.14–3.16)
13. Responsive behaviour (§2.6)
14. Remaining page-specific styling

**How, in practice** (the technique `care`, `reception/`, `billing/` and `settings/` already use):

- Link `care/css/hearts.css` (path relative to the page, or under a computed `<base href>` — §14), then a
  small module stylesheet that only adds what `hearts.css` lacks and themes the untouched legacy markup with
  tokens.
- Wrap untouched legacy includes in system containers (a panel, a dialog body) instead of editing them.
- Theme legacy Bootstrap classes in the module stylesheet with tokens (`.btn-primary` → primary, `.badge` →
  semantic tints, `.form-control` radius 8px + border token) without changing markup.
- Keep every id, name, form action and JS hook the legacy code relies on.

**Do not blindly rewrite the page.** Stop when it reads as part of the same product; it does not need
pixel-identity with `care`.

---

## 8. Instructions for AI Coding Agents

> **Before writing UI code for Medisoft, read this document.**

> **Treat this document as the canonical Medisoft design-system specification.** It overrides your own
> defaults, framework conventions and personal taste.

> **When an existing component or pattern satisfies the requirement, reuse it** — its classes, structure and
> states — rather than creating a visually different implementation.

> **When no existing component satisfies the requirement, design the new component so that it is visually
> and behaviourally consistent with the documented system**: compose it from the tokens (§2) and the nearest
> component (§3), and say in your summary that you introduced it so it can be added here (§15).

> **Do not introduce arbitrary colours, fonts, spacing, border radii, shadows, button styles, card styles or
> layout patterns.** Every value must trace to §2 or §3.

> **Do not introduce a competing design system** — no Tailwind, no component library, no new framework, no
> new icon set, no copied template CSS.

> **Do not make pages look like unrelated modern SaaS templates** (oversized hero headers, gradient cards,
> large rounded "bubbles", airy spacing, pastel illustrations). Medisoft is dense, clinical and
> information-first.

> **Preserve business logic, ids, names, form actions and JS hooks** when you restyle.

> **Keep paths location-independent** (§14). Never hardcode an install folder or facility.

> **Verify before you claim done:** run the checklist (§12); check 1440/1024/768/390px; check keyboard focus;
> report honestly what you could and could not test.

> **The final result should feel as though the feature was designed as part of the same Medisoft product
> from the beginning.**

---

## 9. Decision process for new UI

```
Need a UI element?
        │
        ▼
Does Medisoft already have this component? (§3 of this document)
        │
   ┌────┴────┐
   YES       NO
    │         │
    ▼         ▼
Reuse it   Check care (care/css/hearts.css, care/*.php, docs/CARE_DESIGN_SYSTEM.md)
              │
              ▼
       Is there an equivalent?
          │          │
         YES         NO
          │           │
          ▼           ▼
       Adapt it   Create a new pattern
       (same          │
       recipe,        ▼
       same      Compose strictly from the design tokens (§2)
       states)   and the nearest component's structure/states
                      │
                      ▼
             Document it here if it is reusable (§15)
```

---

## 10. Preventing Design Drift

Every feature built without this document nudges Medisoft towards several products. It has already happened
inside `care` itself: the same ideas were rebuilt with slightly different values —

- **ten pill/badge classes** where one (`.hz-badge`) would do;
- **four segmented controls** (`.hz-wl-seg`, `.hz-wl-fg`, `.hz-rp-tabs`, `.hz-seg`) with radii 9 vs 10px and
  weights 600 vs 700;
- **five overlays with four backdrop colours** and three box radii;
- **five close-button sizes/shapes**;
- **26 rules re-declaring the card recipe** instead of one class;
- **nine near-identical greys** for faint text;
- page titles at −0.2px vs −0.3px letter-spacing;
- a whole second design system (the dashboard stylesheets) with its own blue tokens, buttons, badges and
  cards.

Left unchecked the same thing happens across the app: a slightly different blue, a new button shape, a new
radius, another card shadow, new spacing values, another type size, another table look, another modal,
another form control.

**The rule:** every visual decision must trace to a token (§2) or a component (§3). If it does not, either
reuse what exists or extend the system deliberately and document the extension (§15). Never add a silent
one-off.

---

## 11. Known consolidation opportunities

Where `care` has not converged yet. If your task touches one of these areas, converge rather than add a
variant. Introducing an additive shared class is low risk; migrating callers is where the risk is.

| Area | Today | Target | Risk |
|---|---|---|---|
| Cards | recipe re-declared in 26 rules | a real `.hz-card` (+ head/foot/compact) | Low |
| Empty/loading/error | 5 idioms | `.hz-rp-state` everywhere (alias `.hz-state`) | Low |
| Close buttons | 5 variants | one round `.hz-x` (+ on-dark) | Low |
| Badges | 10 pill classes | `.hz-badge` + an `-xs` size | Low–medium |
| Segmented controls | 4 implementations | the `.hz-rp-tabs` recipe as `.hz-segmented` | Medium |
| Overlays | 4 JS copies, 4 backdrops | one `hzOverlay()` helper + `.hz-overlay` (§3.17 behaviour + focus trap) | Medium |
| JS helpers | escape ×5, ISO date ×4, search matching ×2 | one shared utility file | Low–medium |
| Shell markup | `care/sections` + copies in `reception/`, `billing/`, `settings/` | one parameterised include | High |
| Auth + idle timeout | inline in 68 files | one include that ends with `exit` | High — do last |
| Tokens | `hearts.css :root` + unprefixed copies in the dashboard CSS | one `:root`; promote the de facto values (§2.1) | Low |

Full evidence: `docs/CARE_DESIGN_SYSTEM.md` §10–11.

---

## 12. Medisoft UI Completion Checklist

```
[ ] Uses canonical Medisoft colours (§2.1) — every colour is a --hz-* token or a listed de facto value
[ ] Uses canonical typography (§2.2) — sizes/weights from the role table; figures in tabular-nums
[ ] Uses canonical spacing (§2.3) — values on the 2…24px scale; 14px between blocks
[ ] Uses canonical borders, radii and shadows (§2.4)
[ ] Uses existing components where appropriate (§3) — no new one-off classes for solved problems
[ ] Uses the standard application shell (§3.1) with auth + idle timeout, each redirect followed by exit
[ ] Uses the standard page-header pattern (§3.5) — one h1, primary action right-most
[ ] Uses canonical buttons (§3.6) — correct modifier; tinted warning/danger; disabled and focus states
[ ] Uses canonical forms (§3.10) — visible labels, focus ring, inline/box validation
[ ] Uses canonical search (§3.11) and filters (§3.22) where the page searches or filters
[ ] Uses canonical tables (§3.12) — sticky header, status bars, no zebra striping, actions last
[ ] Uses canonical cards (§3.8) — exact recipe
[ ] Uses canonical badges/status (§3.14–3.15) — colour paired with text or shape
[ ] Uses canonical alerts (§3.16) — no alert(), no Bootstrap .alert in new UI
[ ] Uses canonical modals (§3.17) — hidden attribute, scroll lock, focus save/restore/trap, Escape, backdrop
[ ] Has idle/loading/empty/error states (§3.20)
[ ] Reports have a print stylesheet (§3.21)
[ ] Responsive behaviour matches Medisoft (§2.6) — checked at 1440 / 1024 / 768 / 390px, no new horizontal overflow
[ ] Accessibility — keyboard reachable, visible focus, aria-label on icon-only buttons, dialogs labelled by an existing id
[ ] No arbitrary visual styles — no inline style="" for token-covered values, no new hex/px values
[ ] No competing design language — no new framework, icon set, or copied template CSS
[ ] Existing functionality and business logic preserved; ids, names and JS hooks intact
[ ] Legacy inconsistencies addressed where in scope, left alone where out of scope (§6)
[ ] Location independence preserved — no install-folder, facility or address_id assumptions (§14)
[ ] The page feels like part of the same Medisoft product as care
```

---

## 13. Architectural constraint

The system runs on the existing Medisoft stack and must stay compatible with it:

- **PHP pages and includes**, hand-written CSS (`care/css/hearts.css` + small module stylesheets), vanilla
  JavaScript (jQuery only where legacy code already needs it), **Bootstrap** as the legacy base, Font Awesome 5
  (local), no build step, no bundler, no preprocessor.
- **Bootstrap versions today:** `care/` loads Bootstrap **4.4.1 CSS** (local) with the **5.3.0 JS bundle**
  (CDN); `reception/`, `billing/` and others load **5.3.2 CSS** and 5.3.0 JS (CDN). New `.hz-*` UI must not
  depend on Bootstrap's component visuals or JS, so it looks the same on either.
- **Do not require** React, Vue, Next.js, Tailwind, a component framework, a CSS rewrite or a framework
  migration. The objective is design consistency, not architectural modernisation.
- **Offline facilities:** prefer local assets. When you touch a page's `<head>` anyway, vendoring a
  CDN-loaded library locally is welcome; adding a new CDN dependency is not.

---

## 14. Deployment and Directory Independence

Medisoft is installed under different folder names and each facility runs on its own database. The UI must
render and work identically whether the application lives at `/medisoft`, `/medisoft-2026`, `/hospital-a`,
`/hospital-b` or the web root.

**Never hardcode** `/medisoft/`, `/medisoft-2026/`, `/facility-name/`, a hostname, or any install path in CSS,
JavaScript, `href`/`src` attributes, redirects or generated URLs.

**Use the existing mechanisms:**

| Need | Mechanism |
|---|---|
| Server-side include | `__DIR__`-relative paths: `require_once __DIR__ . '/../care/sections/navbar.php';` |
| Application root URL (any depth, any folder) | `config/app_paths.php` → `app_href('path/from/root')` / `APP_BASE_PATH`; a page can set `<base href="<?= htmlspecialchars(app_href()) ?>">` and then write root-relative paths like `care/css/hearts.css` (as `settings/` does) |
| Current directory URL for API calls | `link_base_url.php` → `BASE_URL` (the current script's directory), exposed to JS as `const base_url = "<?= BASE_URL ?>";` and used as `base_url + 'api/…'` |
| Static assets from a page one level deep | relative paths: `../care/css/hearts.css`, `../img/logo.png` |
| JS-built URLs | from `base_url` or a page-provided config object (`window.HZ_*`) — never a literal folder |

**Facility independence:** resolve facility identity from the current database/session, not a fixed row.
Existing code still reads `address WHERE address_id = 1` and hardcodes service ids (`NOT IN (12,16,17)`,
default service `7`); do not copy these assumptions into new UI.

**Known existing violations to avoid repeating:** `care/js/apps-modal.js` tests the URL for `'/pcmi/'`;
`care/sections/complaints.php` spells out the folder name `care/` in an API path; most of `care/` assumes it
sits exactly one level below the application root.

---

## 15. Updating the Design System

The system will evolve. When you intentionally introduce a reusable pattern:

1. **Determine whether it is genuinely new** — re-check §3/§4 and `docs/CARE_DESIGN_SYSTEM.md`.
2. **Check whether an existing component can be extended instead** (a new modifier rather than a new family).
3. **Avoid creating duplicate components.**
4. **If the new pattern becomes canonical, update this file** — add it to §3/§4 with the same structure
   (purpose, appearance, structure, spacing, typography, colours, states, responsive, usage, do, don't,
   reference). Keep existing section numbers stable: module stylesheets cite them (e.g. `§3.8`, `§3.10`,
   `§3.16`, `§3.17`); add new components at the end of §3.
5. **Add its reference implementation** to §16.
6. **Make future features use the updated pattern** — it becomes the default, not an alternative.

When you promote a de facto value to a token, add it to `care/css/hearts.css :root` first (with the value
already in use), then to `care/css/care-design-tokens.css` and §2 here, then replace the literals.

---

## 16. Reference Implementations

| Component / pattern | Reference |
|---|---|
| Design tokens (source of truth) | `care/css/hearts.css:3-29` |
| Token reference + proposed tokens | `care/css/care-design-tokens.css` |
| Application shell | `care/worklist.php:65-70`, `care/css/hearts.css:32-118` |
| Header / topbar | `care/sections/navbar.php`, `care/css/hearts.css:90-116` |
| Sidebar / navigation | `care/sections/sidebar.php`, `care/css/hearts.css:50-87` |
| Page header | `care/reports.php` (`.hz-rp-head`), `care/css/hearts.css:1197-1211, 1440-1448` |
| Buttons | `care/css/hearts.css:120-138` |
| Badges | `care/css/hearts.css:145-155` |
| Status dots / flags | `care/css/hearts.css:1237-1243, 1380-1398` |
| Cards / panels | `care/css/hearts.css:1245-1248` (`.hz-wl-panel`), 1463 (`.hz-rp-bar`) |
| KPI cards | `care/css/hearts.css:1478-1525`, `care/js/reports.js:71-83` |
| Forms (dialog form) | `care/worklist.php:116-145`, `care/css/hearts.css:1310-1320` |
| Search input | `care/worklist.php:99-107`, `care/css/hearts.css:1250-1272` |
| Filters | `care/reports.php` (`.hz-rp-bar`), `care/css/hearts.css:1213-1230, 1462-1475` |
| List page | `care/worklist.php`, `care/js/worklist.js` |
| Tables — queue | `care/css/hearts.css:1336-1415` |
| Tables — report | `care/css/hearts.css:1572-1620` |
| Tables — form facsimile | `care/css/hearts.css:1825-1914` |
| Pagination | `care/css/hearts.css:1417-1432`, `care/js/worklist.js:236-269` |
| Segmented control | `care/css/hearts.css:1451-1460` (`.hz-rp-tabs`) |
| Stepper | `care/css/hearts.css:222-246, 487-502` |
| Dialog | `care/worklist.php:116-162`, `care/css/hearts.css:1294-1320` |
| Overlay behaviour (best) | `care/js/apps-modal.js:145-178`, `care/css/hearts.css:1719-1796` |
| Row menu | `care/css/hearts.css:1274-1292`, `care/js/worklist.js:547-615` |
| Combobox (most accessible widget) | `care/sections/complaints.php`, `care/css/hearts.css:1916-1973` |
| Empty / loading / error | `care/css/hearts.css:1562-1569, 1407-1413` |
| Report page + print | `care/reports.php`, `care/js/reports.js`, `care/css/hearts.css:1435-1715` |
| Detail / multi-step | `care/js/care-modal.js`, `care/css/hearts.css:438-599` |
| Patient header | `care/css/hearts.css:157-181` |
| Modules already built on the system | `reception/index.php` + `reception/css/reception.css`; `billing/` + `billing/css/billing.css`; `settings/` + `settings/css/settings.css` |
| Full audit (evidence, inconsistencies, defects, roadmap) | `docs/CARE_DESIGN_SYSTEM.md` |

---

## 17. Final statement

Any competent developer or AI coding agent can read this document and build or modify a Medisoft feature
without accidentally introducing a different visual language. Any existing Medisoft page that does not yet
feel like the same product can use it — §7's priority order, the components in §3, the checklist in §12 — to
come into line with `care` step by step, without a rewrite and without changing what the page does.

The goal is not a style guide. It is a working development standard: concrete tokens, component rules, page
patterns, reference implementations, and completion criteria — enough to make every part of Medisoft, old
and new, read as **one coherent product**.
