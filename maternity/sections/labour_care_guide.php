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

    <div class="card border-0">
      <div class="row">
        <div class="col-2 border border-dark ">
          <span class="h4">ID:</span>
        </div>
        <div class="col-8">
          <h4 class="text-center mb-3"> <b>WHO LABOUR CARE GUIDE - RWANDA ADAPTATION</b> </h4>
        </div>
      </div>
    </div>
    <div class="card border-0">
      <div class="row">
        <div class="col-5 border-0 ">
          <span class="h5">Name:</span>
        </div>
        <div class="col-3 border-0 ">
          <span class="h5">Labour onset __________________</span>
        </div>
        <div class="col-3 border-0 ">
          <span class="h5">Active labour diagnosis [Date : <?= date('Y-m-d') ?>]</span>
        </div>
      </div>
      <div class="row mt-3">
        <div class="col-3 border-0 ">
          <span class="h5">Ruptured membranes [Date______________</span>
        </div>
        <div class="col-2 border-0">
          <span class="h5">Time ___:___ ] Risk factors</span>
        </div>

        <div class="col-1">
          <span class="h5">Gravida______ </span>
        </div>
        <div class="col-1">
          <span class="h5">Para_______ </span>
        </div>
        <div class="col-3">
          <span class="h5">Number of live children_______ </span>
        </div>
        <div class="col-2">
          <span class="h5">Stilbirths______</span>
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
                <td rowspan="4"><span class="rotate-text">Supportive Care</span></td>
                <td>Companion</td>
                <td>N</td>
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
              <?php function supportive_care($name, $initial = '')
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
              supportive_care('Pain relief', 'N');
              supportive_care('Oral fluid', 'N');
              supportive_care('Posture', 'SP');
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
            <tbody>
              <tr>
                <td rowspan="6"><span class="rotate-text">Baby</span></td>
                <td>Baseline FHR</td>
                <td><110, ≥160 </td>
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
              <?php function baby($name, $initial = '')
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
              baby('FHR deceleration', 'L');
              baby('Amniotic fluid', 'M+++, B');
              baby('Fetal position', 'P, T');
               baby('Caput', '+++');
                baby('Moulding', '+++');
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
                <td rowspan="8"><span class="rotate-text">Women</span></td>
                <td>Pulse</td>
                <td><60, ≥120 </td>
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
              <?php function women($name, $initial = '')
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
              women('Respirations', '<12, ≥20');
              women('Oral fluid', 'N');
              women('Systolic BP', '<80, ≥140');
              women('Diastolic BP', '≥90');
              women('Temperature ºC', '<35.0,≥ 37.5');
              women('Urine', 'P++, A++');
              women('Urine volume', '<30 mL/hr');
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
                <td rowspan="4"><span class="rotate-text">LABOUR PROGRESS </span></td>
                <td>Contractions per 10 min</td>
                <td>≤2, >5</td>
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
              <?php function labour_one($name, $initial = '')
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
              labour_one('Duration of contractions ', '<20, >60');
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
                <td rowspan="6">LABOUR PROGRESS <br> Cervix <br> [Plot X]</td>
                <td>10</td>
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
          <p>In active first stage, plot ‘X’ to
