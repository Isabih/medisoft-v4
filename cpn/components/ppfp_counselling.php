<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title></title>
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <style>
    .form-section {
      background: #f9f9f9;
      border: 1px solid #ddd;
      border-radius: 8px;
      padding: 15px;
    }

    .feedback {
      margin-top: 10px;
    }
  </style>
</head>

<body>

  <div class="container mt-4">
    <form id="ppfpForm">
      <!-- <input type="hidden" id="client_id" value="<?= htmlspecialchars($_GET['client_id' ?? '']) ?>"> -->

      <section class="form-section">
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
      <div id="feedback" class="feedback"></div>
    </form>
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', async function() {
      const form = document.getElementById('ppfpForm');
      const feedbackEl = document.getElementById('feedback');
      const methodDetails = document.getElementById('methodDetails');
      const clientId = document.getElementById('client_id').value;

 // Disable form if no client_id
  if (!clientId) {
    feedbackDiv.innerHTML = `<div class="alert alert-danger">❌ Missing client ID in URL.</div>`;
    form.querySelectorAll("input, select").forEach(el => el.disabled = true);
    return;
  }

      // 1️⃣ Prefill form data on load
      if (clientId) {
        try {
          const response = await fetch(`http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php?client_id=${clientId}`);
          const data = await response.json();

          if (data && data.success && data.data) {
            const saved = data.data;
            if (saved.ppfp !== undefined) {
              const radio = form.querySelector(`input[name="ppfp"][value="${saved.ppfp}"]`);
              if (radio) radio.checked = true;
              methodDetails.style.display = saved.ppfp === '1' ? 'block' : 'none';
            }

            if (saved.fp_method) {
              const fpMethodSelect = document.getElementById('fp_method');
              if (fpMethodSelect) fpMethodSelect.value = saved.fp_method;
            }
          }
        } catch (err) {
          console.error('Error fetching PPFP data:', err);
        }
      }

      // 2️⃣ Save data on change
      form.addEventListener('change', () => {
        const ppfp = form.querySelector('input[name="ppfp"]:checked')?.value;
        const fpMethod = document.getElementById('fp_method')?.value;

        if (!clientId || ppfp === undefined) return;

        methodDetails.style.display = ppfp === '1' ? 'block' : 'none';

        const payload = {
          client_id: clientId,
          ppfp
        };
        if (ppfp === '1') payload.fp_method = fpMethod;

        fetch('http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json'
            },
            body: JSON.stringify(payload)
          })
          .then(res => res.text())
          .then(text => {
            try {
              const data = JSON.parse(text);
              if (data.success) {
                showFeedback(`✅ ${data.message}`, 'success');
              } else {
                showFeedback(`❌ ${data.message}`, 'danger');
              }
            } catch (err) {
              console.error('Invalid JSON:', text);
              showFeedback('❌ Server returned invalid JSON.', 'warning');
            }
          })
          .catch(err => {
            console.error('Fetch error:', err);
            showFeedback('❌ Error submitting form. Try again.', 'danger');
          });
      });

      function showFeedback(message, type) {
        feedbackEl.innerHTML = `<div class="alert alert-${type}">${message}</div>`;
      }
    });
  </script>


</body>

</html>