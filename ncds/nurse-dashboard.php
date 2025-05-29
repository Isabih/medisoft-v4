<?php
// nurse-dashboard.php
session_start();
include '../link.php'; // your mysqli connection

// Dates
$today     = date('Y-m-d');
$tomorrow  = date('Y-m-d', strtotime('+1 day'));
$oneYear   = date('Y-m-d', strtotime('+1 year'));
$yesterday = date('Y-m-d', strtotime('-1 day'));

// 1) Unique NCDs clients count
$res = mysqli_query($link,"
  SELECT COUNT(DISTINCT client_id) AS cnt 
    FROM ncds
");
$row = mysqli_fetch_assoc($res);
$ncdsCount   = $row['cnt'] ?? 0;
$currentYear = date('Y');

// 2) Appointments Today
$stmt = mysqli_prepare($link,"
  SELECT COUNT(*) 
    FROM appointement 
   WHERE `date` = ? 
     AND status = 1 
     AND deleted = 0
");
mysqli_stmt_bind_param($stmt,'s',$today);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt,$appointmentsToday);
mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

// 3) Missed Yesterday
$stmt = mysqli_prepare($link,"
  SELECT COUNT(*) 
    FROM appointement 
   WHERE `date` = ? 
     AND status = 2 
     AND deleted = 0
");
mysqli_stmt_bind_param($stmt,'s',$yesterday);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt,$missedYesterday);
mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

// 4) Tomorrow's Appointments
$stmt = mysqli_prepare($link,"
  SELECT c.beneficiary, a.appointement, a.`date`
    FROM appointement a
    JOIN clients c ON a.client_id = c.client_id
   WHERE a.`date` = ?
     AND a.status = 1
     AND a.deleted = 0
   ORDER BY a.`date`
");
mysqli_stmt_bind_param($stmt,'s',$tomorrow);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt,$tomName,$tomType,$tomDate);

$tomorrowApps = [];
while(mysqli_stmt_fetch($stmt)){
  $tomorrowApps[] = ['name'=>$tomName,'checkup'=>$tomType,'date'=>$tomDate];
}
mysqli_stmt_close($stmt);

// 5) All other upcoming (> tomorrow)
$stmt = mysqli_prepare($link,"
  SELECT c.beneficiary, a.appointement, a.`date`
    FROM appointement a
    JOIN clients c ON a.client_id = c.client_id
   WHERE a.`date`  > ?
     AND a.status = 1
     AND a.deleted = 0
   ORDER BY a.`date` ASC
");
mysqli_stmt_bind_param($stmt,'s',$tomorrow);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt,$upName,$upType,$upDate);

$upcoming = [];
while(mysqli_stmt_fetch($stmt)){
  $upcoming[] = ['name'=>$upName,'checkup'=>$upType,'date'=>$upDate];
}
mysqli_stmt_close($stmt);

// 6) Products low in stock (<300)
$res = mysqli_query($link,"
  SELECT description,qtty 
    FROM products 
   WHERE qtty < 300
   ORDER BY qtty ASC
");
$lowProducts=[];
while($p=mysqli_fetch_assoc($res)){
  $lowProducts[]=$p;
}
$lowCount = count($lowProducts);
?>
<link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
<script src="https://code.iconify.design/2/2.2.1/iconify.min.js"></script>
<style>
.card-hover{transition:transform .3s,box-shadow .3s}
.card-hover:hover{transform:translateY(-6px);box-shadow:0 .75rem 1.5rem rgba(0,0,0,.15)}
.gradient-1{background:linear-gradient(135deg,#4e73df,#224abe);color:#fff}
.gradient-2{background:linear-gradient(135deg,#1cc88a,#17a673);color:#fff}
.gradient-3{background:linear-gradient(135deg,#36b9cc,#2c9faf);color:#fff}
.gradient-4{background:linear-gradient(135deg,#e74c3c,#c0392b);color:#fff}
.icon-xl{font-size:2.25rem}
</style>

<div class="container-fluid py-4">
  <!-- Summary Cards -->
  <div class="row g-4 mb-5">
    <div class="col-md-3"><div class="card gradient-1 card-hover h-100"><div class="card-body d-flex align-items-center">
      <span class="iconify icon-xl me-3" data-icon="mdi:heart-pulse"></span>
      <div><h6>NCDs Patients</h6><h2><?= $ncdsCount ?></h2><small>Year <?= $currentYear ?></small></div>
    </div></div></div>

    <div class="col-md-3"><div class="card gradient-2 card-hover h-100"><div class="card-body d-flex align-items-center">
      <span class="iconify icon-xl me-3" data-icon="mdi:calendar-check"></span>
      <div><h6>Appointments Today</h6><h2><?= $appointmentsToday ?></h2><small><?= $today ?></small></div>
    </div></div></div>

    <div class="col-md-3"><div class="card gradient-3 card-hover h-100"><div class="card-body d-flex align-items-center">
      <span class="iconify icon-xl me-3" data-icon="mdi:alert-circle-outline"></span>
      <div><h6>Missed Yesterday</h6><h2><?= $missedYesterday ?></h2><small><?= $yesterday ?></small></div>
    </div></div></div>

    <div class="col-md-3"><div class="card gradient-4 card-hover h-100"><div class="card-body d-flex align-items-center">
      <span class="iconify icon-xl me-3" data-icon="mdi:pill-box"></span>
      <div><h6>Drug Shortage</h6><h2><?= $lowCount ?> Items</h2><small>Stock &lt; 300</small></div>
    </div></div></div>
  </div>

  <!-- Tomorrow's Appointments -->
  <div class="mb-5">
    <h5>Tomorrow's Appointments (<?= $tomorrow ?>)</h5>
    <ul class="list-group">
      <?php if($tomorrowApps): foreach($tomorrowApps as $a): ?>
        <li class="list-group-item d-flex justify-content-between">
          <?= htmlspecialchars($a['name']) ?>
          <span class="badge bg-primary"><?= htmlspecialchars($a['checkup']) ?></span>
        </li>
      <?php endforeach; else: ?>
        <li class="list-group-item text-muted">No appointments tomorrow</li>
      <?php endif; ?>
    </ul>
  </div>

  <div class="row g-4">
    <!-- Left: Low stock -->
    <div class="col-lg-4">
      <div class="card h-100 shadow-sm">
        <div class="card-header d-flex justify-content-between">
          <span><span class="iconify me-2" data-icon="mdi:medicine-box-outline"></span>Drugs Low in Stock</span>
          <nav><ul id="lowStockPagination" class="pagination pagination-sm mb-0"></ul></nav>
        </div>
        <ul id="lowStockList" class="list-group list-group-flush"></ul>
      </div>
    </div>

    <!-- Right: Upcoming Other Appointments -->
    <div class="col-lg-8">
      <div class="card shadow-sm">
        <div class="card-header">
          <span class="iconify me-2" data-icon="mdi:account-group-outline"></span>Other Upcoming Appointments
        </div>
        <div class="card-body">
          <div class="row g-2 mb-3">
            <div class="col-auto"><input type="date" id="apt_from" class="form-control" value="<?= $tomorrow ?>"></div>
            <div class="col-auto"><input type="date" id="apt_to" class="form-control" value="<?= $oneYear ?>"></div>
            <div class="col-auto">
              <button id="apt_preset_week" class="btn btn-outline-secondary">Last 7d</button>
              <button id="apt_preset_month" class="btn btn-outline-secondary">Last 30d</button>
            </div>
          </div>
          <div class="table-responsive">
            <table class="table align-middle">
              <thead class="table-light">
                <tr><th>Name</th><th>Checkup</th><th>Date</th><th>Action</th></tr>
              </thead>
              <tbody id="upcomingBody"></tbody>
            </table>
          </div>
          <nav class="mt-3"><ul id="upcomingPagination" class="pagination justify-content-center mb-0"></ul></nav>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
// Data
const lowProducts   = <?= json_encode($lowProducts,JSON_NUMERIC_CHECK) ?>;
const upcomingList  = <?= json_encode($upcoming,JSON_UNESCAPED_SLASHES) ?>;

// Low stock pagination
let lowPage=1, lowPer=5, lowTotal=Math.ceil(lowProducts.length/lowPer);
function renderLow(){
  const ul=document.getElementById('lowStockList'); ul.innerHTML='';
  const slice=lowProducts.slice((lowPage-1)*lowPer,lowPage*lowPer);
  slice.forEach(p=>{
    const li=document.createElement('li'); li.className='list-group-item d-flex justify-content-between';
    li.innerHTML=`${p.description}<span class="badge bg-danger">${p.qtty}</span>`;
    ul.appendChild(li);
  });
  const pg=document.getElementById('lowStockPagination'); pg.innerHTML='';
  if(lowTotal<2) return;
  ['«','»'].forEach((sym,i)=>{
    const li=document.createElement('li'); li.className='page-item '+((i===0&&lowPage===1)||(i===1&&lowPage===lowTotal)?'disabled':'');
    li.innerHTML=`<a class="page-link" href="#">${sym}</a>`;
    li.onclick=e=>{e.preventDefault(); lowPage+=i?1:-1; lowPage=Math.max(1,Math.min(lowPage,lowTotal)); renderLow()};
    pg.appendChild(li);
  });
}

// Upcoming appointments filter & pagination
let aptPage=1, aptPer=5;
function filterUpcoming(){
  const from=new Date(document.getElementById('apt_from').value),
        to=new Date(document.getElementById('apt_to').value+'T23:59:59');
  return upcomingList.filter(a=>{
    const d=new Date(a.date);
    return d>=from && d<=to;
  });
}
function renderUpcoming(){
  const list=filterUpcoming(), total=Math.ceil(list.length/aptPer)||1;
  aptPage=Math.min(aptPage,total);
  const slice=list.slice((aptPage-1)*aptPer,aptPage*aptPer);
  const body=document.getElementById('upcomingBody'); body.innerHTML='';
  slice.forEach(a=>{
    const tr=document.createElement('tr');
    tr.innerHTML=`<td>${a.name}</td><td>${a.checkup}</td><td>${a.date}</td>
                  <td><button class="btn btn-sm btn-primary">View</button></td>`;
    body.appendChild(tr);
  });
  const pg=document.getElementById('upcomingPagination'); pg.innerHTML='';
  ['«','»'].forEach((sym,i)=>{
    const li=document.createElement('li'); li.className='page-item '+((i===0&&aptPage===1)||(i===1&&aptPage===total)?'disabled':'');
    li.innerHTML=`<a class="page-link" href="#">${sym}</a>`;
    li.onclick=e=>{e.preventDefault(); aptPage+=i?1:-1; aptPage=Math.max(1,Math.min(aptPage,total)); renderUpcoming()};
    pg.appendChild(li);
  });
}

// Date presets & listeners
document.getElementById('apt_preset_week').onclick=()=>{
  const today=new Date(), past=new Date(Date.now()-7*864e5);
  document.getElementById('apt_from').value=past.toISOString().slice(0,10);
  document.getElementById('apt_to').value=today.toISOString().slice(0,10);
  aptPage=1; renderUpcoming();
};
document.getElementById('apt_preset_month').onclick=()=>{
  const today=new Date(), past=new Date(Date.now()-30*864e5);
  document.getElementById('apt_from').value=past.toISOString().slice(0,10);
  document.getElementById('apt_to').value=today.toISOString().slice(0,10);
  aptPage=1; renderUpcoming();
};
['apt_from','apt_to'].forEach(id=>{
  document.getElementById(id).onchange=()=>{ aptPage=1; renderUpcoming(); };
});

document.addEventListener('DOMContentLoaded',()=>{
  renderLow();
  renderUpcoming();
});
</script>
