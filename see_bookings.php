<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Handle check-in submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkin_booking_id'])) {
    $booking_id = intval($_POST['checkin_booking_id']);
    
    $stmt = $conn->prepare("
        UPDATE bookings
        SET status = 'Checked In'
        WHERE id = ? AND user_id = ?
    ");
    $stmt->bind_param("ii", $booking_id, $user_id);
    $stmt->execute();
    $stmt->close();
    
    // Refresh page to show updated status
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Handle submission for marking as done
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['done_booking_id'])) {
    $booking_id = intval($_POST['done_booking_id']);
    $review = trim($_POST['review'] ?? '');
    $rating = intval($_POST['rating'] ?? 0);

    $stmt = $conn->prepare("
        INSERT INTO reviews (booking_id, user_id, review, rating, created_at)
        VALUES (?, ?, ?, ?, NOW())
    ");
    $stmt->bind_param("iisi", $booking_id, $user_id, $review, $rating);
    $stmt->execute();
    $stmt->close();

    $stmt = $conn->prepare("
        UPDATE bookings
        SET status = 'Done'
        WHERE id = ? AND user_id = ?
    ");
    $stmt->bind_param("ii", $booking_id, $user_id);
    $stmt->execute();
    $stmt->close();
    
    // Refresh page to show updated status
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// ✅ Corrected SQL: only existing columns used
$stmt = $conn->prepare("
    SELECT b.id, r.name AS resource_name, r.images, r.price,
           b.start_date, b.end_date, b.check_in, b.check_out,
           b.created_at, b.status
    FROM bookings b
    JOIN resources r ON b.resource_id = r.id
    WHERE b.user_id = ?
    ORDER BY b.created_at DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Bookings</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f4f4;
            padding: 40px;
        }
        .container {
            max-width: 1200px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 0 12px rgba(0, 0, 0, 0.1);
        }
        h2 {
            text-align: center;
            margin-bottom: 25px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 12px;
            border: 1px solid #ddd;
            text-align: center;
        }
        th {
            background-color: #2e7d32;
            color: white;
        }
        img {
            width: 100px;
            height: 70px;
            object-fit: cover;
            border-radius: 5px;
        }
        .done-btn {
            padding: 6px 12px;
            background-color: #0288d1;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            margin: 2px;
        }
        .done-btn:hover {
            background-color: #0277bd;
        }
        .checkin-btn {
            padding: 6px 12px;
            background-color: #4caf50;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            margin: 2px;
        }
        .checkin-btn:hover {
            background-color: #45a049;
        }
        .review-section {
            display: none;
            margin-top: 8px;
        }
        textarea {
            width: 100%;
            height: 50px;
            border: 1px solid #ccc;
            border-radius: 4px;
            resize: vertical;
        }
        select {
            margin-top: 5px;
            padding: 4px;
        }
        .back-btn {
            display: inline-block;
            margin-bottom: 20px;
            background: #555;
            color: white;
            padding: 8px 16px;
            text-decoration: none;
            border-radius: 5px;
        }
        .back-btn:hover {
            background: #333;
        }
        .status-cancelled {
            color: #d32f2f;
            font-weight: bold;
        }
        .status-rescheduled {
            color: #ff9800;
            font-weight: bold;
        }
        .status-done {
            color: #2e7d32;
            font-weight: bold;
        }
        .status-accepted {
            color: #1976d2;
            font-weight: bold;
        }
        .status-checkedin {
            color: #4caf50;
            font-weight: bold;
        }
        .status-pending {
            color: #888;
        }
        .reschedule-message {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 4px;
            padding: 8px;
            margin-top: 5px;
            font-size: 12px;
            color: #856404;
        }
        .cancelled-message {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            border-radius: 4px;
            padding: 8px;
            margin-top: 5px;
            font-size: 12px;
            color: #721c24;
        }
        .date-changes {
            font-size: 11px;
            color: #666;
            margin-top: 3px;
        }
        .action-buttons {
            display: flex;
            flex-direction: column;
            gap: 5px;
            align-items: center;
        }
    </style>
    <script>
        function toggleReviewForm(id) {
            const section = document.getElementById("review-section-" + id);
            section.style.display = section.style.display === "block" ? "none" : "block";
        }
    </script>
</head>
<body>

<div class="container">
    <a href="user_dashboard.php" class="back-btn">← Back to Dashboard</a>
    <h2>My Bookings</h2>

    <table>
        <tr>
            <th>Image</th>
            <th>Resource</th>
            <th>Start</th>
            <th>End</th>
            <th>Check-In</th>
            <th>Check-Out</th>
            <th>Price</th>
            <th>Booked On</th>
            <th>Status</th>
            <th>Action</th>
        </tr>

        <?php if ($result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
                <?php
                    $images = explode(',', $row['images']);
                    $img = !empty($images[0]) ? 'uploads/' . htmlspecialchars($images[0]) : 'placeholder.jpg';
                    $status = $row['status'] ?? 'Pending';
                    $isRescheduled = !empty($row['original_start_date']) && !empty($row['original_end_date']);
                    
                    // Check if booking dates have arrived
                    $current_date = date('Y-m-d');
                    $start_date = $row['start_date'];
                    $end_date = $row['end_date'];
                    $canCheckin = ($current_date >= $start_date && $current_date <= $end_date && $status === 'accepted');
                ?>
                <tr>
                    <td><img src="<?php echo $img; ?>" alt="Image"></td>
                    <td><?php echo htmlspecialchars($row['resource_name']); ?></td>
                    <td>
                        <?php echo htmlspecialchars($row['start_date']); ?>
                        <?php if ($isRescheduled): ?>
                            <div class="date-changes">
                                <small>Originally: <?php echo htmlspecialchars($row['original_start_date']); ?></small>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php echo htmlspecialchars($row['end_date']); ?>
                        <?php if ($isRescheduled): ?>
                            <div class="date-changes">
                                <small>Originally: <?php echo htmlspecialchars($row['original_end_date']); ?></small>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($row['check_in']); ?></td>
                    <td><?php echo htmlspecialchars($row['check_out']); ?></td>
                    <td>₱<?php echo number_format($row['price'], 2); ?></td>
                    <td><?php echo htmlspecialchars($row['created_at']); ?></td>
                    <td>
                        <?php 
                        switch(strtolower($status)) {
                            case 'cancelled':
                                echo '<span class="status-cancelled">✖ Cancelled</span>';
                                break;
                            case 'rescheduled':
                                echo '<span class="status-rescheduled">📅 Rescheduled</span>';
                                break;
                            case 'done':
                                echo '<span class="status-done">✔ Completed</span>';
                                break;
                            case 'checked in':
                                echo '<span class="status-checkedin">🏠 Checked In</span>';
                                break;
                            case 'accepted':
                                echo '<span class="status-accepted">✓ Accepted</span>';
                                break;
                            default:
                                echo '<span class="status-pending">⏳ ' . ucfirst($status) . '</span>';
                        }
                        ?>
                    </td>
                    <td>
                        <div class="action-buttons">
                            <?php if ($status === 'cancelled'): ?>
                                <div class="cancelled-message">
                                    <strong>Booking Cancelled</strong><br>
                                    Your booking has been cancelled. Please contact support if you have questions.
                                </div>
                            <?php elseif ($status === 'rescheduled'): ?>
                                <div class="reschedule-message">
                                    <strong>Booking Rescheduled</strong><br>
                                    Your booking has been moved to the new dates shown above.
                                    <?php if (!empty($row['reschedule_message'])): ?>
                                        <br><em><?php echo htmlspecialchars($row['reschedule_message']); ?></em>
                                    <?php endif; ?>
                                </div>
                            <?php elseif ($canCheckin): ?>
                                <!-- Check-in button appears when booking dates arrive -->
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="checkin_booking_id" value="<?php echo $row['id']; ?>">
                                    <button type="submit" class="checkin-btn">🏠 Check In</button>
                                </form>
                            <?php elseif ($status === 'accepted'): ?>
                                <span class="status-pending">⏳ Wait for Booking Date</span>
                            <?php elseif ($status === 'Checked In'): ?>
                                <!-- Mark as Done button appears after check-in -->
                                <form id="done-form-<?php echo $row['id']; ?>" method="POST">
                                    <input type="hidden" name="done_booking_id" value="<?php echo $row['id']; ?>">
                                    <button type="button" class="done-btn" onclick="toggleReviewForm(<?php echo $row['id']; ?>)">Mark as Done</button>
                                    <div id="review-section-<?php echo $row['id']; ?>" class="review-section">
                                        <textarea name="review" placeholder="Optional review..."></textarea><br>
                                        <label>Star Rating:</label>
                                        <select name="rating">
                                            <option value="0">No Rating</option>
                                            <option value="1">★☆☆☆☆</option>
                                            <option value="2">★★☆☆☆</option>
                                            <option value="3">★★★☆☆</option>
                                            <option value="4">★★★★☆</option>
                                            <option value="5">★★★★★</option>
                                        </select><br><br>
                                        <button type="submit" class="done-btn">Submit</button>
                                    </div>
                                </form>
                            <?php elseif ($status === 'Done'): ?>
                                <span class="status-done">✔ Completed</span>
                            <?php else: ?>
                                <span class="status-pending">⏳ Wait for Approval</span>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr><td colspan="10">No bookings found.</td></tr>
        <?php endif; ?>
    </table>
</div>

</body>
</html>