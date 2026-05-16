-- SkyBook AI - Complete Database Schema
-- MySQL Database: skybook_ai

CREATE DATABASE IF NOT EXISTS skybook_ai CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE skybook_ai;

-- ============================================================
-- USERS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    gender ENUM('male','female','other'),
    date_of_birth DATE,
    address TEXT,
    profile_pic VARCHAR(255) DEFAULT 'default.png',
    is_active TINYINT(1) DEFAULT 1,
    is_blocked TINYINT(1) DEFAULT 0,
    reset_token VARCHAR(255) DEFAULT NULL,
    reset_expires DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- ADMINS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('super_admin','admin','manager') DEFAULT 'admin',
    is_active TINYINT(1) DEFAULT 1,
    last_login DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- AIRPORTS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS airports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(10) NOT NULL UNIQUE,
    name VARCHAR(200) NOT NULL,
    city VARCHAR(100) NOT NULL,
    country VARCHAR(100) NOT NULL,
    timezone VARCHAR(50)
) ENGINE=InnoDB;

-- ============================================================
-- FLIGHTS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS flights (
    id INT AUTO_INCREMENT PRIMARY KEY,
    flight_number VARCHAR(20) NOT NULL UNIQUE,
    airline VARCHAR(100) NOT NULL,
    airline_logo VARCHAR(255),
    origin_code VARCHAR(10) NOT NULL,
    origin_city VARCHAR(100) NOT NULL,
    destination_code VARCHAR(10) NOT NULL,
    destination_city VARCHAR(100) NOT NULL,
    departure_time DATETIME NOT NULL,
    arrival_time DATETIME NOT NULL,
    duration VARCHAR(20),
    aircraft_type VARCHAR(50) DEFAULT 'Boeing 737',
    total_seats INT DEFAULT 180,
    economy_seats INT DEFAULT 150,
    business_seats INT DEFAULT 20,
    first_class_seats INT DEFAULT 10,
    economy_price DECIMAL(10,2) NOT NULL,
    business_price DECIMAL(10,2) NOT NULL,
    first_class_price DECIMAL(10,2) NOT NULL,
    status ENUM('scheduled','boarding','departed','arrived','cancelled','delayed') DEFAULT 'scheduled',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- SEATS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS seats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    flight_id INT NOT NULL,
    seat_number VARCHAR(10) NOT NULL,
    seat_class ENUM('economy','business','first') DEFAULT 'economy',
    seat_type ENUM('window','middle','aisle') DEFAULT 'middle',
    is_booked TINYINT(1) DEFAULT 0,
    is_premium TINYINT(1) DEFAULT 0,
    extra_price DECIMAL(8,2) DEFAULT 0.00,
    FOREIGN KEY (flight_id) REFERENCES flights(id) ON DELETE CASCADE,
    UNIQUE KEY unique_seat (flight_id, seat_number)
) ENGINE=InnoDB;

