CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) UNIQUE NOT NULL,
    is_admin BOOLEAN DEFAULT 0,
    failed_attempts INT DEFAULT 0,
    lock_expiry DATETIME NULL
);

INSERT INTO users (username, is_admin) VALUES ('CHANGE_TO_YOUR_ADS_ACCOUNT', 1);

CREATE TABLE IF NOT EXISTS settings (
    setting_key VARCHAR(100) PRIMARY KEY,
    setting_value TEXT
);

CREATE TABLE IF NOT EXISTS logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    timestamp DATETIME DEFAULT CURRENT_TIMESTAMP,
    tech_username VARCHAR(100),
    ip_address VARCHAR(45),
    target_pc VARCHAR(100),
    action VARCHAR(50), 
    status VARCHAR(50) 
);

CREATE TABLE IF NOT EXISTS locked_ips (
    ip_address VARCHAR(45) PRIMARY KEY,
    failed_attempts INT DEFAULT 0,
    lock_expiry DATETIME NULL
);

-- Default settings
INSERT IGNORE INTO settings (setting_key, setting_value) VALUES 
('ldap_host', 'ldap://example.local'),
('ldap_domain', 'example.local'),
('alert_email_to', 'admin@example.local'),
('alert_email_from', 'laps-portal@example.local'),
('laps_svc_user', 'LAPS-Authority'),
('laps_svc_pass', 'YOUR_SERVICE_PASSWORD'),
('smtp_host', 'smtp.example.local'),
('smtp_port', '587'),
('smtp_user', ''),
('smtp_pass', ''),
('smtp_secure', 'tls');

CREATE TABLE IF NOT EXISTS ous (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ou_path VARCHAR(255) UNIQUE NOT NULL,
    description VARCHAR(255)
);

CREATE TABLE IF NOT EXISTS user_ous (
    user_id INT,
    ou_id INT,
    PRIMARY KEY (user_id, ou_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (ou_id) REFERENCES ous(id) ON DELETE CASCADE
);


