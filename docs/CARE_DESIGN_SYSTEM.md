# Care Design System

**Status:** reverse-engineered reference specification. `care/` is the source of truth — this document describes what it already does; it does not propose a redesign.

**Scope of this audit:** every file under `care/` — `css/hearts.css`, `js/*.js`, `sections/*.php`, top-level pages (`worklist.php`, `reports.php`, `myaccount.php`, `change-password.php`), `api/*.php`, `tools/validate_suggestions.php`. Line numbers below refer to the current on-disk files (`hearts.css` is 2,214 lines / 166KB as of this audit).

---

## 1. Executive summary

`care` is a themed layer on top of **Bootstrap 5.3 + Font Awesome + jQuery**, not a from-scratch design system. What makes it visually recognizable:

- A single `:root` custom-property palette (`--hz-*`) — navy sidebar, blue primary, a restrained semantic set (success/warning/danger/info) — applied consistently via CSS variables rather than repeated hex values.
- A dense, data-forward, compact aesthetic: 12–14px body text, tight table rows, sticky headers, pill-shaped badges/search — built for a clinician scanning a queue quickly, not a marketing-style spacious layout.
- A consistent `hz-` class-naming convention, sub-scoped per feature (`hz-wl-*` worklist, `hz-rp-*` reports, `hz-vt-*` vitals, `hz-rx-*` prescriptions, etc.) — BEM-like but without a shared base component layer underneath the feature prefixes.
- Two components that are genuinely best-in-class and worth propagating as-is: the **pill search input** (`.hz-wl-search`, keyboard-hint badge, fades on focus) and the **reports page** (tab switcher + filter bar + KPI strip + print stylesheet) — the most mature single page in the module.

What it is *not*: a component library. The same visual "card," "badge," and "modal" concepts have been independently reinvented 3–6 times each under different class names because there is no shared base class to inherit from — see §8.

---

## 2. Architecture

### 2.1 Technology stack
- **Bootstrap 5.3.0** — CSS from local vendor path (`../bootstrap/css/bootstrap.min.css`), JS bundle from **jsDelivr CDN**.
- **jQuery 3.6.0** — from **code.jquery.com CDN**.
- **Font Awesome** (`fontawesome-all.min.css`) — local vendor path.
- **hearts.css** — local, cache-busted with a manually-incremented `?v=NNN` query string.
- No build step, bundler, or preprocessor. Hand-authored CSS/JS served directly.
- ⚠️ **Tension worth resolving**: `complaints.php` explicitly documents dropping a CDN dependency (Tom-Select) because some facilities have no internet — yet Bootstrap's JS bundle and jQuery are still CDN-loaded in every page's `<head>` (`worklist.php:99-104`, `reports.php:79-84`, `myaccount.php:145-150`, `change-password.php:53-58`). This should be vendored locally before the pattern is copied elsewhere.

### 2.2 Page shell — not a shared layout
There is **no single layout/header/footer include**. Every top-level page duplicates:
- An identical `<head>` block (same 6 tags, only `<title>` and cache-buster differ).
- Identical auth boilerplate: `session_start()`, `$_SESSION['valid_user']` check + redirect, a hand-rolled 900s idle-timeout check — copy-pasted 4 times.
- The same wrapper markup:
  ```php
  <body class="hz-body">
    <div class="hz-app">
      <?php require_once __DIR__ . '/sections/sidebar.php'; ?>
      <div class="hz-main">
        <?php require_once __DIR__ . '/sections/navbar.php'; ?>
        <div class="hz-content"> ... page body ... </div>
      </div>
    </div>
  </body>
  ```
Two genuine shared includes exist: `sections/sidebar.php` and `sections/navbar.php`. Both read **loose PHP globals** the parent page must set beforehand (`$service`, `$hz_adult`, `$hz_wl['title']`, `$hz_module`, …) rather than being called with explicit parameters. `myaccount.php`/`change-password.php` support an `$hz_embed` flag that skips the shell entirely for iframe embedding (used by the account modal).

```
Application (per-page, duplicated)
├── auth/timeout boilerplate (copy-pasted)
├── <head> (copy-pasted)
├── .hz-app
│   ├── sections/sidebar.php  (shared include, reads globals)
│   └── .hz-main
│       ├── sections/navbar.php  (shared include; also hosts the Apps-picker and Account overlay panels)
│       └── .hz-content
│           └── page body
```

