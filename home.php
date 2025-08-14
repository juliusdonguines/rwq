<?php 
session_start(); 
if (!isset($_SESSION['user_id'])) {     
    header("Location: login.php");     
    exit(); 
}  
$username = $_SESSION['username'] ?? 'Guest'; 

include 'db.php';

// Function to render stars
function renderStars($rating) {
    $stars = '';
    for ($i = 1; $i <= 5; $i++) {
        $stars .= ($i <= round($rating)) ? '★' : '☆';
    }
    return "<span class='rating-stars'>$stars</span>";
}

// Function to get resources by type
function getResourcesByType($conn, $type) {
    $stmt = $conn->prepare("
        SELECT 
            r.id, r.name, r.pax, r.images, r.is_available, r.price,
            COALESCE(AVG(rv.rating), 0) AS avg_rating,
            COUNT(rv.id) AS review_count
        FROM resources r
        LEFT JOIN bookings b ON b.resource_id = r.id
        LEFT JOIN reviews rv ON rv.booking_id = b.id
        WHERE r.type = ?
        GROUP BY r.id
        ORDER BY r.name
    ");
    $stmt->bind_param("s", $type);
    $stmt->execute();
    return $stmt->get_result();
}

// Function to render resource cards
function renderResourceCards($result, $type) {
    $output = '';
    $cardCount = 0;
    
    while ($row = $result->fetch_assoc()) {
        $cardCount++;
        $images = array_filter(explode(",", $row['images']));
        $resourceId = $row['id'];
        $avgRating = $row['avg_rating'];
        $reviewCount = $row['review_count'];
        $available = $row['is_available'];
        $price = $row['price'];
        
        $statusClass = $available ? 'available' : 'unavailable';
        
        $output .= '<div class="facility-card ' . $statusClass . '" data-card="' . $resourceId . '">';
        
        // Photo Gallery Section
        $output .= '<div class="card-image-gallery">';
        
        if (!empty($images)) {
            $output .= '<div class="gallery-container">';
            $output .= '<div class="gallery-main-image">';
            
            foreach ($images as $index => $image) {
                $imagePath = 'uploads/' . htmlspecialchars(trim($image));
                $activeClass = $index === 0 ? ' active' : '';
                $output .= '<img src="' . $imagePath . '" alt="' . htmlspecialchars($row['name']) . '" class="main-image' . $activeClass . '" data-index="' . $index . '" onclick="openPhotoModal(this.src)">';
            }
            
            if (!$available) {
                $output .= '<div class="unavailable-overlay">Currently Unavailable</div>';
            }
            
            // Navigation arrows (only show if more than 1 image)
            if (count($images) > 1) {
                $output .= '<button class="gallery-nav prev-btn" data-direction="prev">‹</button>';
                $output .= '<button class="gallery-nav next-btn" data-direction="next">›</button>';
            }
            
            $output .= '</div>';
            
            // Thumbnail strip (only show if more than 1 image)
            if (count($images) > 1) {
                $output .= '<div class="gallery-thumbnails">';
                foreach ($images as $index => $image) {
                    $imagePath = 'uploads/' . htmlspecialchars(trim($image));
                    $activeClass = $index === 0 ? ' active' : '';
                    $output .= '<img src="' . $imagePath . '" alt="Thumbnail" class="thumbnail' . $activeClass . '" data-index="' . $index . '">';
                }
                $output .= '</div>';
            }
            
            $output .= '</div>';
        } else {
            // Placeholder image
            $output .= '<div class="gallery-container">';
            $output .= '<div class="gallery-main-image">';
            $output .= '<img src="assets/placeholder.jpg" alt="' . htmlspecialchars($row['name']) . '" class="main-image active">';
            if (!$available) {
                $output .= '<div class="unavailable-overlay">Currently Unavailable</div>';
            }
            $output .= '</div>';
            $output .= '</div>';
        }
        
        // Photo count badge
        $output .= '<div class="photo-count-badge">' . count($images) . ' photos</div>';
        
        $output .= '</div>';
        
        // Card Content
        $output .= '<div class="card-content">';
        $output .= '<h3>' . htmlspecialchars($row['name']) . '</h3>';
        
        $output .= '<div class="facility-details">';
        $output .= '<span class="capacity">Up to ' . (int)$row['pax'] . ' guests</span>';
        $output .= '<span class="price">₱' . number_format($price, 0) . '</span>';
        $output .= '</div>';
        
        if ($reviewCount > 0) {
            $output .= '<div class="rating-section">';
            $output .= renderStars($avgRating);
            $output .= '<span class="rating-text">' . number_format($avgRating, 1) . ' (' . $reviewCount . ' reviews)</span>';
            $output .= '</div>';
        }
        
        $output .= '<div class="card-actions">';
        if ($available) {
            $output .= '<a href="reserve.php?resource_id=' . $row['id'] . '" class="btn-reserve">Reserve Now</a>';
            $output .= '<a href="book.php?resource_id=' . $row['id'] . '" class="btn-book">Book Instantly</a>';
        } else {
            $output .= '<button class="btn-unavailable" disabled>Unavailable</button>';
        }
        $output .= '</div>';
        
        $output .= '</div>';
        $output .= '</div>';
    }
    
    return $output;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bato Spring Resort - Your Gateway to Relaxation</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: #f8fafc;
            color: #1e293b;
            line-height: 1.6;
        }

        /* Header */
        .header {
            background: #ffffff;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 100;
        }

        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 70px;
        }

        .logo {
            font-size: 24px;
            font-weight: 700;
            color: #0f766e;
            text-decoration: none;
        }

        .nav-menu {
            display: flex;
            gap: 30px;
            align-items: center;
        }

        .nav-link {
            color: #64748b;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.2s ease;
        }

        .nav-link:hover {
            color: #0f766e;
        }

        .resources-dropdown {
            position: relative;
        }

        .dropdown-toggle {
            cursor: pointer;
            color: #64748b;
            font-weight: 500;
            background: none;
            border: none;
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .dropdown-toggle:hover {
            color: #0f766e;
        }

        .dropdown-menu {
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            min-width: 200px;
            border-radius: 8px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            border: 1px solid #e2e8f0;
            padding: 8px 0;
            margin-top: 8px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all 0.2s ease;
        }

        .resources-dropdown.active .dropdown-menu {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .dropdown-menu a {
            display: block;
            padding: 12px 20px;
            color: #64748b;
            text-decoration: none;
            font-weight: 500;
            transition: background-color 0.2s ease;
        }

        .dropdown-menu a:hover {
            background-color: #f1f5f9;
            color: #0f766e;
        }

        /* Welcome Section */
        .welcome-section {
            background: linear-gradient(135deg, #0f766e 0%, #134e4a 100%);
            color: white;
            text-align: center;
            padding: 120px 20px 60px;
            margin-top: 70px;
        }

        .welcome-content h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 16px;
        }

        .welcome-content p {
            font-size: 1.1rem;
            opacity: 0.9;
            margin-bottom: 30px;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }

        .logout-btn {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            padding: 12px 24px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 500;
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: all 0.2s ease;
            display: inline-block;
        }

        .logout-btn:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        /* Main Content */
        .main-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 60px 20px;
        }

        .section {
            margin-bottom: 80px;
        }

        .section-header {
            margin-bottom: 40px;
        }

        .section-title {
            font-size: 2rem;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 8px;
        }

        .section-subtitle {
            color: #64748b;
            font-size: 1.1rem;
        }

        /* Enhanced Facility Cards */
        .facilities-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(380px, 1fr));
            gap: 30px;
        }

        .facility-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }

        .facility-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.15);
        }

        .facility-card.unavailable {
            opacity: 0.7;
        }

        /* Photo Gallery */
        .card-image-gallery {
            position: relative;
            background: #f8fafc;
        }

        .gallery-container {
            position: relative;
        }

        .gallery-main-image {
            position: relative;
            height: 300px;
            overflow: hidden;
            background: #000;
        }

        .main-image {
            width: 100%;
            height: 100%;
            object-fit: contain;
            object-position: center;
            opacity: 0;
            transition: opacity 0.4s ease;
            position: absolute;
            top: 0;
            left: 0;
            background: #fff;
        }

        .main-image.active {
            opacity: 1;
        }

        /* Full photo view on click */
        .main-image {
            cursor: zoom-in;
        }

        .photo-modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.9);
            cursor: zoom-out;
        }

        .photo-modal.active {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-image {
            max-width: 95%;
            max-height: 95%;
            object-fit: contain;
            border-radius: 8px;
        }

        .modal-close {
            position: absolute;
            top: 20px;
            right: 30px;
            color: white;
            font-size: 40px;
            font-weight: bold;
            cursor: pointer;
        }

        .modal-close:hover {
            opacity: 0.7;
        }

        /* Navigation arrows */
        .gallery-nav {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(0, 0, 0, 0.6);
            color: white;
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            font-size: 18px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
            opacity: 0;
            z-index: 10;
        }

        .facility-card:hover .gallery-nav {
            opacity: 1;
        }

        .gallery-nav:hover {
            background: rgba(0, 0, 0, 0.8);
            transform: translateY(-50%) scale(1.1);
        }

        .prev-btn {
            left: 12px;
        }

        .next-btn {
            right: 12px;
        }

        /* Thumbnails */
        .gallery-thumbnails {
            display: flex;
            gap: 8px;
            padding: 12px;
            overflow-x: auto;
            scrollbar-width: none;
            -ms-overflow-style: none;
            background: rgba(248, 250, 252, 0.8);
        }

        .gallery-thumbnails::-webkit-scrollbar {
            display: none;
        }

        .thumbnail {
            width: 70px;
            height: 55px;
            object-fit: cover;
            border-radius: 8px;
            cursor: pointer;
            opacity: 0.7;
            transition: all 0.3s ease;
            border: 3px solid transparent;
            flex-shrink: 0;
            background: #fff;
        }

        .thumbnail:hover {
            opacity: 0.9;
            transform: scale(1.05);
        }

        .thumbnail.active {
            opacity: 1;
            border-color: #0f766e;
            transform: scale(1.1);
        }

        /* Photo count badge */
        .photo-count-badge {
            position: absolute;
            top: 12px;
            right: 12px;
            background: rgba(0, 0, 0, 0.7);
            color: white;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            backdrop-filter: blur(4px);
        }

        .unavailable-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.6);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 1.1rem;
            z-index: 5;
        }

        /* Card content */
        .card-content {
            padding: 24px;
        }

        .card-content h3 {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 16px;
            color: #1e293b;
        }

        .facility-details {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
        }

        .capacity {
            color: #64748b;
            font-size: 0.9rem;
        }

        .price {
            font-size: 1.2rem;
            font-weight: 600;
            color: #0f766e;
        }

        .rating-section {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 20px;
        }

        .rating-stars {
            color: #fbbf24;
            font-size: 1rem;
        }

        .rating-text {
            color: #64748b;
            font-size: 0.9rem;
        }

        .card-actions {
            display: flex;
            gap: 12px;
        }

        .btn-reserve, .btn-book {
            flex: 1;
            padding: 12px 16px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            text-align: center;
            transition: all 0.2s ease;
            border: none;
            cursor: pointer;
            font-size: 0.9rem;
        }

        .btn-reserve {
            background: #f1f5f9;
            color: #0f766e;
            border: 1px solid #e2e8f0;
        }

        .btn-reserve:hover {
            background: #e2e8f0;
            transform: translateY(-1px);
        }

        .btn-book {
            background: #0f766e;
            color: white;
        }

        .btn-book:hover {
            background: #134e4a;
            transform: translateY(-1px);
        }

        .btn-unavailable {
            flex: 1;
            padding: 12px 16px;
            border-radius: 8px;
            background: #f1f5f9;
            color: #94a3b8;
            border: 1px solid #e2e8f0;
            cursor: not-allowed;
            font-weight: 500;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #64748b;
        }

        .empty-state h3 {
            font-size: 1.3rem;
            margin-bottom: 8px;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .nav-container {
                flex-direction: column;
                height: auto;
                padding: 20px;
                gap: 20px;
            }

            .nav-menu {
                flex-wrap: wrap;
                gap: 20px;
                justify-content: center;
            }

            .welcome-section {
                padding: 140px 20px 40px;
            }

            .welcome-content h1 {
                font-size: 2rem;
            }

            .facilities-grid {
                grid-template-columns: 1fr;
            }

            .section-title {
                font-size: 1.5rem;
            }

            .card-actions {
                flex-direction: column;
            }

            .gallery-thumbnails {
                padding: 8px;
            }

            .thumbnail {
                width: 50px;
                height: 38px;
            }
        }

        /* Animations */
        .facility-card {
            animation: fadeInUp 0.6s ease-out;
        }

        .facility-card:nth-child(2) { animation-delay: 0.1s; }
        .facility-card:nth-child(3) { animation-delay: 0.2s; }
        .facility-card:nth-child(4) { animation-delay: 0.3s; }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="nav-container">
            <a href="#" class="logo">Bato Spring Resort</a>
            <nav class="nav-menu">
                <a href="#" class="nav-link">Fees</a>
                <a href="see_bookings.php" class="nav-link">Bookings</a>
                <a href="my_reservations.php" class="nav-link">My Reservations</a>
                <a href="rates.php" class="nav-link">Rates</a>
                <a href="contact.php" class="nav-link">Contact</a>
                <a href="aboutus.php" class="nav-link">About Us</a>
                <div class="resources-dropdown">
                    <button class="dropdown-toggle">
                        Facilities
                        <span class="dropdown-arrow">▼</span>
                    </button>
                    <div class="dropdown-menu">
                        <a href="cottage.php">Cottages</a>
                        <a href="room.php">Rooms</a>
                        <a href="table.php">Tables</a>
                        <a href="familyroom.php">Family Rooms</a>
                        <a href="aircondition.php">AC Rooms</a>
                    </div>
                </div>
            </nav>
        </div>
    </header>

    <!-- Welcome Section -->
    <section class="welcome-section">
        <div class="welcome-content">
            <h1>Welcome back, <?php echo htmlspecialchars($username); ?>!</h1>
            <p>Discover our beautiful facilities and book your perfect getaway at Bato Spring Resort. From cozy cottages to spacious family rooms, we have everything you need for a memorable stay.</p>
            <a href="logout.php" class="logout-btn">Sign Out</a>
        </div>
    </section>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Cottages Section -->
        <section class="section">
            <div class="section-header">
                <h2 class="section-title">Cottages</h2>
                <p class="section-subtitle">Perfect for day trips and small gatherings</p>
            </div>
            <div class="facilities-grid">
                <?php 
                $cottages = getResourcesByType($conn, 'Cottage');
                $cottageCards = renderResourceCards($cottages, 'Cottage');
                echo $cottageCards ? $cottageCards : '<div class="empty-state"><h3>No cottages available</h3><p>Please check back later</p></div>';
                ?>
            </div>
        </section>

        <!-- Rooms Section -->
        <section class="section">
            <div class="section-header">
                <h2 class="section-title">Standard Rooms</h2>
                <p class="section-subtitle">Comfortable overnight accommodation</p>
            </div>
            <div class="facilities-grid">
                <?php 
                $rooms = getResourcesByType($conn, 'Room');
                $roomCards = renderResourceCards($rooms, 'Room');
                echo $roomCards ? $roomCards : '<div class="empty-state"><h3>No rooms available</h3><p>Please check back later</p></div>';
                ?>
            </div>
        </section>

        <!-- Air Conditioned Rooms Section -->
        <section class="section">
            <div class="section-header">
                <h2 class="section-title">Air Conditioned Rooms</h2>
                <p class="section-subtitle">Premium comfort with climate control</p>
            </div>
            <div class="facilities-grid">
                <?php 
                $acRooms = getResourcesByType($conn, 'Aircondition');
                $acCards = renderResourceCards($acRooms, 'Aircondition');
                echo $acCards ? $acCards : '<div class="empty-state"><h3>No AC rooms available</h3><p>Please check back later</p></div>';
                ?>
            </div>
        </section>

        <!-- Family Rooms Section -->
        <section class="section">
            <div class="section-header">
                <h2 class="section-title">Family Rooms</h2>
                <p class="section-subtitle">Spacious accommodations for larger groups</p>
            </div>
            <div class="facilities-grid">
                <?php 
                $familyRooms = getResourcesByType($conn, 'Family Room');
                $familyCards = renderResourceCards($familyRooms, 'Family Room');
                echo $familyCards ? $familyCards : '<div class="empty-state"><h3>No family rooms available</h3><p>Please check back later</p></div>';
                ?>
            </div>
        </section>

        <!-- Tables Section -->
        <section class="section">
            <div class="section-header">
                <h2 class="section-title">Tables</h2>
                <p class="section-subtitle">Reserve your dining spot</p>
            </div>
            <div class="facilities-grid">
                <?php 
                $tables = getResourcesByType($conn, 'Table');
                $tableCards = renderResourceCards($tables, 'Table');
                echo $tableCards ? $tableCards : '<div class="empty-state"><h3>No tables available</h3><p>Please check back later</p></div>';
                ?>
            </div>
        </section>
    </main>

    <!-- Photo Modal for Full View -->
    <div id="photoModal" class="photo-modal" onclick="closePhotoModal()">
        <span class="modal-close" onclick="closePhotoModal()">&times;</span>
        <img class="modal-image" id="modalImage" src="" alt="Full size photo">
    </div>

    <script>
        // Enhanced photo gallery functionality
        document.addEventListener('DOMContentLoaded', function() {
            // Dropdown functionality
            const dropdown = document.querySelector('.resources-dropdown');
            const toggle = document.querySelector('.dropdown-toggle');
            
            toggle.addEventListener('click', function(e) {
                e.stopPropagation();
                dropdown.classList.toggle('active');
            });
            
            document.addEventListener('click', function() {
                dropdown.classList.remove('active');
            });
            
            dropdown.addEventListener('click', function(e) {
                e.stopPropagation();
            });

            // Photo gallery functionality
            const facilityCards = document.querySelectorAll('.facility-card');
            
            facilityCards.forEach(card => {
                const mainImages = card.querySelectorAll('.main-image');
                const thumbnails = card.querySelectorAll('.thumbnail');
                const prevBtn = card.querySelector('.prev-btn');
                const nextBtn = card.querySelector('.next-btn');
                let currentIndex = 0;

                // Function to show image at specific index
                function showImage(index) {
                    // Hide all main images
                    mainImages.forEach(img => img.classList.remove('active'));
                    thumbnails.forEach(thumb => thumb.classList.remove('active'));
                    
                    // Show current image and thumbnail
                    if (mainImages[index]) {
                        mainImages[index].classList.add('active');
                    }
                    if (thumbnails[index]) {
                        thumbnails[index].classList.add('active');
                    }
                    
                    currentIndex = index;
                }

                // Thumbnail click handlers
                thumbnails.forEach((thumbnail, index) => {
                    thumbnail.addEventListener('click', () => {
                        showImage(index);
                    });
                });

                // Navigation arrow handlers
                if (prevBtn) {
                    prevBtn.addEventListener('click', (e) => {
                        e.preventDefault();
                        const newIndex = currentIndex > 0 ? currentIndex - 1 : mainImages.length - 1;
                        showImage(newIndex);
                    });
                }

                if (nextBtn) {
                    nextBtn.addEventListener('click', (e) => {
                        e.preventDefault();
                        const newIndex = currentIndex < mainImages.length - 1 ? currentIndex + 1 : 0;
                        showImage(newIndex);
                    });
                }
            });
        });

        // Photo modal functions
        function openPhotoModal(imageSrc) {
            const modal = document.getElementById('photoModal');
            const modalImage = document.getElementById('modalImage');
            modal.classList.add('active');
            modalImage.src = imageSrc;
            document.body.style.overflow = 'hidden';
        }

        function closePhotoModal() {
            const modal = document.getElementById('photoModal');
            modal.classList.remove('active');
            document.body.style.overflow = 'auto';
        }

        // Close modal on ESC key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closePhotoModal();
            }
        });
    </script>
</body>
</html>