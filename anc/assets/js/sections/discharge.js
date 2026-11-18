/* =============================================================================
   anc/assets/js/sections/discharge.js — the discharge form.
   Moved out of anc/sections/discharge.php on 7 Oct 2026 (code quality pass, phase 4): the 1 inline
   script block of the section, unchanged and in their order, loaded where the last one stood.
   Needs nothing from PHP.
   Relies on anc/assets/js/anc.js (ancSave / ancList / ancBindForm …) and jQuery, loaded earlier on cpn.php.
   ========================================================================== */
$(function(){
  ancGuardPatientDetails(()=>{});
  ancBindForm('form-discharge','anc_discharge');
  
  // After successful discharge save, reload to apply disabled state
  $('#form-discharge').on('submit', function(e){
    const originalHandler = $(this).data('submit-handler');
    setTimeout(function(){
      location.reload();
    }, 1500);
  });
});
