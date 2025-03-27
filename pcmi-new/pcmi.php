<!DOCTYPE html>
<html lang="en">
<?php
session_start();
$service = $_GET['service'];
$date = isset($_GET['date']) ? trim($_GET['date']) : date('Y-m-d');
$code = isset($_GET['client_id']) ? trim($_GET['client_id']) : 1;
include '../link.php';
include 'php/fun-pcmi.php';
?>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
    <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="css/style.css">
    <title>Medisoft OPD</title>
    <style>
    body {
        margin: 0;
        padding: 0;
        background-image: url('../img/31.jpg');
        background-size: cover;
        background-attachment: fixed;
        font-family: 'Arial', sans-serif;
    }
    </style>
</head>

<body>
    <div class="container-fluid">
        <div class="card">
            <div class="card-header d-flex">
                <?php
                require_once __DIR__ . '/sections/navbar.php';
                ?>

            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-12 rounded" style="background-color: #6be3e9;">
                        <div class="row h5 bg-light m-2 border border-light p-2 rounded">
                            <!-- <div class="bg-white m-2 d-flex"> -->
                            <?php
                            require_once __DIR__ . '/sections/patient.php';
                            ?>
                        </div>
                        <div class="m-2"><br></div>
                        <div class="m-2"><br></div>
                    </div>

                    <!-- <div class="col-md-3 m-1 bg-white border border-dark "></div> -->
                    <!-- <div class="col-md-9 mt-1 mx-2 bg-white shadow-sm"></div> -->
                    <div class="col-md-11 m-2 bg-white  ">
                        <div class="row">
                            <div class="col-md-1 m-2 shadow pt-2 rounded border border-secondary">
                                <?php if ($service == 7) echo substr('PCMI', 0, 8) . "..."; ?></div>
                            <button class="col-md-2 btn btn-primary m-2">Patient History (RHIE)</button>
                            <button class="col-md-2 btn btn-info m-2">Fiche MUSA</button>
                            <button class="col-md-2 btn btn-info m-2">Fiche du Patient</button>
                            <button class="col-md-1 btn btn-info m-2">Dr's Note</button>
                            <button class="col-md-1 btn btn-info m-2">Edit</button>
                            <button class="col-md-2 btn btn-warning m-2">Complete</button>
                        </div>
                    </div>
                    <div class="col-md-12 mt-1 mx-1 bg-white shadow-sm">
                        <div class="d-flex align-items-start">
                            <div class="nav flex-column nav-pills me-3" id="v-pills-tab" role="tablist"
                                aria-orientation="vertical">
                                <div class="nav-link mb-1">dddddddddddddd</div>
                                <button class="nav-link mb-1 active" id="v-pills-home-tab" data-bs-toggle="pill"
                                    data-bs-target="#v-pills-home" type="button" role="tab" aria-controls="v-pills-home"
                                    aria-selected="true">Consultation (drugs,acts,diag,..)</button>
                                <button class="nav-link mb-1" id="v-pills-profile-tab" data-bs-toggle="pill"
                                    data-bs-target="#v-pills-profile" type="button" role="tab"
                                    aria-controls="v-pills-profile" aria-selected="false">Signes Generaux de danger,
                                    Toux, Diarrhée</button>
                                <button class="nav-link mb-1" id="v-GroupName2Div-tab" data-bs-toggle="pill"
                                    data-bs-target="#v-GroupName2Div" type="button" role="tab"
                                    aria-controls="v-GroupName2Div" aria-selected="false">Fievre, Problemes
                                    d'oreille</button>
                                <button class="nav-link mb-1" id="v-pills-settings-tab" data-bs-toggle="pill"
                                    data-bs-target="#v-pills-settings" type="button" role="tab"
                                    aria-controls="v-pills-settings" aria-selected="false">Anemie, Etat Nutritionnel,
                                    Infection à VIH</button>
                                <button class="nav-link mb-1" id="v-pills-settings-tab" data-bs-toggle="pill"
                                    data-bs-target="#v-pills-settings-tb" type="button" role="tab"
                                    aria-controls="v-pills-settings" aria-selected="false">Risque de TB, Etat vaccinal,
                                    Vitamine A et Déparasitage</button>
                                <button class="nav-link mb-1" id="v-pills-settings-tab" data-bs-toggle="pill"
                                    data-bs-target="#v-pills-settings-ev" type="button" role="tab"
                                    aria-controls="v-pills-settings" aria-selected="false">Evaluer l'alimentation,
                                    Autres problemes</button>
                                <button class="nav-link mb-1" id="v-pills-settings-tab-co" data-bs-toggle="pill"
                                    data-bs-target="#v-pills-settings-co" type="button" role="tab"
                                    aria-controls="v-pills-settings" aria-selected="false">Conseils à la mère, Quand
                                    revenir immédiatement</button>
                                <button class="nav-link mb-1" id="v-pills-settings-tab-sui" data-bs-toggle="pill"
                                    data-bs-target="#v-pills-settings-sui" type="button" role="tab"
                                    aria-controls="v-pills-settings" aria-selected="false">SUIVI, Nom, Prenom et
                                    Signature</button>
                                <button class="nav-link mb-1" id="v-pills-settings-tab-au" data-bs-toggle="pill"
                                    data-bs-target="#v-pills-settings-au" type="button" role="tab"
                                    aria-controls="v-pills-settings" aria-selected="false">Resultat Outcome</button>
                                <div class="nav-link mb-1">dddddddddddddd</div>
                                <button class="nav-link mb-1" id="v-pills-settings-tab" data-bs-toggle="pill"
                                    data-bs-target="#v-pills-settings" type="button" role="tab"
                                    aria-controls="v-pills-settings" aria-selected="false">
                                    Statut d'enregistrement,Etat Gravidique <br>
                                    Resultat Ex Parasitologique (TDR ou GE)
                                </button>
                                <div class="nav-link mb-1">dddddddddddddd</div>

                                <button class="nav-link mb-1 bg-success" id="v-pills-settings-tab" data-bs-toggle="pill"
                                    data-bs-target="#v-pills-settings" type="button" role="tab"
                                    aria-controls="v-pills-settings" aria-selected="false">Historique</button>
                            </div>
                            <div class="tab-content ml-5" id="v-pills-tabContent">
                                <div class="tab-pane fade show mr-4 active" id="v-pills-home" role="tabpanel"
                                    aria-labelledby="v-pills-home-tab">
                                    <?php
                                    require_once __DIR__ . '/sections/tabs-consult.php';
                                    ?>
                                </div>
                                <div class="tab-pane fade" id="v-pills-profile" role="tabpanel"
                                    aria-labelledby="v-pills-profile-tab">
                                    <section class="questions">
                                        <div class="row">
                                            <div class="col-md-4">

                                                <details class="w-30 float-start">
                                                    <summary class="fw-bold">Signes Generaux de danger</summary>
                                                    <table class="table table-bordered table-sm mt-3">
                                                        <tr>
                                                            <td>
                                                                <?= check_box($link, 1, '', $code, $date); ?>
                                                                <label for="Signes1"> Incapable de boire ou de prendre
                                                                    le sein</label><br>

                                                                <input type="checkbox" id="pcm2" name="pcmi2" value=2
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php if (mysqli_num_rows(mysqli_query($link, "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=2")) > 0) echo 'checked'; ?>>
                                                                <label for="Signes2"> Vomit tout</label><br>

                                                                <input type="checkbox" id="pcm3" name="pcmi3" value="3"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php if (mysqli_num_rows(mysqli_query($link, "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=3")) > 0) echo 'checked'; ?>>
                                                                <label for="Signes3"> Antécédents de convulsions au
                                                                    cours de la maladie actuelle</label><br>

                                                                <input type="checkbox" id="pcm4" name="pcmi4" value="4"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php if (mysqli_num_rows(mysqli_query($link, "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=4")) > 0) echo 'checked'; ?>>
                                                                <label for="Signes4">
                                                                    Léthargique/inconscient</label><br>

                                                                <input type="checkbox" id="pcm5" name="pcmi5" value="5"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php if (mysqli_num_rows(mysqli_query($link, "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=5")) > 0) echo 'checked'; ?>>
                                                                <label for="Signes5"> Convulsions actuelles</label><br>
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td>
                                                                <label for="Signes6">Signes de danger
                                                                    présent</label><br>
                                                                <div class="form-check form-check-inline">
                                                                    <input class="form-check-input" type="radio"
                                                                        id="pcm6_yes" name="pcmi6" value="6"
                                                                        onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                        <?php if (mysqli_num_rows(mysqli_query($link, "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=6")) > 0) echo 'checked'; ?>>
                                                                    <label class="form-check-label"
                                                                        for="pcm6_yes">Oui</label>
                                                                </div>
                                                                <div class="form-check form-check-inline">
                                                                    <input class="form-check-input" type="radio"
                                                                        id="pcm6_no" name="pcmi6" value="6"
                                                                        onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)">
                                                                    <label class="form-check-label"
                                                                        for="pcm6_no">Non</label>
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    </table>
                                                </details>
                                            </div>
                                            <div class="col-md-4">

                                                <details class="w-35 float-start">
                                                    <summary class="fw-bold">Toux et/ou Difficultés Respiratoires
                                                    </summary>
                                                    <table class="table table-bordered table-sm mt-3">
                                                        <tr>
                                                            <td>
                                                                <div class="form-check form-check-inline">
                                                                    <input class="form-check-input" type="radio"
                                                                        id="pcm7_yes" name="pcmi7" value="7"
                                                                        onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                        <?php if (mysqli_num_rows(mysqli_query($link, "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=7")) > 0) echo 'checked'; ?>>
                                                                    <label class="form-check-label"
                                                                        for="pcm7_yes">Oui</label>
                                                                </div>
                                                                <div class="form-check form-check-inline">
                                                                    <input class="form-check-input" type="radio"
                                                                        id="pcm7_no" name="pcmi7" value="7"
                                                                        onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)">
                                                                    <label class="form-check-label"
                                                                        for="pcm7_no">Non</label>
                                                                </div><br>

                                                                <input class="form-control d-inline w-auto" type="text"
                                                                    id="pcm8" name="8" placeholder="Jours"
                                                                    onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php if ($row = mysqli_fetch_assoc(mysqli_query($link, "SELECT value FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=8"))) echo 'value="' . $row['value'] . '"'; ?>>

                                                                <input class="form-control d-inline w-auto" type="text"
                                                                    id="pcm9" name="9" placeholder="Respirations/min"
                                                                    onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php if ($row = mysqli_fetch_assoc(mysqli_query($link, "SELECT value FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=9"))) echo 'value="' . $row['value'] . '"'; ?>>
                                                                <br>

                                                                <div class="form-check">
                                                                    <input class="form-check-input" type="checkbox"
                                                                        id="pcm10" name="pcmi10" value="10"
                                                                        onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                        <?php if (mysqli_num_rows(mysqli_query($link, "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=10")) > 0) echo 'checked'; ?>>
                                                                    <label class="form-check-label"
                                                                        for="pcm10">Respiration rapide</label>
                                                                </div>

                                                                <div class="form-check">
                                                                    <input class="form-check-input" type="checkbox"
                                                                        id="pcm11" name="pcmi11" value="11"
                                                                        onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                        <?php if (mysqli_num_rows(mysqli_query($link, "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=11")) > 0) echo 'checked'; ?>>
                                                                    <label class="form-check-label" for="pcm11">Tirage
                                                                        sous-costal</label>
                                                                </div>

                                                                <div class="form-check">
                                                                    <input class="form-check-input" type="checkbox"
                                                                        id="pcm12" name="pcmi12" value="12"
                                                                        onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                        <?php if (mysqli_num_rows(mysqli_query($link, "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=12")) > 0) echo 'checked'; ?>>
                                                                    <label class="form-check-label"
                                                                        for="pcm12">Stridor</label>
                                                                </div>
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td>
                                                                <div class="form-check">
                                                                    <input class="form-check-input" type="checkbox"
                                                                        id="pcm13" name="pcmi13" value="13"
                                                                        onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                        <?php if (mysqli_num_rows(mysqli_query($link, "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=13")) > 0) echo 'checked'; ?>>
                                                                    <label class="form-check-label"
                                                                        for="pcm13">Pneumonie Grave ou Maladie très
                                                                        grave</label>
                                                                </div>

                                                                <div class="form-check">
                                                                    <input class="form-check-input" type="checkbox"
                                                                        id="pcm14" name="pcmi14" value="14"
                                                                        onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                        <?php if (mysqli_num_rows(mysqli_query($link, "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=14")) > 0) echo 'checked'; ?>>
                                                                    <label class="form-check-label"
                                                                        for="pcm14">Pneumonie</label>
                                                                </div>

                                                                <div class="form-check">
                                                                    <input class="form-check-input" type="checkbox"
                                                                        id="pcm15" name="pcmi15" value="15"
                                                                        onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                        <?php if (mysqli_num_rows(mysqli_query($link, "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=15")) > 0) echo 'checked'; ?>>
                                                                    <label class="form-check-label" for="pcm15">Pas de
                                                                        pneumonie: Toux ou Rhume</label>
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    </table>
                                                </details>
                                            </div>
                                            <div class="col-md-4">
                                                <details class="w-35 float-start" style=" float: left;">
                                                    <summary class="fw-bold">Diarrhée</summary>
                                                    <div class="p-3 border rounded bg-light">
                                                        <table class="table table-bordered table-sm text-start">
                                                            <tr>
                                                                <td>
                                                                    <div class="form-check form-check-inline">
                                                                        <input class="form-check-input" type="radio"
                                                                            id="pcm16_yes" name="pcmi16" value="16">
                                                                        <label class="form-check-label"
                                                                            for="pcm16_yes">Oui</label>
                                                                    </div>
                                                                    <div class="form-check form-check-inline">
                                                                        <input class="form-check-input" type="radio"
                                                                            id="pcm16_no" name="pcmi16" value="16">
                                                                        <label class="form-check-label"
                                                                            for="pcm16_no">No</label>
                                                                    </div>
                                                                    <br>
                                                                    <input type="text"
                                                                        class="form-control w-50 d-inline" id="pcm216"
                                                                        name="216" placeholder="Jours">
                                                                    <br>
                                                                    <div class="form-check">
                                                                        <input class="form-check-input" type="checkbox"
                                                                            id="pcm17" name="pcmi17" value="17">
                                                                        <label class="form-check-label"
                                                                            for="pcm17">Diarrhée durant 14 jours</label>
                                                                    </div>
                                                                    <div class="form-check">
                                                                        <input class="form-check-input" type="checkbox"
                                                                            id="pcm18" name="pcmi18" value="18">
                                                                        <label class="form-check-label" for="pcm18">Sang
                                                                            dans les selles</label>
                                                                    </div>
                                                                    <div class="form-check">
                                                                        <input class="form-check-input" type="checkbox"
                                                                            id="pcm19" name="pcmi19" value="19">
                                                                        <label class="form-check-label"
                                                                            for="pcm19">Léthargique /
                                                                            inconscient</label>
                                                                    </div>
                                                                    <div class="form-check">
                                                                        <input class="form-check-input" type="checkbox"
                                                                            id="pcm20" name="pcmi20" value="20">
                                                                        <label class="form-check-label"
                                                                            for="pcm20">Agité / Irritable</label>
                                                                    </div>
                                                                    <div class="form-check">
                                                                        <input class="form-check-input" type="checkbox"
                                                                            id="pcm21" name="pcmi21" value="21">
                                                                        <label class="form-check-label" for="pcm21">Yeux
                                                                            enfoncés</label>
                                                                    </div>
                                                                    <div class="form-check">
                                                                        <input class="form-check-input" type="checkbox"
                                                                            id="pcm22" name="pcmi22" value="22">
                                                                        <label class="form-check-label" for="pcm22">Boit
                                                                            avidement</label>
                                                                    </div>
                                                                    <div class="form-check">
                                                                        <input class="form-check-input" type="checkbox"
                                                                            id="pcm23" name="pcmi23" value="23">
                                                                        <label class="form-check-label"
                                                                            for="pcm23">Incapable de boire ou boit
                                                                            difficilement</label>
                                                                    </div>
                                                                    <div class="form-check">
                                                                        <input class="form-check-input" type="checkbox"
                                                                            id="pcm24" name="pcmi24" value="24">
                                                                        <label class="form-check-label" for="pcm24">Pli
                                                                            cutané s'efface lentement</label>
                                                                    </div>
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td>
                                                                    <div class="form-check">
                                                                        <input class="form-check-input" type="checkbox"
                                                                            id="pcm26" name="pcmi26" value="26">
                                                                        <label class="form-check-label"
                                                                            for="pcm26">Déshydratation sévère</label>
                                                                    </div>
                                                                    <div class="form-check">
                                                                        <input class="form-check-input" type="checkbox"
                                                                            id="pcm27" name="pcmi27" value="27">
                                                                        <label class="form-check-label"
                                                                            for="pcm27">Signes évidents de
                                                                            déshydratation</label>
                                                                    </div>
                                                                    <div class="form-check">
                                                                        <input class="form-check-input" type="checkbox"
                                                                            id="pcm28" name="pcmi28" value="28">
                                                                        <label class="form-check-label" for="pcm28">Pas
                                                                            de déshydratation</label>
                                                                    </div>
                                                                    <div class="form-check">
                                                                        <input class="form-check-input" type="checkbox"
                                                                            id="pcm29" name="pcmi29" value="29">
                                                                        <label class="form-check-label"
                                                                            for="pcm29">Diarrhée persistante
                                                                            sévère</label>
                                                                    </div>
                                                                    <div class="form-check">
                                                                        <input class="form-check-input" type="checkbox"
                                                                            id="pcm30" name="pcmi30" value="30">
                                                                        <label class="form-check-label"
                                                                            for="pcm30">Diarrhée persistante</label>
                                                                    </div>
                                                                    <div class="form-check">
                                                                        <input class="form-check-input" type="checkbox"
                                                                            id="pcm31" name="pcmi31" value="31">
                                                                        <label class="form-check-label"
                                                                            for="pcm31">Diarrhée sanglante</label>
                                                                    </div>
                                                                </td>
                                                            </tr>
                                                        </table>
                                                    </div>
                                                </details>
                                            </div>
                                        </div>

                                    </section>
                                </div>
                                <div class="tab-pane fade" id="v-GroupName2Div" role="tabpanel"
                                    aria-labelledby="v-GroupName2Div-tab">
                                    <DIV class="col-md-11"
                                        STYLE="background-color:#FFF; top: 9%; width: 98%; height: 442px; ">
                                        <section class="questions">
                                            <details style="width:72%;float:left;">
                                                <summary>Fievre</summary>
                                                <table style="font-size:13px; margin:15px;" width="94%" border="1"
                                                    cellspacing="0" cellpadding="0">
                                                    <tr bgcolor="#E5E5E5">
                                                        <td scope="col" colspan="2">
                                                            <input type="radio" style="float:left;margin-left:0px;"
                                                                id="pcm32" name="pcm32" value="32"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=32";
                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                              echo 'checked';
                                                                                                                                                            }
                                                                                                                                                            ?>>
                                                            <label for="Signes3" style="float:left;margin-left:5px;">
                                                                Oui</label>
                                                            <label for="Signes3"
                                                                style="float:left;margin-left:5px; left:24px;">
                                                                &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                                                                &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                                                                <input type="text" size="3" id="pcm33" name="33"
                                                                    onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=33";
                                                                                                                                                                $retval_select = mysqli_query($link, $select);
                                                                                                                                                                if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                  while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
                                                                                                                                                                    echo 'value="' . $rowselect['value'] . '"';
                                                                                                                                                                  }
                                                                                                                                                                }
                                                                                                                                                                ?> />Jours
                                                                &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                                                                &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                                                            </label>
                                                            <input type="radio" style="float:left;margin-left:5px;"
                                                                id="pcm32" name="pcm32" value="32"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)">
                                                            <label for="Signes3" style="float:left;margin-left:5px;">
                                                                No</label>
                                                        </td>
                                                    </tr>
                                                    <tr bgcolor="#FFF">
                                                        <td scope="col">
                                                            <input type="checkbox" id="pcm34" name="pcmi34" value="34"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=34";
                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                              echo 'checked';
                                                                                                                                                            }
                                                                                                                                                            ?>>
                                                            <label for="Signes1"> Fièvre depuis 7 jours <br> et présente
                                                                tous les
                                                                jours</label><br>
                                                            <input type="checkbox" id="pcm35" name="pcmi35" value="35"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=35";
                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                              echo 'checked';
                                                                                                                                                            }
                                                                                                                                                            ?>>
                                                            <label for="Signes2"> Diarrhée modérée</label><br>
                                                            <input type="checkbox" id="pcm36" name="pcmi36" value="36"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=36";
                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                              echo 'checked';
                                                                                                                                                            }
                                                                                                                                                            ?>>
                                                            <label for="Signes3"> Vomissements mineurs</label><br>
                                                            <input type="checkbox" id="pcm37" name="pcmi37" value="37"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=37";
                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                              echo 'checked';
                                                                                                                                                            }
                                                                                                                                                            ?>>
                                                            <label for="Signes4"> Raideur de la nuque</label><br><br>
                                                            <!-- =================GE et TDR ==========================-->
                                                            <input type="checkbox" id="pcm38" name="pcmi38" value="38"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=38";
                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                              echo 'checked';
                                                                                                                                                            }
                                                                                                                                                            ?>>
                                                            <label for="pcmi38"> - Résultats de GE </label><br
                                                                style="float:left;margin-left:5px;">
                                                            <input type="radio" id="pcm398" name="pcmi398" value="398"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=398";
                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                              echo 'checked';
                                                                                                                                                            }
                                                                                                                                                            ?>>
                                                            <label for="Signes5"> Positif(+)</label>&nbsp;&nbsp;
                                                            <input type="radio" id="pcm398" name="pcmi398" value="398"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)">
                                                            <label for="Signes5"> Negatif(-)</label><br>

                                                            <!--============= GE yiyongereyemo ======================-->

                                                            <input type="checkbox" id="pcm401" name="pcmi401"
                                                                value="401"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=401";
                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                              echo 'checked';
                                                                                                                                                            }
                                                                                                                                                            ?>>
                                                            <label for="pcmi397"> - Résultats de TDR</label><br
                                                                style="float:left;margin-left:5px;">
                                                            <input type="radio" id="pcm399" name="pcmi399" value="399"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=399";
                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                              echo 'checked';
                                                                                                                                                            }
                                                                                                                                                            ?>>
                                                            <label for="Signes5"> Positif(+)</label>&nbsp;&nbsp;
                                                            <input type="radio" id="pcm399" name="pcmi399" value="399"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)">
                                                            <label for="Signes5"> Negatif(-)</label><br>

                                                            <!-- <b>Other Exams:</b><br>
												<input type="text" size="20" id="pcm402" name="402" onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,true)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=402";
                                                                                                                                                                                                                                $retval_select = mysqli_query($link, $select);
                                                                                                                                                                                                                                if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                                                                                    while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
                                                                                                                                                                                                                                        echo 'value="' . $rowselect['comment'] . '"';
                                                                                                                                                                                                                                    }
                                                                                                                                                                                                                                }
                                                                                                                                                                                                                                ?> /> -->
                                                            <!-- ============================================================== -->
                                                        </td>
                                                        <td scope="col">
                                                            <input type="checkbox" id="pcm44" name="pcmi44" value="44"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=44";
                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                              echo 'checked';
                                                                                                                                                            }
                                                                                                                                                            ?>>
                                                            <label for="Signes1"> Antécédents de rougeole au <br> cours
                                                                des 3 derniers
                                                                mois</label><br>
                                                            <input type="checkbox" id="pcm45" name="pcmi45" value="45"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=45";
                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                              echo 'checked';
                                                                                                                                                            }
                                                                                                                                                            ?>>
                                                            <label for="Signes2"> Eruption géneralisée <br> et un des
                                                                signes
                                                                suivats:</label><br>
                                                            <div style="margin-left:30px;">
                                                                <input type="checkbox" id="pcm46" name="pcmi46"
                                                                    value="46"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=46";
                                                                                                                                                              $retval_select = mysqli_query($link, $select);
                                                                                                                                                              if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                echo 'checked';
                                                                                                                                                              }
                                                                                                                                                              ?>>
                                                                <label for="Signes3"> toux</label><br>
                                                                <input type="checkbox" id="pcm47" name="pcmi47"
                                                                    value="47"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=47";
                                                                                                                                                              $retval_select = mysqli_query($link, $select);
                                                                                                                                                              if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                echo 'checked';
                                                                                                                                                              }
                                                                                                                                                              ?>>
                                                                <label for="Signes4"> yeux rouges</label><br>
                                                                <input type="checkbox" id="pcm48" name="pcmi48"
                                                                    value="48"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=48";
                                                                                                                                                              $retval_select = mysqli_query($link, $select);
                                                                                                                                                              if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                echo 'checked';
                                                                                                                                                              }
                                                                                                                                                              ?>>
                                                                <label for="Signes5"> écoulement nasal</label><br>
                                                            </div>
                                                            <label for="Signes5"
                                                                style="float:left;margin-left:5px;"><b>Rougeole?</b></label>
                                                            <input type="radio" style="float:left;margin-left:5px;"
                                                                id="pcm49" name="pcmi49" value="49"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=49";
                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                              echo 'checked';
                                                                                                                                                            }
                                                                                                                                                            ?>>
                                                            <label for="Signes3" style="float:left;margin-left:0px;">
                                                                Oui&nbsp;</label>
                                                            <input type="radio" style="float:left;margin-left:5px;"
                                                                id="pcm49" name="pcmi49" value="49"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)">
                                                            <label for="Signes3"> No</label> <br>
                                                            <input type="checkbox" id="pcm50" name="pcmi50" value="50"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=50";
                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                              echo 'checked';
                                                                                                                                                            }
                                                                                                                                                            ?>>
                                                            <label for="Signes5"> Ulcerations dans la bouche
                                                            </label><br>
                                                            <label for="Signes5"> Si ulcérations: </label><br>
                                                            <input type="checkbox" id="pcm51" name="pcmi51" value="51"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=51";
                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                              echo 'checked';
                                                                                                                                                            }
                                                                                                                                                            ?>>
                                                            <label for="Signes5"> profondes et/ou étendues?</label><br>
                                                            <input type="checkbox" id="pcm52" name="pcmi52" value="52"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=52";
                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                              echo 'checked';
                                                                                                                                                            }
                                                                                                                                                            ?>>
                                                            <label for="Signes5"> Opacités de la cornée</label><br>
                                                            <input type="checkbox" id="pcm53" name="pcmi53" value="53"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=53";
                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                              echo 'checked';
                                                                                                                                                            }
                                                                                                                                                            ?>>
                                                            <label for="Signes5"> Pus aux yeux</label><br>
                                                        </td>
                                                    </tr>
                                                    <tr bgcolor="#FEFEFE">
                                                        <td scope="col">
                                                            <input type="checkbox" id="pcm39" name="pcmi39" value="39"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=39";
                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                              echo 'checked';
                                                                                                                                                            }
                                                                                                                                                            ?>>
                                                            <label for="Signes1"> Paludisme Grave</label><br>
                                                            <input type="checkbox" id="pcm40" name="pcmi40" value="40"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=40";
                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                              echo 'checked';
                                                                                                                                                            }
                                                                                                                                                            ?>>
                                                            <label for="Signes2"> Maladie fébrile très Grave</label><br>
                                                            <input type="checkbox" id="pcm41" name="pcmi41" value="41"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=41";
                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                              echo 'checked';
                                                                                                                                                            }
                                                                                                                                                            ?>>
                                                            <label for="Signes3"> Paludisme simple avec <br>Troubles
                                                                digestifs
                                                                mineurs</label><br>
                                                            <input type="checkbox" id="pcm42" name="pcmi42" value="42"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=42";
                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                              echo 'checked';
                                                                                                                                                            }
                                                                                                                                                            ?>>
                                                            <label for="Signes4"> Paludisme simple</label><br>
                                                            <input type="checkbox" id="pcm43" name="pcmi43" value="43"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=43";
                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                              echo 'checked';
                                                                                                                                                            }
                                                                                                                                                            ?>>
                                                            <label for="Signes5"> Paludisme peu probable </label><br>
                                                        </td>
                                                        <td scope="col">
                                                            <input type="checkbox" id="pcm54" name="pcmi54" value="54"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=54";
                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                              echo 'checked';
                                                                                                                                                            }
                                                                                                                                                            ?>>
                                                            <label for="Signes1"> Rougeole grave et
                                                                compliquée</label><br>
                                                            <input type="checkbox" id="pcm55" name="pcmi55" value="55"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=55";
                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                              echo 'checked';
                                                                                                                                                            }
                                                                                                                                                            ?>>
                                                            <label for="Signes2"> Rougeole avec complications <br> aux
                                                                yeux et/ou à la
                                                                Bouche</label><br>
                                                            <input type="checkbox" id="pcm56" name="pcmi56" value="56"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=56";
                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                              echo 'checked';
                                                                                                                                                            }
                                                                                                                                                            ?>>
                                                            <label for="Signes3"> Rougeole</label><br>
                                                        </td>
                                                    </tr>
                                                </table>
                                            </details>
                                            <details style="width:28%;float:left;">
                                                <summary>Problemes d'oreille</summary>
                                                <table style="font-size:13px; margin:15px;" width="94%" border="1"
                                                    cellspacing="0" cellpadding="0">
                                                    <tr bgcolor="#FFF">
                                                        <td scope="col">
                                                            <input type="radio" style="float:left;margin-left:0px;"
                                                                id="pcm57" name="pcmi57" value="57"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=57";
                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                              echo 'checked';
                                                                                                                                                            }
                                                                                                                                                            ?>>
                                                            <label for="Signes3" style="float:left;margin-left:5px;">
                                                                Oui&nbsp;</label>
                                                            <input type="radio" style="float:left;margin-left:5px;"
                                                                id="pcm57" name="pcmi57" value="57"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)">
                                                            <label for="Signes3"> &nbsp;No</label> <br>
                                                            <input type="checkbox" id="pcm58" name="pcm58" value="58"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=58";
                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                              echo 'checked';
                                                                                                                                                            }
                                                                                                                                                            ?>>
                                                            <label for="Signes2"> Douleur d'oreille</label><br>
                                                            <input type="checkbox" id="pcm59" name="pcmi59" value="59"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=59";
                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                              echo 'checked';
                                                                                                                                                            }
                                                                                                                                                            ?>>
                                                            <label for="Signes3"> Ecoulement d'oreille depuis</label>
                                                            <label for="Signes3"> <input type="text" size="3" id="pcm60"
                                                                    name="60"
                                                                    onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=60";
                                                                                                                                                                $retval_select = mysqli_query($link, $select);
                                                                                                                                                                if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                  while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
                                                                                                                                                                    echo 'value="' . $rowselect['value'] . '"';
                                                                                                                                                                  }
                                                                                                                                                                }
                                                                                                                                                                ?> />&nbsp;jours</label><br>
                                                            <input type="checkbox" id="pcm61" name="pcmi61" value="61"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=61";
                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                              echo 'checked';
                                                                                                                                                            }
                                                                                                                                                            ?>>
                                                            <label for="Signes4"> Douleur à la pression du
                                                                tragus</label><br>
                                                            <input type="checkbox" id="pcm62" name="pcmi62" value="62"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=62";
                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                              echo 'checked';
                                                                                                                                                            }
                                                                                                                                                            ?>>
                                                            <label for="Signes5"> Gonflement douloureux derrière
                                                                l'oreille</label><br>
                                                        </td>
                                                    </tr>
                                                    <tr bgcolor="#FEFEFE">
                                                        <td scope="col">
                                                            <input type="checkbox" id="pcm63" name="pcmi63" value="63"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=63";
                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                              echo 'checked';
                                                                                                                                                            }
                                                                                                                                                            ?>>
                                                            <label for="Signes1"> Mastoïdïte</label><br>
                                                            <input type="checkbox" id="pcm64" name="pcmi64" value="64"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=64";
                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                              echo 'checked';
                                                                                                                                                            }
                                                                                                                                                            ?>>
                                                            <label for="Signes2"> Infection Aigue de
                                                                l'oreille</label><br>
                                                            <input type="checkbox" id="pcm65" name="pcmi65" value="65"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=65";
                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                              echo 'checked';
                                                                                                                                                            }
                                                                                                                                                            ?>>
                                                            <label for="Signes3"> Infection chronique de
                                                                l'oreille</label><br>
                                                            <input type="checkbox" id="pcm66" name="pcmi66" value="66"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=66";
                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                              echo 'checked';
                                                                                                                                                            }
                                                                                                                                                            ?>>
                                                            <label for="Signes4"> Pas d'infection d'oreille</label><br>
                                                        </td>
                                                    </tr>
                                                </table>
                                            </details>
                                        </section>
                                    </DIV>
                                </div>
                                <div class="tab-pane fade" id="v-pills-settings" role="tabpanel"
                                    aria-labelledby="v-pills-settings-tab">
                                    <section class="questions">

                                        <div class="row">
                                            <div class="col-md-4">
                                                <details>
                                                    <summary>Anémie</summary>
                                                    <table class="table table-bordered small mt-2">
                                                        <tr>
                                                            <td>
                                                                <label for="Signes2">Pâleur palmaire</label><br>

                                                                <input type="checkbox" id="pcm67" name="pcmi67"
                                                                    value="67"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=67";
                                                                                                                                                              $retval_select = mysqli_query($link, $select);
                                                                                                                                                              if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                echo 'checked';
                                                                                                                                                              } ?>>
                                                                <label for="Signes2">Sévère</label><br>

                                                                <input type="checkbox" id="pcm68" name="pcmi68"
                                                                    value="68"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=68";
                                                                                                                                                              $retval_select = mysqli_query($link, $select);
                                                                                                                                                              if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                echo 'checked';
                                                                                                                                                              } ?>>
                                                                <label for="Signes3">Légère</label><br>

                                                                <input type="checkbox" id="pcm69" name="pcmi69"
                                                                    value="69"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=69";
                                                                                                                                                              $retval_select = mysqli_query($link, $select);
                                                                                                                                                              if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                echo 'checked';
                                                                                                                                                              } ?>>
                                                                <label for="Signes4">Absente (Pas de pâleur)</label><br>
                                                            </td>
                                                        </tr>

                                                        <tr>
                                                            <td>
                                                                <input type="checkbox" id="pcm70" name="pcmi70"
                                                                    value="70"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=70";
                                                                                                                                                              $retval_select = mysqli_query($link, $select);
                                                                                                                                                              if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                echo 'checked';
                                                                                                                                                              } ?>>
                                                                <label for="Signes1">Anémie sévère</label><br>

                                                                <input type="checkbox" id="pcm71" name="pcmi71"
                                                                    value="71"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=71";
                                                                                                                                                              $retval_select = mysqli_query($link, $select);
                                                                                                                                                              if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                echo 'checked';
                                                                                                                                                              } ?>>
                                                                <label for="Signes2">Anémie Légère</label><br>

                                                                <input type="checkbox" id="pcm72" name="pcmi72"
                                                                    value="72"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=72";
                                                                                                                                                              $retval_select = mysqli_query($link, $select);
                                                                                                                                                              if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                echo 'checked';
                                                                                                                                                              } ?>>
                                                                <label for="Signes3">Pas d'anémie</label><br>
                                                            </td>
                                                        </tr>
                                                    </table>
                                                </details>
                                            </div>

                                            <div class="col-md-4">
                                                <details class="border border-gray-300 rounded-lg p-4 shadow-sm">
                                                    <summary class="text-lg font-semibold cursor-pointer">État
                                                        Nutritionnel</summary>
                                                    <div class="mt-4 space-y-4">
                                                        <div class="space-y-2">
                                                            <label class="block font-medium">Œdème des deux
                                                                pieds?</label>
                                                            <label class="inline-flex items-center">
                                                                <input type="radio" name="oedeme"
                                                                    class="form-radio text-blue-500" value="oui"> Oui
                                                            </label>
                                                            <label class="inline-flex items-center">
                                                                <input type="radio" name="oedeme"
                                                                    class="form-radio text-blue-500" value="non"> Non
                                                            </label>
                                                        </div>

                                                        <div class="space-y-2">
                                                            <label class="block font-medium">Signe de gravité?</label>
                                                            <label class="inline-flex items-center">
                                                                <input type="radio" name="signe_gravite"
                                                                    class="form-radio text-blue-500" value="oui"> Oui
                                                            </label>
                                                            <label class="inline-flex items-center">
                                                                <input type="radio" name="signe_gravite"
                                                                    class="form-radio text-blue-500" value="non"> Non
                                                            </label>
                                                        </div>

                                                        <div>
                                                            <label class="block font-medium">MUAC (en mm)</label>
                                                            <input type="number" class="border p-2 w-full rounded-md"
                                                                placeholder="Entrez la valeur">
                                                        </div>

                                                        <div>
                                                            <label class="block font-medium">Indices
                                                                Nutritionnels</label>
                                                            <table
                                                                class="w-full border-collapse border border-gray-300 text-sm">
                                                                <thead class="bg-gray-100">
                                                                    <tr>
                                                                        <th class="border px-2 py-1">SD</th>
                                                                        <th class="border px-2 py-1">P/T</th>
                                                                        <th class="border px-2 py-1">T/A</th>
                                                                        <th class="border px-2 py-1">P/A</th>
                                                                    </tr>
                                                                </thead>
                                                                <tbody>
                                                                    <tr>
                                                                        <td class="border px-2 py-1">≤ -3</td>
                                                                        <td class="border px-2 py-1"><input
                                                                                type="checkbox"></td>
                                                                        <td class="border px-2 py-1"><input
                                                                                type="checkbox"></td>
                                                                        <td class="border px-2 py-1"><input
                                                                                type="checkbox"></td>
                                                                    </tr>
                                                                    <tr>
                                                                        <td class="border px-2 py-1">Entre -2 et -3</td>
                                                                        <td class="border px-2 py-1"><input
                                                                                type="checkbox"></td>
                                                                        <td class="border px-2 py-1"><input
                                                                                type="checkbox"></td>
                                                                        <td class="border px-2 py-1"><input
                                                                                type="checkbox"></td>
                                                                    </tr>
                                                                    <tr>
                                                                        <td class="border px-2 py-1">≥ -2</td>
                                                                        <td class="border px-2 py-1"><input
                                                                                type="checkbox"></td>
                                                                        <td class="border px-2 py-1"><input
                                                                                type="checkbox"></td>
                                                                        <td class="border px-2 py-1"><input
                                                                                type="checkbox"></td>
                                                                    </tr>
                                                                </tbody>
                                                            </table>
                                                        </div>

                                                        <div class="space-y-2">
                                                            <label class="block font-medium">Classification</label>
                                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                                                <label class="flex items-center space-x-2">
                                                                    <input type="checkbox"
                                                                        class="form-checkbox text-red-500">
                                                                    <span>Malnutrition Aigue sévère avec
                                                                        complication</span>
                                                                </label>
                                                                <label class="flex items-center space-x-2">
                                                                    <input type="checkbox"
                                                                        class="form-checkbox text-orange-500">
                                                                    <span>Malnutrition Aigue modérée avec
                                                                        complication</span>
                                                                </label>
                                                                <label class="flex items-center space-x-2">
                                                                    <input type="checkbox"
                                                                        class="form-checkbox text-red-500">
                                                                    <span>Malnutrition Aigue sévère sans
                                                                        complication</span>
                                                                </label>
                                                                <label class="flex items-center space-x-2">
                                                                    <input type="checkbox"
                                                                        class="form-checkbox text-orange-500">
                                                                    <span>Malnutrition Aigue modérée sans
                                                                        complication</span>
                                                                </label>
                                                                <label class="flex items-center space-x-2">
                                                                    <input type="checkbox"
                                                                        class="form-checkbox text-yellow-500">
                                                                    <span>Malnutrition chronique sévère</span>
                                                                </label>
                                                                <label class="flex items-center space-x-2">
                                                                    <input type="checkbox"
                                                                        class="form-checkbox text-yellow-500">
                                                                    <span>Malnutrition chronique modérée</span>
                                                                </label>
                                                                <label class="flex items-center space-x-2">
                                                                    <input type="checkbox"
                                                                        class="form-checkbox text-green-500"> <span>Pas
                                                                        de Malnutrition</span>
                                                                </label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </details>

                                            </div>
                                            <div class="col-md-4">
                                                <details>
                                                    <summary>Infection à VIH</summary>
                                                    <table style="font-size:13px; margin:5px;" width="98%" border="1"
                                                        cellspacing="0" cellpadding="0">
                                                        <tr bgcolor="#E5E5E5">
                                                            <td scope="col">
                                                                <label for="Signes2"> - Sérologie de
                                                                    l'enfant:</label><br>
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm92"
                                                                    name="pcmi92" value="92"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=92";
                                                                                                                                                              $retval_select = mysqli_query($link, $select);
                                                                                                                                                              if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                echo 'checked';
                                                                                                                                                              }
                                                                                                                                                              ?>>
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:5px;">
                                                                    (+)&nbsp;</label>
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm93"
                                                                    name="pcmi93" value="93"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=93";
                                                                                                                                                              $retval_select = mysqli_query($link, $select);
                                                                                                                                                              if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                echo 'checked';
                                                                                                                                                              }
                                                                                                                                                              ?>>
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:5px;"> (-)</label>
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm94"
                                                                    name="pcmi94" value="94"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=94";
                                                                                                                                                              $retval_select = mysqli_query($link, $select);
                                                                                                                                                              if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                echo 'checked';
                                                                                                                                                              }
                                                                                                                                                              ?>>
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:5px;"> Non
                                                                    disponible</label>
                                                                <br> <br>
                                                                <label for="Signes2"> Si positif, enfant à 9
                                                                    mois?</label><br>
                                                                <input type="radio" style="float:left;margin-left:5px;"
                                                                    id="pcm95" name="pcmi95" value="95"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=95";
                                                                                                                                                              $retval_select = mysqli_query($link, $select);
                                                                                                                                                              if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                echo 'checked';
                                                                                                                                                              }
                                                                                                                                                              ?>>
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:3px;">
                                                                    Oui&nbsp;</label>
                                                                <input type="radio" style="float:left;margin-left:5px;"
                                                                    id="pcm95" name="pcmi95" value="95"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)">
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:3px;"> No</label> <br>
                                                                <br>
                                                                <label for="Signes2"> Si positif, enfant à 24
                                                                    mois?</label><br>
                                                                <input type="radio" style="float:left;margin-left:5px;"
                                                                    id="pcm96" name="pcmi96" value="96"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=96";
                                                                                                                                                              $retval_select = mysqli_query($link, $select);
                                                                                                                                                              if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                echo 'checked';
                                                                                                                                                              }
                                                                                                                                                              ?>>
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:3px;">
                                                                    Oui&nbsp;</label>
                                                                <input type="radio" style="float:left;margin-left:5px;"
                                                                    id="pcm96" name="pcmi96" value="96"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)">
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:3px;"> No</label> <br>
                                                                <br>
                                                                <label for="Signes2"> - PCR à 6 semaines:</label><br>
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm97"
                                                                    name="pcmi97" value="97"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=97";
                                                                                                                                                              $retval_select = mysqli_query($link, $select);
                                                                                                                                                              if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                echo 'checked';
                                                                                                                                                              }
                                                                                                                                                              ?>>
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:5px;">
                                                                    (+)&nbsp;</label>
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm98"
                                                                    name="pcmi98" value="98"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=98";
                                                                                                                                                              $retval_select = mysqli_query($link, $select);
                                                                                                                                                              if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                echo 'checked';
                                                                                                                                                              }
                                                                                                                                                              ?>>
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:5px;"> (-)</label>
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm99"
                                                                    name="pcmi99" value="99"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=99";
                                                                                                                                                              $retval_select = mysqli_query($link, $select);
                                                                                                                                                              if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                echo 'checked';
                                                                                                                                                              }
                                                                                                                                                              ?>>
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:5px;"> Non
                                                                    disponible</label>
                                                                <br> <br>
                                                                <label for="Signes2"> - PCR de confirmation:</label><br>
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm100"
                                                                    name="pcmi100" value="100"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=100";
                                                                                                                                                              $retval_select = mysqli_query($link, $select);
                                                                                                                                                              if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                echo 'checked';
                                                                                                                                                              }

                                                                                                                                                              ?>>
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:5px;">
                                                                    (+)&nbsp;</label>
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm101"
                                                                    name="pcmi101" value="101"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=101";
                                                                                                                                                              $retval_select = mysqli_query($link, $select);
                                                                                                                                                              if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                echo 'checked';
                                                                                                                                                              }
                                                                                                                                                              ?>>
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:5px;"> (-)</label>
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm102"
                                                                    name="pcmi102" value="102"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=102";
                                                                                                                                                              $retval_select = mysqli_query($link, $select);
                                                                                                                                                              if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                echo 'checked';
                                                                                                                                                              }
                                                                                                                                                              ?>>
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:5px;"> Non
                                                                    disponible</label>
                                                                <br> <br>



                                                            </td>
                                                            <td>
                                                                <label for="Signes2">- Sérologie de la mère:</label><br>
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm103"
                                                                    name="pcmi103" value="103"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=103";
                                                                                                                                                              $retval_select = mysqli_query($link, $select);
                                                                                                                                                              if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                echo 'checked';
                                                                                                                                                              }
                                                                                                                                                              ?>>
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:5px;">
                                                                    (+)&nbsp;</label>
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm104"
                                                                    name="pcmi104" value="104"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=104";
                                                                                                                                                              $retval_select = mysqli_query($link, $select);
                                                                                                                                                              if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                echo 'checked';
                                                                                                                                                              }
                                                                                                                                                              ?>>
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:5px;"> (-)</label>
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm105"
                                                                    name="pcmi105" value="105"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=105";
                                                                                                                                                              $retval_select = mysqli_query($link, $select);
                                                                                                                                                              if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                echo 'checked';
                                                                                                                                                              }
                                                                                                                                                              ?>>
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:5px;"> Non
                                                                    disponible</label>
                                                                <br> <br>
                                                                <label for="Signes2"> - Sérologie du père:</label><br>
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm106"
                                                                    name="pcmi106" value="106"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=106";
                                                                                                                                                              $retval_select = mysqli_query($link, $select);
                                                                                                                                                              if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                echo 'checked';
                                                                                                                                                              }
                                                                                                                                                              ?>>
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:5px;">
                                                                    (+)&nbsp;</label>
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm107"
                                                                    name="pcmi107" value="107"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=107";
                                                                                                                                                              $retval_select = mysqli_query($link, $select);
                                                                                                                                                              if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                echo 'checked';
                                                                                                                                                              }
                                                                                                                                                              ?>>
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:5px;"> (-)</label>
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm108"
                                                                    name="pcmi108" value="108"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=108";
                                                                                                                                                              $retval_select = mysqli_query($link, $select);
                                                                                                                                                              if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                echo 'checked';
                                                                                                                                                              }
                                                                                                                                                              ?>>
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:5px;"> Non
                                                                    disponible</label>
                                                                <br> <br>


                                                                <!--
                                  <label for="Signes3"> <b>Rechercher les signes du VIH symptomatique</b></label> <br> <br>
                                  <input type="checkbox" id="pcm109" name="pcmi109" value="109" onclick="checkthis(this.type,
                                  <?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=109";
                                                                                                                                  $retval_select = mysqli_query($link, $select);
                                                                                                                                  if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                    echo 'checked';
                                                                                                                                  }
                                                                                                                                  ?>>
												<label for="Signes1"> Pneumonie actuelle</label><br>
												<input type="checkbox" id="pcm110" name="pcmi110" value="110" onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=110";
                                                                                                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                                                                                                echo 'checked';
                                                                                                                                                                                                                                            }
                                                                                                                                                                                                                                            ?>>
												<label for="Signes2"> Diarrhée persistante actuelle ou dans les 3 deniers</label><br>
												<input type="checkbox" id="pcm111" name="pcmi111" value="111" onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=111";
                                                                                                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                                                                                                echo 'checked';
                                                                                                                                                                                                                                            }
                                                                                                                                                                                                                                            ?>>
												<label for="Signes3"> Ecoulement d'oreille actuel ou dans le passé</label><br>
												<input type="checkbox" id="pcm112" name="pcmi112" value="112" onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=112";
                                                                                                                                                                                                                  $retval_select = mysqli_query($link, $select);
                                                                                                                                                                                                                  if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                                                                    echo 'checked';
                                                                                                                                                                                                                  }
                                                                                                                                                                                                                  //
                                                                                                                                                                                                                  ?>>
												<label for="Signes4"> Malnutrition</label><br>
												<input type="checkbox" id="pcm113" name="pcmi113" value="113" onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=113";
                                                                                                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                                                                                                echo 'checked';
                                                                                                                                                                                                                                            }
                                                                                                                                                                                                                                            ?>>
												<label for="Signes5"> Tuberculose</label><br>
												<input type="checkbox" id="pcm114" name="pcmi114" value="114" onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=114";
                                                                                                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                                                                                                echo 'checked';
                                                                                                                                                                                                                                            }
                                                                                                                                                                                                                                            ?>>
												<label for="Signes5"> Ganglions sur deux aires ou plus</label><br>
												<input type="checkbox" id="pcm115" name="pcmi115" value="115" onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=115";
                                                                                                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                                                                                                echo 'checked';
                                                                                                                                                                                                                                            }
                                                                                                                                                                                                                                            ?>>
												<label for="Signes5"> Muguet bucal</label><br>
												<input type="checkbox" id="pcm116" name="pcmi116" value="116" onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=116";
                                                                                                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                                                                                                echo 'checked';
                                                                                                                                                                                                                                            }
                                                                                                                                                                                                                                            ?>>
												   <label for="Signes5"> Gonflement des parotides</label><br> -->
                                                            </td>


                                                        </tr>
                                                        <tr bgcolor="#FEFEFE">
                                                            <td scope="col" colspan="2">
                                                                <input type="checkbox" id="pcm117" name="pcmi117"
                                                                    value="117"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=117";
                                                                                                                                                              $retval_select = mysqli_query($link, $select);
                                                                                                                                                              if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                echo 'checked';
                                                                                                                                                              }
                                                                                                                                                              ?>>
                                                                <label for="Signes1"> Infection VIH
                                                                    confirmée</label><br>
                                                                <input type="checkbox" id="pcm118" name="pcmi118"
                                                                    value="118"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=118";
                                                                                                                                                              $retval_select = mysqli_query($link, $select);
                                                                                                                                                              if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                echo 'checked';
                                                                                                                                                              }
                                                                                                                                                              ?>>
                                                                <label for="Signes2"> Infection VIH Possible et/ou
                                                                    exposition au VIH</label><br>
                                                                <input type="checkbox" id="pcm217" name="pcmi217"
                                                                    value="217"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=217";
                                                                                                                                                              $retval_select = mysqli_query($link, $select);
                                                                                                                                                              if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                echo 'checked';
                                                                                                                                                              }
                                                                                                                                                              ?>>
                                                                <label for="Signes2"> Infection VIH probable</label><br>
                                                                <input type="checkbox" id="pcm119" name="pcmi119"
                                                                    value="119"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=119";
                                                                                                                                                              $retval_select = mysqli_query($link, $select);
                                                                                                                                                              if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                echo 'checked';
                                                                                                                                                              }
                                                                                                                                                              ?>>
                                                                <label for="Signes3"> Pas d'infection à VIH</label><br>
                                                            </td>
                                                        </tr>
                                                    </table>
                                                </details>
                                            </div>
                                        </div>

                                    </section>
                                </div>


                                <div class="tab-pane fade" id="v-pills-settings-tb" role="tabpanel"
                                    aria-labelledby="v-pills-settings-tab">
                                    <section class="questions">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <details>
                                                    <summary>Risque de TB</summary>
                                                    <table style="font-size:13px; margin:15px;" width="94%" border="1"
                                                        cellspacing="0" cellpadding="0">
                                                        <tr bgcolor="#FFF">
                                                            <td scope="col">
                                                                <input type="checkbox" id="pcm120" name="pcmi120"
                                                                    value="120"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=120";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes1"> Contact avec TPB+</label><br>
                                                                <input type="checkbox" id="pcm121" name="pcmi121"
                                                                    value="121"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=121";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes2"> Toux depuis 14 jours ou
                                                                    plus</label><br>
                                                                <input type="checkbox" id="pcm122" name="pcmi122"
                                                                    value="122"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=122";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes3"> Fièvre depuis 14 jours ou
                                                                    plus</label><br>
                                                                <input type="checkbox" id="pcm123" name="pcmi123"
                                                                    value="123"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=123";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes4"> Perte de poids ou pas de gain
                                                                    ponderale</label><br>
                                                                <label for="Signes2"
                                                                    style="float:left;margin-left:5px;">
                                                                    <b>Risque de
                                                                        TB:</b></label><br>
                                                                <input type="radio" style="float:left;margin-left:5px;"
                                                                    id="pcm124" name="pcmi124" value="124"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=124";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:3px;">
                                                                    Haut&nbsp;</label>
                                                                <input type="radio" style="float:left;margin-left:5px;"
                                                                    id="pcm124" name="pcmi124" value="124"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)">
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:3px;">
                                                                    Faible</label> <br>
                                                                <br>
                                                                <input type="checkbox" id="pcm125" name="pcmi125"
                                                                    value="125"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=125";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes5"> Toux depuis 14 jours ou plus
                                                                    malgré
                                                                    traitement <br>
                                                                    Amoxicilline pdt 5 jrs</label><br>
                                                                <input type="checkbox" id="pcm126" name="pcmi126"
                                                                    value="126"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=126";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes5"> Fièvre depuis 14 jours ou plus
                                                                    malgré
                                                                    le
                                                                    traitement Amoxy
                                                                    pdt 5 jrs,<br>
                                                                    GE(-) et absence d'autres causes</label><br><br>
                                                                <label for="Signes2"
                                                                    style="float:left;margin-left:5px;"> -
                                                                    Microscopie, Culture
                                                                    ou Genexpert:</label><br>
                                                                <input type="radio" style="float:left;margin-left:5px;"
                                                                    id="pcm127" name="pcmi127" value="127"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=127";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:5px;">
                                                                    (+)</label>
                                                                <input type="radio" style="float:left;margin-left:25px;"
                                                                    id="pcm127" name="pcmi127" value="127"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)">
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:5px;">
                                                                    (-)</label> <br> <br>
                                                            </td>
                                                            <td>
                                                                <label for="Signes2"> - RX Thorax
                                                                    Suggestive:</label><br>
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm128"
                                                                    name="pcmi128" value="128"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=128";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:5px;">
                                                                    Oui&nbsp;</label>
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm129"
                                                                    name="pcmi129" value="129"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=129";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:5px;">
                                                                    Non</label>
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm130"
                                                                    name="pcmi130" value="130"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=130";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:5px;">
                                                                    Non
                                                                    disponible</label>
                                                                <br> <br>
                                                                <label for="Signes2">- IDR</label><br>
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm131"
                                                                    name="pcmi131" value="131"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=131";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:5px;">
                                                                    (+)&nbsp;</label>
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm132"
                                                                    name="pcmi132" value="132"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=132";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:5px;">
                                                                    (-)</label>
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm133"
                                                                    name="pcmi133" value="133"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=133";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:5px;">
                                                                    Non
                                                                    disponible</label>
                                                                <br> <br>
                                                                <label for="Signes2"> - Sérologie VIH</label><br>
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm135"
                                                                    name="pcmi135" value="135"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=135";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:5px;">
                                                                    (+)&nbsp;</label>
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm136"
                                                                    name="pcmi136" value="136"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=136";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:5px;">
                                                                    (-)</label>
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm134"
                                                                    name="pcmi134" value="134"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=134";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:5px;">
                                                                    Non
                                                                    disponible</label>
                                                                <br> <br>
                                                            </td>

                                                        </tr>
                                                        <tr bgcolor="#FEFEFE">
                                                            <td scope="col" colspan="2">
                                                                <input type="checkbox" id="pcm137" name="pcmi137"
                                                                    value="137"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=137";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes1"> TB Pulmonaire Bactériologiquement
                                                                    confirmé</label><br>
                                                                <input type="checkbox" id="pcm138" name="pcmi138"
                                                                    value="138"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=138";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes2"> TB Pulmonaire Cliniquement
                                                                    Diagnostiqué</label><br>
                                                                <input type="checkbox" id="pcm139" name="pcmi139"
                                                                    value="139"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=139";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes3"> Exposition à la TB</label><br>
                                                                <input type="checkbox" id="pcm140" name="pcmi140"
                                                                    value="140"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=140";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes4"> TB Possible</label><br>
                                                                <input type="checkbox" id="pcm141" name="pcmi141"
                                                                    value="141"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=141";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes5"> TB peu Probable</label><br>
                                                            </td>
                                                        </tr>
                                                    </table>
                                                </details>
                                            </div>
                                            <div class="col-md-3">

                                                <details>
                                                    <summary>Etat vaccinal</summary>
                                                    <table style="font-size:13px; margin:15px;" width="94%" border="1"
                                                        cellspacing="0" cellpadding="0">
                                                        <tr bgcolor="#FFF">
                                                            <td scope="col">
                                                                <input type="checkbox" id="pcm142" name="pcmi142"
                                                                    value="142"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=142";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes1"> BCG</label><br>
                                                                <label for="Signes1"> - Polio:</label><br>
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm143"
                                                                    name="pcmi143" value="143"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=143";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes2"
                                                                    style="float:left;margin-left:5px;">
                                                                    0</label>
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm144"
                                                                    name="pcmi144" value="144"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=144";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes2"
                                                                    style="float:left;margin-left:5px;">
                                                                    1</label>
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm145"
                                                                    name="pcmi145" value="145"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=145";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes2"
                                                                    style="float:left;margin-left:5px;">
                                                                    2</label>
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm146"
                                                                    name="pcmi146" value="146"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=146";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes2"
                                                                    style="float:left;margin-left:5px;"> 3
                                                                    +IPV</label><br><br>
                                                                <label for="Signes2"> - Pentavalent:</label><br>
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm147"
                                                                    name="pcmi147" value="147"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=147";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:5px;">
                                                                    1</label>
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm148"
                                                                    name="pcmi148" value="148"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=148";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes4"
                                                                    style="float:left;margin-left:5px;">
                                                                    2</label>
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm149"
                                                                    name="pcmi149" value="149"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=149";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes4"> 3</label><br>
                                                                <label for="Signes2">- Rotavirus:</label><br>
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm150"
                                                                    name="pcmi150" value="150"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=150";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:5px;">
                                                                    1</label>
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm151"
                                                                    name="pcmi151" value="151"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=151";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes4" style="margin-left:5px;">
                                                                    2</label><br>
                                                                <label for="Signes2">- PCV:</label><br>
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm152"
                                                                    name="pcmi152" value="152"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=152";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:5px;">
                                                                    1</label>
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm153"
                                                                    name="pcmi153" value="153"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=153";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes4"
                                                                    style="float:left;margin-left:5px;">
                                                                    2</label>
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm154"
                                                                    name="pcmi154" value="154"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=154";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes5"> 3</label><br><br>
                                                                <label for="Signes2">- Anti Rougeole et
                                                                    Rubéole:</label><br>
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm155"
                                                                    name="pcmi155" value="155"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=155";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:5px;">9
                                                                    mois</label>
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm156"
                                                                    name="pcmi156" value="156"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=156";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes4"> 15 mois</label><br>
                                                            </td>
                                                        </tr>
                                                        <tr bgcolor="#FEFEFE">
                                                            <td scope="col">
                                                                <input type="checkbox" id="pcm157" name="pcmi157"
                                                                    value="157"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=157";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes1"> Vaccins à administrer ce jour:
                                                                    <br>
                                                                    <input type="date" size="10"
                                                                        placeholder="Enter Date (YYYY-MM-DD)"
                                                                        id="pcm158" name="158"
                                                                        onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,true)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=158";
                                                                        $retval_select = mysqli_query($link, $select);
                                                                        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                            while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
                                                                                echo 'value="' . $rowselect['comment'] . '"';
                                                                            }
                                                                        }
                                                                        ?> /></label><br>
                                                            </td>
                                                        </tr>
                                                    </table>
                                                </details>

                                            </div>
                                            <div class="col-md-3">

                                                <details>
                                                    <summary>Vitamine A et Déparasitage</summary>
                                                    <table style="font-size:13px; margin:15px;" width="94%" border="1"
                                                        cellspacing="0" cellpadding="0">
                                                        <tr bgcolor="#FFF">
                                                            <td>
                                                                -Enfant age de 6 derniers mois ou plus?<br><br>
                                                                &nbsp;
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm161"
                                                                    name="pcmi161" value="161"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=161";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:5px;">
                                                                    Oui&nbsp;</label>
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm164"
                                                                    name="pcmi164" value="164"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=164";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:5px;">
                                                                    No</label> <br><br>
                                                                -Vit A reçu au cours <br> des 6 derniers mois<br><br>
                                                                &nbsp;
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm159"
                                                                    name="pcmi159" value="159"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=159";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:5px;">
                                                                    Oui&nbsp;</label>
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm160"
                                                                    name="pcmi160" value="160"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=160";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:5px;">
                                                                    No</label> <br><br>
                                                                <!-- &nbsp;<?= $pcmi->infection161 ?>&nbsp;N/A<br><br> -->
                                                                - Mebendazole/ Albendazole<br> reçu au cours<br><br> des
                                                                6
                                                                derniers mois<br>
                                                                &nbsp;
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm162"
                                                                    name="pcmi162" value="162"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=162";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:5px;">
                                                                    Oui&nbsp;</label>
                                                                <input type="checkbox"
                                                                    style="float:left;margin-left:5px;" id="pcm163"
                                                                    name="pcmi163" value="163"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=163";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:5px;">
                                                                    No</label>
                                                                <!-- &nbsp;<?= $pcmi->infection164 ?>&nbsp;N/A<br><br><br><br><br><br><br><br> -->
                                                            </td>
                                                        </tr>
                                                        <tr bgcolor="#FEFEFE">
                                                            <td scope="col">
                                                                <input type="checkbox" id="pcm165" name="pcmi165"
                                                                    value="165"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=165";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes1"> Vitamine A à administrer ce jour.
                                                                    <br>
                                                                    <input type="date" size="6" placeholder="Enter Date"
                                                                        id="pcm166" name="166"
                                                                        onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,true)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=166";
                                                                        $retval_select = mysqli_query($link, $select);
                                                                        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                            while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
                                                                                echo 'value="' . $rowselect['comment'] . '"';
                                                                            }
                                                                        }
                                                                        ?> /></label><br>
                                                                <input type="checkbox" id="pcm167" name="pcmi167"
                                                                    value="167"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=167";
                                                                    $retval_select = mysqli_query($link, $select);
                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                        echo 'checked';
                                                                    }
                                                                    ?>>
                                                                <label for="Signes2"> Déparasitage à administrer ce
                                                                    jour.
                                                                    <br>
                                                                    <input type="date" size="6" placeholder="Enter Date"
                                                                        id="pcm168" name="168"
                                                                        onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,true)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=168";
                                                                        $retval_select = mysqli_query($link, $select);
                                                                        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                            while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
                                                                                echo 'value="' . $rowselect['comment'] . '"';
                                                                            }
                                                                        }
                                                                        ?> /></label><br>
                                                            </td>
                                                        </tr>
                                                    </table>
                                                </details>
                                            </div>
                                        </div>
                                    </section>
                                </div>
                                <div class="tab-pane fade" id="v-pills-settings-ev" role="tabpanel"
                                    aria-labelledby="v-pills-settings-tab">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <section class="questions">
                                                <details>
                                                    <summary>Evaluer l'alimentation</summary>
                                                    <table style=" font-size:13px; margin:15px;" width="94%" border="1"
                                                        cellspacing="0" cellpadding="0">
                                                        <tr bgcolor="#FFF">
                                                            <td scope="col">
                                                                <label for="Signes2"> - Allaitement au sein:</label><br>
                                                                <input type="radio" style="float:left;margin-left:5px;"
                                                                    id="pcm169" name="pcmi169" value="169"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=169";
                                                                                                                                                                                                $retval_select = mysqli_query($link, $select);
                                                                                                                                                                                                if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                                                    echo 'checked';
                                                                                                                                                                                                }
                                                                                                                                                                                                ?>>
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:5px;">
                                                                    Oui&nbsp;</label>
                                                                <input type="radio" style="float:left;margin-left:5px;"
                                                                    id="pcm169" name="pcmi169" value="169"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)">
                                                                <label for="Signes3"> No</label> <br> <br>
                                                                <label for="Signes2">Si oui, la nuit?</label><br>
                                                                <input type="radio" style="float:left;margin-left:5px;"
                                                                    id="pcm170" name="pcmi170" value="170"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=170";
                                                                                                                                                                                                $retval_select = mysqli_query($link, $select);
                                                                                                                                                                                                if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                                                    echo 'checked';
                                                                                                                                                                                                }
                                                                                                                                                                                                ?>>
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:5px;">
                                                                    Oui&nbsp;</label>
                                                                <input type="radio" style="float:left;margin-left:5px;"
                                                                    id="pcm170" name="pcmi170" value="170"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)">
                                                                <label for="Signes3"> No</label> <br> <br>
                                                                <label for="Signes2">Nbre de fois en 24h: <input
                                                                        type="text" size="3" id="pcm171" name="171"
                                                                        onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                        <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=171";
                                                                                                                                                                                                        $retval_select = mysqli_query($link, $select);
                                                                                                                                                                                                        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                                                            while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
                                                                                                                                                                                                                echo 'value="' . $rowselect['value'] . '"';
                                                                                                                                                                                                            }
                                                                                                                                                                                                        }
                                                                                                                                                                                                        ?> /></label><br>
                                                                <label for="Signes2">- Autres aliments et
                                                                    liquides:</label><br>
                                                                <input type="radio" style="float:left;margin-left:5px;"
                                                                    id="pcm172" name="pcmi172" value="172"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=172";
                                                                                                                                                                                                $retval_select = mysqli_query($link, $select);
                                                                                                                                                                                                if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                                                    echo 'checked';
                                                                                                                                                                                                }
                                                                                                                                                                                                ?>>
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:5px;">
                                                                    Oui&nbsp;</label>
                                                                <input type="radio" style="float:left;margin-left:5px;"
                                                                    id="pcm172" name="pcmi172" value="172"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)">
                                                                <label for="Signes3"
                                                                    style="float:left;margin-left:5px;">
                                                                    No</label> <br>
                                                                <br>
                                                                <label for="Signes5"> -Si oui lesquels? <input
                                                                        type="text" size="3" id="pcm173" name="173"
                                                                        onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,true)"
                                                                        <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=173";
                                                                                                                                                                                                    $retval_select = mysqli_query($link, $select);
                                                                                                                                                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                                                        while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
                                                                                                                                                                                                            echo 'value="' . $rowselect['comment'] . '"';
                                                                                                                                                                                                        }
                                                                                                                                                                                                    }
                                                                                                                                                                                                    ?> /></label><br>
                                                                <label for="Signes5"> Nbre de fois en 24h: <input
                                                                        type="text" size="3" id="pcm174" name="174"
                                                                        onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                        <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=174";
                                                                                                                                                                                                        $retval_select = mysqli_query($link, $select);
                                                                                                                                                                                                        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                                                            while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
                                                                                                                                                                                                                echo 'value="' . $rowselect['value'] . '"';
                                                                                                                                                                                                            }
                                                                                                                                                                                                        }
                                                                                                                                                                                                        ?> /></label><br>
                                                                <label for="Signes5"> - Si malnutrition, quantité
                                                                    <br>par repas <input type="text" size="3"
                                                                        id="pcm175" name="175"
                                                                        onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                        <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=175";
                                                                                                                                                                                                        $retval_select = mysqli_query($link, $select);
                                                                                                                                                                                                        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                                                            while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
                                                                                                                                                                                                                echo 'value="' . $rowselect['value'] . '"';
                                                                                                                                                                                                            }
                                                                                                                                                                                                        }
                                                                                                                                                                                                        ?> /></label><br>
                                                                <label for="Signes5"> - Qui fait manger l'enfant?
                                                                    <select id="pcm176" name="176"
                                                                        onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,true)">
                                                                        <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=176";
                                                                        $retval_select = mysqli_query($link, $select);
                                                                        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                            while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
                                                                                echo '<option value="' . $rowselect['comment'] . '">' . $rowselect['comment'] . '</option>';
                                                                            }
                                                                        }
                                                                        ?>
                                                                        <option value="">--Select--</option>
                                                                        <option value="mere">Mère</option>
                                                                        <option value="autre">Autre</option>
                                                                    </select></label><br><br>
                                                                <label for="Signes5"> Comment?
                                                                    <select id="pcm177" name="177"
                                                                        onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,true)">
                                                                        <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=177";
                                                                        $retval_select = mysqli_query($link, $select);
                                                                        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                            while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
                                                                                echo '<option value="' . $rowselect['comment'] . '">' . $rowselect['comment'] . '</option>';
                                                                            }
                                                                        }
                                                                        ?>
                                                                        <option value="">--Select--</option>
                                                                        <option value="assiste">Assisté</option>
                                                                    </select></label><br><br>
                                                            </td>
                                                        </tr>
                                                        <tr bgcolor="#FEFEFE">
                                                            <td scope="col">
                                                                <input type="checkbox" id="pcm178" name="pcmi178"
                                                                    value="178"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=178";
                                                                                                                                                                                                $retval_select = mysqli_query($link, $select);
                                                                                                                                                                                                if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                                                    echo 'checked';
                                                                                                                                                                                                }
                                                                                                                                                                                                ?>>
                                                                <label for="Signes1"> Problème
                                                                    d'alimentation</label><br>
                                                                <input type="checkbox" id="pcm179" name="pcmi179"
                                                                    value="179"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=179";
                                                                                                                                                                                                $retval_select = mysqli_query($link, $select);
                                                                                                                                                                                                if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                                                    echo 'checked';
                                                                                                                                                                                                }
                                                                                                                                                                                                ?>>
                                                                <label for="Signes2"> Pas de Problème
                                                                    d'alimentation</label><br>
                                                            </td>
                                                        </tr>
                                                    </table>
                                                </details>
                                        </div>
                                        <div class="col-md-6">
                                            <details>
                                                <summary>Autres problemes</summary>
                                                <table style=" font-size:13px; margin:15px;" width="94%" border="1"
                                                    cellspacing="0" cellpadding="0">
                                                    <tr bgcolor="#FFF">
                                                        <td scope="col" rowspan="2">
                                                            <input type="checkbox" id="pcm180" name="pcmi180"
                                                                value="180"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=180";
                                                                $retval_select = mysqli_query($link, $select);
                                                                if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                    echo 'checked';
                                                                }
                                                                ?>>
                                                            <label for="Signes1"> Eruption cutanée non
                                                                spécifique</label><br>
                                                            <input type="checkbox" id="pcm395" name="pcmi395"
                                                                value="395"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=395";
                                                                $retval_select = mysqli_query($link, $select);
                                                                if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                    echo 'checked';
                                                                }
                                                                ?>>
                                                            <label for="Signes2"> Infection cutanée Gale</label><br>
                                                            <input type="checkbox" id="pcm181" name="pcmi181"
                                                                value="181"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=181";
                                                                $retval_select = mysqli_query($link, $select);
                                                                if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                    echo 'checked';
                                                                }
                                                                ?>>
                                                            <label for="Signes3"> Infections cutanées Mycoses
                                                                Superficielles</label><br>
                                                            <input type="checkbox" id="pcm182" name="pcmi182"
                                                                value="182"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=182";
                                                                $retval_select = mysqli_query($link, $select);
                                                                if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                    echo 'checked';
                                                                }
                                                                ?>>
                                                            <label for="Signes4"> Infections cutanées
                                                                autres</label><br>
                                                            <input type="checkbox" id="pcm183" name="pcmi183"
                                                                value="183"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=183";
                                                                $retval_select = mysqli_query($link, $select);
                                                                if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                    echo 'checked';
                                                                }
                                                                ?>>
                                                            <label for="Signes5"> Parassitoses intestinales
                                                                Méningite
                                                                presumee</label><br>
                                                            <input type="checkbox" id="pcm184" name="pcmi184"
                                                                value="184"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=184";
                                                                $retval_select = mysqli_query($link, $select);
                                                                if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                    echo 'checked';
                                                                }
                                                                ?>>
                                                            <label for="Signes5"> Infections des dents et des
                                                                gencives</label><br>
                                                            <input type="checkbox" id="pcm185" name="pcmi185"
                                                                value="185"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=185";
                                                                $retval_select = mysqli_query($link, $select);
                                                                if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                    echo 'checked';
                                                                }
                                                                ?>>
                                                            <label for="Signes5"> Infections des voies
                                                                urinaires</label><br>
                                                            <input type="checkbox" id="pcm186" name="pcmi186"
                                                                value="186"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=186";
                                                                $retval_select = mysqli_query($link, $select);
                                                                if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                    echo 'checked';
                                                                }
                                                                ?>>
                                                            <label for="Signes5"> Intoxications
                                                                alimentaires</label><br>
                                                            <input type="checkbox" id="pcm187" name="pcmi187"
                                                                value="187"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=187";
                                                                $retval_select = mysqli_query($link, $select);
                                                                if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                    echo 'checked';
                                                                }
                                                                ?>>
                                                            <label for="Signes5"> Fractures</label><br>
                                                            <input type="checkbox" id="pcm188" name="pcmi188"
                                                                value="188"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=188";
                                                                $retval_select = mysqli_query($link, $select);
                                                                if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                    echo 'checked';
                                                                }
                                                                ?>>
                                                            <label for="Signes5"> Traumatismes physiques, autres que
                                                                les
                                                                Fractures</label><br>
                                                            <input type="checkbox" id="pcm189" name="pcmi189"
                                                                value="189"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=189";
                                                                $retval_select = mysqli_query($link, $select);
                                                                if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                    echo 'checked';
                                                                }
                                                                ?>>
                                                            <label for="Signes5"> Autre problemes &
                                                                préciser</label><br>
                                                            <input required type="text" size="3" id="pcm189" name="189"
                                                                onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,true)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=189";
                                                                $retval_select = mysqli_query($link, $select);
                                                                if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                    while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
                                                                        echo 'value="' . $rowselect['comment'] . '"';
                                                                    }
                                                                }
                                                                ?> />
                                                        </td>
                                                    </tr>

                                                </table>
                                            </details>
                                        </div>
                                        </section>

                                    </div>
                                </div>
                                <div class="tab-pane fade" id="v-pills-settings-co" role="tabpanel"
                                    aria-labelledby="v-pills-settings-tab-co">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <details>
                                                <summary>Conseils à la mère ou tuteur</summary>
                                                <table style="font-size:13px; margin:15px;" width="94%" border="1"
                                                    cellspacing="0" cellpadding="0">
                                                    <tr bgcolor="#FFF">
                                                        <td scope="col" rowspan="2">
                                                            <input type="checkbox" id="pcm190" name="pcmi190"
                                                                value="190"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=190";
                                                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                                                echo 'checked';
                                                                                                                                                                                            }
                                                                                                                                                                                            ?>>
                                                            <label for="Signes1"> Allaitement</label><br>
                                                            <input type="checkbox" id="pcm191" name="pcmi191"
                                                                value="191"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=191";
                                                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                                                echo 'checked';
                                                                                                                                                                                            }
                                                                                                                                                                                            ?>>
                                                            <label for="Signes2"> Chauffer l'enfant</label><br>
                                                            <input type="checkbox" id="pcm192" name="pcmi192"
                                                                value="192"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=192";
                                                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                                                echo 'checked';
                                                                                                                                                                                            }
                                                                                                                                                                                            ?>>
                                                            <label for="Signes3"> Espacement des naissances</label><br>
                                                            <input type="checkbox" id="pcm193" name="pcmi193"
                                                                value="193"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=193";
                                                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                                                echo 'checked';
                                                                                                                                                                                            }
                                                                                                                                                                                            ?>>
                                                            <label for="Signes4"> Alimentation</label><br>
                                                            <input type="checkbox" id="pcm194" name="pcmi194"
                                                                value="194"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=194";
                                                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                                                echo 'checked';
                                                                                                                                                                                            }
                                                                                                                                                                                            ?>>
                                                            <label for="Signes5"> Position au sein </label><br>
                                                            <input type="checkbox" id="pcm397" name="pcmi397"
                                                                value="397"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,true)"
                                                                <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=397";
                                                                                                                                                                                            $retval_select = mysqli_query($link, $select);
                                                                                                                                                                                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                                                echo 'checked';
                                                                                                                                                                                            } else {
                                                                                                                                                                                                echo '****';
                                                                                                                                                                                            }
                                                                                                                                                                                            ?>>
                                                            <label for="Signes5"> Traitement à domicile</label><br>

                                                            <label for="Signes5">&nbsp; Quand revenir:<input type="date"
                                                                    size="6" placeholder="Enter Date" id="pcm398"
                                                                    name="398"
                                                                    onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,true)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=398";
                                                                                                                                                                                                $retval_select = mysqli_query($link, $select);
                                                                                                                                                                                                if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                                                    while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
                                                                                                                                                                                                        echo 'value="' . $rowselect['comment'] . '"';
                                                                                                                                                                                                    }
                                                                                                                                                                                                }
                                                                                                                                                                                                ?> /></label><br>

                                                        </td>
                                                    </tr>
                                                    <tr bgcolor="#FEFEFE">

                                                    </tr>
                                                </table>
                                            </details>
                                        </div>
                                        <div class="col-md-6">
                                            <details>
                                                <summary>Quand revenir immédiatement</summary>
                                                <table style="font-size:13px; margin:15px;" border="1" cellspacing="0"
                                                    cellpadding="0">
                                                    <tr bgcolor="#FFF">
                                                        <td scope="col" rowspan="2">
                                                            <input type="checkbox" id="pcm195" name="pcmi195"
                                                                value="195"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=195";
                                                                $retval_select = mysqli_query($link, $select);
                                                                if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                    echo 'checked';
                                                                }
                                                                ?>>
                                                            <label for="Signes1"> Est incapable de</label><br>
                                                            <input type="checkbox" id="pcm196" name="pcmi196"
                                                                value="196"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=196";
                                                                $retval_select = mysqli_query($link, $select);
                                                                if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                    echo 'checked';
                                                                }
                                                                ?>>
                                                            <label for="Signes2"> Devient plus malade</label><br>
                                                            <input type="checkbox" id="pcm197" name="pcmi197"
                                                                value="197"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=197";
                                                                $retval_select = mysqli_query($link, $select);
                                                                if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                    echo 'checked';
                                                                }
                                                                ?>>
                                                            <label for="Signes3"> Dèveloppe de la</label><br>
                                                            <input type="checkbox" id="pcm198" name="pcmi198"
                                                                value="198"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=198";
                                                                $retval_select = mysqli_query($link, $select);
                                                                if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                    echo 'checked';
                                                                }
                                                                ?>>
                                                            <label for="Signes4"> Respiration rapide</label><br>
                                                            <input type="checkbox" id="pcm199" name="pcmi199"
                                                                value="199"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=199";
                                                                $retval_select = mysqli_query($link, $select);
                                                                if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                    echo 'checked';
                                                                }
                                                                ?>>
                                                            <label for="Signes5"> Respiration difficile</label><br>
                                                            <input type="checkbox" id="pcm200" name="pcmi200"
                                                                value="200"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=200";
                                                                $retval_select = mysqli_query($link, $select);
                                                                if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                    echo 'checked';
                                                                }
                                                                ?>>
                                                            <label for="Signes5"> Sang dans les selles</label><br>
                                                            <input type="checkbox" id="pcm201" name="pcmi201"
                                                                value="201"
                                                                onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=201";
                                                                $retval_select = mysqli_query($link, $select);
                                                                if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                    echo 'checked';
                                                                }
                                                                ?>>
                                                            <label for="Signes5"> Boit difficilement</label><br>
                                                        </td>
                                                    </tr>
                                                    <tr bgcolor="#FEFEFE">

                                                    </tr>
                                                </table>
                                            </details>
                                        </div>
                                    </div>
                                </div>
                                <div class="tab-pane fade" id="v-pills-settings-sui" role="tabpanel"
                                    aria-labelledby="v-pills-settings-tab-sui">
                                    <section class="questions">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <details>
                                                    <summary>SUIVI</summary>
                                                    <table style="font-size:13px; margin:15px;" width="94%" border="1"
                                                        cellspacing="0" cellpadding="0">
                                                        <tr bgcolor="#FFF">
                                                            <td scope="col" rowspan="2">
                                                                <label for="Signes2"> Fait le <input type="date"
                                                                        size="6" placeholder="Enter Date" id="pcm203"
                                                                        name="203"
                                                                        onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,true)"
                                                                        <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=203";
                                                                                                                                                                                                    $retval_select = mysqli_query($link, $select);
                                                                                                                                                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                                                        while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
                                                                                                                                                                                                            echo 'value="' . $rowselect['comment'] . '"';
                                                                                                                                                                                                        }
                                                                                                                                                                                                    }
                                                                                                                                                                                                    ?> /></label><br><br>
                                                                <label for="Signes2"> <b>-Résultat:</b></label><br>
                                                                <input type="checkbox" id="pcm204" name="pcmi204"
                                                                    value="204"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=204";
                                                                                                                                                                                                $retval_select = mysqli_query($link, $select);
                                                                                                                                                                                                if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                                                    echo 'checked';
                                                                                                                                                                                                }
                                                                                                                                                                                                ?>>
                                                                <label for="Signes1"> Amélioré</label><br>
                                                                <input type="checkbox" id="pcm205" name="pcmi205"
                                                                    value="205"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=205";
                                                                                                                                                                                                $retval_select = mysqli_query($link, $select);
                                                                                                                                                                                                if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                                                    echo 'checked';
                                                                                                                                                                                                }
                                                                                                                                                                                                ?>>
                                                                <label for="Signes2"> Détérioré</label><br>
                                                                <input type="checkbox" id="pcm206" name="pcmi206"
                                                                    value="206"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=206";
                                                                                                                                                                                                $retval_select = mysqli_query($link, $select);
                                                                                                                                                                                                if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                                                    echo 'checked';
                                                                                                                                                                                                }
                                                                                                                                                                                                ?>>
                                                                <label for="Signes3"> Stationnaire</label><br>
                                                                <input type="checkbox" id="pcm207" name="pcmi207"
                                                                    value="207"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=207";
                                                                                                                                                                                                $retval_select = mysqli_query($link, $select);
                                                                                                                                                                                                if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                                                    echo 'checked';
                                                                                                                                                                                                }
                                                                                                                                                                                                ?>>
                                                                <label for="Signes4"> Non documenté</label><br>
                                                                <input type="checkbox" id="pcm208" name="pcmi208"
                                                                    value="208"
                                                                    onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)"
                                                                    <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=208";
                                                                                                                                                                                                $retval_select = mysqli_query($link, $select);
                                                                                                                                                                                                if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                                                    echo 'checked';
                                                                                                                                                                                                }
                                                                                                                                                                                                ?>>
                                                                <label for="Signes5"> Décédé</label><br>
                                                                <label for="Signes5"> Conduite à tenir:<input
                                                                        type="date" size="6" placeholder="Enter Date"
                                                                        id="pcm209" name="209"
                                                                        onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,true)"
                                                                        <?php $select = "SELECT * FROM evaluations WHERE client_id='$code' AND date='$date' AND pcmid=209";
                                                                                                                                                                                                    $retval_select = mysqli_query($link, $select);
                                                                                                                                                                                                    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                                                                                                                                                                                        while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
                                                                                                                                                                                                            echo 'value="' . $rowselect['comment'] . '"';
                                                                                                                                                                                                        }
                                                                                                                                                                                                    }
                                                                                                                                                                                                    ?> /></label><br>
                                                            </td>
                                                        </tr>
                                                        <tr bgcolor="#FEFEFE">

                                                        </tr>
                                                    </table>
                                                </details>
                                                <div class="border border-danger mt-1 shadow rounded">
                                                    <div class="row">
                                                        <div class="col-md-12 text-center text-danger">
                                                            <br><br>Invoice

                                                        </div>
                                                        <div class="col-md-4 text-center text-danger">
                                                            <br><br>1st diagnostics

                                                        </div>
                                                        <div class="col-md-4 text-center text-danger">
                                                            <br><br>2nd diagnostics

                                                        </div>
                                                        <div class="col-md-4 text-center text-danger">
                                                            <br><br>Referée

                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-6">

                                                <details>
                                                    <summary>Nom, Prenom et Signature du Prestataire</summary>
                                                    <table width="94%" border="1" cellspacing="0" cellpadding="0">
                                                        <tr bgcolor="#FFF">
                                                            <center>
                                                                <?php
                                                                echo '<span style="font-size:20px; margin:15px;">' . $fullname . '</span>';
                                                                ?>
                                                            </center>
                                                        </tr>
                                                        <tr bgcolor="#FEFEFE">
                                                            <center>
                                                                <?php
                                                                // $clt = json_decode(file_get_contents('../../database/users.json'));
                                                                // foreach($clt as $user){
                                                                //     if($user->fullname==$fullname){
                                                                //         $sign = $user->signature;
                                                                //         $z = explode('=', $sign);
                                                                //         $y = $z[1];
                                                                //         $w = explode('&', $y);
                                                                //         $t = $w[0];
                                                                //         echo '<img style="width:150px; height:49px;border:0px solid #f00; background-color:#fff;" src="' . $t . '"/>';
                                                                //     }
                                                                // }
                                                                $sig = "SELECT * FROM signatures WHERE client_id='$use_id'";
                                                                $retval = mysqli_query($link, $sig);
                                                                if (!$retval) {
                                                                    die('Could not get data: ' . mysqli_error($link));
                                                                }
                                                                while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                                                                    $sign = $row['signature'];
                                                                    $z = explode('=', $sign);
                                                                    $y = $z[1];
                                                                    $w = explode('&', $y);
                                                                    $t = $w[0];
                                                                    echo '<img style="width:150px; height:49px;border:0px solid #f00; background-color:#fff;" src="' . $t . '"/>';
                                                                }
                                                                ?>
                                                            </center>
                                                        </tr>
                                                    </table>
                                                </details>
                                            </div>
                                        </div>

                                    </section>
                                </div>
                                <div class="tab-pane fade" id="v-pills-settings-au" role="tabpanel"
                                    aria-labelledby="v-pills-settings-tab-au">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <INPUT TYPE="radio" style="visibility:hidden;" NAME="RadioGroupName"
                                                ID="GroupName9" ONCLICK="ShowRadioButtonDiv('GroupName', 11)" />
                                            <label for="GroupName">Résultats outcome[A
                                                <?= check_box(404, '', $code, $date, $service); ?>, H
                                                <?= check_box(405, '', $code, $date, $service); ?>, R
                                                <?= check_box(406, '', $code, $date, $service); ?>, C
                                                <?= check_box(407, '', $code, $date, $service); ?>, D
                                                <?= check_box(408, '', $code, $date, $service); ?>]
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <div class="tab-pane fade" id="v-pills-settings" role="tabpanel"
                                    aria-labelledby="v-pills-settings-tab">

                                    <div class="border border-danger mt-1 shadow rounded">
                                        <div class="row">
                                            <div class="col-md-12 text-center text-danger">
                                                <br><br>Invoice

                                            </div>
                                            <div class="col-md-4 text-center text-danger">
                                                <br><br>1st diagnostics

                                            </div>
                                            <div class="col-md-4 text-center text-danger">
                                                <br><br>2nd diagnostics

                                            </div>
                                            <div class="col-md-4 text-center text-danger">
                                                <br><br>Referée

                                            </div>
                                        </div>
                                    </div>


                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="border border-danger mt-1 shadow rounded">
                        <div class="row">
                            <div class="col-md-12 text-center text-danger">
                                <br><br>Invoice

                            </div>
                            <div class="col-md-4 text-center text-danger">
                                <br><br>1st diagnostics

                            </div>
                            <div class="col-md-4 text-center text-danger">
                                <br><br>2nd diagnostics

                            </div>
                            <div class="col-md-4 text-center text-danger">
                                <br><br>Referée

                            </div>
                        </div>
                    </div>
                </div>
            </div>
</body>
<script src="js/navbar.js"></script>
<script src="js/consultation.js"></script>

</html>