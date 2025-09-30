<?php
$client_id = $_GET['client_id'] ?? null;
$service   = $_GET['service'] ?? 5;
$date      = $_GET['date'] ?? date('Y-m-d');
?>
<link rel="stylesheet" type="text/css" href="styles.css">
<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">

<style>
  .feedback {
    margin-top: 10px;
  }
  .loading {
    color: #007bff;
    font-style: italic;
  }
</style>

<div class="main-container">
  <div class="form-wrapper">
    <div class="header">
      <h1>PSUPPORTIVE CARE</h1>
    </div>

    <div class="form-container">
      <form id="supportiveCareForm" action="##" method="post">
        <!-- Hidden context (UNIQUE IDs) -->
        <input type="hidden" id="client_id_supportive_care" value="<?= htmlspecialchars($client_id ?? '') ?>">
        <input type="hidden" id="service_supportive_care" value="<?= htmlspecialchars($service ?? '') ?>">
        <input type="hidden" id="record_date_supportive_care" value="<?= htmlspecialchars($date ?? date('Y-m-d')) ?>">

        <div class="form-grid">
          <div class="form-group">
            <label class="radio-group-label">Pain relief (Y/N)</label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="pain_releif" value="Y" required> Yes</label>
              <label class="radio-option"><input type="radio" name="pain_releif" value="N" required> No</label>
            </div>
          </div>
          <div class="form-group">
            <label class="radio-group-label">Oral Fluid (Y/N)</label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="oral_fluid" value="Y" required> Yes</label>
              <label class="radio-option"><input type="radio" name="oral_fluid" value="N" required> No</label>
            </div>
          </div>

        </div>
      </form>

      <div id="feedback-supportive_care" class="mt-3"></div>

      <div class="border border-secondary mt-4 rounded p-3 bg-white shadow">
        <?php require __DIR__ . '/../app/views/manage_invoice.php'; ?>
      </div>
    </div>
  </div>
</div>

