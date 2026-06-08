-- Coffer Salon Management System
CREATE DATABASE IF NOT EXISTS coffer_salon CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE coffer_salon;

DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS appointments;
DROP TABLE IF EXISTS services;
DROP TABLE IF EXISTS clients;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS settings;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('Admin', 'Receptionist') NOT NULL DEFAULT 'Receptionist',
    phone VARCHAR(20) DEFAULT NULL,
    photo VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE clients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    address VARCHAR(255) DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category VARCHAR(50) NOT NULL,
    service_name VARCHAR(100) NOT NULL,
    price DECIMAL(10, 2) NOT NULL DEFAULT 0,
    duration INT NOT NULL DEFAULT 30 COMMENT 'Duration in minutes',
    image VARCHAR(255) DEFAULT NULL
);

CREATE TABLE appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    service_id INT NOT NULL,
    staff_id INT NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    status ENUM('Pending', 'Confirmed', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Pending',
    notes TEXT DEFAULT NULL,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE RESTRICT,
    FOREIGN KEY (staff_id) REFERENCES users(id) ON DELETE RESTRICT
);

CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    appointment_id INT DEFAULT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    payment_method ENUM('Zaad', 'Edahab', 'Cash') NOT NULL,
    currency ENUM('USD', 'SLSH') NOT NULL DEFAULT 'USD',
    notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL
);

CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    app_name VARCHAR(100) NOT NULL DEFAULT 'Coffer Salon',
    salon_name VARCHAR(100) NOT NULL DEFAULT 'Coffer Beauty Salon',
    logo VARCHAR(255) DEFAULT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    address VARCHAR(255) DEFAULT NULL,
    email VARCHAR(100) DEFAULT NULL,
    currency VARCHAR(10) NOT NULL DEFAULT 'USD',
    timezone VARCHAR(50) NOT NULL DEFAULT 'Africa/Mogadishu',
    theme_primary VARCHAR(20) DEFAULT '#c9a87c',
    theme_secondary VARCHAR(20) DEFAULT '#f8e8ee',
    dark_mode TINYINT(1) NOT NULL DEFAULT 0
);

-- Placeholder admin (installer replaces with your chosen password; photo added via Register Staff)
INSERT INTO users (full_name, username, password, role, phone, photo) VALUES
('System Administrator', 'admin', '$2y$12$iVn2hHPyBbIAKDWcbGkN/OeP2xMCHUvsQj53AQnqODOUsVfXR5w76', 'Admin', '+252634000000', NULL);

INSERT INTO settings (app_name, salon_name, phone, email, address, currency, timezone) VALUES
('Coffer', 'Coffer Beauty Salon', '+252634000000', 'info@coffer.salon', 'Hargeisa, Somaliland', 'USD', 'Africa/Mogadishu');

INSERT INTO services (category, service_name, price, duration, image) VALUES
('Hair', 'Hair Cut', 15.00, 45, NULL),
('Hair', 'Hair Color', 45.00, 120, NULL),
('Hair', 'Hair Style', 25.00, 60, NULL),
('Nails', 'Manicure', 12.00, 40, NULL),
('Nails', 'Pedicure', 15.00, 50, NULL),
('Makeup', 'Bridal Makeup', 80.00, 90, NULL),
('Makeup', 'Party Makeup', 35.00, 60, NULL),
('Henna', 'Simple Henna', 20.00, 60, NULL),
('Henna', 'Bridal Henna', 60.00, 120, NULL);
