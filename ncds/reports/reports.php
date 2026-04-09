<?php
include __DIR__ . '/../../link.php';

// Dates
$today     = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));
$tomorrow  = date('Y-m-d', strtotime('+1 day'));

/* ---------------- DATE FILTER ---------------- */

function safe_date($value){
    if (!is_string($value)) return null;
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) return null;
    $dt = DateTime::createFromFormat('Y-m-d', $value);
    return $dt ? $dt->format('Y-m-d') : null;
}

$from = safe_date($_GET['from'] ?? '');
$to   = safe_date($_GET['to'] ?? '');

if ($from && $to && $from > $to){
    [$from,$to] = [$to,$from];
}

/* ---------------- NCDS COUNT ---------------- */

if ($from && $to){

    $stmt = mysqli_prepare(
        $link,
        "SELECT COUNT(DISTINCT client_id)
         FROM ncds
         WHERE (date_erollement BETWEEN ? AND ?)
         OR (date_erollement IS NULL AND DATE(date) BETWEEN ? AND ?)"
    );

    mysqli_stmt_bind_param($stmt,'ssss',$from,$to,$from,$to);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt,$ncdsCount);
    mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);

}else{

    $res = mysqli_query($link,"SELECT COUNT(DISTINCT client_id) FROM ncds");
    $row = mysqli_fetch_row($res);
    $ncdsCount = $row[0] ?? 0;
}

$currentYear = date('Y');

/* ---------------- APPOINTMENTS TODAY ---------------- */

if ($from && $to){

    $stmt = mysqli_prepare(
        $link,
        "SELECT COUNT(*) FROM appointement
         WHERE app_date BETWEEN ? AND ?
         AND status = 1 AND deleted = 0"
    );

    mysqli_stmt_bind_param($stmt,'ss',$from,$to);

}else{

    $stmt = mysqli_prepare(
        $link,
        "SELECT COUNT(*) FROM appointement
         WHERE app_date = ?
         AND status = 1 AND deleted = 0"
    );

    mysqli_stmt_bind_param($stmt,'s',$today);
}

mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt,$appointmentsToday);
mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);


/* ---------------- MISSED YESTERDAY ---------------- */

if ($from && $to){

    $stmt = mysqli_prepare(
        $link,
        "SELECT COUNT(*) FROM appointement
         WHERE app_date BETWEEN ? AND ?
         AND status = 2 AND deleted = 0"
    );

    mysqli_stmt_bind_param($stmt,'ss',$from,$to);

}else{

    $stmt = mysqli_prepare(
        $link,
        "SELECT COUNT(*) FROM appointement
         WHERE app_date = ?
         AND status = 2 AND deleted = 0"
    );

    mysqli_stmt_bind_param($stmt,'s',$yesterday);
}

mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt,$missedYesterday);
mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);


/* ---------------- TOMORROW APPOINTMENTS ---------------- */

$tomorrowList = [];

$stmt = mysqli_prepare(
    $link,
    "SELECT a.client_id, a.diagnosis, a.app_date, p.beneficiary
     FROM appointement a
     JOIN patients p ON a.client_id = p.patient_id
     WHERE a.app_date = ?
     AND a.status = 1
     AND a.deleted = 0
     ORDER BY a.app_date ASC"
);

mysqli_stmt_bind_param($stmt,'s',$tomorrow);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt,$cid,$diag,$date,$name);

while(mysqli_stmt_fetch($stmt)){
    $tomorrowList[]=[
        'client'=>$cid,
        'diagnosis'=>$diag,
        'date'=>$date,
        'name'=>$name
    ];
}

mysqli_stmt_close($stmt);


/* ---------------- UPCOMING APPOINTMENTS ---------------- */

$allAppointments = [];

$res = mysqli_query(
$link,
"SELECT a.client_id,a.diagnosis,a.app_date,p.beneficiary
 FROM appointement a
 JOIN patients p ON a.client_id=p.patient_id
 WHERE a.status=1 AND a.deleted=0
 ORDER BY a.app_date ASC"
);

while($row=mysqli_fetch_assoc($res)){
    $allAppointments[]=$row;
}


/* ---------------- LOW STOCK PRODUCTS ---------------- */

$res = mysqli_query(
$link,
"SELECT description,qtty
 FROM products
 WHERE qtty < 300
 AND ncds != '0'
 ORDER BY qtty ASC"
);

$lowProducts=[];

while($p=mysqli_fetch_assoc($res)){
    $lowProducts[]=$p;
}

$lowCount = count($lowProducts);
?>
