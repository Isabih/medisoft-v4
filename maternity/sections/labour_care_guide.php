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
                <td rowspan="4"><span class="rotate-text">Baby</span></td>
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
              baby('Pain relief', 'N');
              baby('Oral fluid', 'N');
              baby('Posture', 'SP');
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
                <td rowspan="4"><span class="rotate-text">Women</span></td>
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
              women('Pain relief', 'N');
              women('Oral fluid', 'N');
              women('Posture', 'SP');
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
              labour_one('Pain relief', 'N');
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
                <td rowspan="4">LABOUR PROGRESS <br> Cervix <br> [Plot X]</td>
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
              labour_two('Pain relief', 'N');
              labour_two('Oral fluid', 'N');
              labour_two('Posture', 'SP');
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
              labour_two_sec();
              labour_two_sec();
              labour_two_sec();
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
                <td rowspan="4">LABOUR PROGRESS <br> Descent <br> [Plot O]</td>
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
              labour_third('Pain relief', 'N');
              labour_third('Oral fluid', 'N');
              labour_third('Posture', 'SP');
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
                </tr>
              <?php
              }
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
            <div class="p-3" style="width: 35%; border:3px solid #000;">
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
            <div style="width: 35%; border:3px solid #000;">mmmmmmm</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</body>

</html>