# Pharmacy > Distribution (dispensing), new UI

This is the new dispensing screen. It sits on the Medisoft module template and shares the asset copy in
`../assets/` with the Stock module. You reach it from Applications > Pharmacy > Distribution > Medicaments
(`applications-distx.php`).

The old screen (`pharmacy/pointage.php` with `pharmacy/php/manage_pointage.php`) has not been touched. It is
still there under "Classic screen" in the sidebar. Note that `authentificating.php` still sends pharmacists to
`pharmacy/pointage.php` after login. Change that redirect when the team is ready to switch over.

```
pharmacy/dispense/
  index.php       the page: session guard, template shell, the Queue / Dispense / History / Reports sections
  module.js       page logic: loading, rendering, the confirm flow. No inline onclick anywhere.
  module.css      the pharmacy accent colour (violet), the visit header, the quantity inputs
  api/            JSON endpoints. Always {ok, data}. Same tables and same rules as the old screen.
    _bootstrap.php  session guard (401), the database through ../../../link.php, role gate (403), shared helpers
    me.php          the logged-in user and facility for the top bar
    auth.php        ?action=logout
    queue.php       ?date=  the worklist for one day: waiting, not paid, dispensed, with wait times
    visit.php       ?client&date  one visit: patient, insurance, diagnosis, payment, lines, MUSA fiche state
    dispense.php    POST action=confirm {client, date, lines[{order_id, quantity}], override}
    history.php     ?from&to[&client]  visits that were dispensed
    reports.php     ?tab=overview|consumption|daily|inventory|inventory_cons|requisitions|losses  the reports as JSON
    requisition.php ?action=current|products|low|pending|lines, POST action=add|update|remove|send  the counter's requisition to the store
    patients.php    ?q= patient search, ?client= one patient's visits
```

Deep link: `index.php?client=<patient_id>&date=YYYY-MM-DD` opens the Dispense page straight away. The queue
rows and the patient search use it.

## How the pharmacist uses it

The design assumes what the team told us: pharmacists work down the queue on a desktop PC with a keyboard.

1. The Queue opens on today. The "Next up" card shows the patient who has waited longest and has paid.
   Press Enter (or click the button) to open them. The up and down arrows move through the list and
   the slash key jumps to the search box.
2. On the Dispense page the medicines are listed with the posology and the stock at the counter. Every
   line already holds the prescribed quantity, so when everything is given there is nothing to type.
   To give less, use the minus and plus buttons or type the number. Enter moves to the next line, and
   "give all" puts the line back to the prescribed quantity.
3. Confirm is one big button that says how many units are being handed over. Ctrl+Enter does the same.
   The confirmation dialog is the only safeguard, so the normal flow is Enter, Enter.
4. After confirming, the page offers "Next patient" (or press N). Nobody has to go back to the list
   between patients. Esc takes you back to the queue when you want it.
5. When a visit is not paid, the banner says to send the patient to reception. The page checks the payment
   again every 45 seconds, and "Check again" does it right away. Admin and titulaire also get an explicit
   override button.

## Reports page

The Reports page gathers the read-only screens of the old pharmacy reporting menu
(`pharmacy/section/sidenav-reporting.html`) as tabs, each rebuilt on the template from the same queries:

| Tab | Old screen | What it shows |
|---|---|---|
| Overview | `reporting/housing.php` | the dashboard: stock values, units ordered and handed over, requisitions, losses, top 10, daily trend |
| Consumption | `reporting/manage_consommables.php` | medicines ordered in a date range, amount, counter quantity and its value; "Print" opens `print_consommation.php` |
| Daily | `reporting/manage_daily.php` | one row per medicine, one column per day of the month, totals both ways |
| Inventory | `reporting/manage_inventory.php` | every medicine with unit price, quantity and value; "Print inventory" opens `inv_print.php` |
| Consumables inventory | `reporting/manage_inventory_cons.php` | the non-medical consumables the same way; prints through `inv_print_cons_rec.php` |
| Requisitions | `reporting/manage_req.php`, `req.php`, `request.php`, `req_view.php`, `cons-req_view_rec.php` | prepare the counter's requisition to the store (add and remove lines, send), print it, and the confirmed ones below |
| Losses | `reporting/perte1.php` | the last 200 losses with their value |

Every tab has a "Classic" button that opens the old screen. The old printable pages read their inputs
from POST, so the page posts to them through a hidden form, exactly as the old screens did.

Recording a loss is in the Stock module, and Parameters (the facility address) stays on
`reporting/settings.php`.

### The requisition to the store

