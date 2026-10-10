<!DOCTYPE html>
<html>
<head>
<title>Dashboard</title>

<style>
body{
    font-family: Arial;
    background:#f2f2f2;
}

.container{
    width:90%;
    margin:auto;
}

.section{
    background:white;
    padding:20px;
    margin-top:20px;
    border:1px solid #ccc;
}

.row{
    display:flex;
    justify-content:space-between;
}

button{
    background:#0b5e86;
    color:white;
    border:none;
    padding:6px 12px;
}

.title{
    font-weight:bold;
    margin-bottom:10px;
}
</style>

</head>

<body>

<div class="container">

<!-- FILTER BY DATES -->
<div class="section">
<div class="title">Filter by dates</div>

Period:
<input type="date" id="filterFrom">
To
<input type="date" id="filterTo">

<button onclick="filterData()">OK</button>

</div>


<div class="row">

<!-- DETAILS OF INCOME -->
<div class="section" style="width:48%">
<div class="title">DETAILS OF ALL INCOME</div>

Period:
<input type="date" id="incomeFrom">
To
<input type="date" id="incomeTo">

<button onclick="loadIncome()">OK</button>

<div id="incomeResult"></div>

</div>


<!-- DATA COLLECTION TOOLS -->
<div class="section" style="width:48%">
<div class="title">DATA COLLECTION TOOLS</div>

Month:
<select id="month">
<option>March-2026</option>
<option>April-2026</option>
<option>May-2026</option>
</select>

<button onclick="loadCollection()">OK</button>

<div id="collectionResult"></div>

</div>

</div>

</div>

<script>

function filterData(){
    let from = document.getElementById("filterFrom").value;
    let to = document.getElementById("filterTo").value;

    fetch("/api/filter?from="+from+"&to="+to)
    .then(res=>res.json())
    .then(data=>{
        console.log(data);
    });
}


function loadIncome(){
    let from = document.getElementById("incomeFrom").value;
    let to = document.getElementById("incomeTo").value;

    fetch("/api/income?from="+from+"&to="+to)
    .then(res=>res.json())
    .then(data=>{
        document.getElementById("incomeResult").innerHTML =
        JSON.stringify(data);
    });
}


function loadCollection(){

    let month = document.getElementById("month").value;

    fetch("/api/collection?month="+month)
    .then(res=>res.json())
    .then(data=>{
        document.getElementById("collectionResult").innerHTML =
        JSON.stringify(data);
    });

}

</script>

</body>
</html>