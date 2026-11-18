# User Management & RHIE Staff Profiles — Guide

**Author:** La Paix  
**Date:** 2026-09-02  
**Scope:** `usercontrolx.php`, `users/`, database migration  
**Related:** [RHIE Transfer Workflow](./RHIE_TRANSFER_WORKFLOW.md) (doctor-details on transfer payloads)

---

## Overview

The **User Control Panel** was redesigned to capture and maintain staff profile data required for RHIE transfer Encounters — especially the `doctor-details` extension and referring provider on referrals.

**URL (local):** `http://localhost/hie/medisoft/usercontrolx.php`  
**Access:** Users with role `admin`, `titulaire`, or `accountant` only.

Legacy iframe layout (`tabs-userx.php` → `adduser.php` / `usermanagerx.php`) is replaced by a single standalone page using Bootstrap 5, summary cards, and RHIE-aware forms.

---

## What changed

| Before | After |
|--------|--------|
| Old table UI in `usermanagerx.php` | Modern table with search, RHIE badge, Edit modal |
| Basic create form in `adduser.php` | Create form with phone, email, license, qualification, specialty, gender |
| No RHIE field tracking | Summary cards: total users, nurses, doctors, license/phone/email counts |
| iframe tabs + Bootstrap 3 conflicts | Standalone page, Bootstrap 5 only |
| Only `contact` on some flows | Full profile stored on `users` table |

---

## Database

### Migration

Run once per facility database (after transfer migrations if deploying together):

```bash
# XAMPP example
/Applications/XAMPP/xamppfiles/bin/mysql -u root your_facility_db \
  < db/migrations/2026_09_02_users_rhie_profile.sql
```

### `users` table — RHIE columns

| Column | Type | Purpose | FHIR / clinical use |
|--------|------|---------|---------------------|
| `contact` | varchar(20) | Staff phone (07xxxxxxxx) | `doctor-details.phone`, referral caregiver contact |
| `email` | varchar(120) | Staff email | Administrative / future HIE use |
| `gender` | varchar(20) | `M` or `F` | Staff demographics |
| `license_number` | varchar(64) | Professional license | `doctor-details.license-number`, participant identifier |
| `qualification_code` | varchar(32) | e.g. MD, RN, BScN | `doctor-details.qualification` |
| `specialty_code` | varchar(64) | e.g. NEUROLOGY | `doctor-details.specialty` |

Columns `license_number`, `qualification_code`, and `specialty_code` were added in `2026_09_02_referral_hie_transfer_v2.sql`.  
Columns `email` and `gender` are added in `2026_09_02_users_rhie_profile.sql`.

Code detects missing columns gracefully; run migrations before production use.

---

## User interface

### Summary cards

Six cards at the top of the page:

| Card | Meaning |
|------|---------|
| Total Users | All rows in `users` |
| Nurses / Midwives | `post` in (`nurse`, `midwife`) |
| Doctors | `post` in (`doctor`, `dentist`) |
| With License | `license_number` not empty |
| With Phone | `contact` not empty |
| With Email | `email` not empty |

### Tab: New User

Creates a standard Medisoft user **and** optional RHIE profile fields in one step.

**Required:** Full name, role, username, password, confirm password  
**Optional (RHIE):** Phone, email, gender, license number, qualification, specialty

Phone must be 10 digits starting with `07` when provided (same rule as referral caregiver phone).

### Tab: Existing Users

- Search by name, username, or role  
- Table columns: #, Name, Role, Username, Phone, Email, License, Qualification, Gender, RHIE badge, Action  
- **RHIE badge** appears when license or phone is set  
- **Edit RHIE** opens a modal to update profile fields without changing password

### Tab: Verification Access

Legacy `veraccess.php` embedded in an iframe (unchanged behaviour).

---

## API endpoints

All endpoints require an authenticated session and role `admin`, `titulaire`, or `accountant`.

