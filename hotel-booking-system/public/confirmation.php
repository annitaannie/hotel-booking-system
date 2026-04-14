<?php
session_start();
require_once '../config/database.php';
require_once '../includes/header.php';

if (!isset($_GET['booking_id'])) {
    header("Location: booking.php");
    exit();
}

$booking_id = (int)$_GET['booking_id'];
$conn = getDBConnection();

// Get booking details with room information
$query = "
    SELECT b.*, r.room_number, r.room_type, r.price
    FROM bookings b
    JOIN rooms r ON b.room_id = r.id
    WHERE b.id = ?
";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, 'i', $booking_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$booking = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$booking) {
    echo "<div class='container'><div class='alert alert-danger'>Booking not found.</div></div>";
    require_once '../includes/footer.php';
    exit();
}
?>

<div class="container">
    <div class="form-container">
        <div class="text-center">
            <i class="fas fa-check-circle" style="font-size: 4rem; color: #28a745; margin-bottom: 20px;"></i>
            <h2>Booking Confirmed!</h2>
            <p class="lead">Thank you for your booking. Here are your reservation details.</p>
        </div>
        
        <div class="booking-details" style="background: #f8f9fa; padding: 30px; border-radius: 10px; margin: 30px 0;">
            <div class="detail-row" style="display: flex; justify-content: space-between; margin-bottom: 15px; border-bottom: 1px solid #dee2e6; padding-bottom: 10px;">
                <strong>Booking Reference:</strong>
                <span style="font-weight: bold; color: #1a2a6c;"><?php echo htmlspecialchars($booking['booking_reference']); ?></span>
            </div>
            
            <div class="detail-row" style="display: flex; justify-content: space-between; margin-bottom: 15px; border-bottom: 1px solid #dee2e6; padding-bottom: 10px;">
                <strong>Guest Name:</strong>
                <span><?php echo htmlspecialchars($booking['guest_name']); ?></span>
            </div>
            
            <div class="detail-row" style="display: flex; justify-content: space-between; margin-bottom: 15px; border-bottom: 1px solid #dee2e6; padding-bottom: 10px;">
                <strong>Room Type:</strong>
                <span><?php echo htmlspecialchars($booking['room_type']); ?> (Room <?php echo htmlspecialchars($booking['room_number']); ?>)</span>
            </div>
            
            <div class="detail-row" style="display: flex; justify-content: space-between; margin-bottom: 15px; border-bottom: 1px solid #dee2e6; padding-bottom: 10px;">
                <strong>Check-in Date:</strong>
                <span><?php echo date('F j, Y', strtotime($booking['check_in'])); ?></span>
            </div>
            
            <div class="detail-row" style="display: flex; justify-content: space-between; margin-bottom: 15px; border-bottom: 1px solid #dee2e6; padding-bottom: 10px;">
                <strong>Check-out Date:</strong>
                <span><?php echo date('F j, Y', strtotime($booking['check_out'])); ?></span>
            </div>
            
            <?php
            $check_in = new DateTime($booking['check_in']);
            $check_out = new DateTime($booking['check_out']);
            $nights = $check_in->diff($check_out)->days;
            ?>
            
            <div class="detail-row" style="display: flex; justify-content: space-between; margin-bottom: 15px; border-bottom: 1px solid #dee2e6; padding-bottom: 10px;">
                <strong>Number of Nights:</strong>
                <span><?php echo $nights; ?></span>
            </div>
            
            <div class="detail-row" style="display: flex; justify-content: space-between; margin-bottom: 15px; border-bottom: 1px solid #dee2e6; padding-bottom: 10px;">
                <strong>Guests:</strong>
                <span><?php echo $booking['adults']; ?> Adult(s), <?php echo $booking['children']; ?> Child(ren)</span>
            </div>
            
            <div class="detail-row" style="display: flex; justify-content: space-between; margin-bottom: 15px; border-bottom: 1px solid #dee2e6; padding-bottom: 10px;">
                <strong>Room Rate:</strong>
                <span>$<?php echo $booking['price']; ?> per night</span>
            </div>
            
            <div class="detail-row" style="display: flex; justify-content: space-between; margin-bottom: 15px; padding-bottom: 10px;">
                <strong style="font-size: 1.2rem;">Total Amount:</strong>
                <span style="font-size: 1.2rem; font-weight: bold; color: #28a745;">$<?php echo $booking['total_amount']; ?></span>
            </div>
        </div>
        
        <div class="booking-status">
            <p><strong>Booking Status:</strong> 
                <span class="status-badge" style="padding: 5px 15px; border-radius: 20px; 
                      background: <?php echo $booking['status'] == 'confirmed' ? '#d4edda' : '#fff3cd'; ?>;
                      color: <?php echo $booking['status'] == 'confirmed' ? '#155724' : '#856404'; ?>;">
                    <?php echo ucfirst($booking['status']); ?>
                </span>
            </p>
            <p class="text-muted">We have sent a confirmation email to <?php echo htmlspecialchars($booking['guest_email']); ?>.</p>
        </div>
        
        <div class="actions text-center" style="margin-top: 30px;">
            <a href="../index.php" class="btn btn-secondary">
                <i class="fas fa-home"></i> Back to Home
            </a>
            <a href="booking.php" class="btn btn-primary">
                <i class="fas fa-book"></i> Make Another Booking
            </a>
        </div>
    </div>
</div>

<?php
closeDBConnection($conn);
require_once '../includes/footer.php';
?>