<?php
// app/views/reports/pcmi_report_frontend.php

$apiUrl = '../../api/reports/clientpcmi_report_api.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PCMI Report</title>
    <link rel="shortcut icon" href="../../../img/favicon.ico" type="image/x-icon" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f4f6fb;
            font-family: Arial, sans-serif;
        }

        .page-wrap {
            padding: 22px;
        }

        .report-card {
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 10px 28px rgba(0, 0, 0, .08);
            overflow: hidden;
        }

        .report-header {
            padding: 20px 24px;
            border-bottom: 1px solid #e9ecef;
            background: linear-gradient(135deg, #f8fafc, #eef3f9);
        }

        .report-title {
            margin: 0;
            font-size: 1.25rem;
            font-weight: 700;
            text-align: center;
        }

        .toolbar {
            padding: 18px 24px;
            border-bottom: 1px solid #e9ecef;
            background: #fff;
        }

        .label-text {
            font-size: .85rem;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .table-shell {
            overflow: auto;
            max-height: 78vh;
        }

        .pcmi-table {
            min-width: 3600px;
            margin-bottom: 0;
            font-size: 12px;
        }

        .pcmi-table th,
        .pcmi-table td {
            border: 1px solid #adb5bd !important;
            vertical-align: top;
            padding: 8px;
            white-space: normal;
        }

        .pcmi-table thead th {
            background: #f1f5f9;
            text-align: center;
            font-weight: 700;
            position: sticky;
            top: 0;
            z-index: 5;
        }

        .mini-line {
            border-bottom: 1px solid #000;
            margin: 4px 0 8px;
            padding-bottom: 8px;
        }

        .section-line {
            border-bottom: 1px solid #000;
            margin: 10px 0;
        }

        .sub-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
            font-size: 11px;
        }

        .sub-table td,
        .sub-table th {
            border: 1px solid #000 !important;
            padding: 4px !important;
        }

        .provider-signature {
            max-width: 95px;
            max-height: 49px;
            object-fit: contain;
            display: block;
            margin: 8px auto 0;
            background: #fff;
        }

        .state-box {
            padding: 30px 20px;
            text-align: center;
        }

        .check-box {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 17px;
            height: 17px;
            border: 1.5px solid #000;
            font-size: 12px;
            font-weight: 700;
            line-height: 1;
            background: #fff;
            color: #000;
            vertical-align: middle;
        }

        .check-box.checked::before {
            content: "✓";
        }

        @media print {
            .toolbar,
            #statusArea {
                display: none !important;
            }

            body {
                background: #fff;
            }

            .page-wrap {
                padding: 0;
            }

            .report-card {
                box-shadow: none;
                border-radius: 0;
            }
        }
    </style>
