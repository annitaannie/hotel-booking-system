<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';

checkAdminAuth();

$conn = getDBConnection();
$message = '';
$error = '';

// Handle room actions (add, edit, delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_id'])) {
        // Delete room
        $room_id = (int)$_POST['delete_id'];
        $query = "DELETE FROM rooms WHERE id = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, 'i', $room_id);
        
        if (mysqli_stmt_execute($stmt)) {
            $message = "Room deleted successfully.";
        } else {
            $error = "Failed to delete room.";
        }
        mysqli_stmt_close($stmt);
        
    } elseif (isset($_POST['room_id'])) {
        // Update room
        $room_id = (int)$_POST['room_id'];
        $room_number = mysqli_real_escape_string($conn, $_POST['room_number']);
        $room_type = mysqli_real_escape_string($conn, $_POST['room_type']);
        $description = mysqli_real_escape_string($conn, $_POST['description']);
        $price = (float)$_POST['price'];
        $capacity = (int)$_POST['capacity'];
        $features = mysqli_real_escape_string($conn, $_POST['features']);
        $status = mysqli_real_escape_string($conn, $_POST['status']);
        
        $query = "UPDATE rooms SET 
                  room_number = ?, room_type = ?, description = ?, 
                  price = ?, capacity = ?, features = ?, status = ?
                  WHERE id = ?";
        
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, 'sssdiissi', 
            $room_number, $room_type, $description,
            $price, $capacity, $features, $status, $room_id
        );
        
        if (mysqli_stmt_execute($stmt)) {
            $message = "Room updated successfully.";
        } else {
            $error = "Failed to update room.";
        }
        mysqli_stmt_close($stmt);
        
    } else {
        // Add new room
        $room_number = mysqli_real_escape_string($conn, $_POST['room_number']);
        $room_type = mysqli_real_escape_string($conn, $_POST['room_type']);
        $description = mysqli_real_escape_string($conn, $_POST['description']);
        $price = (float)$_POST['price'];
        $capacity = (int)$_POST['capacity'];
        $features = mysqli_real_escape_string($conn, $_POST['features']);
        $status = mysqli_real_escape_string($conn, $_POST['status']);
        
        $query = "INSERT INTO rooms (room_number, room_type, description, price, capacity, features, status) 
                  VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, 'sssdiis', 
            $room_number, $room_type, $description,
            $price, $capacity, $features, $status
        );
        
        if (mysqli_stmt_execute($stmt)) {
            $message = "Room added successfully.";
        } else {
            $error = "Failed to add room. Room number might already exist.";
        }
        mysqli_stmt_close($stmt);
    }
}