### 2.3 The "clinical visit" mega-modal is not a modal component
`care/js/care-modal.js` (~2,700 lines) does not render a modal from markup owned by `care/`. It takes the Bootstrap-tab clinical form **already server-rendered by the actual clinical page** (`pcmi.php`, `opd/opd-adult.php`, `cpn/cpn.php`, `maternity-hearts.php` — outside `care/`) and relocates existing DOM nodes into a stepper shell (`#hzCareStepper`). It is profile-switched (`imci` / `adult` / `anc` / `maternity`) via a config object, with clinical thresholds mirrored server-side in `api/hz_clinical.php`. This matters for the design system: **`care/` supplies the chrome and interaction layer for a form it does not own the markup of.**

### 2.4 Directory independence — verified clean
No hardcoded absolute paths (`/medisoft/...`) were found in any of the 9 PHP files or 3 JS files read. All paths route through:
- PHP: `BASE_URL` (computed dynamically in `link_base_url.php`) or `__DIR__`-relative includes.
- JS: a page-templated `base_url` constant, or `HZ.api`/`HZ.worklist` relative defaults (`'../care/api/'`), or (account-modal.js) the server-rendered trigger element's own `href`.

Two exceptions to flag:
- `reports.php:65-72` hardcodes `address_id = 1` to look up "the" facility name — a single-tenant assumption in an otherwise per-facility-DB architecture.
- Several `*.bak` files (`navbar.php.2026-09-25.bak`, `save_myaccount.php.2026-09-25.bak`, `hearts.css.2026-09-23.bak`, etc.) sit live inside served directories — not a design-system issue, but repo hygiene worth cleaning up before this structure is used as a template elsewhere.

---

## 3. Design tokens

All from `care/css/hearts.css:5-31` (`:root`), the **only** tokenized values in the file — spacing and breakpoints are not tokenized (see §3.3–3.4).

### 3.1 Colors

| Token | Value | Used for |
|---|---|---|
| `--hz-primary` | `#2C7BE5` | primary actions, links, focus rings |
| `--hz-primary-dark` | `#1B5DB8` | hover/active state of primary |
| `--hz-primary-light` | `#E1ECF9` | tinted backgrounds, chip/badge fill |
| `--hz-navy` | `#1B3B6F` | sidebar, headers, brand chrome |
| `--hz-navy-dark` | `#122C56` | brand band, darker chrome |
| `--hz-accent` | `#F39200` | priority flag, IMCI yellow-band emphasis |
| `--hz-bg` | `#F5F7FA` | page background |
| `--hz-surface` | `#FFFFFF` | card/panel surfaces |
| `--hz-gray-bg` | `#F1F3F6` | neutral fill (muted badges, table bands) |
| `--hz-border` | `#E4E7EC` | default hairline border |
| `--hz-text` | `#1F2A37` | body text |
| `--hz-muted` | `#6B7280` | secondary/meta text |
| `--hz-success` / `--hz-success-bg` | `#28A745` / `#E6F5EB` | positive status |
| `--hz-danger` / `--hz-danger-bg` | `#E63946` / `#FDECEC` | error/emergency status |
| `--hz-warning` / `--hz-warning-bg` | `#D97706` / `#FEF3E2` | warning/priority status |
| `--hz-info` / `--hz-info-bg` | `#2C7BE5` / `#E1ECF9` | **identical to primary** — see below |
| `--hz-purple` | `#8B5CF6` | added later for a clinical-trends data series (glucose) — a chart-series color, not a status color |

**Inconsistency:** `--hz-info` and `--hz-info-bg` are byte-identical to `--hz-primary`/`--hz-primary-light`. Either intentional (info ≡ primary blue) or a token that should be retired — worth a one-line decision, not a redesign.

**De facto but untokenized colors** (recur often enough to be real tokens, just not declared as one):
- Muted-gray family: `#98a1ae`, `#a8b0bd`, `#98a1b0`, `#9aa3b0`, `#aeb5c0` — five near-identical grays used interchangeably where `--hz-muted` (`#6B7280`) was presumably the intent, but a lighter tint was wanted and re-invented each time instead of adding `--hz-muted-2`.
- Dark-warning-text family: `#7c3d00`, `#92400e`, `#9a5b12`, `#b45309` — four hand-picked "darker amber for text on a light warning background" shades, solving the same contrast problem as `--hz-warning` (`#D97706`) four separate times.
- Dark-success-text: `#1e7d38` — one recurring darker green for badge/text-on-light-bg, distinct from `--hz-success` (`#28A745`).
- Light-blue border family: `#dbe7f5`, `#cfd8e6`, `#c9dcf5` — near-duplicates of `--hz-primary-light`, likely should just be that token.

