<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PCMI Red Report</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: #f4f7fb;
            color: #1f2937;
            font-size: 14px;
        }

        .page-header {
            background: linear-gradient(135deg, #0d6efd, #0b5ed7);
            color: #fff;
            border-radius: 18px;
            padding: 24px;
            box-shadow: 0 10px 30px rgba(13, 110, 253, 0.18);
        }

        .card-soft {
            border: 0;
            border-radius: 18px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
        }

        .table-responsive {
            max-height: 75vh;
            overflow: auto;
            border-radius: 14px;
        }

        table {
            min-width: 2400px;
            font-size: 12px;
        }

        thead th {
            position: sticky;
            top: 0;
            z-index: 5;
            background: #0d6efd !important;
            color: #fff !important;
            text-align: center;
            vertical-align: middle;
            white-space: nowrap;
        }

        td, th {
            vertical-align: top !important;
        }

        .cell-block {
            line-height: 1.45;
        }

        .section-title {
            font-weight: 700;
            color: #0d6efd;
            margin-bottom: 6px;
        }

        .muted-line {
            color: #6b7280;
        }

        .yes {
            color: #198754;
            font-weight: 700;
        }

        .no {
            color: #dc3545;
            font-weight: 700;
        }

        .toolbar .form-control,
        .toolbar .btn {
            border-radius: 12px;
        }

        .badge-soft {
            background: #e8f1ff;
            color: #0d6efd;
            border: 1px solid #cfe2ff;
        }

        .loader-wrap {
            padding: 40px 0;
            text-align: center;
        }

        pre.error-pre {
            white-space: pre-wrap;
            word-break: break-word;
            font-size: 12px;
            margin: 0;
        }

        @media print {
            .no-print {
                display: none !important;
            }

            body {
                background: #fff;
            }

            .card-soft,
            .page-header {
                box-shadow: none;
            }
        }
    </style>
</head>
<body>
<div class="container-fluid py-4">

    <div class="page-header mb-4">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
            <div>
                <h2 class="mb-1">PCMI Red Register</h2>
                <div class="opacity-75">Registre des Consultations Externes</div>
            </div>
            <div class="d-flex flex-wrap gap-2 no-print">
                <button class="btn btn-light fw-semibold" onclick="window.print()">Print</button>
                <button class="btn btn-warning fw-semibold" id="reloadBtn">Reload</button>
            </div>
        </div>
    </div>

    <div class="card card-soft mb-4 no-print">
        <div class="card-body toolbar">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Date From</label>
                    <input type="date" id="dateFrom" class="form-control">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Date To</label>
                    <input type="date" id="dateTo" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Search</label>
                    <input
                        type="text"
                        id="searchInput"
                        class="form-control"
                        placeholder="Search by code, beneficiary, parent, date..."
                    >
                </div>
                <div class="col-md-2 d-grid">
                    <label class="form-label fw-semibold">&nbsp;</label>
                    <button class="btn btn-primary fw-semibold" id="filterBtn">Load Report</button>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex flex-wrap gap-2 mb-3">
        <span class="badge rounded-pill badge-soft px-3 py-2" id="rowCountBadge">Rows: 0</span>
        <span class="badge rounded-pill badge-soft px-3 py-2" id="filterStateBadge">No filters applied</span>
    </div>

    <div class="card card-soft">
        <div class="card-body">
            <div id="loader" class="loader-wrap d-none">
                <div class="spinner-border text-primary" role="status"></div>
                <div class="mt-3 text-muted">Loading report...</div>
            </div>

            <div id="errorBox" class="alert alert-danger d-none"></div>

            <div class="table-responsive d-none" id="tableWrap">
                <table class="table table-bordered table-hover align-middle mb-0" id="reportTable">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Code</th>
                        <th>Visit Date</th>
                        <th>Patient</th>
                        <th>Measurements</th>
                        <th>NC / AC</th>
                        <th>Plaintes</th>
                        <th>Danger Signs</th>
                        <th>Diarrhée</th>
                        <th>Alimentation / Poids</th>
                        <th>VIH / SIDA</th>
                        <th>Vaccination</th>
                        <th>Autres problèmes</th>
                        <th>Traitement</th>
                        <th>Conseiller la mère</th>
                        <th>Quand revenir immédiatement</th>
                        <th>Réfère à</th>
                        <th>Suivi</th>
                        <th>Prestataire</th>
                    </tr>
                    </thead>
                    <tbody id="reportBody"></tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<script>
    //direct path to the API endpoint (api located in app/api/reports/pcmi_red_api.php)
    const API_URL = "../../api/reports/pcmi_red_api.php";

    let rawRows = [];

    const loader = document.getElementById("loader");
    const errorBox = document.getElementById("errorBox");
    const tableWrap = document.getElementById("tableWrap");
    const reportBody = document.getElementById("reportBody");
    const rowCountBadge = document.getElementById("rowCountBadge");
    const filterStateBadge = document.getElementById("filterStateBadge");
    const searchInput = document.getElementById("searchInput");

    function escapeHtml(value) {
        if (value === null || value === undefined) return "";
        return String(value)
            .replaceAll("&", "&amp;")
            .replaceAll("<", "&lt;")
            .replaceAll(">", "&gt;")
            .replaceAll('"', "&quot;")
            .replaceAll("'", "&#039;");
    }

    function yesNo(value) {
        return value
            ? '<span class="yes">✓ Yes</span>'
            : '<span class="no">✗ No</span>';
    }

    function sexLabel(value) {
        if (String(value) === "1") return "Male";
        if (String(value) === "2") return "Female";
        return value ?? "";
    }

    function line(label, value) {
        return `<div>${label ? `<strong>${escapeHtml(label)}:</strong> ` : ""}${value ?? ""}</div>`;
    }

    function medList(medicines) {
        if (!medicines || !medicines.length) return '<span class="muted-line">No medicine</span>';

        return medicines.map((med, index) => {
            const name = escapeHtml(med.medicine_name ?? "");
            const posologie = escapeHtml(med.posologie ?? "");
            return `<div>${index + 1}. ${name}${posologie ? ` <span class="text-danger fw-bold">(${posologie})</span>` : ""}</div>`;
        }).join("");
    }

    function renderDangerSigns(danger) {
        if (!danger) return "";

        return `
            <div class="cell-block">
                <div>${yesNo(danger.incapacite_de_se_nourrir)} Incapacité de se nourrir</div>
                <div>${yesNo(danger.convulsion)} Convulsion</div>
                <div><strong>Fréquence respiratoire:</strong> ${escapeHtml(danger.frequence_respiratoire ?? "")}</div>
                <div>${yesNo(danger.respiration_rapide)} Respiration rapide</div>
                <div>${yesNo(danger.tirage_sous_costal_grave)} Tirage sous-costal grave</div>
                <div>${yesNo(danger.battements_ailes_nez)} Battements ailes du nez</div>
                <div>${yesNo(danger.geignements)} Geignements</div>
                <div>${yesNo(danger.fontanelle_bombee)} Fontanelle bombée</div>
                <div>${yesNo(danger.pus_oreille)} Pus oreille</div>
                <div>${yesNo(danger.rougeur_ombilicale)} Rougeur ombilicale</div>
                <div>${yesNo(danger.temperature_anormale)} Température anormale</div>
                <div>${yesNo(danger.pustules_cutanees)} Pustules cutanées</div>
                <div>${yesNo(danger.lethargique_ou_inconscient)} Léthargique / inconscient</div>
                <div>${yesNo(danger.mouvements_inferieurs_normale)} Mouvement inférieur à la normale</div>
                <hr class="my-2">
                <div>${yesNo(danger.classification?.infection_bacterienne_grave_ou_maladie_grave)} Infection bactérienne grave / maladie grave</div>
                <div>${yesNo(danger.classification?.infection_bacterienne_locale)} Infection bactérienne locale</div>
                <div>${yesNo(danger.classification?.infection_bacterienne_peu_probable)} Infection bactérienne peu probable</div>
            </div>
        `;
    }

    function renderDiarrhee(diarrhee) {
        if (!diarrhee) return "";

        return `
            <div class="cell-block">
                <div>${yesNo(diarrhee.has_diarrhee)} Diarrhée</div>
                <div><strong>Jours:</strong> ${escapeHtml(diarrhee.jours ?? "")}</div>
                <div>${yesNo(diarrhee.plus_de_14_jours)} 14 jours ou plus</div>
                <div>${yesNo(diarrhee.sang_dans_les_selles)} Sang dans les selles</div>
                <div>${yesNo(diarrhee.lethargique_ou_inconscient)} Léthargique / inconscient</div>
                <div>${yesNo(diarrhee.agite_irritable)} Agité / irritable</div>
                <div>${yesNo(diarrhee.yeux_enfonces)} Yeux enfoncés</div>
                <div>${yesNo(diarrhee.boit_avidement)} Boit avidement</div>
                <div>${yesNo(diarrhee.pli_cutane_tres_lent)} Pli cutané très lent</div>
                <div>${yesNo(diarrhee.pli_cutane_lent)} Pli cutané lent</div>
                <hr class="my-2">
                <div>${yesNo(diarrhee.classification?.deshydratation_severe)} Déshydratation sévère</div>
                <div>${yesNo(diarrhee.classification?.signes_evidents_deshydratation)} Signes évidents de déshydratation</div>
                <div>${yesNo(diarrhee.classification?.pas_de_deshydratation)} Pas de déshydratation</div>
                <div>${yesNo(diarrhee.classification?.diarrhee_persistante_grave)} Diarrhée persistante grave</div>
                <div>${yesNo(diarrhee.classification?.diarrhee_sanglante)} Diarrhée sanglante</div>
            </div>
        `;
    }

    function renderAlimentation(alimentation) {
        if (!alimentation) return "";

        return `
            <div class="cell-block">
                <div><strong>Tétées / 24h:</strong> ${escapeHtml(alimentation.tetees_24h ?? "")}</div>
                <div>${yesNo(alimentation.allaitement_moins_8_fois)} Allaitement moins de 8 fois / jour</div>
                <div>${yesNo(alimentation.autres_aliments_ou_liquides)} Reçoit d'autres aliments / liquides</div>
                <div>${yesNo(alimentation.poids_faible_pour_age)} Poids faible pour l'âge</div>
                <div>${yesNo(alimentation.lesions_buccales_muguet)} Muguet</div>
                <hr class="my-2">
                <div>${yesNo(alimentation.classification?.infection_bacterienne_grave_ou_maladie_grave)} Infection grave / maladie grave</div>
                <div>${yesNo(alimentation.classification?.probleme_alimentation_et_poids_faible)} Problème alimentation / poids faible</div>
                <div>${yesNo(alimentation.classification?.pas_de_probleme_alimentation_pas_poids_faible)} Pas de problème alimentation / pas de poids faible</div>
                <hr class="my-2">
                <div class="section-title">Prise de sein</div>
                <div>${yesNo(alimentation.prise_de_sein?.menton_touche_sein)} Menton touche le sein</div>
                <div>${yesNo(alimentation.prise_de_sein?.bouche_grandement_ouverte)} Bouche grandement ouverte</div>
                <div>${yesNo(alimentation.prise_de_sein?.levre_inferieure_eversee)} Lèvre inférieure éversée</div>
                <div>${yesNo(alimentation.prise_de_sein?.areole_plus_visible_au_dessus)} Aréole visible au-dessus</div>
                <div>${yesNo(alimentation.prise_de_sein?.bonne)} Bonne</div>
                <div>${yesNo(alimentation.prise_de_sein?.mauvaise)} Mauvaise</div>
                <div>${yesNo(alimentation.prise_de_sein?.pas_du_tout)} Pas du tout</div>
                <hr class="my-2">
                <div class="section-title">Succion</div>
                <div>${yesNo(alimentation.succion?.efficace)} Efficace</div>
                <div>${yesNo(alimentation.succion?.non_efficace)} Non efficace</div>
                <div>${yesNo(alimentation.succion?.pas_du_tout)} Pas du tout</div>
            </div>
        `;
    }

    function renderVih(vih) {
        if (!vih) return "";

        return `
            <div class="cell-block">
                <div>${yesNo(vih.pcr_confirmation_positive)} PCR confirmation positive</div>
                <div>${yesNo(vih.serologie_mere_ou_pere_positive)} Sérologie mère / père positive</div>
                <div>${yesNo(vih.pcr_ou_serologie_nourrisson_positive)} PCR / sérologie nourrisson positive</div>
                <div>${yesNo(vih.serologie_parents_inconnue)} Sérologie parents inconnue</div>
                <div>${yesNo(vih.serologie_parents_negative)} Sérologie parents négative</div>
                <hr class="my-2">
                <div>${yesNo(vih.classification?.infection_vih_confirmee)} Infection VIH confirmée</div>
                <div>${yesNo(vih.classification?.infection_vih_possible)} Infection VIH possible</div>
                <div>${yesNo(vih.classification?.infection_vih_probable)} Infection VIH probable</div>
                <div>${yesNo(vih.classification?.infection_vih_peu_probable)} Infection VIH peu probable</div>
            </div>
        `;
    }

    function renderVaccination(vaccination) {
        if (!vaccination) return "";

        return `
            <div class="cell-block">
                <div>${yesNo(vaccination.bcg)} BCG</div>
                <div>${yesNo(vaccination.polio_0)} Polio 0</div>
                <div>${yesNo(vaccination.polio_1)} Polio 1</div>
                <div>${yesNo(vaccination.pentavalent_1)} Pentavalent 1</div>
                <div>${yesNo(vaccination.pcv_1)} PCV 1</div>
                <div>${yesNo(vaccination.rotavirus_1)} Rotavirus 1</div>
                <div>${yesNo(vaccination.vaccination_pas_a_jour)} Vaccination pas à jour</div>
            </div>
        `;
    }

    function renderAdvice(advice) {
        if (!advice) return "";

        return `
            <div class="cell-block">
                <div>${yesNo(advice.allaitement)} Allaitement</div>
                <div>${yesNo(advice.chauffer_enfant)} Chauffer l'enfant</div>
                <div>${yesNo(advice.conseil_alimentation_traitement)} Conseil alimentation / traitement</div>
                <div>${yesNo(advice.espacement_des_naissances)} Espacement des naissances</div>
            </div>
        `;
    }

    function renderReturn(returnData) {
        if (!returnData) return "";

        return `
            <div class="cell-block">
                <div>${yesNo(returnData.ne_s_alimente_pas_bien)} Ne s'alimente pas bien</div>
                <div>${yesNo(returnData.devient_plus_malade)} Devient plus malade</div>
                <div>${yesNo(returnData.developpe_fievre)} Développe la fièvre</div>
                <div>${yesNo(returnData.respire_rapidement)} Respire rapidement</div>
                <div>${yesNo(returnData.respire_difficilement)} Respire difficilement</div>
                <div>${yesNo(returnData.sang_dans_les_selles)} Sang dans les selles</div>
            </div>
        `;
    }

    function renderSuivi(suivi) {
        if (!suivi) return "";

        return `
            <div class="cell-block">
                ${line("Visite de suivi", escapeHtml(suivi.visite_de_suivi ?? ""))}
                ${line("Fait le", escapeHtml(suivi.fait_le ?? ""))}
                <hr class="my-2">
                <div>${yesNo(suivi.ameliore)} Amélioré</div>
                <div>${yesNo(suivi.deteliore)} Détérioré</div>
                <div>${yesNo(suivi.stationaire)} Stationnaire</div>
                <div>${yesNo(suivi.non_documente)} Non documenté</div>
                <div>${yesNo(suivi.decede)} Décédé</div>
            </div>
        `;
    }

    function renderRows(rows) {
        if (!rows.length) {
            reportBody.innerHTML = `
                <tr>
                    <td colspan="19" class="text-center py-5 text-muted">No data found.</td>
                </tr>
            `;
            rowCountBadge.textContent = "Rows: 0";
            return;
        }

        reportBody.innerHTML = rows.map(row => `
            <tr>
                <td>${escapeHtml(row.row_number)}</td>
                <td>${escapeHtml(row.client_id)}</td>
                <td>${escapeHtml(row.visit_date)}</td>
                <td class="cell-block">
                    ${line("Beneficiary", escapeHtml(row.patient?.beneficiary ?? ""))}
                    ${line("Chef", escapeHtml(row.patient?.chef ?? ""))}
                    ${line("Birth date", escapeHtml(row.patient?.birth_date ?? ""))}
                    ${line("Age in months", escapeHtml(row.patient?.age_in_months ?? ""))}
                    ${line("Sex", escapeHtml(sexLabel(row.patient?.sex)))}
                </td>
                <td class="cell-block">
                    ${line("Poids", escapeHtml(row.measurements?.poids ?? ""))}
                    ${line("Taille", escapeHtml(row.measurements?.taille ?? ""))}
                    ${line("Température", escapeHtml(row.measurements?.temperature ?? ""))}
                </td>
                <td class="cell-block">
                    ${line("NC", yesNo(row.flags?.nc))}
                    ${line("AC", yesNo(row.flags?.ac))}
                </td>
                <td>${escapeHtml(row.plaintes ?? "")}</td>
                <td>${renderDangerSigns(row.evaluation?.danger_signs)}</td>
                <td>${renderDiarrhee(row.evaluation?.diarrhee)}</td>
                <td>${renderAlimentation(row.evaluation?.alimentation_poids)}</td>
                <td>${renderVih(row.evaluation?.vih)}</td>
                <td>${renderVaccination(row.evaluation?.etat_vaccinal)}</td>
                <td>${escapeHtml(row.evaluation?.autres_problemes ?? "")}</td>
                <td>${medList(row.treatment?.medicines ?? [])}</td>
                <td>${renderAdvice(row.evaluation?.conseiller_la_mere)}</td>
                <td>${renderReturn(row.evaluation?.quand_revenir_immediatement)}</td>
                <td>${escapeHtml(row.evaluation?.refere_a ?? "")}</td>
                <td>${renderSuivi(row.evaluation?.suivi)}</td>
                <td>${escapeHtml(row.provider?.fullname ?? "")}</td>
            </tr>
        `).join("");

        rowCountBadge.textContent = `Rows: ${rows.length}`;
    }

    function applySearch() {
        const term = searchInput.value.trim().toLowerCase();

        if (!term) {
            renderRows(rawRows);
            return;
        }

        const filtered = rawRows.filter(row => {
            const beneficiary = String(row.patient?.beneficiary ?? "").toLowerCase();
            const chef = String(row.patient?.chef ?? "").toLowerCase();
            const clientId = String(row.client_id ?? "").toLowerCase();
            const visitDate = String(row.visit_date ?? "").toLowerCase();

            return beneficiary.includes(term)
                || chef.includes(term)
                || clientId.includes(term)
                || visitDate.includes(term);
        });

        renderRows(filtered);
    }

    function showError(message, details = "") {
        errorBox.classList.remove("d-none");
        errorBox.innerHTML = `
            <div class="fw-bold mb-2">${escapeHtml(message)}</div>
            ${details ? `<pre class="error-pre">${escapeHtml(details)}</pre>` : ""}
        `;
    }

    async function loadReport() {
        loader.classList.remove("d-none");
        errorBox.classList.add("d-none");
        errorBox.innerHTML = "";
        tableWrap.classList.add("d-none");

        const dateFrom = document.getElementById("dateFrom").value;
        const dateTo = document.getElementById("dateTo").value;

        const params = new URLSearchParams();
        if (dateFrom) params.append("date_from", dateFrom);
        if (dateTo) params.append("date_to", dateTo);

        filterStateBadge.textContent =
            dateFrom || dateTo
                ? `Filters: ${dateFrom || "..."} to ${dateTo || "..."}`
                : "No filters applied";

        try {
            const url = params.toString() ? `${API_URL}?${params.toString()}` : API_URL;
            const response = await fetch(url, {
                method: "GET",
                headers: {
                    "Accept": "application/json"
                }
            });

            const rawText = await response.text();
            let result = null;

            try {
                result = JSON.parse(rawText);
            } catch (jsonError) {
                throw new Error(
                    `API did not return JSON. Check the API path or PHP error output.\n\nResponse starts with:\n${rawText.substring(0, 300)}`
                );
            }

            if (!response.ok) {
                throw new Error(result.message || `HTTP error ${response.status}`);
            }

            if (!result.success) {
                throw new Error(result.message || "Failed to load data.");
            }

            rawRows = Array.isArray(result.data) ? result.data : [];
            renderRows(rawRows);

            loader.classList.add("d-none");
            tableWrap.classList.remove("d-none");
        } catch (error) {
            loader.classList.add("d-none");
            showError("Failed to load report.", error.message || "An unexpected error occurred.");
        }
    }

    document.getElementById("filterBtn").addEventListener("click", loadReport);
    document.getElementById("reloadBtn").addEventListener("click", loadReport);
    searchInput.addEventListener("input", applySearch);

    window.addEventListener("DOMContentLoaded", loadReport);
</script>
</body>
</html>