-- ============================================================
-- BOOKINGS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_ref VARCHAR(20) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    flight_id INT NOT NULL,
    trip_type ENUM('one_way','round_trip') DEFAULT 'one_way',
    return_flight_id INT DEFAULT NULL,
    seat_class ENUM('economy','business','first') DEFAULT 'economy',
    passengers INT DEFAULT 1,
    base_price DECIMAL(10,2) NOT NULL,
    tax_amount DECIMAL(10,2) DEFAULT 0.00,
    discount_amount DECIMAL(10,2) DEFAULT 0.00,
    total_amount DECIMAL(10,2) NOT NULL,
    coupon_code VARCHAR(50) DEFAULT NULL,
    meal_preference ENUM('veg','non_veg','vegan','jain','none') DEFAULT 'none',
    special_assistance TEXT,
    baggage_option ENUM('none','15kg','25kg','32kg') DEFAULT 'none',
    status ENUM('pending','confirmed','cancelled','refunded') DEFAULT 'pending',
    cancellation_reason TEXT,
    cancelled_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (flight_id) REFERENCES flights(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- BOOKING SEATS (Many-to-Many)
-- ============================================================
CREATE TABLE IF NOT EXISTS booking_seats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    seat_id INT NOT NULL,
    passenger_name VARCHAR(100),
    passenger_age INT,
    passenger_gender ENUM('male','female','other'),
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    FOREIGN KEY (seat_id) REFERENCES seats(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- PAYMENTS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    transaction_id VARCHAR(100) NOT NULL UNIQUE,
    payment_method ENUM('upi','credit_card','debit_card','net_banking','wallet') NOT NULL,
    payment_gateway VARCHAR(50) DEFAULT 'SkyPay',
    amount DECIMAL(10,2) NOT NULL,
    currency VARCHAR(10) DEFAULT 'INR',
    status ENUM('pending','success','failed','refunded') DEFAULT 'pending',
    payment_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    refund_amount DECIMAL(10,2) DEFAULT 0.00,
    refund_date DATETIME,
    gateway_response TEXT,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- TICKETS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS tickets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ticket_number VARCHAR(30) NOT NULL UNIQUE,
    booking_id INT NOT NULL,
    qr_code TEXT,
    issued_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_valid TINYINT(1) DEFAULT 1,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- OFFERS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS offers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    coupon_code VARCHAR(50) NOT NULL UNIQUE,
    discount_type ENUM('percentage','fixed') DEFAULT 'percentage',
    discount_value DECIMAL(8,2) NOT NULL,
    min_booking_amount DECIMAL(10,2) DEFAULT 0.00,
    max_discount DECIMAL(10,2) DEFAULT NULL,
    valid_from DATE NOT NULL,
    valid_until DATE NOT NULL,
    usage_limit INT DEFAULT NULL,
    used_count INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- NOTIFICATIONS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('booking','payment','flight','offer','system') DEFAULT 'system',
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- REVIEWS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    flight_id INT NOT NULL,
    rating INT CHECK (rating BETWEEN 1 AND 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (flight_id) REFERENCES flights(id)
) ENGINE=InnoDB;

-- ============================================================
-- SEED DATA
-- ============================================================

-- Default Admin
INSERT INTO admins (full_name, email, password, role) VALUES
('Super Admin', 'admin@skybook.ai', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'super_admin');
-- Password: password

-- Airports
INSERT INTO airports (code, name, city, country, timezone) VALUES
('DEL', 'Indira Gandhi International Airport', 'New Delhi', 'India', 'Asia/Kolkata'),
('BOM', 'Chhatrapati Shivaji Maharaj International Airport', 'Mumbai', 'India', 'Asia/Kolkata'),
('BLR', 'Kempegowda International Airport', 'Bangalore', 'India', 'Asia/Kolkata'),
('MAA', 'Chennai International Airport', 'Chennai', 'India', 'Asia/Kolkata'),
('CCU', 'Netaji Subhas Chandra Bose International Airport', 'Kolkata', 'India', 'Asia/Kolkata'),
('HYD', 'Rajiv Gandhi International Airport', 'Hyderabad', 'India', 'Asia/Kolkata'),
('GOI', 'Goa International Airport', 'Goa', 'India', 'Asia/Kolkata'),
('AMD', 'Sardar Vallabhbhai Patel International Airport', 'Ahmedabad', 'India', 'Asia/Kolkata'),
('DXB', 'Dubai International Airport', 'Dubai', 'UAE', 'Asia/Dubai'),
('LHR', 'Heathrow Airport', 'London', 'UK', 'Europe/London'),
('JFK', 'John F. Kennedy International Airport', 'New York', 'USA', 'America/New_York'),
('SIN', 'Singapore Changi Airport', 'Singapore', 'Singapore', 'Asia/Singapore');

-- Sample Flights (dates are relative to NOW so they always appear in future searches)
INSERT INTO flights (flight_number, airline, origin_code, origin_city, destination_code, destination_city, departure_time, arrival_time, duration, economy_price, business_price, first_class_price, total_seats, economy_seats, business_seats, first_class_seats, status) VALUES
('SK101', 'SkyBook Airlines', 'DEL', 'New Delhi', 'BOM', 'Mumbai',        DATE_ADD(NOW(), INTERVAL 3 DAY),  DATE_ADD(DATE_ADD(NOW(), INTERVAL 3 DAY), INTERVAL 130 MINUTE), '2h 10m', 4500.00, 12000.00, 25000.00, 180, 150, 20, 10, 'scheduled'),
('SK102', 'SkyBook Airlines', 'BOM', 'Mumbai',    'DEL', 'New Delhi',     DATE_ADD(NOW(), INTERVAL 3 DAY),  DATE_ADD(DATE_ADD(NOW(), INTERVAL 3 DAY), INTERVAL 135 MINUTE), '2h 15m', 4800.00, 13000.00, 26000.00, 180, 150, 20, 10, 'scheduled'),
('SK201', 'SkyBook Airlines', 'DEL', 'New Delhi', 'BLR', 'Bangalore',     DATE_ADD(NOW(), INTERVAL 4 DAY),  DATE_ADD(DATE_ADD(NOW(), INTERVAL 4 DAY), INTERVAL 150 MINUTE), '2h 30m', 5200.00, 14000.00, 28000.00, 180, 150, 20, 10, 'scheduled'),
('SK202', 'SkyBook Airlines', 'BLR', 'Bangalore', 'DEL', 'New Delhi',     DATE_ADD(NOW(), INTERVAL 4 DAY),  DATE_ADD(DATE_ADD(NOW(), INTERVAL 4 DAY), INTERVAL 150 MINUTE), '2h 30m', 5000.00, 13500.00, 27000.00, 180, 150, 20, 10, 'scheduled'),
('SK301', 'SkyBook Airlines', 'BOM', 'Mumbai',    'GOI', 'Goa',           DATE_ADD(NOW(), INTERVAL 5 DAY),  DATE_ADD(DATE_ADD(NOW(), INTERVAL 5 DAY), INTERVAL 75 MINUTE),  '1h 15m', 3200.00,  9000.00, 18000.00, 150, 120, 20, 10, 'scheduled'),
('SK302', 'SkyBook Airlines', 'GOI', 'Goa',       'BOM', 'Mumbai',        DATE_ADD(NOW(), INTERVAL 7 DAY),  DATE_ADD(DATE_ADD(NOW(), INTERVAL 7 DAY), INTERVAL 75 MINUTE),  '1h 15m', 3400.00,  9500.00, 19000.00, 150, 120, 20, 10, 'scheduled'),
('SK401', 'SkyBook Airlines', 'DEL', 'New Delhi', 'DXB', 'Dubai',         DATE_ADD(NOW(), INTERVAL 6 DAY),  DATE_ADD(DATE_ADD(NOW(), INTERVAL 6 DAY), INTERVAL 210 MINUTE), '3h 30m',18000.00, 45000.00, 90000.00, 200, 160, 30, 10, 'scheduled'),
('SK501', 'SkyBook Airlines', 'BOM', 'Mumbai',    'LHR', 'London',        DATE_ADD(NOW(), INTERVAL 8 DAY),  DATE_ADD(DATE_ADD(NOW(), INTERVAL 8 DAY), INTERVAL 570 MINUTE), '9h 30m',45000.00,120000.00,250000.00, 250, 200, 40, 10, 'scheduled'),
('SK601', 'SkyBook Airlines', 'DEL', 'New Delhi', 'SIN', 'Singapore',     DATE_ADD(NOW(), INTERVAL 9 DAY),  DATE_ADD(DATE_ADD(NOW(), INTERVAL 9 DAY), INTERVAL 330 MINUTE), '5h 30m',22000.00, 60000.00,120000.00, 200, 160, 30, 10, 'scheduled'),
('SK701', 'SkyBook Airlines', 'DEL', 'New Delhi', 'MAA', 'Chennai',       DATE_ADD(NOW(), INTERVAL 2 DAY),  DATE_ADD(DATE_ADD(NOW(), INTERVAL 2 DAY), INTERVAL 160 MINUTE), '2h 40m', 4900.00, 13000.00, 26000.00, 180, 150, 20, 10, 'scheduled'),
('SK702', 'SkyBook Airlines', 'MAA', 'Chennai',   'DEL', 'New Delhi',     DATE_ADD(NOW(), INTERVAL 2 DAY),  DATE_ADD(DATE_ADD(NOW(), INTERVAL 2 DAY), INTERVAL 160 MINUTE), '2h 40m', 5100.00, 13500.00, 27000.00, 180, 150, 20, 10, 'scheduled'),
('SK801', 'SkyBook Airlines', 'BOM', 'Mumbai',    'HYD', 'Hyderabad',     DATE_ADD(NOW(), INTERVAL 1 DAY),  DATE_ADD(DATE_ADD(NOW(), INTERVAL 1 DAY), INTERVAL 80 MINUTE),  '1h 20m', 3500.00,  9500.00, 19000.00, 180, 150, 20, 10, 'scheduled'),
('SK802', 'SkyBook Airlines', 'HYD', 'Hyderabad', 'BOM', 'Mumbai',        DATE_ADD(NOW(), INTERVAL 1 DAY),  DATE_ADD(DATE_ADD(NOW(), INTERVAL 1 DAY), INTERVAL 80 MINUTE),  '1h 20m', 3600.00,  9800.00, 20000.00, 180, 150, 20, 10, 'scheduled'),
('SK901', 'SkyBook Airlines', 'DEL', 'New Delhi', 'CCU', 'Kolkata',       DATE_ADD(NOW(), INTERVAL 3 DAY),  DATE_ADD(DATE_ADD(NOW(), INTERVAL 3 DAY), INTERVAL 120 MINUTE), '2h 00m', 4200.00, 11000.00, 22000.00, 180, 150, 20, 10, 'scheduled'),
('SK902', 'SkyBook Airlines', 'CCU', 'Kolkata',   'DEL', 'New Delhi',     DATE_ADD(NOW(), INTERVAL 3 DAY),  DATE_ADD(DATE_ADD(NOW(), INTERVAL 3 DAY), INTERVAL 120 MINUTE), '2h 00m', 4300.00, 11500.00, 23000.00, 180, 150, 20, 10, 'scheduled'),
('SK1001','SkyBook Airlines', 'BLR', 'Bangalore', 'GOI', 'Goa',           DATE_ADD(NOW(), INTERVAL 5 DAY),  DATE_ADD(DATE_ADD(NOW(), INTERVAL 5 DAY), INTERVAL 70 MINUTE),  '1h 10m', 2900.00,  8000.00, 16000.00, 150, 120, 20, 10, 'scheduled'),
('SK1101','SkyBook Airlines', 'DEL', 'New Delhi', 'AMD', 'Ahmedabad',     DATE_ADD(NOW(), INTERVAL 2 DAY),  DATE_ADD(DATE_ADD(NOW(), INTERVAL 2 DAY), INTERVAL 90 MINUTE),  '1h 30m', 3800.00, 10000.00, 20000.00, 180, 150, 20, 10, 'scheduled'),
('SK1201','SkyBook Airlines', 'BOM', 'Mumbai',    'JFK', 'New York',      DATE_ADD(NOW(), INTERVAL 10 DAY), DATE_ADD(DATE_ADD(NOW(), INTERVAL 10 DAY),INTERVAL 900 MINUTE), '15h 00m',55000.00,140000.00,280000.00, 300, 240, 50, 10, 'scheduled');


-- Sample Offers
INSERT INTO offers (title, description, coupon_code, discount_type, discount_value, min_booking_amount, max_discount, valid_from, valid_until, usage_limit, is_active) VALUES
('Summer Sale', 'Get 20% off on all domestic flights', 'SUMMER20', 'percentage', 20.00, 3000.00, 2000.00, '2026-05-01', '2026-08-31', 500, 1),
('First Flight', 'Flat ₹500 off on your first booking', 'FIRST500', 'fixed', 500.00, 2000.00, NULL, '2026-01-01', '2026-12-31', 1000, 1),
('International Deal', '15% off on international flights', 'INTL15', 'percentage', 15.00, 15000.00, 5000.00, '2026-05-01', '2026-07-31', 200, 1),
('Weekend Getaway', '₹1000 off on weekend bookings', 'WEEKEND1000', 'fixed', 1000.00, 5000.00, NULL, '2026-05-01', '2026-12-31', 300, 1);

-- Sample User
INSERT INTO users (full_name, email, password, phone, gender) VALUES
('John Traveler', 'john@example.com', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '9876543210', 'male');
-- Password: password
