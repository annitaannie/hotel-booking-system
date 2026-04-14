<?php
require_once '../config/database.php';

$conn = getDBConnection();

// Create admin user if not exists
$check = mysqli_query($conn, "SELECT * FROM admins WHERE username = 'admin'");

if (mysqli_num_rows($check) == 0) {
    // Create admin
    $password_hash = password_hash('admin123', PASSWORD_DEFAULT);
    $sql = "INSERT INTO admins (username, password, email, full_name) 
            VALUES ('admin', '$password_hash', 'admin@hotel.com', 'System Admin')";
    
    if (mysqli_query($conn, $sql)) {
        echo "Admin user created successfully!<br>";
        echo "Username: admin<br>";
        echo "Password: admin123<br>";
        echo "Hash: $password_hash<br>";
    } else {
        echo "Error creating admin: " . mysqli_error($conn);
    }
} else {
    // Update password
    $admin = mysqli_fetch_assoc($check);
    $password_hash = password_hash('admin123', PASSWORD_DEFAULT);
    
    $sql = "UPDATE admins SET password = '$password_hash' WHERE id = {$admin['id']}";
    
    if (mysqli_query($conn, $sql)) {
        echo "Admin password updated successfully!<br>";
        echo "Username: admin<br>";
        echo "Password: admin123<br>";
        echo "Old Hash: {$admin['password']}<br>";
        echo "New Hash: $password_hash<br>";
        
        // Verify
        if (password_verify('admin123', $password_hash)) {
            echo "Password verification: SUCCESS!<br>";
        } else {
            echo "Password verification: FAILED!<br>";
        }
    } else {
        echo "Error updating password: " . mysqli_error($conn);
    }
}

closeDBConnection($conn);

echo "<hr><a href='login.php'>Go to Login</a>";
?>