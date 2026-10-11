<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Maternity</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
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

    .health-edu-table th,
    .health-edu-table td {
        vertical-align: middle;
        font-size: 12px;
    }

    /* Remove bottom border for tbody td in first col Hours */
    .antenatal-table tbody td {
        border-bottom: none !important;
        position: relative;
        /* needed for notification positioning */
    }

    /* Add notification number in top-right corner */
    .antenatal-table tbody td::after {
        content: attr(data-badge);
        /* each cell can have a number */
        position: absolute;
        top: 12px;
        right: -16px;
        font-size: 16px;
        font-weight: bold;
        background: white;
        color: black;
        border-radius: 50%;
        width: 46px;
        height: 26px;
        text-align: center;
        line-height: 26px;
    }

    /* Remove badge if no number */
    .antenatal-table tbody td:not([data-badge])::after {
        content: none;
    }
    </style>

</head>

<body>
    <div class="container-fluid p-5">
        <?php
		include '../php/labour_care.php';

		$client_id = $_GET['client_id'] ?? null;
		$patient   = $client_id ? getPatientDetails($client_id) : [];
		?>

        <div class="card border-0">
            <div class="row">
                <div class="col-2 border border-dark ">
                    <span class="h4">
                        ID:
                        <u>
                            <?= !empty($patient['patient_id'])
								? htmlspecialchars($patient['patient_id'])
								: '_____' ?>
                        </u>
                    </span>
                </div>
                <div class="col-8">
                    <h4 class="text-center mb-3"> <b>WHO LABOUR CARE GUIDE - RWANDA ADAPTATION</b> </h4>
                </div>
            </div>
        </div>
        <div class="card border-0">
            <div class="row">
                <div class="col-5 border-0 ">
                    <span class="h5">
                        Name:
                        <u>
                            <?= !empty($patient['beneficiary'])
								? htmlspecialchars($patient['beneficiary'])
								: '____________________' ?>
                        </u>
                    </span>
                </div>
                <div class="col-3 border-0 ">
                    <span class="h5">Labour onset :
                        <?=
						// if value is 1 then show spontaneous else show induced else show line 

						getMaternityValue('labor_onset', $client_id) == 1 ? 'Spontaneous' : 'Induced'

						// getMaternityValue('labor_onset', $client_id) ?: '__________________' 
						?></span>
                </div>
                <div class="col-3 border-0 ">
                    <span class="h5">Active labour diagnosis [Date : <?= date('Y-m-d') ?>]</span>
                </div>
            </div>
            <div class="row mt-3">
                <?php
				// Fetch the raw datetime from DB
				$membraneDT = getcontractions('date_time_membrane', $client_id);

				// Format date and time separately
				$membraneDate = $membraneDT ? date('Y-m-d', strtotime($membraneDT)) : '';
				$membraneTime = $membraneDT ? date('H:i', strtotime($membraneDT)) : '';
				?>

                <div class="col-3 border-0">
                    <!-- display date_time_membrane -->
                    <span class="h5">
                        Ruptured membranes [Date:
                        <?= $membraneDate ?: '__________________' ?>
                        ]
                    </span>
                    <!-- <span class="h5">Ruptured membranes [Date: ______________</span> -->
                </div>


                <div class="col-2 border-0">
                    <span class="h5">
                        Time <?= $membraneTime ?: '___:___' ?> ] Risk factors
                    </span>
                </div>

                <div class="col-1">
                    <span class="h5">
                        Gravida <u><?= getMaternityValue('gestity', $client_id) ?></u>
                    </span>
                </div>

                <div class="col-1">
                    <span class="h5">
                        Para <u><?= getMaternityValue('parity', $client_id) ?></u>
                    </span>
                </div>

                <div class="col-2">
                    <span class="h5">
                        N<sup>o</sup> of live children
                        <!-- <u>live children </u> -->
                    </span>
                </div>

                <div class="col-1">
                    <span class="h5">
                        Abortions <u><?= getMaternityValue('number_abortions', $client_id) ?></u>
                    </span>
                </div>

                <div class="col-2">
                    <span class="h5">
                        Stillbirths <u><?= getMaternityValue('number_still_births', $client_id) ?></u>
                    </span>
                </div>
            </div>

        </div>


        <div class="card border-0">
            <div class="row">
                <div class="col-2"></div>
                <div class="col-7">
                    <table class="table table-bordered border border-dark antenatal-table">
                        <thead>
                            <tr>
                                <td>Time</td>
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
                        </thead>
                        <tbody>
                            <tr>
                                <td>Hours</td>
                                <td data-badge="1"></td>
                                <td data-badge="2"></td>
                                <td data-badge="3"></td>
                                <td data-badge="4"></td>
                                <td data-badge="5"></td>
                                <td data-badge="6"></td>
                                <td data-badge="7"></td>
                                <td data-badge="8"></td>
                                <td data-badge="9"></td>
                                <td data-badge="10"></td>
                                <td data-badge="11"></td>
                                <td data-badge="12"></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="col-3">
                    <table class="table table-bordered border border-dark antenatal-table">
                        <thead>
                            <tr>
                                <td class="text-center">:</td>
                                <td class="text-center">:</td>
                                <td class="text-center">:</td>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td data-badge="1" class="text-center"> | </td>
                                <td data-badge="2" class="text-center"> | </td>
                                <td data-badge="3" class="text-center"> | </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

            </div>
            <div class="row">
                <div class="col-2"></div>
                <div class="col-1 border border-dark h3">Alert</div>
                <div class="col-6 border-0 h3 text-center ">
                    <span class="display-6"><i class="bi bi-arrow-left"></i></span>
                    ACTIVE FIRST STAGE
                    <span class="display-6"><i class="bi bi-arrow-right"></i></span>
                </div>
                <div class="col-3 border-0 h3 text-center mr-3">
                    <span class="display-6"><i class="bi bi-arrow-left"></i></span>
                    SECOND STAGE
                    <span class="display-6"><i class="bi bi-arrow-right"></i></span>
                </div>
            </div>
            <div class="row">
                <div class="col-9">
                    <table class="table table-bordered border border-dark antenatal-table">
                        <tbody>
                        <tbody>
                            <tr>
                                <td rowspan="4" style="width: 56px;"><span class="rotate-text">Supportive Care</span>
                                </td>
                                <td style="width: 139px;">Companion</td>
                                <td style="width: 89px;">N</td>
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
                            <?php
							$client_id = $_GET['client_id'] ?? ''; // Example client ID
							$date = date('Y-m-d'); // Example date
							function supportive_care($name, $initial = '', $column, $client_id, $date)
							{


							?>
                            <tr>
                                <td><?= $name ?></td>
                                <td><?= $initial ?></td>
                                <td><?php echo getsupportivecare($column, $client_id, $date) ?></td>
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
                            <?php
							}
							supportive_care('Pain relief', 'N', 'weight', $client_id, $date);
							supportive_care('Oral fluid', 'N', 'gestity', $client_id, $date);
							supportive_care('Posture', 'SP', 'parity', $client_id, $date);
							?>
                        </tbody>
                    </table>
                </div>
                <div class="col-3">
                    <table class="table table-bordered border border-dark antenatal-table">
                        <tbody>
                            <?php function supportive_care_sec()
							{ ?>
                            <tr>
                                <td class="text-center"> : </td>
                                <td class="text-center"> : </td>
                                <td class="text-center"> : </td>
                            </tr>
                            <?php
							}
							supportive_care_sec();
							supportive_care_sec();
							supportive_care_sec();
							supportive_care_sec();
							?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="row">
                <div class="col-9">
                    <table class="table table-bordered border border-dark antenatal-table">
                        <tbody>

                            <!-- Baseline FHR -->
                            <tr>
                                <td rowspan="6" style="width:56px;">
                                    <span class="rotate-text">Baby</span>
                                </td>
                                <td style="width:139px;">Baseline FHR</td>
                                <td style="width:89px;">≤110, ≥160</td>
                                <td><?= getbaby('fhr', $client_id, $date) ?></td>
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
                            <?php
							function baby($name, $column, $client_id, $date, $initial = '')
							{
							?>
                            <tr>
                                <td><?= htmlspecialchars($name) ?></td>
                                <td><?= htmlspecialchars($initial) ?></td>
                                <td><?= getbaby($column, $client_id, $date) ?></td>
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
                            <?php
							}
							?>
                            <?php
							baby('FHR deceleration', 'sfh', $client_id, $date, 'L');
							baby('Amniotic fluid', 'prolonged_labour', $client_id, $date, 'M+++, B');
							baby('Fetal position', 'pregnancy_term', $client_id, $date, 'P, T');
							baby('Caput', 'molding', $client_id, $date, '+++');
							baby('Moulding', 'complications', $client_id, $date, '+++');
							?>

                        </tbody>
                    </table>
                </div>

                <div class="col-3">
                    <table class="table table-bordered border border-dark antenatal-table">
                        <tbody>
                            <?php function baby_sec()
							{ ?>
                            <tr>
                                <td class="text-center"> : </td>
                                <td class="text-center"> : </td>
                                <td class="text-center"> : </td>

                            </tr>
                            <?php
							}
							baby_sec();
							baby_sec();
							baby_sec();
							baby_sec();
							baby_sec();
							baby_sec();
							?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="row">
                <div class="col-9">
                    <table class="table table-bordered border border-dark antenatal-table">
                        <tbody>
                        <tbody>
                            <tr>
                                <td rowspan="8" style="width: 56px;"><span class="rotate-text">Women</span></td>
                                <!-- <td style="width: 139px;">Pulse</td> -->
                                <!-- <td style="width: 89px;">
                                    <60, ≥120 </td> -->
                                <td><?= women('pulse', 'heart_rate', $client_id, $date, '<60, ≥120'); ?></td>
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
                            <?php function women($name, $column, $client_id, $date, $initial = '')
							{ ?>
                            <tr>
                                <td><?= htmlspecialchars($name) ?></td>
                                <td><?= htmlspecialchars($initial) ?></td>
                                <td><?= getwoman($column, $client_id, $date) ?></td>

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
                            <?php
							}

							women('Respirations', 'respirations', $client_id, $date, '<12, ≥20');
							women('Oral fluid', 'oral_fluid', $client_id, $date, ' N');
							women('Systolic BP', 'bp_systolic', $client_id, $date, '<80, ≥140');
							women('Diastolic BP', 'bp_diastolic', $client_id, $date, '≥90');
							women('Temperature ºC', 'temperature', $client_id, $date, '<35.0,≥ 37.5');
							women('Urine', 'P++, A++', $client_id, $date);
							women('Urine volume', '', $client_id, $date, '<30 mL/hr');
							?>
                        </tbody>
                    </table>
                </div>
                <div class="col-3">
                    <table class="table table-bordered border border-dark antenatal-table">
                        <tbody>
                            <?php function women_sec()
							{ ?>
                            <tr>
                                <td class="text-center"> : </td>
                                <td class="text-center"> : </td>
                                <td class="text-center"> : </td>
                            </tr>
                            <?php
							}
							women_sec();
							women_sec();
							women_sec();
							women_sec();
							women_sec();
							women_sec();
							women_sec();
							women_sec();
							?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="row">
                <div class="col-9">
                    <table class="table table-bordered border border-dark antenatal-table">
                        <tbody>
                        <tbody>
                            <tr>
                                <td rowspan="4" style="width: 56px;"><span class="rotate-text">LABOUR PROGRESS </span>
                                </td>
                                <td style="width: 139px;">Contractions per 10 min</td>
                                <td style="width: 89px;">≤2, >5</td>
                                <td><?= getcontractions('duration_min', $client_id, $date) ?></td>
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
                            <?php function getcontraction($name, $column, $client_id, $date, $initial = '')
							{
							?>
                            <tr>
                                <td><?= htmlspecialchars($name) ?></td>
                                <td><?= htmlspecialchars($initial) ?></td>
                                <td><?= getwoman($column, $client_id, $date) ?></td>
                                <!-- <td></td> -->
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
                            <?php
							}
							getcontraction('Duration of contractions ', 'duration_sec', $client_id, $date, '<20, >60');
							?>
                        </tbody>
                    </table>
                </div>
                <div class="col-3">
                    <table class="table table-bordered border border-dark antenatal-table">
                        <tbody>
                            <?php function labour_one_sec()
							{ ?>
                            <tr>
                                <td class="text-center"> : </td>
                                <td class="text-center"> : </td>
                                <td class="text-center"> : </td>
                            </tr>
                            <?php
							}
							labour_one_sec();
							labour_one_sec();
							?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="row">
                <div class="col-9">
                    <table class="table table-bordered border border-dark antenatal-table">
                        <tbody>
                        <tbody>
                            <tr>
                                <td rowspan="6" style="width: 56px;"><span class="rotate-text">LABOUR PROGRESS</span>
                                </td>
                                <td rowspan="6" style="width: 139px;"> <br> Cervix <br> [Plot X]</td>
                                <td style="width: 89px;">10</td>
                                <td style="width: 79px; background-color:#ccc;"></td>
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
                            <?php function labour_two($name, $initial = '')
							{ ?>
                            <tr>
                                <td><?= $name ?></td>
                                <td><?= $initial ?></td>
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
                            <?php
							}
							labour_two('9', '≥ 2h');
							labour_two('8', '≥ 2.5h');
							labour_two('7', '≥ 3h');
							labour_two('6', '≥ 5h');
							labour_two('5', '≥ 6h');
							?>
                        </tbody>
                    </table>
                </div>
                <div class="col-3">
                    <table class="table table-bordered border border-dark antenatal-table">
                        <tbody>
                            <?php function labour_two_sec()
							{ ?>
                            <tr>
                                <td class="text-center"> : </td>
                                <td class="text-center"> : </td>
                                <td class="text-center"> : </td>
                            </tr>
                            <?php
							}
							labour_two_sec();

							?>
                        </tbody>
                    </table>
                    <p>In active first stage, plot ‘X’ to record cervical dilatation. Alert
                        triggered when lag time for
                        current cervical dilatation is
                        exceeded with no progress. In
                        second stage, insert ‘P’ to indicate
                        when pushing begins.</p>
                </div>
            </div>
            <div class="row">
                <div class="col-9">
                    <table class="table table-bordered border border-dark antenatal-table">
                        <tbody>
                        <tbody>
                            <tr>
                                <td rowspan="6" style="width: 56px;"><span class="rotate-text">LABOUR PROGRESS</span>
                                </td>
                                <td rowspan="6" style="width: 139px;"> Descent <br> [Plot O]</td>
                                <td style="width: 89px;">5</td>
                                <td style="background-color: #ccc;"></td>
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
                            <?php function labour_third($name, $initial = '')
							{ ?>
                            <tr>
                                <td><?= $name ?></td>
                                <td style="background-color: #ccc;"><?= $initial ?></td>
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
                            <?php
							}
							labour_third('5', '');
							labour_third('4', '');
							labour_third('2', '');
							labour_third('1', '');
							labour_third('0', '');
							?>
                        </tbody>
                    </table>
                </div>
                <div class="col-3">
                    <table class="table table-bordered border border-dark antenatal-table">
                        <tbody>
                            <?php function labour_three_sec()
							{ ?>
                            <tr>
                                <td class="text-center"> : </td>
                                <td class="text-center"> : </td>
                                <td class="text-center"> : </td>
                                <td class="text-center"> : </td>
                            </tr>
                            <?php
							}
							labour_three_sec();
							labour_three_sec();
							labour_three_sec();
							labour_three_sec();
							labour_three_sec();
							labour_three_sec();
							?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="row">
                <div class="col-9">
                    <table class="table table-bordered border border-dark antenatal-table">
                        <tbody>
                        <tbody>
                            <tr>
                                <td rowspan="4" style="width: 56px;"><span class="rotate-text">MEDICATION</span></td>
                                <td style="width: 139px;">Oxytocin (U/L, drops/min)</td>
                                <td style="width: 89px;"></td>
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
                            <?php function medicament($name, $initial = '')
							{ ?>
                            <tr>
                                <td><?= $name ?></td>
                                <td><?= $initial ?></td>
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
                            <?php
							}
							medicament('Medicine', '');
							medicament('IV fluids', '');

							?>
                        </tbody>
                    </table>
                </div>
                <div class="col-3">
                    <table class="table table-bordered border border-dark antenatal-table">
                        <tbody>
                            <?php function medicament_sec()
							{ ?>
                            <tr>
                                <td class="text-center"> : </td>
                                <td class="text-center"> : </td>
                                <td class="text-center"> : </td>
                            </tr>
                            <?php
							}
							supportive_care_sec();
							supportive_care_sec();
							supportive_care_sec();

							?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="row">
                <div class="col-9">
                    <table class="table table-bordered border border-dark antenatal-table">
                        <tbody>
                        <tbody>
                            <tr>
                                <td rowspan="4" style="width: 56px;"><span class="rotate-text"> SHARED
                                        DECISION-MAKING</span></td>
                                <td style="width: 89px;"></td>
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
                            <?php function render_shared_decision_row($name, $column, $response, $client_id)
							{
							?>
                            <tr>
                                <td><?= htmlspecialchars($name) ?></td>
                                <td><?= get_shared_decision_value($column, $response, $client_id) ?></td>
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
                            <?php
							}

							render_shared_decision_row('ASSESSMENT', 'assessment', 'Yes', $client_id);
							render_shared_decision_row('PLAN', 'plan', 'Yes', $client_id);
							render_shared_decision_row('INITIALS', 'shared_initials', 'Yes', $client_id);


							?>
                        </tbody>
                    </table>
                </div>
                <div class="col-3">
                    <table class="table table-bordered border border-dark antenatal-table">
                        <tbody>
                            <?php function shared_decision_sec()
							{ ?>
                            <tr>
                                <td class="text-center"> : </td>
                                <td class="text-center"> : </td>
                                <td class="text-center"> : </td>
                            </tr>
                            <?php
							}
							supportive_care_sec();
							supportive_care_sec();
							supportive_care_sec();
							?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    <div class="d-flex">
                        <div class="p-3" style="width: 65%; border:3px solid #000;">
                            <div class="row ml-3">
                                <div class="col-4 border-0 h5" style="border:3px solid #000;">Labour Summary</div>
                                <div class="col-3 border-0" style="border:3px solid #000;"> Date: __/___ /__ Time: <br>
                                </div>
                                <div class="col-4 border-0" style="border:3px solid #000;"></div>
                            </div>
                            <div class="row ml-3">
                                <div class="col-4 border-0 h6" style="border:3px solid #000;">Mode of childbirth:</div>
                                <div class="col-3 border-0 " style="border:3px solid #000;">Spontaneous vaginal birth
                                </div>
                                <div class="col-2  border-0 " style="border:3px solid #000;">☐Cesarean birth</div>
                                <div class="col-3 border-0 " style="border:3px solid #000;">☐Vacuum-assisted birth</div>
                            </div>
                            <div class="row ml-3">
                                <div class="col-4 border-0 h6" style="border:3px solid #000;">Conducted by</div>
                                <div class="col-3 border-0" style="border:3px solid #000;">
                                    <?php
									$providerValue = getMaternityValue('qualification_provider', $client_id);

									// Map numbers to roles
									$roles = [
										1 => 'Doctor',
										2 => 'Nurse',
										3 => 'Midwife',
										4 => 'Other'
									];

									// Display the corresponding role or a default
									echo isset($roles[$providerValue]) ? $roles[$providerValue] : '									_________________________________________
