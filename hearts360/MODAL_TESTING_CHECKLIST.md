# Quick Testing Checklist - Transfer Referral Modal

## Before Testing
- [ ] Clear browser cache (Ctrl+Shift+R or Cmd+Shift+R)
- [ ] Close and reopen the browser tab
- [ ] Make sure you're on localhost/hie/hearts360/index.html

## Test Steps

### 1. Open Patient Care Modal
- [ ] Navigate to a patient in the worklist
- [ ] Click to open the care modal
- [ ] Scroll to "Transfer & Referral" section

### 2. Test Modal Display
- [ ] Open DevTools (F12) and go to Console tab
- [ ] Change "Transfer type" dropdown to "Referral to hospital"
- [ ] **Expected**: Modal should appear with semi-transparent dark backdrop
- [ ] **Check Console**: Should see "Transfer type changed to: Referral to hospital - opening modal"

### 3. Verify Modal Content
- [ ] Modal title should say "Referral to Hospital"
- [ ] Form fields should be visible:
  - [ ] Referral Type dropdown
  - [ ] Referral Date field
  - [ ] Receiving Facility dropdown
  - [ ] Referral Reason dropdown
  - [ ] (Other fields as defined)
- [ ] Close button (×) should be visible in top right

### 4. Test Form Functionality (Optional)
- [ ] Try selecting values in dropdowns (fields might be empty if Medisoft endpoints aren't available - that's OK)
- [ ] Try entering text in text fields
- [ ] Observe patient ID is populated (check Console or inspect Form)

### 5. Test Modal Close
- [ ] Click Close button or × button
- [ ] **Expected**: Modal should disappear
- [ ] Background should be scrollable again
- [ ] **Check Console**: Should see "Referral modal closed" (if global function was called)

### 6. Test Escape Key (Bonus)
- [ ] Open modal again
- [ ] Press Escape key
- [ ] **Expected**: Modal should close

## If Modal Still Doesn't Show

### Debug Steps
1. **Check Console for Errors**
   - Are there any red error messages?
   - Write down the exact error

2. **Verify Elements Exist**
   - In Console, type: `document.getElementById('referralModal')`
   - Should return: `<div id="referralModal">`
   - If null, the modal HTML is missing

3. **Verify Dropdown**
   - In Console, type: `document.getElementById('transferType')`
   - Should return: `<select id="transferType">`
   - If null, the dropdown is missing

4. **Check Visibility**
   - In Console, type: `document.getElementById('referralModal').style.display`
   - Should show the display value after opening modal

5. **Check CSS**
   - In Console, type: `window.getComputedStyle(document.getElementById('referralModal')).display`
   - Should show 'block' when modal is open

## Common Issues & Solutions

| Issue | Solution |
|-------|----------|
| Modal doesn't appear | Hard refresh (Ctrl+Shift+R), check console for errors |
| Modal appears but can't see it | Check z-index, might be behind other elements |
| Dropdowns are empty | Medisoft endpoints may not be available, but modal should still work |
| Close button doesn't work | Check if Bootstrap is loaded, try pressing Escape |
| Modal stuck open | Hard refresh or check console for errors |

## What to Report If Issues Persist

When reporting issues, please provide:
1. **Browser**: Chrome, Firefox, Edge, etc.
2. **Error from Console**: Copy any red error messages
3. **Result of Debug Steps**: What did the console show?
4. **URL**: localhost or IP address used
5. **Screenshot**: Of the modal (or lack thereof)

---

**Last Updated**: 2024
**Files Modified**: assets/js/transfer_referral.js

---

# Testing Checklist - Exit from Care & NCD Diagnoses

## Exit from Care Feature

### Test Prerequisites
- [ ] Database migration 0058 has been run
- [ ] Patient exists in Hearts360 database
- [ ] Patient is marked as "Old Case"

### Test Steps

#### 1. Open Care Modal
- [ ] Navigate to Overview page and find a patient
- [ ] Click on patient to open care modal
- [ ] Modal should open with Overview tab active

#### 2. Locate Exit Button
- [ ] Look in the Overview tab header
- [ ] **Expected**: Red "Exit from Care" button should be visible next to "Next: Today"
- [ ] Button text: "Exit from Care"

