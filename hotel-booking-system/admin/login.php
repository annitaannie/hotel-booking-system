<?php
session_start();
require_once '../config/database.php';

// Force create admin with correct password hash
$conn = getDBConnection();

// Pre-hashed password for 'admin123'
$pre_hashed_password = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'; // This is hash for 'admin123'

// Check and create admin if not exists
$check_admin = mysqli_query($conn, "SELECT * FROM admins WHERE username = 'admin'");
if (mysqli_num_rows($check_admin) == 0) {
    // Create admin user with pre-hashed password
    $create_admin = "INSERT INTO admins (username, password, email, full_name) 
                    VALUES ('admin', '$pre_hashed_password', 'admin@hotel.com', 'System Administrator')";
    mysqli_query($conn, $create_admin);
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];
    
    $query = "SELECT * FROM admins WHERE username = ?";
    $stmt = mysqli_prepare($conn, $query);
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 's', $username);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($admin = mysqli_fetch_assoc($result)) {
            // Verify password
            if (password_verify($password, $admin['password'])) {
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_name'] = $admin['full_name'];
                $_SESSION['admin_username'] = $admin['username'];
                
                mysqli_stmt_close($stmt);
                closeDBConnection($conn);
                
                header("Location: dashboard.php");
                exit();
            } else {
                $error = "Invalid password. Try 'admin123'";
            }
        } else {
            $error = "User not found.";
        }
        
        mysqli_stmt_close($stmt);
    } else {
        $error = "Database error: " . mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Grand Hotel</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="login-container">
    <div class="login-box">
        <h1><i class="fas fa-user-shield"></i> Admin Login</h1>
        <p>Please enter your credentials to access the admin panel.</p>
        
        <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" 
                       class="form-control" required 
                       placeholder="Enter username"
                       value="admin">
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" 
                       class="form-control" required 
                       placeholder="Enter password"
                       value="admin123">
            </div>
            
            <button type="submit" class="btn btn-primary btn-block">
                <i class="fas fa-sign-in-alt"></i> Login with admin/admin123
            </button>
        </form>
        
        <div style="margin-top: 20px; text-align: center;">
            <a href="../index.php" style="color: #666; text-decoration: none;">
                <i class="fas fa-arrow-left"></i> Back to Home
            </a>
        </div>
        
        <?php
        // Debug info
        if (isset($_GET['debug'])) {
            echo "<div style='margin-top: 20px; background: #f0f0f0; padding: 10px; border-radius: 5px; text-align: left;'>";
            echo "<h4>Debug Info:</h4>";
            
            $result = mysqli_query($conn, "SELECT * FROM admins");
            echo "<p>Admin records: " . mysqli_num_rows($result) . "</p>";
            
            while($row = mysqli_fetch_assoc($result)) {
                echo "<p>Username: {$row['username']}, Password Hash: {$row['password']}</p>";
            }
            
            // Test password verification
            $test_password = 'admin123';
            $test_hash = password_hash($test_password, PASSWORD_DEFAULT);
            echo "<p>Test hash for 'admin123': $test_hash</p>";
            
            echo "</div>";
        }
        ?>
    </div>
    
    <script>
        // Auto-submit form for testing (remove in production)
        setTimeout(function() {
            document.querySelector('form').submit();
        }, 1000);
    </script>
</body>
</html>

<?php
closeDBConnection($conn);
?>