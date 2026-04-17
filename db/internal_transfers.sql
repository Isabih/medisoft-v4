-- Table to store internal transfer reasons
CREATE TABLE IF NOT EXISTS internal_transfers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id VARCHAR(50) NOT NULL,
    from_service_id INT,
    to_service_id INT NOT NULL,
    transfer_date DATE NOT NULL,
    transfer_reason TEXT NOT NULL,
    transferred_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_client_date (client_id, transfer_date),
    INDEX idx_service (to_service_id),
    FOREIGN KEY (to_service_id) REFERENCES services(id),
    FOREIGN KEY (from_service_id) REFERENCES services(id),
    FOREIGN KEY (transferred_by) REFERENCES users(id)
);