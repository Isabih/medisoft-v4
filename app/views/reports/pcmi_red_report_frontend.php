<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PCMI Red Report</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>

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
                <button class="btn btn-info fw-semibold text-white" id="downloadPdfBtn">Download PDF</button>
                <button class="btn btn-success fw-semibold" id="downloadExcelBtn">Download Excel</button>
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

            <div class="table-responsive" id="tableWrap">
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
                    <tbody id="reportBody">
                    <tr>
                        <td colspan="19" class="text-center py-5 text-muted">
                            Select date filters, then click <strong>Load Report</strong>.
                        </td>
                    </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<script>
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

    function sexLabel(value) {
        if (String(value) === "1") return "Male";
        if (String(value) === "2") return "Female";
        return value ?? "";
    }

    function line(label, value) {
        return `<div>${label ? `<strong>${escapeHtml(label)}:</strong> ` : ""}${value ?? ""}</div>`;
    }

    function markLabel(condition, label) {
        return condition ? `<div>☑ ${escapeHtml(label)}</div>` : "";
    }

    function valueLabel(label, value, suffix = "") {
        if (value === null || value === undefined || value === "") return "";
        return `<div><strong>${escapeHtml(label)}:</strong> ${escapeHtml(value)}${suffix}</div>`;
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
                ${markLabel(danger.incapacite_de_se_nourrir, "Incapacité de se nourrir")}
                ${markLabel(danger.convulsion, "Convulsion")}
                ${valueLabel("Fréquence respiratoire", danger.frequence_respiratoire, " / Minute")}
                ${markLabel(danger.respiration_rapide, "Respiration rapide")}
                ${markLabel(danger.tirage_sous_costal_grave, "Tirage sous-costal grave")}
                ${markLabel(danger.battements_ailes_nez, "Battements des ailes du nez")}
                ${markLabel(danger.geignements, "Geignements")}
                ${markLabel(danger.fontanelle_bombee, "Fontanelle bombée")}
                ${markLabel(danger.pus_oreille, "Écoulement du pus de l'oreille")}
                ${markLabel(danger.rougeur_ombilicale, "Rougeur ombilicale s'étendant à la peau")}
                ${markLabel(danger.temperature_anormale, "Temp 37,5°C ou 35,5°C")}
                ${markLabel(danger.pustules_cutanees, "Pustules cutanées nombreuses ou sévères")}
                ${markLabel(danger.lethargique_ou_inconscient, "Léthargique ou inconscient")}
                ${markLabel(danger.mouvements_inferieurs_normale, "Mouvement inférieurs à la normale")}
                <hr class="my-2">
                ${markLabel(danger.classification?.infection_bacterienne_grave_ou_maladie_grave, "Possibilité d'infection bactérienne grave ou maladie grave")}
                ${markLabel(danger.classification?.infection_bacterienne_locale, "Infection bactérienne locale")}
                ${markLabel(danger.classification?.infection_bacterienne_peu_probable, "Infection bactérienne peu probable")}
            </div>
        `;
    }

    function renderDiarrhee(diarrhee) {
        if (!diarrhee) return "";

        return `
            <div class="cell-block">
                ${markLabel(diarrhee.has_diarrhee, "Diarrhée")}
                ${valueLabel("Jours", diarrhee.jours)}
                ${markLabel(diarrhee.plus_de_14_jours, "Diarrhée durant 14 jours ou plus")}
                ${markLabel(diarrhee.sang_dans_les_selles, "Sang dans les selles")}
                ${markLabel(diarrhee.lethargique_ou_inconscient, "Léthargique ou inconscient")}
                ${markLabel(diarrhee.agite_irritable, "Agité et irritable")}
                ${markLabel(diarrhee.yeux_enfonces, "Les yeux enfoncés")}
                ${markLabel(diarrhee.boit_avidement, "Boit avidement")}
                ${markLabel(diarrhee.pli_cutane_tres_lent, "Pli cutané s'efface très lentement")}
                ${markLabel(diarrhee.pli_cutane_lent, "Pli cutané s'efface lentement")}
                <hr class="my-2">
                ${markLabel(diarrhee.classification?.deshydratation_severe, "Déshydratation sévère")}
                ${markLabel(diarrhee.classification?.signes_evidents_deshydratation, "Signes évidents de déshydratation")}
                ${markLabel(diarrhee.classification?.pas_de_deshydratation, "Pas de déshydratation")}
                ${markLabel(diarrhee.classification?.diarrhee_persistante_grave, "Diarrhée persistante grave")}
                ${markLabel(diarrhee.classification?.diarrhee_sanglante, "Diarrhée sanglante")}
            </div>
        `;
    }

    function renderAlimentation(alimentation) {
        if (!alimentation) return "";

        return `
            <div class="cell-block">
                ${valueLabel("Combien de tétées en 24h", alimentation.tetees_24h)}
                ${markLabel(alimentation.allaitement_moins_8_fois, "Allaitement au sein moins de 8 fois / jour")}
                ${markLabel(alimentation.autres_aliments_ou_liquides, "Reçoit d'autres aliments ou liquides")}
                ${markLabel(alimentation.poids_faible_pour_age, "Poids faible pour l'âge")}
                ${markLabel(alimentation.lesions_buccales_muguet, "Lésions buccales (Muguet)")}
                <hr class="my-2">
                ${markLabel(alimentation.prise_de_sein?.menton_touche_sein, "Menton touche le sein")}
                ${markLabel(alimentation.prise_de_sein?.bouche_grandement_ouverte, "Bouche grandement ouverte")}
                ${markLabel(alimentation.prise_de_sein?.levre_inferieure_eversee, "Lèvre inférieure éversée")}
                ${markLabel(alimentation.prise_de_sein?.areole_plus_visible_au_dessus, "L'aréole plus visible au dessus")}
                <br>
                ${markLabel(alimentation.prise_de_sein?.bonne, "Prise de sein: Bonne")}
                ${markLabel(alimentation.prise_de_sein?.mauvaise, "Prise de sein: Mauvaise")}
                ${markLabel(alimentation.prise_de_sein?.pas_du_tout, "Prise de sein: Pas du tout")}
                <br>
                ${markLabel(alimentation.succion?.efficace, "Succion: Efficace")}
                ${markLabel(alimentation.succion?.non_efficace, "Succion: Non-Efficace")}
                ${markLabel(alimentation.succion?.pas_du_tout, "Succion: Pas du tout")}
                <hr class="my-2">
                ${markLabel(alimentation.classification?.infection_bacterienne_grave_ou_maladie_grave, "Possibilité d'infection bactérienne grave ou maladie grave")}
                ${markLabel(alimentation.classification?.probleme_alimentation_et_poids_faible, "Problème d'alimentation et poids faible pour l'âge")}
                ${markLabel(alimentation.classification?.pas_de_probleme_alimentation_pas_poids_faible, "Pas de problème d'alimentation et pas de poids faible pour l'âge")}
            </div>
        `;
    }

    function renderVih(vih) {
        if (!vih) return "";

        return `
            <div class="cell-block">
                ${markLabel(vih.pcr_confirmation_positive, "PCR de confirmation positive")}
                ${markLabel(vih.serologie_mere_ou_pere_positive, "Sérologie VIH de la mère et/ou du père positive")}
                ${markLabel(vih.pcr_ou_serologie_nourrisson_positive, "PCR ou sérologie du nourrisson positive")}
                ${markLabel(vih.serologie_parents_inconnue, "Sérologie des parents inconnue")}
                ${markLabel(vih.serologie_parents_negative, "Sérologie VIH des parents négative")}
                <hr class="my-2">
                ${markLabel(vih.classification?.infection_vih_confirmee, "Infection VIH confirmée")}
                ${markLabel(vih.classification?.infection_vih_possible, "Infection VIH possible")}
                ${markLabel(vih.classification?.infection_vih_probable, "Infection VIH probable")}
                ${markLabel(vih.classification?.infection_vih_peu_probable, "Infection VIH peu probable")}
            </div>
        `;
    }

    function renderVaccination(vaccination) {
        if (!vaccination) return "";

        return `
            <div class="cell-block">
                ${markLabel(vaccination.bcg, "BCG")}
                ${markLabel(vaccination.polio_0, "Polio 0")}
                ${markLabel(vaccination.polio_1, "Polio 1")}
                ${markLabel(vaccination.pentavalent_1, "Pentavalent 1")}
                ${markLabel(vaccination.pcv_1, "PCV 1")}
                ${markLabel(vaccination.rotavirus_1, "Rotavirus 1")}
                ${markLabel(vaccination.vaccination_pas_a_jour, "Vaccination pas à jour")}
            </div>
        `;
    }

    function renderAdvice(advice) {
        if (!advice) return "";

        return `
            <div class="cell-block">
                ${markLabel(advice.allaitement, "Allaitement")}
                ${markLabel(advice.chauffer_enfant, "Chauffer l'enfant")}
                ${markLabel(advice.espacement_des_naissances, "Espacement des naissances")}
                ${markLabel(advice.conseil_alimentation_traitement, "Conseil sur l'alimentation, position du sein et traitement à domicile")}
            </div>
        `;
    }

    function renderReturn(returnData) {
        if (!returnData) return "";

        return `
            <div class="cell-block">
                ${markLabel(returnData.ne_s_alimente_pas_bien, "Ne s'alimente pas bien")}
                ${markLabel(returnData.devient_plus_malade, "Devient plus malade")}
                ${markLabel(returnData.developpe_fievre, "Développe de la fièvre")}
                ${markLabel(returnData.respire_rapidement, "Respire rapidement")}
                ${markLabel(returnData.respire_difficilement, "Respire difficilement")}
                ${markLabel(returnData.sang_dans_les_selles, "Sang dans les selles")}
            </div>
        `;
    }

    function renderSuivi(suivi) {
        if (!suivi) return "";

        return `
            <div class="cell-block">
                ${valueLabel("Visite de suivi", suivi.visite_de_suivi)}
                ${valueLabel("Fait le", suivi.fait_le)}
                <hr class="my-2">
                ${markLabel(suivi.ameliore, "Amélioré")}
                ${markLabel(suivi.deteliore, "Détérioré")}
                ${markLabel(suivi.stationaire, "Stationnaire")}
                ${markLabel(suivi.non_documente, "Non documenté")}
                ${markLabel(suivi.decede, "Décédé")}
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
                    ${markLabel(row.flags?.nc, "NC")}
                    ${markLabel(row.flags?.ac, "AC")}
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

    async function fetchWithTimeout(url, options = {}, timeout = 30000) {
        const controller = new AbortController();
        const id = setTimeout(() => controller.abort(), timeout);

        try {
            const response = await fetch(url, {
                ...options,
                signal: controller.signal
            });
            clearTimeout(id);
            return response;
        } catch (error) {
            clearTimeout(id);
            throw error;
        }
    }

    async function loadReport() {
        loader.classList.remove("d-none");
        errorBox.classList.add("d-none");
        errorBox.innerHTML = "";
        tableWrap.classList.add("d-none");

        const dateFrom = document.getElementById("dateFrom").value;
        const dateTo = document.getElementById("dateTo").value;

        if (!dateFrom && !dateTo) {
            loader.classList.add("d-none");
            tableWrap.classList.remove("d-none");
            showError("Please choose at least one date filter before loading the report.");
            reportBody.innerHTML = `
                <tr>
                    <td colspan="19" class="text-center py-5 text-muted">
                        Select date filters, then click <strong>Load Report</strong>.
                    </td>
                </tr>
            `;
            return;
        }

        const params = new URLSearchParams();
        if (dateFrom) params.append("date_from", dateFrom);
        if (dateTo) params.append("date_to", dateTo);

        filterStateBadge.textContent = `Filters: ${dateFrom || "..."} to ${dateTo || "..."}`;

        try {
            const url = `${API_URL}?${params.toString()}`;
            const response = await fetchWithTimeout(url, {
                method: "GET",
                headers: {
                    "Accept": "application/json"
                }
            }, 30000);

            const rawText = await response.text();
            let result = null;

            try {
                result = JSON.parse(rawText);
            } catch (jsonError) {
                throw new Error(
                    `API did not return JSON. Response starts with:\n${rawText.substring(0, 300)}`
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
            tableWrap.classList.remove("d-none");
            showError("Failed to load report.", error.message || "An unexpected error occurred.");
        }
    }

    function downloadPdf() {
        if (!rawRows.length) {
            alert("Load report data first.");
            return;
        }
        window.print();
    }

    function flattenRowForExcel(row) {
        return {
            "No": row.row_number ?? "",
            "Code": row.client_id ?? "",
            "Visit Date": row.visit_date ?? "",
            "Beneficiary": row.patient?.beneficiary ?? "",
            "Parent": row.patient?.chef ?? "",
            "Birth Date": row.patient?.birth_date ?? "",
            "Age in Months": row.patient?.age_in_months ?? "",
            "Sex": sexLabel(row.patient?.sex ?? ""),
            "Poids": row.measurements?.poids ?? "",
            "Taille": row.measurements?.taille ?? "",
            "Temperature": row.measurements?.temperature ?? "",
            "NC": row.flags?.nc ? "Yes" : "",
            "AC": row.flags?.ac ? "Yes" : "",
            "Plaintes": row.plaintes ?? "",
            "Danger Signs": [
                row.evaluation?.danger_signs?.incapacite_de_se_nourrir ? "Incapacité de se nourrir" : "",
                row.evaluation?.danger_signs?.convulsion ? "Convulsion" : "",
                row.evaluation?.danger_signs?.frequence_respiratoire ? `FR: ${row.evaluation.danger_signs.frequence_respiratoire}` : "",
                row.evaluation?.danger_signs?.respiration_rapide ? "Respiration rapide" : "",
                row.evaluation?.danger_signs?.tirage_sous_costal_grave ? "Tirage sous-costal grave" : "",
                row.evaluation?.danger_signs?.battements_ailes_nez ? "Battements des ailes du nez" : "",
                row.evaluation?.danger_signs?.geignements ? "Geignements" : "",
                row.evaluation?.danger_signs?.fontanelle_bombee ? "Fontanelle bombée" : "",
                row.evaluation?.danger_signs?.pus_oreille ? "Pus oreille" : "",
                row.evaluation?.danger_signs?.rougeur_ombilicale ? "Rougeur ombilicale" : "",
                row.evaluation?.danger_signs?.temperature_anormale ? "Température anormale" : "",
                row.evaluation?.danger_signs?.pustules_cutanees ? "Pustules cutanées" : "",
                row.evaluation?.danger_signs?.lethargique_ou_inconscient ? "Léthargique ou inconscient" : "",
                row.evaluation?.danger_signs?.mouvements_inferieurs_normale ? "Mouvements inférieurs à la normale" : ""
            ].filter(Boolean).join(" | "),
            "Diarrhee": [
                row.evaluation?.diarrhee?.has_diarrhee ? "Diarrhée" : "",
                row.evaluation?.diarrhee?.jours ? `Jours: ${row.evaluation.diarrhee.jours}` : "",
                row.evaluation?.diarrhee?.plus_de_14_jours ? "14 jours ou plus" : "",
                row.evaluation?.diarrhee?.sang_dans_les_selles ? "Sang dans les selles" : ""
            ].filter(Boolean).join(" | "),
            "Alimentation / Poids": [
                row.evaluation?.alimentation_poids?.tetees_24h ? `Tétées / 24h: ${row.evaluation.alimentation_poids.tetees_24h}` : "",
                row.evaluation?.alimentation_poids?.allaitement_moins_8_fois ? "Allaitement moins de 8 fois" : "",
                row.evaluation?.alimentation_poids?.autres_aliments_ou_liquides ? "Autres aliments ou liquides" : "",
                row.evaluation?.alimentation_poids?.poids_faible_pour_age ? "Poids faible pour l'âge" : "",
                row.evaluation?.alimentation_poids?.lesions_buccales_muguet ? "Muguet" : ""
            ].filter(Boolean).join(" | "),
            "VIH / SIDA": [
                row.evaluation?.vih?.pcr_confirmation_positive ? "PCR positive" : "",
                row.evaluation?.vih?.serologie_mere_ou_pere_positive ? "Sérologie parent positive" : "",
                row.evaluation?.vih?.pcr_ou_serologie_nourrisson_positive ? "PCR/serologie nourrisson positive" : ""
            ].filter(Boolean).join(" | "),
            "Vaccination": [
                row.evaluation?.etat_vaccinal?.bcg ? "BCG" : "",
                row.evaluation?.etat_vaccinal?.polio_0 ? "Polio 0" : "",
                row.evaluation?.etat_vaccinal?.polio_1 ? "Polio 1" : "",
                row.evaluation?.etat_vaccinal?.pentavalent_1 ? "Pentavalent 1" : "",
                row.evaluation?.etat_vaccinal?.pcv_1 ? "PCV 1" : "",
                row.evaluation?.etat_vaccinal?.rotavirus_1 ? "Rotavirus 1" : "",
                row.evaluation?.etat_vaccinal?.vaccination_pas_a_jour ? "Vaccination pas à jour" : ""
            ].filter(Boolean).join(" | "),
            "Autres problemes": row.evaluation?.autres_problemes ?? "",
            "Traitement": (row.treatment?.medicines ?? []).map(m => {
                return `${m.medicine_name ?? ""}${m.posologie ? ` (${m.posologie})` : ""}`;
            }).join(" | "),
            "Conseiller la mere": [
                row.evaluation?.conseiller_la_mere?.allaitement ? "Allaitement" : "",
                row.evaluation?.conseiller_la_mere?.chauffer_enfant ? "Chauffer l'enfant" : "",
                row.evaluation?.conseiller_la_mere?.espacement_des_naissances ? "Espacement des naissances" : "",
                row.evaluation?.conseiller_la_mere?.conseil_alimentation_traitement ? "Conseil alimentation/traitement" : ""
            ].filter(Boolean).join(" | "),
            "Quand revenir immediatement": [
                row.evaluation?.quand_revenir_immediatement?.ne_s_alimente_pas_bien ? "Ne s'alimente pas bien" : "",
                row.evaluation?.quand_revenir_immediatement?.devient_plus_malade ? "Devient plus malade" : "",
                row.evaluation?.quand_revenir_immediatement?.developpe_fievre ? "Développe fièvre" : "",
                row.evaluation?.quand_revenir_immediatement?.respire_rapidement ? "Respire rapidement" : "",
                row.evaluation?.quand_revenir_immediatement?.respire_difficilement ? "Respire difficilement" : "",
                row.evaluation?.quand_revenir_immediatement?.sang_dans_les_selles ? "Sang dans les selles" : ""
            ].filter(Boolean).join(" | "),
            "Refere a": row.evaluation?.refere_a ?? "",
            "Suivi": [
                row.evaluation?.suivi?.visite_de_suivi ? `Visite de suivi: ${row.evaluation.suivi.visite_de_suivi}` : "",
                row.evaluation?.suivi?.fait_le ? `Fait le: ${row.evaluation.suivi.fait_le}` : "",
                row.evaluation?.suivi?.ameliore ? "Amélioré" : "",
                row.evaluation?.suivi?.deteliore ? "Détérioré" : "",
                row.evaluation?.suivi?.stationaire ? "Stationnaire" : "",
                row.evaluation?.suivi?.non_documente ? "Non documenté" : "",
                row.evaluation?.suivi?.decede ? "Décédé" : ""
            ].filter(Boolean).join(" | "),
            "Prestataire": row.provider?.fullname ?? ""
        };
    }

    function downloadExcel() {
        if (!rawRows.length) {
            alert("Load report data first.");
            return;
        }

        const excelRows = rawRows.map(flattenRowForExcel);
        const worksheet = XLSX.utils.json_to_sheet(excelRows);
        const workbook = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(workbook, worksheet, "PCMI Red Report");
        XLSX.writeFile(workbook, "pcmi_red_report.xlsx");
    }

    document.getElementById("filterBtn").addEventListener("click", loadReport);
    document.getElementById("reloadBtn").addEventListener("click", loadReport);
    document.getElementById("downloadPdfBtn").addEventListener("click", downloadPdf);
    document.getElementById("downloadExcelBtn").addEventListener("click", downloadExcel);
    searchInput.addEventListener("input", applySearch);

    window.addEventListener("DOMContentLoaded", () => {
        loader.classList.add("d-none");
        tableWrap.classList.remove("d-none");
    });
</script>
</body>
</html>