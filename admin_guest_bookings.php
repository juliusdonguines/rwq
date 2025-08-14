<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['username'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Handle reschedule action
if (isset($_GET['reschedule']) && isset($_GET['type']) && isset($_GET['id']) && isset($_GET['start_date']) && isset($_GET['end_date'])) {
    $type = $_GET['type'];
    $id = intval($_GET['id']);
    $new_start = $_GET['start_date'];
    $new_end = $_GET['end_date'];
    
    // Validate dates
    if (strtotime($new_start) > strtotime($new_end)) {
        echo "<script>alert('Start date must be before end date'); window.history.back();</script>";
        exit();
    }
    
    // Update the appropriate table
    if ($type === 'reservation') {
        $stmt = $conn->prepare("UPDATE reservations SET reserve_start = ?, reserve_end = ? WHERE id = ?");
        $stmt->bind_param("ssi", $new_start, $new_end, $id);
    } else if ($type === 'booking') {
        $stmt = $conn->prepare("UPDATE bookings SET start_date = ?, end_date = ? WHERE id = ?");
        $stmt->bind_param("ssi", $new_start, $new_end, $id);
    }
    
    if ($stmt->execute()) {
        echo "<script>alert('Booking rescheduled successfully!'); window.location.href='" . $_SERVER['PHP_SELF'] . "';</script>";
    } else {
        echo "<script>alert('Error rescheduling booking'); window.history.back();</script>";
    }
    exit();
}

// FETCH RESERVATIONS
$reservations = $conn->query("
    SELECT 
        'reservation' AS type_entry,
        res.id AS id,
        res.resource_id,
        res.status,
        u.full_name,
        r.name AS resource_name, r.type, r.pax, r.images,
        res.reserve_start AS start_date, res.reserve_end AS end_date,
        res.time_in, res.time_out
    FROM reservations res
    JOIN resources r ON r.id = res.resource_id
    JOIN users u ON u.id = res.user_id
");

// FETCH BOOKINGS
$bookings = $conn->query("
    SELECT 
        'booking' AS type_entry,
        b.id AS id,
        b.resource_id,
        b.status,
        u.full_name,
        r.name AS resource_name, r.type, r.pax, r.images,
        b.start_date, b.end_date,
        b.check_in AS time_in, b.check_out AS time_out
    FROM bookings b
    JOIN resources r ON r.id = b.resource_id
    JOIN users u ON u.id = b.user_id
");

// MERGE & SORT
$entries = [];
while ($row = $reservations->fetch_assoc()) $entries[] = $row;
while ($row = $bookings->fetch_assoc()) $entries[] = $row;

usort($entries, function($a, $b) {
    return strtotime($b['start_date']) - strtotime($a['start_date']);
});
?>

<!DOCTYPE html>
<html>
<head>
    <title>All Reservations & Bookings (Admin)</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
            padding: 40px;
        }
        h1 { text-align: center; margin-bottom: 30px; }
        .container { max-width: 1100px; margin: auto; }
        .card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            display: flex;
            gap: 20px;
        }
        .image { flex: 0 0 180px; }
        .image img {
            width: 180px;
            height: 120px;
            object-fit: cover;
            border-radius: 8px;
        }
        .details { flex: 1; }
        .details h3 { margin: 0 0 8px; }
        .details p { margin: 4px 0; font-size: 15px; color: #333; }
        .guest-name { font-weight: bold; font-size: 14px; color: #2e7d32; margin-bottom: 5px; }

        .status-tag {
            display: inline-block;
            margin-top: 6px;
            padding: 5px 10px;
            font-size: 13px;
            border-radius: 5px;
        }
        .status-pending { background: orange; color: white; }
        .status-accepted { background: green; color: white; }
        .status-rejected { background: red; color: white; }

        .action-btn {
            display: inline-block;
            margin-top: 10px;
            margin-right: 10px;
            padding: 7px 14px;
            border-radius: 5px;
            text-decoration: none;
            color: white;
            font-size: 14px;
        }
        .accept-btn { background: #2e7d32; }
        .reject-btn { background: #c62828; }
        .block-btn { background: #ff6f00; }
        .block-btn:hover { background: #e65100; }
        
        .date-block-section {
            margin-top: 10px;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 5px;
            border-left: 4px solid #ff6f00;
        }
        
        .date-block-section h4 {
            margin: 0 0 10px 0;
            font-size: 14px;
            color: #333;
        }
        
        .date-range {
            display: flex;
            gap: 10px;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .date-range input {
            padding: 5px;
            border: 1px solid #ddd;
            border-radius: 3px;
            font-size: 12px;
        }
        
        .date-range button {
            padding: 5px 10px;
            background: #ff6f00;
            color: white;
            border: none;
            border-radius: 3px;
            cursor: pointer;
            font-size: 12px;
        }
        
        .date-range button:hover {
            background: #e65100;
        }
    </style>
</head>
<body>

<h1>All Reservations & Bookings</h1>
<div class="container">

<?php if (!empty($entries)): ?>
    <?php foreach ($entries as $row): 
        $imageList = array_filter(explode(",", $row['images']));
        $image = !empty($imageList) ? 'uploads/' . htmlspecialchars(trim($imageList[0])) : 'placeholder.jpg';
        $status = strtolower($row['status']); // Ensure lowercase for matching
    ?>
        <div class="card">
            <div class="image">
                <img src="<?php echo $image; ?>" alt="Resource">
            </div>
            <div class="details">
                <div class="guest-name">Guest: <?php echo htmlspecialchars($row['full_name']); ?></div>
                <h3><?php echo htmlspecialchars($row['resource_name']); ?> (<?php echo htmlspecialchars($row['type']); ?>)</h3>
                <p><strong>Max Pax:</strong> <?php echo $row['pax']; ?></p>
                <p><strong>Start:</strong> <?php echo date('m/d/Y', strtotime($row['start_date'])); ?></p>
                <p><strong>End:</strong> <?php echo date('m/d/Y', strtotime($row['end_date'])); ?></p>
                <p><strong>Time In:</strong> <?php echo htmlspecialchars($row['time_in']); ?></p>
                <?php if (!empty($row['time_out'])): ?>
                    <p><strong>Time Out:</strong> <?php echo htmlspecialchars($row['time_out']); ?></p>
                <?php endif; ?>
                <p><strong>Status:</strong> 
                    <span class="status-tag status-<?php echo $status; ?>">
                        <?php echo ucfirst($status); ?>
                    </span>
                </p>

                <?php if ($status === 'pending'): ?>
                    <a href="update_reservation_status.php?id=<?php echo $row['id']; ?>&type=<?php echo $row['type_entry']; ?>&action=accepted" class="action-btn accept-btn">Accept</a>
                    <a href="update_reservation_status.php?id=<?php echo $row['id']; ?>&type=<?php echo $row['type_entry']; ?>&action=rejected" class="action-btn reject-btn">Reject</a>
                <?php endif; ?>
                
                <!-- Reschedule Section -->
                <div class="date-block-section">
                    <h4>📅 Reschedule This Booking</h4>
                    <div class="date-range">
                        <input type="date" id="reschedule-start-<?php echo $row['id']; ?>" min="<?php echo date('Y-m-d'); ?>" placeholder="New Start Date">
                        <input type="date" id="reschedule-end-<?php echo $row['id']; ?>" min="<?php echo date('Y-m-d'); ?>" placeholder="New End Date">
                        <button onclick="rescheduleBooking('<?php echo $row['type_entry']; ?>', <?php echo $row['id']; ?>, <?php echo $row['resource_id']; ?>)">Reschedule</button>
                    </div>
                    <p style="font-size: 12px; color: #666; margin: 5px 0 0 0;">
                        Current: <?php echo date('m/d/Y', strtotime($row['start_date'])); ?> to <?php echo date('m/d/Y', strtotime($row['end_date'])); ?>
                    </p>
                    
                    <?php 
                    // Calculate days needed for this booking
                    $days_needed = (strtotime($row['end_date']) - strtotime($row['start_date'])) / (60 * 60 * 24) + 1;
                    ?>
                    <div style="margin-top: 10px;">
              
                        <div id="available-dates-<?php echo $row['id']; ?>" style="margin-top: 10px; display: none;">
                            <p style="font-size: 12px; font-weight: bold;">Suggested Available Dates:</p>
                            <div id="dates-list-<?php echo $row['id']; ?>" style="max-height: 150px; overflow-y: auto;"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
<?php else: ?>
    <p style="text-align:center;">No reservations or bookings found.</p>
<?php endif; ?>

</div>

<script>
function showAvailableDates(resourceId, daysNeeded, entryId) {
    const container = document.getElementById('available-dates-' + entryId);
    const datesList = document.getElementById('dates-list-' + entryId);
    
    // Show loading
    container.style.display = 'block';
    datesList.innerHTML = '<p style="font-size: 12px; color: #666;">Loading available dates...</p>';
    
    // Fetch available dates
    fetch('check_conflicts.php?get_available=1&resource_id=' + resourceId + '&days=' + daysNeeded)
        .then(response => response.json())
        .then(dates => {
            if (dates.length === 0) {
                datesList.innerHTML = '<p style="font-size: 12px; color: #999;">No available dates found in the next 60 days.</p>';
                return;
            }
            
            let html = '';
            dates.slice(0, 10).forEach(date => { // Show first 10 available dates
                html += `
                    <div style="margin: 5px 0; padding: 5px; background: #e8f5e8; border-radius: 3px; cursor: pointer;" 
                         onclick="selectAvailableDate('${date.start}', '${date.end}', '${entryId}')">
                        <span style="font-size: 12px;">${date.display}</span>
                    </div>
                `;
            });
            
            datesList.innerHTML = html;
        })
        .catch(error => {
            console.error('Error fetching available dates:', error);
            datesList.innerHTML = '<p style="font-size: 12px; color: #999;">Error loading available dates.</p>';
        });
}

function selectAvailableDate(startDate, endDate, entryId) {
    const startInput = document.getElementById('reschedule-start-' + entryId);
    const endInput = document.getElementById('reschedule-end-' + entryId);
    
    startInput.value = startDate;
    endInput.value = endDate;
    
    // Hide the available dates list
    document.getElementById('available-dates-' + entryId).style.display = 'none';
    
    // Highlight the selected inputs
    startInput.style.backgroundColor = '#e8f5e8';
    endInput.style.backgroundColor = '#e8f5e8';
    
    setTimeout(() => {
        startInput.style.backgroundColor = '';
        endInput.style.backgroundColor = '';
    }, 2000);
}

function rescheduleBooking(type, id, resourceId) {
    const startInput = document.getElementById('reschedule-start-' + id);
    const endInput = document.getElementById('reschedule-end-' + id);
    const newStartDate = startInput.value;
    const newEndDate = endInput.value;
    
    if (!newStartDate || !newEndDate) {
        alert('Please select both new start and end dates');
        return;
    }
    
    if (newStartDate > newEndDate) {
        alert('Start date must be before end date');
        return;
    }
    
    // Check for conflicts before rescheduling
    fetch('check_conflicts.php?check_conflict=1&resource_id=' + resourceId + '&start=' + newStartDate + '&end=' + newEndDate)
        .then(response => response.json())
        .then(result => {
            if (result.has_conflict) {
                let conflictMsg = 'WARNING: The new dates conflict with existing bookings:\n';
                result.conflicts.forEach(conflict => {
                    conflictMsg += `- ${conflict.full_name} (${conflict.start_date} to ${conflict.end_date})\n`;
                });
                conflictMsg += '\nDo you want to proceed anyway?';
                
                if (confirm(conflictMsg)) {
                    proceedWithReschedule(type, id, newStartDate, newEndDate);
                }
            } else {
                proceedWithReschedule(type, id, newStartDate, newEndDate);
            }
        })
        .catch(error => {
            console.error('Error checking conflicts:', error);
            if (confirm('Could not check for conflicts. Do you want to proceed with rescheduling?')) {
                proceedWithReschedule(type, id, newStartDate, newEndDate);
            }
        });
}

function proceedWithReschedule(type, id, startDate, endDate) {
    if (confirm('Are you sure you want to reschedule this booking to ' + startDate + ' - ' + endDate + '?')) {
        window.location.href = '?reschedule=1&type=' + type + '&id=' + id + '&start_date=' + startDate + '&end_date=' + endDate;
    }
}
</script>

</body>
</html>