The Requisitions tab is where the counter asks the store for medicines, which `manage_req.php` and
`req.php` used to do. The code follows the old rule: the last requisition's number, plus one once the store
has confirmed it. Each line is written the way the old page wrote it (`req` with the counter quantity at
that moment as `prev_qtty`, and `req_code` with the facility, period and comment). "Send to the store"
sets `confirm_dist = 1`; the store then confirms it from the Stock module, which moves the stock to the
counter. Lines can still be added or taken out until the store confirms, as before. Quantities can be
changed on the line itself, a "Running low at the counter" list (the Stock module's alert rule: `urg_qty`,
default 3) adds a medicine with one click and a suggested quantity of about a month of dispensing, capped
at the store balance where the ledger is used, and any confirmed requisition opens in a small window
with its lines. Anything sent shows in **Waiting for the store** underneath, with how long it has been
waiting, until the store confirms it from the Stock module.

Why the old page did not work here: it refused every line unless the store ledger (`stock`) had a
balance for the medicine, and on this install the ledger is empty, so nothing could ever be added. The
new tab only applies that check where the ledger has a row for the medicine.

`api/requisition.php` needs a dispensing role for writes; the old "requisition 0" branch, which
silently added the requested quantity to the counter stock, is not reproduced.

A word on the numbers. The old reports call every medicine order of a period "consumed" or
"dispensed", whether it was handed over or not. The tabs keep those figures unchanged and, where it
matters, add the part that was really handed over (`done = 2`) next to it, so they agree with the Queue
and the History.

## How it maps to the old code

| Old screen (pointage.php, manage_pointage.php, prescribe.php) | New screen |
|---|---|
| Queue: `inservice.php` lists patients with `orders.type='med' AND done<>2 AND quantity>0 AND insured=1` | Queue page. Same rule, but without `insured = 1`: a patient who pays privately still needs the medicines. Item 288 is left out, as in the old code. |
| "Not PAID, return to reception" (`inservice.php paid()`: lines with `insured=0 AND status<>'1' AND unityp<>0 AND item<>288`) | Same rule. Shown as "Not paid" on the row and as a banner on the visit. Confirm is blocked. |
| Reduce a quantity: `orders.quantity = new`, `products.qtty += prev - new`, only downwards | Same, in the "Give" column. A quantity above the prescribed one is refused. |
| Confirm: `UPDATE orders SET done=2 WHERE client_id AND date AND type IN ('med','consommable')` | Same statement, but run on the server inside one transaction together with the quantity changes. The old page took `done` from a hidden form field. |
| MUSA fiche: `form_copy_nurse.php?client_id&date&vn&service`, POST pharmacy=2/code/date. On the `remerakgl` database a MUSA visit is confirmed by printing the fiche. | Same form, same POST, "Print MUSA fiche" button. The `remerakgl` rule is kept (`confirm_via_fiche`). |
| Who may dispense: pharmacist, nurse, accountant, titulaire, admin, Verification, manager | Same list. The API enforces it (403, code `role`) and the page mirrors it: the button is disabled and the sidebar says "View only". |
| (nothing) | Override for an unpaid visit: admin and titulaire only, through a separate button, and the response reports it as `unpaid_override`. |
| (nothing) | History page: dispensed visits by date range with lines, units, value and whether the fiche was printed. |

Everything else is read-only: `patients` > `insurance_patients` > `insurances` for the insurance label,
`diag_client` / `diags` / `users` for the diagnosis, `posologies` (by `order_id`, then by item) for the posology,
`products.qtty` / `consommables.qtty` for the counter stock, `services` for the service name.

## Where it deliberately differs from the old screen

- The queue no longer hides patients whose lines are `insured = 0`. They show as "Not paid" until reception marks them.
- `done = 2` is set by the server, never from a form field.
- A quantity higher than the prescribed one is refused. The old code silently ignored it.
- Overriding "not paid" is possible, but only for admin and titulaire, only through the explicit button, and it is reported back.
- Wait time (minutes since the last order of the visit) and the day's median and longest wait are shown. They only exist for today.

## Host schema differences

Sites differ. The live `diags` table has no `code` column, for instance, while the SQL dump did. `visit.php`
therefore checks `information_schema` for the columns it needs (`table_columns()` in the bootstrap) and any
uncaught error comes back as a JSON message rather than a broken page.

## Nothing in the database changed

No table, column or value meaning was added or altered. The writes are the same three statements the old
screen ran: `orders.quantity`, `products.qtty` / `consommables.qtty`, and `orders.done`.
