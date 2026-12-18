DROP DATABASE IF EXISTS car_rental_db;
CREATE DATABASE car_rental_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE car_rental_db;

-- 1. جدول الفروع (Offices)
CREATE TABLE Offices (
    office_id INT AUTO_INCREMENT PRIMARY KEY,
    office_name VARCHAR(100) NOT NULL,
    country VARCHAR(60) NOT NULL,
    city VARCHAR(60) NOT NULL,
    address VARCHAR(200) NOT NULL,
    phone VARCHAR(25) NOT NULL
);

-- 2. جدول العملاء (Customers)
CREATE TABLE Customers (
    customer_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(100) NOT NULL,
    phone VARCHAR(25) NOT NULL,
    license_no VARCHAR(30) NOT NULL UNIQUE,
    country VARCHAR(60) NOT NULL,
    city VARCHAR(60) NOT NULL
);

-- 3. جدول السيارات (Cars)
CREATE TABLE Cars (
    car_id INT AUTO_INCREMENT PRIMARY KEY,
    plate_id VARCHAR(20) NOT NULL UNIQUE,
    brand VARCHAR(50) NOT NULL,
    model VARCHAR(50) NOT NULL,
    year INT NOT NULL,
    color VARCHAR(30) NOT NULL,
    category VARCHAR(30) NOT NULL,
    transmission VARCHAR(20) NOT NULL,
    daily_rate DECIMAL(10, 2) NOT NULL,
    status ENUM('Active', 'Out of Service', 'Rented') NOT NULL DEFAULT 'Active',
    office_id INT NOT NULL,
    FOREIGN KEY (office_id) REFERENCES Offices(office_id)
);

-- 4. جدول الحجوزات (Reservations)
CREATE TABLE Reservations (
    reservation_id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    car_id INT NOT NULL,
    pickup_office_id INT NOT NULL,
    return_office_id INT NOT NULL,
    reservation_date DATE NOT NULL,
    pickup_date DATE NOT NULL,
    return_date DATE NOT NULL,
    status ENUM('Reserved', 'Picked Up', 'Returned') NOT NULL DEFAULT 'Reserved',
    total_cost DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (customer_id) REFERENCES Customers(customer_id),
    FOREIGN KEY (car_id) REFERENCES Cars(car_id),
    FOREIGN KEY (pickup_office_id) REFERENCES Offices(office_id),
    FOREIGN KEY (return_office_id) REFERENCES Offices(office_id)
);

-- 5. جدول المدفوعات (Payments)
CREATE TABLE Payments (
    payment_id INT AUTO_INCREMENT PRIMARY KEY,
    reservation_id INT NOT NULL UNIQUE,
    payment_date DATE NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    payment_method VARCHAR(30) NOT NULL,
    FOREIGN KEY (reservation_id) REFERENCES Reservations(reservation_id)
);

-- ==========================================================
-- إدخال بيانات الاختبار (Test Data)
-- ==========================================================

INSERT INTO Offices (office_name, country, city, address, phone) VALUES
('Alexandria Branch', 'Egypt', 'Alexandria', '145 El Geish Rd, Gleem', '035821100'),
('Cairo Airport Branch', 'Egypt', 'Cairo', 'Cairo Airport Terminal 3', '0222659900'),
('Dubai Marina Branch', 'UAE', 'Dubai', 'Al Marsa St, Dubai Marina', '+97143998811'),
('London Heathrow Branch', 'UK', 'London', 'Northern Perimeter Rd', '+442087451122');

INSERT INTO Customers (full_name, email, password, phone, license_no, country, city) VALUES
('Omar Khaled', 'omar@test.com', '1234', '01001112233', 'EG-99812', 'Egypt', 'Alexandria'),
('Sara Mahmoud', 'sara@test.com', '1234', '01112223344', 'EG-77431', 'Egypt', 'Cairo'),
('Tariq Al-Mansoori', 'tariq@test.com', '1234', '+971504445566', 'AE-55109', 'UAE', 'Dubai'),
('James Carter', 'james@test.com', '1234', '+447700900412', 'UK-99182', 'UK', 'London');

INSERT INTO Cars (plate_id, brand, model, year, color, category, transmission, daily_rate, status, office_id) VALUES
('ABC-101', 'Toyota', 'Corolla', 2024, 'White', 'Sedan', 'Automatic', 45.00, 'Active', 1),
('ABC-102', 'Hyundai', 'Tucson', 2025, 'Black', 'SUV', 'Automatic', 70.00, 'Rented', 1),
('CAI-201', 'Kia', 'Cerato', 2023, 'Silver', 'Sedan', 'Automatic', 40.00, 'Out of Service', 2),
('CAI-202', 'Mercedes', 'C200', 2025, 'Black', 'Luxury', 'Automatic', 130.00, 'Active', 2),
('DXB-301', 'Nissan', 'Patrol', 2025, 'White', 'SUV', 'Automatic', 150.00, 'Rented', 3),
('LDN-401', 'BMW', '320i', 2024, 'Blue', 'Luxury', 'Manual', 120.00, 'Active', 4);

INSERT INTO Reservations (customer_id, car_id, pickup_office_id, return_office_id, reservation_date, pickup_date, return_date, status, total_cost) VALUES
(1, 1, 1, 2, '2026-12-01', '2026-12-02', '2026-12-05', 'Returned', 135.00),
(2, 2, 1, 1, '2026-12-10', '2026-12-14', '2026-12-19', 'Picked Up', 350.00),
(3, 5, 3, 3, '2026-12-11', '2026-12-15', '2026-12-20', 'Picked Up', 750.00),
(4, 6, 4, 4, '2026-12-12', '2026-12-22', '2026-12-26', 'Reserved', 480.00),
(1, 4, 2, 1, '2026-12-13', '2026-12-25', '2026-12-28', 'Reserved', 390.00);

INSERT INTO Payments (reservation_id, payment_date, amount, payment_method) VALUES
(1, '2026-12-02', 135.00, 'Credit Card'),
(2, '2026-12-14', 350.00, 'Cash'),
(3, '2026-12-15', 750.00, 'Credit Card'),
(4, '2026-12-12', 480.00, 'Credit Card'),
(5, '2026-12-13', 390.00, 'Cash');