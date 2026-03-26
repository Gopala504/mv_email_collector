CREATE DATABASE IF NOT EXISTS mv_email_collector CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE mv_email_collector;

CREATE TABLE IF NOT EXISTS uploaded_files (
    id INT AUTO_INCREMENT PRIMARY KEY,
    original_file_name VARCHAR(255) NOT NULL,
    stored_file_name VARCHAR(255) NOT NULL,
    local_file_path VARCHAR(500) NOT NULL,
    mv_file_id VARCHAR(50) NOT NULL,
    mv_status VARCHAR(50) NOT NULL DEFAULT 'in_progress',
    mv_percent INT NOT NULL DEFAULT 0,
    unique_emails INT NOT NULL DEFAULT 0,
    total_rows INT NOT NULL DEFAULT 0,
    verified_count INT NOT NULL DEFAULT 0,
    unverified_count INT NOT NULL DEFAULT 0,
    ok_count INT NOT NULL DEFAULT 0,
    catch_all_count INT NOT NULL DEFAULT 0,
    unknown_count INT NOT NULL DEFAULT 0,
    invalid_count INT NOT NULL DEFAULT 0,
    disposable_count INT NOT NULL DEFAULT 0,
    error_message TEXT NULL,
    download_report_path VARCHAR(500) NULL,
    processed_at DATETIME NULL,
    results_imported_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_mv_file_id (mv_file_id)
);

CREATE TABLE IF NOT EXISTS email_results (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    uploaded_file_id INT NOT NULL,
    email VARCHAR(255) NOT NULL,
    mv_result VARCHAR(50) NOT NULL,
    category ENUM('bad','junk','other') NOT NULL,
    is_free TINYINT(1) NOT NULL DEFAULT 0,
    is_role TINYINT(1) NOT NULL DEFAULT 0,
    raw_row_json LONGTEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_file_email (uploaded_file_id, email),
    INDEX idx_category (category),
    INDEX idx_email (email),
    CONSTRAINT fk_email_results_uploaded_file FOREIGN KEY (uploaded_file_id)
        REFERENCES uploaded_files(id) ON DELETE CASCADE
);
