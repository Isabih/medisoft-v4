// App root derived from this script's own URL (captured while it's still
// the currently-executing script) instead of a hardcoded install path, so
// the fetch below still resolves after the app is moved to a different
// vhost/directory. This file is included from pages at several different
// depths, so a fixed relative path wouldn't work for all of them.
const _searchJsAppRoot = (() => {
  const src = document.currentScript && document.currentScript.src;
  if (!src) return '';
  const path = new URL(src).pathname;
  const marker = '/app/views/js/search.js';
  const idx = path.indexOf(marker);
  return idx !== -1 ? path.substring(0, idx) : '';
})();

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
      `${_searchJsAppRoot}/app/api/patients/patient_search_api.php?insurance=${insurance}&keyword=${keyword}`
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


