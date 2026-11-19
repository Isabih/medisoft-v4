-- Create database for OpenMRS clients
CREATE DATABASE IF NOT EXISTS openmrs_clients CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE openmrs_clients;

-- Create clients table to store all registered patient data
CREATE TABLE IF NOT EXISTS clients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    openmrs_patient_id VARCHAR(100),
    primary_care_id VARCHAR(100),
    
    -- Personal Information
    first_name VARCHAR(100) NOT NULL,
    middle_name VARCHAR(100),
    last_name VARCHAR(100) NOT NULL,
    gender ENUM('Male', 'Female', 'Other') NOT NULL,
    date_of_birth DATE NOT NULL,
    
    -- Demographics
    nationality VARCHAR(100),
    citizenship VARCHAR(100),
    occupation VARCHAR(100),
    education VARCHAR(100),
    marital_status VARCHAR(50),
    religion VARCHAR(100),
    
    -- Contact Information
    phone VARCHAR(20),
    email VARCHAR(100),
    
    -- Address Information
    address_1 VARCHAR(255),
    address_2 VARCHAR(255),
    city VARCHAR(100),
    state_province VARCHAR(100),
    postal_code VARCHAR(20),
    country VARCHAR(100),
    
    -- Emergency Contact
    emergency_contact_name VARCHAR(100),
    emergency_contact_phone VARCHAR(20),
    emergency_contact_relationship VARCHAR(50),
    
    -- Registration Information
    registration_location VARCHAR(255),
    registration_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_openmrs_id (openmrs_patient_id),
    INDEX idx_primary_care_id (primary_care_id),
    INDEX idx_name (last_name, first_name),
    INDEX idx_registration_date (registration_date)
);

-- Create table for OpenMRS locations cache
CREATE TABLE IF NOT EXISTS openmrs_locations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    location_uuid VARCHAR(36) NOT NULL,
    location_name VARCHAR(255) NOT NULL,
    description TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    UNIQUE KEY unique_uuid (location_uuid),
    INDEX idx_name (location_name)
);