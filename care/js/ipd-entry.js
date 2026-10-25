/* After the existing hospitalisation order succeeds, open one inpatient admission.
   Loaded beside manage_orders.js. It does not change the order itself. */
(function () {
    var API = '../app/api/ipd/admission.php?action=open';

    function banner(form) {
        var box = document.getElementById('hzIpdHospBanner');
        if (!box) {
            box = document.createElement('div');
            box.id = 'hzIpdHospBanner';
            box.className = 'alert alert-info';
            if (form && form.parentNode) form.parentNode.insertBefore(box, form);
            else document.body.appendChild(box);
        }
        return box;
    }

    window.hzIpdAfterHospitalisation = function (response, code) {
        var id = response && (response.id_hosp || response.id);
        var form = document.getElementById('orderHospForm');
        var box = banner(form);
        if (!id) {
            box.textContent = 'The hospitalisation did not return an id, so no inpatient admission was opened.';
            return;
        }
        box.textContent = 'Opening the inpatient admission…';
        fetch(API, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ hospitals_id: id, patient_id: code })
        }).then(function (r) { return r.json(); }).then(function (d) {
            box.textContent = '';
            if (!d || d.status !== 'success' || !d.admission || !d.admission.id) {
                box.textContent = (d && (d.message || d.error)) || 'The inpatient admission was not opened.';
                return;
            }
            var link = document.createElement('a');
            link.href = '../care/ipd.php?admission=' + encodeURIComponent(d.admission.id);
            link.textContent = 'Open the ward page';
            box.appendChild(document.createTextNode('Inpatient admission ' + d.admission.id + ' is linked to this hospitalisation. '));
            box.appendChild(link);
            box.appendChild(document.createTextNode('. Assign a room and bed there. Sending this again does not create a second admission.'));
        }).catch(function () {
            box.textContent = 'The inpatient admission could not be reached. The hospitalisation order was still saved.';
        });
    };
})();
