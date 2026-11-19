<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['valid_user'])) {
    header('Location: ../login.php');
    exit;
}

$role = strtolower(trim((string) ($_SESSION['post'] ?? '')));

if (!in_array($role, ['admin', 'accountant'], true)) {
    http_response_code(403);
    exit('Access denied. Cashier permissions are required.');
}

$today = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Cashier Dashboard | Medisoft</title>
<style>
* { box-sizing: border-box; }
body {
    margin: 0;
    background: #f3f6fb;
    color: #172b4d;
    font: 15px Arial, sans-serif;
}
header {
    background: #193b6d;
    color: white;
    padding: 24px 5%;
}
header h1 { margin: 0 0 8px; font-size: 26px; }
header p { margin: 0; color: #d7e4f6; }
main { max-width: 1200px; margin: 30px auto; padding: 0 20px; }
.heading { margin-bottom: 25px; }
.heading h2 { margin: 0 0 8px; }
.muted { color: #67768a; line-height: 1.6; }
.grid {
    display: grid;
    grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr);
    gap: 22px;
    align-items: start;
}
.card {
    background: white;
    border: 1px solid #dfe7f1;
    border-radius: 15px;
    padding: 26px;
    box-shadow: 0 4px 18px rgba(20, 45, 85, .04);
}
.card h3 { margin: 0 0 12px; font-size: 21px; }
label {
    display: block;
    font-weight: bold;
    margin: 20px 0 8px;
}
input {
    display: block;
    width: 100%;
    padding: 14px;
    border: 1px solid #ccd8e8;
    border-radius: 9px;
    font: inherit;
}
input:focus {
    outline: 2px solid #7eb9f3;
    border-color: #1675c4;
}
button {
    display: block;
    width: 100%;
    margin-top: 24px;
    padding: 15px;
    background: #1769b5;
    border: none;
    border-radius: 9px;
    color: white;
    font: inherit;
    font-weight: bold;
    cursor: pointer;
}
button:hover { background: #12558f; }
.info {
    background: #eef5fc;
    padding: 17px;
    border-radius: 10px;
    margin-top: 18px;
    line-height: 1.6;
}
.step {
    display: flex;
    gap: 12px;
    padding: 14px 0;
    border-bottom: 1px solid #edf0f5;
}
.step:last-child { border-bottom: 0; }
.number {
    flex: 0 0 30px;
    height: 30px;
    display: grid;
    place-items: center;
    border-radius: 50%;
    background: #e6f1fc;
    color: #1769b5;
    font-weight: bold;
}
.step strong { display: block; margin-bottom: 5px; }
footer {
    margin-top: 26px;
    color: #8995a8;
    font-size: 12px;
}
@media (max-width: 850px) {
    .grid { grid-template-columns: 1fr; }
    .card { padding: 20px; }
}
</style>
</head>
<body>
<header>
    <h1>Medisoft · Cashier Dashboard</h1>
    <p>Patient payments and receipt review</p>
</header>

<main>
    <div class="heading">
        <h2>Cashier Workspace</h2>
        <p class="muted">
            Find a patient visit and review available payment methods.
        </p>
    </div>

    <div class="grid">
        <section class="card">
            <h3>Find Patient Payment</h3>
            <p class="muted">
                Enter the patient's Medisoft ID and the visit date.
            </p>

            <form action="payment-review.php" method="get">
                <label for="client_id">Patient ID</label>
                <input
                    id="client_id"
                    name="client_id"
                    type="number"
                    min="1"
                    step="1"
                    placeholder="Enter patient ID"
                    required
                    autofocus
                >

                <label for="date">Visit Date</label>
                <input
                    id="date"
                    name="date"
                    type="date"
                    value="<?= htmlspecialchars(
                        $today,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                    required
                >

                <button type="submit">
                    Review Patient Payment
                </button>
            </form>

            <div class="info">
                <strong>Payment safety</strong>
                <div class="muted">
                    Opening a patient payment review does not
                    create a receipt or initiate an IremboPay payment.
                </div>
            </div>
        </section>

        <aside class="card">
            <h3>Cashier Workflow</h3>

            <div class="step">
                <span class="number">1</span>
                <div>
                    <strong>Select Patient</strong>
                    <span class="muted">
                        Enter the correct patient ID and visit date.
                    </span>
                </div>
            </div>

            <div class="step">
                <span class="number">2</span>
                <div>
                    <strong>Review Invoice</strong>
                    <span class="muted">
                        Check the outstanding services and amount.
                    </span>
                </div>
            </div>

            <div class="step">
                <span class="number">3</span>
                <div>
                    <strong>Choose Payment Method</strong>
                    <span class="muted">
                        Cash or IremboPay, subject to payment checks.
                    </span>
                </div>
            </div>

            <div class="step">
                <span class="number">4</span>
                <div>
                    <strong>Review Receipts</strong>
                    <span class="muted">
                        See previously recorded receipts for the visit.
                    </span>
                </div>
            </div>
        </aside>
    </div>

    <footer>
        Medisoft Cashier · Secure payment management
    </footer>
</main>
</body>
</html>