record cervical dilatation. Alert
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
                <td rowspan="6">LABOUR PROGRESS <br> Descent <br> [Plot O]</td>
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
              </tr>
              <?php function labour_third($name, $initial = '')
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
                <td rowspan="4"><span class="rotate-text">MEDICATION</span></td>
                <td>Oxytocin (U/L, drops/min)</td>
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
              supportive_care('Medicine', '');
              supportive_care('IV fluids', '');
              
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
                <td rowspan="4"><span class="rotate-text"> SHARED DECISION-MAKING</span></td>
                <td>ASSESSMENT</td>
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
              <?php function shared_decision($name, $initial = '')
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
              supportive_care('PLAN', '');
              supportive_care('INITIALS', '');
              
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
                <div class="col-3 border-0" style="border:3px solid #000;"> Date: __/___ /__ Time: <br> </div>
                <div class="col-4 border-0" style="border:3px solid #000;"></div>
              </div>
              <div class="row ml-3">
                <div class="col-4 border-0 h6" style="border:3px solid #000;">Mode of childbirth:</div>
                <div class="col-3 border-0 "  style="border:3px solid #000;">Spontaneous vaginal birth </div>
                <div class="col-2  border-0 " style="border:3px solid #000;">☐Cesarean birth</div>
                 <div class="col-3 border-0 " style="border:3px solid #000;">☐Vacuum-assisted birth</div>
              </div>
              <div class="row ml-3">
                <div class="col-4 border-0 h6" style="border:3px solid #000; fa">Conducted by</div>
                <div class="col-3 border-0" style="border:3px solid #000;">_________________________________________</div>
                <div class="col-4 border-0" style="border:3px solid #000;">Obstetrician / Midwife/ Nurse /Other</div>
              </div>
              <div class="row ml-3">
                <div class="col-4 border-0 h6" style="border:3px solid #000;">Uterotonics for AMTSL:</div>
                <div class="col-3 border-0" style="border:3px solid #000;">oxytocin / misoprostol / carbetocin</div>
                <div class="col-2 border-0" style="border:3px solid #000;">Dose: _______</div>
                <div class="col-3 border-0" style="border:3px solid #000;">Time of administration: ___:___ </div>
              </div>
              <div class="row ml-3">
                <div class="col-4 border-0" style="border:3px solid #000;">Placenta delivery:</div>
                <div class="col-2 border-0" style="border:3px solid #000;"> Time:___:___</div>
                <div class="col-3 border-0"style="border:3px solid #000;">Spontaneous ☐ Manual removal ☐</div>
                <div class="col-3 border-0"style="border:3px solid #000;">Complete ☐ Incomplete ☐</div>
              </div>
              <div class="row ml-3">
                <div class="col-4 border-0" style="border:3px solid #000;">Fundus of uterus firmly contracted:</div>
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
                <div class="col-3 border-0" style="border:3px solid #000;"> Intact ☐ 1st degree ☐ 2nd degree</div>
                <div class="col-4 border-0" style="border:3px solid #000;">☐ 3rd degree ☐ 4th degree ☐ Episiotomy ☐</div>
              </div>
              <div class="row ml-3">
                <div class="col-4 border-0" style= "border:3px solid #000;">Repaired by: _____________________</div>
              </div>
              <div class="row ml-3">
                <div class="col-4 border-0" style="border:3px solid #000;">Complications:</div>
                <div class="col-3 border-0" style="border:3px solid #000;">Tight cord ☐ Nuchal cord</div>
                <div class="col-4 border-0" style="border:3px solid #000;"> ☐ Shoulder dystocia ☐ Other ☐</div>
                <div class="col-4 border-0" style="border:3px solid #000;">_____________________________________________________________________</div>
                <div class="col-4 border-0" style="border:3px solid #000;">_____________________________________________________________________</div>

              </div>
              <div class="row ml-3">
                <div class="col-4 border-0" style="border:3px solid #000;">PPH diagnosis:</div>
                <div class="col-3 border-0" style="border:3px solid #000;">Date: __/___ </div>
                <div class="col-4 border-0" style="border:3px solid #000;">Time:___:___</div>
              </div>
              <div class="row ml-3">
                <div class="col-4 border-0" style="border:3px solid #000;">Diagnosis based on: Clinical judgement</div>
                <div class="col-3 border-0" style="border:3px solid #000;">☐ 300 mL blood loss + warning signs </div>
                <div class="col-4 border-0" style="border:3px solid #000;"> ☐ 500 mL blood loss ☐</div>
              </div>
            </div>
            <div class="p-3" style="width: 35%; border:3px solid #000;">
              <div class="row ml-3">
                <div class="col-4 border-0" style="border:3px solid #000;">NEWBORN </div>
                <div class="col-3 border-0" style="border:3px solid #000;">LMP</div>
                <div class="col-4 border-0" style="border:3px solid #000;">GA:</div>
              </div>
              <div class="row ml-3">
                <div class="col-4 border-0" style="border:3px solid #000;">Born alive ☐ Stillbirth</div>
                <div class="col-3 border-0" style="border:3px solid #000;">h ☐ </div>
                <div class="col-4 border-0" style="border:3px solid #000;"> Died before 24 hrs ☐ </div>
              </div>
              <div class="row ml-3">
                <div class="col-5 border-0" style="border:3px solid #000;">Time the umbilical cord was cut:</div>
                

              </div>
              <div class="row ml-3">
                <div class="col-4 border-0" style="border:3px solid #000;">APGAR: 1 min___ </div>
                <div class="col-3 border-0" style="border:3px solid #000;"> 5 min___</div>
                <div class="col-4 border-0" style="border:3px solid #000;">10 min___ </div>
              </div>
              <div class="row ml-3">
                <div class="col-4 border-0" style="border:3px solid #000;">Resuscitation:</div>
                <div class="col-5 border-0" style="border:3px solid #000;">None ☐ Stimulation</div>
                <div class="col-3 border-0" style="border:3px solid #000;"> ☐ Bag & mask ☐</div>
              </div>
              <div class="row ml-3 ">
                <div class="col-4 border-0" style="border:3px solid #000;">Gender</div>
                <div class="col-3 border-0" style="border:3px solid #000;">Male ☐ Female ☐</div>
                <div class="col-4 border-0" style="border:3px solid #000;">Weight: ___________________</div>
              </div>
              <div class="row ml-3">
                <div class="col-6 border-0" style="border:3px solid #000;">Skin to skin initiated immediately for at least 1 hr</div>
                <div class="col-2 border-0" style="border:3px solid #000;">Yes ☐</div>
                <div class="col-2 border-0" style="border:3px solid #000;">No ☐</div>
              </div>
              <div class="row ml-3">
                <div class="col-4 border-0"  style="border:3px solid #000;">Breastfeeding initiated within the first hour:</div>
                <div class="col-3 border-0" style="border:3px solid #000;">Yes ☐</div>
                <div class="col-4 border-0" style="border:3px solid #000;">No ☐</div>
              </div>
              <div class="row ml-3">
                <div class="col-4 border-0" style="border:3px solid #000;">Congenital malformation(s):</div>
                <div class="col-3 border-0" style="border:3px solid #000;"> ___________________ </div>
                <div class="col-4 border-0" style="border:3px solid #000;"> ___________________</div>
              </div>
              <div class="row ml-3">
                <div class="col-4 border-0" style="border:3px solid #000;">BCG : __/__ Polio: __/_</div>
                <div class="col-3 border-0" style="border:3px solid #000;"> Hep B: __/__ Eye care: __/__ </div>
                <div class="col-3 border-0" style="border:3px solid #000;">Vitamin K: __/__</div>
              </div>
              <div class="row ml-3">
                <div class="col-4 border-0" style="border:3px solid #000;">Treatments:</div>
                <div class="col-4 border-0" style="border:3px solid #000;">____________________________</div>
                <div class="col-4 border-0" style="border:3px solid #000;">____________________________</div>
              </div>
            </div>
          </div>
          <div class="d-flex">
            <div style="width: 65%; border:3px solid #000;">

              <div class="p-3" style="width: 100%; border:1px solid #000;">
                <div class="row ml-3">
                  <div class="col-4" style="border:3px solid #000;">mmmmmmm</div>
                  <div class="col-3" style="border:3px solid #000;">mmmmmmm</div>
                  <div class="col-4" style="border:3px solid #000;">mmmmmmm</div>
                </div>
                <div class="row ml-3">
                  <div class="col-4" style="border:3px solid #000;">mmmmmmm</div>
                  <div class="col-3" style="border:3px solid #000;">mmmmmmm</div>
                  <div class="col-4" style="border:3px solid #000;">mmmmmmm</div>
                </div>
                <div class="row ml-3">
                  <div class="col-4" style="border:3px solid #000;">mmmmmmm</div>
                  <div class="col-3" style="border:3px solid #000;">mmmmmmm</div>
                  <div class="col-4" style="border:3px solid #000;">mmmmmmm</div>
                </div>
                <div class="row ml-3">
                  <div class="col-4" style="border:3px solid #000;">mmmmmmm</div>
                  <div class="col-3" style="border:3px solid #000;">mmmmmmm</div>
                  <div class="col-4" style="border:3px solid #000;">mmmmmmm</div>
                </div>
              </div>
              <div class="p-3" style="width: 100%; border:1px solid #000;">
                <div class="row ml-3">
                  <div class="col-4" style="border:3px solid #000;">mmmmmmm</div>
                  <div class="col-3" style="border:3px solid #000;">mmmmmmm</div>
                  <div class="col-4" style="border:3px solid #000;">mmmmmmm</div>
                </div>
                <div class="row ml-3">
                <div class="row ml-3">
                  <div class="col-12 border-0 mt-2" style="border:3px solid #000;">
                    <table class="table table-bordered border border-dark antenatal-table">
                      <thead>
                        <tr>
                          <td class="text-center"> : </td>
                          <td class="text-center"> : </td>
                          <td class="text-center"> : </td>
                          <td class="text-center"> : </td>
                          <td class="text-center"> : </td>
                          <td class="text-center"> : </td>
                          <td class="text-center"> : </td>
                          <td class="text-center"> : </td>
                        </tr>
                      </thead>
                      <tbody>
                        <?php function post_partum()
                        { ?>
                          <tr>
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
                        post_partum();
                        post_partum();
                        post_partum();
                        post_partum();
                        post_partum(); 
                        ?>
                      </tbody>
                    </table>
                  </div>
                </div>
                </div>
                <div class="row ml-3">
                  <div class="col-4" style="border:3px solid #000;">mmmmmmm</div>
                  <div class="col-3" style="border:3px solid #000;">mmmmmmm</div>
                  <div class="col-4" style="border:3px solid #000;">mmmmmmm</div>
                </div>
                <div class="row ml-3">
                  <div class="col-4" style="border:3px solid #000;">mmmmmmm</div>
                  <div class="col-3" style="border:3px solid #000;">mmmmmmm</div>
                  <div class="col-4" style="border:3px solid #000;">mmmmmmm</div>
                </div>
              </div>
              <div class="p-3" style="width: 100%; border:1px solid #000;">
                <div class="row ml-3">
                  <div class="col-4" style="border:3px solid #000;">mmmmmmm</div>
                  <div class="col-3" style="border:3px solid #000;">mmmmmmm</div>
                  <div class="col-4" style="border:3px solid #000;">mmmmmmm</div>
                </div>
                <div class="row ml-3">
                  <div class="col-12 border-0 mt-2" style="border:3px solid #000;">
                    <table class="table table-bordered border border-dark antenatal-table">
                      <thead>
                        <tr>
                          <td class="text-center"> : </td>
                          <td class="text-center"> : </td>
                          <td class="text-center"> : </td>
                          <td class="text-center"> : </td>
                          <td class="text-center"> : </td>
                          <td class="text-center"> : </td>
                          <td class="text-center"> : </td>
                          <td class="text-center"> : </td>
                        </tr>
                      </thead>
                      <tbody>
                        <?php function post_natal()
                        { ?>
                          <tr>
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
                        post_natal();
                        post_natal();
                        post_natal();
                        post_natal();
                        post_natal(); 
                        ?>
                      </tbody>
                    </table>
                  </div>
                </div>
                <div class="row ml-3">
                  <div class="col-4" style="border:3px solid #000;">mmmmmmm</div>
                  <div class="col-3" style="border:3px solid #000;">mmmmmmm</div>
                  <div class="col-4" style="border:3px solid #000;">mmmmmmm</div>
                </div>
                <div class="row ml-3">
                  <div class="col-4" style="border:3px solid #000;">mmmmmmm</div>
                  <div class="col-3" style="border:3px solid #000;">mmmmmmm</div>
                  <div class="col-4" style="border:3px solid #000;">mmmmmmm</div>
                </div>
              </div>
            </div>
            <div style="width: 35%; border:3px solid #000;">
                    <div class="section-title">Prevention / Treatment / Referral (Baby)</div>
      ☐ ___________________________________________________________<br>
      ☐ ___________________________________________________________<br>
      ☐ ___________________________________________________________<br>
      ☐ ___________________________________________________________<br><br>
      Next postnatal care visit appointment date: / /<br>
      Name of healthcare provider: _______________<br>
      Signing the discharge form: _______________
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</body>

</html>