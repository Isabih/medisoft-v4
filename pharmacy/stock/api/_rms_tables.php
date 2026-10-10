<?php

function ensure_rms_tables(PDO $pdo)
{
    static $done = false;
    if ($done) return;
    $done = true;

    $pdo->exec('CREATE TABLE IF NOT EXISTS purchase_orders (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    $pdo->exec('CREATE TABLE IF NOT EXISTS purchase_order_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        npc_code VARCHAR(100) NOT NULL,
        item_name VARCHAR(255) NOT NULL,
        quantity INT NOT NULL DEFAULT 0,
        price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (order_id) REFERENCES purchase_orders(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    $pdo->exec('CREATE TABLE IF NOT EXISTS rms_products (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        npc_code VARCHAR(20) NOT NULL,
        program VARCHAR(10) NOT NULL,
        material_description TEXT,
        material_type VARCHAR(10) DEFAULT NULL,
        UNIQUE KEY unique_npc_code (npc_code),
        KEY idx_program (program)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    $pdo->exec('CREATE TABLE IF NOT EXISTS rms_fetch_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        endpoint VARCHAR(255),
        fetch_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        status VARCHAR(50),
        new_products_count INT,
        error_message TEXT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    $col = $pdo->query("SELECT COUNT(*) FROM information_schema.COLUMNS
                        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'purchase_orders' AND COLUMN_NAME = 'delivery_date'")->fetchColumn();
    if ((int) $col === 0) {
        $pdo->exec('ALTER TABLE purchase_orders ADD COLUMN delivery_date DATE NULL AFTER order_date');
    }
}
