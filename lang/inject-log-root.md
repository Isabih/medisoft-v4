# Injection log: group root

## Edited files (24)

Format: path | kind | bytes before -> after | slot added

- `navbar.php` | shell include | 3505 -> 3658 | slot: yes | slot li added in .navbar-nav (Bootstrap navbar wraps the switch otherwise)
- `cashier/includes/header.php` | shell include | 1120 -> 1181 | slot: no
- `home/navbar.php` | shell include | 4831 -> 5000 | slot: yes
- `menu/menu.php` | shell include (legacy menu) | 23020 -> 23176 | slot: yes
- `menu/menu-lab.php` | shell include (legacy menu) | 15321 -> 15490 | slot: yes
- `applicationsx.php` | page | 33301 -> 33356 | slot: no
- `applications1x.php` | page | 30949 -> 31004 | slot: no
- `clientsx.php` | page | 23600 -> 23655 | slot: no
- `journalx.php` | page | 16076 -> 16131 | slot: no
- `pricingx.php` | page | 64850 -> 64905 | slot: no
- `usercontrolx.php` | page | 12995 -> 13050 | slot: no
- `cpn.php` | page | 11269 -> 11324 | slot: no
- `home.php` | page | 9704 -> 9759 | slot: no
- `dashboard.php` | page | 22093 -> 22148 | slot: no
- `dashboard1.php` | page | 17079 -> 17134 | slot: no
- `login.php` | page | 4327 -> 4382 | slot: no
- `details.php` | page | 34389 -> 34542 | slot: yes
- `php/header.php` | banner include (slot only) | 24310 -> 25314 | slot: yes | 8 slot span(s) added
- `php/nurse_header.php` | banner include (slot only) | 6785 -> 7161 | slot: yes | 3 slot span(s) added
- `php/reports-header.php` | banner include (slot only) | 21189 -> 21957 | slot: yes | 6 slot span(s) added
- `sections/navbar.php` | banner include (slot only) | 6369 -> 6490 | slot: yes | 1 slot span(s) added
- `applications-fichex.php` | page | 7577 -> 7636 | slot: no | no </head> or </body> in file: tag placed before the first <style> inside the head
- `reports_musa.php` | page | 7331 -> 7388 | slot: no | no </head> or </body> in file: tag placed before the first <style> inside the head
- `pricingx1.php` | page | 3992 -> 4048 | slot: no | no </head> or </body> in file: tag placed before the first <style> inside the head

Notes:
- Banner-library includes (php/header.php, php/nurse_header.php, php/reports-header.php, sections/navbar.php) received slot spans only, no tag line; the tag comes from the host page. Slots are in roomy rows only; the narrow col-md-2 user_options rows (Pointage, Reporting, Pharmacy, laboratory, caisse/ncds headers) have none, so those pages use the floating pill.
- navbar.php carries the closing </head> for about 16 pages that include head.php, so one edit covers them.
- applications-fichex.php, reports_musa.php and pricingx1.php have neither </head> nor </body>; the tag was placed before the first <style> inside the head. Deviation from the rule, please review.
- login.php was tagged as a judgement call (no top bar, it gets the floating pill).
- details.php also received a slot li in its inline navbar.
- All files CRLF, no BOM, preserved. Each verified after commit: cmp identical, php -l OK, tag appears once.

## Skipped

- index.php, index.html: marketing landing pages
- homex_staging.php: staging preview; homex.php: redirect shim
- homex_1.php, reception.php: use app/views/layouts/header.php (the app/ folder is unassigned)
- login1.php (legacy), forgot_password.php: no top bar
- accessx.php, settings.php, usersx.php, usermanagerx.php, cashedx.php, globalx.php, reclients.php, ncds_report.php, opd_report.php, pcmi_*report.php, anc_report.php, hospitalisation_report.php, reports_dashboard.php, staff-data-completeness.php, vouchers.php, inbox.php and other root fragments: no top bar (iframe or tab content)
- tabs_*.php, find*.php, inv_print*, print_req*, invoice/update_*/print/API/AJAX files: non-page or print output
- *copy* files and backups
- cashiers/*: dead duplicate (includes/header.php and config missing)
- cashier/fragments/*, cashier/pages/*.php legacy copies; cashier/releve_caisse.php, cashier/copy2.php, cashier/invoice-*-report.php: print documents or copies
- caisse/*, journal/*, kwivuza/*, kosora/*: iframe fragments with no top bar
- records/api/*, users/api/*, common/*, include/*, lib/*: API or non-HTML
- menu/head.php, menu application.php, menu_details.php: not used as shells

## Needs manual

- Pages calling createHeaderInsurances / Pointage / Reporting / Pharmacy / laboratory (other agents' modules): no slot in those narrow banners; floating pill is used.
- app/views/layouts/header.php: unassigned folder; homex_1.php and reception.php depend on it.
- iframe-hosted pages (journal/* inside journalx.php, caisse/*, kwivuza/*): the engine only works within its own document, so they will not translate unless tagged. Recommend an engine change to suppress the pill when framed, plus tagging the fragments.
