<?php
require_once __DIR__ . '/../../../config/app_paths.php';

if (!function_exists('renderInsuranceOverlaysAndScripts')) {
  function renderInsuranceOverlaysAndScripts()
  {
?>
    <style>
      /* ===== modal positioning (center) ===== */
      #insuranceEligibilityModal,
      #mmiOtpModal {
        position: fixed !important;
        inset: 0 !important;
        width: 100% !important;
        height: 100% !important;
        overflow: auto !important;
        z-index: 20000 !important;
      }

      #insuranceEligibilityModal.modal.show,
      #mmiOtpModal.modal.show {
        display: block !important;
      }

      #insuranceEligibilityModal.modal.show .modal-dialog,
      #mmiOtpModal.modal.show .modal-dialog {
        position: fixed !important;
        left: 50% !important;
        top: 50% !important;
        right: auto !important;
        bottom: auto !important;
        float: none !important;
        margin: 0 !important;
        transform: translate(-50%, -50%) !important;
        width: min(95vw, 900px) !important;
        max-width: 900px !important;
      }

      #mmiOtpModal.modal.show .modal-dialog {
        width: min(95vw, 520px) !important;
        max-width: 520px !important;
      }

      #insuranceEligibilityModal .modal-content,
      #mmiOtpModal .modal-content {
        max-height: 90vh !important;
        overflow: hidden !important;
      }

      #insuranceEligibilityModal .modal-body {
        max-height: 70vh !important;
        overflow: auto !important;
      }

      .modal-backdrop {
        position: fixed !important;
        inset: 0 !important;
        width: 100vw !important;
        height: 100vh !important;
        z-index: 19999 !important;
      }

      /* ✅ SweetAlert must be above modal */
      .swal2-container {
        z-index: 30050 !important;
      }

      /* ===== cards UI ===== */
      .elig-section-title {
        font-weight: 700;
        margin: 10px 0 8px;
        display: flex;
        align-items: center;
        justify-content: space-between;
      }

      .elig-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 12px;
      }

      @media (min-width: 768px) {
        .elig-grid { grid-template-columns: 1fr 1fr; }
      }

      .elig-card {
        border: 1px solid rgba(0, 0, 0, .08);
        border-radius: 12px;
        padding: 12px;
        background: #fff;
        cursor: pointer;
        transition: transform .08s ease, box-shadow .08s ease;
      }

      .elig-card:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 18px rgba(0, 0, 0, .08);
      }

      .elig-topline {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 10px;
      }

      .elig-badge {
        display: inline-flex;
        align-items: center;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 12px;
        border: 1px solid rgba(0, 0, 0, .08);
        background: #f8f9fa;
        white-space: nowrap;
      }

      .elig-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 12px;
        border: 1px solid rgba(0, 0, 0, .08);
        background: #f8f9fa;
        white-space: nowrap;
      }

      .elig-pill.ok {
        background: rgba(25, 135, 84, .08);
        border-color: rgba(25, 135, 84, .25);
      }

      .elig-pill.no {
        background: rgba(220, 53, 69, .08);
        border-color: rgba(220, 53, 69, .25);
      }

      .elig-kv {
        display: grid;
        grid-template-columns: 130px 1fr;
        gap: 6px 10px;
        font-size: 13px;
        margin-top: 10px;
      }

      .elig-kv .k { color: #6c757d; }

      .elig-details {
        display: none;
        margin-top: 10px;
        border-top: 1px dashed rgba(0, 0, 0, .15);
        padding-top: 10px;
      }

      .elig-card.open .elig-details { display: block; }

      .mono {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono","Courier New", monospace;
      }

      /* ✅ OTP card look (not clickable) */
      .otp-card { cursor: default !important; }
      .otp-card:hover { transform: none !important; box-shadow: none !important; }
    </style>

    <!-- ✅ Eligibility Result Modal -->
    <div class="modal fade" id="insuranceEligibilityModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title text-primary">Eligibility Result</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body" id="eligibilityModalBody"></div>
        </div>
      </div>
    </div>

    <!-- (old) OTP modal kept but not used now -->
    <div class="modal fade" id="mmiOtpModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title text-primary">MMI OTP Verification</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <div class="mb-2 text-muted">Enter OTP sent to the patient phone number.</div>
            <input type="text" class="form-control" placeholder="Enter OTP" />
          </div>
        </div>
      </div>
    </div>

    <script>
      window.addEventListener('load', function() {
        const form = document.getElementById('eligibilityForm');
        const resetBtn = document.getElementById('elig_reset_btn');
        if (!form) return;

        // ✅ Ensure endpoints exist (fix: "OTP endpoint not found")
        window.API = window.API || {};
        window.API.insuranceEligibility = window.API.insuranceEligibility || <?= json_encode(app_href('app/api/insurance_eligibility.php')) ?>;
        window.API.otpVerification     = window.API.otpVerification     || <?= json_encode(app_href('app/api/otp_verification.php')) ?>;

        const eligibilityModalEl = document.getElementById('insuranceEligibilityModal');
        const eligibilityModalBody = document.getElementById('eligibilityModalBody');
        const otpModalEl = document.getElementById('mmiOtpModal');

        function ensureInBody(el) {
          if (!el) return;
          if (el.parentElement !== document.body) document.body.appendChild(el);
        }
        ensureInBody(eligibilityModalEl);
        ensureInBody(otpModalEl);

        const eligibilityModal = (eligibilityModalEl && window.bootstrap)
          ? new bootstrap.Modal(eligibilityModalEl)
          : null;

        // ✅ store MMI OTP context
        const otpContext = {
          insuranceType: '',
          identifier: '',
          fosaid: '',
          sendOTP: false
        };

        function escHtml(str) {
          return String(str ?? '').replace(/[&<>"']/g, (m) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
          }[m]));
        }
        function safeText(v) { return escHtml((v === null || v === undefined) ? '' : String(v)); }

        function pick(obj, keys, fallback = '') {
          for (const k of keys) {
            const v = obj?.[k];
            if (v !== undefined && v !== null && String(v).trim() !== '') return v;
          }
          return fallback;
        }

        function boolPill(isOk) {
          const ok = !!isOk;
          return `<span class="elig-pill ${ok ? 'ok' : 'no'}">${ok ? '✅' : '❌'} ${ok ? 'Eligible' : 'Not eligible'}</span>`;
        }

        function isMemberLike(m) {
          if (!m || typeof m !== 'object' || Array.isArray(m)) return false;
          const name = pick(m, ['fullName','names','name'], '');
          const id   = pick(m, ['documentNumber','nid','identifier','cardNumber','patientId','id'], '');
          const rel  = pick(m, ['relationship','relation','memberType','dependentType'], '');
          const hasEligibility = (m.isEligible !== undefined) || (m.eligible !== undefined) || (m.status !== undefined);
          return (!!name && (!!id || !!rel || hasEligibility));
        }

        function getMemberKey(m) {
          const pid = pick(m, ['patientId', 'patientID', 'id'], '');
          const doc = pick(m, ['documentNumber', 'nid', 'identifier', 'cardNumber'], '');
          return (pid || doc || JSON.stringify(m)).toLowerCase();
        }

        function deepFindMemberArrays(node, out, depth = 0) {
          if (!node || typeof node !== 'object' || depth > 6) return;
          for (const [k, v] of Object.entries(node)) {
            if (Array.isArray(v) && v.length) {
              const memberCount = v.filter(isMemberLike).length;
              if (memberCount > 0) out.push({ key: k, arr: v.filter(isMemberLike) });
            } else if (v && typeof v === 'object') {
              deepFindMemberArrays(v, out, depth + 1);
            }
          }
        }

        function scoreArray(key, arr) {
          const k = String(key || '').toLowerCase();
          let score = 0;
          if (k.includes('depend')) score += 6;
          if (k.includes('descend')) score += 6;
          if (k.includes('benef')) score += 4;
          if (k.includes('member')) score += 3;
          if (k.includes('family')) score += 3;
          if (k.includes('child')) score += 3;
          score += Math.min(arr.length, 5);
          return score;
        }

        function extractHouseholdAndDependents(resp) {
          const root = resp?.data ?? resp?.payload ?? resp?.result ?? null;

          let household = null;
          if (root && typeof root === 'object' && !Array.isArray(root)) {
            household =
              root?.principal ||
              root?.householdHead ||
              root?.primaryMember ||
              root?.head ||
              root;
          }

          const arrays = [];
          if (root && typeof root === 'object') deepFindMemberArrays(root, arrays, 0);
          arrays.sort((a, b) => scoreArray(b.key, b.arr) - scoreArray(a.key, a.arr));

          const merged = [];
          for (const item of arrays) {
            const sc = scoreArray(item.key, item.arr);
            if (sc >= 4) merged.push(...item.arr);
          }

          const seen = new Set();
          const dependents = [];
          const hKey = household ? getMemberKey(household) : '';
          if (hKey) seen.add(hKey);

          for (const d of merged) {
            const k = getMemberKey(d);
            if (!seen.has(k)) {
              seen.add(k);
              dependents.push(d);
            }
          }
          return { household, dependents };
        }

        function buildCard(member, roleLabel) {
          const fullName = pick(member, ['fullName', 'names', 'name'], 'Unknown name');
          const isEligible = pick(member, ['isEligible', 'eligible'], false);
          const status = pick(member, ['status', 'eligibilityStatus'], '');
          const gender = pick(member, ['gender', 'sex'], '');
          const dob = pick(member, ['dateOfBirth', 'dob'], '');
          const docNo = pick(member, ['documentNumber', 'nid', 'identifier', 'cardNumber'], '');
          const patientId = pick(member, ['patientId', 'patientID', 'id'], '');
          const start = pick(member, ['eligibilityStartDate', 'startDate'], '');
          const end = pick(member, ['eligibilityEndDate', 'endDate'], '');
          const relation = pick(member, ['relationship','relation','memberType','dependentType'], '');

          return `
            <div class="elig-card ${roleLabel === 'Household' ? 'open' : ''}">
              <div class="elig-topline">
                <div>
                  <div class="fw-semibold">${safeText(fullName)}</div>
                  <div class="text-muted small">
                    ${docNo ? `<span class="mono">${safeText(docNo)}</span>` : ''}
                    ${gender ? ` • ${safeText(gender)}` : ''}
                    ${dob ? ` • ${safeText(dob)}` : ''}
                    ${relation ? ` • ${safeText(relation)}` : ''}
                  </div>
                </div>

                <div class="text-end">
                  ${boolPill(isEligible)}
                  ${status ? `<div class="small text-muted mt-1">${safeText(status)}</div>` : ''}
                  ${roleLabel ? `<div class="elig-badge mt-2">${safeText(roleLabel)}</div>` : ''}
                </div>
              </div>

              <div class="elig-details">
                <div class="elig-kv">
                  ${patientId ? `<div class="k">Patient ID</div><div class="v mono">${safeText(patientId)}</div>` : ''}
                  ${docNo ? `<div class="k">Document No</div><div class="v mono">${safeText(docNo)}</div>` : ''}
                  ${relation ? `<div class="k">Relationship</div><div class="v">${safeText(relation)}</div>` : ''}
                  ${start ? `<div class="k">Start</div><div class="v">${safeText(start)}</div>` : ''}
                  ${end ? `<div class="k">End</div><div class="v">${safeText(end)}</div>` : ''}
                  ${(member?.isGovernmentSponsored !== undefined) ? `<div class="k">Gov Sponsored</div><div class="v">${safeText(member.isGovernmentSponsored)}</div>` : ''}
                </div>
              </div>

              <div class="small text-muted mt-2">Click to expand/collapse</div>
            </div>
          `;
        }

        // ✅ OTP UI card (right side)
        function buildOtpCard() {
          if (!(otpContext.insuranceType === 'mmi' && otpContext.sendOTP && otpContext.identifier && otpContext.fosaid)) return '';

          return `
            <div class="elig-card otp-card" data-no-toggle="1">
              <div class="fw-semibold mb-1">🔐 OTP Verification (MMI)</div>
              <div class="text-muted small mb-2">
                Enter OTP received on phone for ID:
                <span class="mono">${safeText(otpContext.identifier)}</span>
              </div>

              <div class="d-flex gap-2 flex-wrap align-items-center">
                <input
                  id="otpInlineInput"
                  type="tel"
                  inputmode="numeric"
                  autocomplete="one-time-code"
                  class="form-control"
                  style="max-width:220px"
                  placeholder="Enter OTP" />
                <button id="otpInlineVerifyBtn" type="button" class="btn btn-primary">Verify</button>
              </div>

              <div id="otpInlineResult" class="mt-3"></div>
              <div class="small text-muted mt-2">After verification, result will appear here.</div>
            </div>
          `;
        }

        function renderEligibilityCards(resp, title) {
          if (resp && typeof resp === 'object' && resp.raw) {
            return `
              <div class="mb-2"><strong>${safeText(title)}</strong></div>
              <div class="small text-muted mb-2">HTTP Status: ${safeText(resp.status ?? '')}</div>
              <pre class="bg-light border rounded p-2 mono" style="white-space:pre-wrap;">${safeText(resp.raw)}</pre>
            `;
          }

          const success = resp?.success !== false;
          const message = resp?.message || resp?.msg || '';
          const insuranceType = pick(resp, ['insuranceType', 'insurance', 'type'], otpContext.insuranceType);
          const identifier = pick(resp, ['identifier', 'documentNumber', 'nid', 'cardNumber'], otpContext.identifier);

          let html = `
            <div class="mb-2">
              <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                  <div class="fw-semibold">${safeText(title)}</div>
                  <div class="text-muted small">${safeText(message)}</div>
                </div>
                <div class="text-end small">
                  ${insuranceType ? `<div><span class="text-muted">Type:</span> <span class="fw-semibold">${safeText(insuranceType)}</span></div>` : ''}
                  ${identifier ? `<div><span class="text-muted">ID:</span> <span class="fw-semibold mono">${safeText(identifier)}</span></div>` : ''}
                </div>
              </div>
            </div>
          `;

          if (!success) {
            html += `
              <div class="alert alert-danger mb-0">
                <div class="fw-semibold">Request failed</div>
                <div class="small">${safeText(message || 'Unknown error')}</div>
              </div>
            `;
            return html;
          }

          const { household, dependents } = extractHouseholdAndDependents(resp);

          if (household) {
            html += `
              <div class="elig-section-title">
                <span>Household / Principal</span>
              </div>

              <div class="elig-grid">
                ${buildCard(household, 'Household')}
                ${buildOtpCard()}
              </div>
            `;
          } else {
            const otpCard = buildOtpCard();
            if (otpCard) {
              html += `
                <div class="elig-section-title"><span>OTP Verification</span></div>
                <div class="elig-grid">${otpCard}</div>
              `;
            }
          }

          if (dependents && dependents.length) {
            html += `
              <div class="elig-section-title mt-3">
                <span>Dependents</span>
                <span class="text-muted small">${dependents.length} member(s)</span>
              </div>
              <div class="elig-grid">
                ${dependents.map(d => buildCard(d, 'Dependent')).join('')}
              </div>
            `;
          } else {
            html += `
              <div class="alert alert-info mt-3 mb-0">
                No dependents were returned in the response.
              </div>
            `;
          }

          return html;
        }

        // ✅ POST JSON with TIMEOUT
        async function postJson(url, payload, opts = {}) {
          const timeoutMs = opts.timeoutMs ?? 35000;
          const controller = new AbortController();
          const timer = setTimeout(() => controller.abort(), timeoutMs);

          try {
            const res = await fetch(url, {
              method: 'POST',
              headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
              body: JSON.stringify(payload),
              credentials: 'same-origin',
              signal: controller.signal
            });

            const text = await res.text();
            const ct = (res.headers.get('content-type') || '').toLowerCase();
            const trimmed = (text || '').trim();

            if (ct.includes('application/json') || trimmed.startsWith('{') || trimmed.startsWith('[')) {
              try {
                return { ok: res.ok, status: res.status, json: JSON.parse(text) };
              } catch (e) {
                return { ok: res.ok, status: res.status, raw: text };
              }
            }

            return { ok: res.ok, status: res.status, raw: text };
          } finally {
            clearTimeout(timer);
          }
        }

        function wireCardsToggle() {
          const cards = eligibilityModalBody.querySelectorAll('.elig-card');
          cards.forEach(card => {
            if (card.getAttribute('data-no-toggle') === '1') return;
            card.addEventListener('click', function() {
              card.classList.toggle('open');
            });
          });
        }

        function wireOtpVerify() {
          const btn = eligibilityModalBody.querySelector('#otpInlineVerifyBtn');
          const input = eligibilityModalBody.querySelector('#otpInlineInput');
          const resultBox = eligibilityModalBody.querySelector('#otpInlineResult');

          if (!btn || !input) return;

          btn.onclick = null;

          btn.onclick = async function(e) {
            e.preventDefault();
            e.stopPropagation();

            if (btn.dataset.loading === '1') return;

            const otpCode = (input.value || '').trim();
            if (!otpCode) {
              Swal.fire('Missing OTP', 'Please enter OTP from your phone.', 'warning');
              return;
            }

            const endpoint = window.API?.otpVerification;
            if (!endpoint) {
              Swal.fire('Error', 'OTP endpoint not found. Set window.API.otpVerification', 'error');
              return;
            }

            const payload = {
              insuranceType: 'mmi',
              identifier: otpContext.identifier,
              otpCode,
              fosaid: otpContext.fosaid
            };

            try {
              btn.dataset.loading = '1';
              btn.disabled = true;

              if (resultBox) {
                resultBox.innerHTML = `
                  <div class="text-muted small">Verifying OTP...</div>
                  <div class="text-muted small mt-1">HTTP request is running (timeout 35s)</div>
                `;
              }

              const respWrap = await postJson(endpoint, payload, { timeoutMs: 35000 });

              if (respWrap.raw && !respWrap.json) {
                if (resultBox) {
                  resultBox.innerHTML = `
                    <div class="alert alert-warning mb-0">
                      <div class="fw-semibold">Non-JSON response</div>
                      <div class="small">HTTP ${safeText(respWrap.status)}</div>
                      <pre class="mono mt-2 mb-0" style="white-space:pre-wrap;">${safeText(respWrap.raw)}</pre>
                    </div>
                  `;
                }
                return;
              }

              const resp = respWrap.json || {};

              if (!respWrap.ok || resp?.success === false) {
                if (resultBox) {
                  resultBox.innerHTML = `
                    <div class="alert alert-danger mb-0">
                      <div class="fw-semibold">OTP verification failed</div>
                      <div class="small">HTTP ${safeText(respWrap.status)}</div>
                      <div class="small">${safeText(resp?.message || resp?.error || 'Unknown error')}</div>
                    </div>
                  `;
                }
                return;
              }

              if (resultBox) {
                resultBox.innerHTML = `
                  <div class="alert alert-success mb-0">
                    <div class="fw-semibold">OTP verified ✅</div>
                    <div class="small">${safeText(resp?.message || 'Verification successful')}</div>
                  </div>
                `;
              }

              if (resp?.data || resp?.result || resp?.payload) {
                eligibilityModalBody.innerHTML = renderEligibilityCards(resp, 'MMI Verification Result');
                wireCardsToggle();
                wireOtpVerify();
              }

            } catch (err) {
              const msg = (err?.name === 'AbortError')
                ? 'OTP verification timed out. RHIP may be slow or unreachable.'
                : (err?.message || 'OTP verification failed.');

              Swal.fire('Error', msg, 'error');
              if (resultBox) resultBox.innerHTML = `<div class="alert alert-danger mb-0">${safeText(msg)}</div>`;
            } finally {
              btn.dataset.loading = '0';
              btn.disabled = false;
            }
          };
        }

        function showResultInModal(title, data) {
          if (!eligibilityModal || !eligibilityModalBody) return;

          eligibilityModalBody.innerHTML = renderEligibilityCards(data, title);
          wireCardsToggle();
          wireOtpVerify();

          const otpField = eligibilityModalBody.querySelector('#otpInlineInput');
          if (otpField) setTimeout(() => otpField.focus(), 200);

          eligibilityModal.show();
        }

        function swalLoading(msg) {
          return Swal.fire({
            title: msg || 'Processing...',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading(),
          });
        }
        function swalClose() { try { Swal.close(); } catch (e) {} }

        resetBtn?.addEventListener('click', function() {
          form.reset();
          const otp = document.getElementById('elig_send_otp');
          if (otp) otp.checked = true;

          otpContext.insuranceType = '';
          otpContext.identifier = '';
          otpContext.fosaid = '';
          otpContext.sendOTP = false;
        });

        // ✅ Submit eligibility
        form.addEventListener('submit', async function(e) {
          e.preventDefault();

          const insuranceType = document.getElementById('elig_insurance_type').value;
          const identifier = (document.getElementById('elig_identifier').value || '').trim();
          const fosaid = (document.getElementById('elig_fosaid')?.value || '').trim();
          const sendOTP = !!document.getElementById('elig_send_otp')?.checked;

          if (!insuranceType || !identifier) {
            Swal.fire('Missing info', 'Please fill Insurance Type and Identifier.', 'warning');
            return;
          }
          if (!fosaid) {
            Swal.fire('FOSA not configured', 'This health center FOSA ID is missing in the system. Please configure it first.', 'error');
            return;
          }

          if (insuranceType === 'mmi' && sendOTP) {
            otpContext.insuranceType = 'mmi';
            otpContext.identifier = identifier;
            otpContext.fosaid = fosaid;
            otpContext.sendOTP = true;
          } else {
            otpContext.insuranceType = '';
            otpContext.identifier = '';
            otpContext.fosaid = '';
            otpContext.sendOTP = false;
          }

          const payload = { insuranceType, identifier, fosaid, sendOTP };

          try {
            swalLoading('Checking eligibility...');

            const endpoint = window.API?.insuranceEligibility;
            if (!endpoint) throw new Error('Eligibility endpoint not found. Set window.API.insuranceEligibility');

            const respWrap = await postJson(endpoint, payload, { timeoutMs: 45000 });
            swalClose();

            const resp = respWrap.json ? respWrap.json : { raw: respWrap.raw, status: respWrap.status };

            if (insuranceType === 'mmi' && sendOTP) {
              Swal.fire({
                icon: 'info',
                title: 'OTP',
                text: 'If you received OTP on phone, enter it on the right side and click Verify.',
                timer: 1600,
                showConfirmButton: false
              });
            }

            showResultInModal(`${insuranceType.toUpperCase()} Eligibility Result`, resp);

          } catch (err) {
            swalClose();
            Swal.fire('Error', err?.message || 'Failed to check eligibility.', 'error');
          }
        });

      });
    </script>
<?php
  }
}
?>
