# NCD Screening Age Eligibility Requirements

## Updated: 2026-09-14

### Overview
The NCD screening module has been updated to enforce age-based eligibility criteria for blood pressure (BP) and blood sugar (BS) screening.

### Eligibility Criteria

| Category | Minimum Age | Measurements |
|----------|-------------|--------------|
| Male clients | 40 years | Blood Pressure, Blood Sugar |
| Female clients | 35 years | Blood Pressure, Blood Sugar |

### Screening Rules

✅ **ALLOWED for any age:**
- BMI (Body Mass Index)
- Waist Circumference
- SpO2 (Oxygen Saturation)
- Tobacco and alcohol history
- Chronic disease history
- Other biometric measurements

❌ **NOT ALLOWED if age requirement not met:**
- Blood Pressure screening
- Blood Sugar screening

### User Experience

1. **Registration/Patient Search**
   - User selects or registers a patient
   - Date of birth is captured automatically
   - Age is calculated from date of birth

2. **During Screening**
   - If attempting to enter BP or BS data for ineligible patients:
     - **Client-side validation** (instant feedback): "Age requirement not met. Only [sex] clients aged [min_age]+ years can be screened for blood pressure and blood sugar."
     - **Server-side validation** (security layer): Same message on API response

3. **Valid Scenarios**
   - Male 41+ years: ✅ Can perform BP/BS screening
   - Female 36+ years: ✅ Can perform BP/BS screening
   - Male 38 years: ❌ Cannot submit BP/BS data (but can record other vitals)
   - Female 32 years: ❌ Cannot submit BP/BS data (but can record other vitals)

### Technical Implementation

**Backend** (`api/screenings.php`):
- New function: `screening_meets_age_criteria()` 
- Validates age eligibility before accepting BP/BS data
- Returns HTTP 422 with error details for ineligible requests

**Frontend** (`assets/js/screening.js`):
- New function: `meetsAgeEligibility()`
- Validates on client before submission
- Provides real-time feedback to users

### API Response

When an ineligible patient attempts BP/BS screening:

```json
{
  "ok": false,
  "error": "Age requirement not met. Only female clients aged 35+ years can be screened for BP and blood sugar.",
  "patient_sex": "Female",
  "min_age_required": 35
}
HTTP Status: 422
```

### Service Applicability

This eligibility check applies to screening initiated from:
- OPD (Outpatient Department)
- NCD Clinic
- Community screening
- Outreach programs
- ANC (Antenatal Care)
- Family Planning
- Nutrition programs
- DHIS2 integration

All services that save vital signs follow the same age criteria.

### Notes

- Age is calculated from the patient's date of birth (DOB) at the time of screening
- Both client-side and server-side validation are enforced for security and UX
- Other vital measurements (BMI, WC, SpO2) are not age-restricted
- Eligibility can be re-checked anytime a patient is screened
