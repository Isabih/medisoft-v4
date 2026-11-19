# pcmi/data/refs — the documents behind the laboratory suggestions

The suggestion panel beside a laboratory result is an aide-mémoire: it prints a
prompt and, under it, a link to the page the prompt came from. The link opens in
a modal over the consultation, so the clinician never leaves the visit.

The documents themselves are not in git and not in the installer. They are
national guidelines that change, and they belong to the Ministry — so they are
dropped in here, by hand, by whoever owns the clinical content at this site.

**Until a document is in this folder, the rule that names it cannot be
approved.** `php pcmi/tools/validate_suggestions.php` says which files are
missing, and refuses to publish an approved rule whose reference does not
resolve. A dead link in front of a clinician is worse than no link.

## What to put here, under exactly these names

| file | what it is |
|---|---|
| `rwanda-integrated-malaria-control-guidelines-2024.pdf` | Rwanda Integrated Malaria Control Guidelines, RBC/MoH 2024 |
| `rwanda-mft-implementation-guide-2025.pdf` | Rwanda Multiple First-Line Therapies (MFT) Strategy Implementation Guide, RBC/MoH 2025 |
| `rwanda-standard-treatment-guidelines-2022.pdf` | Rwanda Standard Treatment Guidelines, MoH 2022 (the adult volume) |

Add a row here whenever a rule gains a reference to a new document.

## Rules for this folder

- **Local copy, not a link, wherever possible.** The connection at a health
  centre is not guaranteed and the malaria guideline alone is over 30 MB. A rule
  may carry an `https://` link as well, but only as the fallback.
- **Nothing is served straight off disk.** The reference endpoint resolves the
  name against this folder and refuses anything with a `/` at the front or a
  `..` in it, so a path in the rule file can never reach outside this directory.
- **Put the edition in the file name.** When the guideline is replaced, the new
  file lands beside the old one, the rule is repointed, and the sign-off is
  redone — a rule approved against the 2022 edition has not been approved
  against the 2027 one.
- **No page extracts, no re-typed tables.** The document goes in whole. The
  moment a number is copied out of it into somewhere else, there are two
  versions of it and only one gets updated.
