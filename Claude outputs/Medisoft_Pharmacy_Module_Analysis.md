# Medisoft — Pharmacy Module: Deep Analysis

**Scope:** the Pharmacy application reached at `http://localhost/hie/medisoft/applications0x.php`, plus every file it pulls in (distribution, stock, dispensing, pricing, reporting, and the shared includes it depends on).
**Codebase:** `C:\xampp\htdocs\hie\medisoft` — PHP on XAMPP/Windows, MySQL database `zaza_445`.
**Date of review:** 14 Sep 2026.

---

## 1. What the module is, in one paragraph

The Pharmacy module is the part of Medisoft where a nurse/pharmacist takes the medicines and consumables a clinician has already prescribed to a patient, hands them over (records the "dispensing"), and where the store side of the pharmacy — receiving stock, tracking movement, requisitions, inventory, losses and pricing — is managed. It sits **downstream of consultation** (a doctor/nurse creates the order) and **downstream of the cashier** (the patient must have paid), and it feeds **reporting** (consumption, journals) and the **RMS** supply-chain link. It is a mature but heavily-patched legacy system: two visible "generations" of the same screens coexist, files are duplicated with `x`/`1` suffixes, and the code is procedural PHP with raw SQL.

---

## 2. Navigation map — how the screens connect

```
applicationsx.php ............ role-based launcher ("Applications" board)
  └─ PHARMACY tile ─────────► applications0x.php   ← the URL you gave: PHARMACY HOME
                                   ├─ DISTRIBUTION ─► applications-distx.php
                                   │        ├─ MEDICAMENTS ─► pharmacy/pointage.php   (modern dispensing engine)
                                   │        ├─ CONSUMABLES ─► consumx.php
                                   │        └─ [POINTAGE DE DISTRIBUTION] ─► pharmacy/pointage.php
                                   │
                                   ├─ STOCK ────────► applications-stockx.php
                                   │        ├─ MEDICAMENTS ─► stockx.php ─► tabs_stockx.php (tabs below)
                                   │        ├─ CONSUMABLES ─► stock-consumx.php
                                   │        └─ RMS ─────────► rms/daily_product_fetch_save.php
                                   │
                                   └─ sidebar iframe ─► iframe.php  (low-stock alert, qtty ≤ 3)
```

`applications0x.php` itself is tiny (a two-tile menu: **DISTRIBUTION** and **STOCK**, plus the low-stock sidebar for nurses/pharmacists). All the real work is one level down.

### Two tab-container "hubs"
- **`tabs_phar.php`** (older DISTRIBUTION hub): Consummation · Requisition · Pending Consumation · Inventory · Daily · Losses · Parameters · Facilities. *Its iframe is now commented out of `applications-distx.php`* — distribution has been re-pointed at `pharmacy/pointage.php`.
- **`tabs_stockx.php`** (STOCK hub, gated by `levels == 3`): New Stock · Drug Movement · Requisition · Current Inventory · Losses.

### Two UI generations (important to know before you edit anything)
| Aspect | Legacy screens | Modern screens |
|---|---|---|
| Example files | `pharmacyx.php`, `prescribe.php`, `find1.php`, `find_exist.php`, `pending_pharmacy.php` | `pharmacy/pointage.php` + `pharmacy/php/manage_pointage.php` + `pharmacy/section/manage_pointage.php` |
| Style | one big procedural file, inline HTML | thin controller + helper functions (`identification()`, `diag_nurse()`, `paid()`, `medicaments()`, `consommables()`) |
| Patient/insurance data | reads flat `patients.insurance` | joins `insurance_patients` → `insurances` (normalised) |
| Posology table | `posologie` (singular) | `posologies` (plural) |

Both generations still run and hit the same `orders`/`products` tables. This dual-track state is the single biggest source of confusion and risk in the module.

---

## 3. The core workflow — dispensing to a patient

This is the heart of the module. Trace it end to end:

1. **Waiting list.** `pending_pharmacy.php` (and the search panel `find_exist.php`) list every patient who has undispensed medicine orders for a chosen date:
   `orders.type='med' AND orders.done = 0 AND orders.quantity > 0`.
   `find_exist.php` also flags "**Didn't Pay**" per patient based on `orders.status`.
