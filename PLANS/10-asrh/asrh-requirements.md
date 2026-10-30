# ASRH (Adolescent Sexual and Reproductive Health): requirements

29 Oct 2026. Source: photos of Rukara HC's two MoH paper registers (both "VERSION of 2019"), sent by Esther.
Companion files: `implementation-status.md` (what was built, where, how it was tested), `asrh_tables.sql` (the tables).

## 1. What was asked

> On `applications1x.php` add ASRH as a service. It should have a way to register in it and keep the information of
> the two registers (they are 2 different parts). We should be able to see the saved data in that service. Add the new
> tables if needed.

## 2. The two paper registers

### 2.1 ASRH IEC GROUP REGISTER: "ASRH IEC Session register"

Purpose (printed on the page): IEC activities promote awareness among young people and improve their knowledge of SRH.
*"This tool must be completed after each ASRH IEC group session."* **One row = one group session**, no names.

| Column | Type | Notes |
|---|---|---|
| Date | date | |
| Topic / subject | text | e.g. "True love and fake", "Physiology of reproductive organs"; often in Kinyarwanda |
| Provider's name | text | the person who led the session (not always a Medisoft user) |
| Number of **female** and estimated ages: 10-14 · 15-19 · 20-24 | 3 counts | |
| Number of **male** and estimated ages: 10-14 · 15-19 · 20-24 | 3 counts | |
| Key comments for improvement | text | often blank |

### 2.2 ASRH INDIVIDUAL COUNSELLING REGISTER

*"Counselling is a conversation which must allow a person to talk about her/himself… This tool must be completed
during the one to one counselling session."* **One row = one person counselled.**

| Column | Type | Notes |
|---|---|---|
| Date | date | |
| N° | number | restarts each month on paper (a "NOVEMBER" heading, then 1, 2, 3…): **computed**, not stored |
| Names | text | |
| Age | years | young people, 10-24 (ages 16-20 seen on the sample page) |
| Sex | M / F | |
| 1 = In school; 2 = Out of school | 1 / 2 | |
| Address: Sector · Cell · Village | text | |
| Main reason of visit | text | e.g. dysmenorrhoea, fear of pregnancy after sexual intercourse, menstrual cycle |
| Action taken | text | counselling, information on the menstrual cycle, referral… |

## 3. What already existed in the code (29 Oct 2026)

| Item | State |
|---|---|
| `services` row **19 = ASRH** | `db/migrations/2026_10_21_service_asrh.sql` (present on the dev DB) |
| Routing of service 19 | adult queue: `care/worklist.php?service=19` → `opd/opd-adult.php` (`HZ_ADULT_PAGE_SERVICES`, `app/views/complete_token.php`) |
| Launcher | icon, colour and description for "ASRH" in `applications1x.php`, but **no tile** |
| Registers | none |

## 4. Decisions

| # | Decision | Why |
|---|---|---|
| A1 | Two module tables, `asrh_iec_session` and `asrh_counselling`, created by the shared migration runner (module `asrh`, prefix `asrh_`) | house rule: modules own only prefixed tables, no FK into host tables, migrations ship with the code |
| A2 | The launcher tile opens **`care/asrh.php`** (the registers), with `?service=<ASRH id>` so the waiting badge counts the queue | the registers are the new part; the queue/consultation is already reachable from the page and the sidebar |
| A3 | Counselling may be **linked** to a registered patient (search, or "Record counselling" from today's ASRH queue), but does not have to be | many young people are counselled without registering at reception |
| A4 | Age accepted 5-60, **warned** outside 10-24 | the register is for 10-24, but blocking a real entry is worse than flagging it |
| A5 | IEC participants: at least one, each count 0-5000; date not in the future | |
| A6 | Soft delete only (`deleted`, `deleted_at`, `deleted_by`) | house rule |
| A7 | Write roles: doctor, nurse, midwife, counsellor, admin, titulaire (`AsrhAccess`) | same list as Nutrition, plus `counsellor`; **pending confirmation** |
| A8 | HMIS ASRH format not given → monthly report = totals by sex × age band (and in/out of school), printable with both registers | |
