# Pages retired on 8 December 2026

1 180 files moved here, keeping their paths: 803 pages that no file in Medisoft refers to and that were never opened
in the server log (17 Oct - 8 Dec 2026), and 377 backup copies (`*.bak`, `copy`, `before-...`, dated copies).
The full list is in `MANIFEST.txt`; the analysis is in `tools/unused_files_report.csv`.

Kept in place on purpose (not moved): files under command-line or scheduled folders (cli, bin, batch, workers, cron,
deploy, db), the rhie / rhie-local / RHI integration folders, `tools/`, and any file named in a .bat/.sh task.

## Safety net
If anything still requests a retired page, `restore.php` moves it back to its original place, logs the event in
`restored.log` and serves the page; nothing breaks. (Set up in the Medisoft `.htaccess`, block "retired pages".)

## Restore by hand
Move the file back from `_retired/unused-2026-12-08/<path>` to `<path>` (needed only for a file loaded by PHP itself:
include/require or a command-line job; PHP's error log then names the missing file).

## After the trial period (about 30 days)
`restored.log` shows what came back. Everything still in this folder can be deleted, together with the
"retired pages" block of `.htaccess`.
