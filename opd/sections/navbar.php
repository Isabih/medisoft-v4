<section class="row">
    <div class="header-title col-md-12 d-flex bg-light">
        <div class="col-md-2 col-sm-4 col-xs-12 position-relative">
            <img src="../img/logo.png" class="img-fluid img-responsive border border-light shadow-sm rounded" alt="" srcset="">
        </div>
        <div class="col-md-2 col-sm-6 col-xs-12">
        <p class="h6 pt-4">
          &emsp;<?php
                if (isset($_SESSION['name'])) {
                  echo substr($_SESSION['name'], 0, 28);
                } else {
                  echo "login again please.";
                }
                ?>
        </p>
        <!-- &emsp;&emsp;&emsp;<small class="font-weight-bold h6"><?= $sub_heading ?></small> -->
      </div>
        <div class="col-md-4 col-sm-6 col-xs-12 d-flex align-items-center justify-content-center gap-3 p-2 rounded">
            <button class="btn btn-secondary position-relative m-2" style="opacity: 0.8;" role="button" onclick="showSearchPatient()">Search Patient</button>
            <button id="popupTrigger" class="btn btn-secondary position-relative m-2" style="opacity: 0.8;" role="button" onclick="showPatientNotcomplete()">
                Not Completed
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-warning text-dark h4">
                    7
                </span>
            </button>
            <button id="popupLaboTrigger" type="button" style="opacity: 0.8;" class="btn btn-secondary position-relative m-2" onclick="showPatientLabresult()">
                Lab Results
                <span class="position-absolute top-0 text-dark start-100 translate-middle badge rounded-pill bg-warning h4">
                    700
                    <!-- <span class="visually-hidden">unread messages</span> -->
                </span>
            </button>
        </div>
        <div class="col-md-3 col-lg-4 ms-auto d-flex align-items-center justify-content-end gap-3 p-2 rounded">
            <a href="../kwivuza.php" class="nav-link text-light" target="_blank">
                <span class="py-2 px-3 rounded shadow" style="background-color: darkblue;">Kwivuza</span>
            </a>
            <a href="../homex.php" class="nav-link text-light">
                <i class="fas fa-home bg-dark p-3 rounded shadow"></i>
            </a>
            <a href="../applicationsx.php" class="nav-link text-light">
                <i class="fas fa-qrcode bg-dark p-3 rounded shadow"></i>
            </a>
            <a href="../logout.php" class="nav-link text-light">
                <i class="fas fa-power-off bg-dark p-3 rounded shadow"></i>
            </a>
        </div>
    </div>
</section>

<div id="searchPatient" class="modal"
    style="display: none; position: fixed; z-index: 1050; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0, 0, 0, 0.7);">
    <div class="modal-content"
        style="background-color: #fff; margin: 5% auto; padding: 20px; border: 1px solid #888; width: 60%; border-radius: 10px; overflow-y: auto; max-height: 90vh;">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Search Patients </h5>
                <button type="button" class="close" onclick="closeSearchPatient()">
                    <span aria-hidden="true" style="color: red; float: right; font-size: 28px; font-weight: bold; cursor: pointer;">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <input type="text" id="search" class="form-control"
                    placeholder="Search by Beneficiary Name or Client ID...">
                <table class="table mt-3">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Name</th>
                            <th>UPID</th>
                            <th>NIDA</th>
                            <th>Sex</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="results-search">
                        <tr>
                            <td colspan="7" class="text-center">Start typing to search...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<div id="patientNotcomplete" class="modal" style="display: none; position: fixed; z-index: 1050; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0, 0, 0, 0.7);">
    <div class="modal-content" style="background-color: #fff; margin: 5% auto; padding: 20px; border: 1px solid #888; width: 60%; border-radius: 10px; overflow-y: auto; max-height: 90vh;">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Patients Not Completed</h5>
                <button type="button" class="close" onclick="closePatientNotcomplete()">
                    <span aria-hidden="true"
                        style="color: red; float: right; font-size: 28px; font-weight: bold; cursor: pointer;">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <input type="text" id="searchNotcomplete" class="form-control"
                    placeholder="Search by Name, Code, or NIDA">
                <table class="table mt-3">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>UPID</th>
                            <th>NIDA</th>
                            <th>Sex</th>
                            <!-- <th>Visit Date</th> -->
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="results-complete">
                        <tr>
                            <td colspan="7" class="text-center">Loading...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div id="patientLabresult" class="modal" style="display: none; position: fixed; z-index: 1050; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0, 0, 0, 0.7);">
    <div class="modal-content"
        style="background-color: #fff; margin: 5% auto; padding: 20px; border: 1px solid #888; width: 60%; border-radius: 10px; overflow-y: auto; max-height: 90vh;">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Patients From Laboratory</h5>
                <button type="button" class="close" onclick="closePatientLabresult()">
                    <span aria-hidden="true"
                        style="color: red; float: right; font-size: 28px; font-weight: bold; cursor: pointer;">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <input type="text" id="searchLabresult" class="form-control"
                    placeholder="Search by Beneficiary Name or Client ID...">
                <table class="table table-bordered mt-3">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Name</th>
                            <th>UPID</th>
                            <th>NIDA</th>
                            <th>Sex</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="results-lab">
                        <tr>
                            <td colspan="5" class="text-center">Start typing to search...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>