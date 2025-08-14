<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['username'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Handle availability toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_id'])) {
    $resource_id = intval($_POST['toggle_id']);
    $new_status = intval($_POST['new_status']);
    $stmt = $conn->prepare("UPDATE resources SET is_available = ? WHERE id = ?");
    $stmt->bind_param("ii", $new_status, $resource_id);
    $stmt->execute();
    
    // Log the status change for reporting
    $action = $new_status ? 'enabled' : 'disabled';
    $log_stmt = $conn->prepare("INSERT INTO resource_status_log (resource_id, action, changed_at) VALUES (?, ?, NOW())");
    $log_stmt->bind_param("is", $resource_id, $action);
    $log_stmt->execute();
    
    // Redirect to prevent form resubmission
    header("Location: " . $_SERVER['PHP_SELF'] . "?" . $_SERVER['QUERY_STRING']);
    exit();
}

// Handle date filter
$filter_month = isset($_GET['month']) ? intval($_GET['month']) : date('n');
$filter_year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');

// Fetch all resources
$res_sql = "SELECT * FROM resources ORDER BY type, name";
$res_result = $conn->query($res_sql);

// Count available per type with enhanced statistics
$available_summary = [];
$type_query = $conn->query("
    SELECT type, 
           COUNT(*) AS total, 
           SUM(is_available) AS available,
           SUM(CASE WHEN is_available = 1 THEN pax ELSE 0 END) AS available_capacity,
           SUM(pax) AS total_capacity,
           SUM(CASE WHEN is_available = 1 THEN price ELSE 0 END) AS available_price_sum,
           SUM(price) AS total_price_sum,
           AVG(CASE WHEN is_available = 1 THEN price ELSE NULL END) AS avg_available_price
    FROM resources 
    GROUP BY type
");
while ($row = $type_query->fetch_assoc()) {
    $available_summary[$row['type']] = [
        'total' => $row['total'],
        'available' => $row['available'],
        'available_capacity' => $row['available_capacity'],
        'total_capacity' => $row['total_capacity'],
        'available_price_sum' => $row['available_price_sum'],
        'total_price_sum' => $row['total_price_sum'],
        'avg_available_price' => $row['avg_available_price']
    ];
}

// Calculate overall statistics
$overall_stats_query = $conn->query("
    SELECT 
        COUNT(*) AS total_resources,
        SUM(is_available) AS available_resources,
        SUM(CASE WHEN is_available = 1 THEN pax ELSE 0 END) AS total_available_capacity,
        SUM(pax) AS total_capacity,
        SUM(CASE WHEN is_available = 1 THEN price ELSE 0 END) AS total_available_daily_revenue,
        SUM(price) AS total_potential_daily_revenue,
        AVG(CASE WHEN is_available = 1 THEN price ELSE NULL END) AS avg_available_price,
        MIN(CASE WHEN is_available = 1 THEN price ELSE NULL END) AS min_available_price,
        MAX(CASE WHEN is_available = 1 THEN price ELSE NULL END) AS max_available_price
    FROM resources
");
$overall_stats = $overall_stats_query->fetch_assoc();

// Calculate occupancy rate (for available resources)
$occupancy_rate = $overall_stats['total_capacity'] > 0 ? 
    ($overall_stats['total_available_capacity'] / $overall_stats['total_capacity']) * 100 : 0;

// Calculate total profit (all time)
$total_profit = 0;

// Profit from bookings
$booking_profit = $conn->query("
    SELECT b.start_date, b.end_date, r.price
    FROM bookings b
    JOIN resources r ON b.resource_id = r.id
    WHERE b.status = 'accepted'
");
while ($row = $booking_profit->fetch_assoc()) {
    $days = (strtotime($row['end_date']) - strtotime($row['start_date'])) / (60 * 60 * 24);
    $days = max(1, $days);
    $total_profit += $days * $row['price'];
}

// Profit from reservations
$res_profit = $conn->query("
    SELECT res.reserve_start, res.reserve_end, r.price
    FROM reservations res
    JOIN resources r ON res.resource_id = r.id
    WHERE res.status = 'accepted'
");
while ($row = $res_profit->fetch_assoc()) {
    $days = (strtotime($row['reserve_end']) - strtotime($row['reserve_start'])) / (60 * 60 * 24);
    $days = max(1, $days);
    $total_profit += $days * $row['price'];
}

// Calculate monthly profit
$monthly_profit = 0;
$start_date = "$filter_year-" . str_pad($filter_month, 2, '0', STR_PAD_LEFT) . "-01";
$end_date = date('Y-m-t', strtotime($start_date));

// Monthly profit from bookings
$monthly_booking_profit = $conn->prepare("
    SELECT b.start_date, b.end_date, r.price
    FROM bookings b
    JOIN resources r ON b.resource_id = r.id
    WHERE b.status = 'accepted' 
    AND (b.start_date <= ? AND b.end_date >= ?)
");
$monthly_booking_profit->bind_param("ss", $end_date, $start_date);
$monthly_booking_profit->execute();
$result = $monthly_booking_profit->get_result();
while ($row = $result->fetch_assoc()) {
    $booking_start = max(strtotime($row['start_date']), strtotime($start_date));
    $booking_end = min(strtotime($row['end_date']), strtotime($end_date));
    $days = ($booking_end - $booking_start) / (60 * 60 * 24) + 1;
    $days = max(0, $days);
    $monthly_profit += $days * $row['price'];
}

// Monthly profit from reservations
$monthly_res_profit = $conn->prepare("
    SELECT res.reserve_start, res.reserve_end, r.price
    FROM reservations res
    JOIN resources r ON res.resource_id = r.id
    WHERE res.status = 'accepted'
    AND (res.reserve_start <= ? AND res.reserve_end >= ?)
");
$monthly_res_profit->bind_param("ss", $end_date, $start_date);
$monthly_res_profit->execute();
$result = $monthly_res_profit->get_result();
while ($row = $result->fetch_assoc()) {
    $res_start = max(strtotime($row['reserve_start']), strtotime($start_date));
    $res_end = min(strtotime($row['reserve_end']), strtotime($end_date));
    $days = ($res_end - $res_start) / (60 * 60 * 24) + 1;
    $days = max(0, $days);
    $monthly_profit += $days * $row['price'];
}

// Fetch monthly bookings
$monthly_bookings_query = $conn->prepare("
    SELECT 
        b.id,
        b.start_date,
        b.end_date,
        b.status,
        b.created_at,
        r.name as resource_name,
        r.type as resource_type,
        r.price,
        u.username as guest_name
    FROM bookings b
    JOIN resources r ON b.resource_id = r.id
    JOIN users u ON b.user_id = u.id
    WHERE (b.start_date <= ? AND b.end_date >= ?)
    ORDER BY b.created_at DESC
");
$monthly_bookings_query->bind_param("ss", $end_date, $start_date);
$monthly_bookings_query->execute();
$monthly_bookings = $monthly_bookings_query->get_result();

// Fetch monthly reservations
$monthly_reservations_query = $conn->prepare("
    SELECT 
        res.id,
        res.reserve_start as start_date,
        res.reserve_end as end_date,
        res.status,
        res.created_at,
        r.name as resource_name,
        r.type as resource_type,
        r.price,
        u.username as guest_name
    FROM reservations res
    JOIN resources r ON res.resource_id = r.id
    JOIN users u ON res.user_id = u.id
    WHERE (res.reserve_start <= ? AND res.reserve_end >= ?)
    ORDER BY res.created_at DESC
");
$monthly_reservations_query->bind_param("ss", $end_date, $start_date);
$monthly_reservations_query->execute();
$monthly_reservations = $monthly_reservations_query->get_result();

// Count monthly bookings
$monthly_booking_count = $monthly_bookings->num_rows;
$monthly_reservation_count = $monthly_reservations->num_rows;

// Get recent status changes for activity log
$recent_changes_query = $conn->query("
    SELECT rsl.*, r.name as resource_name, r.type as resource_type, r.price, r.pax
    FROM resource_status_log rsl
    JOIN resources r ON rsl.resource_id = r.id
    ORDER BY rsl.changed_at DESC
    LIMIT 10
");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard - Enhanced Reporting</title>
    <style>
        body { 
            margin: 0; 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); 
            min-height: 100vh;
        }
        
        .sidebar {
            width: 250px; 
            background: linear-gradient(180deg, #2e7d32 0%, #1b5e20 100%); 
            height: 100vh;
            position: fixed; 
            top: 0; 
            left: 0; 
            padding-top: 30px; 
            color: white;
            box-shadow: 3px 0 15px rgba(0,0,0,0.1);
        }
        
        .sidebar h2 { 
            text-align: center; 
            margin-bottom: 30px; 
            font-weight: 300;
            font-size: 24px;
        }
        
        .sidebar a, .dropdown-btn {
            display: block; 
            color: white; 
            padding: 15px 25px;
            text-decoration: none; 
            border: none; 
            background: none;
            text-align: left; 
            cursor: pointer; 
            font-size: 16px;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }
        
        .sidebar a:hover, .dropdown-btn:hover { 
            background: rgba(255,255,255,0.1);
            border-left: 4px solid #4caf50;
            transform: translateX(5px);
        }
        
        .dropdown-container { 
            display: none; 
            background: rgba(0,0,0,0.2); 
            padding-left: 40px; 
        }
        
        .dropdown-container a { 
            padding: 12px 25px; 
            font-size: 14px;
        }

        .main-content { 
            margin-left: 270px; 
            padding: 40px; 
        }
        
        .logout-btn {
            display: inline-block; 
            padding: 12px 24px; 
            background: linear-gradient(45deg, #c62828, #e53935);
            color: white; 
            text-decoration: none; 
            border-radius: 25px; 
            margin: 20px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(198, 40, 40, 0.3);
        }
        
        .logout-btn:hover { 
            background: linear-gradient(45deg, #e53935, #f44336);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(198, 40, 40, 0.4);
        }

        .card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            border: 1px solid rgba(46, 125, 50, 0.1);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            text-align: center;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            border-left: 5px solid #4caf50;
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-number {
            font-size: 2em;
            font-weight: bold;
            color: #2e7d32;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #666;
            font-size: 14px;
        }

        .report-card {
            background: linear-gradient(135deg, #e8f5e8 0%, #f1f8e9 100%);
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            border-left: 5px solid #4caf50;
        }

        .metric-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid rgba(46, 125, 50, 0.1);
        }

        .metric-row:last-child {
            border-bottom: none;
        }

        .metric-label {
            font-weight: 600;
            color: #2e7d32;
        }

        .metric-value {
            font-weight: 700;
            color: #1b5e20;
            font-size: 1.1em;
        }

        .progress-bar {
            width: 100%;
            height: 8px;
            background: #e0e0e0;
            border-radius: 4px;
            overflow: hidden;
            margin: 10px 0;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(45deg, #4caf50, #66bb6a);
            transition: width 0.3s ease;
        }

        .filter-section {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }

        .filter-form {
            display: flex;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }

        .filter-form select {
            padding: 10px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s ease;
        }

        .filter-form select:focus {
            outline: none;
            border-color: #4caf50;
        }

        .filter-btn {
            padding: 10px 20px;
            background: linear-gradient(45deg, #4caf50, #66bb6a);
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .filter-btn:hover {
            background: linear-gradient(45deg, #66bb6a, #81c784);
            transform: translateY(-2px);
        }

        table {
            width: 100%; 
            border-collapse: collapse; 
            background: white;
            border-radius: 15px; 
            overflow: hidden;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        
        th, td {
            padding: 15px; 
            text-align: center; 
            border-bottom: 1px solid #f0f0f0;
        }
        
        th { 
            background: linear-gradient(45deg, #2e7d32, #388e3c); 
            color: white; 
            font-weight: 500;
            text-transform: uppercase;
            font-size: 12px;
            letter-spacing: 1px;
        }

        tr:hover {
            background-color: #f8f9fa;
        }
        
        img {
            width: 70px; 
            height: 60px; 
            object-fit: cover;
            border-radius: 8px; 
            margin-right: 5px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .toggle-btn {
            padding: 8px 16px; 
            color: white; 
            border: none;
            border-radius: 20px; 
            cursor: pointer;
            font-size: 12px;
            font-weight: 500;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .available { 
            background: linear-gradient(45deg, #e53935, #f44336);
            box-shadow: 0 4px 15px rgba(229, 57, 53, 0.3);
        }
        
        .unavailable { 
            background: linear-gradient(45deg, #4caf50, #66bb6a);
            box-shadow: 0 4px 15px rgba(76, 175, 80, 0.3);
        }

        .available:hover {
            background: linear-gradient(45deg, #f44336, #ef5350);
            transform: translateY(-2px);
        }

        .unavailable:hover {
            background: linear-gradient(45deg, #66bb6a, #81c784);
            transform: translateY(-2px);
        }

        .status-badge {
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 500;
            text-transform: uppercase;
        }

        .status-accepted { background: #e8f5e8; color: #2e7d32; }
        .status-pending { background: #fff3e0; color: #f57c00; }
        .status-rejected { background: #ffebee; color: #d32f2f; }

        .section-title {
            color: #2e7d32;
            margin-bottom: 20px;
            font-weight: 300;
            font-size: 28px;
        }

        .booking-type {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 500;
            text-transform: uppercase;
            margin-right: 5px;
        }

        .booking-type.booking {
            background: #e3f2fd;
            color: #1976d2;
        }

        .booking-type.reservation {
            background: #f3e5f5;
            color: #7b1fa2;
        }

        .activity-log {
            max-height: 300px;
            overflow-y: auto;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            margin-top: 15px;
        }

        .log-item {
            padding: 12px 15px;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .log-item:last-child {
            border-bottom: none;
        }

        .log-action {
            font-weight: 600;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 11px;
            text-transform: uppercase;
        }

        .log-action.enabled {
            background: #e8f5e8;
            color: #2e7d32;
        }

        .log-action.disabled {
            background: #ffebee;
            color: #d32f2f;
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                z-index: 1000;
            }
            
            .main-content {
                margin-left: 0;
                padding: 20px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .filter-form {
                flex-direction: column;
                align-items: stretch;
            }

            .metric-row {
                flex-direction: column;
                align-items: flex-start;
                gap: 5px;
            }
        }

        .highlight-change {
            animation: highlightPulse 2s ease-in-out;
        }

        @keyframes highlightPulse {
            0% { background-color: #fff3cd; }
            50% { background-color: #ffeaa7; }
            100% { background-color: transparent; }
        }
    </style>
    <script>
        function toggleDropdown() {
            const dropdown = document.getElementById("resourceDropdown");
            dropdown.style.display = dropdown.style.display === "block" ? "none" : "block";
        }

        function confirmToggle(resourceName, currentStatus) {
            const action = currentStatus ? 'disable' : 'enable';
            return confirm(`Are you sure you want to ${action} "${resourceName}"?\n\nThis will ${currentStatus ? 'remove it from available inventory and exclude it from revenue calculations.' : 'add it back to available inventory and include it in revenue calculations.'}`);
        }

        // Auto-refresh stats every 30 seconds
        setInterval(function() {
            // Only refresh if no forms are being submitted
            if (!document.querySelector('form:target')) {
                location.reload();
            }
        }, 30000);
    </script>
</head>
<body>

<div class="sidebar">
    <h2>🌿 Admin Panel</h2>
    <button class="dropdown-btn" onclick="toggleDropdown()">Resources ▼</button>
    <div id="resourceDropdown" class="dropdown-container">
        <a href="create.php">Create</a>
        <a href="admin_rooms.php">Rooms</a>
        <a href="admin_cottage.php">Cottages</a>
        <a href="admin_table.php">Tables</a>
        <a href="admin_aircondition.php">Aircondition</a>
        <a href="admin_familyroom.php">Family Room</a>
    </div>
    <a href="calendar.php">📅 Calendar</a>
    <a href="admin_guest_bookings.php">See all bookings</a>
    <a href="admin_guest.php">🧍‍♂️ Guest</a>
    <a href="admin_review.php">⭐ Review</a>
    <a href="logout.php" class="logout-btn">Logout</a>
</div>

<div class="main-content">
    <h1 class="section-title">Welcome, Admin! 👋</h1>
    <p style="color: #666; margin-bottom: 30px;">Manage your resources and monitor real-time capacity and revenue metrics.</p>

    <!-- Enhanced Stats Grid -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-number"><?php echo $overall_stats['available_resources']; ?>/<?php echo $overall_stats['total_resources']; ?></div>
            <div class="stat-label">Available Resources</div>
            <div class="progress-bar">
                <div class="progress-fill" style="width: <?php echo $overall_stats['total_resources'] > 0 ? ($overall_stats['available_resources'] / $overall_stats['total_resources']) * 100 : 0; ?>%"></div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-number"><?php echo $overall_stats['total_available_capacity']; ?></div>
            <div class="stat-label">Available Capacity (People)</div>
            <div style="font-size: 12px; color: #999; margin-top: 5px;">
                <?php echo number_format($occupancy_rate, 1); ?>% of total capacity
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-number">₱<?php echo number_format($overall_stats['total_available_daily_revenue'], 2); ?></div>
            <div class="stat-label">Available Daily Revenue</div>
            <div style="font-size: 12px; color: #999; margin-top: 5px;">
                ₱<?php echo number_format($overall_stats['total_potential_daily_revenue'], 2); ?> potential
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-number"><?php echo $monthly_booking_count + $monthly_reservation_count; ?></div>
            <div class="stat-label">Total Bookings This Month</div>
            <div style="font-size: 12px; color: #2e7d32; font-weight: 600; margin-top: 5px;">
                ₱<?php echo number_format($monthly_profit, 2); ?> revenue
            </div>
        </div>
    </div>

    <!-- Real-Time Revenue Report -->
    <div class="report-card">
        <h2 style="color: #1b5e20; margin-bottom: 20px; display: flex; align-items: center;">
            📊 Real-Time Revenue & Capacity Report
            <span style="margin-left: auto; font-size: 14px; background: #4caf50; color: white; padding: 5px 10px; border-radius: 15px;">Live Updates</span>
        </h2>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px;">
            <div>
                <h4 style="color: #2e7d32; margin-bottom: 15px;">💰 Revenue Metrics</h4>
                <div class="metric-row">
                    <span class="metric-label">Available Daily Revenue:</span>
                    <span class="metric-value">₱<?php echo number_format($overall_stats['total_available_daily_revenue'], 2); ?></span>
                </div>
                <div class="metric-row">
                    <span class="metric-label">Lost Daily Revenue:</span>
                    <span class="metric-value" style="color: #d32f2f;">₱<?php echo number_format($overall_stats['total_potential_daily_revenue'] - $overall_stats['total_available_daily_revenue'], 2); ?></span>
                </div>
                <div class="metric-row">
                    <span class="metric-label">Average Available Price:</span>
                    <span class="metric-value">₱<?php echo $overall_stats['avg_available_price'] ? number_format($overall_stats['avg_available_price'], 2) : '0.00'; ?></span>
                </div>
                <div class="metric-row">
                    <span class="metric-label">Price Range:</span>
                    <span class="metric-value">₱<?php echo $overall_stats['min_available_price'] ? number_format($overall_stats['min_available_price'], 2) : '0'; ?> - ₱<?php echo $overall_stats['max_available_price'] ? number_format($overall_stats['max_available_price'], 2) : '0'; ?></span>
                </div>
            </div>
            
            <div>
                <h4 style="color: #2e7d32; margin-bottom: 15px;">👥 Capacity Metrics</h4>
                <div class="metric-row">
                    <span class="metric-label">Available Capacity:</span>
                    <span class="metric-value"><?php echo $overall_stats['total_available_capacity']; ?> people</span>
                </div>
                <div class="metric-row">
                    <span class="metric-label">Unavailable Capacity:</span>
                    <span class="metric-value" style="color: #d32f2f;"><?php echo $overall_stats['total_capacity'] - $overall_stats['total_available_capacity']; ?> people</span>
                </div>
                <div class="metric-row">
                    <span class="metric-label">Occupancy Rate:</span>
                    <span class="metric-value"><?php echo number_format($occupancy_rate, 1); ?>%</span>
                </div>
                <div class="metric-row">
                    <span class="metric-label">Total Capacity:</span>
                    <span class="metric-value"><?php echo $overall_stats['total_capacity']; ?> people</span>
                </div>
            </div>
        </div>

        <!-- Resource Type Breakdown -->
        <div style="margin-top: 25px;">
            <h4 style="color: #2e7d32; margin-bottom: 15px;">🏠 Resource Type Breakdown</h4>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px;">
                <?php foreach ($available_summary as $type => $data): ?>
                    <div style="background: white; padding: 15px; border-radius: 8px; border-left: 4px solid #4caf50;">
                        <h5 style="margin: 0 0 10px 0; color: #2e7d32;"><?php echo htmlspecialchars($type); ?></h5>
                        <div style="font-size: 13px; color: #666; line-height: 1.4;">
                            <div><strong><?php echo $data['available']; ?>/<?php echo $data['total']; ?></strong> available</div>
                            <div><strong><?php echo $data['available_capacity']; ?></strong> capacity available</div>
                            <div><strong>₱<?php echo number_format($data['available_price_sum'], 2); ?></strong> daily revenue</div>
                            <?php if ($data['avg_available_price']): ?>
                                <div>Avg: <strong>₱<?php echo number_format($data['avg_available_price'], 2); ?></strong></div>
                            <?php endif; ?>
                        </div>
                        <div class="progress-bar" style="margin-top: 8px;">
                            <div class="progress-fill" style="width: <?php echo $data['total'] > 0 ? ($data['available'] / $data['total']) * 100 : 0; ?>%"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Recent Activity Log -->
    <?php if ($recent_changes_query && $recent_changes_query->num_rows > 0): ?>
    <div class="card">
        <h2 style="color: #2e7d32; margin-bottom: 20px;">📈 Recent Resource Status Changes</h2>
        <p style="color: #666; margin-bottom: 15px;">Track recent enable/disable actions and their impact on capacity and revenue.</p>
        <div class="activity-log">
            <?php while ($log = $recent_changes_query->fetch_assoc()): ?>
                <div class="log-item">
                    <div>
                        <span class="log-action <?php echo $log['action']; ?>">
                            <?php echo ucfirst($log['action']); ?>
                        </span>
                        <strong><?php echo htmlspecialchars($log['resource_name']); ?></strong>
                        <span style="color: #666; font-size: 12px;">
                            (<?php echo htmlspecialchars($log['resource_type']); ?> • <?php echo $log['pax']; ?> pax • ₱<?php echo number_format($log['price'], 2); ?>/day)
                        </span>
                    </div>
                    <div style="text-align: right; font-size: 12px; color: #666;">
                        <?php echo date('M j, g:i A', strtotime($log['changed_at'])); ?>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Filter Section -->
    <div class="filter-section">
        <h3 style="color: #2e7d32; margin-bottom: 15px;">📅 Filter Bookings by Month</h3>
        <form class="filter-form" method="GET">
            <label style="color: #666;">Month:</label>
            <select name="month">
                <?php for($m = 1; $m <= 12; $m++): ?>
                    <option value="<?php echo $m; ?>" <?php echo $m == $filter_month ? 'selected' : ''; ?>>
                        <?php echo date('F', mktime(0, 0, 0, $m, 1)); ?>
                    </option>
                <?php endfor; ?>
            </select>
            
            <label style="color: #666;">Year:</label>
            <select name="year">
                <?php for($y = date('Y') - 2; $y <= date('Y') + 1; $y++): ?>
                    <option value="<?php echo $y; ?>" <?php echo $y == $filter_year ? 'selected' : ''; ?>>
                        <?php echo $y; ?>
                    </option>
                <?php endfor; ?>
            </select>
            
            <button type="submit" class="filter-btn">Apply Filter</button>
            <a href="?" style="padding: 10px 20px; color: #666; text-decoration: none; border: 2px solid #e0e0e0; border-radius: 8px; transition: all 0.3s ease;">Reset</a>
        </form>
    </div>

    <!-- Monthly Bookings -->
    <div class="card">
        <h2 style="color: #2e7d32; margin-bottom: 20px;">
            📋 Bookings for <?php echo date('F Y', strtotime("$filter_year-$filter_month-01")); ?>
            (<?php echo $monthly_booking_count + $monthly_reservation_count; ?> total)
        </h2>
        
        <?php if ($monthly_booking_count + $monthly_reservation_count > 0): ?>
            <table>
                <tr>
                    <th>Type</th>
                    <th>Guest</th>
                    <th>Resource</th>
                    <th>Start Date</th>
                    <th>End Date</th>
                    <th>Status</th>
                    <th>Price/Day</th>
                    <th>Created</th>
                </tr>
                
                <?php 
                // Combine and sort bookings and reservations
                $all_bookings = [];
                
                // Add bookings
                $monthly_bookings->data_seek(0);
                while ($booking = $monthly_bookings->fetch_assoc()) {
                    $booking['booking_type'] = 'booking';
                    $all_bookings[] = $booking;
                }
                
                // Add reservations
                while ($reservation = $monthly_reservations->fetch_assoc()) {
                    $reservation['booking_type'] = 'reservation';
                    $all_bookings[] = $reservation;
                }
                
                // Sort by created_at
                usort($all_bookings, function($a, $b) {
                    return strtotime($b['created_at']) - strtotime($a['created_at']);
                });
                
                foreach ($all_bookings as $item): 
                ?>
                    <tr>
                        <td>
                            <span class="booking-type <?php echo $item['booking_type']; ?>">
                                <?php echo ucfirst($item['booking_type']); ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($item['guest_name']); ?></td>
                        <td>
                            <div style="font-weight: 600;"><?php echo htmlspecialchars($item['resource_name']); ?></div>
                            <div style="font-size: 12px; color: #666;"><?php echo htmlspecialchars($item['resource_type']); ?></div>
                        </td>
                        <td><?php echo date('M j, Y', strtotime($item['start_date'])); ?></td>
                        <td><?php echo date('M j, Y', strtotime($item['end_date'])); ?></td>
                        <td>
                            <span class="status-badge status-<?php echo $item['status']; ?>">
                                <?php echo ucfirst($item['status']); ?>
                            </span>
                        </td>
                        <td style="font-weight: 600; color: #2e7d32;">₱<?php echo number_format($item['price'], 2); ?></td>
                        <td style="color: #666; font-size: 12px;">
                            <?php echo date('M j, g:i A', strtotime($item['created_at'])); ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php else: ?>
            <div style="text-align: center; color: #666; padding: 40px;">
                <div style="font-size: 48px; margin-bottom: 10px;">📋</div>
                <h3>No bookings found</h3>
                <p>No bookings or reservations found for <?php echo date('F Y', strtotime("$filter_year-$filter_month-01")); ?></p>
            </div>
        <?php endif; ?>
    </div>

   <!-- All Resources with Enhanced Reporting -->
<div class="card">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h2 style="color: #2e7d32; margin: 0;">🏠 Resource Management & Impact Report</h2>
        <a href="create_resource.php" style="background: #2e7d32; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; font-weight: 600;">
            + Add New Resource
        </a>
    </div>
    
    <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; text-align: center;">
            <div>
                <div style="font-size: 20px; font-weight: 600; color: #2e7d32;"><?php echo $overall_stats['total_resources']; ?></div>
                <div style="font-size: 12px; color: #666;">Total Resources</div>
            </div>
            <div>
                <div style="font-size: 20px; font-weight: 600; color: #4caf50;"><?php echo $overall_stats['available_resources']; ?></div>
                <div style="font-size: 12px; color: #666;">Currently Available</div>
            </div>
            <div>
                <div style="font-size: 20px; font-weight: 600; color: #ff9800;"><?php echo $overall_stats['total_resources'] - $overall_stats['available_resources']; ?></div>
                <div style="font-size: 12px; color: #666;">Currently Disabled</div>
            </div>
            <div>
                <div style="font-size: 20px; font-weight: 600; color: #2196f3;"><?php echo $overall_stats['total_available_capacity']; ?></div>
                <div style="font-size: 12px; color: #666;">Available Capacity</div>
            </div>
            <div>
                <div style="font-size: 20px; font-weight: 600; color: #e91e63;">₱<?php echo number_format($overall_stats['total_available_daily_revenue'], 2); ?></div>
                <div style="font-size: 12px; color: #666;">Available Daily Revenue</div>
            </div>
        </div>
    </div>
    
    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; margin-top: 10px;">
            <thead>
                <tr style="background: #f8f9fa; border-bottom: 2px solid #dee2e6;">
                    <th style="padding: 12px; text-align: left; font-weight: 600; color: #495057;">Type</th>
                    <th style="padding: 12px; text-align: left; font-weight: 600; color: #495057;">Name</th>
                    <th style="padding: 12px; text-align: center; font-weight: 600; color: #495057;">Capacity</th>
                    <th style="padding: 12px; text-align: center; font-weight: 600; color: #495057;">Daily Price</th>
                    <th style="padding: 12px; text-align: center; font-weight: 600; color: #495057;">Revenue Impact</th>
                    <th style="padding: 12px; text-align: center; font-weight: 600; color: #495057;">Images</th>
                    <th style="padding: 12px; text-align: center; font-weight: 600; color: #495057;">Status</th>
                    <th style="padding: 12px; text-align: center; font-weight: 600; color: #495057;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($res_result && $res_result->num_rows > 0): ?>
                    <?php while ($res = $res_result->fetch_assoc()): ?>
                        <tr style="border-bottom: 1px solid #dee2e6; transition: background-color 0.2s;" 
                            onmouseover="this.style.backgroundColor='#f8f9fa'" 
                            onmouseout="this.style.backgroundColor='transparent'">
                            
                            <!-- Resource Type -->
                            <td style="padding: 12px; font-weight: 600; color: #2e7d32;">
                                <?php 
                                $type_icons = [
                                    'Room' => '🏠',
                                    'Cottage' => '🏡',
                                    'Table' => '🪑',
                                    'Family Room' => '👨‍👩‍👧‍👦',
                                    'Aircondition' => '❄️'
                                ];
                                echo $type_icons[$res['type']] ?? '📋';
                                echo ' ' . htmlspecialchars($res['type']); 
                                ?>
                            </td>
                            
                            <!-- Resource Name -->
                            <td style="padding: 12px; font-weight: 500;">
                                <?php echo htmlspecialchars($res['name']); ?>
                            </td>
                            
                            <!-- Capacity -->
                            <td style="padding: 12px; text-align: center;">
                                <span style="background: <?php echo $res['is_available'] ? '#e8f5e8' : '#ffebee'; ?>; color: <?php echo $res['is_available'] ? '#2e7d32' : '#d32f2f'; ?>; padding: 6px 12px; border-radius: 15px; font-size: 12px; font-weight: 600;">
                                    <?php echo (int)$res['pax']; ?> pax
                                </span>
                            </td>
                            
                            <!-- Daily Price -->
                            <td style="padding: 12px; text-align: center; font-weight: 600; color: <?php echo $res['is_available'] ? '#2e7d32' : '#999'; ?>;">
                                ₱<?php echo number_format($res['price'], 2); ?>
                            </td>

                            <!-- Revenue Impact -->
                            <td style="padding: 12px; text-align: center;">
                                <?php if ($res['is_available']): ?>
                                    <div style="color: #4caf50; font-weight: 600; font-size: 12px;">
                                        +₱<?php echo number_format($res['price'], 2); ?>/day
                                    </div>
                                    <div style="color: #666; font-size: 11px;">
                                        Contributing
                                    </div>
                                <?php else: ?>
                                    <div style="color: #f44336; font-weight: 600; font-size: 12px;">
                                        -₱<?php echo number_format($res['price'], 2); ?>/day
                                    </div>
                                    <div style="color: #666; font-size: 11px;">
                                        Lost Revenue
                                    </div>
                                <?php endif; ?>
                            </td>
                            
                            <!-- Images -->
                            <td style="padding: 12px; text-align: center;">
                                <div style="display: flex; gap: 5px; justify-content: center; flex-wrap: wrap;">
                                    <?php
                                    if (!empty($res['images'])) {
                                        $imgs = explode(",", $res['images']);
                                        $img_count = 0;
                                        foreach ($imgs as $img) {
                                            if (!empty(trim($img)) && $img_count < 3) {
                                                echo '<img src="uploads/' . htmlspecialchars(trim($img)) . '" 
                                                          style="width: 40px; height: 40px; object-fit: cover; border-radius: 4px; border: 1px solid #ddd; opacity: ' . ($res['is_available'] ? '1' : '0.5') . ';" 
                                                          alt="Resource Image">';
                                                $img_count++;
                                            }
                                        }
                                        if (count($imgs) > 3) {
                                            echo '<span style="background: #f0f0f0; color: #666; padding: 8px; border-radius: 4px; font-size: 11px; display: flex; align-items: center; opacity: ' . ($res['is_available'] ? '1' : '0.5') . ';">+' . (count($imgs) - 3) . ' more</span>';
                                        }
                                    } else {
                                        echo '<span style="color: #999; font-size: 12px;">No images</span>';
                                    }
                                    ?>
                                </div>
                            </td>
                            
                            <!-- Status -->
                            <td style="padding: 12px; text-align: center;">
                                <span style="
                                    background: <?php echo $res['is_available'] ? '#e8f5e8' : '#ffebee'; ?>; 
                                    color: <?php echo $res['is_available'] ? '#2e7d32' : '#d32f2f'; ?>; 
                                    padding: 8px 12px; 
                                    border-radius: 20px; 
                                    font-size: 12px; 
                                    font-weight: 600;
                                    display: inline-block;
                                    min-width: 80px;
                                ">
                                    <?php echo $res['is_available'] ? '✓ Online' : '⏸ Offline'; ?>
                                </span>
                                <div style="margin-top: 5px; font-size: 10px; color: #666;">
                                    <?php echo $res['is_available'] ? 'Earning Revenue' : 'No Revenue'; ?>
                                </div>
                            </td>
                            
                            <!-- Actions -->
                            <td style="padding: 12px; text-align: center;">
                                <div style="display: flex; gap: 8px; justify-content: center; flex-wrap: wrap;">
                                    <!-- Enhanced Toggle Status Button -->
                                    <form method="POST" style="margin: 0; display: inline-block;" 
                                          onsubmit="return confirmToggle('<?php echo htmlspecialchars($res['name']); ?>', <?php echo $res['is_available'] ? 'true' : 'false'; ?>)">
                                        <input type="hidden" name="toggle_id" value="<?php echo $res['id']; ?>">
                                        <input type="hidden" name="new_status" value="<?php echo $res['is_available'] ? 0 : 1; ?>">
                                        <button type="submit" 
                                                style="
                                                    background: <?php echo $res['is_available'] ? 'linear-gradient(45deg, #ff9800, #ffa726)' : 'linear-gradient(45deg, #4caf50, #66bb6a)'; ?>; 
                                                    color: white; 
                                                    border: none; 
                                                    padding: 8px 14px; 
                                                    border-radius: 20px; 
                                                    font-size: 11px; 
                                                    font-weight: 600; 
                                                    cursor: pointer; 
                                                    transition: all 0.3s;
                                                    text-transform: uppercase;
                                                    letter-spacing: 0.5px;
                                                    min-width: 80px;
                                                " 
                                                onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 12px rgba(0,0,0,0.2)'" 
                                                onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='none'"
                                                title="<?php echo $res['is_available'] ? 'Disable (Stop earning ₱' . number_format($res['price'], 2) . '/day)' : 'Enable (Start earning ₱' . number_format($res['price'], 2) . '/day)'; ?>">
                                            <?php echo $res['is_available'] ? '⏸ Disable' : '▶ Enable'; ?>
                                        </button>
                                    </form>
                                    
                                    <!-- Edit Button -->
                                    <a href="edit_resource.php?id=<?php echo $res['id']; ?>" 
                                       style="
                                           background: linear-gradient(45deg, #2196f3, #42a5f5); 
                                           color: white; 
                                           text-decoration: none; 
                                           padding: 8px 14px; 
                                           border-radius: 20px; 
                                           font-size: 11px; 
                                           font-weight: 600; 
                                           transition: all 0.3s;
                                           display: inline-block;
                                           text-transform: uppercase;
                                           letter-spacing: 0.5px;
                                           min-width: 60px;
                                           text-align: center;
                                       " 
                                       onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 12px rgba(0,0,0,0.2)'" 
                                       onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='none'"
                                       title="Edit Resource Details">
                                        ✏ Edit
                                    </a>
                                    
                                    <!-- Delete Button -->
                                    <form method="POST" style="margin: 0; display: inline-block;" 
                                          onsubmit="return confirm('⚠️ WARNING: Delete <?php echo htmlspecialchars($res['name']); ?>?\n\nThis will permanently:\n• Remove the resource from your inventory\n• Delete all associated images\n• Remove ₱<?php echo number_format($res['price'], 2); ?>/day from potential revenue\n• Cannot be undone\n\nAre you absolutely sure?')">
                                        <input type="hidden" name="delete_id" value="<?php echo $res['id']; ?>">
                                        <button type="submit" 
                                                style="
                                                    background: linear-gradient(45deg, #f44336, #ef5350); 
                                                    color: white; 
                                                    border: none; 
                                                    padding: 8px 14px; 
                                                    border-radius: 20px; 
                                                    font-size: 11px; 
                                                    font-weight: 600; 
                                                    cursor: pointer; 
                                                    transition: all 0.3s;
                                                    text-transform: uppercase;
                                                    letter-spacing: 0.5px;
                                                    min-width: 70px;
                                                " 
                                                onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 12px rgba(244,67,54,0.4)'" 
                                                onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='none'"
                                                title="Permanently Delete Resource">
                                            🗑 Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" style="padding: 40px; text-align: center; color: #999;">
                            <div style="font-size: 48px; margin-bottom: 10px;">📋</div>
                            <p style="margin: 0; font-size: 16px;">No resources found</p>
                            <p style="margin: 5px 0 0 0; font-size: 14px;">
                                <a href="create_resource.php" style="color: #2e7d32; text-decoration: none; font-weight: 600;">
                                    Create your first resource to start earning revenue
                                </a>
                            </p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Enhanced Resource Statistics with Financial Impact -->
    <?php if ($res_result && $res_result->num_rows > 0): ?>        
        <div style="margin-top: 25px; padding: 20px; background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); border-radius: 12px; border-left: 4px solid #4caf50;">
            <h4 style="margin: 0 0 15px 0; color: #1b5e20; display: flex; align-items: center;">
                📊 Financial Impact Summary
                <span style="margin-left: auto; font-size: 12px; background: #4caf50; color: white; padding: 4px 8px; border-radius: 10px;">Live Data</span>
            </h4>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 20px; text-align: center;">
                <div style="background: white; padding: 15px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
                    <div style="font-size: 24px; font-weight: 700; color: #4caf50; margin-bottom: 5px;">₱<?php echo number_format($overall_stats['total_available_daily_revenue'], 2); ?></div>
                    <div style="font-size: 11px; color: #666; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 3px;">Available Daily Revenue</div>
                    <div style="font-size: 10px; color: #4caf50; font-weight: 600;">
                        <?php echo $overall_stats['total_potential_daily_revenue'] > 0 ? round(($overall_stats['total_available_daily_revenue'] / $overall_stats['total_potential_daily_revenue']) * 100, 1) : 0; ?>% of potential
                    </div>
                </div>
                <div style="background: white; padding: 15px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
                    <div style="font-size: 24px; font-weight: 700; color: #f44336; margin-bottom: 5px;">₱<?php echo number_format($overall_stats['total_potential_daily_revenue'] - $overall_stats['total_available_daily_revenue'], 2); ?></div>
                    <div style="font-size: 11px; color: #666; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 3px;">Lost Daily Revenue</div>
                    <div style="font-size: 10px; color: #f44336; font-weight: 600;">
                        From <?php echo $overall_stats['total_resources'] - $overall_stats['available_resources']; ?> disabled resources
                    </div>
                </div>
                <div style="background: white; padding: 15px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
                    <div style="font-size: 24px; font-weight: 700; color: #2e7d32; margin-bottom: 5px;"><?php echo $overall_stats['total_available_capacity']; ?></div>
                    <div style="font-size: 11px; color: #666; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 3px;">Available Capacity</div>
                    <div style="font-size: 10px; color: #2e7d32; font-weight: 600;">
                        <?php echo number_format($occupancy_rate, 1); ?>% occupancy rate
                    </div>
                </div>
                <div style="background: white; padding: 15px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
                    <div style="font-size: 24px; font-weight: 700; color: #ff9800; margin-bottom: 5px;"><?php echo $overall_stats['total_capacity'] - $overall_stats['total_available_capacity']; ?></div>
                    <div style="font-size: 11px; color: #666; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 3px;">Unused Capacity</div>
                    <div style="font-size: 10px; color: #ff9800; font-weight: 600;">From disabled resources
                    </div>
                </div>
                <div style="background: white; padding: 15px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
                    <div style="font-size: 24px; font-weight: 700; color: #9c27b0; margin-bottom: 5px;">₱<?php echo number_format($total_profit, 2); ?></div>
                    <div style="font-size: 11px; color: #666; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 3px;">Total Profit (All Time)</div>
                    <div style="font-size: 10px; color: #9c27b0; font-weight: 600;">
                        All accepted bookings
                    </div>
                </div>
                <div style="background: white; padding: 15px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
                    <div style="font-size: 24px; font-weight: 700; color: #607d8b; margin-bottom: 5px;">₱<?php echo number_format($monthly_profit, 2); ?></div>
                    <div style="font-size: 11px; color: #666; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 3px;">Monthly Revenue</div>
                    <div style="font-size: 10px; color: #607d8b; font-weight: 600;">
                        <?php echo date('F Y', strtotime("$filter_year-$filter_month-01")); ?>
                    </div>
                </div>
            </div>
            
            <!-- Quick Action Insights -->
            <div style="margin-top: 20px; padding: 15px; background: rgba(76, 175, 80, 0.1); border-radius: 8px; border-left: 3px solid #4caf50;">
                <h5 style="margin: 0 0 10px 0; color: #2e7d32; font-size: 14px;">💡 Quick Insights & Recommendations</h5>
                <div style="font-size: 12px; color: #1b5e20; line-height: 1.6;">
                    <?php if (($overall_stats['total_resources'] - $overall_stats['available_resources']) > 0): ?>
                        <div style="margin-bottom: 8px;">
                            ⚠️ <strong><?php echo $overall_stats['total_resources'] - $overall_stats['available_resources']; ?> resources are currently disabled</strong>, causing a daily revenue loss of ₱<?php echo number_format($overall_stats['total_potential_daily_revenue'] - $overall_stats['total_available_daily_revenue'], 2); ?>.
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($occupancy_rate < 70): ?>
                        <div style="margin-bottom: 8px;">
                            📈 <strong>Occupancy rate is <?php echo number_format($occupancy_rate, 1); ?>%</strong> - Consider promotional campaigns to increase bookings.
                        </div>
                    <?php elseif ($occupancy_rate > 90): ?>
                        <div style="margin-bottom: 8px;">
                            🔥 <strong>High occupancy rate of <?php echo number_format($occupancy_rate, 1); ?>%</strong> - Consider adding more resources or increasing prices.
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($overall_stats['avg_available_price']): ?>
                        <div style="margin-bottom: 8px;">
                            💰 <strong>Average available price: ₱<?php echo number_format($overall_stats['avg_available_price'], 2); ?></strong> per day across all available resources.
                        </div>
                    <?php endif; ?>
                    
                    <div>
                        📊 <strong>Monthly Performance:</strong> Generated ₱<?php echo number_format($monthly_profit, 2); ?> from <?php echo $monthly_booking_count + $monthly_reservation_count; ?> bookings in <?php echo date('F Y', strtotime("$filter_year-$filter_month-01")); ?>.
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php
// Handle resource deletion (add this after the toggle handler at the top)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $delete_id = intval($_POST['delete_id']);
    
    // Get resource info for logging
    $resource_info_query = $conn->prepare("SELECT name, type, price, images FROM resources WHERE id = ?");
    $resource_info_query->bind_param("i", $delete_id);
    $resource_info_query->execute();
    $resource_info = $resource_info_query->get_result()->fetch_assoc();
    
    if ($resource_info) {
        // Delete associated images from filesystem
        if (!empty($resource_info['images'])) {
            $images = explode(",", $resource_info['images']);
            foreach ($images as $image) {
                $image_path = 'uploads/' . trim($image);
                if (file_exists($image_path)) {
                    unlink($image_path);
                }
            }
        }
        
        // Delete from database
        $delete_stmt = $conn->prepare("DELETE FROM resources WHERE id = ?");
        $delete_stmt->bind_param("i", $delete_id);
        
        if ($delete_stmt->execute()) {
            // Log the deletion
            $log_stmt = $conn->prepare("INSERT INTO resource_status_log (resource_id, action, changed_at) VALUES (?, 'deleted', NOW())");
            $log_stmt->bind_param("i", $delete_id);
            $log_stmt->execute();
            
            // Redirect with success message
            header("Location: " . $_SERVER['PHP_SELF'] . "?deleted=1");
            exit();
        }
    }
}

// Show success message if resource was deleted
if (isset($_GET['deleted']) && $_GET['deleted'] == '1'): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const successMsg = document.createElement('div');
            successMsg.innerHTML = '<div style="background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #28a745; box-shadow: 0 2px 10px rgba(0,0,0,0.1);"><strong>✅ Success!</strong> Resource has been permanently deleted from your inventory.</div>';
            document.querySelector('.main-content').insertBefore(successMsg, document.querySelector('.main-content').firstChild);
            
            // Remove the message after 5 seconds
            setTimeout(() => successMsg.remove(), 5000);
        });
    </script>
<?php endif; ?>

</body>
</html>

<?php $conn->close(); ?>