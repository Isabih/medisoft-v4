// Project root URL, resolved from this script's own location (app/views/js/), so it works wherever Medisoft is installed.
var SEARCH_APP_ROOT = (document.currentScript && document.currentScript.src) ? new URL('../../../', document.currentScript.src).href : '';

const insuranceSelect = document.getElementById('insurance');
const searchInput = document.getElementById('searchInput');
const resultsDiv = document.getElementById('results');

let debounceTimer = null;

searchInput.addEventListener('input', () => {
  clearTimeout(debounceTimer);

  debounceTimer = setTimeout(() => {
    const insurance = insuranceSelect.value;
    const keyword = searchInput.value.trim();

    if (!insurance || keyword.length < 3) {
      resultsDiv.innerHTML = '';
      return;
    }

    fetch(
      `${SEARCH_APP_ROOT}app/api/patients/patient_search_api.php?insurance=${insurance}&keyword=${keyword}`
    )
      .then(res => res.json())
      .then(data => renderResults(data))
      .catch(err => {
        console.error(err);
        resultsDiv.innerHTML = `
          <div class="col-12">
            <div class="alert alert-danger">Failed to fetch patients</div>
          </div>`;
      });
  }, 350); // debounce
});


