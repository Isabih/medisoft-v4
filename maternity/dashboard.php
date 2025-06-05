<!-- <div class="container-fluid">
   Mother Info Card -->
<div class="card-body">
    <form action="##" method="post" style="box-shadow:inset;">

        <div class="row mb-3">
            <div class="col-md-4">
                <label for="maternal_outcome">maternal outcome</label>
                <div class="col-md-4">
                    <select class="form-select" id="maternal" name="maternal" required>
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
                <input type="text" name="text" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">date sortie</label>
                <input type="date" class="form-control" id="date" name="date" required>
            </div>
        </div>
        <div class="row mb-3">
            <div class="col-md-4">
                <label class="form-label">newborn names</label>
                <input type="text" name="text" required><br>
            </div>
            <div class="col-md-4">
                <label class="form-label required">Sex</label>&nbsp;&nbsp;
                M <input type="radio" name="sex" id="male" value="M" required>&nbsp;&nbsp;
                F <input type="radio" name="sex" id="female" value="F" required>
            </div>
            <div class="col-md-4">
                <label>newborn status</label>
                <div class="d-flex">
                    V <input type="radio" name="status" id="live_birth" value="V" required>&nbsp;&nbsp;
                    MF <input type="radio" name="status" id="fresh_milkbirth" value="MF" required>&nbsp;&nbsp;
                    MM <input type="radio" name="status" id="macerated_stillbirth" value="MM" required>

                </div>
            </div>
            <div class="row mb-3">
                <div class="col-md-4">
                    <label for="APGAR">APGAR 1M</label>
                    <select id="APGAR" name="APGAR-1" required class="form-select">
                        <option value="" disabled selected>-- Select --</option>
                        <?php
                        for ($b = 0; $b <= 10; $b++) {
                            echo "<option value=\"$b\">$b</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="APGAR">APGAR 5M</label>
                    <select id="APGAR" name="APGAR-5" required class="form-select">
                        <option value="" disabled selected>-- Select --</option>
                        <?php
                        for ($b = 0; $b <= 10; $b++) {
                            echo "<option value=\"$b\">$b</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="APGAR">APGAR 10</label>
                    <select id="APGAR" name="APGAR-10" required class="form-select">
                        <option value="" disabled selected>-- Select --</option>
                        <?php
                        for ($b = 0; $b <= 10; $b++) {
                            echo "<option value=\"$b\">$b</option>";
                        }
                        ?>
                    </select>
                </div>
            </div>
            <div class="row mb-3">
                <div class="col-md-4">
                    <label>outcome of alive newborn</label>
                    <div class="d-flex">
                        <input type="radio" name="alive_newborn" id="alive_newborn" value="1" required>
                        <label for="alive_newborn"> 1</label>
                        <input type="radio" name="alive_newborn" id="alive_newborn" value="2" required>
                        <label for="alive_newborn"> 2</label>
                        <input type="radio" name="alive_newborn" id="alive_newborn" value="3" required>
                        <label for="alive_newborn"> 3</label>
                    </div>
                </div>
                <div class="col-md-4">
                    <label>newborn placed skin to skin after birth</label>
                    <div class="d-flex">
                        <input class="p-2 mx-2" type="radio" name="skin" id="skin" value="1a" required>
                        <label for="1a"> 1a</label>
                        <input class="p-2 mx-2" type="radio" name="skin" id="skin" value="1b" required>
                        <label for="1b"> 1b</label>
                        <input class="p-2 mx-2" type="radio" name="skin" id="skin" value="1c" required>
                        <label for="1c"> 1c</label>
                        <input class="p-2 mx-2" type="radio" name="skin" id="skin" value="2" required>
                        <label for="2"> 2</label>
                    </div>
                </div>
                <div class="col-md-4">
                    <label>cry at birth</label>
                    <div class="d-flex">
                        yes <input type="radio" name="status" id="live_birth" value="V" required>&nbsp;&nbsp;
                        no <input type="radio" name="status" id="fresh_milkbirth" value="MF" required>&nbsp;&nbsp;
                    </div>
                </div>
                <div class="col-md-4">
                    <label>reanimeet cri dans 5minutes</label>
                    <div class="d-flex">
                        yes <input type="radio" name="status" id="live_birth" value="V" required>&nbsp;&nbsp;
                        no <input type="radio" name="status" id="fresh_milkbirth" value="MF" required>&nbsp;&nbsp;
                    </div>
                </div>
                <div class="col-md-4">
                    <label>head circumference</label>
                    <div class="d-flex">
                        <input class="p-2 mx-2" type="text" name="head" id="head" required>
                    </div>
                </div>
                <div class="col-md-4">
                    <label>height in cm</label>
                    <div class="d-flex">
                        <input class="p-2 mx-2" type="text" name="height" id="head" required>
                    </div>
                </div>
                <div class="col-md-4">
                    <label>weight</label>
                    <div class="d-flex">
                        <input class="p-2 mx-2" type="text" name="weight" id="head" required>
                    </div>
                </div>
                <div class="col-md-4">
                    <label>malformations congenitales</label>
                    <div class="d-flex">
                        yes <input type="radio" name="status" id="live_birth" value="V" required>&nbsp;&nbsp;
                        no <input type="radio" name="status" id="fresh_milkbirth" value="MF" required>&nbsp;&nbsp;
                    </div>
                </div>
                <div class="col-md-4">
                    <label>breastfed with 1 hour after delivery</label>
                    <div class="d-flex">
                        yes <input type="radio" name="status" id="live_birth" value="V" required>&nbsp;&nbsp;
                        no <input type="radio" name="status" id="fresh_milkbirth" value="MF" required>&nbsp;&nbsp;
                    </div>
                </div>
                <div class="col-md-4">
                    <label>date de sortie</label>
                    <div class="d-flex">
                        <input class="p-2 mx-2" type="date" name="sortie" id="sortie" required>
                    </div>
                </div>
                <div class="col-md-4">
                    <label>placed under observation for 24 hours</label>
                    <div class="d-flex">
                        yes <input type="radio" name="status" id="live_birth" value="V" required>&nbsp;&nbsp;
                        no <input type="radio" name="status" id="fresh_milkbirth" value="MF" required>&nbsp;&nbsp;
                    </div>
                </div>
            </div>
        </div>
        <div class="row mb-3">
            <div class="col-md-4">
                <label>RPR result</label>
                <div class="d-flex">
                    p <input type="radio" name="status" id="live_birth" value="V" required>&nbsp;&nbsp;
                    n <input type="radio" name="status" id="fresh_milkbirth" value="MF" required>&nbsp;&nbsp;
                    not done <input type="radio" name="status" id="fresh_milkbirth" value="MF" required>&nbsp;&nbsp;
                </div>
            </div>
            <div class="col-md-4">
                <label>statut VIH a l'admission</label>
                <div class="d-flex">
                    upper row <input type="radio" name="status" id="live_birth" value="V" required>&nbsp;&nbsp;
                    bottom row <input type="radio" name="status" id="fresh_milkbirth" value="MF" required>&nbsp;&nbsp;
                </div>
            </div>
            <div class="col-md-4">
                <label>HIV testing during labor</label>
                <div class="d-flex">
                    upper row <input type="radio" name="status" id="live_birth" value="V" required>&nbsp;&nbsp;
                    bottom row <input type="radio" name="status" id="fresh_milkbirth" value="MF" required>&nbsp;&nbsp;
                    not done <input type="radio" name="status" id="fresh_milkbirth" value="MF" required><br>
                    <input type="date" class="form-control" name="hiv_test_date">
                </div>
            </div>
            <div class="col-md-4">
                <label>mother's TRACNET</label>
                <div class="d-flex">
                    TracNet<input type="radio" name="TracNet" id="live_birth" value="V" required>&nbsp;&nbsp;
                    ART_Regimen<input type="radio" name="TracNet" id="fresh_milkbirth" value="MF" required>&nbsp;&nbsp;
                </div>
            </div>
            <div class="col-md-4">
                <label>seropositive mother</label>
                <div class="d-flex">
                    Y <input type="radio" name="seropositive" id="yes" required>&nbsp;&nbsp;
                    N <input type="radio" name="seropositive" id="no" required><br>
                    <input type="date" class="form-control" name="seropositive_date">
                </div>
            </div>
            <div class="col-md-4">
                <label>discordant</label>
                <div class="d-flex">
                    Y<input type="radio" name="discordant" id="discordant" required>&nbsp;&nbsp;
                    N<input type="radio" name="discordant" id="discordant" required>&nbsp;&nbsp;
                </div>
            </div>
            <div class="col-md-4">
                <div class="col-md-4">
                    <label>exposed newborn</label>
                    <div class="d-flex">
                        AZT+NVP Syrup <input type="text" name="exposed_newborn" id="discordant"><br>
                        <input type="time" name="exposed_newborn" id="discordant_time"><br>
                    </div>
                    <div class="col-md-4">
                        <div class="d-flex">
                            place followup,if yes<br><input type="text" name="place" id="place"><br>
                            Y <input type="radio" name="exposed" id="yes" required>&nbsp;&nbsp;
                            N <input type="radio" name="exposed" id="no" required>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <label>counselling and adoption fp metohd</label>
                <div class="d-flex">
                    Y<input type="radio" name="counselling" id="counselling" required>&nbsp;&nbsp;
                    N<input type="radio" name="counselling" id="counselling" required>&nbsp;&nbsp;
                </div>
            </div>
            <div class="col-md-4">
                <label>infant feeding choice</label>
                <div class="d-flex">
                    AM<input type="radio" name="infant_feeding" id="infant_feeding" required>&nbsp;&nbsp;
                    AA<input type="radio" name="infant_feeding" id="infant_feeding" required>&nbsp;&nbsp;
                </div>
            </div>
            <div class="col-md-4">
                <label>insurance</label>
                <div class="d-flex">
                    Y<input type="radio" name="counselling" id="counselling" required>&nbsp;&nbsp;
                    N<input type="radio" name="counselling" id="counselling" required>&nbsp;&nbsp;
                </div>




                <div class="text-end">
                    <button type="submit" class="btn btn-secondary">Save</button>
                </div>
    </form>
</div>
</div>