<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maternal Health Follow-up</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .modal-custom {
            display: none;
            position: fixed;
            z-index: 1050;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0, 0, 0, 0.7);
        }

        .modal-content-custom {
            background-color: #fff;
            margin: 1% auto;
            padding: 20px;
            border: 1px solid #888;
            width: 95%;
            max-width: 1200px;
            border-radius: 10px;
            overflow-y: auto;
            max-height: 90vh;
        }

        .patient-header {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .info-section {
            border: 2px solid #ffc107;
            border-radius: 8px;
            padding: 15px;
            margin: 10px;
            font-size: 14px;
        }

        .obstetric-history {
            background-color: #f8f9fa;
        }

        .additional-info {
            background-color: azure;
        }

        .close-btn {
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            color: #dc3545;
            border: 1px solid #dc3545;
            border-radius: 50%;
            width: 35px;
            height: 35px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: white;
        }

        .close-btn:hover {
            background-color: #dc3545;
            color: white;
        }

        .contact-tabs .nav-link {
            background-color: #d0e4fe;
            color: #000;
            border-radius: 5px;
            margin: 5px;
            border: none;
        }

        .contact-tabs .nav-link.active {
            background-color: #0d6efd;
            color: white;
        }

        .tab-content-area {
            background-color: #d0e4fe;
            border-radius: 8px;
            border: 1px solid #6c757d;
            min-height: 300px;
            padding: 15px;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        .data-table th,
        .data-table td {
            border: 1px solid #dee2e6;
            padding: 8px;
            text-align: center;
        }

        .data-table th {
            background-color: #e9ecef;
            font-weight: bold;
        }

        .split-cell {
            position: relative;
            padding: 0;
        }

        .split-content {
            display: flex;
            height: 100%;
        }

        .split-horizontal {
            flex-direction: column;
        }

        .split-top,
        .split-bottom {
            flex: 1;
            padding: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .split-top {
            border-bottom: 1px solid #dee2e6;
        }

        .highlight-text {
            color: #fd7e14;
            font-size: 1.1em;
            font-weight: bold;
        }

        .form-field {
            margin-bottom: 10px;
        }

        .form-field label {
            font-weight: bold;
            margin-right: 10px;
        }

        .underline-input {
            border-bottom: 1px solid #000;
            display: inline-block;
            min-width: 100px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div id="followupModal" class="modal-custom">
        <div class="modal-content-custom">
            <!-- Header Section -->
            <div class="patient-header">
                <div class="row align-items-center">
                    <div class="col-md-10">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-field">
                                    <label>CODE:</label>
                                    <span class="highlight-text" id="clientId">PAT-001</span>
                                </div>
                                <div class="form-field">
                                    <label>UPID:</label>
                                    <span id="upid">12345</span>
                                </div>
                                <div class="form-field">
                                    <label>NAME:</label>
                                    <span id="patientName">JANE DOE</span>
                                </div>
                                <div class="form-field">
                                    <label>AGE:</label>
                                    <span class="highlight-text" id="patientAge">25 yrs</span>
                                    <span id="birthDate">(15 Jan 1999)</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-field">
                                    <label>Sex:</label>
                                    <span id="gender">Female</span>
                                </div>
                                <div class="form-field">
                                    <label>Insurance:</label>
                                    <span id="insurance">CBHI - Family</span>
                                </div>
                                <div class="form-field">
                                    <label>CATEGORY:</label>
                                    <span class="highlight-text" id="category">Pregnant</span>
                                </div>
                                <div class="form-field">
                                    <label>Chef de Famille:</label>
                                    <span id="familyHead">JOHN DOE</span>
                                </div>
                                <div class="form-field">
                                    <label>PHONE:</label>
                                    <span id="phone">+250 788 123 456</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <button type="button" class="close-btn" onclick="closeFollowupModal()">
                            &times;
                        </button>
                    </div>
                </div>
            </div>

            <!-- Main Content -->
            <div class="row">
                <!-- Patient Details Section -->
                <div class="col-md-4 info-section">
                    <div class="form-field">
                        <label>Date de contact:</label>
                        <span id="contactDate">17 Jun 2025</span>
                    </div>
                    <div class="form-field">
                        <label>District:</label>
                        <span id="district">KIGALI</span>
                    </div>
                    <div class="form-field">
                        <label>Sector:</label>
                        <span id="sector">KACYIRU</span>
                    </div>
                    <div class="form-field">
                        <label>Cell:</label>
                        <span id="cell">KAMATAMU</span>
                    </div>
                    <div class="form-field">
                        <label>Village:</label>
                        <span id="village">VILLAGE A</span>
                    </div>
                    <div class="form-field">
                        <label>Zone:</label>
                        <span id="zone">ZONE 1</span>
                    </div>
                </div>

                <!-- Obstetric History -->
                <div class="col-md-4 info-section obstetric-history">
                    <h6 class="text-info mb-3">Historique Obstétricale</h6>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-field">
                                <label>État matrimonial:</label>
                                <span id="maritalStatus">Mariée</span>
                            </div>
                            <div class="form-field">
                                <label>Gestité:</label>
                                <span id="gestite">2</span>
                            </div>
                            <div class="form-field">
                                <label>Parité:</label>
                                <span id="parite">1</span>
                            </div>
                            <div class="form-field">
                                <label>Enfants vivants:</label>
                                <span id="livingChildren">1</span>
                            </div>
                            <div class="form-field">
                                <label>Morts-nés:</label>
                                <span id="stillbirths">0</span>
                            </div>
                            <div class="form-field">
                                <label>Avortements:</label>
                                <span id="abortions">0</span>
                            </div>
                            <div class="form-field">
                                <label>Césariennes:</label>
                                <span id="cesareans">0</span>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-field">
                                <label>Date de naissance:</label>
                                <div class="underline-input" id="birthDateChild">15/01/2020</div>
                                <div><label>Statut:</label> <span id="childStatus">Vivant</span></div>
                            </div>
                            <div class="form-field">
                                <label>DDR:</label>
                                <span id="lmp">01/12/2024</span>
                            </div>
                            <div class="form-field">
                                <label>DPA:</label>
                                <span id="edd">08/09/2025</span>
                            </div>
                            <div class="form-field">
                                <label>Âge gest.:</label>
                                <span id="gestationalAge">28 semaines</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Additional Information -->
                <div class="col-md-4 info-section additional-info">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-field">
                                <label>PPFP counselling:</label>
                                <span id="ppfpCounselling">Oui</span>
                            </div>
                            <div class="form-field">
                                <label>Date TD1:</label>
                                <span id="td1Date">15/01/2025</span>
                            </div>
                            <div class="form-field">
                                <label>Date TD2:</label>
                                <span id="td2Date">15/02/2025</span>
                            </div>
                            <div class="form-field">
                                <label>ITBN:</label>
                                <div class="underline-input">Oui</div>
                                <div id="itbnDate">10/01/2025</div>
                            </div>
                            <div class="form-field">
                                <label>Partner HIV testing:</label>
                                <div class="underline-input">Oui</div>
                                <div id="partnerHivDate">05/01/2025</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-field">
                                <label>Syphilis test:</label>
                                <div class="underline-input">Négatif</div>
                                <div id="syphilisDate">05/01/2025</div>
                            </div>
                            <div class="form-field">
                                <label>2nd HIV test:</label>
                                <div class="underline-input">Négatif</div>
                                <div id="hiv2Date">15/02/2025</div>
                            </div>
                            <div class="form-field">
                                <label>3rd HIV test:</label>
                                <div class="underline-input">N/A</div>
                                <div id="hiv3Date">N/A</div>
                            </div>
                            <div class="form-field">
                                <label>Referred to PMTCT:</label>
                                <span id="pmtctReferred">Non</span>
                            </div>
                            <div class="form-field">
                                <label>Observation:</label>
                                <div class="underline-input">RAS</div>
                                <div id="observationDate">17/06/2025</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabs Section -->
            <div class="mt-4">
                <ul class="nav nav-tabs contact-tabs" id="contactTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="contact1-tab" data-bs-toggle="tab" data-bs-target="#contact1" type="button" role="tab">
                            1ère contact
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="contact2-tab" data-bs-toggle="tab" data-bs-target="#contact2" type="button" role="tab">
                            2ème contact
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="contact3-tab" data-bs-toggle="tab" data-bs-target="#contact3" type="button" role="tab">
                            3ème contact
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="contact4-tab" data-bs-toggle="tab" data-bs-target="#contact4" type="button" role="tab">
                            4ème contact
                        </button>
                    </li>
                </ul>

                <div class="tab-content tab-content-area" id="contactTabContent">
                    <div class="tab-pane fade show active" id="contact1" role="tabpanel">
                        <h6 class="mb-3">Premier Contact - Données Cliniques</h6>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Poids (kg)</th>
                                    <th>TA (mmHg)</th>
                                    <th>Pouls</th>
                                    <th>Temp (°C)</th>
                                    <th>HU (cm)</th>
                                    <th>BCF</th>
                                    <th>Présentation</th>
                                    <th>Œdème</th>
                                    <th>Albumine</th>
                                    <th>Fer/Folate</th>
                                    <th>Conseils</th>
                                    <th class="split-cell">
                                        <div class="split-content split-horizontal">
                                            <div class="split-top">Proch. RDV</div>
                                            <div class="split-bottom">Signature</div>
                                        </div>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>17/06/25</td>
                                    <td>65</td>
                                    <td>120/80</td>
                                    <td>72</td>
                                    <td>36.5</td>
                                    <td>28</td>
                                    <td>140</td>
                                    <td>Céphalique</td>
                                    <td>Non</td>
                                    <td>Négatif</td>
                                    <td>Donné</td>
                                    <td>Nutrition</td>
                                    <td class="split-cell">
                                        <div class="split-content split-horizontal">
                                            <div class="split-top">01/07/25</div>
                                            <div class="split-bottom">Dr. Smith</div>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="tab-pane fade" id="contact2" role="tabpanel">
                        <h6 class="mb-3">Deuxième Contact - Suivi</h6>
                        <p class="text-muted">Données du deuxième contact à saisir...</p>
                    </div>
                    
                    <div class="tab-pane fade" id="contact3" role="tabpanel">
                        <h6 class="mb-3">Troisième Contact - Suivi</h6>
                        <p class="text-muted">Données du troisième contact à saisir...</p>
                    </div>
                    
                    <div class="tab-pane fade" id="contact4" role="tabpanel">
                        <h6 class="mb-3">Quatrième Contact - Suivi</h6>
                        <p class="text-muted">Données du quatrième contact à saisir...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        function closeFollowupModal() {
            document.getElementById('followupModal').style.display = 'none';
        }

        function showFollowupModal() {
            document.getElementById('followupModal').style.display = 'block';
        }

        // Sample data loading function
        function loadPatientData(patientData) {
            const fields = {
                'clientId': patientData.client_id,
                'upid': patientData.upid,
                'patientName': patientData.name,
                'patientAge': patientData.age,
                'birthDate': patientData.birth_date,
                'gender': patientData.gender,
                'insurance': patientData.insurance,
                'category': patientData.category,
                'familyHead': patientData.family_head,
                'phone': patientData.phone,
                'contactDate': patientData.contact_date,
                'district': patientData.district,
                'sector': patientData.sector,
                'cell': patientData.cell,
                'village': patientData.village,
                'zone': patientData.zone
            };

            Object.keys(fields).forEach(fieldId => {
                const element = document.getElementById(fieldId);
                if (element && fields[fieldId]) {
                    element.textContent = fields[fieldId];
                }
            });
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('followupModal');
            if (event.target === modal) {
                closeFollowupModal();
            }
        }

        // Example: Show modal on page load (remove this in actual implementation)
        document.addEventListener('DOMContentLoaded', function() {
            // Uncomment to show modal on load
            // showFollowupModal();
        });
    </script>
</body>
</html>