CREATE DATABASE IF NOT EXISTS mukure_bursary
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE mukure_bursary;

CREATE TABLE IF NOT EXISTS applications (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  reference_no VARCHAR(32) NOT NULL,
  full_name VARCHAR(180) NOT NULL,
  email VARCHAR(190) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  application_date DATE NOT NULL,
  location VARCHAR(80) NOT NULL,
  ward VARCHAR(80) NOT NULL,
  institution VARCHAR(190) NOT NULL,
  admission_number VARCHAR(100) NOT NULL,
  national_id_file VARCHAR(255) NOT NULL,
  voters_card_file VARCHAR(255) NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'Pending',
  reviewed_at TIMESTAMP NULL DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_applications_reference (reference_no),
  KEY idx_applications_name (full_name),
  KEY idx_applications_created (created_at),
  KEY idx_applications_status (status)
) ENGINE=InnoDB;

-- For existing installations, run:
-- ALTER TABLE applications ADD COLUMN status VARCHAR(20) NOT NULL DEFAULT 'Pending' AFTER voters_card_file;
-- ALTER TABLE applications ADD COLUMN reviewed_at TIMESTAMP NULL DEFAULT NULL AFTER status;
