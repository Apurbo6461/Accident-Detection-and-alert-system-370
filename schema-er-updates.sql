-- ER Diagram Alignment Schema Updates

CREATE TABLE IF NOT EXISTS patients (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(200) NOT NULL,
  admit_date DATETIME,
  discharge_date DATETIME,
  refferd_doctor VARCHAR(200),
  ambulance_id BIGINT,
  FOREIGN KEY (ambulance_id) REFERENCES ambulances(ambulance_id) ON DELETE SET NULL
);

ALTER TABLE ambulances ADD COLUMN driver_name VARCHAR(150);
ALTER TABLE ambulances ADD COLUMN driver_number VARCHAR(20);

ALTER TABLE hospitals ADD COLUMN city VARCHAR(100);
ALTER TABLE hospitals ADD COLUMN street VARCHAR(150);
ALTER TABLE hospitals ADD COLUMN road_no VARCHAR(50);

ALTER TABLE vehicles ADD COLUMN vehicle_type VARCHAR(50);

ALTER TABLE accidents ADD COLUMN faces_count INT DEFAULT 1;

ALTER TABLE accident_reports ADD COLUMN hospital_id BIGINT;
ALTER TABLE accident_reports ADD FOREIGN KEY (hospital_id) REFERENCES hospitals(hospital_id) ON DELETE SET NULL;
