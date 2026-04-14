<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'hotel_booking_system');

// Create connection
function getDBConnection() {
    $conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    // Check connection
    if (!$conn) {
        die("Connection failed: " . mysqli_connect_error());
    }
    
    return $conn;
}

// Close connection
function closeDBConnection($conn) {
    mysqli_close($conn);
}

// Create database and tables if they don't exist
function initializeDatabase() {
    $conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS);
    
    if (!$conn) {
        die("Connection failed: " . mysqli_connect_error());
    }
    
    // Create database if not exists
    $sql = "CREATE DATABASE IF NOT EXISTS " . DB_NAME;
    if (!mysqli_query($conn, $sql)) {
        die("Error creating database: " . mysqli_error($conn));
    }
    
    // Select database
    mysqli_select_db($conn, DB_NAME);
    
    // Create rooms table
    $sql = "CREATE TABLE IF NOT EXISTS rooms (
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
    )";
    
    if (!mysqli_query($conn, $sql)) {
        die("Error creating rooms table: " . mysqli_error($conn));
    }
    
    // Create bookings table
    $sql = "CREATE TABLE IF NOT EXISTS bookings (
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
    )";
    
    if (!mysqli_query($conn, $sql)) {
        die("Error creating bookings table: " . mysqli_error($conn));
    }
    
    // Create admins table
    $sql = "CREATE TABLE IF NOT EXISTS admins (
        id INT PRIMARY KEY AUTO_INCREMENT,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        email VARCHAR(100) NOT NULL,
        full_name VARCHAR(100) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    
    if (!mysqli_query($conn, $sql)) {
        die("Error creating admins table: " . mysqli_error($conn));
    }
    
    // Check if admin exists, if not create one
    $result = mysqli_query($conn, "SELECT COUNT(*) as count FROM admins");
    $row = mysqli_fetch_assoc($result);
    
    if ($row['count'] == 0) {
        // Default admin credentials
        $username = 'admin';
        $password = password_hash('admin123', PASSWORD_DEFAULT);
        $email = 'admin@hotel.com';
        $full_name = 'System Administrator';
        
        $sql = "INSERT INTO admins (username, password, email, full_name) 
                VALUES ('$username', '$password', '$email', '$full_name')";
        
        if (!mysqli_query($conn, $sql)) {
            die("Error creating admin user: " . mysqli_error($conn));
        }
    }
    
    // Check if rooms exist, if not insert sample data
    $result = mysqli_query($conn, "SELECT COUNT(*) as count FROM rooms");
    $row = mysqli_fetch_assoc($result);
    
    if ($row['count'] == 0) {
        // Insert sample rooms
        $rooms = [
            ["101", "Standard", "Cozy room with basic amenities", 80.00, 2, "WiFi, TV, AC"],
            ["102", "Standard", "Comfortable room for couples", 80.00, 2, "WiFi, TV, AC"],
            ["201", "Deluxe", "Spacious room with city view", 120.00, 3, "WiFi, TV, AC, Mini-bar"],
            ["202", "Deluxe", "Luxurious room with balcony", 120.00, 3, "WiFi, TV, AC, Mini-bar, Balcony"],
            ["301", "Suite", "Premium suite with living area", 200.00, 4, "WiFi, Smart TV, AC, Mini-bar, Jacuzzi"],
            ["302", "Family", "Large room for families", 150.00, 5, "WiFi, TV, AC, Connecting rooms available"]
        ];
        
        foreach ($rooms as $room) {
            $sql = "INSERT INTO rooms (room_number, room_type, description, price, capacity, features) 
                    VALUES ('{$room[0]}', '{$room[1]}', '{$room[2]}', {$room[3]}, {$room[4]}, '{$room[5]}')";
            mysqli_query($conn, $sql);
        }
    }
    
    mysqli_close($conn);
}

// Initialize database on first run
initializeDatabase();
?>