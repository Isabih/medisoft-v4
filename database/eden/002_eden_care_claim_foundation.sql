CREATE TABLE IF NOT EXISTS eden_care_claim_drafts (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    visit_code VARCHAR(150) NOT NULL,
    provider_visit_code VARCHAR(150) NOT NULL,
    patient_id INT NOT NULL,
    service_id INT NOT NULL,
    service_date DATE NOT NULL,
    currency CHAR(3) NOT NULL DEFAULT 'RWF',
    status ENUM(
        'draft',
        'ready',
        'submitting',
        'uncertain',
        'submitted',
        'rejected'
    ) NOT NULL DEFAULT 'draft',
    external_claim_reference VARCHAR(191) NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_eden_claim_visit (visit_code),
    KEY idx_eden_claim_patient (patient_id),
    KEY idx_eden_claim_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS eden_care_claim_items (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    claim_id BIGINT UNSIGNED NOT NULL,
    source_type VARCHAR(50) NOT NULL,
    source_record_id VARCHAR(100) NOT NULL,
    item_code VARCHAR(100) NULL,
    description VARCHAR(255) NOT NULL,
    quantity DECIMAL(12,3) NOT NULL,
    unit_price DECIMAL(15,2) NOT NULL,
    total_amount DECIMAL(15,2) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_eden_claim_source (
        claim_id, source_type, source_record_id
    ),
    CONSTRAINT fk_eden_claim_item_draft
        FOREIGN KEY (claim_id)
        REFERENCES eden_care_claim_drafts(id)
        ON DELETE RESTRICT,
    CONSTRAINT chk_eden_claim_item_quantity
        CHECK (quantity > 0),
    CONSTRAINT chk_eden_claim_item_price
        CHECK (unit_price >= 0),
    CONSTRAINT chk_eden_claim_item_total
        CHECK (total_amount >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