<script>
(function(){
  const form = document.getElementById("supportiveCareForm");
  const feedback = document.getElementById("feedback-supportive_care");
  let isLoading = false;

  function debounce(fn, wait=400){let t;return(...a)=>{clearTimeout(t);t=setTimeout(()=>fn(...a),wait)}}
  function show(msg,type="info"){feedback.innerHTML=`<div class="alert alert-${type}">${msg}</div>`;if(!msg.includes("Loading")){clearTimeout(show._t);show._t=setTimeout(()=>feedback.innerHTML="",3000)}}
  function toSqlDatetime(val){ if(!val) return null; return val.replace('T',' ')+':00'; }

  function getData(){
    const pain_releif = form.querySelector('input[name="pain_releif"]:checked');
    const oral_fluid = form.querySelector('input[name="oral_fluid"]:checked');
    const oxyUse    = form.querySelector('input[name="oxytocin_use"]:checked');
    return {
      client_id:  document.getElementById("client_id_supportive_care")?.value || "",
      service:    document.getElementById("service_supportive_care")?.value || null,
      // record_date: document.getElementById("record_date_supportive_care")?.value || null,  // ← REMOVED - PHP handles this automatically

      pain_releif: pain_releif ? pain_releif.value : null,     // Y/N
      oral_fluid: oral_fluid ? oral_fluid.value : null,     // Y/N
      prolonged_labour: prolonged ? prolonged.value : null,          // Y/N
      oxytocin_labour: oxyUse ? oxyUse.value : null,                  // Y/N
      delivery_datetime: toSqlDatetime(form.delivery_date.value)      // YYYY-MM-DD HH:MM:SS
      // Add later if you create inputs: delivery_mode, delivery_location, complications, episiotomy, provider, oxytocin_post_birth
    };
  }

  // Function to get client ID dynamically
  function getClientId() {
    // Method 1: Try to get from hidden input
    let client_id = document.getElementById("client_id_supportive_care")?.value;
    
    // Method 2: Try to get from URL parameters
    if (!client_id) {
      const urlParams = new URLSearchParams(window.location.search);
      client_id = urlParams.get('client_id');
    }
    
    // Method 3: Try to get from session storage (if you're storing it there)
    if (!client_id && typeof(Storage) !== "undefined") {
      client_id = sessionStorage.getItem('client_id');
    }
    
    // Method 4: Try to get from a global JavaScript variable (if set by PHP)
    if (!client_id && typeof window.CLIENT_ID !== 'undefined') {
      client_id = window.CLIENT_ID;
    }
    
    console.log("Client ID found:", client_id); // Debug log
    return client_id;
  }

  // Function to load existing data from API
  function loadExistingData() {
    const client_id = getClientId();
    
    if (!client_id) {
      console.warn("No client ID found - checking all possible sources");
      show("⚠️ No client ID available. Please ensure client ID is provided.", "warning");
      setTimeout(() => {
        document.getElementById("feedback-supportive_care").innerHTML = "";
      }, 3000);
      return;
    }

    isLoading = true;
    show("🔄 Loading existing data...", "info");

    // Use 'latest=1' to get the most recent record
    const apiUrl = base_url + `app/api/maternity/get_maternal_record.php?client_id=${encodeURIComponent(client_id)}&latest=1`;
    
    console.log("API URL:", apiUrl); // Debug log
    
    fetch(apiUrl, {
      method: "GET",
      headers: { "Content-Type": "application/json" }
    })
    .then(response => {
      console.log("Response status:", response.status); // Debug log
      console.log("Response headers:", response.headers); // Debug log
      
      if (!response.ok) {
        throw new Error(`HTTP error! status: ${response.status}`);
      }
      
      return response.text(); // Get as text first to see raw response
    })
    .then(text => {
      console.log("Raw response:", text); // Debug log
      
      try {
        const data = JSON.parse(text);
        console.log("Parsed data:", data);
        
        if (data.success && data.data && Object.keys(data.data).length > 0) {
          populateForm(data.data);
          show("Data loaded successfully", "success");
        } else {
          console.log("No data found or empty data object");
          show("No existing data found", "info");
        }
      } catch (parseError) {
        console.error("JSON parse error:", parseError);
        console.error("Raw text that failed to parse:", text);
        show("Invalid response from server", "danger");
      }
    })
    .catch(error => {
      console.error("Fetch error details:", error);
      console.error("Error message:", error.message);
      show("Could not load existing data: " + error.message, "warning");
    })
    .finally(() => {
      isLoading = false;
      // Clear the loading message after a short delay
      setTimeout(() => {
        const feedbackEl = document.getElementById("feedback-supportive_care");
        if (feedbackEl.innerHTML.includes("Loading") || feedbackEl.innerHTML.includes("loaded") || feedbackEl.innerHTML.includes("No existing")) {
          feedbackEl.innerHTML = "";
        }
      }, 3000);
    });
  }

  // Function to populate form with data
  function populateForm(data) {
    // Map API field names to form field names
    const fieldMap = {
      'pain_releif': 'pain_releif',
      'oral_fluid': 'oral_fluid',
      'prolonged_labour': 'prolonged_labour',
      'oxytocin_labour': 'oxytocin_use',
      'delivery_datetime': 'delivery_date'
    };

    // Populate regular input fields
    Object.entries(fieldMap).forEach(([apiField, formField]) => {
      if (data[apiField] !== null && data[apiField] !== undefined && data[apiField] !== '') {
        const element = form.querySelector(`[name="${formField}"]`);
        
        if (element) {
          if (element.type === 'radio') {
            // Handle radio buttons
            const radioButton = form.querySelector(`input[name="${formField}"][value="${data[apiField]}"]`);
            if (radioButton) {
              radioButton.checked = true;
            }
          } else if (formField === 'delivery_date') {
            // Handle datetime-local field - convert from SQL datetime to HTML datetime-local format
            if (data[apiField]) {
              const sqlDatetime = data[apiField];
              // Convert "YYYY-MM-DD HH:MM:SS" to "YYYY-MM-DDTHH:MM"
              const htmlDatetime = sqlDatetime.substring(0, 16).replace(' ', 'T');
              element.value = htmlDatetime;
            }
          } else {
            // Handle regular input fields
            element.value = data[apiField];
          }
        }
      }
    });
  }

  async function submit(){
    // Don't submit while loading existing data
    if (isLoading) {
      return;
    }

    const payload = getData();
    if(!payload.client_id) return show("❌ Client ID is required.","danger");

    try{
      const res = await fetch(base_url + "app/api/maternity/save_maternity_record.php",{
        method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify(payload)
      });
      const text = await res.text(); let json=null; try{json=JSON.parse(text)}catch{}
      if(!res.ok) return show(`❌ Server error (${res.status}). ${json?.message||text||"Unexpected response."}`,"danger");
      if(json?.success){show("✅ "+(json.message||"Saved."),"success")}else{show("❌ "+(json?.message||"Save failed."),"danger")}
    }catch(e){console.error(e);show("❌ Network error or CORS blocked.","danger")}
  }

  // Initialize form when page loads
  document.addEventListener("DOMContentLoaded", function () {
    // Load existing data first
    loadExistingData();

    // Set up auto-submit on field change with debouncing
    const debounced = debounce(submit,400);
    form.querySelectorAll("input, select").forEach(el=>el.addEventListener("change",debounced));
  });
})();
</script>