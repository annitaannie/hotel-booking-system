-- Create database
CREATE DATABASE hotel_booking_system;
USE hotel_booking_system;

-- Rooms table
CREATE TABLE rooms (
    id INT PRIMARY KEY AUTO_INCREMENT,
    room_number VARCHAR(10) UNIQUE NOT NULL,
    room_type VARCHAR(50) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL,
    capacity INT NOT NULL,
    image_url VARCHAR(255),
    features TEXT,
    status ENUM('available', 'booked', 'maintenance') DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Bookings table
CREATE TABLE bookings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    room_id INT NOT NULL,
    guest_name VARCHAR(100) NOT NULL,
    guest_email VARCHAR(100) NOT NULL,
    guest_phone VARCHAR(20) NOT NULL,
    check_in DATE NOT NULL,
    check_out DATE NOT NULL,
    adults INT NOT NULL,
    children INT DEFAULT 0,
    total_amount DECIMAL(10, 2) NOT NULL,
    special_requests TEXT,
    status ENUM('pending', 'confirmed', 'cancelled', 'completed') DEFAULT 'pending',
    booking_reference VARCHAR(20) UNIQUE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
);

-- Admins table
CREATE TABLE admins (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert sample admin (password: admin123)
INSERT INTO admins (username, password, email, full_name) 
VALUES ('admin', '$2y$10$YourHashedPasswordHere', 'admin@hotel.com', 'System Administrator');

-- Insert sample rooms
INSERT INTO rooms (room_number, room_type, description, price, capacity, features) VALUES
('101', 'Standard', 'Cozy room with basic amenities', 80.00, 2, 'WiFi, TV, AC'),
('102', 'Standard', 'Comfortable room for couples', 80.00, 2, 'WiFi, TV, AC'),
('201', 'Deluxe', 'Spacious room with city view', 120.00, 3, 'WiFi, TV, AC, Mini-bar'),
('202', 'Deluxe', 'Luxurious room with balcony', 120.00, 3, 'WiFi, TV, AC, Mini-bar, Balcony'),
('301', 'Suite', 'Premium suite with living area', 200.00, 4, 'WiFi, Smart TV, AC, Mini-bar, Jacuzzi'),
('302', 'Family', 'Large room for families', 150.00, 5, 'WiFi, TV, AC, Connecting rooms available');