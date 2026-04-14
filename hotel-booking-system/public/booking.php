<?php
session_start();
require_once '../config/database.php';
require_once '../includes/header.php';

$conn = getDBConnection();
$room = null;
$error = '';
$success = '';

// Get room details if room_id is provided
if (isset($_GET['room_id'])) {
    $room_id = (int)$_GET['room_id'];
    $query = "SELECT * FROM rooms WHERE id = ? AND status = 'available'";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, 'i', $room_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $room = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
}

// Handle booking submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $room_id = (int)$_POST['room_id'];
    $guest_name = mysqli_real_escape_string($conn, $_POST['guest_name']);
    $guest_email = mysqli_real_escape_string($conn, $_POST['guest_email']);
    $guest_phone = mysqli_real_escape_string($conn, $_POST['guest_phone']);
    $check_in = mysqli_real_escape_string($conn, $_POST['check_in']);
    $check_out = mysqli_real_escape_string($conn, $_POST['check_out']);
    $adults = (int)$_POST['adults'];
    $children = isset($_POST['children']) ? (int)$_POST['children'] : 0;
    $special_requests = mysqli_real_escape_string($conn, $_POST['special_requests']);
    
    // Validate dates
    $check_in_date = new DateTime($check_in);
    $check_out_date = new DateTime($check_out);
    $today = new DateTime();
    
    if ($check_in_date < $today) {
        $error = "Check-in date cannot be in the past.";
    } elseif ($check_out_date <= $check_in_date) {
        $error = "Check-out date must be after check-in date.";
    } else {
        // Calculate total nights and amount
        $interval = $check_in_date->diff($check_out_date);
        $nights = $interval->days;
        
        // Get room price
        $query = "SELECT price, capacity FROM rooms WHERE id = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, 'i', $room_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $room_price, $room_capacity);
        mysqli_stmt_fetch($stmt);
        mysqli_stmt_close($stmt);
        
        // Validate capacity
        if (($adults + $children) > $room_capacity) {
            $error = "Number of guests exceeds room capacity.";
        } else {
            $total_amount = $room_price * $nights;
            
            // Generate booking reference
            $booking_reference = 'BOOK-' . time() . rand(100, 999);
            
            // Insert booking
            $query = "INSERT INTO bookings (
                room_id, guest_name, guest_email, guest_phone, 
                check_in, check_out, adults, children, 
                total_amount, special_requests, booking_reference
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, 'isssssiiiss', 
                $room_id, $guest_name, $guest_email, $guest_phone,
                $check_in, $check_out, $adults, $children,
                $total_amount, $special_requests, $booking_reference
            );
            
            if (mysqli_stmt_execute($stmt)) {
                $booking_id = mysqli_insert_id($conn);
                mysqli_stmt_close($stmt);
                
                // Redirect to confirmation page
                header("Location: confirmation.php?booking_id=$booking_id");
                exit();
            } else {
                $error = "Booking failed. Please try again.";
            }
        }
    }
}
?>

<div class="container">
    <div class="form-container">
        <h2>Book Your Room</h2>
        
        <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <form id="bookingForm" method="POST" action="">
            <?php if ($room): ?>
                <div class="room-summary" style="background: #f8f9fa; padding: 20px; border-radius: 5px; margin-bottom: 30px;">
                    <h3>Selected Room</h3>
                    <p><strong>Room Type:</strong> <?php echo htmlspecialchars($room['room_type']); ?></p>
                    <p><strong>Room Number:</strong> <?php echo htmlspecialchars($room['room_number']); ?></p>
                    <p><strong>Price per night:</strong> Ksh.<?php echo $room['price']; ?></p>
                    <p><strong>Capacity:</strong> <?php echo $room['capacity']; ?> persons</p>
                    <input type="hidden" name="room_id" value="<?php echo $room['id']; ?>">
                    <input type="hidden" id="capacity" value="<?php echo $room['capacity']; ?>">
                </div>
            <?php else: ?>
                <div class="form-group">
                    <label for="room_id">Select Room</label>
                    <select id="room_id" name="room_id" class="form-control" required>
                        <option value="">-- Select a Room --</option>
                        <?php
                        $query = "SELECT * FROM rooms WHERE status = 'available' ORDER BY room_type";
                        $result = mysqli_query($conn, $query);
                        while($r = mysqli_fetch_assoc($result)) {
                            echo "<option value='{$r['id']}' data-capacity='{$r['capacity']}' data-price='{$r['price']}'>
                                    {$r['room_type']} - Room {$r['room_number']} (Ksh. {$r['price']}/night)
                                  </option>";
                        }
                        ?>
                    </select>
                </div>
            <?php endif; ?>
            
            <h3>Guest Information</h3>
            <div class="form-row">
                <div class="form-group">
                    <label for="guest_name">Full Name *</label>
                    <input type="text" id="guest_name" name="guest_name" 
                           class="form-control" required 
                           value="<?php echo $_POST['guest_name'] ?? ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="guest_email">Email Address *</label>
                    <input type="email" id="guest_email" name="guest_email" 
                           class="form-control" required
                           value="<?php echo $_POST['guest_email'] ?? ''; ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="guest_phone">Phone Number *</label>
                    <input type="tel" id="guest_phone" name="guest_phone" 
                           class="form-control" required
                           value="<?php echo $_POST['guest_phone'] ?? ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="adults">Number of Adults *</label>
                    <select id="adults" name="adults" class="form-control" required>
                        <?php for($i = 1; $i <= 10; $i++): ?>
                            <option value="<?php echo $i; ?>" <?php echo ($_POST['adults'] ?? 1) == $i ? 'selected' : ''; ?>>
                                <?php echo $i; ?> Adult<?php echo $i > 1 ? 's' : ''; ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="children">Number of Children</label>
                    <select id="children" name="children" class="form-control">
                        <option value="0">0 Children</option>
                        <?php for($i = 1; $i <= 5; $i++): ?>
                            <option value="<?php echo $i; ?>" <?php echo ($_POST['children'] ?? 0) == $i ? 'selected' : ''; ?>>
                                <?php echo $i; ?> Child<?php echo $i > 1 ? 'ren' : ''; ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>
            
            <h3>Booking Dates</h3>
            <div class="form-row">
                <div class="form-group">
                    <label for="check_in">Check-in Date *</label>
                    <input type="date" id="check_in" name="check_in" 
                           class="form-control" required
                           value="<?php echo $_POST['check_in'] ?? $_GET['check_in'] ?? ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="check_out">Check-out Date *</label>
                    <input type="date" id="check_out" name="check_out" 
                           class="form-control" required
                           value="<?php echo $_POST['check_out'] ?? $_GET['check_out'] ?? ''; ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label for="special_requests">Special Requests (Optional)</label>
                <textarea id="special_requests" name="special_requests" 
                          class="form-control" rows="4"><?php echo $_POST['special_requests'] ?? ''; ?></textarea>
            </div>
            
            <button type="submit" class="btn btn-primary btn-lg">
                <i class="fas fa-paper-plane"></i> Complete Booking
            </button>
        </form>
    </div>
</div>

<?php
closeDBConnection($conn);
require_once '../includes/footer.php';
?>