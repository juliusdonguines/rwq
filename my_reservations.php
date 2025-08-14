<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch all reservations by the logged-in user, including status
$stmt = $conn->prepare("
    SELECT r.name AS resource_name, r.type, r.pax, r.images,
           res.reserve_start, res.reserve_end, res.time_in, res.time_out, res.status
    FROM reservations res
    JOIN resources r ON r.id = res.resource_id
    WHERE res.user_id = ?
    ORDER BY res.reserve_start DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Reservations</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
            padding: 40px;
        }

        h1 {
            text-align: center;
            margin-bottom: 30px;
        }

        .reservation-container {
            max-width: 1000px;
            margin: auto;
        }

        .reservation-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            display: flex;
            gap: 20px;
        }

        .reservation-image {
            flex: 0 0 180px;
        }

        .reservation-image img {
            width: 180px;
            height: 120px;
            object-fit: cover;
            border-radius: 8px;
        }

        .reservation-details {
            flex: 1;
        }

        .reservation-details h3 {
            margin: 0 0 10px;
        }

        .reservation-details p {
            margin: 4px 0;
            font-size: 15px;
            color: #333;
        }

        .status-tag {
            display: inline-block;
            padding: 5px 12px;
            font-size: 13px;
            border-radius: 5px;
            margin-top: 8px;
            font-weight: bold;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-accepted {
            background: #d4edda;
            color: #155724;
        }

        .status-rejected {
            background: #f8d7da;
            color: #721c24;
        }
    </style>
</head>
<body>

<h1>My Reservations</h1>
<div class="reservation-container">
<?php if ($result->num_rows > 0): ?>
    <?php while ($row = $result->fetch_assoc()): 
        $imageList = array_filter(explode(",", $row['images']));
        $image = !empty($imageList) ? 'uploads/' . htmlspecialchars(trim($imageList[0])) : 'placeholder.jpg';

        // Determine status class
        $status = htmlspecialchars($row['status']);
        $statusClass = 'status-tag ';
        if ($status === 'accepted') $statusClass .= 'status-accepted';
        elseif ($status === 'rejected') $statusClass .= 'status-rejected';
        else $statusClass .= 'status-pending';
    ?>
        <div class="reservation-card">
            <div class="reservation-image">
                <img src="<?php echo $image; ?>" alt="Resource Image">
            </div>
            <div class="reservation-details">
                <h3><?php echo htmlspecialchars($row['resource_name']); ?> (<?php echo htmlspecialchars($row['type']); ?>)</h3>
                <p><strong>Max Pax:</strong> <?php echo $row['pax']; ?></p>
                <p><strong>Start:</strong> <?php echo date('F d, Y h:i A', strtotime($row['reserve_start'])); ?></p>
                <p><strong>End:</strong> <?php echo date('F d, Y h:i A', strtotime($row['reserve_end'])); ?></p>
                <p><strong>Status:</strong> <span class="<?php echo $statusClass; ?>"><?php echo ucfirst($status); ?></span></p>
            </div>
        </div>
    <?php endwhile; ?>
<?php else: ?>
    <p style="text-align:center;">You have no reservations yet.</p>
<?php endif; ?>
</div>

</body>
</html>
