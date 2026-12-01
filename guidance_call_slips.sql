CREATE TABLE IF NOT EXISTS guidance_call_slips (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    request_key CHAR(32) NOT NULL,
    campus VARCHAR(120) NOT NULL,
    slip_date DATE NOT NULL,
    slip_time TIME NOT NULL,
    consult_type ENUM('Routine', 'Referral', 'Individual', 'Group') NOT NULL,
    students_json TEXT NOT NULL,
    session_start TIME NOT NULL,
    session_end TIME NOT NULL,
    requested_by VARCHAR(160) NOT NULL,
    noted_by VARCHAR(160) NOT NULL,
    submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    approved_at DATETIME DEFAULT NULL,
    approved_by VARCHAR(255) DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_call_slip_request (request_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