// Get all rooms
$query = "SELECT * FROM rooms ORDER BY room_number";
$rooms_result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Rooms - Grand Hotel</title>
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
                <li><a href="rooms.php" class="active"><i class="fas fa-bed"></i> Manage Rooms</a></li>
                <li><a href="bookings.php"><i class="fas fa-calendar-alt"></i> Manage Bookings</a></li>
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="admin-content">
            <div class="dashboard-header">
                <h1>Manage Rooms</h1>
                <button onclick="showAddRoomForm()" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add New Room
                </button>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <!-- Add/Edit Room Form (Initially Hidden) -->
            <div id="roomFormContainer" style="display: none; margin-bottom: 30px;">
                <div class="form-container">
                    <h3 id="formTitle">Add New Room</h3>
                    <form id="roomForm" method="POST" action="">
                        <input type="hidden" id="room_id" name="room_id" value="">
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="room_number">Room Number *</label>
                                <input type="text" id="room_number" name="room_number" 
                                       class="form-control" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="room_type">Room Type *</label>
                                <select id="room_type" name="room_type" class="form-control" required>
                                    <option value="">-- Select Type --</option>
                                    <option value="Standard">Standard</option>
                                    <option value="Deluxe">Deluxe</option>
                                    <option value="Suite">Suite</option>
                                    <option value="Family">Family</option>
                                    <option value="Executive">Executive</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea id="description" name="description" 
                                      class="form-control" rows="3"></textarea>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="price">Price per Night ($) *</label>
                                <input type="number" id="price" name="price" 
                                       class="form-control" step="0.01" min="0" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="capacity">Capacity (Persons) *</label>
                                <input type="number" id="capacity" name="capacity" 
                                       class="form-control" min="1" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="features">Features (comma-separated)</label>
                            <input type="text" id="features" name="features" 
                                   class="form-control" 
                                   placeholder="WiFi, TV, AC, Mini-bar, etc.">
                        </div>
                        
                        <div class="form-group">
                            <label for="status">Status *</label>
                            <select id="status" name="status" class="form-control" required>
                                <option value="available">Available</option>
                                <option value="booked">Booked</option>
                                <option value="maintenance">Maintenance</option>
                            </select>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-save"></i> Save Room
                            </button>
                            <button type="button" onclick="hideRoomForm()" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Cancel
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Rooms Table -->
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Room #</th>
                            <th>Type</th>
                            <th>Description</th>
                            <th>Price</th>
                            <th>Capacity</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($room = mysqli_fetch_assoc($rooms_result)): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($room['room_number']); ?></td>
                            <td><?php echo htmlspecialchars($room['room_type']); ?></td>
                            <td><?php echo htmlspecialchars(substr($room['description'], 0, 50)) . '...'; ?></td>
                            <td>Ksh.<?php echo $room['price']; ?></td>
                            <td><?php echo $room['capacity']; ?> persons</td>
                            <td>
                                <span class="status-badge 
                                    <?php echo $room['status'] == 'available' ? 'available' : 
                                           ($room['status'] == 'booked' ? 'booked' : 'maintenance'); ?>">
                                    <?php echo ucfirst($room['status']); ?>
                                </span>
                            </td>
                            <td class="actions">
                                <button onclick="editRoom(
                                    <?php echo $room['id']; ?>, 
                                    '<?php echo addslashes($room['room_number']); ?>',
                                    '<?php echo addslashes($room['room_type']); ?>',
                                    '<?php echo addslashes($room['description']); ?>',
                                    <?php echo $room['price']; ?>,
                                    <?php echo $room['capacity']; ?>,
                                    '<?php echo addslashes($room['features']); ?>',
                                    '<?php echo $room['status']; ?>'
                                )" class="btn btn-secondary btn-sm">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                
                                <form method="POST" action="" style="display: inline;">
                                    <input type="hidden" name="delete_id" value="<?php echo $room['id']; ?>">
                                    <button type="submit" class="btn btn-danger btn-sm" 
                                            onclick="return confirm('Are you sure you want to delete this room?')">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <script>
        function showAddRoomForm() {
            document.getElementById('formTitle').textContent = 'Add New Room';
            document.getElementById('roomForm').reset();
            document.getElementById('room_id').value = '';
            document.getElementById('roomFormContainer').style.display = 'block';
        }
        
        function hideRoomForm() {
            document.getElementById('roomFormContainer').style.display = 'none';
        }
        
        function editRoom(id, number, type, description, price, capacity, features, status) {
            document.getElementById('formTitle').textContent = 'Edit Room';
            document.getElementById('room_id').value = id;
            document.getElementById('room_number').value = number;
            document.getElementById('room_type').value = type;
            document.getElementById('description').value = description;
            document.getElementById('price').value = price;
            document.getElementById('capacity').value = capacity;
            document.getElementById('features').value = features;
            document.getElementById('status').value = status;
            
            document.getElementById('roomFormContainer').style.display = 'block';
            document.getElementById('roomFormContainer').scrollIntoView({ behavior: 'smooth' });
        }
    </script>

    <script src="../js/script.js"></script>
</body>
</html>

<?php
mysqli_free_result($rooms_result);
closeDBConnection($conn);
?>