2. **Select patient.** Clicking a patient POSTs `code` (patient id) + `date` to the dispensing screen (`pharmacyx.php` legacy, or `pharmacy/pointage.php` modern).
3. **Show what to give.** The screen renders two columns — **Medicaments** (join `orders`↔`products`) and **Consommables** (join `orders`↔`consommables`) — for that patient/date where `done=0, quantity>0, deleted=0`. Each line shows the ordered quantity and the posology (dosage text).
4. **Adjust quantity (optional).** Each line has a `+` form. When submitted it:
   - reads the current ordered `quantity` (`prev_order`) and the current stock `qtty` (`prev_stock`),
   - **only if `prev_order >= new`**, sets `orders.quantity = new`, then **returns the difference to stock**: `products.qtty = prev_stock + (prev_order − new)`.
   In other words this form is for **dispensing *less* than prescribed and putting the surplus back on the shelf**. It cannot increase a quantity.
5. **Payment / insurance gates** (modern `pointage.php`):
   - `paid($link,$code,$date)` must return `0` (paid) — otherwise the screen shows **"Not PAID (return to reception first to pay)"** and hides the items.
   - Special cases: if the database is `remerakgl`, or the insurance is **MUSA**, the Confirm button is shown/hidden differently, and a **MUSA-FICHE** print (`app/views/forms/form_copy_nurse.php`, `printed` flag) is offered only when a diagnosis exists in `diag_client`.
6. **Confirm.** The Confirm button POSTs `pharmacy=2` + `code` + `date`, which runs:
   ```sql
   UPDATE orders SET done='2' WHERE client_id='$id' AND date='$date' AND type='med';
   UPDATE orders SET done='2' WHERE client_id='$id' AND date='$date' AND type='consommable';
   ```
   `done=2` = **dispensed/closed**, so the patient drops off the waiting list.

### The stock-deduction model (read this carefully)
Within the Pharmacy module, **dispensing itself does NOT decrement stock**. `products.qtty` is only *increased* here — when a pharmacist reduces a line (step 4) the surplus goes **back** to stock, and when new stock is received (§4). The actual decrement of `products.qtty` happens **upstream, at order-creation time in the consultation/prescription flow** (outside this module). So the mental model is:

> Order created (elsewhere) → stock decremented there → item sits with `done=0` → pharmacy hands it over and sets `done=2`; if it hands over *less*, the leftover is credited back to stock.

This is worth confirming against the consultation code, because if any ordering path fails to decrement, stock will silently drift.

### Key status flags on `orders`
| Field | Meaning (observed) |
|---|---|
| `done` | `0` = pending at pharmacy (on waiting list); `2` = dispensed/confirmed |
| `type` | `med` (from `products`) or `consommable` (from `consommables`) |
| `deleted` | `0` = active; non-zero excluded from dispensing lists |
| `status` | payment state — `finished` / `1` / `0` used to flag "Didn't Pay" (differs by insurance: MUSA vs others) |
| `quantity` | ordered/dispensed quantity for the line |
| `voucher_no` | groups a patient's order into a printable voucher/fiche |
| `insured`, `printed`, `service` | insurance flag, MUSA-fiche printed flag, service origin |

---

## 4. The stock (store) side

Reached via **STOCK → MEDICAMENTS → `stockx.php` → `tabs_stockx.php`** (guarded by `levels==3`).

- **New Stock (`new_stock1.php` / `new_stock.php`).** Receiving goods. On save it:
  - recomputes selling price: **`PV = PA + 20% of PA`** (fixed 20% markup) and updates `products.unit_price`, sets `verified=0`;
  - inserts a row into the **`stock`** ledger (`prod_id, date, from_to, batchno, expdate, received, balance, user`) where `balance` = previous balance + received (running balance per product). Captures **batch number and expiry date**.
- **Drug Movement (`stock1.php`).** Search-a-drug view (AJAX to `find_stock.php`) to see movement.
- **Requisition (`req1.php` → `req.php`, `req_view.php`).** Internal restock requests, numbered from `req_code` (`req_number`, `confirmed`, `prev_qtty`). Consumption reports read `req`/`req_code` to reconcile received-vs-consumed.
- **Current Inventory (`stock_inventoryx.php`), Losses (`stock-perte.php` / `perte.php`).** Physical inventory and loss recording.
- **Low-stock alert (`iframe.php`, `notif.php`).** Lists `products WHERE qtty <= 3`. The modern launcher (`applicationsx.php`) reads the same query and, notably, **distinguishes "nothing is low" from "could not check"** — a rare bit of defensive coding in this codebase.
- **Pricing (`pricingx.php`/`pricingx1.php`).** Tariff management; AJAX helpers `proddetails.php`, `prodprice.php`.
- **RMS (`rms/daily_product_fetch_save.php`).** The supply-chain gateway — the tie-in to your RMS Connect work.

