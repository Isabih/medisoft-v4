// Network fix to ensure consistent API base URL resolution
// This ensures all ANC modules work the same way as followup

(function() {
    // Get the current script's directory to build relative paths
    const currentScript = document.currentScript || document.querySelector('script[src*="network_fix.js"]');
    let basePath = '../anc/api/anc_api.php';
    
    if (currentScript) {
        const scriptSrc = currentScript.src;
        const scriptDir = scriptSrc.substring(0, scriptSrc.lastIndexOf('/'));
        // Adjust path based on current location
        if (scriptDir.includes('/sections')) {
            basePath = '../api/anc_api.php';
        } else if (scriptDir.includes('/anc')) {
            basePath = './api/anc_api.php';
        }
    }
    
    // Override ANC_API_BASE to ensure consistent path resolution
    if (typeof window !== 'undefined') {
        window.ANC_API_BASE = basePath;
        console.log('Network fix applied. API Base set to:', basePath);
    }
})();

// Additional fix for AJAX requests to handle server IP issues
$(document).ajaxSend(function(event, xhr, settings) {
    // Log all AJAX requests for debugging
    console.log('AJAX Request:', settings.url, settings.data);
});

$(document).ajaxError(function(event, xhr, settings, error) {
    // Log AJAX errors for debugging
    console.error('AJAX Error:', {
        url: settings.url,
        status: xhr.status,
        error: error,
        response: xhr.responseText
    });
});