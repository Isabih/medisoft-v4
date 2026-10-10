<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>PCMI Dashboard</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">

<style>
body {
    margin: 0;
    min-height: 100vh;
    background: linear-gradient(135deg, #1c4a6e, #4ecdc4);
    display: flex;
    justify-content: center;
    align-items: center;
    font-family: Arial, sans-serif;
}

.dashboard-row {
    display: flex;
    justify-content: center;
    gap: 60px;
    flex-wrap: wrap;
}

.circle {
    width: 160px;
    height: 160px;
    border-radius: 50%;
    background: linear-gradient(145deg, #ffffff, #dcdcdc);
    display: flex;
    justify-content: center;
    align-items: center;
    box-shadow:
        inset 5px 5px 10px rgba(0,0,0,0.2),
        inset -5px -5px 10px rgba(255,255,255,0.7),
        0 10px 20px rgba(0,0,0,0.3);
    cursor: pointer;
    transition: 0.3s;
}

.circle:hover {
    transform: scale(1.08);
}

.inner {
    width: 90px;
    height: 90px;
    border-radius: 20px;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 35px;
    color: white;
}

.white-icon { background: linear-gradient(135deg, #6c757d, #adb5bd); }
.red-icon { background: linear-gradient(135deg, #ff416c, #ff4b2b); }
.yellow-icon { background: linear-gradient(135deg, #f7971e, #ffd200); }

.option {
    text-align: center;
    color: #e9f8ff;
    letter-spacing: 1px;
    font-size: 14px;
    max-width: 180px;
}
</style>
</head>

<body>
<div class="dashboard-row">

    <div class="option">
        <div class="mb-2">PCIME | 2 Months - 5 Years</div>
        <div class="circle" onclick="openReport('white')">
            <div class="inner white-icon">
                <i class="fa-solid fa-child-reaching"></i>
            </div>
        </div>
    </div>

    <div class="option">
        <div class="mb-2">PCIME | 7 Days - 2 Months</div>
        <div class="circle" onclick="openReport('red')">
            <div class="inner red-icon">
                <i class="fa-solid fa-baby"></i>
            </div>
        </div>
    </div>

    <div class="option">
        <div class="mb-2">PCIME | 0 - 7 Days</div>
        <div class="circle" onclick="openReport('yellow')">
            <div class="inner yellow-icon">
                <i class="fa-solid fa-hospital-user"></i>
            </div>
        </div>
    </div>

</div>

<script>
function openReport(color) {
    window.open('pcmi_report_frontend.php?color=' + encodeURIComponent(color), '_blank');
}
</script>
</body>
</html>