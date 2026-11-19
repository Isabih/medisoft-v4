# Laboratory → diagnosis → treatment: a read-only aide-mémoire

12 Sep 2026. Asked for: a JSON of all possible lab results with the diagnoses they point to, conditioned on age, sex and weight, and a treatment suggestion drawn from the medicine list, referring to Rwandan protocols or WHO. Then corrected, the same day, on how it may reach the nurse:

> "we will not include the suggestions in selection boxes, it's just a section which shows some suggestions then the nurse will go and enter whatever he thinks, so the system is not responsible… on the suggestion we can add reference links which can be opened in a modal… it's like aide memoire"

That correction is now the shape of the thing, not a note on top of it. What follows is built to it.

Built: the **file format**, a **draft rule set of 12 rules bound to this site's real ids**, and a **validator that refuses to publish anything unsourced, unsigned, or without something the reader can open**. Not built, deliberately: the reader API and the UI. Nothing reaches a clinician until a clinician has signed the content off.

Files: `pcmi/data/lab-suggestions.schema.json`, `pcmi/data/lab-suggestions.json`, `pcmi/tools/validate_suggestions.php`, `pcmi/data/refs/README.md`.

## The one rule that shapes everything else

**Nothing in this file is an input.** The panel prints text beside the laboratory result and, under each line, a link to the document it came from. The nurse reads it, closes it, and types their own diagnosis and their own prescription into the host's own controls — the same controls, unchanged, whether the panel is there or not.

There is no Accept, no prefill, no pre-selected option, no field that arrives already filled. That is what makes the sentence "the system is not responsible" true rather than a disclaimer: a system that fills the box has made the choice, however easy it is to change afterwards, because the default is the choice for a nurse seeing forty patients. A system that prints a page from the guideline has not.

`diag_id` and `prod_id` are still in the file, and the validator still checks every one of them against this site's catalogue. Not so anything can be clicked — so that a line naming "Intestinal parasites" names a diagnosis that actually exists in this installation, instead of sending a nurse hunting through the list for something that isn't there, and so a printed line can be traced afterwards.

Three consequences, built into the format rather than left to discipline:

1. **Every rule names its source.** A rule with no source cannot be approved. There is a deliberate placeholder, `to-be-sourced`; the validator refuses to approve any rule still citing it.
2. **Every rule that is shown has been signed by a named person in a named role.** `status: "approved"` without a `review` block is an error, not a warning.
3. **Every rule that is shown can be opened and checked.** `approved` with no `references`, or with a reference that does not resolve, is an error. A prompt the reader cannot check for themselves is an instruction — which is the thing this panel is specifically not.

Only `approved` rules are ever served. The file ships with all 12 as `draft`, so switching it on today would show nothing at all. That is the intended resting state.

## The references, and why they are the point

Each rule may carry up to four references. A reference is a title, a page or section to open at, and **exactly one** of:

- `doc` — a file in `pcmi/data/refs/`, served by name through the endpoint, never by path. A leading `/` or a `..` is refused by the validator and by the reader. This is the preferred form: the connection at a health centre is not guaranteed, and the malaria guideline alone is over 30 MB.
- `url` — `https://` only, a stable publisher (RBC, MoH, WHO), offered as the fallback and as a normal new-tab link too, because many publishers refuse to be framed.

It opens in a modal over the consultation, so the visit is never navigated away from and nothing half-entered is lost. If the document cannot be reached, the modal says so; it does not show an empty box.

`pcmi/data/refs/README.md` lists the three files to drop in, under exactly the names the rules expect. **Until a file is there, the rule naming it cannot be approved** — the validator names the missing ones on every run. Today: 12 references, 11 of them local documents, 0 installed.

## What a rule looks like now

```json
{
  "id": "creatinine-high-on-metformin",
  "status": "draft",
  "kind": "avoid",
  "severity": "urgent",
  "title": "Creatinine above range and metformin on this visit",
  "when": {
    "result": { "test": { "panel": "renal" },
                "analyte": { "key": "Creat", "flagged": "H" } },
    "already_on_visit": { "prod_id_any": [66, 136] }
  },
  "references": [
    { "title": "Rwanda Standard Treatment Guidelines — diabetes, metformin and renal function",
      "source_key": "rw-stg-2022",
      "doc": "rwanda-standard-treatment-guidelines-2022.pdf",
      "page": "Endocrine — diabetes mellitus" }
  ],
  "source": "to-be-sourced"
}
```

`flagged: "H"` is the important detail: the rule fires on **the laboratory's own flag**, not on a threshold copied into this file. Normal stays defined once, in `laboratory/php/lab_panels.php`, where the biomedical staff maintain it. A rule that repeats a number gets a warning from the validator telling it to do this instead.

**Five kinds of rule**, and they are not equally valuable:

| kind | what it does | example |
|---|---|---|
| `avoid` | a safety interlock against something already on this visit | creatinine high while metformin is prescribed; ciprofloxacin on a pregnant patient |
| `check` | something to complete before deciding | blood sugar out of range — act during this visit |
| `consider` | a diagnosis worth thinking about | nitrite positive → consider UTI |
| `refer` | send onward | — |
| `note` | context only | which weight-banded ACT pack is stocked |

**`avoid` is where an EMR earns its keep**, and it survives the read-only rule completely intact — it was never going to fill a box anyway. It needs no diagnostic reasoning at all, only two facts already on the visit, and it catches the class of error that actually harms people. Four of the twelve seed rules are `avoid` or `check`.