### 3.2 Typography
- **Font stack**: `"Segoe UI", system-ui, -apple-system, "Inter", Roboto, sans-serif !important` — applied once at `html, body.hz-body` (hearts.css:39-41). Single sanctioned stack, `!important` used defensively against legacy inherited fonts. Monospace (`ui-monospace, Consolas, monospace`) used sparingly for tabular/code fragments.
- **Base**: 14px / line-height 1.45 on `body`.
- **No canonical H1–H6 scale.** Headings just inherit color + `font-weight: 600`. Every "page title" is a component class instead of a semantic heading size: `.hz-rp-h1` (19px/800), `.hz-acctmodal-head h2` (17px/700), `.hz-topbar .hz-title` (14px). If a shared type scale is wanted system-wide, it needs to be defined — it doesn't exist yet even inside `care`.
- **Font sizes are fragmented**, spanning 9px–15px in ~0.5–1px increments (66 uses of 13px, 56 of 12px, 52 of 11px, 48 of 12.5px… down to single uses of 9px/9.5px/30px). This is legacy accumulation, not a designed scale.
- **A real, undocumented inconsistency**: an "accessibility bump" pass (marked inline, e.g. `/* accessibility: bumped from 13px */`, hearts.css:1395,1397,1408…) recently raised the **worklist table's** (`.hz-wl-*`) type sizes by ~2–3px (11.5px→14/15px, 9.5px→12px) but this was **not propagated** to the structurally-identical **reports table** (`.hz-rp-t`), which still sits at the old 9.5–13px range. Two data tables in the same app now read at visibly different scales.
- **Font weights**: 400 (rare), 500, 600, **700 (dominant — headings, strong emphasis)**, 800 (numbers/KPIs/stat emphasis), 900 (2 uses only).

### 3.3 Spacing (de facto, not tokenized)
No `--hz-space-*` variables exist. Sampling actual padding/margin values across components, the real recurring scale is:
`4, 5, 6, 7, 8, 9, 10, 12, 14, 16, 18, 20, 24px` — card padding gravitates to **12–16px vertical / 14–20px horizontal**. This is close to an 4px-step scale but was never formalized; treat 8/12/14/16/18/20 as the working scale for anything new.

### 3.4 Radius, shadow, layout dimensions

| Token/value | Use |
|---|---|
| `--hz-radius: 10px` | cards, panels, surfaces, inputs |
| `8px` (untokenized, 42 uses) | buttons, small controls |
| `999px` (untokenized, 40 uses) | pills — badges, chips, search box |
| `50%` | avatars, circular close buttons, status dots |
| `6/7/9/11/12/14px` | one-off legacy values, not part of the intentional scale |
| `--hz-shadow: 0 1px 2px rgba(16,24,40,.06), 0 1px 3px rgba(16,24,40,.08)` | default card elevation — clean, well-reused (26 uses) |
| `--hz-shadow-lg: 0 10px 30px rgba(16,24,40,.12)` | modals, dropdowns, elevated overlays (10 uses) |
| `--hz-sidebar-w: 220px` | sidebar width |
| `--hz-topbar-h: 64px` | topbar height, and the sticky-header `top` offset for tables |

Transition durations are consistently short (`.12s`–`.25s`, mostly `.12s`/`.14s`) across hover/focus states — a real, if implicit, motion convention.

### 3.5 Breakpoints — not a designed scale
One real **global** breakpoint: `992px` collapses the sidebar (`display:none`) and reduces content padding — but **nothing replaces the sidebar** (no hamburger menu, no bottom nav). This is a genuine mobile/tablet gap, not just an inconsistency.

Beyond that, **12 distinct one-off `max-width` values** exist purely to hide table columns or reflow a specific filter bar: `640, 760, 900, 1000, 1050, 1100, 1180, 1200, 1250, 1300, 1400px`. Each component picked its own pixel value reactively rather than snapping to a shared scale. `@media print` is the one exception — genuinely well-designed (see §6).

---

## 4. Components

### 4.1 Shell / layout
`.hz-app` (flex row, `min-height:100vh`) → `.hz-sidebar` (fixed 220px, sticky, full-height, navy) + `.hz-main` (flex column) → `.hz-topbar` (64px, sticky) + `.hz-content`. Assembled per-page (§2.2), not templated.

### 4.2 Sidebar (`sections/sidebar.php`)
`.hz-brand` (64px band, navy-dark, logo) → `.hz-menu-label` (10px uppercase section headers) → `<ul class="hz-nav"><li><a>` (13.5px, inline `<svg viewBox="0 0 20 20">` icon, `.active` = translucent white fill + bold). Active state computed via plain PHP string comparison against `$hz_page`. **No collapse behavior below 992px — the sidebar simply disappears.**

### 4.3 Topbar (`sections/navbar.php`)
`.hz-title` (muted + bold inline), `.hz-chip` (bordered pill, static info), `.hz-spacer`, icon-only `.hz-icon-btn` (Font Awesome), `.hz-user` → `.hz-avatar` (initials) + name/role, `.hz-btn.hz-btn-primary.hz-btn-sm` logout link. Also **hosts two overlay panels inline** (`.hz-apps` services picker, `.hz-acctmodal` account popup) — architecturally these are modals but live physically inside the navbar include.

