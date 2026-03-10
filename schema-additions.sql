-- Run after schema.sql for MySQL - adds auth, police, reported_by
USE accident_alert_db;

CREATE TABLE IF NOT EXISTS auth_users (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(150) UNIQUE NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','user') DEFAULT 'user',
  name VARCHAR(150) NOT NULL,
  phone VARCHAR(20),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS auth_sessions (
  token VARCHAR(64) PRIMARY KEY,
  user_id BIGINT NOT NULL,
  expires_at DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES auth_users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS police_stations (
  station_id BIGINT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(200) NOT NULL,
  phone VARCHAR(20),
  address VARCHAR(300),
  lat DOUBLE NOT NULL,
  lng DOUBLE NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS police_alerts (
  alert_id BIGINT AUTO_INCREMENT PRIMARY KEY,
  accident_id BIGINT NOT NULL,
  station_id BIGINT NOT NULL,
  sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  status VARCHAR(20) DEFAULT 'sent',
  distance_m FLOAT,
  FOREIGN KEY (accident_id) REFERENCES accidents(accident_id) ON DELETE CASCADE,
  FOREIGN KEY (station_id) REFERENCES police_stations(station_id) ON DELETE CASCADE
);

ALTER TABLE accidents ADD COLUMN reported_by BIGINT NULL;
ALTER TABLE accidents ADD FOREIGN KEY (reported_by) REFERENCES auth_users(id) ON DELETE SET NULL;

-- Seed police stations
INSERT INTO police_stations (name, phone, address, lat, lng) VALUES 
  ('Central Police Station', '555-0200', '100 Police Ave', 23.7810, 90.4080),
  ('North Police Station', '555-0201', '200 North St', 23.7850, 90.4100),
  ('South Police Station', '555-0202', '300 South Rd', 23.7760, 90.4050);

-- Create admin: run "php create-test-user.php" or "php create-admin.php"
-- Default Test User: user@test.com / user123 (Name: user)
INSERT INTO auth_users (email, password_hash, role, name) VALUES 
  ('user@test.com', '$2y$10$oY8/qY8/qY8/qY8/qY8/qY8/qY8/qY8/qY8/qY8/qY8/qY8/qY8/qY8/', 'user', 'user')
  ON DUPLICATE KEY UPDATE name = 'user';
