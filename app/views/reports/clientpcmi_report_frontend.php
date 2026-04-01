<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>PCMI Red Report</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>

    <style>
        body {
            background: #f7f0f7;
            font-size: 13px;
        }

        .top-card {
            border: 1px solid #d7b7d4;
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 8px 24px rgba(0,0,0,.06);
        }

        .register-wrap {
            background: #e6b1df;
            border: 1px solid #111;
            overflow-x: auto;
        }

        .report-table {
            min-width: 2600px;
            border-collapse: collapse;
            width: 100%;
            background: #dda7dd;
        }

        .report-table th,
        .report-table td {
            border: 1px solid #111 !important;
            padding: 6px 7px;
            vertical-align: top;
            color: #111;
        }

        .report-table thead th {
            text-align: center;
            font-weight: 700;
            background: #d89fd7;
        }

        .report-table tbody td {
            background: #dda7dd;
        }

        .section-line {
            margin-bottom: 2px;
            line-height: 1.25;
        }

        .small-text {
            font-size: 12px;
        }

        .tool-btn {
            min-width: 120px;
        }

        .sticky-head thead th {
            position: sticky;
            top: 0;
            z-index: 2;
        }

        .muted-box {
            color: #5f4a5b;
        }

        .checkbox-mark {
            font-weight: 700;
            display: inline-block;
            min-width: 16px;
        }

        .status-box {
            white-space: pre-wrap;
            word-break: break-word;
            font-size: 12px;
        }

        @media print {
            .no-print {
                display: none !important;
            }

            body {
                background: #fff;
            }

            .register-wrap {
                overflow: visible !important;
            }
        }
    </style>
</head>
<body>
<div class="container-fluid py-4">

    <div class="top-card p-4 mb-4 no-print">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-3">
            <div>
                <h3 class="mb-1">Registre des Consultations Externes</h3>
                <div class="text-muted">PCMI Red Report Frontend</div>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-primary tool-btn" id="loadBtn">Load Report</button>
                <button type="button" class="btn btn-danger tool-btn" id="pdfBtn">PDF</button>
                <button type="button" class="btn btn-success tool-btn" id="excelBtn">Excel</button>
                <button type="button" class="btn btn-outline-secondary tool-btn" onclick="window.print()">Print</button>
            </div>
        </div>

        <div class="row g-3 align-items-end">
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
                <input type="text" id="searchInput" class="form-control" placeholder="Search by code, beneficiary, parent, date">
            </div>

            <div class="col-md-2">
                <label class="form-label fw-semibold">Rows</label>
                <div class="form-control bg-light" id="rowCountBox">0</div>
            </div>
        </div>

        <div class="mt-3">
            <div id="statusBox" class="alert alert-info mb-0">Choose a date filter, then click <strong>Load Report</strong>.</div>
        </div>
    </div>

    <div class="register-wrap sticky-head">
        <table class="report-table" id="reportTable">
            <thead>
            <tr>
                <th rowspan="3">N<sup>o</sup><br>d'ordre</th>
                <th rowspan="3">CODE</th>
                <th>Nom Enfant</th>
                <th>Age en mois</th>
                <th>Poids</th>
                <th rowspan="3">NC</th>
                <th rowspan="3">AC</th>
                <th rowspan="3">Problèmes de l'enfant</th>
                <th rowspan="2" colspan="5">
                    EVALUATION (Cochez le signe présent, écrire si nécessaire) et CLASSIFICATION
                    <br>Si le signe est présent, cochez la case.
                </th>
                <th rowspan="3">Etat vaccinal à jour</th>
                <th rowspan="3">Autres problèmes</th>
                <th rowspan="2">Traitement</th>
                <th rowspan="3">Conseiller la mère</th>
                <th rowspan="3">Quand revenir Immédiatement</th>
                <th rowspan="3">Réfère à</th>
                <th rowspan="3" colspan="2">SUIVI</th>
                <th rowspan="3">NOM, PRENOM ET SIGNATURE DU PRESTATAIRE</th>
            </tr>
            <tr>
                <th>Nom Parent</th>
                <th></th>
                <th></th>
            </tr>
            <tr>
                <th>Addresse<br>(Secteur/village)</th>
                <th>Sexe</th>
                <th>To</th>
                <th>Possibilité d'infection Bactérienne ou maladie grave</th>
                <th>Diarrhée</th>
                <th colspan="2">Problème d'alimentation et d'insuffisance pondérale</th>
                <th>VIH/SIDA</th>
                <th>Medicament reçu</th>
            </tr>
            </thead>
            <tbody id="reportBody">
            <tr>
                <td colspan="21" class="text-center py-4 muted-box">
                    No report loaded yet.
                </td>
            </tr>
            </tbody>
        </table>
    </div>
