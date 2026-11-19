<?php
// care/sections/citizen-photo.php
// The citizen's photo (National ID Registry, looked up by NIDA, else UPID) in the top-right corner of the patient header.
// Included by each service's header file just before <div class="hz-patient-strip">; expects $data (patient row) and $hz_ini.
// care/js/care-modal.js moves the close button next to Patient History when the header carries .hz-has-photo.
if (empty($data)) return;
$hz_ini = $hz_ini ?? '';
?>
      <!-- 7 Nov 2026: the citizen's photo (National ID Registry, same lookup as the detail pages), shown at the right end of the strip once it loads -->
      <div class="hz-cphoto" id="hzCitizenPhoto"
           data-nida="<?= htmlspecialchars((string) ($data['nida'] ?? ''), ENT_QUOTES) ?>"
           data-upid="<?= htmlspecialchars((string) ($data['upid'] ?? ''), ENT_QUOTES) ?>">
        <span class="hz-cphoto-ph"><?= htmlspecialchars($hz_ini) ?></span>
        <img id="hzCitizenPhotoImg" alt="Citizen photo" title="Citizen photo (National ID Registry)" hidden>
      </div>
      <style>
        /* 7 Nov 2026: the photo owns the top-right corner of the header (where Patient History and the close button were);
           those two now sit just left of the photo, at the right end of the header */
        .hz-patient.hz-has-photo { position: relative; padding-right: 136px !important; }
        .hz-cphoto { position: absolute; top: 12px; right: 18px; bottom: 12px; width: 98px; border-radius: 10px; overflow: hidden; background: rgba(255,255,255,.14); border: 2px solid rgba(255,255,255,.55); display: flex; align-items: center; justify-content: center; }
        .hz-cphoto-ph { font-size: 28px; font-weight: 700; color: rgba(255,255,255,.8); }
        .hz-cphoto img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; display: block; }
        .hz-cphoto img[hidden] { display: none; }
        .hz-patient.hz-has-photo .hz-patient-side { margin-left: auto !important; margin-right: 0 !important; align-items: center; }
        .hz-care-head .hz-patient.hz-has-photo .hz-care-close { position: static; }
      </style>
      <script>
      (function () {
          var slot = document.getElementById('hzCitizenPhoto');
          if (!slot) return;
          if (slot.parentNode) slot.parentNode.classList.add('hz-has-photo');
          var rawNida = String(slot.getAttribute('data-nida') || '').trim();
          var nid = rawNida.replace(/\D/g, '');
          var upi = String(slot.getAttribute('data-upid') || '').trim();
          var attempts = [];
          if (nid.length === 16 && rawNida.toUpperCase().indexOf('TP') !== 0) attempts.push({ documentType: 'NID', documentNumber: nid });
          if (upi && upi.toUpperCase().indexOf('TP') !== 0 && upi.length >= 8) attempts.push({ documentType: 'UPI', documentNumber: upi });
          if (!attempts.length) return;
          function photoFrom(j) {
              var p = '';
              if (j && typeof j.photo === 'string') p = j.photo;
              else if (j && j.data && typeof j.data.photo === 'string') p = j.data.photo;
              else if (j && j.data && j.data.photo && j.data.photo[0] && j.data.photo[0].data) p = j.data.photo[0].data;
              return String(p || '').trim();
          }
          function pull(i) {
              if (i >= attempts.length) return;
              fetch('../app/views/forms/fetch_citizen.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(attempts[i]) })
                  .then(function (r) { return r.json(); })
                  .then(function (j) {
                      var p = photoFrom(j);
                      if (j && j.status === 'ok' && p) {
                          var im = document.getElementById('hzCitizenPhotoImg');
                          im.src = p.indexOf('data:') === 0 ? p : 'data:image/jpeg;base64,' + p;
                          im.hidden = false;
                          return;
                      }
                      pull(i + 1);
                  })
                  .catch(function () { pull(i + 1); });
          }
          pull(0);
      })();
      </script>
