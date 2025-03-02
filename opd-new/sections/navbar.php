<div class="col-md-3 mx-2 ">
  <?= $_SESSION['name'] ?>(<b><?= $_SESSION['post'] ?></b>)
</div>
<a href="#" class="col-md-2 mx-1 btn btn-secondary p-3 m-1 shadow" style="opacity: 0.8;" role="button"
  onclick="openSearchModal()">Search Patient</a>
<a href="#" class="col-md-2 mx-1 btn btn-secondary p-3 m-1 shadow" style="opacity: 0.8;background-color:orange" role="button"
  onclick="openNotcompleteModal()">not completed</a>
<a href="#" class="col-md-2 mx-1 btn btn-secondary p-3 m-1 shadow" style="opacity: 0.8;" role="button"
  onclick="openLabresultModal()">Lab Results</a>
<div class="col-md-3 ml-3 pl-3 user_options d-flex">
  <a href="../homex.php" class="nav-link text-light "><i class="fas fa-home bg-dark p-3 rounded shadow"></i> </a>
  <a href="../applicationsx.php" class="nav-link text-light "><i class="fas fa-qrcode bg-dark p-3 rounded shadow"></i>
  </a>
  <a href="../logout.php" class="nav-link text-light "><i class="fas fa-power-off bg-dark p-3 rounded shadow"></i> </a>
</div>

<div id="myModal" class="modal " style="top: 95px; width:65%; left:20%;opacity:0.9;">
  <div class="modal-content">
    <span class="close p-1 shadow-sm w-2 bg-danger rounded" style="width:20px;right:100%" onclick="closeModal()">x</span>
    <iframe src="../php/find.php" style="width:100%;height:240px; overflow:auto;"></iframe>
  </div>
</div>