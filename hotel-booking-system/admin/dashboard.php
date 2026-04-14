<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';

checkAdminAuth();

$conn = getDBConnection();

// Get statistics
$total_rooms = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM rooms"))['count'];
$total_bookings = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM bookings"))['count'];
$pending_bookings = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM bookings WHERE status = 'pending'"))['count'];
$confirmed_bookings = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM bookings WHERE status = 'confirmed'"))['count'];
$total_revenue = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(total_amount) as total FROM bookings WHERE status = 'confirmed'"))['total'] ?? 0;

// Get recent bookings
$recent_bookings_query = "
    SELECT b.*, r.room_number, r.room_type 
    FROM bookings b 
    JOIN rooms r ON b.room_id = r.id 
    ORDER BY b.created_at DESC 
    LIMIT 5
";
$recent_bookings_result = mysqli_query($conn, $recent_bookings_query);

// Get room status
$room_status_query = "
    SELECT 
        SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) as available,
        SUM(CASE WHEN status = 'booked' THEN 1 ELSE 0 END) as booked,
        SUM(CASE WHEN status = 'maintenance' THEN 1 ELSE 0 END) as maintenance
    FROM rooms
";
$room_status = mysqli_fetch_assoc(mysqli_query($conn, $room_status_query));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Grand Hotel</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <aside class="admin-sidebar">
            <h2><i class="fas fa-hotel"></i> Grand Hotel</h2>
            <ul class="admin-menu">
                <li><a href="dashboard.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="rooms.php"><i class="fas fa-bed"></i> Manage Rooms</a></li>
                <li><a href="bookings.php"><i class="fas fa-calendar-alt"></i> Manage Bookings</a></li>
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="admin-content">
            <div class="dashboard-header">
                <h1>Welcome, <?php echo htmlspecialchars($_SESSION['admin_name']); ?>!</h1>
                <p>Hotel Management Dashboard</p>
            </div>

            <!-- Stats Cards -->
            <div class="dashboard-cards">
                <div class="dashboard-card">
                    <i class="fas fa-bed"></i>
                    <div class="card-title">Total Rooms</div>
                    <div class="card-value"><?php echo $total_rooms; ?></div>
                </div>
                
                <div class="dashboard-card">
                    <i class="fas fa-calendar-check"></i>
                    <div class="card-title">Total Bookings</div>
                    <div class="card-value"><?php echo $total_bookings; ?></div>
                </div>
                
                <div class="dashboard-card">
                    <i class="fas fa-clock"></i>
                    <div class="card-title">Pending Bookings</div>
                    <div class="card-value"><?php echo $pending_bookings; ?></div>
                </div>
                
                <div class="dashboard-card">
                    <i class="fas fa-money-bill-wave"></i>
                    <div class="card-title">Total Revenue</div>
                    <div class="card-value">Ksh.<?php echo number_format($total_revenue, 2); ?></div>
                </div>
            </div>

            <!-- Room Status -->
            <div class="dashboard-section">
                <h2>Room Status</h2>
                <div class="status-grid">
                    <div class="status-item available">
                        <i class="fas fa-check-circle"></i>
                        <span><?php echo $room_status['available']; ?> Available</span>
                    </div>
                    <div class="status-item booked">
                        <i class="fas fa-times-circle"></i>
                        <span><?php echo $room_status['booked']; ?> Booked</span>
                    </div>
                    <div class="status-item maintenance">
                        <i class="fas fa-tools"></i>
                        <span><?php echo $room_status['maintenance']; ?> Maintenance</span>
                    </div>
                </div>
            </div>

            <!-- Recent Bookings -->
            <div class="dashboard-section">
                <h2>Recent Bookings</h2>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Booking ID</th>
                                <th>Guest Name</th>
                                <th>Room</th>
                                <th>Check-in</th>
                                <th>Check-out</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($booking = mysqli_fetch_assoc($recent_bookings_result)): ?>
                            <tr>
                                <td><?php echo $booking['booking_reference']; ?></td>
                                <td><?php echo htmlspecialchars($booking['guest_name']); ?></td>
                                <td><?php echo htmlspecialchars($booking['room_type'] . ' (' . $booking['room_number'] . ')'); ?></td>
                                <td><?php echo date('M j, Y', strtotime($booking['check_in'])); ?></td>
                                <td><?php echo date('M j, Y', strtotime($booking['check_out'])); ?></td>
                                <td>
                                    <span class="status-badge 
                                        <?php echo $booking['status'] == 'confirmed' ? 'confirmed' : 
                                               ($booking['status'] == 'pending' ? 'pending' : 'cancelled'); ?>">
                                        <?php echo ucfirst($booking['status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <div class="text-right" style="margin-top: 15px;">
                    <a href="bookings.php" class="btn btn-secondary">View All Bookings</a>
                </div>
            </div>
        </main>
    </div>

    <script src="../js/script.js"></script>
</body>
</html>

<?php
mysqli_free_result($recent_bookings_result);
closeDBConnection($conn);
?>