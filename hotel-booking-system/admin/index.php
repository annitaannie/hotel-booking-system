<?php
session_start();
require_once 'config/database.php';

// Get database connection
$conn = getDBConnection();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Grand Hotel - Book Your Stay</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Header -->
    <header class="header">
        <nav class="navbar">
            <div class="logo">
                <h1><i class="fas fa-hotel"></i> Grand Hotel</h1>
            </div>
            <ul class="nav-links">
                <li><a href="index.php"><i class="fas fa-home"></i> Home</a></li>
                <li><a href="public/availability.php"><i class="fas fa-calendar-check"></i> Check Availability</a></li>
                <li><a href="public/booking.php"><i class="fas fa-book"></i> Book Now</a></li>
                <?php if(isset($_SESSION['admin_id'])): ?>
                    <li><a href="admin/dashboard.php"><i class="fas fa-user-shield"></i> Admin Panel</a></li>
                    <li><a href="admin/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                <?php else: ?>
                    <li><a href="admin/login.php"><i class="fas fa-sign-in-alt"></i> Admin Login</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-content">
            <h2>Luxury & Comfort</h2>
            <p>Experience world-class hospitality at our premium hotel</p>
            <a href="public/booking.php" class="btn btn-primary">Book Your Stay Now</a>
        </div>
    </section>

    <!-- Available Rooms Section -->
    <section class="rooms-section">
        <div class="container">
            <h2 class="section-title">Our Rooms & Suites</h2>
            <div class="rooms-grid">
                <?php
                $query = "SELECT * FROM rooms WHERE status = 'available' ORDER BY price ASC";
                $result = mysqli_query($conn, $query);
                
                if ($result && mysqli_num_rows($result) > 0):
                    while($room = mysqli_fetch_assoc($result)):
                ?>
                <div class="room-card">
                    <div class="room-image">
                        <img src="<?php echo !empty($room['image_url']) ? $room['image_url'] : 'https://images.unsplash.com/photo-1611892440504-42a792e24d32?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80'; ?>" 
                             alt="<?php echo htmlspecialchars($room['room_type']); ?>">
                        <span class="room-price">Ksh.<?php echo $room['price']; ?>/night</span>
                    </div>
                    <div class="room-info">
                        <h3><?php echo htmlspecialchars($room['room_type']); ?> - Room <?php echo htmlspecialchars($room['room_number']); ?></h3>
                        <p><?php echo htmlspecialchars($room['description']); ?></p>
                        <div class="room-features">
                            <span><i class="fas fa-user"></i> Capacity: <?php echo $room['capacity']; ?> persons</span>
                            <span><i class="fas fa-wifi"></i> WiFi</span>
                            <span><i class="fas fa-tv"></i> TV</span>
                            <span><i class="fas fa-snowflake"></i> AC</span>
                        </div>
                        <a href="public/booking.php?room_id=<?php echo $room['id']; ?>" class="btn btn-secondary">
                            <i class="fas fa-book"></i> Book Now
                        </a>
                    </div>
                </div>
                <?php endwhile; 
                else: ?>
                    <div class="no-rooms" style="grid-column: 1 / -1; text-align: center; padding: 40px;">
                        <i class="fas fa-bed" style="font-size: 4rem; color: #ddd; margin-bottom: 20px;"></i>
                        <h3>No Rooms Available</h3>
                        <p>Please check back later or contact us for availability.</p>
                    </div>
                <?php endif; 
                
                // Free result and close connection
                if (isset($result)) {
                    mysqli_free_result($result);
                }
                ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> Grand Hotel. All rights reserved.</p>
            <p>Contact: info@grandhotel.com | Phone: +1 (555) 123-4567</p>
        </div>
    </footer>

    <script src="js/script.js"></script>
</body>
</html>

<?php
// Close database connection
closeDBConnection($conn);
?>