### 4.4 Buttons
Canonical: `.hz-btn` (base: inline-flex, 1px border, 8px radius, 13px/500, 7px 12px padding) + `.hz-btn-primary/-success/-warning/-danger/-ghost` + `.hz-btn-sm`.
- **Inconsistency**: icons inside buttons mix Font Awesome (`<i class="fas ...">`) and inline `<svg>` for the same "action button" role, depending on which era wrote the page.
- Raw Bootstrap `.btn`/`.btn-primary`/`.btn-secondary` still appears inside genuine Bootstrap modals (referral, notes), themed via `.hz-app .modal .btn-primary` overrides rather than swapped to `.hz-btn` — two parallel button systems depending on context.
- **At least 3 differently-named close ("×") button classes** for the identical role: `.hz-apps-x`, `.hz-acctmodal-x`, `.hz-wl-dlg-x`. No canonical `.hz-modal-close`.

### 4.5 Badges / status pills / chips
Canonical: `.hz-badge` (999px, 11.5px/600, filled) + `-info/-success/-danger/-warning/-muted/-light`. `.hz-chip` is a related but visually distinct molecule (outlined, clickable filter/tag).

**At least 6 independent "colored status pill" families exist**, none inheriting from `.hz-badge`:
1. `.hz-wl-flag.is-emergency/-priority` (worklist severity)
2. `.hz-wl-lab.is-pending/-ready/-back` (lab status)
3. `.hz-wl-grp.is-white/-red/-yellow` (IMCI triage band)
4. `.hz-anc-status.*` / `.hz-anc-risk.*` (ANC-specific — defined in a **page-local `<style>` block** in `worklist-anc.php`, invisible to `hearts.css` entirely)
5. `.hz-rp-oc.is-R/-D/-H/-A` (report outcome codes)
6. `.hz-wl-dot` (a literal colored circle used as a severity indicator — a different shape convention again)

Bootstrap's bare `.badge`/`.badge.bg-white`/`.badge.bg-secondary` also appears directly (triage strip, `complaints.php:135` — `class="badge hz-cmp-t"`), re-themed with `!important` overrides rather than converted to `.hz-badge-*`.

### 4.6 Cards / panels
**The single clearest consolidation opportunity in the whole audit.** The identical five-property recipe is declared independently 10+ times under different class names:
```css
background: #fff; border: 1px solid var(--hz-border);
border-radius: var(--hz-radius); box-shadow: var(--hz-shadow); padding: 16px 18px;
```
(`.hz-cmp-card`, `.hz-lab-card`, `.hz-triage`, `.hz-diag-col`, `.hz-vitals-side`, `.hz-outcome`, `.hz-rp-kpi`/`.hz-rp-grp` at a smaller 9px-radius variant, …) — **there is no `.hz-card` base class to compose from.**

Three unrelated head/body/foot "card" shapes exist for the same molecule: `.hz-acct-card` (My Account), `.hz-anc-card` (ANC worklist, page-local styles), `.hz-wl-panel.hz-rp-block` (Reports) — none share a base class or a head/body/foot naming convention.

### 4.7 Tables
Three genuinely different table systems, not one component with variants:

- **Worklist table** (`.hz-wl-t`/`.hz-wl-r`): sticky header pinned under the topbar (`top: 64px`), synthetic "band" divider rows instead of `:nth-child` zebra striping, severity shown as an `inset box-shadow` on the row's first cell (not a background tint), action column always last (`.hz-wl-go` → `.hz-btn`), custom numbered pagination (`.hz-wl-pg`/`.hz-wl-pages`), empty/error state is a swapped-in message div (`.hz-wl-msg`), not an empty `<tr>`.
- **Reports table** (`.hz-rp-t`): conceptually the same "data table" but an independently maintained implementation — different type scale (still 12.5–13px, see §3.2), numeric-column right-alignment (`.hz-rp-t-num`), totals-row styling (`.is-total`), tinted under-5 columns (`.hz-rp-u5`), 3-line text clamping for long free text (`.hz-rp-clamp`).
- **HMIS "form facsimile" table** (`.hz-f-t`/`.hz-hmis-t`): a third system replicating a government paper form's grid (rowspan/colspan, diagonal-hatched N/A cells, shaded "under 5" header) — genuinely a *form*, not a data table, despite being a `<table>` too.

No shared pagination component: `worklist-anc.php` reimplements `.hz-wl-pg`-equivalent logic independently rather than reusing it.

