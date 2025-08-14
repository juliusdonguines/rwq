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
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.08);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 100;
            backdrop-filter: blur(20px);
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
            border-radius: 12px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.12);
            border: 1px solid #e2e8f0;
            padding: 8px 0;
            margin-top: 8px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all 0.3s ease;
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
            transition: all 0.2s ease;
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
            position: relative;
            overflow: hidden;
        }

        .welcome-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 300"><path d="M0,288L48,272C96,256,192,224,288,197.3C384,171,480,149,576,165.3C672,181,768,235,864,250.7C960,267,1056,245,1152,250.7C1248,256,1344,288,1392,304L1440,320L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z" fill="rgba(255,255,255,0.1)"/></svg>') center/cover;
        }

        .welcome-content {
            position: relative;
            z-index: 1;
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
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: all 0.3s ease;
            display: inline-block;
            backdrop-filter: blur(10px);
        }

        .logout-btn:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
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
            text-align: center;
        }

        .section-title {
            font-size: 2.2rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 8px;
            background: linear-gradient(135deg, #0f766e, #134e4a);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .section-subtitle {
            color: #64748b;
            font-size: 1.1rem;
            font-weight: 400;
        }

        /* Enhanced Facility Cards */
        .facilities-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 30px;
        }

        .facility-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid #f1f5f9;
            position: relative;
        }

        .facility-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(15, 118, 110, 0.02), rgba(19, 78, 74, 0.02));
            opacity: 0;
            transition: opacity 0.3s ease;
            z-index: 1;
        }

        .facility-card:hover::before {
            opacity: 1;
        }

        .facility-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.15);
        }

        .facility-card.unavailable {
            opacity: 0.7;
            filter: grayscale(0.3);
        }

        /* Enhanced Card Image */
        .card-image {
            position: relative;
            height: 280px;
            overflow: hidden;
            background: linear-gradient(135deg, #f1f5f9, #e2e8f0);
        }

        .card-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
            filter: brightness(0.95);
        }

        .facility-card:hover .card-image img {
            transform: scale(1.08);
            filter: brightness(1);
        }

        .image-count {
            position: absolute;
            top: 16px;
            right: 16px;
            background: linear-gradient(135deg, rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.5));
            color: white;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            z-index: 2;
        }

        .unavailable-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.5));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 1.1rem;
            backdrop-filter: blur(5px);
            z-index: 3;
        }

        /* Enhanced Card Content */
        .card-content {
            padding: 28px;
            position: relative;
            z-index: 2;
        }

        .card-content h3 {
            font-size: 1.4rem;
            font-weight: 600;
            margin-bottom: 16px;
            color: #1e293b;
        }

        .facility-details {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding: 12px 0;
            border-bottom: 1px solid #f1f5f9;
        }

        .capacity {
            color: #64748b;
            font-size: 0.9rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .capacity::before {
            content: '👥';
            font-size: 0.8rem;
        }

        .price {
            font-size: 1.3rem;
            font-weight: 700;
            color: #0f766e;
            background: linear-gradient(135deg, #0f766e, #134e4a);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .rating-section {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 24px;
            padding: 8px 0;
        }

        .rating-stars {
            color: #fbbf24;
            font-size: 1.1rem;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
        }

        .rating-text {
            color: #64748b;
            font-size: 0.9rem;
            font-weight: 500;
        }

        /* Enhanced Card Actions */
        .card-actions {
            display: flex;
            gap: 12px;
        }

        .btn-reserve, .btn-book {
            flex: 1;
            padding: 14px 20px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            text-align: center;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border: none;
            cursor: pointer;
            font-size: 0.9rem;
            position: relative;
            overflow: hidden;
        }

        .btn-reserve {
            background: linear-gradient(135deg, #f8fafc, #f1f5f9);
            color: #0f766e;
            border: 2px solid #e2e8f0;
        }

        .btn-reserve:hover {
            background: linear-gradient(135deg, #f1f5f9, #e2e8f0);
            border-color: #0f766e;
            transform: translateY(-2px);
        }

        .btn-book {
            background: linear-gradient(135deg, #0f766e, #134e4a);
            color: white;
            border: 2px solid transparent;
        }

        .btn-book:hover {
            background: linear-gradient(135deg, #134e4a, #0f766e);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(15, 118, 110, 0.3);
        }

        .btn-unavailable {
            flex: 1;
            padding: 14px 20px;
            border-radius: 12px;
            background: linear-gradient(135deg, #f8fafc, #f1f5f9);
            color: #94a3b8;
            border: 2px solid #e2e8f0;
            cursor: not-allowed;
            font-weight: 600;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 80px 20px;
            color: #64748b;
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        }

        .empty-state h3 {
            font-size: 1.4rem;
            margin-bottom: 12px;
            color: #1e293b;
        }

        .empty-state p {
            font-size: 1rem;
            opacity: 0.8;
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
                gap: 20px;
            }

            .section-title {
                font-size: 1.8rem;
            }

            .card-actions {
                flex-direction: column;
            }

            .card-image {
                height: 240px;
            }

            .card-content {
                padding: 20px;
            }
        }

        /* Subtle animations */
        .facility-card {
            animation: fadeInUp 0.8s ease-out;
        }

        .facility-card:nth-child(2) { animation-delay: 0.1s; }
        .facility-card:nth-child(3) { animation-delay: 0.2s; }
        .facility-card:nth-child(4) { animation-delay: 0.3s; }
        .facility-card:nth-child(5) { animation-delay: 0.4s; }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Loading state for images */
        .card-image img {
            background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
            background-size: 200% 100%;
            animation: loading 1.5s infinite;
        }

        @keyframes loading {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }

        .card-image img[src] {
            animation: none;
            background: none;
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
            <h1>Welcome back, John!</h1>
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
                <!-- Sample Cottage Cards -->
                <div class="facility-card">
                    <div class="card-image">
                        <img src="https://images.unsplash.com/photo-1564013799919-ab600027ffc6?w=400&h=300&fit=crop" alt="Deluxe Cottage">
                        <div class="image-count">5 photos</div>
                    </div>
                    <div class="card-content">
                        <h3>Deluxe Cottage</h3>
                        <div class="facility-details">
                            <span class="capacity">Up to 8 guests</span>
                            <span class="price">₱2,500</span>
                        </div>
                        <div class="rating-section">
                            <span class="rating-stars">★★★★☆</span>
                            <span class="rating-text">4.2 (18 reviews)</span>
                        </div>
                        <div class="card-actions">
                            <a href="#" class="btn-reserve">Reserve Now</a>
                            <a href="#" class="btn-book">Book Instantly</a>
                        </div>
                    </div>
                </div>

                <div class="facility-card">
                    <div class="card-image">
                        <img src="https://images.unsplash.com/photo-1502672260266-1c1ef2d93688?w=400&h=300&fit=crop" alt="Family Cottage">
                        <div class="image-count">3 photos</div>
                    </div>
                    <div class="card-content">
                        <h3>Family Cottage</h3>
                        <div class="facility-details">
                            <span class="capacity">Up to 6 guests</span>
                            <span class="price">₱2,000</span>
                        </div>
                        <div class="rating-section">
                            <span class="rating-stars">★★★★★</span>
                            <span class="rating-text">4.8 (24 reviews)</span>
                        </div>
                        <div class="card-actions">
                            <a href="#" class="btn-reserve">Reserve Now</a>
                            <a href="#" class="btn-book">Book Instantly</a>
                        </div>
                    </div>
                </div>

                <div class="facility-card unavailable">
                    <div class="card-image">
                        <img src="https://images.unsplash.com/photo-1571003123894-1f0594d2b5d9?w=400&h=300&fit=crop" alt="Premium Cottage">
                        <div class="unavailable-overlay">Currently Unavailable</div>
                        <div class="image-count">7 photos</div>
                    </div>
                    <div class="card-content">
                        <h3>Premium Cottage</h3>
                        <div class="facility-details">
                            <span class="capacity">Up to 10 guests</span>
                            <span class="price">₱3,000</span>
                        </div>
                        <div class="rating-section">
                            <span class="rating-stars">★★★★☆</span>
                            <span class="rating-text">4.5 (12 reviews)</span>
                        </div>
                        <div class="card-actions">
                            <button class="btn-unavailable" disabled>Unavailable</button>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Rooms Section -->
        <section class="section">
            <div class="section-header">
                <h2 class="section-title">Standard Rooms</h2>
                <p class="section-subtitle">Comfortable overnight accommodation</p>
            </div>
            <div class="facilities-grid">
                <div class="facility-card">
                    <div class="card-image">
                    <img src="images/deluxe-cottage.jpg" alt="Deluxe Cottage">
                        <div class="image-count">4 photos</div>
                    </div>
                    <div class="card-content">
                        <h3>Standard Room</h3>
                        <div class="facility-details">
                            <span class="capacity">Up to 4 guests</span>
                            <span class="price">₱1,800</span>
                        </div>
                        <div class="rating-section">
                            <span class="rating-stars">★★★★☆</span>
                            <span class="rating-text">4.1 (31 reviews)</span>
                        </div>
                        <div class="card-actions">
                            <a href="#" class="btn-reserve">Reserve Now</a>
                            <a href="#" class="btn-book">Book Instantly</a>
                        </div>
                    </div>
                </div>

                <div class="facility-card">
                    <div class="card-image">
                        <img src="https://images.unsplash.com/photo-1618773928121-c32242e63f39?w=400&h=300&fit=crop" alt="Deluxe Room">
                        <div class="image-count">6 photos</div>
                    </div>
                    <div class="card-content">
                        <h3>Deluxe Room</h3>
                        <div class="facility-details">
                            <span class="capacity">Up to 6 guests</span>
                            <span class="price">₱2,200</span>
                        </div>
                        <div class="rating-section">
                            <span class="rating-stars">★★★★★</span>
                            <span class="rating-text">4.7 (19 reviews)</span>
                        </div>
                        <div class="card-actions">
                            <a href="#" class="btn-reserve">Reserve Now</a>
                            <a href="#" class="btn-book">Book Instantly</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Air Conditioned Rooms Section -->
        <section class="section">
            <div class="section-header">
                <h2 class="section-title">Air Conditioned Rooms</h2>
                <p class="section-subtitle">Premium comfort with climate control</p>
            </div>
            <div class="facilities-grid">
                <div class="facility-card">
                    <div class="card-image">
                        <img src="https://images.unsplash.com/photo-1631049307264-da0ec9d70304?w=400&h=300&fit=crop" alt="AC Room">
                        <div class="image-count">8 photos</div>
                    </div>
                    <div class="card-content">
                        <h3>AC Room Premium</h3>
                        <div class="facility-details">
                            <span class="capacity">Up to 4 guests</span>
                            <span class="price">₱2,800</span>
                        </div>
                        <div class="rating-section">
                            <span class="rating-stars">★★★★★</span>
                            <span class="rating-text">4.9 (27 reviews)</span>
                        </div>
                        <div class="card-actions">
                            <a href="#" class="btn-reserve">Reserve Now</a>
                            <a href="#" class="btn-book">Book Instantly</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Family Rooms Section -->
        <section class="section">
            <div class="section-header">
                <h2 class="section-title">Family Rooms</h2>
                <p class="section-subtitle">Spacious accommodations for larger groups</p>
            </div>
            <div class="facilities-grid">
                <div class="facility-card">
                    <div class="card-image">
                        <img src="https://images.unsplash.com/photo-1586023492125-27b2c045efd7?w=400&h=300&fit=crop" alt="Family Room">
                        <div class="image-count">9 photos</div>
                    </div>
                    <div class="card-content">
                        <h3>Family Suite</h3>
                        <div class="facility-details">
                            <span class="capacity">Up to 12 guests</span>
                            <span class="price">₱4,500</span>
                        </div>
                        <div class="rating-section">
                            <span class="rating-stars">★★★★★</span>
                            <span class="rating-text">4.6 (15 reviews)</span>
                        </div>
                        <div class="card-actions">
                            <a href="#" class="btn-reserve">Reserve Now</a>
                            <a href="#" class="btn-book">Book Instantly</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Tables Section -->
        <section class="section">
            <div class="section-header">
                <h2 class="section-title">Tables</h2>
                <p class="section-subtitle">Reserve your dining spot</p>
            </div>
            <div class="facilities-grid">
                <div class="facility-card">
                    <div class="card-image">
                        <img src="https://images.unsplash.com/photo-1555396273-367ea4eb4db5?w=400&h=300&fit=crop" alt="Dining Table">
                        <div class="image-count">3 photos</div>
                    </div>
                    <div class="card-content">
                        <h3>Poolside Table</h3>
                        <div class="facility-details">
                            <span class="capacity">Up to 8 guests</span>
                            <span class="price">₱800</span>
                        </div>
                        <div class="rating-section">
                            <span class="rating-stars">★★★★☆</span>
                            <span class="rating-text">4.3 (22 reviews)</span>
                        </div>
                        <div class="card-actions">
                            <a href="#" class="btn-reserve">Reserve Now</a>
                            <a href="#" class="btn-book">Book Instantly</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <script>
        // Dropdown functionality
        document.addEventListener('DOMContentLoaded', function() {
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

          // Image loading optimization
          const images = document.querySelectorAll('.card-image img');
            
            images.forEach(img => {
                img.addEventListener('load', function() {
                    this.style.opacity = '1';
                    this.style.animation = 'none';
                });
                
                img.addEventListener('error', function() {
                    this.src = 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDAwIiBoZWlnaHQ9IjMwMCIgdmlld0JveD0iMCAwIDQwMCAzMDAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSI0MDAiIGhlaWdodD0iMzAwIiBmaWxsPSIjZjFmNWY5Ii8+CjxwYXRoIGQ9Ik0xNzUgMTI1TDIyNSAxNzVIMTI1TDE3NSAxMjVaIiBmaWxsPSIjZTJlOGYwIi8+CjxjaXJjbGUgY3g9IjE1MCIgY3k9IjEwMCIgcj0iMTAiIGZpbGw9IiNlMmU4ZjAiLz4KPC9zdmc+';
                    this.style.animation = 'none';
                });
            });

            // Smooth scrolling for navigation links
            const navLinks = document.querySelectorAll('.nav-link');
            navLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    const href = this.getAttribute('href');
                    if (href.startsWith('#')) {
                        e.preventDefault();
                        const target = document.querySelector(href);
                        if (target) {
                            target.scrollIntoView({
                                behavior: 'smooth',
                                block: 'start'
                            });
                        }
                    }
                });
            });

            // Intersection Observer for animations
            const observerOptions = {
                threshold: 0.1,
                rootMargin: '0px 0px -50px 0px'
            };

            const observer = new IntersectionObserver(function(entries) {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }
                });
            }, observerOptions);

            // Observe all facility cards
            const facilityCards = document.querySelectorAll('.facility-card');
            facilityCards.forEach(card => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(30px)';
                card.style.transition = 'all 0.8s ease-out';
                observer.observe(card);
            });

            // Button click effects
            const buttons = document.querySelectorAll('.btn-reserve, .btn-book');
            buttons.forEach(button => {
                button.addEventListener('click', function(e) {
                    e.preventDefault();
                    
                    // Create ripple effect
                    const ripple = document.createElement('span');
                    const rect = this.getBoundingClientRect();
                    const size = Math.max(rect.width, rect.height);
                    const x = e.clientX - rect.left - size / 2;
                    const y = e.clientY - rect.top - size / 2;
                    
                    ripple.style.width = ripple.style.height = size + 'px';
                    ripple.style.left = x + 'px';
                    ripple.style.top = y + 'px';
                    ripple.style.position = 'absolute';
                    ripple.style.borderRadius = '50%';
                    ripple.style.backgroundColor = 'rgba(255, 255, 255, 0.6)';
                    ripple.style.pointerEvents = 'none';
                    ripple.style.animation = 'ripple 0.6s linear';
                    
                    this.appendChild(ripple);
                    
                    setTimeout(() => {
                        ripple.remove();
                    }, 600);
                    
                    // Simulate booking action
                    const originalText = this.textContent;
                    this.textContent = 'Processing...';
                    this.style.opacity = '0.7';
                    
                    setTimeout(() => {
                        this.textContent = originalText;
                        this.style.opacity = '1';
                        
                        // Show success message
                        showNotification('Booking request submitted successfully!', 'success');
                    }, 1500);
                });
            });

            // Notification system
            function showNotification(message, type = 'info') {
                const notification = document.createElement('div');
                notification.className = `notification notification-${type}`;
                notification.textContent = message;
                
                // Style the notification
                notification.style.cssText = `
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    background: ${type === 'success' ? '#10b981' : '#3b82f6'};
                    color: white;
                    padding: 16px 24px;
                    border-radius: 12px;
                    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
                    z-index: 1000;
                    transform: translateX(400px);
                    transition: transform 0.3s ease;
                    font-weight: 500;
                `;
                
                document.body.appendChild(notification);
                
                // Animate in
                setTimeout(() => {
                    notification.style.transform = 'translateX(0)';
                }, 100);
                
                // Remove after 3 seconds
                setTimeout(() => {
                    notification.style.transform = 'translateX(400px)';
                    setTimeout(() => {
                        notification.remove();
                    }, 300);
                }, 3000);
            }

            // Search functionality
            function createSearchBar() {
                const searchContainer = document.createElement('div');
                searchContainer.className = 'search-container';
                searchContainer.innerHTML = `
                    <input type="text" id="facility-search" placeholder="Search facilities..." />
                    <button id="search-btn">🔍</button>
                `;
                
                searchContainer.style.cssText = `
                    display: flex;
                    gap: 10px;
                    margin-bottom: 30px;
                    max-width: 500px;
                    margin-left: auto;
                    margin-right: auto;
                `;
                
                const searchInput = searchContainer.querySelector('#facility-search');
                searchInput.style.cssText = `
                    flex: 1;
                    padding: 12px 16px;
                    border: 2px solid #e2e8f0;
                    border-radius: 12px;
                    font-size: 16px;
                    transition: border-color 0.3s ease;
                `;
                
                const searchBtn = searchContainer.querySelector('#search-btn');
                searchBtn.style.cssText = `
                    padding: 12px 16px;
                    background: #0f766e;
                    color: white;
                    border: none;
                    border-radius: 12px;
                    cursor: pointer;
                    transition: background 0.3s ease;
                `;
                
                // Add search functionality
                searchInput.addEventListener('input', function() {
                    filterFacilities(this.value);
                });
                
                searchInput.addEventListener('focus', function() {
                    this.style.borderColor = '#0f766e';
                });
                
                searchInput.addEventListener('blur', function() {
                    this.style.borderColor = '#e2e8f0';
                });
                
                searchBtn.addEventListener('click', function() {
                    filterFacilities(searchInput.value);
                });
                
                // Insert search bar before the first section
                const firstSection = document.querySelector('.section');
                firstSection.parentNode.insertBefore(searchContainer, firstSection);
            }

            function filterFacilities(searchTerm) {
                const cards = document.querySelectorAll('.facility-card');
                const sections = document.querySelectorAll('.section');
                
                cards.forEach(card => {
                    const title = card.querySelector('h3').textContent.toLowerCase();
                    const capacity = card.querySelector('.capacity').textContent.toLowerCase();
                    const price = card.querySelector('.price').textContent.toLowerCase();
                    
                    const isVisible = title.includes(searchTerm.toLowerCase()) ||
                                    capacity.includes(searchTerm.toLowerCase()) ||
                                    price.includes(searchTerm.toLowerCase());
                    
                    card.style.display = isVisible ? 'block' : 'none';
                });
                
                // Hide sections with no visible cards
                sections.forEach(section => {
                    const visibleCards = section.querySelectorAll('.facility-card[style*="display: block"], .facility-card:not([style*="display: none"])');
                    section.style.display = visibleCards.length > 0 ? 'block' : 'none';
                });
            }

            // Initialize search
            createSearchBar();

            // Lazy loading for images
            const imageObserver = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const img = entry.target;
                        img.src = img.dataset.src || img.src;
                        img.classList.add('loaded');
                        imageObserver.unobserve(img);
                    }
                });
            });

            images.forEach(img => {
                imageObserver.observe(img);
            });

            // Add keyboard navigation
            document.addEventListener('keydown', function(e) {
                if (e.key === '/') {
                    e.preventDefault();
                    document.getElementById('facility-search').focus();
                }
                
                if (e.key === 'Escape') {
                    document.getElementById('facility-search').blur();
                    document.querySelector('.resources-dropdown').classList.remove('active');
                }
            });

            // Performance optimization: Debounce scroll events
            let ticking = false;
            
            function updateOnScroll() {
                // Add scroll-based animations or effects here
                ticking = false;
            }
            
            function requestTick() {
                if (!ticking) {
                    requestAnimationFrame(updateOnScroll);
                    ticking = true;
                }
            }
            
            window.addEventListener('scroll', requestTick);
        });

        // Add CSS animations for ripple effect
        const style = document.createElement('style');
        style.textContent = `
            @keyframes ripple {
                0% {
                    transform: scale(0);
                    opacity: 1;
                }
                100% {
                    transform: scale(2);
                    opacity: 0;
                }
            }
            
            .btn-reserve, .btn-book {
                overflow: hidden;
                position: relative;
            }
            
            .facility-card img.loaded {
                animation: fadeIn 0.5s ease-in-out;
            }
            
            @keyframes fadeIn {
                from { opacity: 0; }
                to { opacity: 1; }
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>