Consumables mirror medicines throughout: `consommables` table, `stock-consumx.php`, `consumx.php`, `perte-cons*.php`, etc.

---

## 5. Data model (as used by the Pharmacy module)

| Table | Role | Key columns seen |
|---|---|---|
| `orders` | prescription/dispensing lines | `order_id, client_id, item, type, quantity, date, time, done, status, deleted, voucher_no, insured, printed, service, unityp` |
| `products` | **medicine stock master** | `prod_id, description, qtty, unit_price, unityp, date, verified` |
| `consommables` | **consumable stock master** | `id, name_consommable, qtty` |
| `stock` | goods-received ledger (medicines) | `stock_id, prod_id, date, from_to, batchno, expdate, received, balance, user` |
| `posologie` / `posologies` | dosage instructions (two tables, legacy vs modern) | `item, client_id, date, posologie` |
| `patients` | patient master | `patient_id, insurance_code, beneficiary, famille, insurance, insurance_id, categorie, age, sex, tel` |
| `insurance_patients`, `insurances` | normalised insurance link (modern) | `id, insu_id, ...` |
| `diag_client`, `diags` | diagnosis link (gates MUSA-fiche) | `client_id, diag_id, date, user` |
| `req`, `req_code` | requisitions | `prod_id, order_qtty, prev_qtty, req_number, confirmed, date, time` |
| `users` | staff/auth | `id, fullname, post, username, password, levels` |
| `address` | facility parameters (Parameters tab) | `district, hospital, hc, titulaire, comptable` |
| `messages` | internal inbox (navbar badge) | `from_id, to_id, msg, ifread, msg_date` |

Relationship in short: `orders.item` = `products.prod_id` (for `type='med'`) **or** `consommables.id` (for `type='consommable'`); `orders.client_id` = `patients.patient_id`; `stock` is the append-only receipt history behind `products.qtty`.

---

## 6. Roles & access control

Auth is session-based. `head.php` loads the user by **full name** (`SELECT * FROM users WHERE fullname='$usr'`) and reads `post` and `levels`. Screens then gate on a spread of session flags:

- `$_SESSION['valid_user']`, `$_SESSION['name']`, `$_SESSION['post']`, `$_SESSION['user_id']`, `$_SESSION['levels']`
- role-specific flags: `phar='pharmacist'`, `acc='accountant'`, `titu='titulaire'`, `adm='admin'`, `nurse='nurse'`, `veri='Verification '`, `manager='manager'`.

Notable rules:
- Stock management requires **`levels == 3`** (else redirect to `no.php`).
- The low-stock sidebar and some actions are limited to `post` in {nurse, pharmacist}.
- Idle **session timeout = 900s** (`head.php`).
- The launcher (`applicationsx.php`) shows different tiles per `post` (nurse/pharmacist/midwife/doctor/dentist vs reception/cashier vs admin vs default).

---

## 7. Integrations / boundaries

| Connects to | Via | Purpose |
|---|---|---|
| **Consultation / diagnosis** | `orders` (created upstream), `diag_client`/`diags` | source of prescriptions; diagnosis gates MUSA-fiche |
| **Cashier / reception** | `orders.status`, `paid()` | payment must clear before dispensing |
| **Insurance (MUSA, RSSB, etc.)** | `patients.insurance` / `insurances`, MUSA-fiche | special dispensing/printing rules |
| **RMS supply chain** | `rms/daily_product_fetch_save.php` | external supply gateway (your RMS Connect project) |
| **Reporting** | `consommation.php`, `conso_journal/journal.php`, `print_consommation.php` | consumption value, stock value, journals |
| **Forms/printing** | `form_copy.php`, `app/views/forms/form_copy_nurse.php` | MUSA-fiche / voucher printing |

---

## 8. Technical stack & code quality

- **Stack:** PHP (procedural), MySQL (`zaza_445`), XAMPP/Windows, Bootstrap + jQuery + EasyTabs + Highslide, heavy use of nested `<iframe>`s for composition. Timezone `Africa/Kigali`.
- **DB access is inconsistent:** most files use procedural `mysqli` with a global `$link` (from `link.php`); `link2.php` alone defines **five** connection classes (`DBController`, `Databasee`, `DBConnection`, `Database`, plus a bare PDO `$dbh`) — the modern launcher uses the PDO `Database` class. This redundancy should be consolidated.
- **File sprawl:** the same screen exists as `pharmacy.php`, `pharmacyx.php`, `applications*.php`, `stock*.php`, `stock1.php`, `new_stock.php`/`new_stock1.php`, `perte.php`/`perte1.php`, plus `.bak` files. The `x` suffix is generally the current version; the plain/`1` variants are usually older. There is no clear naming convention.

