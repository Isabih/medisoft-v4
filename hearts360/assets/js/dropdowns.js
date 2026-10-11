/* =============================================================================
   dropdowns.js — Status filter dropdown
   ----------------------------------------------------------------------------- */

  // ===== Status filter dropdown =====
  function toggleStatusDropdown(e) {
    e.stopPropagation();
    document.getElementById('statusDropdown')?.classList.toggle('open');
  }

  document.querySelectorAll('#statusDropdown .dropdown-item').forEach(item => {
    item.addEventListener('click', e => {
      e.stopPropagation();

      const selectedValue = item.getAttribute('data-val') || 'All';
      const chipValue = item.getAttribute('data-chip') || selectedValue;

      document.querySelectorAll('#statusDropdown .dropdown-item').forEach(i =>
        i.classList.remove('selected')
      );
      item.classList.add('selected');

      document.getElementById('statusChipValue').textContent = chipValue;
      document.getElementById('statusDropdown').classList.remove('open');

      // Actually filter the Worklist table.
      if (typeof window.setWorklistStatusFilter === 'function') {
        window.setWorklistStatusFilter(selectedValue);
      }
    });
  });

  document.addEventListener('click', e => {
    if (!e.target.closest('.filter-wrap')) {
      document.getElementById('statusDropdown')?.classList.remove('open');
    }
  });
