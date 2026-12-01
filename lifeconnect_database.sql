-- LifeConnect: Advanced Blood Bank Management System
-- Database: MySQL 8.0+
-- Run this script in phpMyAdmin or MySQL Workbench.
-- IMPORTANT: This is an academic/demo schema. Clinical compatibility,
-- donor eligibility, testing and final release must be handled by qualified staff.

CREATE DATABASE IF NOT EXISTS lifeconnect
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lifeconnect;

SET FOREIGN_KEY_CHECKS = 0;
DROP VIEW IF EXISTS vw_available_inventory;
DROP VIEW IF EXISTS vw_hospital_request_summary;
DROP VIEW IF EXISTS vw_donor_history;
DROP TABLE IF EXISTS audit_logs, notifications, issue_items, blood_issues,
  request_items, blood_requests, blood_units, donation_screenings, donations,
  camp_registrations, donation_camps, blood_components, hospitals, donors,
  blood_groups, users, roles;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Roles
CREATE TABLE roles (
  role_id TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role_name VARCHAR(30) NOT NULL UNIQUE,
  description VARCHAR(255)
) ENGINE=InnoDB;

-- 2. User accounts. Store PHP password_hash() output, never plain-text passwords.
CREATE TABLE users (
  user_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role_id TINYINT UNSIGNED NOT NULL,
  full_name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  phone VARCHAR(20),
  password_hash VARCHAR(255) NOT NULL,
  account_status ENUM('active','inactive','suspended') NOT NULL DEFAULT 'active',
  email_verified TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(role_id)
) ENGINE=InnoDB;

