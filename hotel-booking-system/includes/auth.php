<?php
// Check if user is logged in as admin
function checkAdminAuth() {
    if (!isset($_SESSION['admin_id'])) {
        header("Location: login.php");
        exit();
    }
}

// Check if user is logged in (for public pages)
function checkUserAuth() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }
}

// Sanitize input data
function sanitizeInput($data, $conn = null) {
    if ($conn) {
        $data = mysqli_real_escape_string($conn, $data);
    }
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Generate booking reference
function generateBookingReference() {
    return 'BOOK-' . time() . rand(100, 999);
}

// Calculate total amount
function calculateTotalAmount($price, $check_in, $check_out) {
    $check_in_date = new DateTime($check_in);
    $check_out_date = new DateTime($check_out);
    $interval = $check_in_date->diff($check_out_date);
    $nights = $interval->days;
    
    return $price * $nights;
}
?>