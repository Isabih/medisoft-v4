<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>ANC File - Antenatal Care</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      font-size: 0.85rem;
      background: #fff;
      color: #000;
    }

    .card {
      border: 1px solid #000;
      border-radius: 0;
      margin-bottom: 1rem;
    }

    .card-header {
      font-weight: bold;
      background: #fff;
      color: #000;
      border-bottom: 1px solid #000;
    }

    .line-field {
      border-bottom: 1px solid #000;
      min-height: 18px;
      margin-bottom: 6px;
    }

    .antenatal-table th,
    .antenatal-table td {
      vertical-align: middle;
      font-size: 12px;
    }

    .antenatal-table th,
    .antenatal-table td {
      vertical-align: middle;
      font-size: 12px;
    }

    .rotate-text {
      writing-mode: vertical-rl;
      transform: rotate(180deg);
      white-space: nowrap;
    }

    .black-cell {
      background-color: black;
    }
  </style>
</head>

<body>
  <div class="container my-3">
    <?php
    $client_id = $_GET['client_id'] ?? ''; // Example client ID
    $date = date('Y-m-d'); // Example date
    include '../php/anc.php';
    $client = getClientIdentification($client_id);
    $address = getAddress();
    ?>
    <h4 class="text-center mb-3">ANTENATAL CARE FILE</h4>

    <!-- CLIENT IDENTIFICATION -->
    <div class="card">
      <div class="card-header">CLIENT IDENTIFICATION</div>
      <div class="card-body">
        <div class="row g-2">
          <div class="col-md-4">
            <div>Hospital</div>
            <div class="line-field"><?= htmlspecialchars($address['hospital'] ?? '') ?></div>
          </div>
          <div class="col-md-4">
            <div>Health Center</div>
            <div class="line-field"><?= htmlspecialchars($address['hc'] ?? '') ?></div>
          </div>
          <div class="col-md-4">
            <div>Health Post</div>
            <div class="line-field"><?= htmlspecialchars($address['hp'] ?? '') ?></div>
          </div>
          <div class="col-md-4">
            <div>Names</div>
            <div class="line-field"><?= htmlspecialchars($client['beneficiary'] ?? '') ?></div>
          </div>
          <div class="col-md-4">
            <div>Date of Birth / Age</div>
            <div class="line-field"><?= htmlspecialchars($client['age'] ?? '') ?></div>
          </div>
          <div class="col-md-4">
            <div>Marital Status</div>
            <div class="line-field">Married</div>
          </div>
          <div class="col-md-4">
            <div>Partner’s Name</div>
            <div class="line-field"><?= htmlspecialchars($client['partner_name'] ?? '') ?></div>
          </div>
          <div class="col-md-4">
            <div>Partner’s Age</div>
            <div class="line-field"><?= htmlspecialchars($client['age'] ?? '') ?></div>
          </div>
          <div class="col-md-4">
            <div>Employment</div>
            <div class="line-field"><?= htmlspecialchars($client['employment'] ?? '') ?></div>
          </div>
          <div class="col-md-4">
            <div>Blood Group & Rhesus</div>
            <div class="line-field"><?= htmlspecialchars($client['blood_group'] ?? '') ?></div>
          </div>
          <div class="col-md-4">
            <div>Village</div>
            <div class="line-field"><?= htmlspecialchars($client['village'] ?? '') ?></div>
          </div>
          <div class="col-md-4">
            <div>Cell</div>
            <div class="line-field"><?= htmlspecialchars($client['cellule'] ?? '') ?></div>
          </div>
          <div class="col-md-4">
            <div>Sector</div>
            <div class="line-field"><?= htmlspecialchars($client['sector'] ?? '') ?></div>
          </div>
          <div class="col-md-4">
            <div>District</div>
            <div class="line-field"><?= htmlspecialchars($client['district'] ?? '') ?></div>
          </div>
          <div class="col-md-4">
            <div>Province</div>
            <div class="line-field"><?= htmlspecialchars($client['province'] ?? '') ?></div>
          </div>
          <div class="col-md-4">
            <div>Phone Number</div>
            <div class="line-field"><?= htmlspecialchars($client['tel'] ?? '') ?></div>
          </div>
          <div class="col-md-4">
            <div>Education</div>
            <div class="line-field"><?= htmlspecialchars($client['education'] ?? '') ?></div>
          </div>
          <div class="col-md-4">
            <div>Ubudehe Category</div>
            <div class="line-field"><?= htmlspecialchars($client['ubudehe'] ?? '') ?></div>
          </div>
          <div class="col-md-4">
            <div>Religion</div>
            <div class="line-field"><?= htmlspecialchars($client['religion'] ?? '') ?></div>
          </div>
          <div class="col-md-4">
            <div>Contact Number</div>
            <div class="line-field"><?= htmlspecialchars($client['tel'] ?? '') ?></div>
          </div>
          <div class="col-md-4">
            <div>Accompanied by partner?</div>
            <div class="line-field">Yes</div>
          </div>
        </div>
      </div>
    </div>

    <!-- OBSTETRIC HISTORY -->
    <div class="card">
      <div class="card-header">OBSTETRIC HISTORY</div>
      <div class="card-body">
        <div class="row g-2">
          <div class="col-md-4">
            <div>Gravida (G)</div>
            <div class="line-field"></div>
          </div>
          <div class="col-md-4">
            <div>Term deliveries</div>
            <div class="line-field">C Section</div>
          </div>
          <div class="col-md-4">
            <div>Premature deliveries</div>
            <div class="line-field"></div>
          </div>
          <div class="col-md-4">
            <div>Abortions</div>
            <div class="line-field">1</div>
          </div>
          <div class="col-md-4">
            <div>Parity alive</div>
            <div class="line-field">2</div>
          </div>
          <div class="col-md-4">
            <div>Age of last born</div>
            <div class="line-field"></div>
          </div>
          <div class="col-md-4">
            <div>Alive children</div>
            <div class="line-field">3</div>
          </div>
          <div class="col-md-4">
            <div>LMP</div>
            <div class="line-field"></div>
          </div>
          <div class="col-md-4">
            <div>EDD</div>
            <div class="line-field"></div>
          </div>
        </div>
      </div>
    </div>

    <!-- A. GENERAL INFORMATION -->
    <div class="card">
      <div class="card-header">A. General Information of Pregnant Woman</div>
      <div class="card-body">
        <table class="table table-bordered table-sm text-center">
          <thead>
            <tr>
              <th>Question</th>
              <th>Yes</th>
              <th>No</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td>Surgical history or cervical trauma or cerclage</td>
              <td>yes</td>
              <td></td>
            </tr>
            <tr>
              <td>History of Diabetes</td>
              <td>Yes</td>
              <td></td>
            </tr>
            <tr>
              <td>History of Kidney problems</td>
              <td></td>
              <td>No</td>
            </tr>
            <tr>
              <td>History of Heart disease</td>
              <td></td>
              <td>No</td>
            </tr>
            <tr>
              <td>History of gynecological problem</td>
              <td>Yes</td>
              <td></td>
            </tr>
            <tr>
              <td>History of Tuberculosis</td>
              <td>Yes</td>
              <td></td>
            </tr>
            <tr>
              <td>Currently taking medicines? (If yes, mention)</td>
              <td></td>
              <td>No</td>
            </tr>
            <tr>
              <td>Any medical allergies? (If yes, mention)</td>
              <td></td>
              <td>No</td>
            </tr>
            <tr>
              <td>Does she take alcohol?</td>
              <td>Yes</td>
              <td></td>
            </tr>
            <tr>
              <td>Does she take tobacco?</td>
              <td></td>
              <td>No</td>
            </tr>
            <tr>
              <td>History of psychological problems?</td>
              <td></td>
              <td>No</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- B. CLINICAL CONSIDERATION -->
    <div class="card">
      <div class="card-header">B. Clinical Consideration of Pregnant Woman</div>
      <div class="card-body">
        <table class="table table-bordered table-sm">
          <thead>
            <tr>
              <th>#</th>
              <th>Consideration</th>
              <th>Yes</th>
              <th>No</th>
              <th>Comments</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td>1</td>
              <td>History of premature delivery</td>
              <td>Yes</td>
              <td></td>
              <td></td>
            </tr>
            <tr>
              <td>2</td>
              <td>History of birth disability</td>
              <td>Yes</td>
              <td></td>
              <td></td>
            </tr>
            <tr>
              <td>3</td>
              <td>Previous cesarean section</td>
              <td></td>
              <td>No</td>
              <td></td>
            </tr>
            <tr>
              <td>4</td>
              <td>History of stillbirth/neonatal death</td>
              <td></td>
              <td>No</td>
              <td></td>
            </tr>
            <tr>
              <td>5</td>
              <td>Recurrent abortion (3 times)</td>
              <td>Yes</td>
              <td></td>
              <td></td>
            </tr>
            <tr>
              <td>6</td>
              <td>History of newborn &lt; 2.5 kg</td>
              <td></td>
              <td>No</td>
              <td></td>
            </tr>
            <tr>
              <td>7</td>
              <td>History of macrosomia ≥ 4 kg</td>
              <td></td>
              <td>No</td>
              <td></td>
            </tr>
            <tr>
              <td>8</td>
              <td>Hypertension disorders</td>
              <td>Yes</td>
              <td></td>
              <td></td>
            </tr>
            <tr>
              <td>9</td>
              <td>Multiple pregnancy</td>
              <td></td>
              <td>No</td>
              <td></td>
            </tr>
            <tr>
              <td>10</td>
              <td>Vaginal bleeding</td>
              <td></td>
              <td>No</td>
              <td></td>
            </tr>
            <tr>
              <td>11</td>
              <td>Use of Family Planning before this pregnancy</td>
              <td>Yes</td>
              <td></td>
              <td></td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
    <!-- C. ANTENATAL CONSULTATION -->
    <div class="card">
      <div class="card-header">C. Antenatal Consultation</div>
      <div class="card-body">
        <table class="table table-bordered table-sm text-center antenatal-table">
          <thead>
            <tr>
              <th rowspan="2"><span class="rotate-text">Number of consults</span></th>
              <th rowspan="2">Date</th>
              <th rowspan="2">Cervical cancer screening<br>(normal/abnormal)</th>
              <th colspan="2">Gestation age (Weeks)</th>
              <th rowspan="2"><span class="rotate-text">Temperature</span></th>
              <th rowspan="2"><span class="rotate-text">Heart Rate</span></th>
              <th rowspan="2"><span class="rotate-text">Weight (kg)</span></th>
              <th rowspan="2"><span class="rotate-text">Height (cm)</span></th>
              <th rowspan="2"><span class="rotate-text">BMI</span></th>
              <th rowspan="2"><span class="rotate-text">MUAC (cm)</span></th>
              <th rowspan="2"><span class="rotate-text">Fundal Height (cm)</span></th>
              <th rowspan="2"><span class="rotate-text">Fetal presentation</span></th>
              <th rowspan="2"><span class="rotate-text">Fetal Heart Rate</span></th>
              <th rowspan="2"><span class="rotate-text">Estimated Fetal Weight (EFW)</span></th>
              <th rowspan="2"><span class="rotate-text">Amniotic Fluid Index (AFI)</span></th>
              <th colspan="3">Ultrasound Results</th>
              <th rowspan="2"><span class="rotate-text">Referred Y/N</span></th>
              <th rowspan="2">Remarks (or refer for consult / reason for referral)</th>
            </tr>
            <tr>
              <th><span class="rotate-text">LMP</span></th>
              <th><span class="rotate-text">Ultrasound</span></th>
              <th><span class="rotate-text">Multiple foetus</span></th>
              <th><span class="rotate-text">Amniotic fluid</span></th>
              <th><span class="rotate-text">Number of foetus</span></th>
            </tr>
          </thead>
          <?php
          $consults = getConsultations($client_id); // array of consultations
          ?>
          <tbody>
            <?php for ($i = 0; $i < 2; $i++): ?> <!-- Assuming you have 8 rows in your template -->
              <tr>
                <td><?= $i + 1 ?></td> <!-- Number of consults -->
                <td><?= isset($consults[$i]['date']) ? htmlspecialchars($consults[$i]['date']) : '' ?></td>
                <td>
                  <?= isset($consults[$i]['cervical_screening']) ? htmlspecialchars($consults[$i]['cervical_screening']) : '' ?>
                </td>
                <td><?= isset($consults[$i]['ga_week1']) ? htmlspecialchars($consults[$i]['ga_week1']) : '' ?></td>
                <td><?= isset($consults[$i]['ga_week2']) ? htmlspecialchars($consults[$i]['ga_week2']) : '' ?></td>
                <td><?= isset($consults[$i]['temperature']) ? htmlspecialchars($consults[$i]['temperature']) : '' ?></td>
                <td><?= isset($consults[$i]['heart_rate']) ? htmlspecialchars($consults[$i]['heart_rate']) : '' ?></td>
                <td><?= isset($consults[$i]['weight']) ? htmlspecialchars($consults[$i]['weight']) : '' ?></td>
                <td class="black-cell">
                  <?= isset($consults[$i]['height']) ? htmlspecialchars($consults[$i]['height']) : '' ?>
                </td>
                <td><?= isset($consults[$i]['bmi']) ? htmlspecialchars($consults[$i]['bmi']) : '' ?></td>
                <td><?= isset($consults[$i]['muac']) ? htmlspecialchars($consults[$i]['muac']) : '' ?></td>
                </td>
                <td>
                  <?= isset($consults[$i]['fetal_presentation']) ? htmlspecialchars($consults[$i]['fetal_presentation']) : '' ?>
                </td>
                <td><?= isset($consults[$i]['fetal_hr']) ? htmlspecialchars($consults[$i]['fetal_hr']) : '' ?></td>
                <td><?= isset($consults[$i]['efw']) ? htmlspecialchars($consults[$i]['efw']) : '' ?></td>
                <td><?= isset($consults[$i]['afi']) ? htmlspecialchars($consults[$i]['afi']) : '' ?></td>
                <td><?= isset($consults[$i]['ultrasound1']) ? htmlspecialchars($consults[$i]['ultrasound1']) : '' ?></td>
                <td><?= isset($consults[$i]['ultrasound2']) ? htmlspecialchars($consults[$i]['ultrasound2']) : '' ?></td>
                <td><?= isset($consults[$i]['ultrasound3']) ? htmlspecialchars($consults[$i]['ultrasound3']) : '' ?></td>
                <td><?= isset($consults[$i]['referred']) ? htmlspecialchars($consults[$i]['referred']) : '' ?></td>
                <td><?= isset($consults[$i]['remarks']) ? htmlspecialchars($consults[$i]['remarks']) : '' ?></td>
              </tr>
            <?php endfor; ?>
          </tbody>
        </table>

        <div class="notes mt-2">
          <small>
            EFW = Estimated fetal weight | AFI = Amniotic Fluid Index<br>
            Fetal presentation: 1. Cephalic &nbsp; 2. Breech &nbsp; 3. Transverse &nbsp; 4. Unknown
          </small>
        </div>
      </div>
    </div>

    <!-- D. LABORATORY EXAMS -->
    <div class="card">
      <div class="card-header">D. Laboratory Exams</div>
      <div class="card-body">
        <table class="table table-bordered table-sm text-center align-middle">
          <thead>
            <tr>
              <th rowspan="2">Number of Contacts</th>
              <th colspan="3">Urinary test</th>
              <th colspan="4">Full blood count</th>
              <th colspan="7">Blood analysis</th>
              <th rowspan="2">Additional information</th>
            </tr>
            <tr>
              <th><span class="rotate-text">Glucosuria</span></th>
              <th><span class="rotate-text">Proteinuria</span></th>
              <th><span class="rotate-text">Urinalysis (ECBU)</span></th>

              <th><span class="rotate-text">WBC</span></th>
              <th><span class="rotate-text">RBC</span></th>
              <th><span class="rotate-text">Hb</span></th>
              <th><span class="rotate-text">Plt</span></th>

              <th><span class="rotate-text">Blood type and Rhesus</span></th>
              <th><span class="rotate-text">RPR NP</span></th>
              <th><span class="rotate-text">HIV NP</span></th>
              <th><span class="rotate-text">Malaria NP</span></th>
              <th><span class="rotate-text">Hepatitis B NP</span></th>
              <th><span class="rotate-text">Hepatitis C NP</span></th>
              <th><span class="rotate-text">Glycemia</span></th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td>1</td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
            </tr>
            <tr>
              <td>2</td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
            </tr>
            <tr>
              <td>3</td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
            </tr>
            <tr>
              <td>4</td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
            </tr>
            <tr>
              <td>5</td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
            </tr>
            <tr>
              <td>6</td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
            </tr>
            <tr>
              <td>7</td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
            </tr>
            <tr>
              <td>8</td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- E. PREVENTIVE MEASURES -->
    <div class="card">
      <div class="card-header">E. Preventive Measures</div>
      <div class="card-body">
        <table class="table table-bordered table-sm text-center align-middle">
          <thead>
            <tr>
              <th>Number of Contacts</th>
              <th><span class="rotate-text">Provision of Iron/Folic Acid (Y/N)</span></th>
              <th><span class="rotate-text">Provision of Mebendazole (Y/N)</span></th>
              <th><span class="rotate-text">Tetanus & diphtheria vaccines TD (Y/N)</span></th>
              <th><span class="rotate-text">Calcium (Y/N)</span></th>
              <th><span class="rotate-text">Provision of mosquito net (Y/N)</span></th>
              <th><span class="rotate-text">Treatment of urinary infection (Y/N)</span></th>
              <th><span class="rotate-text">RDV</span></th>
              <th><span class="rotate-text">Name of health provider</span></th>
              <th><span class="rotate-text">Signature</span></th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td>1</td>
              <td>Yes</td>
              <td>No</td>
              <td>No</td>
              <td>No</td>
              <td>Yes</td>
              <td>Yes</td>
              <td>No</td>
              <td>yes</td>
              <td>No</td>
            </tr>
            <!-- <tr>
              <td>2</td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
              <td></td>
            </tr> -->

          </tbody>
        </table>
      </div>
    </div>
    <!-- HEALTH EDUCATION -->
    <div class="card">
      <div class="card-header">Health Education</div>
      <div class="card-body">
        <table class="table table-bordered table-sm text-center health-edu-table">
          <thead>
            <tr>
              <th><span class="rotate-text">Number of contacts</span></th>
              <th><span class="rotate-text">Family planning</span></th>
              <th><span class="rotate-text">Post partum family planning</span></th>
              <th><span class="rotate-text">Malaria prevention</span></th>
              <th><span class="rotate-text">HIV Prevention</span></th>
              <th><span class="rotate-text">Nutrition</span></th>
              <th><span class="rotate-text">Hygiene</span></th>
              <th><span class="rotate-text">Caffeine prevention</span></th>
              <th><span class="rotate-text">To avoid Alcohol and tobacco, medicine not prescribed by provider</span>
              </th>
              <th><span class="rotate-text">Avoid domestic violence</span></th>
              <th><span class="rotate-text">Mental health</span></th>
              <th><span class="rotate-text">Danger signs</span></th>
              <th><span class="rotate-text">Pregnancy complications</span></th>
              <th><span class="rotate-text">ANC Calendar</span></th>
              <th><span class="rotate-text">Birth preparedness</span></th>
            </tr>
          </thead>
          <tbody>
            <?php
            // This should be in your PHP file before the <td> loop
            $healthItems = getHealthEducationItems($client_id);

            // Convert to associative array for fast lookup
            $healthMap = [];
            foreach ($healthItems as $entry) {
              $healthMap[$entry['item']] = $entry['value'];
            }

            // Define fixed list of items in display order (must match <th>)
            $expectedItems = [
              'Number of contacts',
              'Family planning',
              'Post partum family planning',
              'Malaria prevention',
              'HIV Prevention',
              'Nutrition',
              'Hygiene',
              'Caffeine prevention',
              'Avoid Alcohol and tobacco, medicine not prescribed by provider',
              'Avoid domestic violence',
              'Mental health',
              'Danger signs',
              'Pregnancy complications',
              'ANC Calendar',
              'Birth preparedness'
            ];
            ?>
            <tr>
              <?php
              foreach ($expectedItems as $label) {
                $value = isset($healthMap[$label]) ? $healthMap[$label] : 'No'; // or 'N/A' if you prefer
                echo "<td>$value</td>";
              }
              ?>
            </tr>

          </tbody>
        </table>

        <!-- CONCLUSION -->
        <div class="mt-3">
          <p><strong>Conclusion :</strong></p>
          <ol>
            <li>
              Follow up place:
              At Health Post <input type="checkbox"> &nbsp;
              At Health Center <input type="checkbox" class="checked"> &nbsp;
              At Hospital <input type="checkbox"> &nbsp;
              Reason: ..................................................
            </li>
            <li>
              Place of birth:
              At Health Center <input type="checkbox"> &nbsp;
              At Hospital <input type="checkbox"> &nbsp;
              Reason: ..................................................
            </li>
            <li>
              PPFP Counselling: Yes / No. If yes write method selected by the client:
             No
            </li>
          </ol>
        </div>
      </div>
    </div>

    <style>
      .health-edu-table th,
      .health-edu-table td {
        vertical-align: middle;
        font-size: 12px;
      }
    </style>

  </div>
</body>

</html>