### 4.8 Forms
- Two label/field wrapper conventions for the same job: `.hz-acct-f` (label-above-input, My Account) and `.hz-wl-f` (`<label><span>Text</span><select></label>`, worklist dialogs) — no canonical `.hz-field`.
- Inputs/selects/textareas are **plain Bootstrap `.form-control`** everywhere — unlike buttons and badges, forms were never given an `hz-input` treatment; only light global overrides exist (`.hz-app .modal-body .form-control { border-radius: 8px; }`).
- No visual required-field marker — only the invisible HTML5 `required` attribute.
- No inline per-field validation message component. Validation surfaces only as a page-level banner (`.hz-acct-msg.is-ok/.is-err`) after a full server round-trip. Client-side JS validation (in `care-modal.js`) uses a *different* ad hoc text+class idiom per feature (`.hz-vt-alert`, `.hz-rx-guard`, `.hz-note-msg`) — no shared component there either.
- Help text and section sub-heading share one class (`.hz-acct-sub`) — two semantic roles, one class.
- A genuinely good accessible combobox pattern exists in `complaints.php` (`role="combobox"`, `aria-expanded`, `aria-controls`) — but it's bespoke to that page. The same "search → suggestion list → pick" shape is reimplemented **7 more times** inside `care-modal.js` (consult, lab exam, lab rapid, diagnosis ×2, medicine, consumable, acts, hospitalisation), none carrying the same ARIA attributes.

### 4.9 Modals / overlays
Three parallel "modal chrome" conventions for the identical head/close/body/footer anatomy, none sharing a base class: `.hz-apps-*` (services picker), `.hz-acctmodal-*` (account popup), `.hz-wl-dlg-*` (worklist transfer/complete dialogs) — plus genuine Bootstrap `.modal`/`.modal-content` for legacy dialogs (referral, notes, vitals-history), themed via override rather than converted.

**JS mechanism** is consistently good for the three `hz-*` panels — a real, reusable canonical pattern even though it's never been factored into a shared function:
- `modal.hidden = true/false` + `document.body.classList.add/remove('hz-<name>-open')`
- focus saved on open / restored on close (falls back to the trigger button if `document.activeElement` was `body`)
- Escape key + backdrop click both delegated and closing
- ctrl/cmd/shift/alt-click and non-primary-button clicks are excluded from `preventDefault()` (so ctrl-click-for-new-tab still works)

