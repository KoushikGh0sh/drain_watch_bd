-- DrainWatch BD | CSE311L database submission

CREATE DATABASE IF NOT EXISTS drainwatch_bd CHARACTER SET utf8mb4;
USE drainwatch_bd;
CREATE TABLE user_account (
 user_id INT AUTO_INCREMENT PRIMARY KEY,
 full_name VARCHAR(100) NOT NULL,
 email VARCHAR(254) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 phone VARCHAR(30),
 role ENUM('Resident','Staff','Responder') NOT NULL DEFAULT 'Resident',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE report_category (
 category_id INT AUTO_INCREMENT PRIMARY KEY,
 category_name VARCHAR(100) NOT NULL UNIQUE,
 description TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE incident_report (
 report_id INT AUTO_INCREMENT PRIMARY KEY,
 reporter_id INT NOT NULL,
 category_id INT NOT NULL,
 description TEXT NOT NULL,
 address VARCHAR(255) NOT NULL,
 incident_at DATETIME NOT NULL,
 severity ENUM('Low','Medium','High') NOT NULL,
 image_reference VARCHAR(255),
 priority ENUM('Low','Medium','High','Critical'),
 current_status ENUM('Pending Review','Assigned','In Progress','Resolved','Rejected') NOT NULL DEFAULT 'Pending Review',
 reviewed_by INT,
 reviewed_at DATETIME,
 reported_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (reporter_id) REFERENCES user_account(user_id),
 FOREIGN KEY (category_id) REFERENCES report_category(category_id),
 FOREIGN KEY (reviewed_by) REFERENCES user_account(user_id),
 CHECK ((reviewed_by IS NULL) = (reviewed_at IS NULL)),
 CHECK (current_status NOT IN ('Assigned','In Progress','Resolved') OR priority IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE report_assignment (
 assignment_id INT AUTO_INCREMENT PRIMARY KEY,
 report_id INT NOT NULL,
 responder_id INT NOT NULL,
 assigned_by INT NOT NULL,
 assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 ended_at DATETIME,
 INDEX (report_id, responder_id, ended_at),
 FOREIGN KEY (report_id) REFERENCES incident_report(report_id),
 FOREIGN KEY (responder_id) REFERENCES user_account(user_id),
 FOREIGN KEY (assigned_by) REFERENCES user_account(user_id),
 CHECK (ended_at IS NULL OR ended_at >= assigned_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE report_history (
 history_id INT AUTO_INCREMENT PRIMARY KEY,
 report_id INT NOT NULL,
 updated_by INT NOT NULL,
 old_status ENUM('Pending Review','Assigned','In Progress','Resolved','Rejected'),
 new_status ENUM('Pending Review','Assigned','In Progress','Resolved','Rejected') NOT NULL,
 update_note TEXT,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (report_id) REFERENCES incident_report(report_id),
 FOREIGN KEY (updated_by) REFERENCES user_account(user_id),
 CHECK (old_status IS NOT NULL OR new_status = 'Pending Review'),
 CHECK (old_status IS NULL OR old_status <> new_status OR (update_note IS NOT NULL AND CHAR_LENGTH(TRIM(update_note)) > 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS report_image (
 image_id INT AUTO_INCREMENT PRIMARY KEY,
 report_id INT NOT NULL,
 image_reference VARCHAR(255) NOT NULL,
 FOREIGN KEY (report_id) REFERENCES incident_report(report_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- All sample data is fictional. Photo rows illustrate attachment metadata only.
-- Demo login: admin@gmail.com / admin; responder@example.test through responder5@example.test / Drainwatch.
-- Other SQL sample accounts use DrainWatchDemo123. Passwords below are hashed.
START TRANSACTION;

INSERT INTO user_account (user_id, full_name, email, password_hash, role, created_at) VALUES
 (1, 'Ayesha Rahman', 'ayesha@example.test', '$2y$10$HHw/H5GSbHn7w7OymDiaUeVZbTm.zdacg.BQ97IPIeNku9ipMykaq', 'Resident', '2026-10-01 09:00:00'),
 (2, 'Tanvir Hossain', 'tanvir@example.test', '$2y$10$HHw/H5GSbHn7w7OymDiaUeVZbTm.zdacg.BQ97IPIeNku9ipMykaq', 'Resident', '2026-10-01 09:00:00'),
 (3, 'Administrator', 'admin@gmail.com', '$2y$10$ZL8VEea0E6r7/LfhpJxtsOQ7Xugw2wuKoo3dbHYGqU1r70l3Sf4xy', 'Staff', '2026-10-01 09:00:00'),
 (4, 'Farhan Ahmed', 'farhan@example.test', '$2y$10$Wfho2sh/Ya/4ti1dOtwVAeDrZIQtiNZWNtpqKc53Cocs7FFn5p6Ru', 'Staff', '2026-10-01 09:00:00'),
 (5, 'Drain Clearing Crew Alpha', 'responder@example.test', '$2y$10$jrgcwluOYRQqLMCOeSbL0.rp4.X3LR9/rxTzbkN3k/somBR6sC7li', 'Responder', '2026-10-01 09:00:00'),
 (6, 'Drainage Response Team Alpha', 'responder2@example.test', '$2y$10$jrgcwluOYRQqLMCOeSbL0.rp4.X3LR9/rxTzbkN3k/somBR6sC7li', 'Responder', '2026-10-01 09:00:00'),
 (7, 'Drain Maintenance Crew Alpha', 'responder3@example.test', '$2y$10$jrgcwluOYRQqLMCOeSbL0.rp4.X3LR9/rxTzbkN3k/somBR6sC7li', 'Responder', '2026-10-01 09:00:00'),
 (8, 'Pump Operations Team Alpha', 'responder4@example.test', '$2y$10$jrgcwluOYRQqLMCOeSbL0.rp4.X3LR9/rxTzbkN3k/somBR6sC7li', 'Responder', '2026-10-01 09:00:00'),
 (9, 'Canal Maintenance Crew', 'responder5@example.test', '$2y$10$jrgcwluOYRQqLMCOeSbL0.rp4.X3LR9/rxTzbkN3k/somBR6sC7li', 'Responder', '2026-10-01 09:00:00');

INSERT INTO report_category (category_id, category_name, description) VALUES
 (1, 'Waterlogged Road', 'Standing water affecting roads or pedestrian access.'),
 (2, 'Blocked Drain', 'An inlet or channel obstructed by waste or sediment.'),
 (3, 'Overflowing Drain', 'Drainage water spilling outside the channel.'),
 (4, 'Drainage Damage', 'A damaged drain, grating, or cover.');

INSERT INTO incident_report
 (report_id, reporter_id, category_id, description, address, incident_at, severity, priority, current_status, reviewed_by, reviewed_at, reported_at)
VALUES
 (1, 1, 1, 'Rainwater covers the entrance to a service lane.', 'Mirpur, Dhaka', '2026-10-25 08:15:00', 'Medium', NULL, 'Pending Review', NULL, NULL, '2026-10-25 08:30:00'),
 (2, 2, 2, 'Plastic waste blocks the inlet beside the bus stop.', 'Mohammadpur, Dhaka', '2026-10-25 08:20:00', 'High', 'High', 'Assigned', 3, '2026-10-25 09:00:00', '2026-10-25 08:35:00'),
 (3, 1, 3, 'Drain water is spilling across the footpath.', 'Rampura, Dhaka', '2026-10-25 08:10:00', 'High', 'Critical', 'In Progress', 4, '2026-10-25 09:10:00', '2026-10-25 08:40:00'),
 (4, 2, 4, 'A broken drain cover leaves an opening in the walkway.', 'Uttara, Dhaka', '2026-10-25 08:00:00', 'High', 'High', 'Resolved', 3, '2026-10-25 09:15:00', '2026-10-25 08:45:00'),
 (5, 1, 2, 'Second report of the obstruction beside the same bus stop.', 'Mohammadpur, Dhaka', '2026-10-25 08:25:00', 'Medium', NULL, 'Rejected', 4, '2026-10-25 09:20:00', '2026-10-25 08:50:00');

INSERT INTO report_assignment (assignment_id, report_id, responder_id, assigned_by, assigned_at, ended_at) VALUES
 (1, 2, 5, 3, '2026-10-25 09:00:00', NULL),
 (2, 3, 6, 4, '2026-10-25 09:10:00', NULL),
 (3, 3, 7, 4, '2026-10-25 09:10:00', NULL),
 (4, 4, 7, 3, '2026-10-25 09:15:00', '2026-10-25 11:30:00');

INSERT INTO report_history (report_id, updated_by, old_status, new_status, update_note, updated_at) VALUES
 (1, 1, NULL, 'Pending Review', 'Report submitted.', '2026-10-25 08:30:00'),
 (2, 2, NULL, 'Pending Review', 'Report submitted.', '2026-10-25 08:35:00'),
 (3, 1, NULL, 'Pending Review', 'Report submitted.', '2026-10-25 08:40:00'),
 (4, 2, NULL, 'Pending Review', 'Report submitted.', '2026-10-25 08:45:00'),
 (5, 1, NULL, 'Pending Review', 'Report submitted.', '2026-10-25 08:50:00'),
 (2, 3, 'Pending Review', 'Assigned', 'Drain clearing crew dispatched.', '2026-10-25 09:00:00'),
 (3, 4, 'Pending Review', 'Assigned', 'Pump operations and drainage teams dispatched.', '2026-10-25 09:10:00'),
 (4, 3, 'Pending Review', 'Assigned', 'Contractor assigned to replace the cover.', '2026-10-25 09:15:00'),
 (5, 4, 'Pending Review', 'Rejected', 'Duplicate of report #2.', '2026-10-25 09:20:00'),
 (3, 6, 'Assigned', 'In Progress', 'Pump setup started at the site.', '2026-10-25 10:00:00'),
 (4, 7, 'Assigned', 'In Progress', 'Damaged cover removed.', '2026-10-25 10:15:00'),
 (4, 7, 'In Progress', 'Resolved', 'New cover installed and inspected.', '2026-10-25 11:30:00');

INSERT INTO report_image (report_id, image_reference) VALUES
 (2, 'sample_blocked_drain_inlet.jpg'),
 (2, 'sample_blocked_drain_street_view.jpg'),
 (4, 'sample_damaged_drain_cover.jpg');

COMMIT;
