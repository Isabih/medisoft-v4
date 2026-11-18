<?php
/**
 * CBHI Invoice Page
 * Standalone invoice page with modern design
 */

session_start();
require_once __DIR__ . '/cbhi_role_guard.php';
cbhi_require_access();
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    include(__DIR__ . '/../link.php');
    require_once __DIR__ . '/cbhi_invoice_helpers.php';
} catch (Exception $e) {
    die("Error including link.php: " . $e->getMessage());
}

// Check authentication
if (!isset($_SESSION['valid_user'])) {
    header("Location: ../login.php");
    exit;
}

$user = $_SESSION['valid_user'];
$name = $_SESSION['name'];

// Get date range parameters
$start_date = isset($_GET['start_date']) ? mysqli_real_escape_string($link, $_GET['start_date']) : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? mysqli_real_escape_string($link, $_GET['end_date']) : date('Y-m-d');

$invoice = cbhi_invoice_data($link, $start_date, $end_date);
$facility = $invoice['facility'];
$summary = $invoice['summary'];
$ordered_items = $invoice['items'];
$total_claims = $summary['total_claims'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CBHI Invoice</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f4f6f9;
            padding: 20px;
        }

        .invoice-container {
            max-width: 900px;
            margin: 0 auto;
            background: #fff;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            page-break-inside: avoid;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #0d6efd;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }

        .facility-info h2 {
            margin: 0;
            color: #0d6efd;
            font-size: 22px;
            font-weight: 700;
        }

        .facility-info p {
            margin: 4px 0;
            color: #475569;
            font-size: 12px;
            line-height: 1.4;
        }

        .invoice-title {
            text-align: right;
            min-width: 250px;
            padding-top: 94px;
        }

        .invoice-title h1 {
            margin: 0;
            color: #198754;
            font-size: 30px;
            font-weight: 700;
        }

        .invoice-details {
            margin-top: 8px;
        }

        .invoice-details p {
            margin: 4px 0;
            color: #475569;
            font-size: 12px;
        }

        .invoice-details strong {
            color: #1e293b;
        }

        .details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 20px;
        }

        .card {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid #0d6efd;
        }

        .card h3 {
            margin: 0 0 10px 0;
            font-size: 13px;
            color: #0f172a;
            font-weight: 600;
        }

        .card p {
            margin: 6px 0;
            font-size: 12px;
            color: #475569;
            line-height: 1.4;
        }

        .card strong {
            color: #1e293b;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        table th {
            background: linear-gradient(135deg, #0d6efd 0%, #0056b3 100%);
            color: white;
            padding: 10px;
            text-align: left;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        table th:last-child {
            text-align: right;
        }

        table .amount-col {
            text-align: right;
        }

        table td {
            padding: 8px 10px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 12px;
            color: #475569;
        }

        table td:last-child {
            text-align: right;
            font-weight: 600;
            color: #1e293b;
            white-space: nowrap;
        }

        table tr:nth-child(even) {
            background: #f8fafc;
        }

        table tr:hover {
            background: #f1f5f9;
        }

        .copay-row td {
            color: #64748b !important;
            font-style: italic;
        }

        .total-row {
            background: linear-gradient(135deg, #198754 0%, #146c43 100%) !important;
            color: white !important;
        }

        .total-row td {
            color: white !important;
            font-weight: 700;
            font-size: 13px;
        }

        .footer {
            margin-top: 20px;
            text-align: center;
            color: #64748b;
            font-size: 12px;
            padding-top: 15px;
            border-top: 1px solid #e2e8f0;
        }

        .action-bar {
            margin-top: 20px;
            display: flex;
            justify-content: center;
            gap: 12px;
        }

        .btn {
            padding: 12px 28px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #0d6efd 0%, #0056b3 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(13, 110, 253, 0.4);
        }

        .btn-secondary {
            background: #64748b;
            color: white;
        }

        .btn-secondary:hover {
            background: #475569;
            transform: translateY(-2px);
        }

        @media print {
            body {
                background: white;
                padding: 0;
            }
            .invoice-container {
                box-shadow: none;
                padding: 10px;
                max-width: 100%;
                margin: 0;
                page-break-inside: avoid;
            }
            .action-bar {
                display: none;
            }
            @page {
                size: A4;
                margin: 10mm;
            }
        }

        @media(max-width: 768px) {
            .details {
                grid-template-columns: 1fr;
            }
            .header {
                flex-direction: column;
                gap: 20px;
            }
            .invoice-title {
                text-align: left;
            }
        }

        .invoice-container {
            max-width: 794px;
            border-radius: 0;
            box-shadow: none;
            color: #111827;
            padding: 34px 42px;
            position: relative;
        }

        .header {
            border-bottom: 0;
            align-items: flex-start;
            margin-bottom: 28px;
            padding-bottom: 0;
        }

        .facility-info h2 {
            color: #111827;
            font-size: 18px;
            margin-bottom: 16px;
        }

        .invoice-title h1 {
            color: #111827;
            font-size: 28px;
            margin-bottom: 18px;
        }

        .invoice-logo {
            display: block;
            width: 75px;
            height: auto;
            position: absolute;
            top: 64px;
            right: 30px;
        }

        .invoice-section-title {
            font-size: 15px;
            font-weight: 700;
            margin-bottom: 12px;
        }

        .invoice-line {
            display: grid;
            grid-template-columns: 140px minmax(0, 1fr);
            gap: 12px;
            margin: 7px 0;
            font-size: 13px;
            line-height: 1.35;
        }

        .invoice-line .label {
            color: #374151;
            font-weight: 600;
        }

        .invoice-line .value {
            color: #111827;
        }

        .invoice-title .invoice-line {
            grid-template-columns: 112px 1fr;
            text-align: left;
        }

        table {
            border-radius: 0;
            box-shadow: none;
            border: 1px solid #d1d5db;
        }

        table th {
            background: #f3f4f6;
            color: #111827;
            letter-spacing: 0;
            text-transform: none;
            border-bottom: 1px solid #d1d5db;
            font-size: 13px;
        }

        table td {
            color: #111827;
            border-bottom: 1px solid #e5e7eb;
            font-size: 13px;
        }

        .invoice-category-row td {
            border-bottom: 1px solid #d8dee8;
        }

        .invoice-summary-row td {
            color: #64748b;
            border-bottom: 0;
        }

        .invoice-summary-row .summary-label,
        .invoice-summary-row .amount-col {
            border-bottom: 1px solid #d8dee8;
            padding-top: 10px;
            padding-bottom: 10px;
        }

        .invoice-summary-row .amount-col {
            color: #111827;
        }

        .invoice-spacer {
            width: 24%;
            border-bottom: 0 !important;
        }

        table tr:nth-child(even),
        table tr:hover {
            background: #ffffff;
        }

        .total-row {
            background: #ffffff !important;
        }

        .total-row td {
            color: #111827 !important;
            font-size: 18px;
            font-weight: 800;
            padding-top: 14px;
            padding-bottom: 14px;
            border-bottom: 0;
        }

        .total-row .summary-label,
        .total-row .amount-col {
            border-bottom: 0;
        }

        .footer {
            display: none;
        }

        @media print {
            .invoice-container {
                padding: 0;
            }
        }

        .invoice-container {
            width: min(100%, 760px);
            padding: 24px 34px;
        }

        .header {
            margin-bottom: 18px;
        }

        .facility-info h2 {
            font-size: 17px;
            margin-bottom: 10px;
        }

        .invoice-title h1 {
            font-size: 25px;
            margin-bottom: 10px;
        }

        .invoice-logo {
            width: 75px;
            top: 64px;
            right: 30px;
        }

        .invoice-section-title {
            font-size: 14px;
            margin-bottom: 7px;
        }

        .invoice-line {
            grid-template-columns: 128px minmax(0, 1fr);
            gap: 10px;
            margin: 4px 0;
            font-size: 12px;
            line-height: 1.2;
        }

        .invoice-title .invoice-line {
            grid-template-columns: 104px 1fr;
        }

        table th,
        table td {
            padding: 5px 10px;
            font-size: 12px;
        }

        .invoice-summary-row .summary-label,
        .invoice-summary-row .amount-col {
            padding-top: 6px;
            padding-bottom: 6px;
        }

        .total-row td {
            font-size: 16px;
            padding-top: 9px;
            padding-bottom: 4px;
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 6mm;
            }

            html,
            body {
                width: 100%;
                height: auto;
            }

            body {
                background: #ffffff;
                padding: 0;
            }

            .invoice-container {
                width: 100%;
                max-width: none;
                margin: 0;
                padding: 0;
                page-break-inside: avoid;
                break-inside: avoid;
            }

            .header {
                margin-bottom: 12px;
            }

            .facility-info h2 {
                font-size: 16px;
                margin-bottom: 8px;
            }

            .invoice-title h1 {
                font-size: 23px;
                margin-bottom: 8px;
            }

            .invoice-title {
                padding-top: 88px;
            }

            .invoice-logo {
                width: 75px;
                top: 64px;
                right: 24px;
            }

            .invoice-section-title {
                font-size: 13px;
                margin-bottom: 5px;
            }

            .invoice-line {
                margin: 3px 0;
                font-size: 11px;
                line-height: 1.14;
            }

            table th,
            table td {
                padding: 4px 8px;
                font-size: 11.5px;
            }

            .invoice-summary-row .summary-label,
            .invoice-summary-row .amount-col {
                padding-top: 5px;
                padding-bottom: 5px;
            }

            .total-row td {
                font-size: 15.5px;
                padding-top: 8px;
                padding-bottom: 0;
            }
        }
    </style>
</head>
<body>

<div class="invoice-container">
    <img class="invoice-logo" src="rssb-logo.png" alt="RSSB">

    <div class="header">
        <div class="facility-info">
            <h2><?= htmlspecialchars($facility['name']) ?></h2>
            <div class="invoice-line"><span class="label">Code FOSA</span><span class="value"><?= htmlspecialchars($facility['fosa']) ?></span></div>
            <div class="invoice-line"><span class="label">Facility type</span><span class="value"><?= htmlspecialchars($facility['type']) ?></span></div>
            <div class="invoice-line"><span class="label">Category</span><span class="value"><?= htmlspecialchars($facility['category']) ?></span></div>
            <div class="invoice-line"><span class="label">Bank name</span><span class="value"><?= htmlspecialchars($facility['bank']) ?></span></div>
            <div class="invoice-line"><span class="label">Bank account name</span><span class="value"><?= htmlspecialchars($facility['account_name']) ?></span></div>
            <div class="invoice-line"><span class="label">Account number</span><span class="value"><?= htmlspecialchars($facility['account_number']) ?></span></div>
            <div class="invoice-line"><span class="label">Location</span><span class="value"><?= htmlspecialchars($facility['address']) ?></span></div>
        </div>

        <div class="invoice-title">
            <h1>Invoice</h1>
            <div class="invoice-section-title">Invoice details</div>
            <div class="invoice-line"><span class="label">Invoice period</span><span class="value"><?= htmlspecialchars($invoice['period']) ?></span></div>
            <div class="invoice-line"><span class="label">Invoicing date</span><span class="value"><?= htmlspecialchars($invoice['invoice_date']) ?></span></div>
            <div class="invoice-line"><span class="label">Patient vouchers</span><span class="value"><?= number_format($total_claims) ?></span></div>
            <div class="invoice-line"><span class="label">Status</span><span class="value"><?= htmlspecialchars($invoice['status']) ?></span></div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th colspan="2">Designation</th>
                <th class="amount-col">Total amount (RWF)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($ordered_items as $item): ?>
                <?php 
                $section = $item['section'] ?? 'category';
                $row_class = $section === 'total' ? 'total-row' : ($section === 'summary' ? 'invoice-summary-row' : 'invoice-category-row');
                ?>
                <tr<?= $row_class ? ' class="' . $row_class . '"' : '' ?>>
                    <?php if ($section === 'category'): ?>
                        <td colspan="2"><?= htmlspecialchars($item['description']) ?></td>
                    <?php else: ?>
                        <td class="invoice-spacer"></td>
                        <td class="summary-label"><?= htmlspecialchars($item['description']) ?></td>
                    <?php endif; ?>
                    <td class="amount-col"><?= htmlspecialchars($item['amount_label']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="footer">
        <p>Generated by Medisoft System on <?= date('d M Y H:i') ?> by <?= htmlspecialchars($name) ?></p>
    </div>
    
    <div class="action-bar">
        <button onclick="window.print()" class="btn btn-primary">
            <i class="fas fa-print"></i> Print Invoice
        </button>
        <button onclick="window.close()" class="btn btn-secondary">
            <i class="fas fa-times"></i> Close
        </button>
    </div>
</div>

</body>
</html>
