-- ================================
-- ELECTRIC SCOOTER RENTAL PLATFORM DATABASE
-- ================================

CREATE DATABASE IF NOT EXISTS scooter_rental;
USE scooter_rental;

-- ================================
-- USERS TABLE
-- ================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    role ENUM('user', 'admin') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ================================
-- SCOOTERS TABLE
-- ================================
CREATE TABLE IF NOT EXISTS scooters (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    model VARCHAR(100),
    price_per_hour DECIMAL(10, 2) NOT NULL,
    battery_level INT DEFAULT 100,
    status ENUM('Disponible', 'Louée', 'En maintenance', 'Endommagée') DEFAULT 'Disponible',
    gps_location VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ================================
-- RENTALS TABLE
-- ================================
CREATE TABLE IF NOT EXISTS rentals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    scooter_id INT NOT NULL,
    start_date DATETIME NOT NULL,
    end_date DATETIME,
    status ENUM('En cours', 'Terminé', 'Annulé') DEFAULT 'En cours',
    total_price DECIMAL(10, 2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (scooter_id) REFERENCES scooters(id) ON DELETE CASCADE
);

-- ================================
-- PAYMENTS TABLE
-- ================================
CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    rental_id INT,
    amount DECIMAL(10, 2) NOT NULL,
    status ENUM('Payé', 'Non payé', 'Remboursé') DEFAULT 'Non payé',
    payment_date DATETIME,
    payment_method VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (rental_id) REFERENCES rentals(id) ON DELETE CASCADE
);

-- ================================
-- INSERT SAMPLE DATA
-- ================================

-- Admin user: admin@scooter.com / password123
INSERT INTO users (name, email, password, phone, role) VALUES 
('Admin User', 'admin@scooter.com', '$2y$10$Z8L7w5nZf6kQqL9m2K3J1ez8FqXz5V8Y6m3Q2P1O0N9M8L7K6J5', '+33612345678', 'admin');

-- Regular users (password: password123)
INSERT INTO users (name, email, password, phone, address, role) VALUES 
('Jean Dupont', 'jean@email.com', '$2y$10$Z8L7w5nZf6kQqL9m2K3J1ez8FqXz5V8Y6m3Q2P1O0N9M8L7K6J5', '+33612345679', '123 Rue de Paris, 75000 Paris', 'user'),
('Marie Martin', 'marie@email.com', '$2y$10$Z8L7w5nZf6kQqL9m2K3J1ez8FqXz5V8Y6m3Q2P1O0N9M8L7K6J5', '+33612345680', '456 Avenue Montparnasse, 75014 Paris', 'user'),
('Pierre Lefevre', 'pierre@email.com', '$2y$10$Z8L7w5nZf6kQqL9m2K3J1ez8FqXz5V8Y6m3Q2P1O0N9M8L7K6J5', '+33612345681', '789 Boulevard Beaumarchais, 75003 Paris', 'user');

-- Sample scooters
INSERT INTO scooters (name, model, price_per_hour, battery_level, status, gps_location) VALUES 
('Scooter Pro 1', 'Model X5', 2.50, 95, 'Disponible', '48.8566,2.3522'),
('Scooter Pro 2', 'Model X5', 2.50, 87, 'Disponible', '48.8584,2.2945'),
('Scooter Lite 1', 'Model U3', 1.99, 100, 'Disponible', '48.8626,2.2945'),
('Scooter Lite 2', 'Model U3', 1.99, 42, 'En maintenance', '48.8353,2.3630'),
('Scooter Premium 1', 'Model P10', 3.99, 98, 'Louée', '48.8749,2.2953'),
('Scooter Premium 2', 'Model P10', 3.99, 100, 'Disponible', '48.8566,2.2922');

-- Sample rental
INSERT INTO rentals (user_id, scooter_id, start_date, status, total_price) VALUES 
(2, 5, NOW(), 'En cours', 0),
(2, 1, DATE_SUB(NOW(), INTERVAL 2 DAY), 'Terminé', 15.00),
(3, 3, DATE_SUB(NOW(), INTERVAL 5 DAY), 'Terminé', 9.95);

-- Sample payments
INSERT INTO payments (user_id, rental_id, amount, status, payment_date) VALUES 
(2, 2, 15.00, 'Payé', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(3, 3, 9.95, 'Payé', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(2, 1, 0, 'Non payé', NULL);

-- ================================
-- CREATE INDEXES
-- ================================
CREATE INDEX idx_user_email ON users(email);
CREATE INDEX idx_rental_user ON rentals(user_id);
CREATE INDEX idx_rental_scooter ON rentals(scooter_id);
CREATE INDEX idx_payment_user ON payments(user_id);
CREATE INDEX idx_scooter_status ON scooters(status);