---

## 9. Findings & risks (ranked)

1. **SQL injection is pervasive and unauthenticated-in-effect.** Nearly every query interpolates `$_POST`/`$_GET` directly, e.g. `pharmacyx.php`: `... WHERE insurance_code='$code' OR ... beneficiary LIKE'%$code%'`, and the dispensing `UPDATE orders SET done='$phramacy' WHERE client_id='$id' ...`. Any authenticated user (and, on some search endpoints, potentially less) can inject SQL. This is the top priority to remediate — move to **prepared statements / PDO parameter binding** everywhere.
2. **Hard-coded database credentials in source.** `link.php` and `link2.php` embed the MySQL **root** account and a hard-coded password, in a `.git` repo. Credentials should move to the `.env` (an `.env` already exists in the tree) and the DB user should be a least-privilege account, never `root`. Rotate the password.
3. **`done` value comes from a hidden form field.** Confirm posts `pharmacy=2` as a client-controlled hidden input straight into `UPDATE orders SET done='$phramacy'`. A tampered request can set `done` to any value for any `client_id`/`date`. The dispensed-state should be set server-side, not from the request.
4. **Weak authentication identity.** Users are looked up by `fullname`; duplicate or spoofed names undermine identity. Login should key on a unique username/id, and passwords should be verified with a modern hash (confirm `password` storage).
5. **Two coexisting schemas/screens.** `posologie` vs `posologies`, flat `patients.insurance` vs `insurance_patients`/`insurances`, legacy `pharmacyx.php` vs modern `pointage.php`. A change made in one path won't apply in the other — a correctness and maintenance hazard. Decide on one path and retire the other.
6. **No transactions around stock ↔ orders.** Quantity adjustment updates `orders` then `products` as two separate statements with no transaction; a failure between them corrupts stock. Wrap multi-write operations in transactions.
7. **Stock deduction happens outside the module.** Because dispensing only sets `done=2` (and adjustments only *credit back*), stock accuracy depends entirely on the upstream ordering code always decrementing correctly. This coupling should be documented and verified.
8. **Destructive action with no confirmation/audit.** Parameters tab (`settings.php`) runs `TRUNCATE address` on a simple POST. No audit trail, no confirmation, no CSRF protection anywhere.
9. **`error_reporting` largely suppressed** (`E_ERROR | E_PARSE`), which hides bugs in production and complicates debugging.
10. **Fixed 20% markup** (`PV = PA + 20%`) is hard-coded in `new_stock1.php`; if margins ever vary by product or insurer, this needs to be data-driven.

---

## 10. Recommendations (practical order)

1. **Security pass first:** parameterise every pharmacy query; move credentials to `.env` + least-privilege DB user + rotate password; set `done` server-side; add CSRF tokens; guard `TRUNCATE`.
2. **Pick one generation:** standardise on `pharmacy/pointage.php` + helper files and the normalised insurance schema; freeze then delete the legacy `pharmacyx.php`/`prescribe.php` path and the `1`/`.bak` duplicates after confirming nothing links to them.
3. **Introduce transactions** for any operation that touches both `orders` and `products`/`consommables`.
4. **Document the stock-deduction contract** with the consultation module and add a reconciliation report (received − consumed − losses vs `products.qtty`).
5. **Consolidate DB access** to a single connection helper (the PDO `Database` class), and remove the four unused connection classes.
6. **Add expiry/batch enforcement** at dispensing (the `stock` table already carries `expdate`/`batchno`, but dispensing ignores them — FEFO/expiry checks would prevent handing out expired stock).

---

## Appendix — files reviewed
`applications0x.php`, `applicationsx.php`, `applications1x.php`, `applications-distx.php`, `applications-stockx.php`, `applications-fichex.php`, `pharmacyx.php`, `tabs_phar.php`, `tabs_stockx.php`, `pending_pharmacy.php`, `prescribe.php`, `medecines1x.php`, `stockx.php`, `stock1.php`, `new_stock1.php`, `pricingx.php`, `pricingx1.php`, `consommation.php`, `settings.php`, `iframe.php`, `notif.php`, `find1.php`, `find_exist.php`, `req1.php`, `pharmacy/pointage.php`, `pharmacy/php/manage_pointage.php`, `pharmacy/section/manage_pointage.php`, plus shared includes `link.php`, `link2.php`, `head.php`, `navbar.php`.
