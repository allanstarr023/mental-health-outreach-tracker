CREATE DATABASE IF NOT EXISTS quantwr6_moht CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE quantwr6_moht;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  email VARCHAR(255) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  full_name VARCHAR(255) NULL,
  role ENUM('admin', 'officer', 'supervisor') NOT NULL DEFAULT 'officer',
  active_status TINYINT(1) NOT NULL DEFAULT 1,
  deleted_at TIMESTAMP NULL DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email),
  KEY ix_users_role (role),
  KEY ix_users_active_status (active_status),
  KEY ix_users_deleted_at (deleted_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS patients (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  full_name VARCHAR(255) NOT NULL,
  file_number VARCHAR(100) NOT NULL,
  address VARCHAR(500) NULL,
  phone_number VARCHAR(50) NULL,
  risk_flag TINYINT(1) NOT NULL DEFAULT 0,
  active_status TINYINT(1) NOT NULL DEFAULT 1,
  deleted_at TIMESTAMP NULL DEFAULT NULL,
  contact_info VARCHAR(255) NULL,
  last_visit_date DATE NULL,
  last_medication VARCHAR(255) NULL,
  last_frequency ENUM('monthly', 'bi_weekly', 'tri_weekly') NULL,
  next_due_date DATE NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_patients_file_number (file_number),
  KEY ix_patients_next_due_date (next_due_date),
  KEY ix_patients_active_status (active_status),
  KEY ix_patients_risk_flag (risk_flag),
  KEY ix_patients_deleted_at (deleted_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS medications (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(255) NOT NULL,
  route ENUM('IM', 'PO', 'OTHER') NOT NULL DEFAULT 'IM',
  active_status TINYINT(1) NOT NULL DEFAULT 1,
  deleted_at TIMESTAMP NULL DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_medications_name (name),
  KEY ix_medications_active_status (active_status),
  KEY ix_medications_deleted_at (deleted_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS visits (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  patient_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  visit_date DATE NOT NULL,
  medication_id INT UNSIGNED NULL,
  medication_administered VARCHAR(255) NOT NULL,
  frequency ENUM('monthly', 'bi_weekly', 'tri_weekly') NOT NULL,
  next_due_date DATE NOT NULL,
  mental_state_notes TEXT NULL,
  general_notes TEXT NULL,
  status ENUM('completed', 'due', 'overdue') NOT NULL DEFAULT 'completed',
  deleted_at TIMESTAMP NULL DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_visits_patient_date (patient_id, visit_date),
  KEY ix_visits_next_due (next_due_date),
  KEY ix_visits_user_id (user_id),
  KEY ix_visits_status (status),
  KEY ix_visits_deleted_at (deleted_at),
  CONSTRAINT fk_visits_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
  CONSTRAINT fk_visits_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
  CONSTRAINT fk_visits_medication FOREIGN KEY (medication_id) REFERENCES medications(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifications (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NULL,
  patient_id INT UNSIGNED NULL,
  due_date DATE NULL,
  type ENUM('due_tomorrow', 'overdue', 'upcoming') NOT NULL,
  message VARCHAR(255) NOT NULL,
  read_at TIMESTAMP NULL DEFAULT NULL,
  acknowledged_at TIMESTAMP NULL DEFAULT NULL,
  deleted_at TIMESTAMP NULL DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_notifications_user (user_id),
  KEY ix_notifications_patient (patient_id),
  KEY ix_notifications_due_date (due_date),
  KEY ix_notifications_type (type),
  KEY ix_notifications_deleted_at (deleted_at),
  CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_notifications_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notification_ack (
  user_id INT UNSIGNED NOT NULL,
  patient_id INT UNSIGNED NOT NULL,
  due_date DATE NOT NULL,
  acknowledged_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, patient_id, due_date),
  KEY ix_notification_ack_patient (patient_id, due_date),
  CONSTRAINT fk_notification_ack_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_notification_ack_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS audit_logs (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NULL,
  action VARCHAR(50) NOT NULL,
  entity VARCHAR(50) NOT NULL,
  entity_id INT UNSIGNED NULL,
  ip VARCHAR(64) NULL,
  user_agent VARCHAR(255) NULL,
  meta_json TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_audit_user (user_id),
  KEY ix_audit_entity (entity, entity_id),
  KEY ix_audit_action (action),
  KEY ix_audit_created_at (created_at),
  CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
