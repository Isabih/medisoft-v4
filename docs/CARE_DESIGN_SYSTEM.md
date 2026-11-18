# Care Design System — reverse-engineered from `care/`

**What this is.** A specification of the design system that `care/` (worklist, reports, the clinical-visit
modal and their includes) actually implements, extracted from the code as it stands on 10 Oct 2026. It is
the reference for making the rest of Medisoft look and behave like one product.

**How to use it.** `docs/MEDISOFT_DESIGN_SYSTEM.md` is the app-wide *rulebook* (what to do on any page).
This document is the *evidence and specification* behind it: real token values, real component recipes,
where each one lives, what is canonical, and what is drift. When the two disagree, this document wins on
facts (values, files, line numbers) — see §12 for the references in the rulebook that are out of date.

**Method.** Every value below was read from the source (`care/css/hearts.css`, `care/*.php`,
`care/sections/*.php`, `care/js/*.js`) or counted with a script over it. Counts are of declarations in
`hearts.css` unless stated. Line numbers are `hearts.css:N` unless another file is named. Nothing was
modified to produce this document. A token reference file was added alongside it:
`care/css/care-design-tokens.css` (not linked by any page — see §3.9).

---

## Contents

1. [Executive summary](#1-executive-summary)
2. [Architecture](#2-architecture)
3. [Design tokens](#3-design-tokens)
4. [Typography](#4-typography)
5. [Components](#5-components)
6. [Page patterns](#6-page-patterns)
7. [Interaction patterns](#7-interaction-patterns)
8. [Responsive behaviour](#8-responsive-behaviour)
9. [Dependencies and directory independence](#9-dependencies-and-directory-independence)
10. [Inconsistencies: canonical vs. drift](#10-inconsistencies-canonical-vs-drift)
11. [Shared-component opportunities](#11-shared-component-opportunities)
12. [Defects found during the audit](#12-defects-found-during-the-audit)
13. [Do / Don't](#13-do--dont)
14. [Reference files](#14-reference-files)
15. [Implementation roadmap](#15-implementation-roadmap)

---

## 1. Executive summary

What makes a `care` screen recognisable:

- **A navy frame around a pale work surface.** A 220px navy sidebar (`#1B3B6F`, brand band `#122C56`), a
  64px white topbar, content on `#F5F7FA`, white cards with a 1px `#E4E7EC` border, 10px radius and a
  two-layer hairline shadow.
- **One blue, used sparingly.** `#2C7BE5` for primary actions, focus and "current" states; a pale tint
  `#E1ECF9` for selected/hover fills. Navy carries headings and numbers. Colour otherwise means status:
  red `#E63946`, amber `#F39200`/`#D97706`, green `#28A745`.
- **Dense, small, bold type on the system font.** Segoe UI/system-ui at a 14px base; most UI text 11–13px;
  weight 700 is the workhorse; micro-labels are 9.5–11px, uppercase, 800 weight, tracked +0.5–0.7px.
- **Status before text.** Rows carry a 3px inset colour bar, triage bands are 14px colour dots, lab and
  outcome states are tinted pills; numbers use tabular figures.
- **Pills and segments.** Chips, badges, search box and filters are 999px pills; mode switches are
  segmented controls (grey track, white lifted "on" button).
- **Quiet motion.** 0.12–0.15s colour/border/shadow transitions; nothing slides or bounces.

Under the hood this is **one hand-authored stylesheet** (`care/css/hearts.css`, 2,107 lines, `.hz-*`
namespace, 22 CSS custom properties) layered on Bootstrap, with **no build step** and **no frontend
framework**. Tokens are well adopted (935 `var(--hz-*)` uses vs 389 hex literals, 142 of them `#fff`),
but the file has grown by appending: several components exist in 2–5 near-identical variants (§10).

Two sub-systems in `care/` are **not** part of this design system: the generated ANC/maternity dashboard
stylesheets (`anc-dash.css`, `mat-dash.css`) — a second, parallel system scoped under `#ancdash`/`#matdash`
— and the legacy-Bootstrap override layer inside `hearts.css` that restyles old consultation markup (§2.3).

---

## 2. Architecture

### 2.1 Files and how they load

```text
care/
├── worklist.php            page: patient queue (also hosts the ANC worklist branch)
├── reports.php             page: registers, HMIS forms, diagnosis search
├── sections/
│   ├── sidebar.php         .hz-sidebar  (module menu, 7 inline SVG icons)
│   ├── navbar.php          .hz-topbar + Clinical Services overlay (.hz-apps)
│   ├── complaints.php      complaints combobox widget (also used by opd/, pcmi/, cpn/, maternity/)
│   ├── orientation-modal.php, transfer-banner.php, outcome-opd.php   consultation-page pieces
│   ├── worklist-tabs.php   maternity page tabs (.hz-pagetabs)
│   └── worklist-anc.php, ancdash-body.php, matdash-body.php   dashboard markup (separate system)
├── css/
│   ├── hearts.css          THE design system (tokens + every .hz-* component)
│   ├── anc-dash.css        generated copy of an external app's CSS, scoped #ancdash (not canonical)
│   └── mat-dash.css        same, scoped #matdash; currently included by no page (orphaned)
├── js/                     vanilla JS: worklist.js, reports.js, apps-modal.js, care-modal.js, …
├── api/                    JSON endpoints (no UI markup, except ref_open.php's error page)
└── vendor/                 jsPDF 2.5.1 + AutoTable 3.8.2 (ANC dashboard only)
```

Page `<head>` order, identical on both pages except the cache-buster (`worklist.php:52-62`,
`reports.php:79-88`):

1. `../bootstrap/css/bootstrap.min.css` — local, **Bootstrap 4.4.1**
2. `../img/favicon.ico`
3. `../dist/css/icons/font-awesome/css/fontawesome-all.min.css` — local, **Font Awesome 5.0.9**
4. `https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js` — **CDN, Bootstrap 5.3.0 JS**
5. `https://code.jquery.com/jquery-3.6.0.min.js` — **CDN**
6. `css/hearts.css?v=107` (worklist) / `?v=106` (reports)
7. inline `const base_url = "<?= BASE_URL ?>";`

`hearts.css` therefore sits on top of Bootstrap 4.4.1's reboot in `care/`, but on Bootstrap **5.3.2** in
the modules that adopted it (`reception/`, `billing/`, `settings/`). See §9.

### 2.2 Region structure

The application shell (`worklist.php:65-70`, mirrored in `reports.php`):

```text
body.hz-body
└── div.hz-app                         flex row, min-height 100vh            (49)
    ├── aside.hz-sidebar               220px, navy, sticky, full height      (50-87)
    │   ├── .hz-brand                  64px band, navy-dark, logo + module name
    │   ├── .hz-menu-label             10px uppercase section label
    │   ├── ul.hz-nav > li > a(.active)   icon + label, 8px-radius pills
    │   └── .hz-sidebar-foot           pushed to bottom (margin-top:auto)
    └── div.hz-main                    flex column, min-width 0              (89)
        ├── header.hz-topbar           64px, white, sticky top, z 1030       (90-116)
        │   ├── .hz-title              muted module name + <b> page name
        │   ├── .hz-chip ×n            context chips ("Medisoft", date)
        │   ├── .hz-spacer             flex:1
        │   ├── a.hz-icon-btn ×n       36px square icon links
        │   ├── .hz-user               .hz-avatar initials + name/role
        │   └── a.hz-btn.hz-btn-primary.hz-btn-sm   Logout
        └── div.hz-content             padding 20px 24px 40px                (118)
            ├── page header            .hz-wl-head / .hz-rp-head
            ├── filter / tool bar      .hz-wl-bar / .hz-rp-bar
            ├── panel(s)               .hz-wl-panel (card) containing a list head, table, footer
            └── overlays               .hz-wl-dlg, .hz-apps (siblings, position:fixed)
```

There is **no breadcrumb**, **no footer** and **no page-width container**: content is fluid to the
viewport minus the sidebar. Width limits are set per component where needed (e.g. `.hz-form` 1040px,
dialogs 400–460px, apps overlay 1020px, care modal up to 1720px).

### 2.3 Three layers inside `hearts.css`

| Layer | What it does | Example | Treat as |
|---|---|---|---|
| **Design system** | Tokens and `.hz-*` components with their own markup | `.hz-btn`, `.hz-wl-t`, `.hz-rp-state` | **Canonical** — reuse |
| **Feature components** | Components built for one clinical feature, on the same tokens | `.hz-inv-*` invoice, `.hz-ov-*` overview, `.hz-sg-*` aide-mémoire, `.hz-cmp-*` complaints | Reuse the patterns, not the classes |
| **Legacy override layer** | Restyles old Bootstrap/table markup from the consultation pages, mostly by id and `!important` | `.hz-app #v-pills-tab` (226), `#nav-tabContent` (327), `.hz-app .questions table` (293), `.hz-triage .col-md-*` (192), `.hz-invoice .table` (362) | Do **not** copy — it exists to rescue markup that cannot be rewritten |

The override layer is why the file has **265 `!important`** declarations; almost all are in it.

---

## 3. Design tokens

### 3.1 Colour tokens (the 22 custom properties, `hearts.css:3-29`)

| Token | Value | Role |
|---|---|---|
| `--hz-primary` | `#2C7BE5` | primary action, focus border, "current" state, links |
| `--hz-primary-dark` | `#1B5DB8` | primary hover; text on primary-light |
| `--hz-primary-light` | `#E1ECF9` | selected/hover fill, focus ring colour, info badge bg |
| `--hz-navy` | `#1B3B6F` | sidebar, headings, figures, dialog/section bands |
| `--hz-navy-dark` | `#122C56` | sidebar brand band |
| `--hz-accent` | `#F39200` | priority/"yellow band" emphasis (not a warning) |
| `--hz-bg` | `#F5F7FA` | page background, modal body |
| `--hz-surface` | `#FFFFFF` | cards, topbar |
| `--hz-gray-bg` | `#F1F3F6` | neutral fill: segment tracks, table bands, muted badges |
| `--hz-border` | `#E4E7EC` | every default border and divider |
| `--hz-text` | `#1F2A37` | body text |
| `--hz-muted` | `#6B7280` | secondary text, labels |
| `--hz-success` / `--hz-success-bg` | `#28A745` / `#E6F5EB` | done, paid, negative test |
| `--hz-danger` / `--hz-danger-bg` | `#E63946` / `#FDECEC` | emergency, error, high value, delete |
| `--hz-warning` / `--hz-warning-bg` | `#D97706` / `#FEF3E2` | caution, awaiting, stale |
| `--hz-info` / `--hz-info-bg` | `#2C7BE5` / `#E1ECF9` | identical to primary / primary-light |

Plus layout/elevation tokens: `--hz-radius: 10px`, `--hz-shadow`, `--hz-shadow-lg`,
`--hz-sidebar-w: 220px`, `--hz-topbar-h: 64px` (§3.3–3.6). One more property, `--hz-band`, is declared
locally on the care dialog (466-469) for the IMCI band edge colour.

**Usage** (count of `var()` references): border 146, muted 142, navy 96, primary 82, danger 72, text 59,
gray-bg 53, radius 38, primary-light 37, primary-dark 35, danger-bg 32, shadow 26, warning 23,
warning-bg 21, accent 18, success-bg 12, success 10, shadow-lg 10. `--hz-surface`, `--hz-bg`, `--hz-info`,
`--hz-navy-dark`, `--hz-sidebar-w` and `--hz-topbar-h` are referenced only a handful of times — most code
writes `#fff` instead of `var(--hz-surface)` and the literal `64px` instead of `var(--hz-topbar-h)`.

### 3.2 Colours in use that are *not* tokens

These recur often enough to be de facto tokens. They are the main source of colour drift.

| Value | Uses | Where / meaning | Recommendation |
|---|---|---|---|
| `#1e7d38` | 12 | text on `--hz-success-bg` (badges, lab "ready", outcome A) | promote: `--hz-success-text` |
| `#7c3d00` | 12 | text on `--hz-warning-bg` (confirm panels, aide-mémoire notes, complaints warning) | promote: `--hz-warning-text` |
| `#b45309` | 3 | long-wait time, amber band row text | fold into `--hz-warning-text` or keep `--hz-warning` |
| `#98a1ae`, `#98a1b0`, `#9aa3b0`, `#9aa3b1`, `#a2aab6`, `#a8b0bd`, `#aeb5c0`, `#b6bdc8`, `#b6bdc9` | ~45 combined | "faint" text: table headers, placeholders, zero values, hints | collapse to two: `--hz-faint` (~`#98a1ae`) and `--hz-faintest` (~`#b6bdc8`) |
| `#7b8494` | 2 | report table header text | same as above |
| `#eef0f4`, `#f1f3f7`, `#f2f4f7` | 4 | row dividers lighter than `--hz-border` | promote: `--hz-divider` (~`#eef0f4`) |
| `#fafbfd`, `#fbfcfd`, `#fcfdfe`, `#fbfcfe` | 15 | row hover, footers, sub-panel backgrounds | promote: `--hz-row-hover` (~`#fafbfd`) |
| `#c9dcf5`, `#cfd8e6` | 4 | border on primary-light / subtle primary outline | promote: `--hz-primary-border` |
| `#f5d0a0`, `#f5b5bb` | 3 | borders of warning / danger tinted buttons | keep inside `.hz-btn-*` |
| `#35c2a8` | 1 | second stop of the services-tile gradient | keep local (decorative) |

133 distinct hex values appear in `hearts.css`; outside the list above almost all occur once or twice.

### 3.3 Spacing

No spacing tokens exist. The values actually used form a clear scale:

- **gap** (147 uses): `8px` ×29, `6px` ×25, `10px` ×20, `12px` ×14, `16px` ×12, `14px` ×8, then 2/4/5/7/9px.
- **Recurring roles:**
  - between stacked blocks: `margin-bottom: 14px` (cards, page head, bars)
  - card padding: `16px 18px` (most common), `12px 16px`, `10px 14px` (bars)
  - page padding: `20px 24px 40px` desktop, `14px` at ≤992px
  - table cells: `10px` (worklist rows), `8px 10px` (headers, report cells)
  - inline icon + text: `6px`–`8px`
  - pills: `2px 9px` (badge), `3px 10px` (chip), `4px 11px` (day/quick chip)

**Canonical scale:** `2 · 4 · 6 · 8 · 10 · 12 · 14 · 16 · 18 · 20 · 24`. 138 distinct `padding` values
exist; new code should stay on this scale.

### 3.4 Radius

| Value | Uses | Use |
|---|---|---|
| `8px` | 42 | buttons, inputs, small controls, inner panels |
| `999px` | 40 | pills: badges, chips, search box, day buttons |
| `var(--hz-radius)` 10px | 34 (+22 literal `10px`) | cards, panels, bars |
| `50%` | 16 | avatars, status dots, round close buttons |
| `9px` | 16 | compact cards (KPI), segment tracks, dialog form fields, date field |
| `7px` | 12 | buttons *inside* a segmented track, menu items, small icon buttons |
| `6px` | 10 | inline notices, tiny delete buttons |
| `12px` / `14px` | 6 / 4 | dialogs and overlays |

### 3.5 Elevation

| Recipe | Value | Use |
|---|---|---|
| `--hz-shadow` | `0 1px 2px rgba(16,24,40,.06), 0 1px 3px rgba(16,24,40,.08)` | every card/panel (26) |
| `--hz-shadow-lg` | `0 10px 30px rgba(16,24,40,.12)` | dropdown lists, Bootstrap modals (10) |
| focus ring | `0 0 0 3px var(--hz-primary-light)` with `--hz-primary` border | inputs (8); `4px` on the search box |
| segment lift | `0 1px 2px rgba(16,24,40,.12)` | the "on" button in a segmented control |
| floating menu | `0 10px 30px rgba(16,24,40,.16)` | row action menu |
| dialog | `0 22px 60px rgba(16,24,40,.28)` | worklist dialog |
| status bar | `inset 3px 0 0 <colour>` | emergency/priority row, family invoice line |
| dot ring | `inset 0 0 0 1.5px rgba(16,24,40,.28)` (`.4` on stats) | status dots |

Shadow colour is always `rgba(16,24,40,…)` (`#101828`) in canonical code; other colours (`rgba(0,0,0,…)`,
`rgba(16,28,48,…)`, `rgba(15,23,42,…)`) are drift.

### 3.6 Layout dimensions and layers

| Token / value | Meaning |
|---|---|
| `--hz-sidebar-w` 220px | sidebar width |
| `--hz-topbar-h` 64px | topbar height **and** the sticky offset for table headers (written as literal `64px` at 1340) |
| `91px` | sticky offset for worklist band rows (topbar + header row), 1342 |
| content | fluid; no max-width |

z-index layers in use: sticky table head 3 / band 2 → topbar 1030 → care modal 1040 → Bootstrap backdrop
1060 / modal 1065 → services overlay 1080 → row menu 1200 → worklist dialog 1300 → reference viewer 5000.

### 3.7 Motion

12 `transition` declarations, all 0.12–0.25s on colour, background, border-color, box-shadow (and one
1px `translateY` lift on service tiles). The `<details>` chevron rotates in 0.15s. There is no animation
library and no keyframe animation in `hearts.css`.

### 3.8 Breakpoints

See §8. One structural breakpoint (`max-width: 992px`, sidebar hidden) plus component breakpoints.

### 3.9 Machine-readable copy

`care/css/care-design-tokens.css` restates the 22 live tokens verbatim and adds the de facto values above
as proposed tokens (type scale, spacing, radii, shadows, layers, the non-token colours). It is a
reference file: **no page links it**, and `hearts.css :root` remains the source of truth. Promoting a
proposed token means adding it to `hearts.css :root` first, then replacing the literals.

---

## 4. Typography

### 4.1 Family and loading

- **Body:** `"Segoe UI", system-ui, -apple-system, "Inter", Roboto, sans-serif !important` on
  `html, body.hz-body` (38). System fonts only — nothing is downloaded. "Inter" is named but never loaded.
- **Monospace:** `ui-monospace, Consolas, monospace` (one use, code samples).
- **Icons:** Font Awesome 5.0.9 webfont (local); see §5.15.

### 4.2 Scale actually used

394 `font-size` declarations, 22 distinct sizes: `13px` ×68, `12px` ×61, `11px` ×52, `12.5px` ×49,
`11.5px` ×37, `10.5px` ×25, `10px` ×19, `14px` ×17, `13.5px` ×16, `15px` ×10, `9.5px` ×10, then rare
sizes (16, 19, 20, 22, 9, 18, 21, 30, 17, 24, 10.8). Weights: `700` ×118, `600` ×75, `800` ×45, `500` ×20,
`400` ×13 (900 ×2, 650 ×1 are strays). Base line-height 1.45; text blocks 1.5–1.55; numbers 1–1.15.

### 4.3 Canonical roles

There are no `h1–h6` styles beyond `font-weight:600; color:var(--hz-text)` inside `.hz-app` (45). Roles
are carried by component classes:

| Role | Size / weight / other | Reference |
|---|---|---|
| Page title | 19px / 800, `--hz-navy`, letter-spacing −0.2 to −0.3px | `.hz-wl-h1` 1198, `.hz-rp-h1` 1441 |
| Patient name (navy header) | 20px / 700, white | `.hz-patient-name` 164 |
| Overlay title on navy band | 17px / 700 | `.hz-apps-head h2` 1738 |
| Dialog title | 15px / 700, `--hz-navy` | `.hz-wl-dlg-head h2` 1302 |
| Card / section title | 13.5–15px / 700 | `.hz-launch-title` 443, `.hz-apps-name` 1780 |
| Body / table text | 13px / 400–500 (14px base) | `.hz-wl-t` 1336, `.hz-rp-t` 1572 |
| Dense table cell | 12.5px, line-height 1.4 | `.hz-rp-t td` 1576 |
| Button | 13px / 500; small 12px | `.hz-btn` 124, `.hz-btn-sm` 138 |
| Meta / help text | 11.5–12.5px, `--hz-muted` | `.hz-wl-sub` 1199, `.hz-rp-note` 1559 |
| Badge | 11.5px / 600 | `.hz-badge` 148 |
| Form field label | 11px / 700, uppercase, +0.5px, muted | `.hz-wl-f > span` 1311 |
| Section micro-label | 10–11px / 700–800, uppercase, +0.5–0.7px | `.hz-menu-label` 71, `.hz-rp-fld-l` 1467, `.hz-wl-reghead` 1322 |
| Table column header | 9.5px / 800, uppercase, +0.6px, faint grey | `.hz-wl-t thead th` 1338, `.hz-rp-t thead th` 1573 |
| KPI figure | 19px / 800 navy; hero 30px white on navy | `.hz-rp-kpi b` 1501, `.is-hero` 1507 |

Rules that hold throughout: `text-transform: uppercase` only on micro-labels (54 uses), always with
positive tracking; numbers use `font-variant-numeric: tabular-nums`; muted text never goes below
`--hz-muted` for anything the user must read (fainter greys are for zeros, placeholders and hints).

---

## 5. Components

Each entry: purpose · structure · recipe · states · where it lives · status. "Canonical" means reuse it as
is; "pattern" means the visual recipe is canonical but the class is page-scoped (§11 proposes a shared
name).

### 5.1 Application shell — canonical
See §2.2. Sidebar nav item: 13.5px, `rgba(255,255,255,.85)`, padding `10px 12px`, radius 8px; hover
`rgba(255,255,255,.08)`; `.active` `rgba(255,255,255,.14)` + 600 weight (75-86). Icons are 18px inline
SVG, 1.6 stroke, 0.8 opacity → 1 on hover/active. Active item is computed in PHP by comparing
`basename($_SERVER['SCRIPT_NAME'])` (`sidebar.php:17`).

### 5.2 Topbar — canonical
`header.hz-topbar` (90-116, `navbar.php`). `.hz-title` 14px muted with `<b>` in `--hz-text` 600. Context
chips `.hz-topbar .hz-chip` (100): 1px border, 999px, `3px 10px`, 12px muted on `--hz-gray-bg`. Icon
buttons `.hz-icon-btn` 36×36, radius 8px, border, muted → primary on hover. Avatar 34px circle,
primary-light/primary-dark, initials 13px/700.

### 5.3 Page header — pattern
`.hz-wl-head` (1197) / `.hz-rp-head` (1440): flex, wraps, title block left, tools right
(`margin-left:auto`), `margin-bottom: 14px` / `10px`. Title 19px/800 navy; sub-line 12.5px muted.
Reports puts its segmented report switcher inline after the title.

### 5.4 Buttons — canonical
`.hz-btn` (121-138): inline-flex, gap 6px, 1px `--hz-border`, white, `--hz-text`, padding `7px 12px`,
radius 8px, 13px/500, line-height 1.2, nowrap. Hover `--hz-gray-bg`.

| Modifier | Fill | Text | Border | Hover |
|---|---|---|---|---|
| (default) | `#fff` | text | border | gray-bg |
| `-primary` | primary | `#fff` | primary | primary-dark |
| `-success` | success | `#fff` | success | `#1f8a3a` |
| `-warning` | warning-bg | warning | `#f5d0a0` | `#fde7c7` |
| `-danger` | danger-bg | danger | `#f5b5bb` | — (no hover rule) |
| `-ghost` (on navy) | `rgba(255,255,255,.12)` | `#fff` | `rgba(255,255,255,.25)` | `.22` |
| `-sm` | padding `5px 9px`, 12px | | | |

Warning/danger are **tinted, not solid**. Disabled: only defined on reports (`opacity:.45; cursor:default`,
1447) — make that global. Focus-visible: only on reports (`outline:2px solid primary; offset 2px`, 1448) —
make that global. Loading state: a Font Awesome spinner replaces the label text
(`<i class="fas fa-circle-notch fa-spin"></i> Running…`, `reports.js:66-69`). Row "Open" button variant:
outlined primary-dark that fills primary on row hover (`.hz-wl-go`, 1400-1405).

### 5.5 Icon and close buttons — pattern, five variants
36px square topbar `.hz-icon-btn`; 28px `.hz-wl-more` row kebab (1274); close buttons: `.hz-care-close`
36px circle on navy (482), `.hz-apps-x` 30px circle on navy (1740), `.hz-wl-dlg-x` 28px square radius 7px
(1303), `.hz-ref-x` 32px radius 7px (2089), and Bootstrap `.btn-close`/`.close` unified to a 34px grey
circle that turns red on hover (903-918). **Canonical:** a round 30–36px button, `rgba(255,255,255,.16)`
on navy bands / `--hz-gray-bg` on white, `×` glyph at ~20–22px, `aria-label="Close"`.

### 5.6 Cards and panels — pattern (no base class)
**Canonical recipe** (repeated in 26 rules: `.hz-actions` 209, `.hz-triage` 184, `.hz-outcome` 255,
`.hz-wl-panel` 1245, `.hz-rp-bar` 1463, `.hz-diag-col` 590, `.hz-form` 1834, …):

```css
background: var(--hz-surface);           /* often written #fff */
border: 1px solid var(--hz-border);
border-radius: var(--hz-radius);         /* 10px */
box-shadow: var(--hz-shadow);
padding: 16px 18px;                      /* 10–16px vertical, 14–20px horizontal */
```

Variants: **panel with chrome** (`.hz-wl-panel`: no padding, `overflow:clip`, a list head
`.hz-wl-listhead` 9px 16px with bottom border, a footer `.hz-wl-foot` on `#fcfdfe`); **compact KPI card**
(radius 9px, padding `9px 13px`, `.hz-rp-kpi` 1499); **launcher card** on primary-light with `#c9dcf5`
border (`.hz-launch` 439); **navy band header** (`.hz-hmis-title` 1653, `.hz-f-band` 1836). Collapsible
cards are native `<details>` with a CSS chevron (`.questions details` 272-288, `.hz-rp-defs` 1671).

### 5.7 Patient header — feature component
Navy card, 52px white avatar, 20px/700 name, meta line with `·` separators, a white key-value strip of
`.hz-kv` cells (label 10.5px uppercase, value 13.5px/600, `is-danger` turns red), and an amber left-bar
alert (158-181). Reused in the care modal head.

### 5.8 Forms — pattern
Two conventions exist and both are canonical in their context:

- **New `.hz-*` forms** (dialogs, report pickers): label above control; label 11px/700 uppercase muted
  (`.hz-wl-f > span`); control 1px border, radius 9px, padding `9px 11px`, 13px; focus = primary border
  + `0 0 0 3px` primary-light ring (1310-1315, 1631-1633).
- **Legacy Bootstrap forms** inside the consultation: plain `.form-control` with only radius 8px and
  border-colour overrides (335-338, 396).

Radio/checkbox: native, `accent-color: var(--hz-primary)`. Radio *groups* that pick one of a few options
are drawn as segmented option tiles (`.hz-seg`/`.hz-seg-opt`, 747) or pill options (`.hz-outcome-opt`
262). Required marker: an amber small-caps hint (`.hz-req` 1809, `details.hz-scr summary small` 1803) —
there is no asterisk convention. Inline validation: message under the field in `--hz-danger`
(`.hz-rx-guard` 1194, `.hz-wl-dlg-msg.is-err` 1318); in-dialog message box `.hz-wl-dlg-msg`. Date fields
are native `<input type="date">` inside a bordered label (`.hz-wl-date` 1204).

### 5.9 Search input — canonical
`.hz-wl-searchwrap > svg.hz-wl-searchico + input.hz-wl-search + kbd.hz-wl-kbd + button.hz-wl-clear`
(1250-1272, `worklist.php:99-107`). 40px pill, `1.5px solid #d8dee7`, left icon 17px, placeholder
`#98a1ae`; hover border `#c3ccda`; focus primary border + 4px primary-light ring; `.is-live` (query
active) keeps the primary border and icon. The `/` hint fades on focus; the clear button appears when there
is text. Compact 32px size inside reports (`.hz-rp-find`, 1533-1537). Behaviour in §7.

### 5.10 Segmented controls and tabs — pattern, several variants
| Variant | Use | Reference |
|---|---|---|
| Segmented pill switch (grey track, white lifted "on" button) | mode/sort/filter: `.hz-wl-seg` (sort), `.hz-wl-fg` (filters with counts), `.hz-rp-tabs` (report type) | 1207, 1215, 1451 |
| Segmented option tiles (bordered, equal-width) | choose one clinical option | `.hz-seg` 747 |
| Underline step tabs with numbered circle | sequential consultation steps | `#v-pills-tab` 226-246, `.hz-care-stepper` 487-502 |
| Uppercase underline tabs | sub-sections inside a step | `#nav-tab` 320-326 |
| Underline page tabs (links) | sibling pages | `.hz-pagetabs` 2099-2107 |

**Canonical segmented recipe:** track `--hz-gray-bg`, 1px border, radius 9–10px, padding 3px, gap 2px;
button transparent, radius 7px, padding `5–6px 11–13px`, 12–12.5px/600–700 muted; `.is-on` white, navy
text, 700, `0 1px 2px rgba(16,24,40,.12)`; optional 14px SVG icon at 0.65 opacity → 1 when on; optional
count `<b>` in tabular figures that turns danger/accent when it signals a problem.

### 5.11 Tables — canonical (two densities + one exception)
**Queue table** `.hz-wl-t` (1336-1405): 13px; header 9.5px/800 uppercase +0.6px `#98a1ae`, white,
**sticky** at `top: 64px` (under the topbar) with a 1px underline shadow; rows padding 10px, divider
`#eef0f4`, hover `#fafbfd`; **no zebra striping**; status = inset 3px left bar on the first cell
(`is-emergency` danger, `is-priority` accent); completed rows muted (`is-done`); grouping by sticky
**band rows** `.hz-wl-band` (9.5px/800 uppercase on gray-bg, red/amber tints for the top two bands);
primary action is the last column, right-aligned.

**Report table** `.hz-rp-t` (1572-1620): denser — header on `--hz-gray-bg` `#7b8494`, cells
`8px 10px` 12.5px line-height 1.4; numeric tables right-align and fix 84px columns (`.hz-rp-t-num`);
totals row with a 2px top border; long text clamped to 2–3 lines (`.hz-rp-kid`, `.hz-rp-clamp`) with full
text restored in print; horizontal scroll inside `.hz-rp-scroll` with edge-fade shadows; two-row sticky
headers (`top: 29px` for row 2).

**Form facsimile** `.hz-f-t` (1853-1899): full `#c9d0da` cell borders reproducing the paper HMIS form
— an intentional exception, not a general table style.

Sorting: none (no sortable columns anywhere). Responsive: columns are hidden by `nth-child` at 1250/1050px
(1414-1415); reports scroll horizontally.

### 5.12 Pagination — canonical
`.hz-wl-foot` (1417-1432): "Showing N–M of T" (`.hz-wl-showing`, navy bold figures), numbered 30×30
buttons radius 8px (`.hz-wl-pg`, `.is-on` primary fill, disabled grey), `…` gaps (`.hz-wl-gap`), Prev/Next,
rows-per-page `<select>` (`.hz-wl-per`). Window = first, last, current ±1 (`worklist.js:247-255`). Only
the worklist paginates.

### 5.13 Badges, pills, chips and dots — canonical base + drift
**Canonical badge** `.hz-badge` (146-155): inline-flex, padding `2px 9px`, 999px, 11.5px/600,
line-height 1.6; modifiers `-info` (primary-light / primary-dark), `-success` (success-bg / `#1e7d38`),
`-danger`, `-warning`, `-muted`, `-light` (on navy).

**Status dot** `.hz-wl-dot` (1237-1243): 14px box with an inner circle in `currentColor` and a 1.5px inset
ring; colours `is-white`, `is-red`, `is-yellow`, `is-adult`/`is-unknown` (`#dfe3e9`), `is-emergency`,
`is-priority` (1816). Sized down to 9–12px inside stats and pills.

**Chip** (interactive pill) `.hz-chip` (890): 1px border, white, 999px, `3px 10px`, 12px/600 navy; hover
primary-light. Removable chip `.hz-rp-chip` (1646) with a round 20px × button. Quick-add chip
`.hz-cmp-chip` uses a dashed border until hover (1945).

Other pill families that duplicate `.hz-badge` (see §10): `.hz-wl-lab`, `.hz-wl-grp`, `.hz-rp-oc`,
`.hz-f-tag`, `.hz-sg-kind`, `.hz-lab-v`, `.hz-lab-count`, `.modern-badge`, `.hz-wl-stale`, `.hz-wl-qn`.

### 5.14 Alerts and notices — pattern
- **Inline contextual notice:** left accent bar 4px + tinted background + radius 6px
  (`.hz-patient-alert` 177, `.hz-sg-panel` 2025 uses the same idea in primary).
- **Message box** (in dialogs/forms): tinted box, radius 8px, padding `9px 11px`, 12.5px
  (`.hz-wl-dlg-msg` 1316, `.hz-rx-guard` 1194, `.hz-sg-draft-note` 2029).
- **Result panels** (payment): tinted blocks with a bold first line (`.hz-inv-paid/-fail/-confirm`
  1148-1153).
- **Stale indicator:** amber pill beside the page title (`.hz-wl-stale` 1200).
There are no toasts anywhere; transient messages clear themselves (4s note message, 0.9s duplicate flash).

### 5.15 Icons — two systems
- **Inline SVG (preferred in new code):** 20×20 viewBox, `fill:none; stroke:currentColor`, stroke-width
  1.6–1.8, round caps/joins, rendered 14–18px; opacity 0.65–0.8 → 1 on hover/active. Used by the
  sidebar (7), worklist/reports (9), filters and menus; path maps in `worklist.js:60-73`.
- **Font Awesome 5.0.9** (39 uses, 25 icons): topbar icons, button glyphs (`fa-sync-alt`, `fa-print`,
  `fa-download`), state icons in reports, the spinner `fa-circle-notch fa-spin`.
Rule in practice: SVG for navigation/filters, FA for button glyphs — don't mix both inside one control.

### 5.16 Modals and overlays — pattern, five implementations
**Canonical anatomy** (shared by all `.hz-*` overlays): fixed full-screen root with a dark translucent
backdrop → centred box, radius 12–14px, large shadow, `overflow:hidden` → head (navy band for large
overlays, white with bottom border for small dialogs) → scrolling body → optional footer
(`#fcfdfe`/white, top border, right-aligned buttons, an optional muted note pushed left).

| Overlay | Backdrop | Box | Head | Reference |
|---|---|---|---|---|
| Worklist dialog | `rgba(16,24,40,.45)` | max 460px (400 narrow), radius 14px | white, 15px/700 navy | 1294-1320 |
| Services (apps) | `rgba(16,28,48,.55)` + blur 2px | 1020px, radius 14px, body on `--hz-bg` | navy band, 17px | 1719-1796 |
| Care visit modal | `rgba(18,44,86,.55)` + blur 1px | up to 1720px × (100vh−28px), radius 12px | navy patient header | 447-599 |
| Reference viewer | `rgba(17,24,33,.55)` | 1000px, radius 12px | light bar | 2079-2093 |
| Bootstrap modals (restyled) | Bootstrap | radius 10px, `--hz-shadow-lg` | 15px/600 navy | 393-406 |

**Canonical behaviour** (`care/js/apps-modal.js:145-178` is the reference): toggle the `hidden` attribute;
lock scroll with a `body.<name>-open` class; save `document.activeElement` (fall back to the trigger) and
restore it on close; focus the close button on open; close on Escape and on backdrop click; on the
trigger, skip `preventDefault()` when a modifier key or non-primary button is used so the real `href`
still opens in a new tab. Only the apps overlay does all of this (§10, §12).

### 5.17 Dropdown / row menu — canonical
`.hz-wl-menu` (1282-1292): `position:fixed` (escapes the clipping panel), min-width 218px, padding 5px,
radius 11px, `0 10px 30px rgba(16,24,40,.16)`; items 12.5px/600, radius 7px, 15px SVG that turns primary on
hover; a muted note row. Suggestion lists (`.hz-rp-dxlist` 1637, `.hz-cmp-sug` 1934) follow the same
recipe with `--hz-shadow-lg`.

### 5.18 Empty, loading and error states — canonical
`.hz-rp-state` (1562-1569): centred column, 20px icon (`#c6cdd8`), 14px/700 title, 12.5px muted text max
54ch, padding `46px 24px`; `.is-idle` (primary icon at 0.5), `.is-busy` (primary icon), `.is-err` (danger
background and text). Smaller in-panel variant: `.hz-wl-msg` (1407) with an optional "recent days" row of
`.hz-wl-day` buttons that jump to a date with data. Error rule from the code: on a failed auto-refresh
keep showing the last good data and flag it as stale (§7).

### 5.19 KPI strip — canonical
`.hz-rp-kpis` (1478-1525): stat groups `.hz-rp-grp` (label 9.5px/800 uppercase + row of `.hz-rp-st`) and
single KPIs `.hz-rp-kpi` (figure 19px/800 navy, label 11px/600 muted, optional status dot). `.is-hero` =
navy card with a 30px white figure. `.is-zero` greys a figure; `.is-warn` / `.is-danger` recolour it.
Inside the reports list head the strip is flattened into inline figures separated by 1px dividers
(1480-1495).

### 5.20 Print
Reports and the HMIS form have dedicated `@media print` blocks (1688-1715, 1901-1914, 1990-1993, 2094):
A4 landscape, 10mm margins; hide sidebar, topbar, controls, pickers; show a print-only header
(`.hz-rp-print-head`); flatten shadows; unclamp text; tighten table padding to `4px 6px` at 10.5px; force
colour on hatched/flagged cells with `print-color-adjust: exact`; status chips print as grey with letter
+ arrow so they survive black-and-white printing.

---

## 6. Page patterns

### 6.1 List page — `care/worklist.php` (reference)
```text
shell
→ page header: title + live sub-line | date field · sort segment · Today · Refresh (primary)
→ filter bar: segmented filter groups with counts and status dots, divided by 1px rules
→ panel
   ├── list head: caption (navy bold count) · search box with "/" hint
   ├── table: sticky header, sticky band rows, status bars, row kebab menu, primary row action last
   ├── footer: showing N–M of T · numbered pager · rows per page
   └── register results (search beyond today) in a second header + table inside the same panel
→ dialogs (siblings): internal orientation, mark complete
```
Behaviour: 30s visible-tab polling, redraw only on change, deferred while the user is interacting, stale
flag after 3 failures (§7).

### 6.2 Report page — `care/reports.php` (reference)
```text
shell
→ page header: title · segmented report switcher · facility chip · CSV · Print (disabled until data)
→ print-only header (facility, title, period)
→ per report: section.hz-rp-panel (one visible)
   ├── filter bar card: date range + quick chips · band filter · Run (primary, right)
   ├── panel: list head = inline KPI strip + caption + find box | scrolling table
   ├── idle / busy / empty / error state in place of the table
   └── <details> definitions; register lookup results
→ dedicated print stylesheet
```

### 6.3 Detail / consultation — the care modal (`care/js/care-modal.js` + host pages)
The consultation pages in `opd/`, `cpn/`, `maternity/`, `pcmi/` render the care shell
(`care/sections/sidebar.php`, `navbar.php`) and open a near-full-screen modal:
navy patient header (§5.7) → numbered underline stepper → scrolling body on `--hz-bg` with white step
cards → footer with a status note and right-aligned actions. Steps reuse IMCI `<details>` cards, a vitals
grid with SVG trend charts, order forms with live stock badges, an invoice split-pane, and an overview
timeline. This is the strongest "detail page" pattern in Medisoft, but it is a modal over a host page, not
a standalone page.

### 6.4 Dashboard
No canonical dashboard exists in the design system. The ANC dashboard (`worklist.php?service=2`) is built
by the separate `anc-dash.css` system (§10.3). For a new dashboard compose: page header → KPI strip (§5.19)
→ grid of panels (§5.6) containing tables or inline-SVG charts. `care` uses no chart library; charts are
hand-drawn SVG (`care-modal.js:2232-2254`).

### 6.5 Create / edit
No standalone form page exists in `care/`. The canonical small form is the worklist dialog
(`worklist.php:116-145`): labelled fields stacked, message box, Cancel + primary action in the footer.

### 6.6 Search / filter
Covered by the list and report pages: segmented filters with counts (instant), a search box (instant on the
visible list, debounced server search beyond it), date range with quick chips, and an explicit Run button
for expensive reports.

---

## 7. Interaction patterns

| Pattern | Behaviour | Reference |
|---|---|---|
| Visible-list filter | instant on input, accent-insensitive, every word must match | `worklist.js:40-43,129-134` |
| Server search | debounce 250ms (worklist) / 220ms (reports lookup) / 180ms (diagnosis, complaints); minimum 2 characters; out-of-order responses ignored | `worklist.js:520-543`, `reports.js:221-243,938-949`, `complaints.php:223-245` |
| `/` shortcut | focuses and selects the search box unless a modifier is held or focus is already in a field | `worklist.js:723-730` |
| Escape in a search box | clears it | `worklist.js:721`, `reports.js:46-55` |
| Auto-refresh | every 30s while the tab is visible; immediate on return to the tab; redraw only if the data signature changed; postponed while a menu/dialog is open or search is active | `worklist.js:344-407` |
| Failure handling | keep the last good data; after 3 silent failures show "not updating · last refreshed HH:MM"; a loud failure says "Do not assume the queue is empty" | `worklist.js:364-375,433-445` |
| Confirmation | custom dialog or a two-click "arm" on the same button; no native `confirm()` | `worklist.php:146-162`, `care-modal.js:2297-2340` |
| Pagination | 7/10/25/50/100/All per page, default 7; smooth-scroll to the panel on page change | `worklist.js:35,236-269,463` |
| Sorting | "Sickest first" (emergency → priority → untriaged → awaiting labs → routine → done) or queue order | `worklist.js:214-234` |

---

## 8. Responsive behaviour

| Width | What changes | Reference |
|---|---|---|
| ≤1400px | care stepper labels shrink (12px, smaller step circles) | 580-584 |
| ≤1300 / 1200 / 1100px | consultation grids drop columns (Rx, notes, vitals, diagnosis 2→1) | 594, 683, 887, 934 |
| ≤1250px | worklist hides column 4 | 1414 |
| ≤1050px | worklist hides column 6 | 1415 |
| ≤1000px | HMIS form B/C side-by-side → stacked | 1896 |
| **≤992px** | **sidebar hidden; content padding 14px** — the only structural breakpoint | 413-417 |
| ≤900px | care band pill drops its sub-label | 481 |
| ≤760px | reports filter bar stacks, Run goes full width, hero KPI full width; HMIS form scrolls | 1683-1687, 1899 |
| ≤700px | page-tab hints hidden | 2107 |
| ≤640px | services grid tiles 150px | 1792-1796 |

Only `max-width` queries are used (desktop-first). **There is no navigation replacement below 992px**: the
sidebar simply disappears and the topbar does not wrap, so tablet and phone layouts lose module navigation
and can overflow horizontally. The dashboards use their own unrelated breakpoints (1500, 1460, 1200, 1100,
1000, 900, 800, 700).

---

## 9. Dependencies and directory independence

### 9.1 Libraries
| Library | Version | Source | Actually used by care code |
|---|---|---|---|
| Bootstrap CSS | 4.4.1 | local `bootstrap/css/` | reboot/base only on the shell pages; legacy consultation markup |
| Bootstrap JS | 5.3.0 bundle | CDN (jsDelivr) | consultation pages only (tabs, `bootstrap.Modal`); **unused** on worklist/reports |
| jQuery | 3.6.0 | CDN | only `host-orientation.js`, `host-outcome.js`; **unused** on worklist/reports |
| Font Awesome | 5.0.9 | local `dist/css/icons/font-awesome/` | icons (§5.15) |
| jsPDF / AutoTable | 2.5.1 / 3.8.2 | local `care/vendor/` | ANC dashboard export only |
| SweetAlert2 | @11 | CDN, on consultation host pages | **not used** by care scripts |

Problems: the Bootstrap **CSS is v4 while the JS is v5** on the same page; consultation hosts load 5.3.3
(and `pcmi/pcmi.php` loads the bundle twice); `reception/` and `billing/` load Bootstrap **5.3.2** CSS, so
`hearts.css` sits on a different reboot outside `care/`; CDN scripts fail at facilities without internet
(`complaints.php:22-24` already removed one CDN for this reason).

### 9.2 Where each visual piece comes from
| Piece | CSS | JS | PHP include |
|---|---|---|---|
| Shell, sidebar, topbar | `hearts.css` 32-118 | — | `care/sections/sidebar.php`, `navbar.php` (sidebar first: it sets `$hz_shell`) |
| Services overlay | 1719-1796 | `care/js/apps-modal.js` (reads `../applications1x.php`) | `navbar.php` |
| Worklist | 1197-1432 | `worklist.js` | `worklist.php` |
| Reports | 1435-1715, 1815-1914 | `reports.js` | `reports.php` |
| Care modal | 438-1195, 1916-2096 | `care-rules.js` → `care-profiles.js` → `care-modal.js` | host pages in `opd/`, `cpn/`, `maternity/`, `pcmi/` |
| Complaints widget | 1916-1973 | inline in the include | `care/sections/complaints.php` |

`hearts.css` is linked by 16 PHP files across the app, with three different cache-busters (`?v=106` ×8,
`?v=107` ×1, `?v=114` ×1) and none on the four `<base href>` pages (`reception/`, `billing/insurance-eligibility.php`,
`settings/`). The `care/sections` shell is included by 10 pages; `reception/`, `billing/` and `settings/`
carry their own copies of the topbar/sidebar markup.

### 9.3 Directory and facility independence
- **No hardcoded install path** (`/medisoft/`, `/hie/`, hostnames) in `care/` code. URLs are built from
  `BASE_URL` (the current script's directory, `link_base_url.php:41-44`) or are relative.
- **Assumes `care/` is one level below the app root:** every `'../app/…'`, `'../APIs/…'`, `'../login.php'`,
  `'../img/logo.png'` and `base_url + '../…'`. Host pages must also be one level deep (their default
  `HZ.api` is `'../care/api/'`, `care-modal.js:13-14`).
- **Directory-name dependencies:** `apps-modal.js:92` tests `location` for `'/pcmi/'`; `complaints.php`
  builds `BASE_URL . '../care/api/…'` with the folder name `care/` spelled out.
- **Facility/data assumptions:** `address WHERE address_id = 1` for the facility name (`reports.php:67`);
  service-id lists `NOT IN (12,16,17)`, `[1,3,9,11,13,15,18]`, `[2]`, `[5]`, default service `7`
  (`worklist.php:44`, `api/hz_clinical.php:253`, `reports.php:32-34`); branding literals "Medisoft" and
  "Medisoft · Dynasoft Ltd." (`navbar.php:10`, `sidebar.php:113`).
- `config/app_paths.php` / `app_href()` (the app's location-independent helper) is **not used** in `care/`.

---

## 10. Inconsistencies: canonical vs. drift

### 10.1 Within `hearts.css`

| Area | Canonical (build on this) | Drift / legacy (do not copy) |
|---|---|---|
| Card | the 5-property recipe (§5.6) | re-declared in 26 rules; no `.hz-card` class |
| Badge | `.hz-badge` + modifiers | `.hz-wl-lab` (10.5px/700, `2px 8px`), `.hz-wl-grp` (9px), `.hz-rp-oc` (11px/700, `1px 7px`), `.hz-f-tag`, `.hz-sg-kind`, `.hz-lab-v` (radius 6px), `.hz-lab-count`, `.modern-badge` (10px), `.hz-wl-stale` |
| Segmented control | the recipe in §5.10 | `.hz-wl-seg` (radius 9, 12px/700) vs `.hz-wl-fg` (radius 10, 12.5px/600) vs `.hz-rp-tabs` (radius 10, 12.5px/600, padding `6px 13px`) vs `.hz-seg` (option tiles) — four implementations of one idea |
| Overlay backdrop | `rgba(16,24,40,.45–.55)` | four different backdrop colours (§5.16) and three box radii (10/12/14) |
| Close button | round, 30–36px | five sizes/shapes (§5.5) |
| Empty/error state | `.hz-rp-state` | `.hz-wl-msg`, `.hz-apps-msg`, `.hz-inv-empty/-load/-err`, `.hz-cmp-empty` |
| Page title | 19px/800 navy | letter-spacing −0.2px (`.hz-wl-h1`) vs −0.3px (`.hz-rp-h1`) |
| Sticky offsets | `var(--hz-topbar-h)` | literal `64px` (1340) and `91px` (1342) |
| Chip | `.hz-chip` (890) | declared twice (topbar variant at 100 differs: muted, gray-bg, no weight) |
| Faint text | `--hz-muted` | nine near-identical greys (§3.2) |
| Focus | visible primary outline / ring | removed on step and section tabs: `outline:none; box-shadow:none` (430); focus-visible defined in only 6 places |
| Disabled | `opacity:.45; cursor:default` | scoped to `.hz-rp` only (1447) |
| Care modal | the last declaration of each rule | `.hz-care-dialog` declared at 454 (1180px, radius 14px) and again at 572 (1720px, radius 12px); `.hz-care-head` at 459 and 541; `.hz-care` padding 24px then 14px — earlier rules are dead weight |
| Dead rules | — | `.hz-rp-tabs { grid-template-columns }` on an inline-flex element (1682); `.ts-*` Tom-Select rules kept "for any page still loading the old widget" (1920) |
| Naming | `.hz-<area>-<part>` | worklist classes (`hz-wl-panel`, `hz-wl-search`, `hz-wl-fg`, `hz-wl-dot`, `hz-wl-date`, `hz-wl-listhead`) are used as global components by reports — the `wl` prefix no longer means "worklist only" |

### 10.2 Cross-file JS duplication
Four separate overlay open/close implementations (`worklist.js:627-632`, `apps-modal.js:145-163`,
`care-modal.js:1701-1737`, `care-modal.js:2259-2285`) with four body classes and 23 hand-written
`[hidden]` overrides in CSS. The HTML-escape helper is copied 5 times, `norm`/`terms` search matching twice,
date-to-ISO 4 times, the "/" shortcut twice (with different behaviour), the age-label formatter twice
(with different output: "45 d" vs "45 days"), the IMCI band calculation twice (different return values),
and internal transfer is implemented three times (worklist dialog, Bootstrap modal with jQuery, PCIME copy
with `alert()`).

### 10.3 The dashboard stylesheets (`anc-dash.css`, `mat-dash.css`)
A **second design system** inside `care/`, not part of the canonical one:
- Generated by a script from an external reference app; the header says to regenerate rather than edit
  (`anc-dash.css:1-3`). The two files are near-identical copies (~1,000 lines each).
- Their own **unprefixed global** `:root` (`--primary`, `--danger`, `--purple`, …): 20 of 22 values equal
  the `--hz-*` tokens, and they **override Bootstrap 4's same-named globals** on any page that loads them.
  `--hz-*` tokens are used only 3 times per file.
- Their own `.btn` (8px 14px, 600), `.badge` (3px 9px, 11px, line-height 1.3), `.panel`/`.stat` cards with
  **no shadow**, a table header at 11px/600 on `#FAFBFC`, six tab families, a modal with
  `rgba(0,0,0,.25)` shadows, 37–40 one-off shadow strings, 20 font sizes down to 8px, and breakpoints
  unrelated to `hearts.css`. Class names collide with Bootstrap (`.btn`, `.badge`, `.modal`).
- `mat-dash.css` and `sections/matdash-body.php` are **included by no page** since commit `99ca9aef3`.

Treat both as legacy. A future dashboard should be built from `hearts.css` components, not from these.

### 10.4 Inline styles
Zero `style=""` attributes in `worklist.php`, `reports.php`, `navbar.php`, `sidebar.php` — the canonical
pages are clean. Inline styles concentrate in the dashboard bodies (14 and 22) and dashboard JS (68 and
112); in canonical JS they are limited to computed geometry (menu position, invoice split widths).

---

## 11. Shared-component opportunities

Recommendations only — nothing has been moved. "Risk" is the blast radius of introducing the shared piece
and migrating existing callers; introducing an *additive* class with no callers is always low risk.

| Component | Current duplication | Proposed shared form | Location | Risk |
|---|---|---|---|---|
| Card | recipe re-declared in 26 `hearts.css` rules; 2 more recipes in the dashboards | `.hz-card` (+ `.hz-card-head`, `.hz-card-foot`, `.hz-card--compact`) | `hearts.css` | Low (additive) |
| Empty/loading/error state | 5 idioms | `.hz-state` = today's `.hz-rp-state` | `hearts.css` | Low |
| Close button | 5 variants | `.hz-x` (+ `.hz-x--on-dark`) | `hearts.css` | Low |
| Badge family | 10 pill classes | `.hz-badge` + `-xs` size + the existing colour modifiers | `hearts.css` | Low–medium (many JS templates) |
| Segmented control | 4 implementations | `.hz-segmented` (= `.hz-rp-tabs` recipe) with `.is-on` and `aria-pressed`/`aria-selected` | `hearts.css` | Medium (JS toggles classes) |
| Search box | already shared via `.hz-wl-search*` | alias as `.hz-search*` (keep old names) | `hearts.css` | Low |
| Overlay | 4 JS implementations, 4 backdrops, 4 body classes | `.hz-overlay` CSS + one `hzOverlay(root, {trigger})` helper implementing §5.16 behaviour (incl. focus trap) | `care/js/hz-overlay.js` (directory-independent: loaded relative to the page) | Medium |
| JS utilities | `esc` ×5, ISO date ×4, `norm`/`terms` ×2, "/" shortcut ×2 | `hz-util.js` | `care/js/` | Low–medium |
| Topbar / sidebar markup | `care/sections` (10 pages) + copies in `reception/`, `billing/`, `settings/` | one parameterised include | `care/sections/` or a new shared `includes/hz-shell/` using `__DIR__` + `app_href()` | **High** (every module) |
| Auth + idle-timeout boilerplate | `$idletime = 900` block in 68 files | one include returning early with `exit` | root `includes/` via `__DIR__` | **High** (do last) |
| Design tokens | `hearts.css :root` + two unprefixed copies in the dashboards | single `:root` in `hearts.css` (see §3.9) | `hearts.css` | Low |

---

## 12. Defects found during the audit

Not design questions, but found while tracing the UI and relevant to anyone touching these files. None were
changed.

**Behaviour**
1. **Escape in the complaints box closes the consultation.** `complaints.php:244` closes its suggestion list
   on Escape without stopping propagation; the document listener at `care-modal.js:2349-2351` then calls
   `hzCloseCare()`, which navigates to the worklist (`care-modal.js:2284`). Unsaved vitals are lost, while
   the modal footer says "Closing this window loses nothing".
2. **Idle-timeout redirect does not stop the page.** `worklist.php:13-15` / `reports.php:13-15` send
   `Location: ../logout.php` with no `exit`. Both pages also print `<!DOCTYPE html>` before
   `session_start()`/`header()` (lines 1-2), relying on output buffering.
3. **Dead links and APIs.** Commit `99ca9aef3` deleted the ANC/maternity dashboard, appointments, reports
   and follow-up pages and `api/anc_dashboard.php`, `api/anc_followup.php`, `api/maternity_register.php`;
   the sidebar (`sidebar.php:33-34,47-49`), `worklist-tabs.php`, `anc-api.js` and `mat-api.js` still use them,
   so the ANC worklist (`worklist.php?service=2`) calls a missing API.
4. `url('../../img/mother.svg')` in both dashboard stylesheets points at a file that does not exist.
5. Outcome save failures are only logged to the console (`host-outcome.js:25-26`).

**Accessibility**
6. `aria-labelledby="hzCareTitle"` on the care dialog references an id that exists nowhere (all 7 host
   pages, e.g. `opd/opd-adult.php:672`); `aria-describedby="hzCmpHint"` likewise (`complaints.php:53`).
7. Focus outline removed on step/section tabs (`hearts.css:430`); no overlay traps focus; only the apps
   overlay restores focus.
8. Filter and quick chips expose state only through a class (no `aria-pressed`); pager has no
   `aria-current`; the worklist row menu has no arrow-key navigation and does not move focus.

**Security/robustness (minor)**
9. `window.HZ_XFER = { code: '<?= $code ?>' … }` writes an unescaped PHP value into JS
   (`opd/opd-adult.php:410`, `cpn/cpn.php:304`, `maternity/maternity.php:288`); several worklist and
   suggestion templates insert values into `innerHTML` without escaping (see `worklist.js:80-82,205-207,289`,
   `care-modal.js:1460,1814,1924,1978,2088`).

**Documentation**
10. *Resolved 10 Oct 2026 — `docs/MEDISOFT_DESIGN_SYSTEM.md` was rewritten from this audit and now cites
    only files and ranges that exist.* The previous version cited files and lines that were out of date:
    - missing files: `care/myaccount.php`, `care/change-password.php`, `care/js/account-modal.js` (its
      "cleanest modal" reference — use `care/js/apps-modal.js:145-178`), and, until now,
      `docs/CARE_DESIGN_SYSTEM.md` and `care/css/care-design-tokens.css`;
    - wrong ranges: tokens are `hearts.css:3-29` (cited 5-31); buttons/badges `120-155` (151-187);
      stepper `221-251` (252-289); search `1250-1272` (1305-1331); worklist table `1336-1405`
      (1387-1480); print `1688-1715` (1748-1780); `worklist.php:447-480` does not exist (the file has 174
      lines; pagination is built in `worklist.js:236-269`); `hearts.css:1865-1936` is the HMIS form, not an
      account modal — `.hz-acctmodal*`, `.hz-acct-msg` and `.hz-anc-views` exist nowhere.

---

## 13. Do / Don't

**Do**
- Use the `--hz-*` tokens for every colour, the card recipe for every container, `.hz-btn` for every
  button, `.hz-badge` for every status pill, `.hz-rp-state` for every empty/loading/error state.
- Write `var(--hz-surface)` and `var(--hz-topbar-h)` rather than `#fff` and `64px`.
- Keep type on the §4.3 roles: 19/800 page title, 13px body, 11px/700 uppercase labels, tabular figures.
- Put the primary action top-right of the page header and last in a table row.
- Signal status with colour **and** shape/text (bar, dot, letter, arrow) so it survives print and
  colour-blindness.
- Implement overlays with the apps-modal behaviour (§5.16), including focus restore and the modifier-key
  guard; add a focus trap.
- Give every focusable control a visible `:focus-visible` style (2px primary outline or the 3px ring).
- Build URLs from `base_url`/`BASE_URL` or `app_href()`; never from a folder name.
- Add a print stylesheet to any report.

**Don't**
- Don't introduce a new blue, grey or shadow colour; don't add a 6th backdrop or close button.
- Don't create another card, badge, tab or segmented style — extend the existing one.
- Don't copy the legacy override layer (`#v-pills-tab`, `#nav-tabContent`, `.questions table`,
  `!important` chains) into new code.
- Don't build on `anc-dash.css` / `mat-dash.css` classes (`.btn`, `.badge`, `.panel`, `.stat`).
- Don't remove focus outlines; don't use `alert()`/`confirm()`.
- Don't write inline `style=""` for anything a class or token covers.
- Don't use zebra striping; group with band rows instead.
- Don't hardcode `/medisoft/`, a facility name, `address_id = 1` or a service id in new UI code.

---

## 14. Reference files

| Purpose | File |
|---|---|
| Tokens (source of truth) | `care/css/hearts.css:3-29` |
| Token reference copy + proposed tokens | `care/css/care-design-tokens.css` |
| Shell markup | `care/worklist.php:65-70`, `care/sections/sidebar.php`, `care/sections/navbar.php` |
| Shell CSS | `care/css/hearts.css:32-118`, responsive `413-417` |
| Buttons / badges | `care/css/hearts.css:120-155` |
| List page (strongest overall) | `care/worklist.php`, `care/js/worklist.js`, `care/css/hearts.css:1197-1432` |
| Report page + print | `care/reports.php`, `care/js/reports.js`, `care/css/hearts.css:1435-1715` |
| Search box | `care/css/hearts.css:1250-1272` |
| Tables | queue `1336-1405`; report `1572-1620`; form facsimile `1853-1899` |
| Pagination | `care/css/hearts.css:1417-1432`, `care/js/worklist.js:236-269` |
| Segmented control | `care/css/hearts.css:1451-1460` (`.hz-rp-tabs`) |
| KPI strip | `care/css/hearts.css:1478-1525` |
| Empty/loading/error | `care/css/hearts.css:1562-1569` |
| Dialog (small) | `care/worklist.php:116-162`, `care/css/hearts.css:1294-1320` |
| Overlay behaviour (best) | `care/js/apps-modal.js:145-178`; CSS `care/css/hearts.css:1719-1796` |
| Row menu | `care/css/hearts.css:1282-1292`, `care/js/worklist.js:547-615` |
| Combobox (most accessible widget) | `care/sections/complaints.php`, CSS `care/css/hearts.css:1916-1973` |
| Detail / multi-step pattern | `care/js/care-modal.js`, CSS `care/css/hearts.css:438-599` |

---

## 15. Implementation roadmap

Each step is independently shippable and leaves pages working. Earlier steps make later ones cheaper.

1. **Correct the documentation.** *Done:* `docs/MEDISOFT_DESIGN_SYSTEM.md` was rewritten from this audit
   (§12.10). Keep the two documents in step whenever either changes.
2. **Settle the tokens (no visual change).** Add the proposed non-colour-changing tokens from
   `care-design-tokens.css` to `hearts.css :root` (`--hz-success-text`, `--hz-warning-text`, `--hz-faint`,
   `--hz-divider`, `--hz-row-hover`, `--hz-backdrop`, …) with the values already in use; replace literals
   such as `64px` → `var(--hz-topbar-h)` where the value is identical.
3. **Add the shared primitives, additively.** `.hz-card`, `.hz-state`, `.hz-x`, `.hz-segmented`, global
   `.hz-btn:disabled` and `.hz-btn:focus-visible`, `.hz-search` aliases — new classes alongside the old,
   with no existing markup changed. Restore a visible focus style on the step/section tabs (§12.7).
4. **One overlay helper.** Introduce `hzOverlay()` with the §5.16 behaviour plus a focus trap; migrate
   the apps overlay first (it already behaves correctly), then the worklist dialogs, then the reference
   viewer. Leave the care modal until its Escape behaviour (§12.1) has an agreed fix.
5. **Stabilise dependencies.** Align Bootstrap (CSS and JS on the same major version), vendor Bootstrap JS
   and jQuery locally for offline facilities, drop unused SweetAlert/jQuery loads from pages that do not
   use them, and use one `hearts.css` cache-buster everywhere.
6. **Apply to modules, simplest first.** `settings/` and `reception/` already follow the system; next
   `billing/`, then legacy pages page-by-page using the priority order in `MEDISOFT_DESIGN_SYSTEM.md §7`
   (shell → topbar → sidebar → page header → type → colour → spacing → forms → tables → buttons → cards →
   status → responsive).
7. **Design the sub-992px navigation** (a topbar menu button opening the sidebar as an overlay, built with
   `hzOverlay()`), since the system currently has none.
8. **Retire the dashboard system.** Rebuild the ANC dashboard on `hearts.css` components when it is next
   changed, and remove `mat-dash.css`/`matdash-body.php`, which nothing loads.
9. **Shared shell and auth include — last.** Replace the copied topbar/sidebar markup and the 68 inline
   idle-timeout blocks with directory-independent includes (`__DIR__`, `app_href()`), adding the missing
   `exit` (§12.2). Highest blast radius; do it after everything above is stable.