</div>

<script>
    const API_URL = "../../api/reports/pcmi_red_api.php";

    let allRows = [];
    let visibleRows = [];

    const reportBody = document.getElementById("reportBody");
    const rowCountBox = document.getElementById("rowCountBox");
    const statusBox = document.getElementById("statusBox");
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

    function ageLabel(value) {
        if (value === null || value === undefined || value === "") return "";
        return escapeHtml(value);
    }

    function mark(condition, label) {
        return condition ? `<div class="section-line"><span class="checkbox-mark">☑</span> ${escapeHtml(label)}</div>` : "";
    }

    function valueLine(label, value, suffix = "") {
        if (value === null || value === undefined || value === "") return "";
        return `<div class="section-line"><strong>${escapeHtml(label)}:</strong> ${escapeHtml(value)}${suffix}</div>`;
    }

    function listMedicines(medicines) {
        if (!medicines || !medicines.length) return "";
        return medicines.map((med, i) => {
            const name = escapeHtml(med.medicine_name ?? "");
            const posologie = escapeHtml(med.posologie ?? "");
            return `<div class="section-line">${i + 1}- ${name}${posologie ? ` <strong style="color:red;">(${posologie})</strong>` : ""}</div>`;
        }).join("");
    }

    function renderDangerSigns(danger) {
        if (!danger) return "";
        return `
            ${mark(danger.incapacite_de_se_nourrir, "Incapacité de se nourrir")}
            ${mark(danger.convulsion, "Convulsion")}
            ${valueLine("Fréquence respiratoire", danger.frequence_respiratoire, " / Minute")}
            ${mark(danger.respiration_rapide, "Respiration rapide")}
            ${mark(danger.tirage_sous_costal_grave, "Tirage sous-costal grave")}
            ${mark(danger.battements_ailes_nez, "Battements des ailes du nez")}
            ${mark(danger.geignements, "Geignements")}
            ${mark(danger.fontanelle_bombee, "Fontanelle bombée")}
            ${mark(danger.pus_oreille, "Ecoulement du pus de l'oreille")}
            ${mark(danger.rougeur_ombilicale, "Rougeur ombilicale s'étendant à la peau")}
            ${mark(danger.temperature_anormale, "Temp 37,5°C ou 35,5°C")}
            ${mark(danger.pustules_cutanees, "Pustules cutanées nombreuses ou sévères")}
            ${mark(danger.lethargique_ou_inconscient, "Léthargique ou inconscient")}
            ${mark(danger.mouvements_inferieurs_normale, "Mouvement inférieurs à la normale")}
            <hr class="my-1">
            ${mark(danger.classification?.infection_bacterienne_grave_ou_maladie_grave, "Possibilité d'infection bactérienne grave ou maladie grave")}
            ${mark(danger.classification?.infection_bacterienne_locale, "Infection bactérienne locale")}
            ${mark(danger.classification?.infection_bacterienne_peu_probable, "Infection bactérienne peu probable")}
        `;
    }

    function renderDiarrhee(diarrhee) {
        if (!diarrhee) return "";
        return `
            ${mark(diarrhee.has_diarrhee, "Diarrhée")}
            ${valueLine("Jours", diarrhee.jours)}
            ${mark(diarrhee.plus_de_14_jours, "Diarrhée durant 14 jours ou plus")}
            ${mark(diarrhee.sang_dans_les_selles, "Sang dans les selles")}
            ${mark(diarrhee.lethargique_ou_inconscient, "Léthargique ou inconscient")}
            ${mark(diarrhee.agite_irritable, "Agité et irritable")}
            ${mark(diarrhee.yeux_enfonces, "Les yeux enfoncés")}
            ${mark(diarrhee.boit_avidement, "Boit avidement")}
            ${mark(diarrhee.pli_cutane_tres_lent, "Pli cutané s'efface très lentement")}
            ${mark(diarrhee.pli_cutane_lent, "Pli cutané s'efface lentement")}
            <hr class="my-1">
            ${mark(diarrhee.classification?.deshydratation_severe, "Déshydratation sévère")}
            ${mark(diarrhee.classification?.signes_evidents_deshydratation, "Signes evident de déshydratation")}
            ${mark(diarrhee.classification?.pas_de_deshydratation, "Pas de déshydratation")}
            ${mark(diarrhee.classification?.diarrhee_persistante_grave, "Diarrhée persistante grave")}
            ${mark(diarrhee.classification?.diarrhee_sanglante, "Diarrhée sanglante")}
        `;
    }

    function renderFeeding(alimentation) {
        if (!alimentation) return "";
        return `
            <div class="section-line"><strong>RECHERCHE LES DIFFUCULTES A SE NOURRIR</strong></div>
            ${valueLine("Combien de tétées en 24h", alimentation.tetees_24h)}
            ${mark(alimentation.allaitement_moins_8_fois, "Allaitement au sein moins de 8 fois / jours")}
            ${mark(alimentation.autres_aliments_ou_liquides, "Reçoit d'autres aliments ou liquides")}
            ${mark(alimentation.poids_faible_pour_age, "Poids faible pour l'âge")}
            ${mark(alimentation.lesions_buccales_muguet, "Lésions buccales (Muguet)")}
        `;
    }

    function renderFeedingPart2(alimentation) {
        if (!alimentation) return "";
        return `
            ${mark(alimentation.prise_de_sein?.menton_touche_sein, "Menton touche le sein")}
            ${mark(alimentation.prise_de_sein?.bouche_grandement_ouverte, "Bouche grandement ouverte")}
            ${mark(alimentation.prise_de_sein?.levre_inferieure_eversee, "Lèvre inférieure éversée")}
            ${mark(alimentation.prise_de_sein?.areole_plus_visible_au_dessus, "L'aréole plus visible au dessus")}
            <br>
            ${mark(alimentation.prise_de_sein?.bonne, "Prise de sein: Bonne")}
            ${mark(alimentation.prise_de_sein?.mauvaise, "Prise de sein: Mauvaise")}
            ${mark(alimentation.prise_de_sein?.pas_du_tout, "Prise de sein: Pas du tout")}
            <br>
            ${mark(alimentation.succion?.efficace, "Succion: Efficace")}
            ${mark(alimentation.succion?.non_efficace, "Succion: Non-Efficace")}
            ${mark(alimentation.succion?.pas_du_tout, "Succion: Pas du tout")}
            <hr class="my-1">
            ${mark(alimentation.classification?.infection_bacterienne_grave_ou_maladie_grave, "Possibilité d'infection bactérienne grave ou maladie grave")}
            ${mark(alimentation.classification?.probleme_alimentation_et_poids_faible, "Problème d'alimentation et du poids faible pour l'âge")}
            ${mark(alimentation.classification?.pas_de_probleme_alimentation_pas_poids_faible, "Pas de problème d'alimentation et pas de poids faible pour l'âge")}
        `;
    }

    function renderVih(vih) {
        if (!vih) return "";
        return `
            ${mark(vih.pcr_confirmation_positive, "PCR de confirmation positive")}
            ${mark(vih.serologie_mere_ou_pere_positive, "Sérologie VIH de la mère et/ou du père positive")}
            ${mark(vih.pcr_ou_serologie_nourrisson_positive, "PCR ou sérologie du nourrisson positive")}
            ${mark(vih.serologie_parents_inconnue, "Sérologie des parents inconnue")}
            ${mark(vih.serologie_parents_negative, "Sérologie VIH des parents négative")}
            <hr class="my-1">
            ${mark(vih.classification?.infection_vih_confirmee, "Infection VIH confirmée")}
            ${mark(vih.classification?.infection_vih_possible, "Infection VIH possible")}
            ${mark(vih.classification?.infection_vih_probable, "Infection VIH probable")}
            ${mark(vih.classification?.infection_vih_peu_probable, "Infection VIH peu probable")}
        `;
    }

    function renderVaccination(vaccination) {
        if (!vaccination) return "";
        return `
            ${mark(vaccination.bcg, "BCG")}
            ${mark(vaccination.polio_0, "Polio 0")}
            ${mark(vaccination.polio_1, "Polio 1")}
            ${mark(vaccination.pentavalent_1, "Pentavalent 1")}
            ${mark(vaccination.pcv_1, "PCV 1")}
            ${mark(vaccination.rotavirus_1, "Rotavirus 1")}
            <hr class="my-1">
            ${mark(vaccination.vaccination_pas_a_jour, "Vaccination pas à jour")}
        `;
    }

    function renderAdvice(advice) {
        if (!advice) return "";
        return `
            ${mark(advice.allaitement, "Allaitement")}
            ${mark(advice.chauffer_enfant, "Chauffer l'enfant")}
            ${mark(advice.espacement_des_naissances, "Espacement des naissances")}
            ${mark(advice.conseil_alimentation_traitement, "Conseil sur l'alimentation, position du sein et du traitement à domicile")}
        `;
    }

    function renderReturn(returnData) {
        if (!returnData) return "";
        return `
            ${mark(returnData.ne_s_alimente_pas_bien, "Ne s'alimente pas bien")}
            ${mark(returnData.devient_plus_malade, "Devient plus malade")}
            ${mark(returnData.developpe_fievre, "Développe de la fièvre")}
            ${mark(returnData.respire_rapidement, "Respire rapidement")}
            ${mark(returnData.respire_difficilement, "Respire difficilement")}
            ${mark(returnData.sang_dans_les_selles, "Sang dans les selles")}
        `;
    }

    function renderSuiviLeft(suivi) {
        if (!suivi) return "";
        return valueLine("Visite de suivi", suivi.visite_de_suivi);
    }

    function renderSuiviRight(suivi) {
        if (!suivi) return "";
        return `
            ${valueLine("Fait le", suivi.fait_le)}
            <br>
            ${mark(suivi.ameliore, "Amélioré")}
            ${mark(suivi.deteliore, "Détérioré")}
            ${mark(suivi.stationaire, "Stationaire")}
            ${mark(suivi.non_documente, "Non documenté")}
            ${mark(suivi.decede, "Décédé")}
        `;
    }

    function buildRows(rows) {
        if (!rows.length) {
            reportBody.innerHTML = `<tr><td colspan="21" class="text-center py-4">No data found.</td></tr>`;
            rowCountBox.textContent = "0";
            return;
        }

        reportBody.innerHTML = rows.map(row => `
            <tr>
                <td rowspan="2" class="text-center">${escapeHtml(row.row_number ?? "")}</td>
                <td rowspan="2" class="text-center">${escapeHtml(row.client_id ?? "")}</td>
                <td rowspan="2">
                    <div class="section-line">${escapeHtml(row.patient?.beneficiary ?? "")}</div>
                    <br>
                    <div class="section-line">${escapeHtml(row.patient?.chef ?? "")}</div>
                </td>
                <td rowspan="2" class="text-center">
                    <div class="section-line">${ageLabel(row.patient?.age_in_months ?? "")}</div>
                    <br>
                    <div class="section-line">${escapeHtml(sexLabel(row.patient?.sex ?? ""))}</div>
                </td>
                <td rowspan="2" class="text-center">
                    <div class="section-line">${escapeHtml(row.measurements?.poids ?? "")} kg</div>
                    <hr class="my-2">
                    <div class="section-line">${escapeHtml(row.measurements?.temperature ?? "")} °C</div>
                </td>
                <td rowspan="2" class="text-center">${mark(row.flags?.nc, "NC")}</td>
                <td rowspan="2" class="text-center">${mark(row.flags?.ac, "AC")}</td>
                <td rowspan="2">${escapeHtml(row.plaintes ?? "")}</td>
                <td rowspan="2">${renderDangerSigns(row.evaluation?.danger_signs ?? {})}</td>
                <td rowspan="2">${renderDiarrhee(row.evaluation?.diarrhee ?? {})}</td>
                <td>${renderFeeding(row.evaluation?.alimentation_poids ?? {})}</td>
                <td>${renderFeedingPart2(row.evaluation?.alimentation_poids ?? {})}</td>
                <td rowspan="2">${renderVih(row.evaluation?.vih ?? {})}</td>
                <td rowspan="2">${renderVaccination(row.evaluation?.etat_vaccinal ?? {})}</td>
                <td rowspan="2">${escapeHtml(row.evaluation?.autres_problemes ?? "")}</td>
                <td rowspan="2">${listMedicines(row.treatment?.medicines ?? [])}</td>
                <td rowspan="2">${renderAdvice(row.evaluation?.conseiller_la_mere ?? {})}</td>
                <td rowspan="2">${renderReturn(row.evaluation?.quand_revenir_immediatement ?? {})}</td>
                <td rowspan="2">${escapeHtml(row.evaluation?.refere_a ?? "")}</td>
                <td rowspan="2">${renderSuiviLeft(row.evaluation?.suivi ?? {})}</td>
                <td rowspan="2">${renderSuiviRight(row.evaluation?.suivi ?? {})}</td>
                <td rowspan="2"><strong>${escapeHtml(row.provider?.fullname ?? "")}</strong></td>
            </tr>
            <tr></tr>
        `).join("");

        rowCountBox.textContent = String(rows.length);
    }

    function filterVisibleRows() {
        const term = searchInput.value.trim().toLowerCase();

        if (!term) {
            visibleRows = [...allRows];
            buildRows(visibleRows);
            return;
        }

        visibleRows = allRows.filter(row => {
            const code = String(row.client_id ?? "").toLowerCase();
            const beneficiary = String(row.patient?.beneficiary ?? "").toLowerCase();
            const parent = String(row.patient?.chef ?? "").toLowerCase();
            const visit = String(row.visit_date ?? "").toLowerCase();

            return code.includes(term)
                || beneficiary.includes(term)
                || parent.includes(term)
                || visit.includes(term);
        });

        buildRows(visibleRows);
    }

    async function fetchWithTimeout(url, timeout = 30000) {
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), timeout);

        try {
            const response = await fetch(url, {
                headers: { "Accept": "application/json" },
                signal: controller.signal
            });
            clearTimeout(timer);
            return response;
        } catch (error) {
            clearTimeout(timer);
            throw error;
        }
    }

    async function loadReport() {
        const dateFrom = document.getElementById("dateFrom").value;
        const dateTo = document.getElementById("dateTo").value;

        if (!dateFrom && !dateTo) {
            statusBox.className = "alert alert-warning mb-0";
            statusBox.innerHTML = 'Please choose at least one date filter, then click <strong>Load Report</strong>.';
            return;
        }

        statusBox.className = "alert alert-info mb-0";
        statusBox.textContent = "Loading report...";

        const params = new URLSearchParams();
        if (dateFrom) params.append("date_from", dateFrom);
        if (dateTo) params.append("date_to", dateTo);

        try {
            const response = await fetchWithTimeout(`${API_URL}?${params.toString()}`, 30000);
            const text = await response.text();

            let result;
            try {
                result = JSON.parse(text);
            } catch (e) {
                throw new Error("API did not return valid JSON. Response starts with: " + text.substring(0, 200));
            }

            if (!result.success) {
                throw new Error(result.message || "Failed to load report.");
            }

            allRows = Array.isArray(result.data) ? result.data : [];
            visibleRows = [...allRows];
            buildRows(visibleRows);

            statusBox.className = "alert alert-success mb-0";
            statusBox.textContent = `Report loaded successfully. ${visibleRows.length} row(s) found.`;
        } catch (error) {
            allRows = [];
            visibleRows = [];
            buildRows([]);

            statusBox.className = "alert alert-danger mb-0 status-box";
            statusBox.textContent = error.message || "Failed to load report.";
        }
    }

    function downloadPdf() {
        if (!visibleRows.length) {
            alert("Load report first.");
            return;
        }
        window.print();
    }

    function flattenRow(row) {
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
            "Temperature": row.measurements?.temperature ?? "",
            "NC": row.flags?.nc ? "NC" : "",
            "AC": row.flags?.ac ? "AC" : "",
            "Plaintes": row.plaintes ?? "",
            "Danger Signs": [
                row.evaluation?.danger_signs?.incapacite_de_se_nourrir ? "Incapacité de se nourrir" : "",
                row.evaluation?.danger_signs?.convulsion ? "Convulsion" : "",
                row.evaluation?.danger_signs?.frequence_respiratoire ? `FR: ${row.evaluation.danger_signs.frequence_respiratoire}` : "",
                row.evaluation?.danger_signs?.respiration_rapide ? "Respiration rapide" : "",
                row.evaluation?.danger_signs?.tirage_sous_costal_grave ? "Tirage sous-costal grave" : ""
            ].filter(Boolean).join(" | "),
            "Diarrhee": [
                row.evaluation?.diarrhee?.has_diarrhee ? "Diarrhée" : "",
                row.evaluation?.diarrhee?.jours ? `Jours: ${row.evaluation.diarrhee.jours}` : "",
                row.evaluation?.diarrhee?.plus_de_14_jours ? "14 jours ou plus" : "",
                row.evaluation?.diarrhee?.sang_dans_les_selles ? "Sang dans les selles" : ""
            ].filter(Boolean).join(" | "),
            "Alimentation": [
                row.evaluation?.alimentation_poids?.tetees_24h ? `Tétées/24h: ${row.evaluation.alimentation_poids.tetees_24h}` : "",
                row.evaluation?.alimentation_poids?.allaitement_moins_8_fois ? "Allaitement moins de 8 fois" : "",
                row.evaluation?.alimentation_poids?.autres_aliments_ou_liquides ? "Autres aliments/liquides" : "",
                row.evaluation?.alimentation_poids?.poids_faible_pour_age ? "Poids faible pour l'âge" : ""
            ].filter(Boolean).join(" | "),
            "VIH/SIDA": [
                row.evaluation?.vih?.pcr_confirmation_positive ? "PCR positive" : "",
                row.evaluation?.vih?.serologie_mere_ou_pere_positive ? "Sérologie parent positive" : ""
            ].filter(Boolean).join(" | "),
            "Vaccination": [
                row.evaluation?.etat_vaccinal?.bcg ? "BCG" : "",
                row.evaluation?.etat_vaccinal?.polio_0 ? "Polio 0" : "",
                row.evaluation?.etat_vaccinal?.polio_1 ? "Polio 1" : "",
                row.evaluation?.etat_vaccinal?.pentavalent_1 ? "Pentavalent 1" : "",
                row.evaluation?.etat_vaccinal?.pcv_1 ? "PCV 1" : "",
                row.evaluation?.etat_vaccinal?.rotavirus_1 ? "Rotavirus 1" : ""
            ].filter(Boolean).join(" | "),
            "Autres problemes": row.evaluation?.autres_problemes ?? "",
            "Traitement": (row.treatment?.medicines ?? []).map(m => `${m.medicine_name ?? ""}${m.posologie ? ` (${m.posologie})` : ""}`).join(" | "),
            "Conseiller la mere": [
                row.evaluation?.conseiller_la_mere?.allaitement ? "Allaitement" : "",
                row.evaluation?.conseiller_la_mere?.chauffer_enfant ? "Chauffer l'enfant" : "",
                row.evaluation?.conseiller_la_mere?.espacement_des_naissances ? "Espacement des naissances" : ""
            ].filter(Boolean).join(" | "),
            "Quand revenir": [
                row.evaluation?.quand_revenir_immediatement?.ne_s_alimente_pas_bien ? "Ne s'alimente pas bien" : "",
                row.evaluation?.quand_revenir_immediatement?.devient_plus_malade ? "Devient plus malade" : "",
                row.evaluation?.quand_revenir_immediatement?.developpe_fievre ? "Développe fièvre" : ""
            ].filter(Boolean).join(" | "),
            "Refere a": row.evaluation?.refere_a ?? "",
            "Suivi": [
                row.evaluation?.suivi?.visite_de_suivi ? `Visite de suivi: ${row.evaluation.suivi.visite_de_suivi}` : "",
                row.evaluation?.suivi?.fait_le ? `Fait le: ${row.evaluation.suivi.fait_le}` : ""
            ].filter(Boolean).join(" | "),
            "Prestataire": row.provider?.fullname ?? ""
        };
    }

    function downloadExcel() {
        if (!visibleRows.length) {
            alert("Load report first.");
            return;
        }

        const excelData = visibleRows.map(flattenRow);
        const worksheet = XLSX.utils.json_to_sheet(excelData);
        const workbook = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(workbook, worksheet, "PCMI Red Report");
        XLSX.writeFile(workbook, "pcmi_red_report.xlsx");
    }

    document.getElementById("loadBtn").addEventListener("click", loadReport);
    document.getElementById("pdfBtn").addEventListener("click", downloadPdf);
    document.getElementById("excelBtn").addEventListener("click", downloadExcel);
    searchInput.addEventListener("input", filterVisibleRows);
</script>
</body>
</html>