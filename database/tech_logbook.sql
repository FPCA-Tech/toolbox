-- Tech Team Logbook & Issue Tracker Schema
-- Run manually if your database user does not have CREATE TABLE privileges.
-- The application will also create the table automatically on first missing-table access.

CREATE TABLE IF NOT EXISTS tech_logs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  service_key VARCHAR(50) NOT NULL,
  service_date DATE NOT NULL,
  tech_post VARCHAR(50) NOT NULL,
  volunteer_name VARCHAR(120) NOT NULL,
  outcome ENUM('good', 'bad') NOT NULL DEFAULT 'good',
  notes TEXT NOT NULL,
  is_issue TINYINT(1) NOT NULL DEFAULT 0,
  issue_summary VARCHAR(255) NULL DEFAULT NULL,
  severity ENUM('low', 'normal', 'urgent') NOT NULL DEFAULT 'normal',
  issue_status ENUM('open', 'in_progress', 'resolved', 'dismissed') NULL DEFAULT NULL,
  admin_notes TEXT NULL DEFAULT NULL,
  show_admin_notes_public TINYINT(1) NOT NULL DEFAULT 0,
  resolved_at DATETIME NULL DEFAULT NULL,
  resolved_by INT NULL DEFAULT NULL,
  notified_at DATETIME NULL DEFAULT NULL,
  notification_error VARCHAR(255) NULL DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_service_date_created (service_date, created_at),
  INDEX idx_issue_status (is_issue, issue_status),
  INDEX idx_service_post (service_key, tech_post),
  INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
