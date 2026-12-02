CREATE DATABASE IF NOT EXISTS secprog_helpdesk CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE secprog_helpdesk;

CREATE TABLE users (
 id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL,
 email VARCHAR(150) NOT NULL UNIQUE,
 password VARCHAR(255) NOT NULL,
 role ENUM('user','it_staff','admin') NOT NULL DEFAULT 'user',
 phone VARCHAR(30) DEFAULT NULL,
 photo VARCHAR(255) DEFAULT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE categories (
 id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL UNIQUE,
 description VARCHAR(255) DEFAULT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE tickets (
 id INT AUTO_INCREMENT PRIMARY KEY,
 ticket_code VARCHAR(24) NOT NULL UNIQUE,
 user_id INT NOT NULL,
 assigned_to INT DEFAULT NULL,
 category_id INT NOT NULL,
 subject VARCHAR(180) NOT NULL,
 description TEXT NOT NULL,
 priority ENUM('Low','Medium','High','Urgent') NOT NULL DEFAULT 'Medium',
 status ENUM('Open','In Progress','Resolved','Closed') NOT NULL DEFAULT 'Open',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id),
 FOREIGN KEY(assigned_to) REFERENCES users(id) ON DELETE SET NULL,
 FOREIGN KEY(category_id) REFERENCES categories(id)
);

CREATE TABLE login_attempts (
 id INT AUTO_INCREMENT PRIMARY KEY,
 email VARCHAR(150) NOT NULL,
 attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX(email, attempted_at)
);

CREATE TABLE password_resets (
 id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL,
 token_hash VARCHAR(255) NOT NULL,
 expires_at DATETIME NOT NULL,
 used TINYINT(1) NOT NULL DEFAULT 0,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
);

INSERT IGNORE INTO categories(name,description) VALUES
('Hardware','Laptop, komputer, printer, dan perangkat fisik'),
('Software','Aplikasi, sistem operasi, dan instalasi software'),
('Network','Wi-Fi, LAN, VPN, dan koneksi internet'),
('Account','Akun, akses, dan reset password'),
('Other','Permintaan bantuan lainnya');

-- Akun demo dibuat saat pertama kali membuka aplikasi:
-- admin@helpdesk.local / password
-- staff@helpdesk.local / password
-- user@helpdesk.local / password