| Endpoint | Method | Purpose |
|----------|--------|---------|
| `users/api/summary.php` | GET | Summary card counts |
| `users/api/list.php` | GET | User list; optional `?q=` search |
| `users/api/create_user.php` | POST | Create user + RHIE fields |
| `users/api/update_rhie.php` | POST | Update RHIE profile for existing user |

### Create user (POST fields)

```
fullname, post, username, password, password_confirm
contact, email, gender, license_number, qualification_code, specialty_code
```

### Update RHIE profile (POST fields)

```
user_id (required)
contact, email, gender, license_number, qualification_code, specialty_code
```

---

## Link to transfer workflow

When a referral is saved:

1. **`recorded_by`** is set from the logged-in session user (`$_SESSION['user_id']`).
2. **`caregiver_id`** is the referring provider (defaults to logged-in user if not selected).
3. On upload, `GetFullTransferEncounterModel::getDoctorForTransfer()` uses the logged-in user profile first, merged with the caregiver when fields are missing.
4. `RhieFullTransferPayloadBuilder` emits:
   - Extension `doctor-details` (license, qualification, specialty, phone)  
   - `participant` with ATND type and license identifier  

**Referral form:** The modal pre-selects the logged-in provider, shows an **RHIE provider profile** preview, and **Update Phone Number** saves phone + license + qualification + specialty for the selected provider.

Ensure staff who create transfers have **phone** and **license** filled via User Control or the referral phone modal.

---

## Deployment checklist

1. Backup database  
2. Run migration:

   ```bash
   mysql -u root -p your_facility_db < db/migrations/2026_09_02_users_rhie_profile.sql
   mysql -u root -p your_facility_db < db/migrations/2026_09_02_referral_recorded_by.sql
   ```

   (Plus `2026_09_02_referral_hie_transfer_v2.sql` if not already applied — adds license/qualification/specialty on `users`.)

3. Deploy files:

   ```
   usercontrolx.php
   tabs-userx.php          (redirects to usercontrolx.php)
   users/models/UserRhieModel.php
   users/api/summary.php
   users/api/list.php
   users/api/create_user.php
   users/api/update_rhie.php
   users/css/user-control.css
   users/js/user-control.js
   db/migrations/2026_09_02_users_rhie_profile.sql
   ```

4. Open `usercontrolx.php` as admin/titulaire/accountant and verify cards, form, and table load.

---

## Troubleshooting

| Issue | Fix |
|-------|-----|
| Blank form or table | Hard refresh (Ctrl+F5). Page must load without old `head.php` Bootstrap 3. |
| Access denied | Log in as admin, titulaire, or accountant. |
| API 401 | Session expired — log in again. |
| Email/gender not saving | Run `2026_09_02_users_rhie_profile.sql`. |
| License not in transfer payload | Set license on user; ensure referral uses that `caregiver_id`. |
| `tabs-userx.php` old UI | File redirects to `usercontrolx.php`; update bookmarks. |

---

## Rollback

1. Restore previous `usercontrolx.php` and `users/` from backup/git.  
2. Optional — drop new columns only (data loss for email/gender):

   ```sql
   ALTER TABLE users DROP COLUMN email, DROP COLUMN gender;
   ```

   Do not drop `license_number` / `qualification_code` / `specialty_code` if transfer payloads depend on them.

---

## File reference

| File | Role |
|------|------|
| `usercontrolx.php` | Main UI (standalone Bootstrap 5 page) |
| `users/models/UserRhieModel.php` | Summary, list, create, update logic |
| `users/js/user-control.js` | Cards, table, modals, API calls |
| `users/css/user-control.css` | Layout, table, form styling |
| `transfert/models/ReferralModel.php` | `updateUserRhieProfile()` from referral phone modal |
| `rhie-local/models/GetFullTransferEncounterModel.php` | Reads doctor from `users` for payload |

---

## Legacy pages (still in repo, not primary UI)

| File | Status |
|------|--------|
| `adduser.php` | Superseded by New User tab |
| `usermanagerx.php` | Superseded by Existing Users tab |
| `tabs-userx.php` | Redirects to `usercontrolx.php` |

These remain for backward compatibility but should not be linked from new menus.
