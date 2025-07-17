<!-- ppfp_counselling.php -->
<form id="ppfpForm">
    <input type="hidden" name="client_id" id="client_id" value="294"> <!-- dynamically assigned -->

    <section class="questions">
        <div class="row">
            <div class="col-md-4">
                <details>
                    <summary>
                        PPFP Counselling<br>
                        <label>
                            yes <input type="radio" name="ppfp" value="1">
                        </label>
                        <label>
                            no <input type="radio" name="ppfp" value="0">
                        </label>
                        <br>
                    </summary>
                </details>
            </div>

            <div class="col-md-4">
                <details id="methodDetails" style="display:none;">
                    <summary>
                        <label>If Yes, select method:</label>
                        <select class="form-control" id="fp_method" name="fp_method">
                            <option value="">-- Select FP method --</option>
                            <option value="ip">IP</option>
                            <option value="pc">PC</option>
                            <option value="s">S</option>
                            <option value="i">I</option>
                            <option value="cm">CM</option>
                            <option value="cf">CF</option>
                            <option value="b">B</option>
                            <option value="a">A</option>
                            <option value="lam">LAM</option>
                            <option value="cl">CL</option>
                            <option value="m">M</option>
                            <option value="t">T</option>
                            <option value="v">V</option>
                        </select>
                    </summary>
                </details>
            </div>
        </div>
    </section>
</form>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const clientId = document.getElementById('client_id').value;
    const methodSelect = document.getElementById('fp_method');
    const methodDetails = document.getElementById('methodDetails');
    const ppfpRadios = document.querySelectorAll('input[name="ppfp"]');

    function autoSave(ppfpValue, fpMethod = '') {
        fetch('http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: new URLSearchParams({
                client_id: clientId,
                ppfp: ppfpValue,
                fp_method: fpMethod
            })
        })
        .then(response => response.json())
        .then(data => {
            console.log('Saved:', data);
        })
        .catch(error => console.error('Auto-save error:', error));
    }

    ppfpRadios.forEach(radio => {
        radio.addEventListener('change', () => {
            const selectedPPFP = radio.value;

            if (selectedPPFP === "1") {
                methodDetails.style.display = 'block';
            } else {
                methodDetails.style.display = 'none';
                methodSelect.value = "";
                autoSave(selectedPPFP, "");
            }
        });
    });

    methodSelect.addEventListener('change', () => {
        const selectedPPFP = document.querySelector('input[name="ppfp"]:checked')?.value;
        if (selectedPPFP === "1") {
            autoSave(selectedPPFP, methodSelect.value);
        }
    });
});
</script>
