<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';

checkAdminAuth();

$conn = getDBConnection();
$message = '';

// Handle booking status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $booking_id = (int)$_POST['booking_id'];
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    
    $query = "UPDATE bookings SET status = ? WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, 'si', $status, $booking_id);
    
    if (mysqli_stmt_execute($stmt)) {
        $message = "Booking status updated successfully.";
        
        // Update room status if booking is confirmed or cancelled
        if ($status == 'confirmed') {
            // Get room_id from booking
            $room_query = "SELECT room_id FROM bookings WHERE id = ?";
            $room_stmt = mysqli_prepare($conn, $room_query);
            mysqli_stmt_bind_param($room_stmt, 'i', $booking_id);
            mysqli_stmt_execute($room_stmt);
            mysqli_stmt_bind_result($room_stmt, $room_id);
            mysqli_stmt_fetch($room_stmt);
            mysqli_stmt_close($room_stmt);
            
            // Update room status to booked
            $update_room = "UPDATE rooms SET status = 'booked' WHERE id = ?";
            $update_stmt = mysqli_prepare($conn, $update_room);
            mysqli_stmt_bind_param($update_stmt, 'i', $room_id);
            mysqli_stmt_execute($update_stmt);
            mysqli_stmt_close($update_stmt);
            
        } elseif ($status == 'cancelled') {
            // Get room_id from booking
            $room_query = "SELECT room_id FROM bookings WHERE id = ?";
            $room_stmt = mysqli_prepare($conn, $room_query);
            mysqli_stmt_bind_param($room_stmt, 'i', $booking_id);
            mysqli_stmt_execute($room_stmt);
            mysqli_stmt_bind_result($room_stmt, $room_id);
            mysqli_stmt_fetch($room_stmt);
            mysqli_stmt_close($room_stmt);
            
            // Update room status back to available
            $update_room = "UPDATE rooms SET status = 'available' WHERE id = ?";
            $update_stmt = mysqli_prepare($conn, $update_room);
            mysqli_stmt_bind_param($update_stmt, 'i', $room_id);
            mysqli_stmt_execute($update_stmt);
            mysqli_stmt_close($update_stmt);
        }
    } else {
        $message = "Failed to update booking status.";
    }
    
    mysqli_stmt_close($stmt);
}

// Get filter parameters
$filter_status = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : '';
$filter_date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$filter_date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// Build query with filters
$query = "
    SELECT b.*, r.room_number, r.room_type 
    FROM bookings b 
    JOIN rooms r ON b.room_id = r.id 
    WHERE 1=1
";

if ($filter_status) {
    $query .= " AND b.status = '$filter_status'";
}

if ($filter_date_from) {
    $query .= " AND b.check_in >= '$filter_date_from'";
}

if ($filter_date_to) {
    $query .= " AND b.check_out <= '$filter_date_to'";
}

