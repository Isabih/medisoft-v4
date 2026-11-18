<div class="card anc-card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Medication Administration</span>
        <div>
            <button class="btn btn-sm btn-light anc-refresh" data-who="woman">Refresh Woman</button>
            <button class="btn btn-sm btn-light anc-refresh" data-who="partner">Refresh Partner</button>
        </div>
    </div>
    <div class="card-body two-col">

        <!-- Woman's Medication Table -->
        <h6 class="form-section-title">Woman's medications</h6>
        <div class="table-responsive">
            <table class="table table-sm table-striped">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Drug & Presentation</th>
                        <th>Quantity</th>
                        <th>Posologie</th>
                        <th>Duration</th>
                        <th>Practitioner</th>
                        <th>Administered</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody id="tbl-med-woman"></tbody>
            </table>
        </div>

        <!-- Partner's Medication Table -->
        <h6 class="form-section-title">Partner's medications</h6>
        <div class="table-responsive">
            <table class="table table-sm table-striped">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Drug & Presentation</th>
                        <th>Quantity</th>
                        <th>Posologie</th>
                        <th>Duration</th>
                        <th>Practitioner</th>
                        <th>Administered</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody id="tbl-med-partner"></tbody>
            </table>
        </div>

    </div>
</div>

<script src="../anc/assets/js/sections/treatment.js?v=1"></script>
<!-- <button class="btn btn-sm btn-outline-primary">View</button> -->