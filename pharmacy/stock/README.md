# Pharmacy > Stock (medicines), new UI

Built on the Medisoft module template (`C:\xampp\htdocs\template`), private asset copy in `../assets/`.
Reached from **Applications → Pharmacy → Stock → Medicaments** (`applications-stockx.php`).
The previous screens (`stockx.php` → `tabs_stockx.php` and its iframes) are untouched and reachable
through the **Classic view** button in the top bar.

```
pharmacy/
├─ assets/            private copy of template/assets (css, js, images). app.js has one patch:
│                     the unauthenticated redirect honours window.LOGIN_URL (= ../../login.php)
└─ stock/
   ├─ index.php       the page: session guard + template shell + six page sections + modals
   ├─ module.js       page inits (Nav.register), rendering, form handling. No inline onclick.
   ├─ module.css      pharmacy accent (violet) + a few layout tweaks; tokens only
   └─ api/            JSON endpoints, always {ok, data}. Same SQL and same tables as the legacy screens.
      ├─ _bootstrap.php  session guard (401), reuses ../../../link.php for the DB, helpers, level-3 gate
      ├─ me.php          current user + facility (topbar chip)
      ├─ auth.php        ?action=logout
      ├─ overview.php    KPIs, low-stock / expiry warnings, recent ledger, 6-month series
      ├─ products.php    inventory list · ?q= typeahead · ?id= one product
      ├─ movement.php    ?product= stock card (ledger + monthly summary)
      ├─ stock.php       goods received: ?days=1 · ?date= · POST action=receive | delete
      ├─ requisitions.php list · ?req_number= detail · POST action=update_qty | confirm
      ├─ losses.php      list · ?product= batches · POST action=record
      └─ consumables.php list · ?action=entries · POST action=receive | loss
```

## Overview (counter-first)

Most installs never use the store ledger (`stock` is empty), so every quantity sits at the distribution
counter (`products.qtty`) and the history is in `orders`. So the Overview leads with the counter:
counter value · units dispensed in the last 30 days (`orders.type='med' AND done=2`, the same rule as the
RMS consumption sync) · counter alerts (`urg_qty`, default 3) · **days of cover** = counter qty ÷ average
daily dispensing over 90 days. The store ledger (value, low/out, expiry) appears only when it has rows.

## What each page maps to (legacy → new)

| Legacy tab (tabs_stockx.php) | New page | Legacy files replaced |
|---|---|---|
| NEW STOCK | Receive stock | new_stock.php, new_stock1.php, new_stocks.php, new_stock_view.php, prodprice.php, proddetails.php |
| DRUG MOVEMENT | Stock card | stock1.php, find_stock.php (the printed fiche `stockform/stock_form.php` is still opened for printing) |
| REQUISITION | Requisitions | stock-req.php, stock_req_view.php, stock_req_view1.php |
| CURRENT INVENTORY | Inventory | stock_inventoryx.php (prints still use inv_print.php / inv_print_stock.php) |
| LOSSES | Losses | stock-perte.php, stock-perte1.php |
| iframe2.php / notif.php (alerts) | Overview | (none) |
| (the separate consumables screens) | Consumables | stock-consumx.php, cons-req-rec.php, perte-cons.php, manage_inventory_cons.php |

## Database

**Nothing was added, altered or dropped.** Reads and writes touch the same tables and columns the legacy
screens use (`products`, `stock`, `req`, `req_code`, `users`, `address`, `internal`), with the same meaning:

* Receive: `products.unit_price = PA + 20 %`, `products.date`, `products.verified = 0`; a `stock` row with
  `balance = previous balance + received`.
* Requisition confirm: `req.confirmed = 1`, `req_code.confirmed = 1`; per line `products.qtty += order_qtty`
  and a `stock` row `from_to = 'Distribution'`, `issued = order_qtty`, `balance = previous − order_qtty`
  (same duplicate guard as before). Now runs inside one transaction.
* Loss: a `stock` row `from_to = 'Loss'` against the chosen batch, `balance = previous − qty`.
* Thresholds: `products.min_qty` (store) and `products.urg_qty` (counter) when set, otherwise the legacy
  defaults (store ≤ 100, counter ≤ 3).
* Consumables, delivery: a `req_consum_rec` row and a `req_code_consum_rec` row (number = the highest so
  far plus one, facility from `internal`, period `M-Y`), then `consommables.qtty += n` and
  `consommables.date`. Exactly what `cons-req-rec.php` wrote, in one transaction.
* Consumables, loss: a `perte_consum` row, then `consommables.qtty -= n`. Exactly what `perte-cons.php`
  wrote, in one transaction.

## Access

Any logged-in user can view. Writes need `users.levels = 3` (the rule `stockx.php` enforced). This is checked by the
API (`403`) and reflected in the UI (buttons disabled, "View only" banner).

## Consumables

Consumables are not dispensed at a counter: they go out on the bill when the visit is billed, which is what
moves `consommables.qtty`. So the page is built around usage, which is the only thing this install actually
maintains, and the two write operations sit in one strip rather than behind dialogs.

**The strip.** A Delivery / Loss switch, an item box that searches the list as you type, a quantity, a date
and a note, then one button. Choosing an item shows a line underneath saying what the item stands at, what
it will stand at after this entry, and how much of it went out in the last 30 days. Switching to Loss turns
the strip red and flips the button; nothing else moves. A row's **Record** button loads that item into the
strip instead of opening anything. The whole strip is hidden for anyone below level 3.

**The list.** Sorted by twelve-month usage, with the amount, its value, and twelve small bars, one per month,
each row scaled to its own busiest month so the cell shows the shape of the year rather than how big the item
is next to the others. Then last 30 days, price, and the counter figure in grey. Filters: All, In use,
Not used, Medical, Other. "Not used" is the twelve-month view of items nobody has touched, which is what you
want when trimming the catalogue.

**What the page says out loud.** On this install nothing has ever been received or written off:
`stock_consum`, `perte_consum` and `req_code_consum_rec` are all empty. Every consumable was created with a
large round number (996,000 for most of them here, 99,000 for a few) and the figure has only come down as
items went out on bills, so the counter column is not a stock count. It is set in grey, the column header
carries the explanation, and a line next to the search box says so; both disappear the moment the first
delivery or loss is recorded. For the same reason the "low" flag only appears once something has been
recorded: a threshold against a number nobody maintains would be a false alarm.

Two differences from the legacy, both deliberate: the old pages split the work by type for no clear reason
(receiving only offered `type='non-med'`, losses only `type='medical'`), and here both operations are open
to every consumable; and the old `req_consum_rec.confirmed` step is not reproduced, because the delivery is
the thing being recorded and there is nobody else to confirm it.

The other consumables tables (`req_consum`, `req_code_consum`, `stock_consum`) are left alone. `req_consum`
holds 148 rows whose `consum_id` values are medicine ids, so it is dead data from an earlier setup.

## Deliberate small differences from the legacy screens

* A blank buying price is refused (the old form silently set the selling price to 0).
* A delivery line can only be removed while it is still the latest ledger row of that medicine (the old
  "x" deleted every row of that product on that date and broke the running balance).
* Confirming a requisition that exceeds the store balance asks for confirmation and warns which lines go
  negative (the old screen did it silently).

## Maintenance

* Bump `$v` in `index.php` after every change (cache-busting).
* All SQL uses prepared statements; keep it that way.
* The classic consumables screen (`stock-consumx.php`) is still linked at the bottom of the menu.