$query .= " ORDER BY b.created_at DESC";
$bookings_result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Bookings - Grand Hotel</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <aside class="admin-sidebar">
            <h2><i class="fas fa-hotel"></i> Grand Hotel</h2>
            <ul class="admin-menu">
                <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="rooms.php"><i class="fas fa-bed"></i> Manage Rooms</a></li>
                <li><a href="bookings.php" class="active"><i class="fas fa-calendar-alt"></i> Manage Bookings</a></li>
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="admin-content">
            <div class="dashboard-header">
                <h1>Manage Bookings</h1>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <!-- Filters -->
            <div class="filter-container" style="background: white; padding: 20px; border-radius: 10px; margin-bottom: 30px;">
                <h3>Filter Bookings</h3>
                <form method="GET" action="" class="form-row">
                    <div class="form-group">
                        <label for="status">Status</label>
                        <select id="status" name="status" class="form-control">
                            <option value="">All Status</option>
                            <option value="pending" <?php echo $filter_status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="confirmed" <?php echo $filter_status == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                            <option value="cancelled" <?php echo $filter_status == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            <option value="completed" <?php echo $filter_status == 'completed' ? 'selected' : ''; ?>>Completed</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="date_from">Check-in From</label>
                        <input type="date" id="date_from" name="date_from" 
                               class="form-control" value="<?php echo $filter_date_from; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="date_to">Check-in To</label>
                        <input type="date" id="date_to" name="date_to" 
                               class="form-control" value="<?php echo $filter_date_to; ?>">
                    </div>
                    
                    <div class="form-group" style="align-self: flex-end;">
                        <button type="submit" class="btn btn-secondary">
                            <i class="fas fa-filter"></i> Apply Filters
                        </button>
                        <a href="bookings.php" class="btn btn-secondary">
                            <i class="fas fa-redo"></i> Clear
                        </a>
                    </div>
                </form>
            </div>

            <!-- Bookings Table -->
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Ref #</th>
                            <th>Guest Name</th>
                            <th>Room</th>
                            <th>Check-in</th>
                            <th>Check-out</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($booking = mysqli_fetch_assoc($bookings_result)): ?>
                        <tr>
                            <td><?php echo $booking['booking_reference']; ?></td>
                            <td>
                                <?php echo htmlspecialchars($booking['guest_name']); ?><br>
                                <small><?php echo $booking['guest_email']; ?></small>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($booking['room_type']); ?><br>
                                <small>Room <?php echo $booking['room_number']; ?></small>
                            </td>
                            <td><?php echo date('M j, Y', strtotime($booking['check_in'])); ?></td>
                            <td><?php echo date('M j, Y', strtotime($booking['check_out'])); ?></td>
                            <td>Ksh.<?php echo $booking['total_amount']; ?></td>
                            <td>
                                <span class="status-badge 
                                    <?php echo $booking['status'] == 'confirmed' ? 'confirmed' : 
                                           ($booking['status'] == 'pending' ? 'pending' : 
                                           ($booking['status'] == 'cancelled' ? 'cancelled' : 'completed')); ?>">
                                    <?php echo ucfirst($booking['status']); ?>
                                </span>
                            </td>
                            <td class="actions">
                                <button onclick="showBookingDetails(<?php echo $booking['id']; ?>)" 
                                        class="btn btn-secondary btn-sm">
                                    <i class="fas fa-eye"></i> View
                                </button>
                                
                                <form method="POST" action="" style="display: inline;">
                                    <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                    <select name="status" onchange="this.form.submit()" 
                                            class="form-control form-control-sm" 
                                            style="display: inline-block; width: auto;">
                                        <option value="pending" <?php echo $booking['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="confirmed" <?php echo $booking['status'] == 'confirmed' ? 'selected' : ''; ?>>Confirm</option>
                                        <option value="cancelled" <?php echo $booking['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancel</option>
                                        <option value="completed" <?php echo $booking['status'] == 'completed' ? 'selected' : ''; ?>>Complete</option>
                                    </select>
                                    <input type="hidden" name="update_status" value="1">
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <!-- Booking Details Modal -->
    <div id="bookingModal" class="modal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5);">
        <div class="modal-content" style="background: white; margin: 5% auto; padding: 30px; width: 80%; max-width: 800px; border-radius: 10px;">
            <span onclick="closeModal()" style="float: right; font-size: 28px; cursor: pointer; color: #666;">&times;</span>
            <div id="modalBody">
                <!-- Content will be loaded via AJAX -->
            </div>
        </div>
    </div>

    <script>
        function showBookingDetails(bookingId) {
            fetch(`booking_details.php?id=${bookingId}`)
                .then(response => response.text())
                .then(data => {
                    document.getElementById('modalBody').innerHTML = data;
                    document.getElementById('bookingModal').style.display = 'block';
                });
        }
        
        function closeModal() {
            document.getElementById('bookingModal').style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            var modal = document.getElementById('bookingModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
    </script>

    <script src="../js/script.js"></script>
</body>
</html>

<?php
mysqli_free_result($bookings_result);
closeDBConnection($conn);
?>