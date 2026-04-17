// Debug script to check network connectivity issues
// Add this to vaccination.php to debug the issue

console.log('=== ANC Network Debug ===');
console.log('Current URL:', window.location.href);
console.log('API Base:', ANC_API_BASE);
console.log('Patient ID:', ancGetPatientId());
console.log('Consultation ID:', ancGetConsultationId());

// Test API connectivity
function testAPIConnection() {
    console.log('Testing API connection...');
    
    $.get(ANC_API_BASE, {action: 'list', resource: 'anc_vaccinations', patient_id: 1})
        .done(function(resp) {
            console.log('✓ API connection successful:', resp);
        })
        .fail(function(xhr, status, error) {
            console.error('✗ API connection failed:', {
                status: xhr.status,
                statusText: xhr.statusText,
                responseText: xhr.responseText,
                error: error
            });
        });
}

// Call this function in vaccination.php
window.testAPIConnection = testAPIConnection;