#### 3. Open Exit Modal
- [ ] Click "Exit from Care" button
- [ ] **Expected**: Modal dialog opens with title "Exit Patient from Care"
- [ ] Modal has semi-transparent backdrop
- [ ] Modal contains exit reason dropdown

#### 4. Test Exit Reasons
- [ ] Click on "Exit Reason" dropdown
- [ ] **Expected**: Five options visible:
  - [ ] "Drop Out (Patient discontinued care)"
  - [ ] "Died (Patient deceased)"
  - [ ] "Transfer Out (Referred to another facility)"
  - [ ] "Refuse Medication (Patient non-compliant)"
  - [ ] "Other"
- [ ] Select each option to verify they're selectable

#### 5. Test Optional Notes
- [ ] Leave "Notes" field empty and click "Confirm Exit" → should work
- [ ] Enter text in "Notes" field (test with 50+ characters)
- [ ] Click "Confirm Exit" → notes should be saved

#### 6. Test Confirmation
- [ ] Select exit reason "Drop Out"
- [ ] Click "Confirm Exit" button
- [ ] **Expected**: Button shows "Exiting..." while processing
- [ ] Success alert appears: "✓ [Patient Name] successfully marked as exited"
- [ ] Alert shows selected reason and exit date/time

#### 7. Verify Database Update
- [ ] After confirmation, care modal closes
- [ ] Patient should disappear from active worklist
- [ ] Check database:
  ```sql
  SELECT id, full_name, is_active, exit_reason, exit_date FROM patients WHERE id = [patient_id];
  ```
- [ ] **Expected**: is_active = 0, exit_reason = "drop_out", exit_date = recent timestamp

#### 8. Test Error Cases
- [ ] Try clicking "Confirm Exit" without selecting a reason
  - [ ] Should show alert: "Please select an exit reason"
- [ ] Manually close modal mid-process
  - [ ] Modal should close cleanly
- [ ] Test with invalid patient
  - [ ] Should show error in alert

---

## NCD Diagnoses Display (Old Cases)

### Test Prerequisites
- [ ] Patient is marked as "Old Case"
- [ ] Patient has active NCD diagnoses in patient_conditions table
- [ ] api/ncd-diagnoses.php is accessible

### Test Steps

#### 1. Open Care Modal for Old Case
- [ ] Navigate to Overview and find an "Old Case" patient
- [ ] Click patient to open care modal
- [ ] **Expected**: Modal opens with Overview tab active

#### 2. Navigate to Diagnosis Tab
- [ ] Click on "Diagnosis" tab (Tab 6)
- [ ] **Wait for 1-2 seconds** for data to load
- [ ] **Expected**: Diagnoses should auto-load and display

#### 3. Verify Diagnosis Display
- [ ] Look for green header: "Classification: Acute — Current Active Diagnoses"
- [ ] Each diagnosis should show:
  - [ ] Diagnosis name (e.g., "Type 2 Diabetes Mellitus")
  - [ ] Diagnosis code (e.g., "E11")
  - [ ] Classification (e.g., "Endocrine", "Cardiovascular")
  - [ ] Control status badge (e.g., "Controlled" in green, "Uncontrolled" in red)
  - [ ] Diagnosed date

#### 4. Test Multiple Diagnoses
- [ ] If patient has multiple diagnoses (e.g., Diabetes + Hypertension):
  - [ ] All active diagnoses should display
  - [ ] Each diagnosis in separate card
  - [ ] Cards should be properly formatted

#### 5. Test Single Diagnosis
- [ ] If patient has only one diagnosis:
  - [ ] Diagnosis displays correctly
  - [ ] Formatting looks appropriate

#### 6. Test No Diagnoses
- [ ] If patient has no diagnoses:
  - [ ] Message displays: "No active NCD diagnoses"
  - [ ] No error messages

#### 7. Test Add Diagnosis Button
- [ ] Look for "+ Add Other Diagnosis" button at bottom
- [ ] Button should be visible and clickable
- [ ] Click button
  - [ ] Currently shows: "Add diagnosis form not yet implemented"
  - [ ] (This is expected for current phase)

#### 8. Verify Classifications
- [ ] Check that diagnosis codes map correctly to classifications:
  - [ ] E codes → "Endocrine"
  - [ ] I codes → "Cardiovascular"
  - [ ] J codes → "Respiratory"
  - [ ] K codes → "Gastrointestinal"
  - [ ] N codes → "Genitourinary"

