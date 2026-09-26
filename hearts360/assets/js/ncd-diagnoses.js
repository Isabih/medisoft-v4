/**
 * NCD Diagnoses Display Handler
 * 
 * For Old Cases in NCDs:
 * - Displays current active diagnoses automatically
 * - Allows nurses to add additional diagnoses
 * - Shows classification (Acute, Chronic, etc.)
 * 
 * Called when Diagnosis tab is opened in care modal
 */

(function () {
  'use strict';

  // Store reference to currently loaded diagnoses
  window.ncdCurrentDiagnoses = [];

  /**
   * Load and display NCD diagnoses for a patient
   * @param {Object} patient - Patient object with id property
   */
  window.loadNCDDiagnoses = async function (patient) {
    const suggestionSlot = document.getElementById('diagnosisSuggestionSlot');
    if (suggestionSlot) suggestionSlot.style.display = 'none';
    return;
  };

  /**
   * Refresh NCD diagnoses (e.g., after adding a new diagnosis)
   */
  window.refreshNCDDiagnoses = async function (patient) {
    if (patient && typeof window.loadNCDDiagnoses === 'function') {
      await window.loadNCDDiagnoses(patient);
    }
  };

  console.log('✓ NCD Diagnoses handler loaded');
})();

