-- Database schema for consultation booking system

CREATE DATABASE IF NOT EXISTS consultation_system;
USE consultation_system;

-- Users table for admin, consultants, and clients
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'consultant', 'client') NOT NULL,
    first_name VARCHAR(50),
    last_name VARCHAR(50),
    phone VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Consultation types table
CREATE TABLE consultation_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    duration_minutes INT DEFAULT 60,
    price DECIMAL(10,2) DEFAULT 0.00
);

-- Time slots for available consultations
CREATE TABLE time_slots (
    id INT AUTO_INCREMENT PRIMARY KEY,
    consultant_id INT NOT NULL,
    consultation_type_id INT NOT NULL,
    start_time DATETIME NOT NULL,
    end_time DATETIME NOT NULL,
    is_booked TINYINT(1) DEFAULT 0,
    booked_by_client_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (consultant_id) REFERENCES users(id),
    FOREIGN KEY (booked_by_client_id) REFERENCES users(id),
    FOREIGN KEY (consultation_type_id) REFERENCES consultation_types(id)
);

-- Appointments table
CREATE TABLE appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    consultant_id INT NOT NULL,
    consultation_type_id INT NOT NULL,
    slot_id INT NOT NULL,
    appointment_date DATETIME NOT NULL,
    status ENUM('scheduled', 'completed', 'cancelled', 'no_show') DEFAULT 'scheduled',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES users(id),
    FOREIGN KEY (consultant_id) REFERENCES users(id),
    FOREIGN KEY (consultation_type_id) REFERENCES consultation_types(id),
    FOREIGN KEY (slot_id) REFERENCES time_slots(id)
);

-- Insert initial consultation types
INSERT INTO consultation_types (name, description, duration_minutes, price) VALUES
('Бизнес-стартап', 'Консультация по запуску нового бизнеса', 60, 5000.00),
('Налогообложение', 'Консультация по вопросам налогообложения для бизнеса', 60, 4500.00),
('Финансовый план', 'Разработка финансового плана для стартапа', 90, 7000.00);

-- Insert sample admin user (password: admin123)
INSERT INTO users (username, email, password, role, first_name, last_name, phone) VALUES
('admin', 'admin@example.com', '$2y$10$rOzJvQqYhLlW9kGtVwNj.eHgFmXaBcDeFgHiJkLmNoPqRsTuVwXyZ', 'admin', 'Админ', 'Системы', '+79991234567');

-- Insert sample consultant
INSERT INTO users (username, email, password, role, first_name, last_name, phone) VALUES
('consultant1', 'consultant@example.com', '$2y$10$rOzJvQqYhLlW9kGtVwNj.eHgFmXaBcDeFgHiJkLmNoPqRsTuVwXyZ', 'consultant', 'Иван', 'Петров', '+79997654321');