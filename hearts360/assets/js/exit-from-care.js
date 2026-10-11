/**
 * Exit from Care Modal Handler
 * 
 * Manages the Exit from Care modal for marking patients as inactive.
 * Handles Drop Out, Died, Transfer Out, and Refuse Medication scenarios.
 * 
 * Updates both Hearts360 and Medisoft databases.
 */

(function () {
  'use strict';

  let initialized = false;

  function getExitElements() {
    return {
      exitBtn: document.getElementById('btn-exit-from-care'),
      exitModal: document.getElementById('exitCareModal'),
      exitForm: document.getElementById('exitCareForm'),
    };
  }

  function openExitCareModal() {
    const { exitModal, exitForm } = getExitElements();
    if (!exitModal || !exitForm) {
      console.warn('Exit from Care modal/form not found in DOM');
      return;
    }

    exitForm.reset();
    exitModal.style.display = 'flex';
    exitModal.style.justifyContent = 'center';
    exitModal.style.alignItems = 'center';

    setTimeout(function () {
      const reason = document.getElementById('exitReason');
      if (reason) reason.focus();
    }, 50);
  }

  // Initialize Exit from Care button handler when DOM is ready
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initExitFromCareHandler);
  } else {
    initExitFromCareHandler();
  }

  function initExitFromCareHandler() {
    if (initialized) return;

    const { exitBtn, exitModal, exitForm } = getExitElements();

    if (!exitModal || !exitForm) {
      console.warn('Exit from Care elements not found in DOM');
      return;
    }

    // Direct binding when button exists at init time.
    if (exitBtn) {
      exitBtn.addEventListener('click', function (e) {
        e.preventDefault();
        openExitCareModal();
      });
    }

    // Delegated fallback: works even if button is replaced/re-rendered later.
    document.addEventListener('click', function (e) {
      const btn = e.target && e.target.closest ? e.target.closest('#btn-exit-from-care') : null;
      if (!btn) return;
      e.preventDefault();
      openExitCareModal();
    }, true);

    // Handle form submission
    exitForm.addEventListener('submit', async function (e) {
      e.preventDefault();

      const exitReason = document.getElementById('exitReason').value.trim();
      const exitNotes = document.getElementById('exitNotes').value.trim();

      if (!exitReason) {
        alert('Please select an exit reason');
        return;
      }

      // Get current patient from window context
      const patient = window.currentCarePatient;
      if (!patient || !patient.id) {
        alert('Patient not found. Please open a patient first.');
        return;
      }

      // Show loading state
      const submitBtn = exitForm.querySelector('button[type="submit"]');
      const originalText = submitBtn.innerHTML;
      submitBtn.innerHTML = 'Exiting...';
      submitBtn.disabled = true;

      try {
        const response = await fetch('api/exit-from-care.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            patient_id: patient.id,
            exit_reason: exitReason,
            notes: exitNotes
          })
        });

        const data = await response.json();

        if (data.success === true) {
          // Success! Show confirmation and close modals
          alert(`✓ ${patient.name} successfully marked as exited.\n\nReason: ${exitReason.replace(/_/g, ' ')}\nExit Date: ${data.exit_date}`);

          // Close exit modal
          exitModal.style.display = 'none';

          // Close care modal
          if (typeof window.closeCareModal === 'function') {
            window.closeCareModal();
          }

          // Refresh worklist to remove exited patient
          if (typeof window.initWorklistData === 'function') {
            window.initWorklistData();
          }
        } else {
          window.ncdSaveFailed ? ncdSaveFailed('exit from care: ' + (data.message || 'failed')) : alert('Failed to exit patient from care.');
        }
      } catch (error) {
        console.error('Exit from care error:', error);
        window.ncdSaveFailed ? ncdSaveFailed('exit from care: ' + error.message) : alert('Failed to exit patient from care.');
      } finally {
        // Restore button state
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
      }
    });

    // Close modal on Escape key
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && exitModal.style.display !== 'none') {
        exitModal.style.display = 'none';
      }
    });

    // Close modal when clicking outside
    exitModal.addEventListener('click', function (e) {
      if (e.target === exitModal) {
        exitModal.style.display = 'none';
      }
    });

    initialized = true;
    console.log('✓ Exit from Care handler initialized');
  }

  // Export for testing
  window.openExitCareModal = openExitCareModal;
  window.initExitFromCareHandler = initExitFromCareHandler;
})();