#### 9. Test Control Status Colors
- [ ] Controlled diagnoses → Green badge
- [ ] Uncontrolled diagnoses → Red badge
- [ ] Unknown status → Gray badge

#### 10. Verify Auto-Load on Modal Open
- [ ] Close care modal
- [ ] Open care modal for same Old Case patient
- [ ] Navigate to Diagnosis tab
- [ ] **Expected**: Diagnoses auto-load again
- [ ] No manual refresh needed

#### 11. Test Error Cases
- [ ] Open care modal for patient with invalid/no patient_id
  - [ ] Should show error message
- [ ] Check browser Network tab:
  - [ ] GET request to api/ncd-diagnoses.php?patient_id=X
  - [ ] Response should be valid JSON

---

## Integration Tests

### Test Workflow: Exit and Diagnoses Together
- [ ] Open care modal for Old Case patient
- [ ] **Expected**: Diagnoses load automatically
- [ ] Click "Exit from Care" button
- [ ] **Expected**: Exit modal opens
- [ ] Select reason and confirm exit
- [ ] **Expected**: Care modal closes, patient removed from worklist

### Test Browser Console
- [ ] Open DevTools Console (F12)
- [ ] Open care modal
- [ ] **Expected Console Messages**:
  - [ ] ✓ Exit from Care handler initialized
  - [ ] ✓ NCD Diagnoses handler loaded
  - [ ] (Other normal messages)
- [ ] Check for any ERROR messages in red
  - [ ] **Expected**: No errors

### Test Responsive Design
- [ ] Resize browser window to test mobile view
- [ ] Exit button should remain visible and functional
- [ ] Exit modal should adapt to smaller screens
- [ ] Diagnosis cards should stack properly on mobile

---

## Performance Tests

- [ ] Diagnoses load in < 2 seconds
- [ ] Exit button response is instant
- [ ] No "lag" when clicking buttons
- [ ] Care modal remains responsive while loading diagnoses

---

## Database Query Tests

### Verify Correct Data Queried
```sql
-- Check if patient_conditions table has active diagnoses
SELECT pc.id, pc.patient_id, d.display_name, pc.status
FROM patient_conditions pc
JOIN ncd_conditions d ON pc.condition_id = d.id
WHERE pc.patient_id = [PATIENT_ID] AND pc.status = 'active';

-- Verify exit data is saved
SELECT id, full_name, is_active, exit_reason, exit_date
FROM patients
WHERE id = [PATIENT_ID] AND is_active = 0;
```

---

## Known Limitations & Notes

1. **Add Other Diagnosis** - Button shows "not yet implemented" (Phase 2 work)
2. **Medisoft Sync** - Exit reason syncs to Medisoft ncds table if available
3. **Re-enrollment** - Currently no UI to re-enroll exited patients (Phase 2 work)
4. **Bulk Exit** - Only exits one patient at a time (Phase 2 enhancement)

---

## What to Check If Tests Fail

| Issue | Check |
|-------|-------|
| Exit button missing | Clear cache (Ctrl+Shift+R), verify index.html loaded |
| Exit modal doesn't open | Check F12 Console for JavaScript errors |
| Diagnoses don't load | Check Network tab for api/ncd-diagnoses.php response |
| Database not updated | Verify migration 0058 ran successfully |
| Patient not removed from worklist | Hard refresh, verify is_active = 0 in database |
| Control status wrong color | Check patient_conditions.latest_control_status value |

---

## Test Report Template

Use this when reporting test results:

```
## Test Date: [DATE]
## Browser: [Chrome/Firefox/etc + version]
## URL: [localhost or IP]

### Exit from Care
- [ ] Button displays: PASS/FAIL
- [ ] Modal opens: PASS/FAIL
- [ ] Exit reason dropdown: PASS/FAIL
- [ ] Confirmation works: PASS/FAIL
- [ ] Patient removed from worklist: PASS/FAIL
- [ ] Database updated: PASS/FAIL

### NCD Diagnoses
- [ ] Diagnoses display: PASS/FAIL
- [ ] Classifications correct: PASS/FAIL
- [ ] Control status colors: PASS/FAIL
- [ ] Add button visible: PASS/FAIL

### Issues Found:
[List any failures or errors]

### Screenshots:
[Attach images if relevant]
```

---

**Last Updated**: July 13, 2026