</head>
<body>
<div class="container-fluid page-wrap">
    <div class="report-card">
        <div class="report-header">
            <h3 class="report-title">Registre des Consultations Externes (Register for Out Patient Department)</h3>
        </div>

        <div class="toolbar">
            <div class="row g-3 align-items-end">
                <div class="col-lg-3 col-md-4">
                    <label class="label-text">Service Range</label>
                    <select id="color" name="color" class="form-select" style="width:300px;">
                        <option value="">Select Service...</option>
                        <option value="white">PCIME | 2 Moths - 5 Years</option>
                        <option value="red">PCIME | 7 Days - 2 Months</option>
                        <option value="yellow">PCIME | 0 - 7 Days</option>
                    </select>
                </div>

                <div class="col-lg-2 col-md-3">
                    <label class="label-text">Date From</label>
                    <input type="date" id="dateFrom" class="form-control">
                </div>

                <div class="col-lg-2 col-md-3">
                    <label class="label-text">Date To</label>
                    <input type="date" id="dateTo" class="form-control">
                </div>

                <div class="col-lg-2 col-md-6">
                    <label class="label-text">Search by Client Code</label>
                    <input type="text" id="searchCode" class="form-control" placeholder="Enter client code">
                </div>

                <div class="col-lg-3 d-flex gap-2 flex-wrap">
                    <button class="btn btn-primary" id="btnLoad">Load Report</button>
                    <button class="btn btn-success" id="btnExcel">Excel</button>
                    <button class="btn btn-danger" id="btnPdf">PDF</button>
                </div>
            </div>
        </div>

        <div id="statusArea"></div>

        <div class="table-shell">
            <table class="table table-bordered pcmi-table" id="pcmiTable">
                <thead>
                <tr>
                    <th rowspan="4">N<sup>o</sup><br>d'ordre</th>
                    <th rowspan="4">CODE</th>
                    <th>Nom Enfant</th>
                    <th>Age en mois</th>
                    <th>Poids</th>
                    <th rowspan="4">NC</th>
                    <th rowspan="4">AC</th>
                    <th rowspan="4">Plaintes actuelles</th>
                    <th colspan="12" rowspan="2">EVALUATION (Cochez le signe présent, écriver si nécessaire) et CLASSIFICATION</th>
                    <th rowspan="4">Evaluer l'alimentation<br>(enfant moin de 2 ans ou si malnutrition)</th>
                    <th rowspan="4">Autres problemes</th>
                    <th rowspan="2">Traitement reçu</th>
                    <th rowspan="4">Conseils à la mère ou au tuteur</th>
                    <th rowspan="4">Quand revenir immédiatement</th>
                    <th rowspan="4">Référé à</th>
                    <th rowspan="4">SUIVI</th>
                    <th rowspan="4">Nom, Prenom et Signature du Prestataire</th>
                </tr>
                <tr>
                    <th>Nom Parents</th>
                    <th></th>
                    <th>Taille</th>
                </tr>
                <tr>
                    <th rowspan="2">Addresse <br>(Secteur/village)</th>
                    <th rowspan="2">Sexe</th>
                    <th rowspan="2">To</th>
                    <th rowspan="2">Signes Generaux de danger</th>
                    <th rowspan="2">Toux et/ou Difficultés Respiratoirres</th>
                    <th rowspan="2">Diarrhée</th>
                    <th colspan="2">Fievre</th>
                    <th rowspan="2">Problemes d'oreille</th>
                    <th rowspan="2">Anemie</th>
                    <th rowspan="2">Etat Nutritionnel</th>
                    <th rowspan="2">Infection à VIH</th>
                    <th rowspan="2">Risque de TB</th>
                    <th rowspan="2">Etat vaccinal</th>
                    <th rowspan="2">Vitamine A et Déparasitage</th>
                    <th rowspan="2">Médicaments reçus/dose(Qté, #fois/jr et # de jrs)</th>
                </tr>
                <tr>
                    <th>num</th>
                    <th>num</th>
                </tr>
                </thead>
                <tbody id="pcmiTableBody">
                <tr>
                    <td colspan="24" class="state-box">Choose a service range and date range, then click Load Report.</td>
                </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
const API_URL = <?= json_encode($apiUrl) ?>;

const colorSelect = document.getElementById('color');
const dateFromInput = document.getElementById('dateFrom');
const dateToInput = document.getElementById('dateTo');
const searchCodeInput = document.getElementById('searchCode');
const btnLoad = document.getElementById('btnLoad');
const btnExcel = document.getElementById('btnExcel');
const btnPdf = document.getElementById('btnPdf');
const statusArea = document.getElementById('statusArea');
const tableBody = document.getElementById('pcmiTableBody');

let allRows = [];
let filteredRows = [];
let renderToken = 0;

function esc(value) {
    if (value === null || value === undefined) return '';
    return String(value)
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

function exists(grouped, pcmid) {
    return !!(grouped && grouped[pcmid] && grouped[pcmid].length > 0);
}

function firstRow(grouped, pcmid) {
    return exists(grouped, pcmid) ? grouped[pcmid][0] : null;
}

function val(grouped, pcmid, fallback = '') {
    const row = firstRow(grouped, pcmid);
    return row && row.value !== null && row.value !== undefined ? row.value : fallback;
}

function commentVal(grouped, pcmid, fallback = '') {
    const row = firstRow(grouped, pcmid);
    return row && row.comment !== null && row.comment !== undefined ? row.comment : fallback;
}

function tick(condition) {
    return `<span class="check-box ${condition ? 'checked' : ''}"></span>`;
}

function yesNoTicks(condition) {
    return condition
        ? `${tick(true)} Oui &nbsp;&nbsp;${tick(false)} No`
        : `${tick(false)} Oui &nbsp;&nbsp;${tick(true)} No`;
}

function posNeg(result) {
    if (String(result) === '1') {
        return `${tick(true)} Positif(+)<br>${tick(false)} Negatif(-)`;
    }
    if (String(result) === '0') {
        return `${tick(false)} Positif(+)<br>${tick(true)} Negatif(-)`;
    }
    return `${tick(false)} Positif(+)<br>${tick(false)} Negatif(-)`;
}

function ageInMonths(ageDate) {
    if (!ageDate) return '';
    const birth = new Date(ageDate);
    if (isNaN(birth.getTime())) return '';
    const now = new Date();
    const months = Math.round((now - birth) / (1000 * 60 * 60 * 24 * 30));
    return months < 0 ? '' : months;
}

function signatureUrl(raw) {
    if (!raw) return '';
    const parts1 = String(raw).split('=');
    if (!parts1[1]) return '';
    const parts2 = parts1[1].split('&');
    return parts2[0] || '';
}

function medicinesHtml(medicines) {
    if (!Array.isArray(medicines) || medicines.length === 0) return '';
    return medicines.map((m, index) => {
        const description = esc(m.description ?? '');
        const posologie = esc(m.posologie ?? '');
        return `${index + 1}-${description}${posologie ? ` <b>(<span class="text-danger">${posologie}</span>)</b>` : ''}`;
    }).join('<br>');
}

function providerHtml(provider) {
    const fullname = esc(provider?.fullname ?? '');
    const sig = signatureUrl(provider?.signature_raw ?? '');
    return `
        <br><br><br><b>${fullname}</b><br><br>
        ${sig ? `<img src="${esc(sig)}" alt="signature" class="provider-signature">` : ''}
    `;
}

function malnutritionSubTable(g) {
    return `
        <table class="sub-table">
            <tr>
                <td style="width:40%;text-align:left;">SD</td>
                <td style="width:20%;text-align:center;">P/T</td>
                <td style="width:20%;text-align:center;">T/A</td>
                <td style="width:20%;text-align:center;">P/A</td>
            </tr>
            <tr>
                <td style="text-align:left;">&nbsp;&lt; -3</td>
                <td style="text-align:center;">${tick(exists(g, 76))}</td>
                <td style="text-align:center;">${tick(exists(g, 77))}</td>
                <td style="text-align:center;">${tick(exists(g, 78))}</td>
            </tr>
            <tr>
                <td style="text-align:left;">&nbsp;Entre -2 et -3</td>
                <td style="text-align:center;">${tick(exists(g, 79))}</td>
                <td style="text-align:center;">${tick(exists(g, 80))}</td>
                <td style="text-align:center;">${tick(exists(g, 81))}</td>
            </tr>
            <tr>
                <td style="text-align:left;">&nbsp;&gt; -2</td>
                <td style="text-align:center;">${tick(exists(g, 82))}</td>
                <td style="text-align:center;">${tick(exists(g, 83))}</td>
                <td style="text-align:center;">${tick(exists(g, 84))}</td>
            </tr>
        </table>
    `;
}

function renderRow(row, index) {
    const g = row.evaluations_grouped || {};
    const patient = row.patient || {};
    const provider = row.provider || {};
    const meta = row.meta || {};

    return `
        <tr data-client-code="${esc(meta.client_id ?? '')}">
            <td class="text-center">${esc(meta.date ?? '')}<hr>${index + 1}</td>
            <td class="text-center">${esc(meta.client_id ?? '')}</td>
            <td class="text-center">${esc(patient.beneficiary ?? '')}<br><br>${esc(patient.chef ?? '')}</td>
            <td class="text-center">${esc(ageInMonths(patient.age ?? ''))}<br><br>${esc(patient.sex ?? '')}</td>
            <td class="text-center">
                <div class="mini-line">${esc(val(g, 210))}&nbsp;grams<br><br></div>
                <div class="mini-line">${esc(val(g, 211))}&nbsp;cm<br><br></div>
                <br><br>${esc(val(g, 212))}&deg; C
            </td>
            <td class="text-center">${tick(exists(g, 214))}</td>
            <td class="text-center">${tick(exists(g, 213))}</td>
            <td class="text-center">${esc(commentVal(g, 215))}</td>

            <td>
                ${tick(exists(g, 1))} Incapable de boir<br>ou de prendre le sein<br>
                ${tick(exists(g, 2))} Vomit tout<br>
                ${tick(exists(g, 3))} Antécédents de convulsions au<br>cours de la maladie actuelle<br>
                ${tick(exists(g, 4))} Léthargique/ inconcient<br>
                ${tick(exists(g, 5))} Convulsions actuelles<br><br><br><br><br><br>
                <div class="section-line">&nbsp;</div><br>
                Signes de danger présent<br>
                ${yesNoTicks(exists(g, 6))}
            </td>

            <td>
                ${yesNoTicks(exists(g, 7))}<br>
                <u><b>${esc(val(g, 8))}</b></u> Jours<br>
                Respiration: <u><b>${esc(val(g, 9))}</b></u> /minute<br>
                ${tick(exists(g, 10))} Respiration rapide<br>
                ${tick(exists(g, 11))} Tirage sous-costal<br>
                ${tick(exists(g, 12))} Stridor<br><br><br><br><br><br><br>
                <div class="section-line">&nbsp;</div><br>
                ${tick(exists(g, 13))} Pneumonie Grave<br>ou Maladie très grave<br>
                ${tick(exists(g, 14))} Pneumonie<br>
                ${tick(exists(g, 15))} Pas de pneumonie: Toux ou
            </td>

            <td>
                ${yesNoTicks(exists(g, 16))}<br>
                <u><b>${esc(val(g, 216))}</b></u> Jours<br>
                ${tick(exists(g, 17))} Diarrhée durant 14 jours<br>
                ${tick(exists(g, 18))} Sang dans les selles<br>
                ${tick(exists(g, 19))} Léthargique/ inconscient<br>
                ${tick(exists(g, 20))} Agité/ Irritable<br>
                ${tick(exists(g, 21))} Yeux enfoncés<br>
                ${tick(exists(g, 22))} Boit avidement<br>
                ${tick(exists(g, 23))} Incapable de boire ou boit difficilement<br>
                ${tick(exists(g, 24))} Pli cutanee s'efface lentement<br>
                ${tick(exists(g, 25))} Pli cutanee s'efface tres lentement<br><br>
                <div class="section-line">&nbsp;</div><br>
                ${tick(exists(g, 26))} Déshydratation sévère<br>
                ${tick(exists(g, 27))} Signe evidents de Déshydratation<br>
                ${tick(exists(g, 28))} Pas de déshydratation<br>
                ${tick(exists(g, 29))} Diarrhée persistante sévère<br>
                ${tick(exists(g, 30))} Diarrhée persistante<br>
                ${tick(exists(g, 31))} Diarrhée sanglante
            </td>

            <td>
                ${yesNoTicks(exists(g, 32))}<br>
                <u><b>${esc(val(g, 33))}</b></u> Jours<br>
                ${tick(exists(g, 34))} Fièvre depuis 7 jours<br>et présente tous les jours<br>
                ${tick(exists(g, 35))} Diarrhée modérée<br>
                ${tick(exists(g, 36))} Vomissements mineurs<br>
                ${tick(exists(g, 37))} Raideur de la nuque<br>
                - Résultats de GE et/ou TDR<br>
                ${posNeg(row.malaria_result ?? '')}<br><br>
                <div class="section-line">&nbsp;</div><br>
                ${tick(exists(g, 39))} Paludisme Grave<br>
                ${tick(exists(g, 40))} Maladie fébrile très Grave<br>
                ${tick(exists(g, 41))} Paludisme simple avec<br>Troubles digestifs mineurs<br>
                ${tick(exists(g, 42))} Paludisme simple<br>
                ${tick(exists(g, 43))} Paludisme peu probable<br><br>
            </td>

            <td>
                ${tick(exists(g, 44))} Antécédents de rougeole au cours des 3 derniers mois<br>
                ${tick(exists(g, 45))} Eruption géneralisée et un des signes suivats:<br>
                &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;${tick(exists(g, 46))} toux<br>
                &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;${tick(exists(g, 47))} yeux rouges<br>
                &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;${tick(exists(g, 48))} écoulement nasal<br>
                -><i><b>Rougeole? ${yesNoTicks(exists(g, 49))}</b></i><br>
                ${tick(exists(g, 50))} Ulcerations dans la bouche<br>
                &nbsp;&nbsp;&nbsp;&nbsp;-Si ulcérations:<br>
                ${tick(exists(g, 51))} profondes et/ou étendues?<br>
                ${tick(exists(g, 52))} Opacités de la cornée<br>
                ${tick(exists(g, 53))} Pus aux yeux<br><br>
                <div class="section-line">&nbsp;</div><br>
                ${tick(exists(g, 54))} Rougeole grave et compliquée<br>
                ${tick(exists(g, 55))} Rougeole avec complications<br>aux yeux et/ou à la Bouche<br>
                ${tick(exists(g, 56))} Rougeole<br>
            </td>

            <td>
                ${yesNoTicks(exists(g, 57))}<br>
                ${tick(exists(g, 58))} Douleur d'oreille<br>
                ${tick(exists(g, 59))} Ecoulement d'oreille depuis <u><b>${esc(val(g, 60))}</b></u>&nbsp;jours<br>
                ${tick(exists(g, 61))} Douleur à la pression du tragus<br>
                ${tick(exists(g, 62))} Gonflement douloureux derrière l'oreille<br><br><br><br><br><br><br><br>
                <div class="section-line">&nbsp;</div><br>
                ${tick(exists(g, 63))} Mastoïdïte<br>
                ${tick(exists(g, 64))} Infection Aigue de l'oreille<br>
                ${tick(exists(g, 65))} Infection chronique de l'oreille<br>
                ${tick(exists(g, 66))} Pas d'infection d'oreille<br>
            </td>

            <td>
                Pâleur palmaire<br>
                ${tick(exists(g, 67))} Sévère<br>
                ${tick(exists(g, 68))} Légère<br>
                ${tick(exists(g, 69))} Absente<br>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;(Pas de pâleur)<br>
                <br><br><br><br><br><br><br>
                <div class="section-line">&nbsp;</div><br>
                ${tick(exists(g, 70))} Anémie sévère<br>
                ${tick(exists(g, 71))} Anémie Légère<br>
                ${tick(exists(g, 72))} Pas d'anémie<br>
            </td>

            <td>
                Œdème des deux pieds?<br>
                ${yesNoTicks(exists(g, 73))}<br>
                Signe de gravite?<br>
                ${yesNoTicks(exists(g, 74))}<br>
                MUAC (en mm) <u><b>${esc(val(g, 75))}</b></u><br><br>
                ${malnutritionSubTable(g)}<br><br><br>
                <div class="section-line">&nbsp;</div><br>
                ${tick(exists(g, 85))} Malnutrition Aigue sévère avec complication<br>
                ${tick(exists(g, 86))} Malnutrition Aigue modérée avec complication<br>
                ${tick(exists(g, 87))} Malnutrition Aigue sévère sans complication<br>
                ${tick(exists(g, 88))} Malnutrition Aigue modérée sans complication<br>
                ${tick(exists(g, 89))} Malnutrition chronique sévère<br>
                ${tick(exists(g, 90))} Malnutrition chronique modérée<br>
                ${tick(exists(g, 91))} Pas de Malnutrition
            </td>

            <td>
                - Sérologie de l'enfant:
                ${tick(exists(g, 92))} (+),
                ${tick(exists(g, 93))} (-),
                ${tick(exists(g, 94))} Non disponible<br>
                Si positif, enfant ≥ 18 mois? ${yesNoTicks(exists(g, 95))}<br>
                Enfant sevré depuis au moins 6 sem.? ${yesNoTicks(exists(g, 96))}<br>
                - PCR à 6 semaines:
                ${tick(exists(g, 97))} (+), ${tick(exists(g, 98))} (-), ${tick(exists(g, 99))} Non disponible<br>
                - PCR de confirmation:
                ${tick(exists(g, 100))} (+), ${tick(exists(g, 101))} (-), ${tick(exists(g, 102))} Non disponible<br>
                - Sérologie de la mère:
                ${tick(exists(g, 103))} (+), ${tick(exists(g, 104))} (-), ${tick(exists(g, 105))} Non disponible<br>
                - Sérologie du père:
                ${tick(exists(g, 106))} (+), ${tick(exists(g, 107))} (-), ${tick(exists(g, 108))} Non disponible
                <div class="section-line">&nbsp;</div>
                <b>Rechercher les signes du VIH symptomatique</b><br>
                ${tick(exists(g, 109))} Pneumonie actuelle<br>
                ${tick(exists(g, 110))} Diarrhée persistante actuelle ou dans les 3 deniers<br>
                ${tick(exists(g, 111))} Ecoulement d'oreille actuel ou dans le passé<br>
                ${tick(exists(g, 112))} Malnutrition<br>
                ${tick(exists(g, 113))} Tuberculose<br>
                ${tick(exists(g, 114))} Ganglions sur deux aires ou plus<br>
                ${tick(exists(g, 115))} Muguet bucal<br>
                ${tick(exists(g, 116))} Gonflement des parotides
                <div class="section-line">&nbsp;</div><br>
                ${tick(exists(g, 117))} Infection VIH confirmée<br>
                ${tick(exists(g, 118))} Infection VIH Possible et/ou exposition au VIH<br>
                ${tick(exists(g, 217))} Infection VIH Probable<br>
                ${tick(exists(g, 119))} Pas d'infection à VIH
            </td>

            <td>
                ${tick(exists(g, 120))} Contact avec TPB+<br>
                ${tick(exists(g, 121))} Toux depuis 14 jours ou plus<br>
                ${tick(exists(g, 122))} Fièvre depuis 14 jours ou plus<br>
                ${tick(exists(g, 123))} Perte de poids ou de gain ponderale<br>
                <b>->Risque de TB:&nbsp;${exists(g,124) ? `${tick(true)} Haut &nbsp;&nbsp;${tick(false)} Faible` : `${tick(false)} Haut &nbsp;&nbsp;${tick(true)} Faible`}</b>
                <div class="section-line">&nbsp;</div>
                ${tick(exists(g, 125))} Toux depuis 14 jours ou plus malgré traitement<br>
                Amoxicilline pdt 5 jrs<br>
                ${tick(exists(g, 126))} Fièvre depuis 14 jours ou plus malgré le traitement<br>
                Amoxy pdt 5 jrs, GE(-) et absence d'autres causes<br>
                <div class="section-line">&nbsp;</div>
                - Microscopie, Culture ou Genexpert: ${exists(g,127) ? `${tick(true)} (+) &nbsp;&nbsp;${tick(false)} (-)` : `${tick(false)} (+) &nbsp;&nbsp;${tick(true)} (-)`}<br>
                - RX Thorax Suggestive: ${tick(exists(g,128))} (+), ${tick(exists(g,129))} (-), ${tick(exists(g,130))} Non dispo<br>
                - IDR ${tick(exists(g,131))} (+), ${tick(exists(g,132))} (-), ${tick(exists(g,133))} Non disponible<br>
                - Sérologie VIH ${tick(exists(g,135))} (+), ${tick(exists(g,136))} (-), ${tick(exists(g,134))} Non disponible
                <div class="section-line">&nbsp;</div><br>
                ${tick(exists(g,137))} TB Pulmonaire Bactériologiquement confirmé<br>
                ${tick(exists(g,138))} TB Pulmonaire Cliniquement Diagnostiqué<br>
                ${tick(exists(g,139))} Exposition à la TB<br>
                ${tick(exists(g,140))} TB Possible<br>
                ${tick(exists(g,141))} TB peu Probable
            </td>

            <td>
                ${tick(exists(g,142))} BCG<br>
                - Polio:<br>
                ${tick(exists(g,143))} 0 ${tick(exists(g,144))} 1 ${tick(exists(g,145))} 2 ${tick(exists(g,146))} 3<br>
                - Pentavalent:<br>
                ${tick(exists(g,147))} 1 ${tick(exists(g,148))} 2 ${tick(exists(g,149))} 3<br>
                - Rotavirus:<br>
                ${tick(exists(g,150))} 1 ${tick(exists(g,151))} 2<br>
                - PCV:<br>
                ${tick(exists(g,152))} 1 ${tick(exists(g,153))} 2 ${tick(exists(g,154))} 3<br>
                - Anti Rougeole et Rubéole:<br>
                ${tick(exists(g,155))} 9 mois ${tick(exists(g,156))} 15 mois<br><br><br><br><br>
                <div class="section-line">&nbsp;</div>
                ${tick(exists(g,157))} Vaccins à administrer ce jour:<br>
                <u><b>${esc(commentVal(g,158))}</b></u>
            </td>

            <td>
                -Vit A reçu au cours <br>des 6 derniers mois<br>
                ${tick(exists(g,159))} Oui ${tick(exists(g,160))} No ${tick(exists(g,161))} N/A<br><br>
                - Mebendazole/ Albendazole<br>reçu au cours<br>des 6 derniers mois<br>
                ${tick(exists(g,162))} Oui ${tick(exists(g,163))} No ${tick(exists(g,164))} N/A<br><br><br><br><br><br><br><br>
                <div class="section-line">&nbsp;</div>
                ${tick(exists(g,165))} Vitamine A à administrer ce jour:<br>
                <u><b>${esc(commentVal(g,166))}</b></u><br>
                ${tick(exists(g,167))} Déparasitage à administrer ce jour:<br>
                <u><b>${esc(commentVal(g,168))}</b></u>
            </td>

            <td>
                -Allaitement au sein: ${yesNoTicks(exists(g,169))}<br>
                Si oui, la nuit? ${yesNoTicks(exists(g,170))}<br>
                Nbre de fois en 24h:<u><b>${esc(val(g,171))}</b></u><br>
                - Autres aliments et liquides:<br>
                ${yesNoTicks(exists(g,172))}<br>
                -Si oui lesquels? <u><b>${esc(commentVal(g,173))}</b></u><br>
                Nbre de fois en 24h:<u><b>${esc(val(g,174))}</b></u><br>
                - Si malnutrition, quantité<br> par repas <u><b>${esc(val(g,175))}</b></u><br>
                - Qui fait manger l'enfant? <u><b>${esc(commentVal(g,176))}</b></u><br>
                -Comment? <u><b>${esc(commentVal(g,177))}</b></u><br><br><br><br><br>
                <div class="section-line">&nbsp;</div>
                ${tick(exists(g,178))} Problème d'alimentation<br>
                ${tick(exists(g,179))} Pas de Problème d'alimentation
            </td>

            <td>
                ${tick(exists(g,180))} Eruption cutanée non spécifique<br>
                ${tick(exists(g,395))} Infection cutanée Gale<br>
                ${tick(exists(g,181))} Infections cutanées Mycoses Superficielles<br>
                ${tick(exists(g,182))} Infections cutanées autres<br>
                ${tick(exists(g,183))} Parassitoses intestinales Méningite presumee<br>
                ${tick(exists(g,184))} Infections des dents et des gencives<br>
                ${tick(exists(g,185))} Infections des voies urinaires<br>
                ${tick(exists(g,186))} Intoxications alimentaires<br>
                ${tick(exists(g,187))} Fractures<br>
                ${tick(exists(g,188))} Traumatismes physiques, autres que les Fractures<br>
                ${tick(exists(g,189))} Autre problemes & préciser<br>
                <u><b>${esc(commentVal(g,189))}</b></u>
            </td>

            <td>${medicinesHtml(row.medicines || [])}</td>

            <td>
                ${tick(exists(g,190))} Allaitement<br>
                ${tick(exists(g,191))} Chauffer l'enfant<br>
                ${tick(exists(g,192))} Espacement des naissances<br>
                ${tick(exists(g,193))} Conseils sur l'alimentation<br>
                ${tick(exists(g,194))} Position au sein<br>
                ${tick(exists(g,397))} traitement à domicile<br>
                ${tick(exists(g,398))} Quand revenir:<br>
                <u><b>${esc(commentVal(g,398))}</b></u>
            </td>

            <td>
                ${tick(exists(g,195))} Est incapable de<br>
                ${tick(exists(g,196))} Devient plus malade<br>
                ${tick(exists(g,197))} Dèveloppe de la<br>
                ${tick(exists(g,198))} Respiration rapid<br>
                ${tick(exists(g,199))} Respiration difficile<br>
                ${tick(exists(g,200))} Sang dans les selles<br>
                ${tick(exists(g,201))} Boit difficilement
            </td>

            <td></td>

            <td>
                Fait le:<u><b>${esc(commentVal(g,203))}</b></u><br>
                <b>-Résultat:<br>&nbsp;</b>
                ${tick(exists(g,204))} Amélioré<br>
                ${tick(exists(g,205))} Détérioré<br>
                ${tick(exists(g,206))} Stationnaire<br>
                ${tick(exists(g,207))} Non documenté<br>
                ${tick(exists(g,208))} Décédé<br>
                <b>-Conduite à tenir:</b><br>
                <u><b>${esc(commentVal(g,209))}</b></u>
            </td>

            <td class="text-center" style="font-size:18px;">
                ${providerHtml(provider)}
            </td>
        </tr>
    `;
}

function showStatus(type, message) {
    if (!message) {
        statusArea.innerHTML = '';
        return;
    }

    const cls = type === 'error'
        ? 'alert alert-danger m-3'
        : type === 'success'
            ? 'alert alert-success m-3'
            : 'alert alert-info m-3';

    statusArea.innerHTML = `<div class="${cls}">${esc(message)}</div>`;
}

function setEmptyMessage(message) {
    tableBody.innerHTML = `<tr><td colspan="24" class="state-box">${esc(message)}</td></tr>`;
}

function applySearchOnly() {
    const keyword = searchCodeInput.value.trim().toUpperCase();

    if (!keyword) {
        filteredRows = [...allRows];
    } else {
        filteredRows = allRows.filter(row => {
            const code = String(row?.meta?.client_id ?? '').toUpperCase();
            return code.includes(keyword);
        });
    }

    renderRowsInBatches(filteredRows);
}

function renderRowsInBatches(rows) {
    renderToken++;
    const token = renderToken;

    if (!rows.length) {
        setEmptyMessage('No data found for the selected filters.');
        return;
    }

    tableBody.innerHTML = '';
    const batchSize = 15;
    let start = 0;

    function paintBatch() {
        if (token !== renderToken) return;

        const slice = rows.slice(start, start + batchSize);
        const html = slice.map((row, index) => renderRow(row, start + index)).join('');
        tableBody.insertAdjacentHTML('beforeend', html);

        start += batchSize;

        if (start < rows.length) {
            requestAnimationFrame(paintBatch);
        }
    }

    requestAnimationFrame(paintBatch);
}

function exportToExcel() {
    const color = colorSelect.value;
    const dateFrom = dateFromInput.value;
    const dateTo = dateToInput.value;

    if (!color) {
        showStatus('error', 'Please select a service range before exporting.');
        return;
    }

    if (!dateFrom || !dateTo) {
        showStatus('error', 'Please choose both Date From and Date To before exporting.');
        return;
    }

    window.open(`../../pdf-excel/pcmi_excel.php?color=${encodeURIComponent(color)}&date_from=${encodeURIComponent(dateFrom)}&date_to=${encodeURIComponent(dateTo)}`, '_blank');
}

function exportToPdf() {
    const color = colorSelect.value;
    const dateFrom = dateFromInput.value;
    const dateTo = dateToInput.value;

    if (!color) {
        showStatus('error', 'Please select a service range before exporting.');
        return;
    }

    if (!dateFrom || !dateTo) {
        showStatus('error', 'Please choose both Date From and Date To before exporting.');
        return;
    }

    window.open(`../../pdf-excel/pcmi_pdf.php?color=${encodeURIComponent(color)}&date_from=${encodeURIComponent(dateFrom)}&date_to=${encodeURIComponent(dateTo)}`, '_blank');
}

async function loadReport() {
    const color = colorSelect.value;
    const dateFrom = dateFromInput.value;
    const dateTo = dateToInput.value;

    if (!color) {
        showStatus('error', 'Please select a service range.');
        return;
    }

    if (!dateFrom || !dateTo) {
        showStatus('error', 'Please choose both Date From and Date To.');
        return;
    }

    if (dateFrom > dateTo) {
        showStatus('error', 'Date From cannot be greater than Date To.');
        return;
    }

    showStatus('info', 'Loading report...');
    setEmptyMessage('Loading data, please wait...');

    try {
        const params = new URLSearchParams();
        params.set('color', color);
        params.set('date_from', dateFrom);
        params.set('date_to', dateTo);

        const response = await fetch(`${API_URL}?${params.toString()}`, {
            headers: { 'Accept': 'application/json' }
        });

        const raw = await response.text();
        let json;

        try {
            json = JSON.parse(raw);
        } catch (e) {
            throw new Error(`Invalid JSON returned by API: ${raw.substring(0, 300)}`);
        }

        if (!response.ok || !json.success) {
            throw new Error(json.message || 'Failed to load report.');
        }

        allRows = Array.isArray(json.data) ? json.data : [];
        applySearchOnly();
        showStatus('success', `Loaded ${allRows.length} record(s).`);
    } catch (error) {
        setEmptyMessage(error.message || 'Failed to load data.');
        showStatus('error', error.message || 'Failed to load data.');
    }
}

btnLoad.addEventListener('click', loadReport);
btnExcel.addEventListener('click', exportToExcel);
btnPdf.addEventListener('click', exportToPdf);
searchCodeInput.addEventListener('input', applySearchOnly);
</script>
</body>
</html>