**Conditioning on the patient** is in the format (`when.age`, `sex`, `weight_kg`, `pregnant`, `vitals`, `already_on_visit`) and the data is already on the visit: date of birth and sex on the patient, weight and the other vitals from triage, pregnancy from the visit's own radio. One deliberate asymmetry: **unknown is never treated as "no"**. A rule that needs a weight and has none does not fire, and says so.

**Treatment entries** are now plainly what they always should have been: text. They may only name a product this facility stocks, and must carry a dose as the guideline prints it, with its own source. A product without a dose is an error at approval — printing a drug name and leaving the dose to be guessed is a hazard whether or not there is a button beside it.

## The finding that settles the malaria question

I went looking for the current national malaria guideline to source the treatment rules. What I found changes the rule rather than filling it in.

**Rwanda runs Multiple First-Line Therapies.** The country is split into three blocks and each block's first-line ACT rotates annually. From the MFT Implementation Guide (RBC/MoH, 2025): Block A is Nyagatare, Gicumbi, Gatsibo, Gasabo, Nyarugenge, Kicukiro, Rwamagana, Kayonza, Bugesera; **Block B includes Ngoma** — this site — with Kirehe, Muhanga, Kamonyi, Ruhango, Nyanza, Nyamagabe, Huye, Nyaruguru, Gisagara; Block C is the west. The rotation reads: 2025-26 Block B on artemether–lumefantrine, **2026-27 Block B on dihydroartemisinin–piperaquine**, 2027-28 on artesunate–pyronaridine. Which is exactly why the pharmacy here holds Coartem and artesunate–pyronaridine side by side.

Two things follow.

1. **No rule in this file may ever name a first-line antimalarial.** The correct answer depends on the district and on the year, and it changes while the file sits on disk. The malaria rule now says only which weight-banded pack is on the shelf, and hands over the document that decides the rest. This is the read-only design earning itself back on its first real question: a prefilled Coartem suggestion would have been wrong at ZAZA from the 2026-27 rotation onward, and it would have looked exactly as authoritative as a right one.
2. **Somebody should confirm which ACT ZAZA is dispensing this quarter**, against the printed guide, and confirm when the rotation year turns. I read the block list and the rotation table out of the published PDF via a summariser, not page by page with the document in hand — good enough to know the rule must not hardcode a drug, not good enough to tell a pharmacy what to stock.

## Governance, and why the validator exists

`php pcmi/tools/validate_suggestions.php` checks, against the live tables:

- every `diag_id`, `prod_id` and `act_id` exists **here** (a rule aimed at another site's ids is worse than no rule);
- every panel and analyte key exists in the laboratory module's own definitions;
- every rule has a source that is in the file's source list;
- every reference has a title and exactly one of a local file or an `https` link, the local file is installed, and the path cannot escape `pcmi/data/refs`;
- every `approved` rule has a reviewer, a real source, a finished dose, and at least one reference that resolves.

Run today against the site catalogues: **12 rules, 12 draft, 0 errors, 11 warnings** — every warning being a guideline PDF not yet installed. Then deliberately broken — approved with the placeholder source, approved with no references at all, approved with a reference file that isn't installed, a reference naming both a file and a URL, one with no title, an `http` link, a bad `opens` value, an unknown source key, and a `doc` of `../../../etc/passwd` — and **all ten were caught and publication refused**. The gate was tested by trying to get past it, including the path escape.

## Two findings from the data, worth acting on regardless

1. **The FBC reference ranges are one adult range for every patient.** `lab_panels.php` gives Hb 12.0–17.0 g/dL for everybody, and its own comment says "adult reference range". So the `(H)`/`(L)` flags — the ones now highlighted on the consultation page — are wrong for children and for pregnant women, in the direction that matters (a pregnant woman at 11 g/dL is flagged the same as a man at 11). Age-, sex- and pregnancy-specific ranges belong in that file, and until they are there, no severity of anaemia is shown anywhere in this module. This is the first thing to fix, and it is in the laboratory module, not here.
2. **There is no iron or folate in the formulary** (143 products, checked). Any anaemia rule that suggested them would be naming something the pharmacy cannot dispense. That is exactly why treatment entries are bound to `prod_id`.

## What is needed before any of this is switched on

1. **A named clinician reviewer.** A medical officer or the head nurse, who signs each rule against the printed guideline. Their name and role go in the file. I cannot sign clinical content and neither can you.
2. **The three documents, as files in `pcmi/data/refs/`**, under the names in that folder's README: the Rwanda Standard Treatment Guidelines 2022, the Integrated Malaria Control Guidelines 2024, and the MFT Implementation Guide 2025. The rules are already pointed at them; installing the files is what turns the warnings off and makes approval possible.
3. **A decision on scope.** My recommendation: the five tests that are 93 % of orders — stool direct exam (1,062), urinalysis (797), blood thin smear (711), pregnancy test (194), capillary blood sugar (176) — and within those, `avoid` and `check` rules first. They are the most useful and the least contestable.

Then the reader (`api/lab_suggest.php`, serving only approved rules, evaluating `when` server-side) and the panel: a bordered section under the laboratory result and on the Diagnosis step, headed so it reads as a note and not as an answer, each line carrying its source and its links, a modal that opens the document at the cited page, and a dismiss that collapses the section for this visit. The audit row records that a rule was shown and whether its reference was opened — not whether it was "accepted", because there is nothing to accept. That way the rules can be judged later on whether anyone read them.
