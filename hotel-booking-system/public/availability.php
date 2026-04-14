<?php
session_start();
require_once '../config/database.php';

// Get database connection
$conn = getDBConnection();

$available_rooms = [];
$search_params = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $check_in = mysqli_real_escape_string($conn, $_POST['check_in']);
    $check_out = mysqli_real_escape_string($conn, $_POST['check_out']);
    $capacity = isset($_POST['capacity']) ? (int)$_POST['capacity'] : 1;
    
    $search_params = [
        'check_in' => $check_in,
        'check_out' => $check_out,
        'capacity' => $capacity
    ];
    
    // Find rooms that are not booked for the selected dates
    $query = "
        SELECT r.* 
        FROM rooms r 
        WHERE r.capacity >= ? 
        AND r.status = 'available'
        AND r.id NOT IN (
            SELECT b.room_id 
            FROM bookings b 
            WHERE b.status IN ('confirmed', 'pending')
            AND (
                (b.check_in <= ? AND b.check_out >= ?) OR
                (b.check_in >= ? AND b.check_in < ?) OR
                (b.check_out > ? AND b.check_out <= ?)
            )
        )
        ORDER BY r.price ASC
    ";
    
    $stmt = mysqli_prepare($conn, $query);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'issssss', 
            $capacity, 
            $check_out, $check_in,
            $check_in, $check_out,
            $check_in, $check_out
        );
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        while($room = mysqli_fetch_assoc($result)) {
            $available_rooms[] = $room;
        }
        
        mysqli_stmt_close($stmt);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Check Availability - Grand Hotel</title>
    <link rel="stylesheet" href="../css/style.css">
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
                <li><a href="../index.php"><i class="fas fa-home"></i> Home</a></li>
                <li><a href="availability.php" class="active"><i class="fas fa-calendar-check"></i> Check Availability</a></li>
                <li><a href="booking.php"><i class="fas fa-book"></i> Book Now</a></li>
                <?php if(isset($_SESSION['admin_id'])): ?>
                    <li><a href="../admin/dashboard.php"><i class="fas fa-user-shield"></i> Admin Panel</a></li>
                    <li><a href="../admin/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                <?php else: ?>
                    <li><a href="../admin/login.php"><i class="fas fa-sign-in-alt"></i> Admin Login</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>

    <div class="container">
        <div class="form-container">
            <h2>Check Room Availability</h2>
            
            <form id="availabilityForm" method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label for="avail_check_in">Check-in Date</label>
                        <input type="date" id="avail_check_in" name="check_in" 
                               class="form-control" required 
                               value="<?php echo $search_params['check_in'] ?? ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="avail_check_out">Check-out Date</label>
                        <input type="date" id="avail_check_out" name="check_out" 
                               class="form-control" required
                               value="<?php echo $search_params['check_out'] ?? ''; ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="capacity">Number of Guests</label>
                    <select id="capacity" name="capacity" class="form-control" required>
                        <option value="1" <?php echo ($search_params['capacity'] ?? 1) == 1 ? 'selected' : ''; ?>>1 Guest</option>
                        <option value="2" <?php echo ($search_params['capacity'] ?? 1) == 2 ? 'selected' : ''; ?>>2 Guests</option>
                        <option value="3" <?php echo ($search_params['capacity'] ?? 1) == 3 ? 'selected' : ''; ?>>3 Guests</option>
                        <option value="4" <?php echo ($search_params['capacity'] ?? 1) == 4 ? 'selected' : ''; ?>>4 Guests</option>
                        <option value="5" <?php echo ($search_params['capacity'] ?? 1) == 5 ? 'selected' : ''; ?>>5+ Guests</option>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i> Check Availability
                </button>
            </form>
            
            <?php if ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
                <div class="search-results" style="margin-top: 40px;">
                    <h3>Available Rooms (<?php echo count($available_rooms); ?> found)</h3>
                    
                    <?php if (count($available_rooms) > 0): ?>
                        <div class="rooms-grid">
                            <?php foreach($available_rooms as $room): ?>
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
                                            <?php 
                                            if (!empty($room['features'])) {
                                                $features = explode(',', $room['features']);
                                                foreach($features as $feature):
                                                    if(trim($feature)): ?>
                                                        <span><i class="fas fa-check"></i> <?php echo htmlspecialchars(trim($feature)); ?></span>
                                                    <?php endif;
                                                endforeach;
                                            }
                                            ?>
                                        </div>
                                        <a href="booking.php?room_id=<?php echo $room['id']; ?>&check_in=<?php echo $search_params['check_in']; ?>&check_out=<?php echo $search_params['check_out']; ?>" 
                                           class="btn btn-secondary">
                                            <i class="fas fa-book"></i> Book This Room
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle"></i>
                            No rooms available for the selected dates. Please try different dates.
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> Grand Hotel. All rights reserved.</p>
            <p>Contact: info@grandhotel.com | Phone: +1 (555) 123-4567</p>
        </div>
    </footer>

    <script src="../js/script.js"></script>
</body>
</html>

<?php
// Close database connection
closeDBConnection($conn);
?>