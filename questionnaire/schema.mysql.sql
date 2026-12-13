CREATE DATABASE IF NOT EXISTS questionnaire_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE questionnaire_db;

CREATE TABLE IF NOT EXISTS responses (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  created_at VARCHAR(40) NOT NULL,
  ip_hash CHAR(64) NOT NULL,
  company TEXT NULL,
  name TEXT NULL,
  email TEXT NULL,
  phone TEXT NULL,
  seen TINYINT NOT NULL DEFAULT 0,
  answers LONGTEXT NOT NULL,
  INDEX idx_responses_rate_limit (ip_hash, created_at),
  INDEX idx_responses_seen (seen)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
