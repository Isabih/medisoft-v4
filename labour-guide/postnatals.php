<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<style>
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
}

th,
td {
    border: 1px solid #ccc;
    padding: 8px;
    text-align: left;
}

th {
    background-color: #f7f7f7;
}

.add-row-btn {
    margin-top: 10px;
    background-color: #007bff;
    color: white;
    border: none;
    padding: 6px 12px;
    cursor: pointer;
    border-radius: 4px;
}

.add-row-btn:hover {
    background-color: #0056b3;
}
</style>

<body>
    <!-- Place this somewhere at the top of <body> -->
    <div id="formAlert" style="margin-bottom: 10px;"></div>
    <input type="hidden" id="patient_id" value="<?= $patient_id ?? 0 ?>">
    <div id="motherExamAlert" style="margin-bottom: 10px;"></div>
    <?php
	function render_table($tableId, $title, $complaints, $withDates = false)
	{
		$isMotherExam = ($title === "Mother's Exam"); // Skip comments for Mother's Exam
	?>
    <div class="card mb-4">
        <div class="card-header d-flex align-items-center justify-content-between">
            <span><?= $title ?></span>
        </div>
        <div class="card-body">
            <div id="<?= $tableId ?>-message" class="mb-2"></div>
            <table id="<?= $tableId ?>" class="table table-bordered">
                <thead>
                    <tr>
                        <th style="width:50px;">No.</th>
                        <th style="width:300px;">Complaint</th>
                        <th>CPoN 1</th>
                        <th>CPoN 2</th>
                        <th>CPoN 3</th>
                        <th>CPoN 4</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($complaints as $index => $complaint) { ?>
                    <tr>
                        <td class="row-no"><?= $index + 1 ?></td>
                        <td>
                            <input type="text" class="form-control" data-field="complaint"
                                value="<?= htmlspecialchars($complaint) ?>" readonly>
                        </td>
                        <?php for ($i = 1; $i <= 4; $i++) { ?>
                        <td>
                            <input type="<?= $withDates ? 'date' : 'text' ?>" class="form-control cpon"
                                data-cpon="cpon<?= $i ?>">
                        </td>
                        <?php } ?>
                    </tr>
                    <?php } ?>

                    <?php if (!$isMotherExam): // only show comments for other tables 
						?>
                    <tr>
                        <td colspan="2"><strong>Overall Comments</strong></td>
                        <?php for ($i = 1; $i <= 4; $i++) { ?>
                        <td>
                            <textarea class="form-control overall-comment" data-cpon="cpon<?= $i ?>"></textarea>
                        </td>
                        <?php } ?>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php
	}


	// === Render all sections ===

	// Mother's Exam (with date inputs)
	render_table('Table6', "Mother's Exam", ['Consultation Date'], true);

	// Vital Signs
	render_table('Table1', "Vital Signs", ['Weight', 'Pulse', 'Blood Pressure', 'Temperature']);

	// General state
	render_table('Table8', "General State", ['Psychological state', 'The breasts/lactation', 'Condition of the lower limbs', 'Position at the breast', 'Coloration of the conjunctiva']);

	// Abdominal Exam
	render_table('Table9', "Abdominal Exam", ['Uterus', 'Abdominal Wall', 'Organomegaly']);

	// Genital Exam and Danger Signs
	render_table('Table10', "Genital Exam and Danger Signs", ['Lochia', 'Search for genital prolapse', 'Presence of danger signs', 'Urinary incontinence', 'Perineal scar']);

	// Screening
	render_table('Table11', "Screening", ['Anemia (Hb value)', 'MUAC', 'Iron / folic acid supplementation']);

	// Counselling
	render_table('Table12', "Counselling", ['Respected exclusive breastfeeding', 'The mother received one of the methods of PFPP**', 'Danger signs (Mother and newborn)', 'Hygiene and care of the newborn', 'Nutrition and breastfeeding evaluation', 'Sexuality and family planning']);

	// Newborn Exams
	render_table('Table13', "Newborn Exams", ['Weight', 'Temperature', 'Head Circumference', 'Height']);

	// General Examination for Danger Signs
	render_table('Table14', "General Examination to Look for Signs of Danger", ['Umbilical cord', 'Fontanelle', 'Abdomen (Distension,..)', 'Mucosa, conjunctiva', 'Signs of danger present', 'Chlorhexidine for umbilical cord care', 'Neurological examination (Alert or lethargic)', 'Skin', 'State of the anus', 'Urine output']);
	?>

    <!-- Optional: Next consultation -->
    <div class="col-md-6 mb-4">
        <label for="">Next consultation</label>
        <input type="date" name="next-consultation" class="form-control" data-field="next-consultation">
    </div>

</body>


