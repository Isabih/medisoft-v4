<?php
/**
 * Pharmacy-wide schema installer / self-healing bootstrap.
 *
 * Mirrors rms/setup_verification.php's pattern (hardcoded CREATE TABLE IF NOT EXISTS list
 * + information_schema-driven report) but covers every table the WHOLE pharmacy directory
 * references, not just the RMS integration tables, so a fresh install no longer needs the
 * reference SQL dump (db/gisenyi_198.sql) imported by hand. Loaded automatically at the top
 * of pharmacy/stock/index.php and pharmacy/dispense/index.php.
 *
 * This file is fully independent and additive: it does not modify, require, or get required
 * by _rms_tables.php, _rms_sync_lib.php, _stock_count_tables.php, _dist_count_tables.php,
 * rms/setup_verification.php, rms/save_order.php, rms/delivery_confirmation_save_helper.php,
 * or any other existing schema file. Those keep creating their own tables exactly as before;
 * this file's CREATE TABLE IF NOT EXISTS statements for the same tables are redundant-but-
 * harmless copies (idempotent), so both can run safely on the same request. Every CREATE
 * TABLE below was built from the LIVE database's own SHOW CREATE TABLE output (captured
 * 2026-09-23 against the "kibungo" database from link.php), not from db/gisenyi_198.sql,
 * because the static dump has drifted from the live schema (different charsets, a few
 * columns present live that the dump doesn't define, etc).
 *
 * Deliberately OUT of scope (product decision, 2026-09-23):
 *   - users                                       : account/auth table, not a pharmacy concern.
 *   - orders                                      : shared clinical-order table used by both
 *                                                    pharmacy dispense and lab; on this system it
 *                                                    already exists from the main install. See the
 *                                                    posologies handling below for how a pharmacy-only
 *                                                    install (where `orders` doesn't exist yet) is
 *                                                    handled without it.
 *   - patients, insurance_patients, diag_client    : patient-registry tables. Deep, FK-heavy, and
 *                                                    not pharmacy-specific; left to the main system
 *                                                    installer rather than replicated here.
 *
 * Usage:
 *   Silent, from another page (this is how pharmacy/stock/index.php and
 *   pharmacy/dispense/index.php use it):
 *       require_once __DIR__ . '/../setup_verification.php'; // adjust the relative path
 *       ensure_pharmacy_tables($pdo);
 *
 *   Standalone diagnostic, loaded directly in a browser (like rms/setup_verification.php):
 *       GET pharmacy/setup_verification.php            -> HTML report
 *       GET pharmacy/setup_verification.php?json=1      -> JSON report
 */

