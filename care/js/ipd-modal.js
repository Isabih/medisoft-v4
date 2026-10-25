/* Mounts the inpatient block into the existing Screening step. The step is labelled
   Inpatient only when opd-adult.php was opened with a matching ?ipd= admission. */
(function () {
    window.HZ_IPD_UI = {
        extend: function (pane) {
            var src = document.getElementById('hzIpdSource');
            if (!src || !window.HZ_IPD_APP) return;
            pane.textContent = '';
            while (src.firstChild) pane.appendChild(src.firstChild);
            window.HZ_IPD_APP.bind(pane);
        }
    };
})();
