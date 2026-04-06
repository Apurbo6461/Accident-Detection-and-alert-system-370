<?php
function init_sqlite_tables($pdo)
{
  $pdo->exec("
    CREATE TABLE IF NOT EXISTS users (user_id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, phone TEXT, email TEXT, created_at DATETIME DEFAULT CURRENT_TIMESTAMP);
    CREATE TABLE IF NOT EXISTS auth_users (id INTEGER PRIMARY KEY AUTOINCREMENT, email TEXT UNIQUE NOT NULL, password_hash TEXT NOT NULL, role TEXT DEFAULT 'user', name TEXT NOT NULL, phone TEXT, created_at DATETIME DEFAULT CURRENT_TIMESTAMP);
    CREATE TABLE IF NOT EXISTS auth_sessions (token TEXT PRIMARY KEY, user_id INTEGER NOT NULL, expires_at DATETIME NOT NULL, FOREIGN KEY (user_id) REFERENCES auth_users(id));
    CREATE TABLE IF NOT EXISTS vehicles (vehicle_id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NOT NULL, plate TEXT UNIQUE, model TEXT, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (user_id) REFERENCES users(user_id));
    CREATE TABLE IF NOT EXISTS hospitals (hospital_id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, phone TEXT, email TEXT, address TEXT, lat REAL NOT NULL, lng REAL NOT NULL, capacity INTEGER DEFAULT 0, updated_at DATETIME DEFAULT CURRENT_TIMESTAMP);
    CREATE TABLE IF NOT EXISTS ambulances (ambulance_id INTEGER PRIMARY KEY AUTOINCREMENT, hospital_id INTEGER NOT NULL, plate TEXT, status TEXT DEFAULT 'available', lat REAL, lng REAL, updated_at DATETIME DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (hospital_id) REFERENCES hospitals(hospital_id));
    CREATE TABLE IF NOT EXISTS police_stations (station_id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, phone TEXT, address TEXT, lat REAL NOT NULL, lng REAL NOT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP);
    CREATE TABLE IF NOT EXISTS accidents (accident_id INTEGER PRIMARY KEY AUTOINCREMENT, vehicle_id INTEGER, reported_by INTEGER, occ_time DATETIME NOT NULL, lat REAL NOT NULL, lng REAL NOT NULL, severity TEXT DEFAULT 'medium', status TEXT DEFAULT 'reported', speed REAL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (vehicle_id) REFERENCES vehicles(vehicle_id), FOREIGN KEY (reported_by) REFERENCES auth_users(id));
    CREATE TABLE IF NOT EXISTS accident_reports (report_id INTEGER PRIMARY KEY AUTOINCREMENT, accident_id INTEGER NOT NULL, created_by INTEGER, note TEXT, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (accident_id) REFERENCES accidents(accident_id));
    CREATE TABLE IF NOT EXISTS hospital_alerts (alert_id INTEGER PRIMARY KEY AUTOINCREMENT, accident_id INTEGER NOT NULL, hospital_id INTEGER NOT NULL, sent_at DATETIME DEFAULT CURRENT_TIMESTAMP, acknowledged_at DATETIME, status TEXT DEFAULT 'sent', distance_m REAL, FOREIGN KEY (accident_id) REFERENCES accidents(accident_id), FOREIGN KEY (hospital_id) REFERENCES hospitals(hospital_id));
    CREATE TABLE IF NOT EXISTS police_alerts (alert_id INTEGER PRIMARY KEY AUTOINCREMENT, accident_id INTEGER NOT NULL, station_id INTEGER NOT NULL, sent_at DATETIME DEFAULT CURRENT_TIMESTAMP, status TEXT DEFAULT 'sent', distance_m REAL, FOREIGN KEY (accident_id) REFERENCES accidents(accident_id), FOREIGN KEY (station_id) REFERENCES police_stations(station_id));
    CREATE TABLE IF NOT EXISTS notifications (notification_id INTEGER PRIMARY KEY AUTOINCREMENT, recipient_type TEXT, recipient_id INTEGER, accident_id INTEGER, message TEXT, sent_at DATETIME DEFAULT CURRENT_TIMESTAMP, status TEXT DEFAULT 'pending');
    CREATE TABLE IF NOT EXISTS ambulance_assignments (assignment_id INTEGER PRIMARY KEY AUTOINCREMENT, accident_id INTEGER NOT NULL, ambulance_id INTEGER NOT NULL, hospital_id INTEGER, assigned_at DATETIME DEFAULT CURRENT_TIMESTAMP, eta_minutes INTEGER, status TEXT DEFAULT 'assigned', updated_at DATETIME DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (accident_id) REFERENCES accidents(accident_id), FOREIGN KEY (ambulance_id) REFERENCES ambulances(ambulance_id));
    
    -- Doctor and Medical Record Extensions
    CREATE TABLE IF NOT EXISTS doctors (doctor_id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NOT NULL, specialization TEXT, hospital_id INTEGER, available INTEGER DEFAULT 1, FOREIGN KEY (user_id) REFERENCES auth_users(id), FOREIGN KEY (hospital_id) REFERENCES hospitals(hospital_id));
    CREATE TABLE IF NOT EXISTS doctor_assignments (assignment_id INTEGER PRIMARY KEY AUTOINCREMENT, accident_id INTEGER NOT NULL, doctor_id INTEGER NOT NULL, assigned_at DATETIME DEFAULT CURRENT_TIMESTAMP, status TEXT DEFAULT 'assigned', FOREIGN KEY (accident_id) REFERENCES accidents(accident_id), FOREIGN KEY (doctor_id) REFERENCES doctors(doctor_id));
    CREATE TABLE IF NOT EXISTS medical_records (record_id INTEGER PRIMARY KEY AUTOINCREMENT, accident_id INTEGER NOT NULL, doctor_id INTEGER NOT NULL, report_text TEXT, prescription TEXT, fee REAL DEFAULT 0.0, payment_status TEXT DEFAULT 'pending', created_at DATETIME DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (accident_id) REFERENCES accidents(accident_id), FOREIGN KEY (doctor_id) REFERENCES doctors(doctor_id));
    CREATE TABLE IF NOT EXISTS payments (payment_id INTEGER PRIMARY KEY AUTOINCREMENT, record_id INTEGER NOT NULL, amount REAL NOT NULL, payment_method TEXT DEFAULT 'card', transaction_id TEXT, payment_time DATETIME DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (record_id) REFERENCES medical_records(record_id));
    CREATE TABLE IF NOT EXISTS patients (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, admit_date DATETIME, discharge_date DATETIME, refferd_doctor TEXT, ambulance_id INTEGER, FOREIGN KEY (ambulance_id) REFERENCES ambulances(ambulance_id));
  ");
  try {
    $pdo->exec("ALTER TABLE accidents ADD COLUMN reported_by INTEGER");
  } catch (Exception $e) {
  }
  try {
    $pdo->exec("ALTER TABLE payments ADD COLUMN payment_method TEXT DEFAULT 'bkash'");
  } catch (Exception $e) {}
  try { $pdo->exec("ALTER TABLE ambulances ADD COLUMN driver_name TEXT"); } catch (Exception $e) {}
  try { $pdo->exec("ALTER TABLE ambulances ADD COLUMN driver_number TEXT"); } catch (Exception $e) {}
  try { $pdo->exec("ALTER TABLE hospitals ADD COLUMN city TEXT"); } catch (Exception $e) {}
  try { $pdo->exec("ALTER TABLE hospitals ADD COLUMN street TEXT"); } catch (Exception $e) {}
  try { $pdo->exec("ALTER TABLE hospitals ADD COLUMN road_no TEXT"); } catch (Exception $e) {}
  try { $pdo->exec("ALTER TABLE vehicles ADD COLUMN vehicle_type TEXT"); } catch (Exception $e) {}
  try { $pdo->exec("ALTER TABLE accidents ADD COLUMN faces_count INTEGER DEFAULT 1"); } catch (Exception $e) {}
  try { $pdo->exec("ALTER TABLE accident_reports ADD COLUMN hospital_id INTEGER"); } catch (Exception $e) {}
  $count = $pdo->query("SELECT COUNT(*) FROM hospitals")->fetchColumn();
  if ($count == 0) {
    $pdo->exec("INSERT INTO hospitals (name, phone, email, address, lat, lng, capacity) VALUES ('City General Hospital', '555-0100', 'contact@cityhospital.com', '123 Main St', 23.7815, 90.4100, 100), ('Emergency Care Center', '555-0101', 'info@emergencycare.com', '456 Oak Ave', 23.7790, 90.4050, 50), ('Metro Medical', '555-0102', 'hello@metromedical.com', '789 Pine Rd', 23.7825, 90.4120, 75)");
  }
  $count = $pdo->query("SELECT COUNT(*) FROM ambulances")->fetchColumn();
  if ($count == 0) {
    $pdo->exec("INSERT INTO ambulances (hospital_id, plate, status, lat, lng) VALUES (1,'AMB-001','available', 23.7815, 90.4100),(1,'AMB-002','available', 23.7815, 90.4100),(2,'AMB-003','available', 23.7790, 90.4050),(3,'AMB-004','available', 23.7825, 90.4120)");
  }
  $count = $pdo->query("SELECT COUNT(*) FROM police_stations")->fetchColumn();
  if ($count == 0) {
    $pdo->exec("INSERT INTO police_stations (name, phone, address, lat, lng) VALUES ('Central Police Station', '555-0200', '100 Police Ave', 23.7810, 90.4080), ('North Police Station', '555-0201', '200 North St', 23.7850, 90.4100), ('South Police Station', '555-0202', '300 South Rd', 23.7760, 90.4050)");
  }
  $count = $pdo->query("SELECT COUNT(*) FROM auth_users")->fetchColumn();
  if ($count == 0) {
    $hash = password_hash('admin123', PASSWORD_DEFAULT);
    $pdo->prepare("INSERT INTO auth_users (email, password_hash, role, name) VALUES (?,?,'admin','Admin User')")->execute(['admin@admin.com', $hash]);
    $hash2 = password_hash('user123', PASSWORD_DEFAULT);
    $pdo->prepare("INSERT INTO auth_users (email, password_hash, role, name) VALUES (?,?,'user','User')")->execute(['user@user.com', $hash2]);

    // Seed Doctors
    $doc_hash = password_hash('doctor123', PASSWORD_DEFAULT);
    $doctors = [
      ['email' => 'doctor1@hospital.com', 'name' => 'Dr. Smith', 'spec' => 'Surgery', 'hosp' => 1],
      ['email' => 'doctor2@hospital.com', 'name' => 'Dr. Johnson', 'spec' => 'Trauma', 'hosp' => 1],
      ['email' => 'doctor3@hospital.com', 'name' => 'Dr. Williams', 'spec' => 'ER Specialist', 'hosp' => 2]
    ];
    foreach ($doctors as $d) {
      $pdo->prepare("INSERT INTO auth_users (email, password_hash, role, name) VALUES (?,?,'doctor',?)")->execute([$d['email'], $doc_hash, $d['name']]);
      $uid = $pdo->lastInsertId();
      $pdo->prepare("INSERT INTO doctors (user_id, specialization, hospital_id) VALUES (?,?,?)")->execute([$uid, $d['spec'], $d['hosp']]);
    }
  }
}
