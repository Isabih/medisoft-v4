<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <title>Supportive Care Checklist</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet" />
    <style>
        body {
            background-color: #f8f9fa;
        }

        .card {
            border-radius: 1rem;
        }

        .form-check-label {
            font-weight: 500;
        }

        #feedback {
            margin-top: 15px;
            font-weight: bold;
        }

        .card-header {
            cursor: pointer;
        }
    </style>
</head>

<body>

<<<<<<< HEAD
    <div class="container my-3">
        <div >
            <!-- Header triggers collapse -->
            <div class="card-header" data-toggle="collapse" data-target="#checklistBody" aria-expanded="true" aria-controls="checklistBody">
                <h4 class="mb-0">Health & Supportive Care Checklist <span class="float-right">&#9660;</span></h4>
=======
    <div class="container my-1">
        <div>
            <div class="card-header">
                <h4 class="mb-0">Health & Supportive Care Checklist</h4>
>>>>>>> 6dac98517275706624937ba66db5936e981d5422
            </div>

            <!-- Collapsible body -->
            <div id="checklistBody" class="collapse show">
                <div class="card-body">
                    <form id="careChecklist">
                        <div class="row">
                            <div class="col-md-6">
                                <!-- Left column checkboxes -->
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="care[]" value="Family planning" id="familyPlanning" />
                                    <label class="form-check-label" for="familyPlanning">Family planning</label>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="care[]" value="Post partum family planning" id="ppFamilyPlanning" />
                                    <label class="form-check-label" for="ppFamilyPlanning">Post partum family planning</label>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="care[]" value="Malaria prevention" id="malariaPrevention" />
                                    <label class="form-check-label" for="malariaPrevention">Malaria prevention</label>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="care[]" value="HIV Prevention" id="hivPrevention" />
                                    <label class="form-check-label" for="hivPrevention">HIV Prevention</label>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="care[]" value="Nutrition" id="nutrition" />
                                    <label class="form-check-label" for="nutrition">Nutrition</label>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="care[]" value="Hygiene" id="hygiene" />
                                    <label class="form-check-label" for="hygiene">Hygiene</label>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="care[]" value="Caffeine prevention" id="caffeinePrevention" />
                                    <label class="form-check-label" for="caffeinePrevention">Caffeine prevention</label>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <!-- Right column checkboxes -->
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="care[]" value="Avoid Alcohol and tobacco, medicine not prescribed by provider" id="avoidAlcohol" />
                                    <label class="form-check-label" for="avoidAlcohol">Avoid Alcohol and tobacco, medicine not prescribed by provider</label>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="care[]" value="Avoid domestic violence" id="avoidViolence" />
                                    <label class="form-check-label" for="avoidViolence">Avoid domestic violence</label>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="care[]" value="Mental health" id="mentalHealth" />
                                    <label class="form-check-label" for="mentalHealth">Mental health</label>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="care[]" value="Danger signs" id="dangerSigns" />
                                    <label class="form-check-label" for="dangerSigns">Danger signs</label>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="care[]" value="Pregnancy complications" id="pregComplications" />
                                    <label class="form-check-label" for="pregComplications">Pregnancy complications</label>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="care[]" value="ANC Calendar" id="ancCalendar" />
                                    <label class="form-check-label" for="ancCalendar">ANC Calendar</label>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="care[]" value="Birth preparedness" id="birthPreparedness" />
                                    <label class="form-check-label" for="birthPreparedness">Birth preparedness</label>
                                </div>
                            </div>
                        </div>
                    </form>
                    <div id="feedback" class="text-info mt-3"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS and dependencies -->
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
