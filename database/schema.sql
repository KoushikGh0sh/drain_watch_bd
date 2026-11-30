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