This exact ~20-line shape is written independently three times (`care-modal.js`'s `hzOpenCare`/`hzCloseCare`, `apps-modal.js`, `account-modal.js`) instead of being one shared helper — low-risk to consolidate since the behavior is already identical.

Bootstrap's own modal API and jQuery `.on('shown.bs.modal', …)` events are used in parallel inside `care-modal.js` for pre-existing nested dialogs — a second, coexisting modal engine in the same file.

One reference-document viewer (`api/ref_open.php`) renders a fully separate inline-styled HTML error fragment with hardcoded hex colors, entirely outside the `--hz-*` token system.

### 4.10 Search input — canonical, best-in-class
`.hz-wl-searchwrap`/`.hz-wl-search`: pill-shaped (999px radius), left icon, a keyboard-shortcut hint badge (`/`) that fades on focus, a clear button. Reused as-is at a smaller size by `reports.php` (`.hz-rp-find`). **This is the single most consistently reused and polished component in the module — use it as the reference for any new search box.**

### 4.11 Tabs / stepper / switcher
Three independent implementations of the same "mutually exclusive view switch" concept: the clinical-visit stepper (Bootstrap `#v-pills-tab` re-skinned with numbered circle badges, `.hz-step`), `.hz-rp-tabs` (segmented-control pill switcher for report type), `.hz-anc-views` (page-local styles, ANC worklist view switch).

### 4.12 KPI / stat strip (reports-specific)
`.hz-rp-kpi` / `.hz-rp-kpi.is-hero` (navy, larger, headline number) / `.hz-rp-grp` (grouped multi-stat card) / `.hz-rp-st` (inline stat + colored `.hz-wl-dot`). A well-designed, internally consistent mini-system — fine to keep page-specific since no other page currently needs a stat strip.

### 4.13 Empty / idle / error / busy states
`.hz-rp-state` (+ `.is-idle`/`.is-err`/`.is-busy`): icon + bold message + muted sub-text, centered. Clean and reusable, but only used in `reports.php`. Worklist's empty state (`.hz-wl-msg`) and `care-modal.js`'s per-feature error text (vitals, suggestions, invoice) each solve the same problem with their own simpler, non-shared markup.

### 4.14 Print
`reports.php`'s print stylesheet (`@media print`, A4 landscape, hides interactive chrome, dedicated print header, unclamps truncated text, tightens table padding) is the single most mature "alternate output mode" in the app. No other page defines print styles.

### 4.15 Icons
Three coexisting mechanisms, no documented rule for which to use:
- **Font Awesome** (`fas`/`far`, local vendor CSS) — most buttons/status glyphs.
- **Hand-authored inline `<svg viewBox="0 0 20 20">`** (stroke-based, outline style) — sidebar nav, search icon, sort toggles, report tab icons.
- No SVG-sprite/symbol reuse — identical path data is copy-pasted verbatim in up to 4 places (e.g. the search icon appears literally 4 times across `worklist.php`, `worklist-anc.php`, `reports.php` ×2).

---

## 5. JavaScript interaction patterns

### 5.1 Canonical / consistent (worth reusing as-is)
- Custom overlay idiom described in §4.9 (`hidden` + body-class + focus-restore + Esc/backdrop-close). `apps-modal.js` and `account-modal.js` are the **cleanest reference implementations** — smaller and easier to copy from than `care-modal.js`'s larger, messier version of the same idiom.
- HTML-escape-before-`innerHTML` discipline — every file defines its own escape function (`hzEsc` in `care-modal.js`, `esc` in `apps-modal.js`) but is scrupulous about routing all interpolated text through it. Good security practice, just not shared as one function.
- Relative, server-templated base paths everywhere (no hardcoded facility paths in JS, confirmed by grep).
- `apps-modal.js`'s "keep the last-good UI visible on a transient fetch error rather than blanking it" (`fail()`, apps-modal.js:107-118) — a genuinely more careful error-UI instinct than most of `care-modal.js`, worth generalizing.
- `apps-modal.js`'s icon-scraping approach: copies only raw SVG `path d` attributes, never clones the `<svg>` node, specifically to avoid carrying over embedded event handlers from scraped HTML — real XSS-hardening. Not replicated in `care-modal.js`'s own SVG handling (lower risk there since those strings are static, but shows uneven security awareness across files).
- `hzGuardOrderForm` (care-modal.js) — a genuinely well-factored, shared submit-validation wrapper reused across multiple order forms. Proof the team *can* factor these things when they choose to.

### 5.2 Inconsistent / one-off (candidates for consolidation)
- **4+ independent loading/error-state idioms**: text+class swap (`setState`, vitals), a string state machine (`hzSgState`, suggestions), direct `innerHTML` replacement (apps-modal.js), a dedicated `showMsg`/`hideMsg` pair (account-modal.js). None reuse a shared spinner/toast component.
- Escape helper (`hzEsc`/`esc`) duplicated rather than shared between files.
- Modal open/close boilerplate duplicated near-verbatim 3 times instead of factored into one helper (§4.9).
- Two endpoint-base conventions coexist **inside the same file** (`care-modal.js`): `base_url + '../app/api/...'` vs `HZ.api` (`'../care/api/'`).
- **7 near-identical "pick from search → show pick-card → wrap legacy `insertValueX()` → auto-submit" blocks** in `care-modal.js` (consult, lab exam, lab rapid, diagnosis ×2, medicine, consumable, acts, hospitalisation) — differ only in field names/ids, never factored into one helper (unlike `hzGuardOrderForm`, proving this is a choice, not a limitation).
- `hzPrettySuggestions()` is a genuinely shared helper reused in 2 places, but reimplemented ad hoc (via near-identical `fix()` closures) in 3 other places instead of being called.
- Two independent, slightly-different money-parsing `num()` functions inside the same file (`hzTreatmentStep` and `hzOverviewStep`).

### 5.3 AJAX endpoints in use (reference)
| Endpoint | Method | Purpose |
|---|---|---|
| `app/api/opd/save_input_vitals.php` | POST | persist vitals |
| `app/api/opd/get_input_vitals.php` | GET | load today's vitals |
| `app/api/get_consumable.php` | GET | envelope-stock lookup |
| `app/api/make_receipt.php` | GET | invoice render data |
| `app/api/insert_receipt.php` | POST | issue/settle receipt |
| `care/api/lab_suggest.php` | GET | protocol-based diagnosis suggestions |
| `care/api/ref_open.php?doc=...` | GET | reference document proxy |
| `care/api/growth.php` (+ `?history=1`) | GET | vitals/growth history, trend charts |
| `app/views/complete_token.php` | POST | close/complete encounter |
| `../applications1x.php` | GET (HTML, scraped) | clinical-services tile grid |
| `myaccount.php?embed=1` | iframe src | account popup content |

Response shape is generally `{status, message, data:[...]}` (or a feature-specific variant for `lab_suggest.php`). Errors are inferred from `status !== 'success'` or a `.catch()`, not a structured error schema.

---

## 6. Page patterns

| Pattern | Reference file | Structure |
|---|---|---|
| **List/queue** | `worklist.php` | topbar → search + day-picker filter chips → banded, sticky-header table with per-row action button → custom numbered pagination → empty/error message swap |
| **Report/dashboard** | `reports.php` (most mature page) | tab switcher (report type) → filter bar (date range, quick presets, removable chips) → KPI strip → scrollable data table or HMIS grid → collapsible definitions (`<details>`) → dedicated print mode |
| **Form / detail-edit** | `myaccount.php`, `change-password.php` | single card (head + sub) → 2-column field grid (disabled inputs for read-only data) → single footer submit button → page-level success/error banner; supports an iframe-embedded chrome-less mode (`$hz_embed`) |
| **Clinical visit ("mega modal")** | driven by `care-modal.js` over markup from `pcmi.php`/`opd-adult.php`/`cpn.php` | numbered-circle stepper tabs, each a self-contained step (vitals, complaints, IMCI, consult, labs, diagnosis, meds, consumables, acts, hospitalisation, notes, invoice, overview) |

---

## 7. Responsive behavior

- **One real global breakpoint**: `992px` — sidebar hides completely, content padding drops to 14px. **Nothing replaces the sidebar** (no hamburger, no bottom nav) — a genuine tablet/mobile gap if `care` pages need to be used on smaller screens.
- Every other breakpoint is component-local and ad hoc: 12 distinct `max-width` values (640/760/900/1000/1050/1100/1180/1200/1250/1300/1400px), mostly to hide specific table columns or reflow a filter bar. Functional, but not derived from a shared scale.
- Print (`reports.php`) is the one properly-designed "alternate layout mode" — see §4.14.

---

## 8. Canonical vs. legacy — summary table

| Area | Canonical (keep, reuse) | Legacy / inconsistent (don't propagate as-is) |
|---|---|---|
| Buttons | `.hz-btn` + modifiers | Raw Bootstrap `.btn-*` inside untouched Bootstrap modals; FA vs inline-SVG icon choice inside buttons is arbitrary |
| Badges | `.hz-badge-*` | 6 parallel status-pill families; raw Bootstrap `.badge` re-themed with `!important` |
| Cards | the 5-property recipe (bg/border/radius/shadow/padding) | no shared `.hz-card` class exists — recipe is copy-pasted; 3 unrelated head/body/foot shapes |
| Tables | `.hz-wl-t` sticky-header + banded-row pattern | `.hz-rp-t` duplicates the concept at a different type scale; 2 independent pagination implementations |
| Search | `.hz-wl-search` | — (no inconsistency found; genuinely canonical) |
| Modals (visual) | none — pick the cleanest of 3 | `.hz-apps-*` / `.hz-acctmodal-*` / `.hz-wl-dlg-*`, plus raw Bootstrap modals |
| Modals (JS behavior) | the hidden+body-class+focus-restore idiom (apps-modal.js is the cleanest example) | duplicated 3× instead of factored; Bootstrap modal API used in parallel in `care-modal.js` |
| Forms | plain Bootstrap `.form-control` | 2 competing label/field wrapper conventions; no validation-message component; help-text/subheading conflated |
| Icons | inline SVG for nav/sort/search | FA and inline-SVG mixed with no rule; identical SVG path data copy-pasted up to 4×|
| Type scale | the `--hz-*` color tokens' discipline | no H1–H6 scale at all; worklist table's accessibility-driven size bump not propagated to reports table |
| Breakpoints | `992px` sidebar collapse | 12 other one-off breakpoints; no mobile replacement for the sidebar |

---

## 9. Recommended shared components

| Component | Current duplication | Recommended shared location | Risk |
|---|---|---|---|
| Card/panel base | 10+ independent declarations of the same recipe | new `.hz-card` base class in `hearts.css`; existing classes compose it | **Low** — pure additive CSS |
| Status pill/badge | 6+ independent families | consolidate onto `.hz-badge-*` + a documented modifier list | Medium — visual behavior changes if literally merged; safer to start as a "prefer this for new work" rule |
| Modal chrome (markup) | 3 custom + Bootstrap | one `.hz-modal-*` base; existing panels become thin subclasses | Medium |
| Modal open/close JS | 3 near-identical implementations | one shared `hzOverlay(el, opts)` helper | **Low–medium** — behavior is already identical, this is mechanical extraction |
| "Pick from search → auto-submit" | 7 near-identical blocks in `care-modal.js` | one parameterized helper, mirroring the already-factored `hzGuardOrderForm` | Low–medium |
| Pagination control | 2 independent implementations | one `hzPaginate()` helper / `.hz-pg-*` component | Low |
| Loading/error/empty state | 4–5 independent idioms | `.hz-state` component, modeled on the already-good `.hz-rp-state` | Low |
| Page shell (sidebar+topbar+content+auth boilerplate) | duplicated in every top-level page | a real shared layout include | **Higher** — touches every page's control flow; should be last, not first |
| Icon system | FA + copy-pasted inline SVG | keep both, but write down the rule (FA for buttons/status; inline SVG set for nav/sort/search) and dedupe repeated path literals | Low |

---

## 10. Files to use as references

- `care/css/hearts.css` — the entire token system and canonical component recipes:
  - `:root` tokens — lines 5–31
  - buttons/badges — lines 151–187
  - sidebar/topbar layout — lines 52–129
  - search input — lines 1305–1331
  - worklist table — lines 1387–1480
  - reports KPI strip + table + print — lines ~1493–1900+, print block at 1748–1780
- `care/sections/sidebar.php`, `care/sections/navbar.php` — canonical nav/topbar/overlay markup
- `care/worklist.php` — canonical list/queue page
- `care/reports.php` — canonical report/dashboard page (the most mature page in the module)
- `care/myaccount.php` — canonical form/detail-edit page
- `care/js/apps-modal.js`, `care/js/account-modal.js` — cleanest reference implementations of the overlay JS pattern (smaller and cleaner than the equivalent logic embedded in `care-modal.js`)

---

## 11. Do / Don't rules

**DO:**
- Use `var(--hz-*)` tokens for any new color, radius, or shadow — never a new hex literal.
- Use `.hz-btn`/`-primary`/`-success`/`-warning`/`-danger`/`-ghost`/`-sm` for actions; reserve raw Bootstrap `.btn` for content genuinely inside an untouched legacy Bootstrap modal.
- Use the `.hz-badge-*` family — not Bootstrap `.badge`, not a new one-off pill class — for any new status indicator.
- Follow the established card recipe (`#fff` / `1px solid var(--hz-border)` / `var(--hz-radius)` / `var(--hz-shadow)` / `16px 18px` padding) for any new panel, even though no `.hz-card` base class exists yet — copy the recipe rather than inventing a new one.
- Reuse the sticky-header, banded-row worklist-table pattern for any new "list of things to act on" page.
- Reuse the `.hz-wl-search` pill-search pattern for any new search box.
- Reuse the hidden-attribute + body-class + focus-restore + Esc/backdrop-close JS pattern (`apps-modal.js`/`account-modal.js` are the cleanest reference) for any new overlay.
- Keep new pages directory-independent: compute paths via `BASE_URL` / `__DIR__`-relative includes, never a hardcoded `/medisoft/...` path or facility name.

**DON'T:**
- Don't introduce a new blue, navy, or gray — five near-duplicate muted-gray hex values already exist by accident; reuse `--hz-muted` (or flag the need for a documented `--hz-muted-2`) rather than inventing a sixth.
- Don't create another badge/status-pill family — six exist already.
- Don't create another card visual — three unrelated "card" shapes already exist for the same head/body/foot idea.
- Don't hand-roll a new modal from scratch — copy the closest of the three existing patterns (prefer `apps-modal.js`'s shape, it's the cleanest) rather than inventing a fourth.
- Don't add another one-off `@media (max-width: Npx)` breakpoint without first checking whether one of the 12 existing values already fits.
- Don't load a new library from a CDN for an app that must run at offline facilities — vendor it locally, the way Bootstrap's CSS and Font Awesome already are.

---

## 12. Implementation roadmap (safe sequence — not yet executed)

1. **Done (this document + the additive token file, §13).** Zero risk — pure documentation.
2. **Low risk, additive-only**: any *new* page or feature elsewhere in Medisoft starts consuming `--hz-*` tokens and `.hz-btn`/`.hz-badge`/the documented card recipe, without touching any existing page.
3. **Low risk**: retrofit the clearest, most duplicated components (badge consolidation, a real `.hz-card` class, the shared pagination/empty-state helpers) **inside `care/` itself first** — it's the reference implementation, the team already maintains it, and it validates the consolidated classes against real usage before they spread further.
4. **Medium risk**: factor the JS overlay/pick-and-submit/loading-state helpers, again inside `care/` first (§9).
5. **Medium risk**: resolve the CDN/offline-first contradiction (vendor Bootstrap JS + jQuery locally) and quietly retire the `*.bak` files sitting in served directories.
6. **Higher risk, last**: only once 3–5 are proven, introduce a real shared layout include and roll the token system + component classes out to the rest of Medisoft's non-`care` pages, starting with the simplest list/detail pages before touching complex clinical workflows.

Do not begin step 6 until the earlier steps have been validated inside `care/` — the goal is one coherent product using `care`'s established language, not a wholesale rewrite driven by this audit alone.
