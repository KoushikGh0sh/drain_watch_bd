CREATE TABLE IF NOT EXISTS report_image (
 image_id INT AUTO_INCREMENT PRIMARY KEY,
 report_id INT NOT NULL,
 image_reference VARCHAR(255) NOT NULL,
 FOREIGN KEY (report_id) REFERENCES incident_report(report_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
