<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Report Dashboard</title>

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

/* Rows */
.dashboard-row {
    display: flex;
    justify-content: center;
    gap: 60px;
    margin-bottom: 40px;
}

/* Circle */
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

/* Inner */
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

/* Colors */
.blue { background: linear-gradient(135deg, #36d1dc, #5b86e5); }
.orange { background: linear-gradient(135deg, #f7971e, #ffd200); }
.pink { background: linear-gradient(135deg, #ff416c, #ff4b2b); }
.green { background: linear-gradient(135deg, #56ab2f, #a8e063); }

/* Labels */
.option {
    text-align: center;
    color: #bfe9f5;
    letter-spacing: 2px;
    font-size: 14px;
}
</style>
</head>

<body>

<div>

    <!-- ROW 1 (5 buttons) -->
    <div class="dashboard-row">

        <div class="option">
            <div class="mb-2">OPD</div>
            <div class="circle" onclick="openReport('opd_report_frontend.php')">
                <div class="inner green">
                    <i class="fa-solid fa-stethoscope"></i>
                </div>
            </div>
        </div>

                <div class="option">
            <div class="mb-2">PCMI</div>
            <div class="circle" onclick="openReport('pcmi_report_frontend.php')">
                <div class="inner orange">
                    <i class="fa-solid fa-child"></i>
                </div>
            </div>
        </div>

        <div class="option">
            <div class="mb-2">NCDS</div>
            <div class="circle" onclick="openReport('ncds_report_frontend.php')">
                <div class="inner blue">
                    <i class="fa-solid fa-heart-pulse"></i>
                </div>
            </div>
        </div>

         <div class="option">
            <div class="mb-2">CPN</div>
            <div class="circle" onclick="openReport('ncds_report_frontend.php')">
                <div class="inner pink">
                     <i class="fa-solid fa-person-pregnant"></i>
                </div>
            </div>
        </div>

        <div class="option">
            <div class="mb-2">MATERNITY</div>
            <div class="circle" onclick="openReport('ncds_report_frontend.php')">
                <div class="inner green">
                     <i class="fa-solid fa-baby"></i>
                </div>
            </div>
        </div>


    </div>


    <!-- ROW 2 (4 centered buttons) -->
    <div class="dashboard-row">

        <div class="option">
            <div class="mb-2">PCMI RED</div>
            <div class="circle" onclick="openReport('pcmi_red_report_frontend.php')">
                <div class="inner pink">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
            </div>
        </div>

        <div class="option">
            <div class="mb-2">PCMI YELLOW</div>
            <div class="circle" onclick="openReport('pcmi_yellow_report_frontend.php')">
                <div class="inner orange">
                    <i class="fa-solid fa-notes-medical"></i>
                </div>
            </div>
        </div>

        <div class="option">
            <div class="mb-2">ARV</div>
            <div class="circle" onclick="openReport('pcmi_green_report_frontend.php')">
                <div class="inner green">
                    <i class="fa-solid fa-pills"></i>
                </div>
            </div>
        </div>

        <div class="option">
            <div class="mb-2">SURGERY</div>
            <div class="circle" onclick="openReport('pcmi_green_report_frontend.php')">
                <div class="inner blue">
                    <i class="fa-solid fa-scissors"></i>
                </div>  
            </div>
        </div>

        <div class="option">
            <div class="mb-2">EMERGENCY</div>
            <div class="circle" onclick="openReport('pcmi_green_report_frontend.php')">
                <div class="inner orange">
                    <i class="fa-solid fa-truck-medical"></i>
                </div>  
            </div>


    </div>

</div>

<script>
function openReport(url) {
    window.open(url, '_blank');
}
</script>

</body>
</html>