function ensure_pharmacy_tables(PDO $pdo)
{
    static $done = false;
    static $lastReport = [];
    if ($done) {
        return $lastReport;
    }
    $done = true;

    $report = [];

    $tableExists = function (string $name) use ($pdo): bool {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?"
        );
        $stmt->execute([$name]);
        return (int) $stmt->fetchColumn() > 0;
    };

    // ---------------------------------------------------------------------
    // Core pharmacy catalogue / stock / requisition / loss tables.
    // These have no existing self-healing bootstrap elsewhere in the codebase,
    // so this file is their only source of truth for a fresh install.
    // ---------------------------------------------------------------------
    $statements = [];

    $statements['products'] = "CREATE TABLE IF NOT EXISTS products (
        prod_id INT NOT NULL AUTO_INCREMENT,
        description TEXT NOT NULL,
        type VARCHAR(20) NOT NULL,
        full_desc TEXT NOT NULL,
        code VARCHAR(50) NOT NULL,
        unit_price FLOAT NOT NULL DEFAULT 0,
        date DATE DEFAULT NULL,
        insured TINYINT NOT NULL DEFAULT 1,
        qtty INT NOT NULL DEFAULT 0,
        min_qty INT NOT NULL DEFAULT 0,
        urg_qty INT NOT NULL DEFAULT 0,
        verified INT NOT NULL DEFAULT 0,
        rssb INT NOT NULL DEFAULT 0,
        ncds VARCHAR(5) NOT NULL DEFAULT '0',
        batchno VARCHAR(30) DEFAULT NULL,
        expdate DATE DEFAULT NULL,
        PRIMARY KEY (prod_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8";

    $statements['stock'] = "CREATE TABLE IF NOT EXISTS stock (
        stock_id INT NOT NULL AUTO_INCREMENT,
        prod_id INT NOT NULL,
        date DATE NOT NULL,
        from_to VARCHAR(70) NOT NULL,
        batchno VARCHAR(30) NOT NULL,
        expdate DATE NOT NULL,
        received INT DEFAULT NULL,
        issued INT DEFAULT 0,
        balance INT NOT NULL,
        observation TEXT,
        user INT NOT NULL,
        PRIMARY KEY (stock_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci";

    $statements['consommables'] = "CREATE TABLE IF NOT EXISTS consommables (
        id INT NOT NULL AUTO_INCREMENT,
        name_consommable TEXT NOT NULL,
        type VARCHAR(20) NOT NULL,
        full_desc TEXT NOT NULL,
        code VARCHAR(50) NOT NULL,
        unit_price FLOAT NOT NULL DEFAULT 0,
        date DATE DEFAULT NULL,
        insured TINYINT NOT NULL DEFAULT 1,
        qtty INT NOT NULL DEFAULT 99000,
        min_qty INT NOT NULL DEFAULT 0,
        urg_qty INT NOT NULL DEFAULT 0,
        rssb INT NOT NULL DEFAULT 0,
        PRIMARY KEY (id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8";

    $statements['req'] = "CREATE TABLE IF NOT EXISTS req (
        req_id INT NOT NULL,
        req_number INT NOT NULL,
        prod_id INT NOT NULL,
        prev_qtty INT NOT NULL DEFAULT 0,
        order_qtty INT NOT NULL,
        confirmed INT NOT NULL DEFAULT 0,
        date DATE NOT NULL,
        user_id INT NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1";

    $statements['req_code'] = "CREATE TABLE IF NOT EXISTS req_code (
        req_number INT NOT NULL,
        facility_id VARCHAR(30) NOT NULL DEFAULT 'main',
        prod_id INT NOT NULL,
        period VARCHAR(30) NOT NULL DEFAULT '0',
        date DATE NOT NULL DEFAULT '1000-01-01',
        time TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        comment VARCHAR(100) NOT NULL DEFAULT 'none',
        confirmed INT NOT NULL DEFAULT 0,
        confirm_dist INT NOT NULL DEFAULT 0,
        user_id INT NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1";

    $statements['req_consum_rec'] = "CREATE TABLE IF NOT EXISTS req_consum_rec (
        req_id INT NOT NULL,
        req_number INT NOT NULL,
        consum_id INT NOT NULL,
        prev_qtty INT NOT NULL DEFAULT 0,
        order_qtty INT NOT NULL,
        confirmed INT NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1";

    $statements['req_code_consum_rec'] = "CREATE TABLE IF NOT EXISTS req_code_consum_rec (
        req_number INT NOT NULL,
        facility_id VARCHAR(30) NOT NULL DEFAULT 'main',
        consum_id INT NOT NULL,
        period VARCHAR(30) NOT NULL DEFAULT '0',
        date DATE NOT NULL DEFAULT '1000-01-01',
        time TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        comment VARCHAR(100) NOT NULL DEFAULT 'none',
        confirmed INT NOT NULL DEFAULT 0,
        user_id INT NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1";

    $statements['cons_req_code'] = "CREATE TABLE IF NOT EXISTS cons_req_code (
        req_number INT NOT NULL,
        facility_id VARCHAR(30) NOT NULL DEFAULT 'main',
        period VARCHAR(30) NOT NULL DEFAULT '0',
        date DATE NOT NULL,
        time TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        comment VARCHAR(100) NOT NULL DEFAULT 'none',
        confirmed INT NOT NULL DEFAULT 0,
        user_id INT NOT NULL DEFAULT 0,
        online INT DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";

    $statements['perte'] = "CREATE TABLE IF NOT EXISTS perte (
        id_perte INT NOT NULL AUTO_INCREMENT,
        comment VARCHAR(100) NOT NULL,
        date DATE NOT NULL,
        period VARCHAR(30) NOT NULL,
        prod_id INT NOT NULL,
        time TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        user_id INT NOT NULL,
        qtty INT NOT NULL,
        online INT DEFAULT 0,
        PRIMARY KEY (id_perte)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1";

    $statements['perte_consum'] = "CREATE TABLE IF NOT EXISTS perte_consum (
        id_perte INT NOT NULL AUTO_INCREMENT,
        comment VARCHAR(100) NOT NULL,
        date DATE NOT NULL,
        period VARCHAR(30) NOT NULL,
        consum_id INT NOT NULL,
        time TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        user_id INT NOT NULL,
        qtty INT NOT NULL,
        online INT DEFAULT 0,
        PRIMARY KEY (id_perte)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1";

    $statements['internal'] = "CREATE TABLE IF NOT EXISTS internal (
        service_id INT NOT NULL AUTO_INCREMENT,
        location VARCHAR(30) NOT NULL,
        responsable VARCHAR(30) NOT NULL DEFAULT 'not registered',
        phone VARCHAR(30) NOT NULL DEFAULT 'not registered',
        online INT DEFAULT 0,
        PRIMARY KEY (service_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1";

    $statements['services'] = "CREATE TABLE IF NOT EXISTS services (
        id INT NOT NULL AUTO_INCREMENT,
        service VARCHAR(120) NOT NULL,
        PRIMARY KEY (id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci";

    $statements['insurances'] = "CREATE TABLE IF NOT EXISTS insurances (
        id INT NOT NULL AUTO_INCREMENT,
        insurance VARCHAR(80) NOT NULL,
        PRIMARY KEY (id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci";

    $statements['diags'] = "CREATE TABLE IF NOT EXISTS diags (
        id INT NOT NULL AUTO_INCREMENT,
        code VARCHAR(30) NOT NULL DEFAULT 'NUM-00',
        english TEXT NOT NULL,
        french TEXT NOT NULL,
        online INT DEFAULT 0,
        PRIMARY KEY (id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci";

    $statements['address'] = "CREATE TABLE IF NOT EXISTS address (
        address_id INT NOT NULL AUTO_INCREMENT,
        province VARCHAR(30) NOT NULL DEFAULT 'Not Registered',
        district VARCHAR(30) NOT NULL,
        hospital VARCHAR(30) NOT NULL DEFAULT 'not registered',
        hc VARCHAR(30) NOT NULL DEFAULT 'not registered',
        titulaire VARCHAR(20) NOT NULL,
        comptable VARCHAR(20) NOT NULL,
        fosaid VARCHAR(6) NOT NULL,
        percentage INT NOT NULL DEFAULT 0,
        offline INT NOT NULL DEFAULT 0,
        PRIMARY KEY (address_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1";

    // ---------------------------------------------------------------------
    // Tables that already have their own self-healing bootstrap elsewhere
    // (e.g. _rms_tables.php, _rms_sync_lib.php, _stock_count_tables.php,
    // _dist_count_tables.php, delivery_confirmation_save_helper.php, and
    // rms/*.php files). Mirrored here verbatim from those files, matching the
    // "add one more independent copy" decision - both this file and the
    // original bootstrap may run on the same request without conflict.
    // ---------------------------------------------------------------------
    $statements['purchase_orders'] = "CREATE TABLE IF NOT EXISTS purchase_orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_number VARCHAR(100) NOT NULL,
        facility_id VARCHAR(100) NOT NULL,
        program VARCHAR(100) NOT NULL,
        order_date DATE NOT NULL,
        delivery_date DATE NULL,
        status VARCHAR(50) NOT NULL,
        created_by VARCHAR(150) NOT NULL,
        total_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY (order_number)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    $statements['purchase_order_items'] = "CREATE TABLE IF NOT EXISTS purchase_order_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        npc_code VARCHAR(100) NOT NULL,
        item_name VARCHAR(255) NOT NULL,
        quantity INT NOT NULL DEFAULT 0,
        price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (order_id) REFERENCES purchase_orders(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    $statements['rms_products'] = "CREATE TABLE IF NOT EXISTS rms_products (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        npc_code VARCHAR(20) NOT NULL,
        program VARCHAR(10) NOT NULL,
        material_description TEXT,
        material_type VARCHAR(10) DEFAULT NULL,
        UNIQUE KEY unique_npc_code (npc_code),
        KEY idx_program (program)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    $statements['rms_products_pending'] = "CREATE TABLE IF NOT EXISTS rms_products_pending (
        id INT AUTO_INCREMENT PRIMARY KEY,
        npc_code VARCHAR(50) UNIQUE,
        material_description VARCHAR(255),
        material_type VARCHAR(50),
        program VARCHAR(50),
        fetched_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        reviewed BOOLEAN DEFAULT FALSE,
        approved BOOLEAN DEFAULT FALSE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    $statements['rms_fetch_log'] = "CREATE TABLE IF NOT EXISTS rms_fetch_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        endpoint VARCHAR(255),
        fetch_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        status VARCHAR(50),
        new_products_count INT,
        error_message TEXT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    $statements['rms_settings'] = "CREATE TABLE IF NOT EXISTS rms_settings (
        k VARCHAR(64) NOT NULL PRIMARY KEY,
        v TEXT NULL,
        updated_at DATETIME NULL,
        updated_by VARCHAR(120) NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    $statements['rms_product_map'] = "CREATE TABLE IF NOT EXISTS rms_product_map (
        prod_id INT NOT NULL PRIMARY KEY,
        rssb_npc_code VARCHAR(50) NULL,
        rms_npc_code VARCHAR(20) NOT NULL,
        mapped_by INT NULL,
        mapped_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_rms_npc (rms_npc_code)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    $statements['rms_consumption_log'] = "CREATE TABLE IF NOT EXISTS rms_consumption_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        submission_id VARCHAR(80) NOT NULL,
        source_system VARCHAR(40) NOT NULL,
        period_start DATE NOT NULL,
        period_end DATE NOT NULL,
        status VARCHAR(30) NULL,
        rms_reference VARCHAR(80) NULL,
        http_code INT NULL,
        total_lines INT NOT NULL DEFAULT 0,
        accepted_lines INT NOT NULL DEFAULT 0,
        warning_lines INT NOT NULL DEFAULT 0,
        rejected_lines INT NOT NULL DEFAULT 0,
        message VARCHAR(255) NULL,
        request_json MEDIUMTEXT NULL,
        response_json MEDIUMTEXT NULL,
        sent_by INT NULL,
        sent_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_submission (submission_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    $statements['rms_sync_runs'] = "CREATE TABLE IF NOT EXISTS rms_sync_runs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        started_at DATETIME NOT NULL,
        finished_at DATETIME NULL,
        trigger_by VARCHAR(40) NOT NULL DEFAULT 'scheduler',
        actions_json MEDIUMTEXT NULL,
        sent INT NOT NULL DEFAULT 0,
        errors INT NOT NULL DEFAULT 0,
        summary VARCHAR(255) NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    $statements['rms_pharmacy_submission_log'] = "CREATE TABLE IF NOT EXISTS rms_pharmacy_submission_log (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        submission_id VARCHAR(128) NOT NULL,
        source_system VARCHAR(64) NOT NULL,
        facility_id VARCHAR(64) NOT NULL,
        facility_name VARCHAR(255) NOT NULL,
        period_start DATE NOT NULL,
        period_end DATE NOT NULL,
        submitted_at DATETIME NOT NULL,
        payload_hash CHAR(64) NOT NULL,
        status ENUM('pending','sent','failed','duplicate') NOT NULL DEFAULT 'pending',
        response_code INT NULL,
        response_body LONGTEXT NULL,
        error_message TEXT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_rms_submission (submission_id),
        KEY idx_rms_period (facility_id, period_start, period_end),
        KEY idx_rms_hash (payload_hash)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $statements['stock_suppliers'] = "CREATE TABLE IF NOT EXISTS stock_suppliers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(150) NOT NULL,
        phone VARCHAR(40) NULL,
        contact VARCHAR(150) NULL,
        notes VARCHAR(255) NULL,
        created_by INT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_supplier_name (name)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    $statements['stock_count_sessions'] = "CREATE TABLE IF NOT EXISTS stock_count_sessions (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        started_by INT NOT NULL,
        started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        status ENUM('open','closed') NOT NULL DEFAULT 'open',
        note VARCHAR(255) NULL,
        closed_by INT NULL,
        closed_at DATETIME NULL,
        PRIMARY KEY (id),
        KEY idx_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    $statements['stock_count_lines'] = "CREATE TABLE IF NOT EXISTS stock_count_lines (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        session_id INT UNSIGNED NOT NULL,
        prod_id INT NOT NULL,
        batchno VARCHAR(30) NOT NULL DEFAULT '',
        expdate DATE NULL,
        counted_qty INT NOT NULL,
        system_balance_at_count INT NOT NULL DEFAULT 0,
        counted_by INT NOT NULL,
        counted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        applied_at DATETIME NULL,
        PRIMARY KEY (id),
        UNIQUE KEY uniq_session_product_batch (session_id, prod_id, batchno),
        KEY idx_prod (prod_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    $statements['dist_count_sessions'] = "CREATE TABLE IF NOT EXISTS dist_count_sessions (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        started_by INT NOT NULL,
        started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        status ENUM('open','closed') NOT NULL DEFAULT 'open',
        note VARCHAR(255) NULL,
        closed_by INT NULL,
        closed_at DATETIME NULL,
        PRIMARY KEY (id),
        KEY idx_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    $statements['dist_count_lines'] = "CREATE TABLE IF NOT EXISTS dist_count_lines (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        session_id INT UNSIGNED NOT NULL,
        prod_id INT NOT NULL,
        batchno VARCHAR(30) NOT NULL DEFAULT '',
        expdate DATE NULL,
        counted_qty INT NOT NULL,
        system_qty_at_count INT NOT NULL DEFAULT 0,
        counted_by INT NOT NULL,
        counted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        applied_at DATETIME NULL,
        PRIMARY KEY (id),
        UNIQUE KEY uniq_session_product_batch (session_id, prod_id, batchno),
        KEY idx_prod (prod_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    $statements['delivery_confirmations'] = "CREATE TABLE IF NOT EXISTS delivery_confirmations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        delivery_id VARCHAR(120) NOT NULL,
        order_no VARCHAR(120) NOT NULL,
        customer_code VARCHAR(120) NOT NULL,
        delivery_date DATE NOT NULL,
        delivery_timestamp DATETIME NOT NULL,
        received_by_name VARCHAR(255) NOT NULL,
        received_by_role VARCHAR(255) NOT NULL,
        national_id_or_staff_id VARCHAR(255) NOT NULL,
        contact_phone VARCHAR(80) NOT NULL,
        signed_at DATETIME NOT NULL,
        overall_notes TEXT NULL,
        idempotency_key VARCHAR(150) NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_delivery_id (delivery_id),
        UNIQUE KEY unique_idempotency_key (idempotency_key)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    $statements['delivery_confirmation_items'] = "CREATE TABLE IF NOT EXISTS delivery_confirmation_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        confirmation_id INT NOT NULL,
        item_no VARCHAR(50) NOT NULL,
        npc_code VARCHAR(120) NOT NULL,
        batch VARCHAR(120) NULL,
        delivered_quantity INT NOT NULL DEFAULT 0,
        accepted_quantity INT NOT NULL DEFAULT 0,
        rejected_quantity INT NOT NULL DEFAULT 0,
        uom VARCHAR(50) NULL,
        reason_code VARCHAR(120) NULL,
        reason_detail TEXT NULL,
        evidence_urls TEXT NULL,
        expiry_date DATE NULL,
        product_code VARCHAR(120) NULL,
        notes TEXT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (confirmation_id) REFERENCES delivery_confirmations(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    foreach ($statements as $name => $sql) {
        try {
            $pdo->exec($sql);
            $report[$name] = 'ok';
        } catch (Exception $e) {
            $report[$name] = 'error: ' . $e->getMessage();
        }
    }

    // ---------------------------------------------------------------------
    // posologies: its live schema has a FOREIGN KEY to orders(order_id), but
    // `orders` is out of scope for this installer (see file header). Create
    // it WITH the FK when `orders` already exists (the normal case - orders
    // predates pharmacy on an existing Medisoft install); WITHOUT it on a
    // truly fresh, pharmacy-only install where `orders` doesn't exist yet.
    // If `orders` shows up later, the next page load that runs this
    // function adds the FK retroactively.
    // ---------------------------------------------------------------------
    try {
        $ordersExists = $tableExists('orders');
        $posologiesColumns = "
            id INT NOT NULL AUTO_INCREMENT,
            order_id INT NOT NULL,
            client_id INT NOT NULL,
            prod_id INT NOT NULL,
            item VARCHAR(100) NOT NULL,
            posologie VARCHAR(30) NOT NULL,
            duration VARCHAR(30) NOT NULL DEFAULT '0',
            date DATE NOT NULL,
            rhie_status INT NOT NULL DEFAULT 0 COMMENT '0: old data, 1: uploaded, 2: not uploaded, 3: error',
            deleted INT NOT NULL DEFAULT 0,
            deleted_at DATETIME NOT NULL DEFAULT '1000-01-01 00:00:00',
            PRIMARY KEY (id)";
        if ($ordersExists) {
            $posologiesColumns .= ",
            KEY fk_posologie_orders (order_id),
            CONSTRAINT fk_posologie_orders FOREIGN KEY (order_id) REFERENCES orders (order_id) ON DELETE CASCADE ON UPDATE CASCADE";
        }
        $pdo->exec("CREATE TABLE IF NOT EXISTS posologies ($posologiesColumns) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        $report['posologies'] = $ordersExists ? 'ok (with FK to orders)' : 'ok (no FK - orders not present yet)';

        // Retroactively add the FK if orders appeared after posologies was first created without it.
        if ($ordersExists) {
            $fkStmt = $pdo->prepare(
                "SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'posologies' AND CONSTRAINT_NAME = 'fk_posologie_orders'"
            );
            $fkStmt->execute();
            if ((int) $fkStmt->fetchColumn() === 0) {
                $pdo->exec(
                    "ALTER TABLE posologies ADD CONSTRAINT fk_posologie_orders
                     FOREIGN KEY (order_id) REFERENCES orders (order_id) ON DELETE CASCADE ON UPDATE CASCADE"
                );
                $report['posologies'] = 'ok (FK to orders added retroactively)';
            }
        }
    } catch (Exception $e) {
        $report['posologies'] = 'error: ' . $e->getMessage();
    }

    // ---------------------------------------------------------------------
    // Seed data for catalogue-style tables, from the live "kibungo" facility
    // database (per product decision, 2026-09-23) - only when a table is
    // completely empty, so this never overwrites or duplicates real data on
    // a system that already has some.
    // ---------------------------------------------------------------------
    $seedFile = __DIR__ . '/setup_seed_data.json';
    if (is_readable($seedFile)) {
        $seed = json_decode(file_get_contents($seedFile), true);
        if (is_array($seed)) {
            $seedTables = [
                'products' => 'prod_id',
                'consommables' => 'id',
                'internal' => 'service_id',
                'stock_suppliers' => 'id',
            ];
            foreach ($seedTables as $table => $pk) {
                if (empty($seed[$table]) || !is_array($seed[$table])) {
                    continue;
                }
                try {
                    $report["seed:$table"] = seed_table_if_empty($pdo, $table, $seed[$table]);
                } catch (Exception $e) {
                    $report["seed:$table"] = 'error: ' . $e->getMessage();
                }
            }
        } else {
            $report['seed'] = 'error: setup_seed_data.json is not valid JSON';
        }
    } else {
        $report['seed'] = 'skipped: setup_seed_data.json not found next to this file';
    }

    $lastReport = $report;
    return $report;
}

/**
 * Inserts every row of $rows into $table, but only if $table is currently empty. Never
 * touches a table that already has data - real facility data always wins over the seed.
 */
function seed_table_if_empty(PDO $pdo, string $table, array $rows): string
{
    if (empty($rows)) {
        return 'skipped: no seed rows';
    }
    $count = (int) $pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
    if ($count > 0) {
        return "skipped: $table already has $count row(s)";
    }

    $cols = array_keys($rows[0]);
    $colList = implode(', ', array_map(fn($c) => "`$c`", $cols));
    $placeholders = implode(', ', array_fill(0, count($cols), '?'));
    $stmt = $pdo->prepare("INSERT INTO `$table` ($colList) VALUES ($placeholders)");

    $inserted = 0;
    foreach ($rows as $row) {
        $values = [];
        foreach ($cols as $c) {
            $values[] = array_key_exists($c, $row) ? $row[$c] : null;
        }
        $stmt->execute($values);
        $inserted++;
    }
    return "seeded $inserted row(s)";
}

// ---------------------------------------------------------------------------
// Standalone diagnostic mode: only runs when this file is loaded directly in
// a browser (matches rms/setup_verification.php's ?json=1 / HTML report UX).
// When required from another page for the silent hook, this block is skipped
// entirely - the caller is expected to already have $pdo and to call
// ensure_pharmacy_tables($pdo) itself.
// ---------------------------------------------------------------------------
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    require_once __DIR__ . '/../link.php';
    $report = ensure_pharmacy_tables($dbh);

    if (isset($_GET['json'])) {
        header('Content-Type: application/json');
        echo json_encode(['ok' => true, 'tables' => $report], JSON_PRETTY_PRINT);
        exit;
    }

    header('Content-Type: text/html; charset=utf-8');
    echo "<!DOCTYPE html><html><head><meta charset='utf-8'><title>Pharmacy schema installer</title>";
    echo "<style>body{font-family:sans-serif;margin:2rem;}table{border-collapse:collapse;}td,th{border:1px solid #ccc;padding:4px 10px;text-align:left;}
          .ok{color:#0a7a2a;}.err{color:#b00020;}.skip{color:#8a6d00;}</style></head><body>";
    echo "<h1>Pharmacy schema installer</h1>";
    echo "<p>Independent, additive installer covering the whole pharmacy directory. See the comment header of this file for exact scope and exclusions.</p>";
    echo "<table><tr><th>Table / step</th><th>Result</th></tr>";
    foreach ($report as $name => $status) {
        $class = (strpos($status, 'error') === 0) ? 'err' : ((strpos($status, 'skip') === 0) ? 'skip' : 'ok');
        echo "<tr><td>" . htmlspecialchars($name) . "</td><td class='$class'>" . htmlspecialchars($status) . "</td></tr>";
    }
    echo "</table></body></html>";
    exit;
}
