# WARP.md

This file provides guidance to WARP (warp.dev) when working with code in this repository.

## Development Commands

### Database Setup
```bash
# Create MySQL database
mysql -u username -p -e "CREATE DATABASE openmrs_clients;"

# Import schema
mysql -u username -p openmrs_clients < database/schema.sql
```

### Local Development
```bash
# Start PHP built-in server for development
php -S localhost:8000

# Alternative with specific document root
php -S localhost:8000 -t .
```

### Testing Database Connection
```bash
# Test MySQL connection
mysql -u medisoft1 -p openmrs_clients -e "SELECT COUNT(*) FROM clients;"

# Test OpenMRS API connection (requires PHP)
php -r "require_once 'includes/OpenMRSApi.php'; $api = new OpenMRSApi(); var_dump($api->testConnection());"
```

## Architecture Overview

### Core Components

**OpenMRSApi.php** (`includes/`)
- Central API integration class for OpenMRS REST API
- Handles authentication, patient creation, location fetching
- Maps local data structure to OpenMRS patient format
- Key methods: `createPatient()`, `getLocations()`, `testConnection()`

**Database Layer** (`config/database.php`)
- PDO-based MySQL connection with prepared statements
- Dual-storage pattern: OpenMRS (primary) + local MySQL (backup)
- Two main tables: `clients` (patient data) and `openmrs_locations` (location cache)

**Form Processing Flow**
1. `index.php` - Renders form with location dropdown from OpenMRS
2. `process_registration.php` - Validates, creates OpenMRS patient, stores locally
3. Redirect back to `index.php` with success/error status

### Data Flow Architecture

**Registration Process:**
```
Form Submission → Validation → OpenMRS Patient Creation → Local Database Storage → Success Response
```

**Key Integration Points:**
- OpenMRS server at `http://197.243.95.96:8080/openmrs/`
- Local MySQL database `openmrs_clients`
- Location data synchronized from OpenMRS to local cache

### Configuration Management

**Database Config** (`config/database.php`)
- Connection constants: `DB_HOST`, `DB_USERNAME`, `DB_PASSWORD`, `DB_NAME`
- PDO configuration with error handling and UTF-8 support

**OpenMRS Config** (`includes/OpenMRSApi.php` constructor)
- Base URL, credentials hardcoded in class
- API endpoints: `/patient`, `/location`, `/patientidentifiertype`, `/session`

## Development Patterns

### Error Handling Strategy
- Server errors logged via `error_log()`
- User-facing errors passed through URL parameters
- Database failures caught with try-catch blocks
- OpenMRS API failures return structured error arrays

### Security Practices
- Input sanitization with `trim()` and validation
- SQL injection prevention via prepared statements  
- XSS protection with `htmlspecialchars()` on output
- CSRF protection not implemented (consider adding for production)

### Data Validation Pipeline
1. Server-side: Required field validation, email format, date validation
2. Client-side: Real-time validation with JavaScript (`assets/js/script.js`)
3. Database: Schema-level constraints and data types

### Patient Identifier Management
- Auto-generated Primary Care ID by OpenMRS
- UUID-based patient identification
- Local storage includes both OpenMRS UUID and Primary Care ID

## Common Development Tasks

### Adding New Patient Fields
1. Add field to form in `index.php`
2. Update validation in `process_registration.php`
3. Modify database schema (`database/schema.sql`)
4. Update `OpenMRSApi::formatPatientForOpenMRS()` method
5. Add client-side validation if needed (`assets/js/script.js`)

### Modifying OpenMRS Integration
- Patient data mapping in `OpenMRSApi::formatPatientForOpenMRS()`
- API endpoint calls in individual methods (`getLocations()`, `createPatient()`, etc.)
- Authentication handled in `makeRequest()` private method

### Database Schema Changes
- Update `database/schema.sql` for new installations
- Create migration scripts for existing databases
- Sync changes with OpenMRS attribute mappings

## Key Technical Considerations

### OpenMRS API Dependencies
- Requires specific identifier types (Primary Care ID)
- Location UUIDs must exist in OpenMRS for registration
- Patient attributes mapped to OpenMRS person attributes
- API version locked to `/ws/rest/v1`

### Local Database Synchronization
- Location data cached from OpenMRS on first use
- Patient data stored immediately after OpenMRS success
- No automated sync mechanism for location updates

### Frontend Architecture
- Vanilla JavaScript with progressive enhancement
- Form validation runs client-side then server-side
- Responsive CSS design in `assets/css/style.css`
- No frontend framework dependencies

## Environment Requirements
- PHP 7.4+ with cURL extension
- MySQL 5.7+ with UTF-8MB4 support
- Web server (Apache/Nginx) or PHP built-in server
- Network access to OpenMRS server
- Write permissions for error logging