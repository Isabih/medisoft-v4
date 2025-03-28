<div class="col-md-3 mx-2 ">
    <?= $_SESSION['name']??'Login' ?>(<b><?= $_SESSION['post']??'Please' ?></b>)
</div>
<<<<<<< HEAD
<button class="col-md-2 mx-1 btn btn-secondary p-3 m-1 shadow" style="opacity: 0.8;" role="button"
    onclick="showSearchPatient()">Search Patient</button>
<button id="popupTrigger" class="col-md-2 mx-1 btn btn-secondary p-3 m-1 shadow"
    style="opacity: 0.8;background-color:orange" role="button" onclick="showPatientNotcomplete()">not completed</button>
<button class="col-md-2 mx-1 btn btn-secondary p-3 m-1 shadow" style="opacity: 0.8;" role="button"
    onclick="showPatientLabresult()">Lab Results</button>
=======
<button class="col-md-2 mx-1 btn btn-secondary p-3 m-1 shadow" style="opacity: 0.8;" role="button" onclick="showSearchPatient()">Search Patient</button>
<button id="popupTrigger" class="col-md-2 mx-1 btn btn-secondary p-3 m-1 shadow" style="opacity: 0.8;background-color:orange" role="button"
  onclick="showPatientNotcomplete()">not completed</button>
<button id="popupLaboTrigger" class="col-md-2 mx-1 btn btn-secondary p-3 m-1 shadow" style="opacity: 0.8;" role="button"
  onclick="showPatientLabresult()">Lab Results</button>
>>>>>>> 7ba9b1ff395a95a6f8cf8b9a8e4c8f17f82bcc87
<div class="col-md-3 ml-3 pl-3 user_options d-flex">
    <a href="../homex.php" class="nav-link text-light "><i class="fas fa-home bg-dark p-3 rounded shadow"></i> </a>
    <a href="../applicationsx.php" class="nav-link text-light "><i class="fas fa-qrcode bg-dark p-3 rounded shadow"></i>
    </a>
    <a href="../logout.php" class="nav-link text-light "><i class="fas fa-power-off bg-dark p-3 rounded shadow"></i>
    </a>
</div>
<<<<<<< HEAD
<div id="patientPopup" class="modal fade" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Patients Not Completed</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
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
                    <tbody id="resultts">
                        <tr>
                            <td colspan="7" class="text-center">Loading...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div id="searchPatient" class="modal"
    style="display: none; position: fixed; z-index: 1050; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0, 0, 0, 0.7);">
    <div class="modal-content"
        style="background-color: #fff; margin: 5% auto; padding: 20px; border: 1px solid #888; width: 60%; border-radius: 10px; overflow-y: auto; max-height: 90vh;">
        <span class="close" style="color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer;"
            onclick="closeSearchPatient()">&times;</span>
        <input type="text" id="search" class="form-control" placeholder="Search by Beneficiary Name or Client ID...">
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
            <tbody id="results">
                <tr>
                    <td colspan="5" class="text-center">Start typing to search...</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
<div id="patientNotcomplete" class="modal"
    style="display: none; position: fixed; z-index: 1050; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0, 0, 0, 0.7);">
    <div class="modal-content"
        style="background-color: #fff; margin: 5% auto; padding: 20px; border: 1px solid #888; width: 60%; border-radius: 10px; overflow-y: auto; max-height: 90vh;">
        <span class="close" style="color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer;"
            onclick="closePatientNotcomplete()">&times;</span>
        <input type="text" id="searchNotcomplete" class="form-control"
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
            <tbody id="results">
                <tr>
                    <td colspan="5" class="text-center">Start typing to search...</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
<div id="patientLabresult" class="modal"
    style="display: none; position: fixed; z-index: 1050; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0, 0, 0, 0.7);">
    <div class="modal-content"
        style="background-color: #fff; margin: 5% auto; padding: 20px; border: 1px solid #888; width: 60%; border-radius: 10px; overflow-y: auto; max-height: 90vh;">
        <span class="close" style="color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer;"
            onclick="closePatientLabresult()">&times;</span>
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
            <tbody id="results">
                <tr>
                    <td colspan="5" class="text-center">Start typing to search...</td>
                </tr>
            </tbody>
        </table>
    </div>
=======

<div id="searchPatient" class="modal" style="display: none; position: fixed; z-index: 1050; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0, 0, 0, 0.7);">
  <div class="modal-content" style="background-color: #fff; margin: 5% auto; padding: 20px; border: 1px solid #888; width: 60%; border-radius: 10px; overflow-y: auto; max-height: 90vh;">
    <span class="close" style="color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer;" onclick="closeSearchPatient()">&times;</span>
    <input type="text" id="search" class="form-control" placeholder="Search by Beneficiary Name or Client ID...">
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
      <tbody id="results-search">
        <tr>
          <td colspan="5" class="text-center">Start typing to search...</td>
        </tr>
      </tbody>
    </table>
  </div>
</div>

<div id="patientNotcomplete" class="modal" style="display: none; position: fixed; z-index: 1050; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0, 0, 0, 0.7);">
  <div class="modal-content" style="background-color: #fff; margin: 5% auto; padding: 20px; border: 1px solid #888; width: 60%; border-radius: 10px; overflow-y: auto; max-height: 90vh;">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Patients Not Completed</h5>
        <button type="button" class="close" onclick="closePatientNotcomplete()">
          <span aria-hidden="true" style="color: red; float: right; font-size: 28px; font-weight: bold; cursor: pointer;" >&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <input type="text" id="searchNotcomplete" class="form-control" placeholder="Search by Name, Code, or NIDA">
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
            <tr><td colspan="7" class="text-center">Loading...</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div id="patientLabresult" class="modal" style="display: none; position: fixed; z-index: 1050; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0, 0, 0, 0.7);">
  <div class="modal-content" style="background-color: #fff; margin: 5% auto; padding: 20px; border: 1px solid #888; width: 60%; border-radius: 10px; overflow-y: auto; max-height: 90vh;">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Patients From Laboratory</h5>
        <button type="button" class="close" onclick="closePatientLabresult()">
          <span aria-hidden="true" style="color: red; float: right; font-size: 28px; font-weight: bold; cursor: pointer;" >&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <input type="text" id="searchLabresult" class="form-control" placeholder="Search by Beneficiary Name or Client ID...">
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
>>>>>>> 7ba9b1ff395a95a6f8cf8b9a8e4c8f17f82bcc87
</div>