CREATE DATABASE IF NOT EXISTS lucky_wheel;
USE lucky_wheel;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') DEFAULT 'user',
    balance DECIMAL(10,2) NOT NULL DEFAULT 1000.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS spins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    bet_amount DECIMAL(10,2) NOT NULL,
    win_amount DECIMAL(10,2) NOT NULL,
    result_segment INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(50) NOT NULL UNIQUE,
    setting_value VARCHAR(255) DEFAULT NULL
);

-- Insert a default admin and default user
-- Plain text passwords used as requested.
INSERT IGNORE INTO users (id, username, password, role, balance) VALUES (1, 'admin', 'admin123', 'admin', 99999.00);
INSERT IGNORE INTO users (id, username, password, role, balance) VALUES (2, 'testuser', 'password123', 'user', 1000.00);

-- Insert default settings
INSERT IGNORE INTO settings (setting_key, setting_value) VALUES ('rigged_segment', 'random');