-- 3. Blood groups
CREATE TABLE blood_groups (
  blood_group_id TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  group_code VARCHAR(3) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- 4. Donor profile
CREATE TABLE donors (
  donor_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL UNIQUE,
  blood_group_id TINYINT UNSIGNED NOT NULL,
  date_of_birth DATE,
  sex ENUM('female','male','other','prefer_not_to_say'),
  address VARCHAR(255),
  city VARCHAR(100),
  state VARCHAR(100),
  postal_code VARCHAR(15),
  last_donation_date DATE,
  profile_created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_donors_user FOREIGN KEY (user_id) REFERENCES users(user_id),
  CONSTRAINT fk_donors_group FOREIGN KEY (blood_group_id) REFERENCES blood_groups(blood_group_id)
) ENGINE=InnoDB;

-- 5. Hospital profile
CREATE TABLE hospitals (
  hospital_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL UNIQUE,
  hospital_name VARCHAR(180) NOT NULL,
  registration_number VARCHAR(80) UNIQUE,
  address VARCHAR(255) NOT NULL,
  city VARCHAR(100) NOT NULL,
  state VARCHAR(100),
  contact_person VARCHAR(120),
  verification_status ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_hospitals_user FOREIGN KEY (user_id) REFERENCES users(user_id)
) ENGINE=InnoDB;

-- 6. Components
CREATE TABLE blood_components (
  component_id TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  component_name VARCHAR(60) NOT NULL UNIQUE,
  description VARCHAR(255)
) ENGINE=InnoDB;

-- 7. Donation camps
CREATE TABLE donation_camps (
  camp_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  camp_name VARCHAR(160) NOT NULL,
  venue VARCHAR(255) NOT NULL,
  city VARCHAR(100) NOT NULL,
  start_at DATETIME NOT NULL,
  end_at DATETIME NOT NULL,
  organizer_user_id BIGINT UNSIGNED,
  camp_status ENUM('planned','open','completed','cancelled') NOT NULL DEFAULT 'planned',
  CONSTRAINT fk_camps_organizer FOREIGN KEY (organizer_user_id) REFERENCES users(user_id),
  CONSTRAINT chk_camp_dates CHECK (end_at > start_at)
) ENGINE=InnoDB;

-- 8. Donor camp registrations
CREATE TABLE camp_registrations (
  registration_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  camp_id BIGINT UNSIGNED NOT NULL,
  donor_id BIGINT UNSIGNED NOT NULL,
  registered_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  attendance_status ENUM('registered','attended','not_attended','cancelled') NOT NULL DEFAULT 'registered',
  UNIQUE KEY uq_camp_donor (camp_id, donor_id),
  CONSTRAINT fk_reg_camp FOREIGN KEY (camp_id) REFERENCES donation_camps(camp_id),
  CONSTRAINT fk_reg_donor FOREIGN KEY (donor_id) REFERENCES donors(donor_id)
) ENGINE=InnoDB;

-- 9. Donation records
CREATE TABLE donations (
  donation_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  donor_id BIGINT UNSIGNED NOT NULL,
  camp_id BIGINT UNSIGNED NULL,
  collected_by BIGINT UNSIGNED NULL,
  donation_datetime DATETIME NOT NULL,
  volume_ml SMALLINT UNSIGNED NOT NULL,
  donation_status ENUM('pending','accepted','deferred','rejected') NOT NULL DEFAULT 'pending',
  notes VARCHAR(500),
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_donations_donor FOREIGN KEY (donor_id) REFERENCES donors(donor_id),
  CONSTRAINT fk_donations_camp FOREIGN KEY (camp_id) REFERENCES donation_camps(camp_id),
  CONSTRAINT fk_donations_collector FOREIGN KEY (collected_by) REFERENCES users(user_id),
  CONSTRAINT chk_donation_volume CHECK (volume_ml > 0),
  INDEX idx_donation_donor_date (donor_id, donation_datetime)
) ENGINE=InnoDB;

-- 10. Screening records. Screening result is recorded by authorized personnel.
CREATE TABLE donation_screenings (
  screening_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  donation_id BIGINT UNSIGNED NOT NULL UNIQUE,
  screened_by BIGINT UNSIGNED NOT NULL,
  screening_datetime DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  screening_status ENUM('pending','passed','deferred','failed') NOT NULL DEFAULT 'pending',
  notes VARCHAR(500),
  CONSTRAINT fk_screening_donation FOREIGN KEY (donation_id) REFERENCES donations(donation_id),
  CONSTRAINT fk_screening_user FOREIGN KEY (screened_by) REFERENCES users(user_id)
) ENGINE=InnoDB;

-- 11. Individual inventory units / bags
CREATE TABLE blood_units (
  blood_unit_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  unit_code VARCHAR(60) NOT NULL UNIQUE,
  donation_id BIGINT UNSIGNED NOT NULL,
  blood_group_id TINYINT UNSIGNED NOT NULL,
  component_id TINYINT UNSIGNED NOT NULL,
  collected_at DATETIME NOT NULL,
  expires_on DATE NOT NULL,
  volume_ml SMALLINT UNSIGNED NOT NULL,
  unit_status ENUM('quarantined','available','reserved','issued','discarded') NOT NULL DEFAULT 'quarantined',
  storage_location VARCHAR(120),
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_units_donation FOREIGN KEY (donation_id) REFERENCES donations(donation_id),
  CONSTRAINT fk_units_group FOREIGN KEY (blood_group_id) REFERENCES blood_groups(blood_group_id),
  CONSTRAINT fk_units_component FOREIGN KEY (component_id) REFERENCES blood_components(component_id),
  CONSTRAINT chk_unit_dates CHECK (expires_on > DATE(collected_at)),
  CONSTRAINT chk_unit_volume CHECK (volume_ml > 0),
  INDEX idx_inventory_search (blood_group_id, component_id, unit_status, expires_on)
) ENGINE=InnoDB;

-- 12. Hospital requests
CREATE TABLE blood_requests (
  request_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  hospital_id BIGINT UNSIGNED NOT NULL,
  requested_by BIGINT UNSIGNED NOT NULL,
  request_datetime DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  required_by DATETIME NOT NULL,
  patient_reference VARCHAR(80),
  priority ENUM('routine','urgent','emergency') NOT NULL DEFAULT 'routine',
  clinical_notes VARCHAR(500),
  request_status ENUM('submitted','under_review','approved','partially_fulfilled','fulfilled','rejected','cancelled') NOT NULL DEFAULT 'submitted',
  reviewed_by BIGINT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  review_notes VARCHAR(500),
  CONSTRAINT fk_requests_hospital FOREIGN KEY (hospital_id) REFERENCES hospitals(hospital_id),
  CONSTRAINT fk_requests_user FOREIGN KEY (requested_by) REFERENCES users(user_id),
  CONSTRAINT fk_requests_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(user_id),
  CONSTRAINT chk_required_by CHECK (required_by >= request_datetime),
  INDEX idx_request_status_date (request_status, required_by)
) ENGINE=InnoDB;

-- 13. Requested blood groups/components and quantities
CREATE TABLE request_items (
  request_item_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_id BIGINT UNSIGNED NOT NULL,
  blood_group_id TINYINT UNSIGNED NOT NULL,
  component_id TINYINT UNSIGNED NOT NULL,
  quantity_units SMALLINT UNSIGNED NOT NULL,
  notes VARCHAR(255),
  CONSTRAINT fk_reqitems_request FOREIGN KEY (request_id) REFERENCES blood_requests(request_id),
  CONSTRAINT fk_reqitems_group FOREIGN KEY (blood_group_id) REFERENCES blood_groups(blood_group_id),
  CONSTRAINT fk_reqitems_component FOREIGN KEY (component_id) REFERENCES blood_components(component_id),
  CONSTRAINT chk_request_quantity CHECK (quantity_units > 0),
  INDEX idx_request_item (request_id, blood_group_id, component_id)
) ENGINE=InnoDB;

-- 14. Issue / distribution header
CREATE TABLE blood_issues (
  issue_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_id BIGINT UNSIGNED NOT NULL,
  issued_by BIGINT UNSIGNED NOT NULL,
  issue_datetime DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  issue_status ENUM('draft','completed','cancelled') NOT NULL DEFAULT 'draft',
  notes VARCHAR(500),
  CONSTRAINT fk_issues_request FOREIGN KEY (request_id) REFERENCES blood_requests(request_id),
  CONSTRAINT fk_issues_user FOREIGN KEY (issued_by) REFERENCES users(user_id)
) ENGINE=InnoDB;

-- 15. Exact units issued against a requested line
CREATE TABLE issue_items (
  issue_item_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  issue_id BIGINT UNSIGNED NOT NULL,
  request_item_id BIGINT UNSIGNED NOT NULL,
  blood_unit_id BIGINT UNSIGNED NOT NULL UNIQUE,
  issued_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_issueitems_issue FOREIGN KEY (issue_id) REFERENCES blood_issues(issue_id),
  CONSTRAINT fk_issueitems_reqitem FOREIGN KEY (request_item_id) REFERENCES request_items(request_item_id),
  CONSTRAINT fk_issueitems_unit FOREIGN KEY (blood_unit_id) REFERENCES blood_units(blood_unit_id)
) ENGINE=InnoDB;

-- 16. Notifications
CREATE TABLE notifications (
  notification_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(160) NOT NULL,
  message VARCHAR(1000) NOT NULL,
  notification_type ENUM('info','success','warning','alert') NOT NULL DEFAULT 'info',
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(user_id),
  INDEX idx_notifications_user_read (user_id, is_read, created_at)
) ENGINE=InnoDB;

-- 17. Audit trail
CREATE TABLE audit_logs (
  audit_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NULL,
  action_name VARCHAR(100) NOT NULL,
  entity_name VARCHAR(80) NOT NULL,
  entity_id BIGINT UNSIGNED NULL,
  details JSON NULL,
  ip_address VARCHAR(45),
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users(user_id),
  INDEX idx_audit_entity (entity_name, entity_id),
  INDEX idx_audit_created (created_at)
) ENGINE=InnoDB;

-- Seed master/reference data
INSERT INTO roles (role_name, description) VALUES
('admin','System administrator'),
('donor','Registered blood donor'),
('hospital','Verified hospital representative');

INSERT INTO blood_groups (group_code) VALUES
('A+'),('A-'),('B+'),('B-'),('AB+'),('AB-'),('O+'),('O-');

INSERT INTO blood_components (component_name, description) VALUES
('Whole Blood','Whole blood collection'),
('Packed Red Blood Cells','Red cell component'),
('Platelets','Platelet component'),
('Fresh Frozen Plasma','Plasma component'),
('Cryoprecipitate','Plasma-derived component');

-- View 1: inventory counts by group/component/status (includes expired separately)
CREATE OR REPLACE VIEW vw_available_inventory AS
SELECT bg.group_code, bc.component_name,
       COUNT(bu.blood_unit_id) AS total_units,
       SUM(CASE WHEN bu.unit_status = 'available' AND bu.expires_on >= CURDATE()
                THEN 1 ELSE 0 END) AS usable_available_units,
       SUM(CASE WHEN bu.unit_status = 'available' AND bu.expires_on < CURDATE()
                THEN 1 ELSE 0 END) AS expired_units
FROM blood_groups bg
CROSS JOIN blood_components bc
LEFT JOIN blood_units bu
  ON bu.blood_group_id = bg.blood_group_id
 AND bu.component_id = bc.component_id
GROUP BY bg.blood_group_id, bg.group_code, bc.component_id, bc.component_name;

-- View 2: hospital request summary
CREATE OR REPLACE VIEW vw_hospital_request_summary AS
SELECT br.request_id, h.hospital_name, br.request_datetime, br.required_by,
       br.priority, br.request_status,
       COUNT(DISTINCT ri.request_item_id) AS requested_lines,
       COALESCE(SUM(ri.quantity_units), 0) AS requested_units,
       COUNT(DISTINCT ii.issue_item_id) AS issued_units
FROM blood_requests br
JOIN hospitals h ON h.hospital_id = br.hospital_id
LEFT JOIN request_items ri ON ri.request_id = br.request_id
LEFT JOIN blood_issues bi ON bi.request_id = br.request_id
LEFT JOIN issue_items ii ON ii.issue_id = bi.issue_id
GROUP BY br.request_id, h.hospital_name, br.request_datetime,
         br.required_by, br.priority, br.request_status;

-- View 3: donor donation history
CREATE OR REPLACE VIEW vw_donor_history AS
SELECT d.donor_id, u.full_name, bg.group_code,
       dn.donation_id, dn.donation_datetime, dn.volume_ml, dn.donation_status
FROM donors d
JOIN users u ON u.user_id = d.user_id
JOIN blood_groups bg ON bg.blood_group_id = d.blood_group_id
LEFT JOIN donations dn ON dn.donor_id = d.donor_id;

-- Trigger: validate a unit before it is attached to an issue.
-- It checks matching request line, component/group, availability and expiry.
DELIMITER $$
CREATE TRIGGER trg_validate_issue_item
BEFORE INSERT ON issue_items
FOR EACH ROW
BEGIN
  DECLARE v_issue_request BIGINT UNSIGNED;
  DECLARE v_unit_group TINYINT UNSIGNED;
  DECLARE v_unit_component TINYINT UNSIGNED;
  DECLARE v_req_group TINYINT UNSIGNED;
  DECLARE v_req_component TINYINT UNSIGNED;
  DECLARE v_unit_status VARCHAR(20);
  DECLARE v_expiry DATE;

  SELECT request_id INTO v_issue_request
  FROM blood_issues WHERE issue_id = NEW.issue_id;

  SELECT blood_group_id, component_id, unit_status, expires_on
    INTO v_unit_group, v_unit_component, v_unit_status, v_expiry
  FROM blood_units WHERE blood_unit_id = NEW.blood_unit_id;

  SELECT blood_group_id, component_id
    INTO v_req_group, v_req_component
  FROM request_items
  WHERE request_item_id = NEW.request_item_id
    AND request_id = v_issue_request;

  IF v_unit_group <> v_req_group OR v_unit_component <> v_req_component THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Blood unit does not match the requested group/component.';
  END IF;

  IF v_unit_status <> 'available' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Blood unit is not available for issue.';
  END IF;

  IF v_expiry < CURDATE() THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Expired blood unit cannot be issued.';
  END IF;
END$$

-- Trigger: after issue item insertion, mark the exact unit as issued.
CREATE TRIGGER trg_mark_unit_issued
AFTER INSERT ON issue_items
FOR EACH ROW
BEGIN
  UPDATE blood_units
     SET unit_status = 'issued'
   WHERE blood_unit_id = NEW.blood_unit_id;
END$$
DELIMITER ;

-- Helpful example queries:
-- 1. Available, non-expired units by blood group:
-- SELECT * FROM vw_available_inventory WHERE usable_available_units > 0;

-- 2. Pending/urgent requests:
-- SELECT * FROM vw_hospital_request_summary
-- WHERE request_status IN ('submitted','under_review')
-- ORDER BY FIELD(priority,'emergency','urgent','routine'), required_by;

-- 3. Donor history:
-- SELECT * FROM vw_donor_history WHERE donor_id = 1;

-- 4. Monthly donation totals:
-- SELECT DATE_FORMAT(donation_datetime,'%Y-%m') AS donation_month,
--        COUNT(*) AS donations, SUM(volume_ml) AS total_volume_ml
-- FROM donations WHERE donation_status = 'accepted'
-- GROUP BY DATE_FORMAT(donation_datetime,'%Y-%m')
-- ORDER BY donation_month;

-- 5. Donors grouped by blood group:
-- SELECT bg.group_code, COUNT(*) AS donor_count
-- FROM donors d JOIN blood_groups bg USING (blood_group_id)
-- GROUP BY bg.blood_group_id, bg.group_code;
