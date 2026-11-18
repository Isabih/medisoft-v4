<div class="card-body">
    <form action="##" method="post" style="box-shadow:inset;">

        <div class="row mb-3">
            <div class="col-md-4">
                <label class="form-label" for="maternal_outcome">maternal outcome</label>
                <div class="col-md-4">
                    <select class="form-control" id="maternal" name="maternal" required>
                        <option value="maternal_outcome" disabled selected>-- Select maternal outcome --</option>
                        <option id=maternal_outcome>stable</option>
                        <option id=maternal_outcome>referred</option>
                        <option id=maternal_outcome>died during labor, delivery, or within 24 hours after delivery</option>
                        <option id=maternal_outcome>died after 24 hours/option>
                    </select>
                </div>
            </div>
            <div class="col-md-4">
                <label class="form-label">cause of maternal death </label>
                <input type="text" class="form-control" name="text" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">date sortie</label>
                <input type="date" class="form-control" id="date" name="date" required>
            </div>
        </div>
        <div class="row mb-3">
            <div class="col-md-4">
                <label class="form-label">newborn names</label>
                <input type="text" class="form-control" name="text" required><br>
            </div>
            <div class="col-md-4">
                <label class="form-label" required>Sex</label>
                <div class="radio-option">
                    M <input type="radio" name="sex" id="male" value="M" required>&nbsp;&nbsp;
                    F <input type="radio" name="sex" id="female" value="F" required>
                </div>
            </div>
            <div class="col-md-4">
                <label class="form-label" required>newborn status</label>
                <div class="radio-option">
                    V <input type="radio" name="status" id="live_birth" value="V" required>&nbsp;&nbsp;
                    MF <input type="radio" name="status" id="fresh_milkbirth" value="MF" required>&nbsp;&nbsp;
                    MM <input type="radio" name="status" id="macerated_stillbirth" value="MM" required>
                </div>
            </div>
        </div>
        <div class="row mb-3">
            <div class="col-md-4">
                <label class="form-label" for="APGAR">APGAR score</label>
                <select class="form-control" id="score" name="score" required>
                    <option value="labor_status" disabled selected>--- Select APGAR score ---</option>
                    <?php
                    for ($b = 1; $b <= 10; $b++) {
                        echo "<option value=\"$b\">$b</option>";
                    }
                    ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">outcome of alive newborn</label>
                <div class="radio-option">
                    <label for="alive_newborn"> 1</label>
                    <input type="radio" name="alive_newborn" id="alive_newborn" value="1" required>
                    <label for="alive_newborn"> 2</label>
                    <input type="radio" name="alive_newborn" id="alive_newborn" value="2" required>
                    <label for="alive_newborn"> 3</label>
                    <input type="radio" name="alive_newborn" id="alive_newborn" value="3" required>
                </div>
            </div>
            <div class="col-md-4">
                <label class="form-label">newborn placed skin to skin after birth</label>
                <div class="radio-option">
                    <label for="1a"> 1a</label>
                    <input class="p-2 mx-2" type="radio" name="skin" id="skin" value="1a" required>
                    <label for="1b"> 1b</label>
                    <input class="p-2 mx-2" type="radio" name="skin" id="skin" value="1b" required>
                    <label for="1c"> 1c</label>
                    <input class="p-2 mx-2" type="radio" name="skin" id="skin" value="1c" required>
                    <label for="2"> 2</label>
                    <input class="p-2 mx-2" type="radio" name="skin" id="skin" value="2" required>

                </div>
            </div>

        </div>
        <div class="row mb-3">

            <div class="col-md-4">
                <label class="form-label">cry at birth</label>
                <div class="radio-option">
                    YES <input type="radio" name="status" id="live_birth" value="V" required>&nbsp;&nbsp;
                    NO <input type="radio" name="status" id="fresh_milkbirth" value="MF" required>&nbsp;&nbsp;
                </div>
            </div>
            <div class="col-md-4">
                <label class="form-label">reanimeet cri dans 5minutes</label>
                <div class="radio-option">
                    YES <input type="radio" name="status" id="live_birth" value="V" required>&nbsp;&nbsp;
                    NO <input type="radio" name="status" id="fresh_milkbirth" value="MF" required>&nbsp;&nbsp;
                </div>
            </div>
            <div class="col-md-4">
                <label class="form-label">head circumference</label>
                <input class="form-control" type="text" name="head" id="head" required>
            </div>
        </div>
        <div class="row mb-3">
            <div class="col-md-4">
                <label class="form-label">height in cm</label>
                <input class="form-control" type="text" name="height" id="head" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">weight</label>
                <input class="form-control" type="text" name="weight" id="head" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">malformations congenitales</label>
                <div class="radio-option">
                    YES <input type="radio" name="status" id="live_birth" value="V" required>
                    NO <input type="radio" name="status" id="fresh_milkbirth" value="MF" required>
                </div>
            </div>
        </div>
        <div class="row mb-3">
            <div class="col-md-4">
                <label class="form-label">breastfed with 1 hour after delivery</label>
                <div class="radio-option">
                    YES <input type="radio" name="status" id="live_birth" value="V" required>&nbsp;&nbsp;
                    NO <input type="radio" name="status" id="fresh_milkbirth" value="MF" required>&nbsp;&nbsp;
                </div>
            </div>
            <div class="col-md-4">
                <label class="form-label">date de sortie</label>
                <input class="form-control" type="date" name="sortie" id="sortie" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">placed under observation for 24 hours</label>
                <div class="radio-option">
                    YES <input type="radio" name="status" id="live_birth" value="V" required>&nbsp;&nbsp;
                    NO <input type="radio" name="status" id="fresh_milkbirth" value="MF" required>&nbsp;&nbsp;
                </div>
            </div>
        </div>

        <div class="row mb-3">
            <div class="col-md-4">
                <label class="form-label">RPR result</label>
                <div class="radio-option">
                    P<input type="radio" name="status" id="live_birth" value="V" required>&nbsp;&nbsp;
                    N<input type="radio" name="status" id="fresh_milkbirth" value="MF" required>&nbsp;&nbsp;
                    Not Done<input type="radio" name="status" id="fresh_milkbirth" value="MF" required>&nbsp;&nbsp;
                </div>
            </div>
            <div class="col-md-4">
                <label class="form-label">statut VIH a l'admission</label>
                <select class="form-control" id="status" name="status" required>
                    <option value="status" disabled selected>-- Select baby'status --</option>
                    <option id=status>Done</option>
                    <option id=status>Not Done</option>
                    <input class="form-control" type="date" name="status_date" id="status_date" required>
            </div>

            <div class="col-md-4">
                <label class="form-label">HIV testing during labor</label>
                <select class="form-control" id="labor_status" name="labor_status" required>
                    <option value="labor_status" disabled selected>-- Select labor status --</option>
                    <option id=labor_status>Done</option>
                    <option id=labor_status>Not Done</option>
                    <input type="date" class="form-control" name="labor_status_date">
            </div>
        </div>
        <div class="row mb-3">
            <div class="col-md-4">
                <label class="form-label">HIV testing after birth</label>
                <select class="form-control" id="birth_status" name="birth_status" required>
                    <option value="birth_status" disabled selected>-- Select birth status --</option>
                    <option id=birth_status>Done</option>
                    <option id=birth_status>Not Done</option>
                    <input type="date" class="form-control" name="birth_status_date">
            </div>
            <div class="col-md-4">
                <label class="form-label">HIV testing at 6 weeks</label>
                <select class="form-control" id="six_weeks_status" name="six_weeks_status" required>
                    <option value="six_weeks_status" disabled selected>-- Select six weeks status --</option>
                    <option id=six_weeks_status>Done</option>
                    <option id=six_weeks_status>Not Done</option>
                    <input type="date" class="form-control" name="six_weeks_status_date">
            </div>
            <div class="col-md-4">
                <label class="form-label">mother's TRACNET</label>
                <select class="form-control" id="Tnumber" name="Tnumber" required>
                    <option value="Tnumber" disabled selected>--- Select TracNet number ---</option>
                    <?php
                    for ($x = 1; $x <= 50; $x++) {
                        echo "<option value=\"$x\">$x</option>";
                    }
                    ?>
                </select>
                <select class="form-control" id="ART_Regimen" name="ART_Regimen" required>
                    <option value="ART_Regimen" disabled selected>--- Select schedule ---</option>
                    <option id=ART_Regimen>daily</option>
                    <option id=ART_Regimen>weeekly</option>
                    <option id=ART_Regimen>monthly</option>
                </select>

            </div>
        </div>
        <div class="row mb-3">
            <div class="col-md-4">
                <label class="form-label">seropositive mother</label>
                <div class="radio-option">
                    Y <input type="radio" name="seropositive" id="yes" required>&nbsp;&nbsp;
                    N <input type="radio" name="seropositive" id="no" required><br>
                    <input type="date" class="form-control" name="seropositive_date">
                </div>
            </div>
            <div class="col-md-4">
                <label class="form-label">discordant</label>
                <div class="radio-option">
                    Y<input type="radio" name="discordant" id="discordant" required>&nbsp;&nbsp;
                    N<input type="radio" name="discordant" id="discordant" required>&nbsp;&nbsp;
                </div>
            </div>
            <div class="col-md-4">
                <label class="form-label">exposed newborn</label>
                <input type="text" class="form-control" name="exposed_newborn" id="exposed_newborn" placeholder="enter AZT+NVP Syrup">
                <input type="time" class="form-control" name="exposed_newborn" id="exposed_newborn_time">
                <input type="text" class="form-control" name="exposed_place" id="exposed_place" placeholder="enter place">
                Y <input type="radio" name="exposed" id="yes" required>
                N <input type="radio" name="exposed" id="no" required>
            </div>

        </div>
        <div class="row mb-3">
            <div class="col-md-4">
                <label class="form-label">counselling and adoption fp metohd</label>
                <div class="radio-option">
                    Y<input type="radio" name="counselling" id="counselling" required>&nbsp;&nbsp;&nbsp;&nbsp;
                    N<input type="radio" name="counselling" id="counselling" required>
                </div>
            </div>
            <div class="col-md-4">
                <label class="form-label">infant feeding choice</label>
                <div class="radio-option">
                    AM<input type="radio" name="infant_feeding" id="infant_feeding" required>&nbsp;&nbsp;&nbsp;&nbsp;
                    AA<input type="radio" name="infant_feeding" id="infant_feeding" required>
                </div>
            </div>
            <div class="col-md-4">
                <label class="form-label">insurance</label>
                <div class="radio-option">
                    Y<input type="radio" name="counselling" id="counselling" required>&nbsp;&nbsp;
                    N<input type="radio" name="counselling" id="counselling" required>&nbsp;&nbsp;
                </div>
            </div>

            <div class="text-end">
                <button class="btn btn-danger" type="submit" 
                style="position: absolute; bottom: 40px; right: 20px;">save</button>
            </div>
    </form>



</div>