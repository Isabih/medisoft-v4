# Future Backend API Development Tasks

## HIV Positive Auto-Select Logic in OPD

### Task Description
Implement automatic detection and handling of HIV-positive clients in the OPD and PrEP Management modules.

### Requirements
1. **Auto-detect HIV Status**
   - When a client is selected in OPD or PrEP Management, automatically check their HIV status from:
     - ART enrollment records
     - HIV testing records
     - Client profile data
   
2. **Auto-select HIV Positive Field**
   - If client is HIV-positive (enrolled in ART or tested positive):
     - Auto-select the HIV positive field in the form
     - Show warning message: "Client is HIV positive. Please enroll in ART service."
     - Hide all PrEP-specific fields (eligibility, screening, initiation, etc.)
     - Show only outcome fields (referral to ART, enrollment action)

3. **API Endpoints Needed**
   - `GET /api/clients/{id}/hiv-status` - Returns client's HIV status
     - Response format:
       ```json
       {
         "ok": true,
         "data": {
           "hivStatus": "positive|negative|unknown",
           "artEnrolled": true|false,
           "artEnrollmentDate": "YYYY-MM-DD",
           "lastHivTestDate": "YYYY-MM-DD",
           "lastHivTestResult": "positive|negative"
         }
       }
       ```

4. **Frontend Integration Points**
   - `WorkflowPage.jsx` - When client is selected in PrEP Management
   - `RegisterClient.jsx` - When registering in OPD
   - Any client selection component

### Implementation Steps
1. Create backend endpoint to check client HIV status
2. Query ART enrollment table and HIV testing table
3. Return aggregated HIV status information
4. Frontend: Call API on client selection
5. Frontend: Update form state based on HIV status
6. Frontend: Show/hide fields conditionally

### Database Tables Involved
- `art_enrollment` or equivalent ART table
- `hiv_testing` or HIV test results table
- `clients` table for basic info

### Priority
- High: Critical for proper HIV care workflow
- Impact: Ensures HIV-positive clients are not incorrectly enrolled in PrEP

---

## Location API Integration (COMPLETED)

### Status: ✅ COMPLETED
- Location dropdown now uses hivcare API endpoints instead of PHP files
- Updated RegisterClient.jsx to use `/api/location/districts`, `/api/location/sectors`, `/api/location/cells`, `/api/location/villages`
- Build completed and deployed

---

## Additional Backend Tasks

### Client Registration Enhancements
- [ ] Add API endpoint for client lookup from external systems
- [ ] Implement client deduplication logic
- [ ] Add client merging functionality for duplicates

### PrEP Management Backend Enhancements
- [ ] Add PrEP-specific client enrollment endpoint
- [ ] Implement PrEP eligibility scoring algorithm
- [ ] Add PrEP adherence tracking endpoints
- [ ] Create PrEP dispensing history API

### Reporting
- [ ] Implement Generic PrEP Form reporting endpoint
- [ ] Add PEPFAR CDC report generation for PrEP
- [ ] Create quarterly PrEP monitoring dashboard API

---

## Notes
- This document will be updated as new backend tasks are identified
- All API endpoints should follow existing hivcare API patterns
- Use proper error handling and validation
- Ensure data consistency across modules
