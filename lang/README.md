# lang/ - EN | FR | RW on every page

| File | What it is |
|---|---|
| `i18n.js` | the language layer: puts the switch in the top bar, remembers the choice, translates the page by exact text match, re-translates new content |
| `lang-switch.css` | styling of the switch (and the ?i18n=report panel) |
| `i18n_tag.php` | prints the two tags that load the above; one line in a page or shell: `<?php require_once __DIR__ . '/../lang/i18n_tag.php'; ?>` |
| `dictionary.js` | **generated** - the [en, fr, rw] rows. Do not edit by hand |
| `dict-src/*.json` | the rows you edit, one file per area (`fp.json`, `care.json`, ...) |
| `build_dictionary.py` | merges `dict-src/*.json` into `dictionary.js`:  `python3 build_dictionary.py` |
| `INJECTION_LOG.md` | every page / shell that got the tag line (so it can be removed again) |

## Adding or fixing a translation
1. Open the page with `?i18n=report` at the end of the address, switch to FR or RW. A box lists what is still untranslated; **Copy** it.
2. Add rows `["English text", "Texte français", "Ikinyarwanda"]` to a file in `dict-src/` (a `{0}` in the English matches any text, e.g. `["{0} waiting", "{0} en attente", "{0} bategereje"]`).
3. Run `python3 build_dictionary.py` and reload the page (Ctrl+F5).

Kinyarwanda is a best-effort draft: have a native-speaking health worker review it before clinical use.
Text that comes from the database (patient names, product names, ...) is not translated.
