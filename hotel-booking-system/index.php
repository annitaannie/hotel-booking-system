<?php
session_start();
require_once 'config/database.php';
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
                $conn = getDBConnection();
                $query = "SELECT * FROM rooms WHERE status = 'available' ORDER BY price ASC";
                $result = mysqli_query($conn, $query);
                
                // Array of room images - you can upload your own images to the images/ folder
                $room_images = [
                    1 => 'room-standard.jpg',    // For Standard rooms
                    2 => 'room-deluxe.jpg',      // For Deluxe rooms  
                    3 => 'room-suite.jpg',       // For Suite rooms
                    4 => 'room-family.jpg',      // For Family rooms
                    5 => 'room-executive.jpg',   // For Executive rooms
                ];
                
                $image_counter = 1;
                
                while($room = mysqli_fetch_assoc($result)):
                    // Determine which image to use based on room type
                    $room_type_lower = strtolower($room['room_type']);
                    $image_file = '';
                    
                    if (file_exists('images/room-' . $room_type_lower . '.jpg')) {
                        $image_file = 'images/room-' . $room_type_lower . '.jpg';
                    } elseif (file_exists('images/room-' . $room_type_lower . '.png')) {
                        $image_file = 'images/room-' . $room_type_lower . '.png';
                    } elseif (file_exists('images/room' . $image_counter . '.jpg')) {
                        $image_file = 'images/room' . $image_counter . '.jpg';
                    } elseif (file_exists('images/' . $room['room_number'] . '.jpg')) {
                        $image_file = 'images/' . $room['room_number'] . '.jpg';
                    } else {
                        // Use Unsplash images as fallback based on room type
                        $unsplash_images = [
                            'standard' => 'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
                            'deluxe' => 'https://images.unsplash.com/photo-1566665797739-1674de7a421a?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
                            'suite' => 'https://images.unsplash.com/photo-1590490360182-c33d57733427?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
                            'family' => 'https://images.unsplash.com/photo-1584132915807-fd1f5fbc078f?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
                            'executive' => 'https://images.unsplash.com/photo-1611892440504-42a792e24d32?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80'
                        ];
                        
                        $room_type_key = strtolower($room['room_type']);
                        $image_file = $unsplash_images[$room_type_key] ?? $unsplash_images['standard'];
                    }
                    
                    // If room has image_url in database, use it
                    if (!empty($room['image_url'])) {
                        $image_file = $room['image_url'];
                    }
                ?>
                <div class="room-card">
                    <div class="room-image">
                        <img src="<?php echo $image_file; ?>" 
                             alt="<?php echo htmlspecialchars($room['room_type']); ?> Room"
                             onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1631049307264-da0ec9d70304?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80'">
                        <span class="room-price">Ksh.<?php echo number_format($room['price'], 0); ?>/night</span>
                    </div>
                    <div class="room-info">
                        <h3><?php echo htmlspecialchars($room['room_type']); ?> - Room <?php echo htmlspecialchars($room['room_number']); ?></h3>
                        <p><?php echo htmlspecialchars($room['description']); ?></p>
                        <div class="room-features">
                            <span><i class="fas fa-user"></i> Capacity: <?php echo $room['capacity']; ?> persons</span>
                            <span><i class="fas fa-wifi"></i> WiFi</span>
                            <span><i class="fas fa-tv"></i> TV</span>
                            <span><i class="fas fa-snowflake"></i> AC</span>
                            <?php 
                            if (!empty($room['features'])) {
                                $features = explode(',', $room['features']);
                                foreach(array_slice($features, 0, 3) as $feature):
                                    if(trim($feature)): ?>
                                        <span><i class="fas fa-check"></i> <?php echo htmlspecialchars(trim($feature)); ?></span>
                                    <?php endif;
                                endforeach;
                            }
                            ?>
                        </div>
                        <a href="public/booking.php?room_id=<?php echo $room['id']; ?>" class="btn btn-secondary">
                            <i class="fas fa-book"></i> Book Now
                        </a>
                    </div>
                </div>
                <?php 
                $image_counter++;
                endwhile; 
                
                if (mysqli_num_rows($result) == 0): ?>
                    <div class="no-rooms" style="grid-column: 1 / -1; text-align: center; padding: 50px;">
                        <i class="fas fa-bed" style="font-size: 4rem; color: #ddd; margin-bottom: 20px;"></i>
                        <h3>No Rooms Available</h3>
                        <p>All our rooms are currently booked. Please check back later or contact us for availability.</p>
                    </div>
                <?php endif;
                
                mysqli_free_result($result);
                closeDBConnection($conn);
                ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> Grand Hotel. All rights reserved.</p>
            <p>Contact: info@grandhotel.com | Phone: +254 792 485 481</p>
            <div class="social-links" style="margin-top: 15px;">
                <a href="#" style="color: white; margin: 0 10px;"><i class="fab fa-facebook"></i></a>
                <a href="#" style="color: white; margin: 0 10px;"><i class="fab fa-twitter"></i></a>
                <a href="#" style="color: white; margin: 0 10px;"><i class="fab fa-instagram"></i></a>
                <a href="#" style="color: white; margin: 0 10px;"><i class="fab fa-tripadvisor"></i></a>
            </div>
        </div>
    </footer>

    <script src="js/script.js"></script>
</body>
</html>