';
									?>
                                </div>
                                <div class="col-4 border-0" style="border:3px solid #000;">Obstetrician / Midwife /
                                    Nurse / Other</div>
                            </div>

                            <div class="row ml-3">
                                <div class="col-4 border-0 h6" style="border:3px solid #000;">Uterotonics for AMTSL:
                                </div>
                                <div class="col-3 border-0" style="border:3px solid #000;">oxytocin / misoprostol /
                                    carbetocin</div>
                                <div class="col-2 border-0" style="border:3px solid #000;">Dose: _______</div>
                                <div class="col-3 border-0" style="border:3px solid #000;">Time of administration:
                                    ___:___ </div>
                            </div>
                            <div class="row ml-3">

                                <div class="col-4 border-0" style="border:3px solid #000;">
                                    Placenta delivery: <?php getdates('placenta_delivery_time', $client_id, $date); ?>
                                </div>

                                <div class="col-2 border-0" style="border:3px solid #000;">
                                    Time: <?php
											// getdates() currently outputs the full datetime, so extract time manually
											$column = 'placenta_delivery_time';
											if (function_exists('getdates')) {
												require_once __DIR__ . '/../../link2.php'; // or wherever your Database class is
												$database = new Database();
												$link = $database->connect();
												$query = "SELECT $column FROM maternity WHERE patient_id = ? LIMIT 1";
												$stmt = $link->prepare($query);
												$stmt->execute([$client_id]);
												$row = $stmt->fetch(PDO::FETCH_ASSOC);
												if ($row && !empty($row[$column])) {
													$datetime = new DateTime($row[$column]);
													echo $datetime->format('H:i');
												} else {
													echo '___:___';
												}
											}
											?>
                                </div>

                                <div class="col-12 border-0" style="border:3px solid #000;">
                                    <div class="row">
                                        <div class="col-4 border-0" style="border:3px solid #000;">
                                            Spontaneous
                                            <?php echo getlaborsummary('placenta_delivery', 1, $client_id, $date); ?>
                                        </div>
                                        <div class="col-4 border-0" style="border:3px solid #000;">
                                            Manual removal
                                            <?php echo getlaborsummary('placenta_delivery', 3, $client_id, $date); ?>
                                        </div>
                                        <div class="col-4 border-0" style="border:3px solid #000;">
                                            Assisted
                                            <?php echo getlaborsummary('placenta_delivery', 2, $client_id, $date); ?>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-3 border-0" style="border:3px solid #000;">Complete ☐ Incomplete ☐</div>
                            </div>
                            <div class="row ml-3">
                                <div class="col-4 border-0" style="border:3px solid #000;">Fundus of uterus firmly
                                    contracted:</div>
                                <div class="col-3 border-0" style="border:3px solid #000;"> Yes ☐ </div>
                                <div class="col-4 border-0" style="border:3px solid #000;">No ☐ </div>
                            </div>
                            <div class="row ml-3">
                                <div class="col-4 border-0" style="border:3px solid #000;">Blood loss:</div>
                                <div class="col-3 border-0" style="border:3px solid #000;"> _______________</div>
                                <div class="col-4 border-0" style="border:3px solid #000;">mL </div>
                            </div>
                            <div class="row ml-3">
                                <div class="col-4 border-0" style="border:3px solid #000;">Perineum:</div>
                                <div class="col-3 border-0" style="border:3px solid #000;"> Intact ☐ 1st degree ☐ 2nd
                                    degree</div>
                                <div class="col-4 border-0" style="border:3px solid #000;">☐ 3rd degree ☐ 4th degree ☐
                                    Episiotomy ☐</div>
                            </div>
                            <div class="row ml-3">
                                <div class="col-4 border-0" style="border:3px solid #000;">Repaired by:
                                    _____________________</div>
                            </div>
                            <div class="row ml-3">
                                <div class="col-4 border-0" style="border:3px solid #000;">Complications:</div>
                                <div class="col-3 border-0" style="border:3px solid #000;">Tight cord ☐ Nuchal cord
                                </div>
                                <div class="col-4 border-0" style="border:3px solid #000;"> ☐ Shoulder dystocia ☐ Other
                                    ☐</div>
                                <div class="col-4 border-0" style="border:3px solid #000;">
                                    _____________________________________________________________________</div>
                                <div class="col-4 border-0" style="border:3px solid #000;">
                                    _____________________________________________________________________</div>

                            </div>
                            <div class="row ml-3">
                                <div class="col-4 border-0" style="border:3px solid #000;">PPH diagnosis:</div>

                                <?php
								$datetime = getMaternityValue('time_diagnosis', $client_id);
								$date = $datetime ? date('d/m/Y', strtotime($datetime)) : '__/__/____';
								$time = $datetime ? date('H:i', strtotime($datetime)) : '__:__';
								?>

                                <div class="col-3 border-0" style="border:3px solid #000;">Date: <?php echo $date; ?>
                                </div>
                                <div class="col-4 border-0" style="border:3px solid #000;">Time: <?php echo $time; ?>
                                </div>
                            </div>

                            <div class="row ml-3">
                                <div class="col-4 border-0" style="border:3px solid #000;">Diagnosis based on: Clinical
                                    judgement</div>
                                <div class="col-3 border-0" style="border:3px solid #000;">☐ 300 mL blood loss + warning
                                    signs </div>
                                <div class="col-4 border-0" style="border:3px solid #000;"> ☐ 500 mL blood loss ☐</div>
                            </div>
                        </div>
                        <div class="p-3" style="width: 35%; border:3px solid #000;">
                            <div class="row ml-3">
                                <div class="col-4 border-0 h6" style="border:3px solid #000;">NEWBORN </div>
                                <div class="col-3 border-0" style="border:3px solid #000;">LMP</div>
                                <div class="col-4 border-0" style="border:3px solid #000;">GA:</div>
                            </div>
                            <div class="row ml-3">
                                <div class="col-4 border-0" style="border:3px solid #000;">Born alive
                                    <?php getnewborn_option('state_newborn', 1, $client_id, $date); ?> </div>
                                <div class="col-3 border-0" style="border:3px solid #000;">Stillbirth
                                    <?php getnewborn_option('state_newborn', 2, $client_id, $date); ?> </div>
                                <div class="col-4 border-0" style="border:3px solid #000;"> Died before 24 hrs
                                    <?php getnewborn_option('state_newborn', 3, $client_id, $date); ?></div>
                            </div>
                            <div class="row ml-3">
                                <div class="col-5 border-0" style="border:3px solid #000;">Time the umbilical cord was
                                    cut:</div>


                            </div>
                            <div class="row ml-3">
                                <div class="col-4 border-0" style="border:3px solid #000;">APGAR: 1 min
                                    <?php getinput('apgar_1', $client_id, $date) ?></div>
                                <div class="col-3 border-0" style="border:3px solid #000;"> 5 min
                                    <?php getinput('apgar_5', $client_id, $date) ?></div>
                                <div class="col-4 border-0" style="border:3px solid #000;">10 min
                                    <?php getinput('apgar_10', $client_id, $date) ?> </div>
                            </div>
                            <div class="row ml-3 mt-2">

                                <!-- Resuscitation action taken -->
                                <div class="col-6 border-0">
                                    <span class="h6">
                                        Resuscitation action taken:
                                        YES <?php getnewborn_option('resuscitation_action', 1, $client_id, $date); ?>
                                        &nbsp;&nbsp;
                                        NO <?php getnewborn_option('resuscitation_action', 2, $client_id, $date); ?>
                                    </span>
                                </div>

                                <!-- Cry after 5 minutes -->
                                <div class="col-6 border-0">
                                    <span class="h6">
                                        Cry after 5 min:
                                        YES <?php getnewborn_option('resuscitation_cry_5', 1, $client_id, $date); ?>
                                        &nbsp;&nbsp;
                                        NO <?php getnewborn_option('resuscitation_cry_5', 2, $client_id, $date); ?>
                                    </span>
                                </div>

                            </div>

                            <div class="row ml-3 ">
                                <div class="col-4 border-0" style="border:3px solid #000;">Gender</div>
                                <div class="col-3 border-0" style="border:3px solid #000;">Male
                                    <?php getnewborn_option('sex', 1, $client_id, $date); ?> Female
                                    <?php getnewborn_option('sex', 2, $client_id, $date); ?></div>
                                <div class="col-4 border-0" style="border:3px solid #000;">Weight:
                                    <?php getinput('weight', $client_id, $date) ?></div>
                            </div>
                            <div class="row ml-3">
                                <div class="col-6 border-0" style="border:3px solid #000;">Skin to skin initiated
                                    immediately for at least 1 hr</div>
                                <div class="col-2 border-0" style="border:3px solid #000;">Yes
                                    <?php getnewborn_option('skin_after_birth', 1, $client_id, $date); ?></div>
                                <div class="col-2 border-0" style="border:3px solid #000;">No
                                    <?php getnewborn_option('skin_after_birth', 2, $client_id, $date); ?></div>
                            </div>
                            <div class="row ml-3">
                                <div class="col-4 border-0" style="border:3px solid #000;">Breastfeeding initiated
                                    within the first hour:</div>
                                <div class="col-3 border-0" style="border:3px solid #000;">Yes
                                    <?php getnewborn_option('breast_fed_1hour', 1, $client_id, $date); ?></div>
                                <div class="col-4 border-0" style="border:3px solid #000;">No
                                    <?php getnewborn_option('breast_fed_1hour', 2, $client_id, $date); ?></div>
                            </div>
                            <div class="row ml-3">
                                <div class="col-4 border-0" style="border:3px solid #000;">Congenital malformation(s):
                                </div>
                                <div class="col-3 border-0" style="border:3px solid #000;"> Yes
                                    <?php getnewborn_option('congenital_malformation', 1, $client_id, $date); ?>
                                </div>
                                <div class="col-4 border-0" style="border:3px solid #000;">
                                    No<?php getnewborn_option('congenital_malformation', 2, $client_id, $date); ?>
                                </div>
                            </div>
                            <div class="row ml-3 mt-2">

                                <!-- Vaccines -->
                                <div class="col-4 border border-dark">
                                    <span class="h6">BCG: __ / __ &nbsp;&nbsp; Polio: __ / __</span>
                                </div>

                                <div class="col-4 border border-dark">
                                    <span class="h6">Hep B: __ / __ &nbsp;&nbsp; Eye care: __ / __</span>
                                </div>

                                <!-- Vitamin K -->
                                <div class="col-4 border border-dark">
                                    <span class="h6">Vitamin K:</span>
                                    &nbsp;&nbsp;
                                    Yes <?php getnewborn_option('vit_k_delivery', 1, $client_id, $date); ?>
                                    &nbsp;&nbsp;
                                    No <?php getnewborn_option('vit_k_delivery', 2, $client_id, $date); ?>
                                </div>

                            </div>

                            <div class="row ml-3">
                                <div class="col-4 border-0" style="border:3px solid #000;">Treatments:</div>
                                <div class="col-4 border-0" style="border:3px solid #000;">____________________________
                                </div>
                                <div class="col-4 border-0" style="border:3px solid #000;">____________________________
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex">
                        <div style="width: 65%; border:3px solid #000;">
                            <div class="p-3" style="width: 100%; border:1px solid #000;">
                                <div class="row ml-3">
                                    <div class="col-4 border-0 h6" style="border:3px solid #000;">PPH diagnosis: </div>
                                    <div class="col-3 border-0" style="border:3px solid #000;">Date: __/__ </div>
                                    <div class="col-4 border-0" style="border:3px solid #000;">Time: __/__ </div>
                                </div>
                                <div class="row ml-3">
                                    <div class="row ml-3">
                                        <div class="col-12 border-0 mt-2" style="border:3px solid #000;">
                                            <table class="table table-bordered border border-dark antenatal-table">
                                                <thead>
                                                    <tr>
                                                        <td class="text-center"> Bleeding and its causes </td>
                                                        <td class="text-center"> Uterine atony ☐ </td>
                                                        <td class="text-center"> Retained Placenta ☐ </td>
                                                        <td class="text-center"> Tear ☐ </td>
                                                        <td class="text-center"> Blood clotting disorder ☐ </td>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <tr>
                                                        <td>
                                                            <b>Interventions for all cases:</b><br>
                                                            Uterine massage ☐<br>
                                                            IV access ☐<br>
                                                            10 IU oxytocin/500 mL ☐<br>
                                                            20 IU oxytocin/1L ☐<br>
                                                            TXA 1g IV (1st dose IF < 3h since childbirth) ☐ </td>
                                                        <td>
                                                            1. Massage ☐<br>
                                                            2. Uterotonics ☐<br>
                                                            3. IV fluids ☐<br>
                                                            4. Bimanual compression ☐<br>
                                                            5. Aortic compression ☐<br>
                                                            6. UBT ☐<br>
                                                            7. Others ☐<br>
                                                            8. Surgery ☐
                                                        </td>
                                                        <td>
                                                            1. Manual removal ☐<br>
                                                            2. Surgical removal ☐
                                                        </td>
                                                        <td style="text-align:start;">1. Repair ☐</td>
                                                        <td>Blood transfusion ☐</td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                    <div class="p-3" style="width: 100%; border:1px solid #000;">
                                        <div class="row ml-3">
                                            <h5>POST-PARTUM FOLLOW-UP FOR WOMAN</h5>
                                        </div>
                                        <div class="row ml-3">
                                            <div class="col-12 border-0 mt-2" style="border:3px solid #000;">
                                                <table class="table table-bordered border border-dark antenatal-table">
                                                    <thead>
                                                        <tr>
                                                            <td class="text-center">Date & Time</td>
                                                            <td class="text-center">Pulse</td>
                                                            <td class="text-center">T°</td>
                                                            <td class="text-center">BP</td>
                                                            <td class="text-center">Vaginal bleeding</td>
                                                            <td class="text-center">Uterine height & tone</td>
                                                            <td class="text-center">Observation & Treatment</td>
                                                            <td class="text-center">Provider Name & Signature</td>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php function post_partum_followup()
														{ ?>
                                                        <tr>
                                                            <td style="height: 24px;"></td>
                                                            <td></td>
                                                            <td></td>
                                                            <td></td>
                                                            <td></td>
                                                            <td></td>
                                                            <td></td>
                                                            <td></td>
                                                        </tr>
                                                        <?php
														}
														post_partum_followup();
														post_partum_followup();
														post_partum_followup();
														post_partum_followup();
														post_partum_followup();
														post_partum_followup();
														post_partum_followup();
														post_partum_followup();
														post_partum_followup();
														post_partum_followup();
														post_partum_followup();
														post_partum_followup();

														?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                        <div class="row ml-3">
                                            <div class="col-4 border-0 h6" style="border:3px solid #000;">Counselled on:
                                            </div>
                                            <div class="col-4 border-0" style="border:3px solid #000;">☐ Return to
                                                fertility, birth spacing and PPFP</div>
                                            <div class="col-4 border-0" style="border:3px solid #000;">☐ Follow-up
                                                visits</div>
                                        </div>
                                        <div class="row ml-3">
                                            <div class="col-4 border-0" style="border:3px solid #000;">☐ Postpartum care
                                                and hygiene</div>
                                            <div class="col-4 border-0" style="border:3px solid #000;">☐ Resumption of
                                                sexual activity, safer sex</div>
                                            <div class="col-4 border-0" style="border:3px solid #000;">☐
                                                __________________</div>
                                        </div>
                                        <div class="row ml-3">
                                            <div class="col-4 border-0" style="border:3px solid #000;">☐ Nutrition</div>
                                            <div class="col-4 border-0" style="border:3px solid #000;">☐ Lochia and
                                                involution</div>
                                            <div class="col-4 border-0" style="border:3px solid #000;">☐
                                                __________________</div>
                                        </div>
                                        <div class="row ml-3">
                                            <div class="col-4 border-0" style="border:3px solid #000;">☐ Rest, help with
                                                care in the home</div>
                                            <div class="col-4 border-0" style="border:3px solid #000;">☐ Danger signs,
                                                emergency preparedness</div>
                                            <div class="col-4 border-0" style="border:3px solid #000;">☐
                                                __________________</div>
                                        </div>
                                        <div class="row ml-3">
                                            <div class="col-4 border-0 h6" style="border:3px solid #000;">First PNC
                                                within 24 hrs: </div>
                                            <div class="col-4 border-0" style="border:3px solid #000;">Visit time
                                                (woman):__________________</div>
                                            <div class="col-4 border-0" style="border:3px solid #000;">☐
                                                __________________</div>
                                        </div>
                                    </div>
                                    <div class="p-3" style="width: 100%; border:1px solid #000;">
                                        <div class="row ml-3">
                                            <div class="col-12 border-0 mt-2" style="border:3px solid #000;">
                                                <h5>POST-NATAL FOLLOW-UP FOR NEWBORN</h5>
                                                <table class="table table-bordered border border-dark antenatal-table">
                                                    <thead>
                                                        <tr>
                                                            <td class="text-center">Date & Time</td>
                                                            <td class="text-center">HR</td>
                                                            <td class="text-center">T°</td>
                                                            <td class="text-center">Respiration </td>
                                                            <td class="text-center">Umbilicus</td>
                                                            <td class="text-center">Breastfeeding</td>
                                                            <td class="text-center">Observation &Treatment</td>
                                                            <td class="text-center">Provider Name & Signature</td>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php function post_natal()
														{ ?>
                                                        <tr>
                                                            <td style="height: 25px;"></td>
                                                            <td></td>
                                                            <td></td>
                                                            <td></td>
                                                            <td></td>
                                                            <td></td>
                                                            <td></td>
                                                            <td></td>
                                                        </tr>
                                                        <?php
														}
														post_natal();
														post_natal();
														post_natal();
														post_natal();
														post_natal();
														post_natal();
														post_natal();
														post_natal();
														post_natal();
														post_natal();
														post_natal();

														?>
                                                    </tbody>
                                                </table>
                                            </div>
                                            <div class="row ml-3">
                                                <div class="col-12 border-0 h6" style="border:3px solid #000;">
                                                    Counselled on:</div>
                                                <div class="col-4 border-0" style="border:3px solid #000;">☐ Exclusive,
                                                    responsive breastfeeding</div>
                                                <div class="col-4 border-0" style="border:3px solid #000;">☐ Prevention
                                                    of hypo- and hyperthermia</div>
                                                <div class="col-4 border-0" style="border:3px solid #000;">☐ Danger
                                                    signs, emergency
                                                    preparedness</div>
                                            </div>
                                            <div class="row ml-3">
                                                <div class="col-4 border-0" style="border:3px solid #000;">☐ Hand
                                                    washing, general hygiene </div>
                                                <div class="col-4 border-0" style="border:3px solid #000;">☐ Supine
                                                    sleeping </div>
                                                <div class="col-4 border-0" style="border:3px solid #000;">☐ Follow-up
                                                    visits</div>
                                            </div>
                                            <div class="row ml-3">
                                                <div class="col-4 border-0" style="border:3px solid #000;">☐ Cord care
                                                </div>
                                                <div class="col-4 border-0" style="border:3px solid #000;">☐ Whole body
                                                    massage</div>
                                                <div class="col-4 border-0" style="border:3px solid #000;">☐
                                                    __________________</div>
                                            </div>
                                            <div class="row ml-3">
                                                <div class="col-4 border-0" style="border:3px solid #000;">☐ Rest, help
                                                    with care in the home</div>
                                                <div class="col-4 border-0" style="border:3px solid #000;">☐ Danger
                                                    signs, emergency preparedness</div>
                                                <div class="col-4 border-0" style="border:3px solid #000;">☐
                                                    __________________</div>
                                            </div>
                                            <div class="row ml-3">
                                                <div class="col-4 border-0 h6" style="border:3px solid #000;">First PNC
                                                    within 24 hrs: </div>
                                                <div class="col-4 border-0" style="border:3px solid #000;">Visit time
                                                    (baby):__________________</div>
                                                <div class="col-4 border-0" style="border:3px solid #000;">☐
                                                    __________________</div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="p-3" style="width: 35%; border:3px solid #000;">
                                        <div class="row ml-3">
                                            <div class="col-4 border-0 h6" style="border:3px solid #000; ">Discharge:
                                            </div>
                                            <div class="col-6 border-0" style="border:3px solid #000;">Date:
                                                <?php getdates('discharge_date', $client_id, $date) ?> Time:
                                                ___/___/_____
                                            </div>
                                        </div>
                                        <div class="row ml-3">
                                            <div class="col-12 border-0 h6" style="border:3px solid #000;">Woman</div>
                                            <div class="col-12 border-0" style="border:3px solid #000;">HIV status:
                                                negative / positive On
                                                <?php getdates('arv_initiation_date', $client_id, $date) ?></div>
                                            <div class="col-12 border-0" style="border:3px solid #000;">Syphilis status:
                                                negative / positive on
                                                <?php getdates('arv_initiation_date', $client_id, $date) ?></div>
                                            <div class="col-12 border-0" style="border:3px solid #000;">
                                                Haemoglobin_____g/dL on___/___/_____</div>
                                            <div class="col-12 border border-dark">
                                                Presence of danger signs?
                                                <?php getDangerSigns('late_postpartum_mother', $client_id); ?>
                                            </div>

                                            <div class="col-12 border-0" style="border:3px solid #000;">Under treatment
                                                for a complication? Yes ☐ No ☐ If yes, has her condition stabilized? Yes
                                                ☐ No ☐ </div>
                                            <div class="col-12 border-0" style="border:3px solid #000;">T°____; Pulse
                                                _____bpm; Respirations_____bpm;BP _____/_____mmHg </div>
                                            <div class="col-12 border-0" style="border:3px solid #000;">Conjunctival /
                                                palmar pallor: Yes ☐ No ☐ </div>
                                            <div class="col-12 border-0" style="border:3px solid #000;">
                                                Breasts:__________________________________________</div>
                                            <div class="col-12 border-0" style="border:3px solid #000;">Uterine
                                                height:__________________________________________</div>
                                            <div class="col-12 border-0" style="border:3px solid #000;">Uterine tone:
                                                __________________________________________</div>
                                            <div class="col-12 border-0" style="border:3px solid #000;">Uterine
                                                tenderness? Yes ☐ No ☐</div>
                                            <div class="col-12 border-0" style="border:3px solid #000;">Voiding without
                                                difficulty? Yes ☐ No ☐ Urinary incontinence? Yes ☐ No ☐ </div>
                                            <div class="col-12 border-0" style="border:3px solid #000;">Bowel function
                                                normal? Yes ☐ No ☐ Fecal incontinence? Yes ☐ No ☐ </div>
                                            <div class="col-12 border-0" style="border:3px solid #000;">
                                                Perineum:_______________________________________ </div>
                                            <div class="col-12 border-0" style="border:3px solid #000;">Lochia:
                                                Colour__________; Odour __________; Amount __________</div>
                                            <div class="col-12 border-0" style="border:3px solid #000;">Caesarean
                                                incision/genital tears:______________________________</div>
                                            <div class="col-12 border-0 h6" style="border:3px solid #000;">Screening:
                                            </div>
                                            <div class="col-12 border-0" style="border:3px solid #000;">☐ Screened
                                                negative / positive for postpartum depression and anxiety</div>
                                            <div class="col-12 border-0" style="border:3px solid #000;">☐ Woman bonding
                                                well with her baby? Yes ☐ No ☐</div>

                                            <div class="col-12 border-0" style="border:3px solid #000;">☐ Screened
                                                negative / positive for substance use</div>
                                            <div class="col-12 border-0" style="border:3px solid #000;">☐ Woman able and
                                                confident to care for herself? Yes ☐ No ☐</div>
                                            <div class="col-12 border-0" style="border:3px solid #000;">☐ Woman has a
                                                social network able to assist her in the home? Yes ☐ No ☐</div>
                                            <div class="col-12 border-0" style="border:3px solid #000;">☐ HIV catch-up
                                                negative / positive ☐ RPR catch-up negative/ positive</div>
                                            <div class="col-12 border-0 h6" style="border:3px solid #000;">
                                                Prevention/Treatment/Referral:</div>
                                            <div class="col-12 border-0" style="border:3px solid #000;">
                                                <!-- ☐ FP method -->
                                                <!-- received: Yes ☐ No ☐ -->
                                                <div class="row">
                                                    <div class="col-6 d-flex align-items-center">
                                                        <div>NO</div>
                                                        <div style="margin-left:5px;">
                                                            <?php echo getlaborsummary('family_planning_method', 2, $client_id, $date); ?>
                                                        </div>
                                                    </div>
                                                    <div class="col-6 d-flex align-items-center">
                                                        <div>YES</div>
                                                        <div style="margin-left:5px;">
                                                            <?php echo getlaborsummary('family_planning_method', 1, $client_id, $date); ?>
                                                        </div>
                                                    </div>
                                                </div>
                                                <!-- if yes show method -->
                                                <?php
												// Check if YES is recorded
												$fp_yes = getlaborsummary('family_planning_method', 1, $client_id, $date);
												if ($fp_yes):
													// Map the numeric value to method name
													$methods = [
														1 => 'Pills',
														2 => 'Implants',
														3 => 'Cycle beads',
														4 => 'Injectables',
														5 => 'IUD',
														6 => 'Natural Method',
														7 => 'Condom',
														8 => 'CCV',
														9 => 'LAM',
														10 => 'Others'
													];

													$selected_method_number = $labor['which_method'] ?? null;
													$selected_method = $selected_method_number && isset($methods[$selected_method_number])
														? $methods[$selected_method_number]
														: 'Not recorded';
												?>
                                                <div class="mt-2">
                                                    Method: <?php echo htmlspecialchars($selected_method); ?>
                                                </div>
                                                <?php endif; ?>


                                                Method: ________________________
                                            </div>
                                            <div class="col-12 border-0" style="border:3px solid #000;"> ☐ Iron/Folate
                                                __ tablets __x/day</div>
                                            <div class="col-11 border-0" style="border:3px solid #000;">Advice on:
                                                ☐Local cooling for perineal pain relief ☐Oral analgesia for </div>
                                            <div class="col-11 border-0" style="border:3px solid #000;">perineal pain
                                                relief ☐Pharmacological relief of pain due to uterine </div>
                                            <div class="col-11 border-0" style="border:3px solid #000;">
                                                cramping/involution ☐Non-pharmacological interventions to treat </div>
                                            <div class="col-11 border-0" style="border:3px solid #000;">postpartum
                                                breast engorgement ☐Non-pharmacological interventions to </div>
                                            <div class="col-11 border-0" style="border:3px solid #000;">prevent
                                                postpartum mastitis ☐Prevention of postpartum constipation </div>
                                            <div class="col-11 border-0" style="border:3px solid #000;"> ☐
                                                ___________________________________________________________</div>
                                            <div class="col-11 border-0" style="border:3px solid #000;"> ☐
                                                ___________________________________________________________</div>
                                            <div class="col-11 border-0" style="border:3px solid #000;"> ☐
                                                ___________________________________________________________</div>
                                            <div class="col-12 border-0 h6" style="border:3px solid #000;">Baby</div>
                                            <div class="col-12 border-0" style="border:3px solid #000;">Presence of
                                                danger signs? Yes ☐ No ☐ If yes, list:
                                                ______________________________________________
                                            </div>
                                            <div class="col-12 border-0" style="border:3px solid #000;">
                                                Under treatment for a complication? Yes ☐ No ☐ If yes, has the condition
                                                stabilized? Yes ☐ No ☐
                                            </div>
                                            <div class="col-12 border-0" style="border:3px solid #000;">
                                                medications? Yes No ☐ If yes, can medications be continued at home? Yes
                                                ☐ No ☐
                                            </div>
                                            <div class="col-12 border-0" style="border:3px solid #000;">T°____; HR
                                                _____bpm; Respirations _____bpm; Weight: _________kg</div>

                                            <div class="col-12 border-0" style="border:3px solid #000;">Skin colour:
                                                _________________________________________</div>
                                            <div class="col-12 border-0" style="border:3px solid #000;">Movement and
                                                tone: _________________________________________</div>
                                            <div class="col-12 border-0" style="border:3px solid #000;">Cord appearance:
                                                _________________________________________</div>
                                            <div class="col-12 border-0" style="border:3px solid #000;">Any
                                                abnormalities? Yes ☐ No ☐ If yes,
                                                describe:_________________________________________</div>
                                            <div class="col-12 border-0" style="border:3px solid #000;">Passing urine?
                                                Yes ☐ No ☐ / Passing stool? Yes ☐ No ☐</div>
                                            <div class="col-12 border-0 h6" style="border:3px solid #000;">Screening:
                                            </div>
                                            <div class="col-12 border-0" style="border:3px solid #000;">☐ Screened
                                                negative / positive for abnormalities of the eye</div>
                                            <div class="col-12 border-0" style="border:3px solid #000;"> ☐ Screened
                                                negative / positive for hearing impairment,</div>
                                            <div class="col-12 border-0" style="border:3px solid #000;">☐ Screened
                                                negative / positive for hyperbilirubinaemia by transcutaneous
                                                bilirubinometer (TcB)
                                            </div>
                                            <div class="col-13 border-0" style="border:3px solid #000;">☐ Mother/Parents
                                                able and confident to care for the baby? Yes ☐ No ☐</div>
                                            <div class="col-12 border-0 h6" style="border:3px solid #000;">
                                                Prevention/Treatment/Referral:
                                            </div>
                                            <div class="col-12 border-0" style="border:3px solid #000;">
                                                ☐___________________________________________________</div>
                                            <div class="col-12 border-0" style="border:3px solid #000;">☐
                                                ___________________________________________________</div>
                                            <div class="col-12 border-0" style="border:3px solid #000;">☐
                                                __________________________________________________</div>
                                            <div class="col-12 border-0" style="border:3px solid #000;">☐
                                                __________________________________________________</div>
                                            <div class="col-12 border-0" style="border:3px solid #000;">Next postnatal
                                                care visit appointment date:_____/_____ /</div>
                                            <div class="col-12 border-0" style="border:3px solid #000;">Name of
                                                healthcare provider </div>
                                            <div class="col-12 border-0" style="border:3px solid #000;">signing the
                                                discharge form: __________</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
</body>

</html>