# The two launcher pages, redesigned

`applications1x.php` (Clinical Services) and `applicationsx.php` (Applications) now share one design language and one stylesheet, `css/hearts-launcher.css`. Both are **presentation-only** rewrites: every destination, role rule and count query is preserved exactly.

See `pcmi-clinical-services-modal.md` for the PCIME topbar modal that reads `applications1x.php`.

---

## Shared treatment

| | |
|---|---|
| **Header** | Navy HEARTS360 topbar — 34 px logo, page title with today's date, Kwivuza / Reception / the sibling launcher, user chip, Logout. `createHeaderApp()` is no longer called (a 412×149 logo, black square icons, a blue `<hr>`). **`php/header.php` and `php/reports-header.php` were not modified**, so every other page that calls that function is untouched. |
| **Icons** | Inline SVG, one per tile. The pages printed Font Awesome class names and the bundled Font Awesome is **5.0.9** — every FA6 name (`fa-user-doctor`, `fa-person-pregnant`, `fa-truck-medical`, `fa-right-left`, `fa-cash-register`…) rendered an empty square with no error. Inline SVG always draws. |
| **Layout** | One six-column board, tiles grouped under three headings, everything on a single screen. |
| **Filter** | A search box; `/` focuses it, Enter opens the first match, Esc clears. Empty groups hide themselves; a no-match line appears rather than a blank page. |
| **No scroll** | Sized to fit a **1366×768 laptop** — the smallest machine at the facility. Below that height the page scrolls rather than clipping: content you cannot reach is worse than content you scroll to. |

### Why three groups, not four

The card is 113 px and a group heading costs 26 px. Four groups means four rows plus four headings — about 90 px more than a 768-laptop viewport allows. Three groups fit both pages' tile counts into three rows.

---

## `applications1x.php` — Clinical Services

**Preserved verbatim:** `extract_service_id()`, `get_waiting_patients_count()`, every tile title and destination, and their order.

- **Groups:** *Clinical services* (12) · *Diagnostics, therapy and transfers* (4). 12 + 4 lays out as exactly three rows of six.
- **Summary strip:** *"17 waiting now across 2 services"* plus a clickable amber chip per busy service.
- **Waiting pill** on the card's top row beside the icon: `● 3 waiting`. The word makes the number mean something, and keeping it in the top row means every card is the same height. Amber, not red — a queue is a workload, not an alarm.
- **A service with nobody waiting shows nothing**, not a `0`. Family Planning and Transfers open by direct link with no `?service=` id, so they are never counted; showing nothing for both means the page never claims a queue was checked when it wasn't. A tooltip on those two cards explains why they never show a number.

**Measured:** 569 px of content, ~51 px of headroom on a 768 laptop. 16 tiles, 0 blank icons, all cards 113 px.

## `applicationsx.php` — Applications

**Preserved verbatim:** all four role branches (`nurse|pharmacist|midwife|doctor|dentist` · `reception|caissiere|other` · `admin` · everyone else), the same tiles in each, the same destinations.

- **Groups:** *Care and pharmacy* · *Billing and pricing* · *Reports and administration*. Each tile's group comes from one map, so every role branch groups consistently.
- **Role chip** in the header replaces the old "Admin Dashboard" badge.
- **Stock alerts moved out of the iframe.** The page used to embed `iframe.php` — a 400 px frame listing every product at `qtty <= 3`, for nurses and pharmacists only. Same query, same role gate, read directly so it can be a line instead of a frame: *"7 products at 3 or fewer"* with the four lowest named and a link to Pharmacy. **`iframe.php` is untouched** and still works wherever else it is used.
- **`$_SESSION['post']` is now read through a guard** — the original compared it unguarded, which emits a notice when it is unset.
- The dead `stock_out_alert()` function at the foot of the old page (defined, never called) is gone.

**Measured (admin, 12 tiles):** 586 px of content, ~34 px of headroom. 0 blank icons, all cards 113 px, no PHP notices in the output.

### Honest states on the stock strip

`$hzx_stock` stays **null** if the count cannot be read, and the strip then says *"stock not checked — do not take this as 'nothing is low'"*. Null and zero are different facts, and on a stock page they must not look the same. The whole block is wrapped in `try/catch (Throwable)`, so the worst case is that honest message rather than a broken page.

---

## Not verified

The **nurse / pharmacist** branch of `applicationsx.php` — and with it the stock strip — was not exercised live; the session available was `admin`, which does not see it. The code path fails safe (see above), but the populated strip has not been seen on screen. Worth one look when a pharmacist next signs in.

## Files

| File | Note |
|---|---|
| `applications1x.php` | rewritten presentation; data logic verbatim |
| `applicationsx.php` | rewritten presentation; role logic verbatim |
| `css/hearts-launcher.css` | **new**, shared by both, `?v=5`. Self-contained rather than reusing `pcmi/css/hearts.css` — that file is 130 KB and scoped to PCIME markup, so loading it here would be wasteful and would bleed rules. Same token values, so all three surfaces read as one system. |