</html>
<!-- <div id="alertBox"></div> -->
<script>
document.addEventListener('DOMContentLoaded', () => {

    const patientId = document.getElementById('patient_id')?.value;
    if (!patientId) return;

    // ------------------------------
    // Table alert
    // ------------------------------
    function showTableAlert(tableId, message, type = "success") {
        const box = document.getElementById(`${tableId}-message`);
        if (!box) return;

        box.innerHTML = `
            <div style="
                padding:8px; 
                border-radius:4px; 
                margin-bottom:5px;
                background:${type === "success" ? "#d4edda" : "#f8d7da"};
                color:${type === "success" ? "#155724" : "#721c24"};
                border:1px solid ${type === "success" ? "#c3e6cb" : "#f5c6cb"};
            ">
                ${message}
            </div>
        `;
    }

    // ------------------------------
    // AUTO SAVE: CPoN or comment
    // ------------------------------
    async function autoSave(tableId, sectionName, complaint, rowIndex, field, value, isComment = false) {
        const payload = {
            patient_id: patientId,
            section: sectionName,
            complaint: complaint,
            row_index: rowIndex
        };

        if (isComment) {
            payload.comment_field = field;
            payload.comment_value = value;
        } else {
            payload.cpon_field = field;
            payload.value = value;
        }

        try {
            const res = await fetch("../labour-guide/save-cpon.php", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json"
                },
                body: JSON.stringify(payload)
            });
            const result = await res.json();

            if (result.status === "success") {
                showTableAlert(tableId, `Saved: ${complaint} → ${field}`);
            } else {
                showTableAlert(tableId, result.message || "Save failed", "danger");
            }
        } catch (err) {
            showTableAlert(tableId, "Network error", "danger");
            console.error("Save error:", err);
        }
    }

    // ------------------------------
    // LOAD row data
    // ------------------------------
    async function loadRowData(tableId, sectionName, complaint, row, rowIndex, isMotherExam) {
        try {
            const res = await fetch("../labour-guide/save-cpon.php", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json"
                },
                body: JSON.stringify({
                    action: "load",
                    patient_id: patientId,
                    section: sectionName,
                    complaint
                })
            });
            const result = await res.json();
            if (result.status !== "success" || !result.data) return;

            const rowData = result.data.find(r => Number(r.row_index) === Number(rowIndex));
            if (!rowData) return;

            // Fill CPoN inputs
            row.querySelectorAll("input.cpon").forEach(input => {
                const key = input.dataset.cpon;
                if (rowData[key] !== undefined) input.value = rowData[key];
            });

            // Fill comments (skip Mother's Exam)
            if (!isMotherExam) {
                row.querySelectorAll("textarea.overall-comment").forEach(textarea => {
                    const key = `overall_comment_${textarea.dataset.cpon}`;
                    if (rowData[key] !== undefined) textarea.value = rowData[key];
                });
            }
        } catch (err) {
            console.error("LOAD ERROR:", err);
        }
    }

    // ------------------------------
    // Bind tables
    // ------------------------------
    document.querySelectorAll("table.table-bordered").forEach(table => {
        const tableId = table.id;
        const header = table.closest(".card")?.querySelector(".card-header span");
        const sectionName = header ? header.textContent.trim() : tableId;
        const isMotherExam = (sectionName === "Mother's Exam");

        const rows = table.querySelectorAll("tbody tr");

        rows.forEach((row, rowIndex) => {
            const complaintInput = row.querySelector("[data-field='complaint']");
            const complaint = complaintInput ? complaintInput.value : "Overall Comments";

            // SAVE CPoN
            row.querySelectorAll("input.cpon").forEach(input => {
                let timeout;
                const field = input.dataset.cpon;
                input.addEventListener("input", () => {
                    clearTimeout(timeout);
                    timeout = setTimeout(() => {
                        autoSave(tableId, sectionName, complaint,
                            rowIndex, field, input.value);
                    }, 500);
                });
            });

            // SAVE comments
            if (!isMotherExam) {
                row.querySelectorAll("textarea.overall-comment").forEach(textarea => {
                    let timeout;
                    const field = textarea.dataset.cpon;
                    textarea.addEventListener("input", () => {
                        clearTimeout(timeout);
                        timeout = setTimeout(() => {
                            autoSave(tableId, sectionName, complaint,
                                rowIndex, field, textarea.value,
                                true);
                        }, 500);
                    });
                });
            }

            // LOAD row data
            loadRowData(tableId, sectionName, complaint, row, rowIndex, isMotherExam);
        });
    });

    // ------------------------------
    // NEXT CONSULTATION
    // ------------------------------
    const nextInput = document.querySelector("input[data-field='next-consultation']");

    async function loadNextConsultation() {
        if (!nextInput) return;
        try {
            const res = await fetch("../labour-guide/save-cpon.php", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json"
                },
                body: JSON.stringify({
                    action: "load_next_consultation",
                    patient_id: patientId
                })
            });
            const result = await res.json();
            if (result.status === "success" && result.next_consultation) {
                nextInput.value = result.next_consultation;
            }
        } catch (err) {
            console.error("Failed to load next consultation:", err);
        }
    }

    loadNextConsultation();

    if (nextInput) {
        let timeout;
        nextInput.addEventListener("input", () => {
            clearTimeout(timeout);
            timeout = setTimeout(async () => {
                try {
                    const res = await fetch("../labour-guide/save-cpon.php", {
                        method: "POST",
                        headers: {
                            "Content-Type": "application/json"
                        },
                        body: JSON.stringify({
                            patient_id: patientId,
                            next_consultation: nextInput.value
                        })
                    });
                    const result = await res.json();
                    if (result.status === "success") console.log("Next consultation saved");
                    else console.error(result.message ||
                        "Failed to save next consultation");
                } catch (err) {
                    console.error("Network error saving next consultation", err);
                }
            }, 500);
        });
    }

});
</script>