<?php
session_start();
require 'includes/db.php';

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $isLoggedIn ? $_SESSION['name'] : '';
$userRole = $isLoggedIn ? $_SESSION['role'] : '';

// Initialize alert message
$alertMessage = '';
$alertClass = '';
if (isset($_SESSION['success'])) {
    $alertMessage = $_SESSION['success'];
    $alertClass = 'success';
    unset($_SESSION['success']);
} elseif (isset($_SESSION['error'])) {
    $alertMessage = $_SESSION['error'];
    $alertClass = 'error';
    unset($_SESSION['error']);
}

// Handle search form submission
$departure = '';
$destination = '';
$travelDate = '';
$buses = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['search'])) {
    $departure = trim($_POST['departure'] ?? '');
    $destination = trim($_POST['destination'] ?? '');
    $travelDate = trim($_POST['travel-date'] ?? '');
    
    // Basic validation
    if (empty($departure) || empty($destination) || empty($travelDate)) {
        $errors[] = "All fields are required";
    } else {
        // Search buses in database
        try {
            $stmt = $pdo->prepare("
                SELECT b.*, r.fare, r.duration, o.name AS operator_name 
                FROM buses b
                JOIN routes r ON b.route_id = r.route_id
                JOIN operators o ON b.operator_id = o.operator_id
                WHERE r.departure_city = ? AND r.destination_city = ? AND b.departure_date = ?
            ");
            $stmt->execute([$departure, $destination, $travelDate]);
            $buses = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (empty($buses)) {
                $alertMessage = "No buses found for your search criteria";
                $alertClass = "error";
            }
        } catch (PDOException $e) {
            $alertMessage = "Database error: " . $e->getMessage();
            $alertClass = "error";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bus Search Results - SmartBus</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Base Styles */
        :root {
            --primary: #4361ee;
            --primary-dark: #3a56e4;
            --secondary: #f72585;
            --accent: #4cc9f0;
            --dark: #2b2d42;
            --light: #f8f9fa;
            --gray: #8d99ae;
            --success: #4ade80;
            --warning: #f59e0b;
            --danger: #ef4444;
            --card-shadow: 0 10px 25px rgba(0,0,0,0.05);
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #f0f4ff, #e6f0ff);
            color: var(--dark);
            line-height: 1.6;
            position: relative;
        }

        /* Navbar Styles */
        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.2rem 2rem;
            background: linear-gradient(to right, var(--primary), var(--primary-dark));
            color: white;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.8rem;
            font-weight: bold;
            color: white;
        }

        .logo i {
            color: var(--accent);
        }

        .nav-links {
            display: flex;
            gap: 1.5rem;
            align-items: center;
        }

        .nav-links a {
            color: white;
            padding: 0.5rem 1rem;
            transition: var(--transition);
            border-radius: 5px;
        }

        .nav-links a:hover {
            background-color: rgba(255, 255, 255, 0.1);
            transform: translateY(-2px);
        }

        .dropdown {
            position: relative;
        }

        .dropdown-content {
            display: none;
            position: absolute;
            background-color: white;
            min-width: 200px;
            box-shadow: var(--card-shadow);
            z-index: 1;
            border-radius: 10px;
            overflow: hidden;
            animation: fadeIn 0.3s ease-out;
        }

        .dropdown-content a {
            color: var(--dark);
            padding: 12px 16px;
            text-decoration: none;
            display: block;
            transition: var(--transition);
        }

        .dropdown-content a:hover {
            background-color: var(--primary);
            color: white;
            padding-left: 20px;
        }

        .dropdown:hover .dropdown-content {
            display: block;
        }

        .auth-links {
            display: flex;
            gap: 1rem;
        }

        .auth-btn {
            padding: 0.5rem 1.5rem;
            border-radius: 30px;
            font-weight: 600;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .login-btn {
            color: var(--primary);
            background-color: white;
        }

        .login-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(255, 255, 255, 0.2);
        }

        .register-btn {
            color: white;
            background-color: transparent;
            border: 2px solid white;
        }

        .register-btn:hover {
            background-color: rgba(255, 255, 255, 0.1);
            transform: translateY(-3px);
        }

        .user-badge {
            background: rgba(255, 255, 255, 0.15);
            padding: 0.5rem 1.2rem;
            border-radius: 30px;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: var(--transition);
        }

        .user-badge:hover {
            background: rgba(255, 255, 255, 0.25);
            transform: translateY(-3px);
        }

        /* Alert Styles */
        .alert {
            position: fixed;
            top: 90px;
            right: 20px;
            padding: 15px 25px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            z-index: 1000;
            opacity: 0;
            transform: translateY(-20px);
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .alert.show {
            opacity: 1;
            transform: translateY(0);
        }

        .alert.success {
            background-color: rgba(212, 237, 218, 0.95);
            color: #155724;
            border-left: 5px solid #28a745;
        }

        .alert.error {
            background-color: rgba(248, 215, 218, 0.95);
            color: #721c24;
            border-left: 5px solid #dc3545;
        }

        .alert-close {
            margin-left: 15px;
            cursor: pointer;
            font-weight: bold;
            font-size: 1.2rem;
        }

        /* Search Form */
        .search-container {
            max-width: 900px;
            width: 100%;
            margin: 2rem auto;
            background: rgba(255, 255, 255, 0.95);
            padding: 2.5rem;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            position: relative;
            z-index: 1;
        }

        .search-form {
            display: flex;
            gap: 1.2rem;
            align-items: center;
            flex-wrap: wrap;
            justify-content: center;
        }

        .search-group {
            flex: 1;
            min-width: 200px;
            position: relative;
        }

        .search-group label {
            display: block;
            margin-bottom: 0.8rem;
            font-weight: 500;
            color: var(--dark);
            text-align: left;
        }

        .search-input {
            width: 100%;
            padding: 1.1rem 1.5rem;
            border: 2px solid #ddd;
            border-radius: 10px;
            font-size: 1.05rem;
            transition: var(--transition);
            background: #f8f9fa;
        }

        .search-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.2);
        }

        .arrow-icon {
            font-size: 1.8rem;
            color: var(--primary);
            margin-top: 1.8rem;
        }

        .date-group {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
        }

        .search-btn {
            padding: 1.1rem 2.2rem;
            background: linear-gradient(to right, var(--primary), var(--primary-dark));
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1.05rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            box-shadow: 0 4px 15px rgba(67, 97, 238, 0.3);
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 1.8rem;
        }

        .search-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(67, 97, 238, 0.4);
        }

        /* Results Section */
        .results-container {
            max-width: 1200px;
            margin: 3rem auto;
            padding: 2rem;
            background: white;
            border-radius: 15px;
            box-shadow: var(--card-shadow);
        }
        
        .results-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .results-title {
            font-size: 2rem;
            color: var(--primary);
            margin-bottom: 1rem;
        }
        
        .search-info {
            color: var(--gray);
            font-size: 1.1rem;
        }
        
        .buses-list {
            width: 100%;
            border-collapse: collapse;
            margin-top: 2rem;
        }
        
        .buses-list th, .buses-list td {
            padding: 1.2rem;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .buses-list th {
            background-color: #f8fafc;
            color: var(--dark);
            font-weight: 600;
        }
        
        .buses-list tr:hover {
            background-color: #f8fafc;
        }
        
        .bus-operator {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .bus-operator img {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            object-fit: cover;
        }
        
        .bus-details {
            display: flex;
            flex-direction: column;
        }
        
        .bus-name {
            font-weight: 600;
            font-size: 1.1rem;
        }
        
        .bus-type {
            color: var(--gray);
            font-size: 0.9rem;
        }
        
        .departure-arrival {
            display: flex;
            flex-direction: column;
        }
        
        .departure-time, .arrival-time {
            font-weight: 600;
            font-size: 1.1rem;
        }
        
        .duration {
            color: var(--gray);
            font-size: 0.9rem;
        }
        
        .seats-available {
            text-align: center;
            font-weight: 600;
        }
        
        .available {
            color: var(--success);
        }
        
        .limited {
            color: var(--warning);
        }
        
        .full {
            color: var(--danger);
        }
        
        .fare {
            font-weight: 600;
            color: var(--primary);
            font-size: 1.2rem;
        }
        
        .book-btn {
            padding: 0.7rem 1.5rem;
            background: linear-gradient(to right, var(--primary), var(--primary-dark));
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
        }
        
        .book-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 15px rgba(67, 97, 238, 0.3);
        }
        
        .book-btn:disabled {
            background: var(--gray);
            cursor: not-allowed;
        }
        
        .no-results {
            text-align: center;
            padding: 2rem;
            color: var(--gray);
        }
        
        .no-results i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #cbd5e1;
        }
        
        .back-to-search {
            display: inline-block;
            margin-top: 1rem;
            color: var(--primary);
            font-weight: 600;
            text-decoration: none;
        }
        
        .back-to-search:hover {
            text-decoration: underline;
        }

        /* Footer */
        footer {
            background: linear-gradient(to right, var(--primary), var(--primary-dark));
            color: white;
            padding: 4rem 2rem 2rem;
            margin-top: 4rem;
        }

        .footer-content {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 3rem;
        }

        .footer-column h3 {
            color: white;
            margin-bottom: 1.8rem;
            font-size: 1.4rem;
            position: relative;
            padding-bottom: 0.8rem;
        }

        .footer-column h3::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 50px;
            height: 3px;
            background: var(--accent);
            border-radius: 2px;
        }

        .footer-column p {
            color: rgba(255, 255, 255, 0.85);
            margin-bottom: 1.5rem;
            line-height: 1.7;
        }

        .footer-column a {
            color: rgba(255, 255, 255, 0.85);
            display: block;
            margin-bottom: 0.8rem;
            transition: var(--transition);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .footer-column a:hover {
            color: white;
            transform: translateX(5px);
        }

        .social-links {
            display: flex;
            gap: 1.2rem;
            margin-top: 1.5rem;
        }

        .social-links a {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.15);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            transition: var(--transition);
            margin-bottom: 0;
        }

        .social-links a:hover {
            background: white;
            color: var(--primary);
            transform: translateY(-5px);
        }

        .copyright {
            text-align: center;
            padding-top: 2.5rem;
            margin-top: 3rem;
            border-top: 1px solid rgba(255, 255, 255, 0.15);
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.95rem;
        }

        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .fade-in {
            animation: fadeIn 0.6s ease-out forwards;
        }

        /* Responsive Styles */
        @media (max-width: 992px) {
            .search-form {
                flex-direction: column;
                align-items: stretch;
            }
            
            .arrow-icon {
                transform: rotate(90deg);
                margin: 0.5rem 0;
                align-self: center;
            }
            
            .buses-list {
                display: block;
                overflow-x: auto;
            }
        }

        @media (max-width: 768px) {
            .navbar {
                flex-direction: column;
                padding: 1.2rem;
                gap: 1.2rem;
            }

            .nav-links {
                flex-wrap: wrap;
                justify-content: center;
            }

            .dropdown-content {
                position: static;
                box-shadow: none;
                width: 100%;
                margin-top: 0.5rem;
            }
            
            .buses-list th, .buses-list td {
                padding: 0.8rem;
            }
            
            .results-container {
                padding: 1rem;
            }
            
            .footer-content {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Alert Message -->
    <?php if ($alertMessage): ?>
    <div class="alert <?= $alertClass ?>">
        <i class="fas <?= $alertClass === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?>"></i>
        <?= $alertMessage ?>
        <span class="alert-close" onclick="this.parentElement.style.opacity='0'">&times;</span>
    </div>
    <?php endif; ?>

    <!-- Navbar -->
    <nav class="navbar">
        <a href="index.php" class="logo">
            <i class="fas fa-bus"></i>
            <span>SmartBus</span>
        </a>
        
        <div class="nav-links">
            <a href="index.php#home"><i class="fas fa-home"></i> Home</a>
            <a href="index.php#contact"><i class="fas fa-envelope"></i> Contact</a>
            <a href="index.php#faq"><i class="fas fa-question-circle"></i> FAQ</a>
            
            <div class="dropdown">
                <a href="javascript:void(0)"><i class="fas fa-ticket-alt"></i> Manage Tickets <i class="fas fa-chevron-down"></i></a>
                <div class="dropdown-content">
                    <a href="print_ticket.php"><i class="fas fa-print"></i> Print Ticket</a>
                    <a href="cancel_ticket.php"><i class="fas fa-times-circle"></i> Cancel Ticket</a>
                    <a href="track_ticket.php"><i class="fas fa-map-marker-alt"></i> Track Ticket</a>
                </div>
            </div>
            
            <a href="reservation.php"><i class="fas fa-calendar-check"></i> Reservation</a>
            <a href="tour.php"><i class="fas fa-map-marked-alt"></i> Tour Packages</a>
        </div>
        
        <div class="auth-links">
            <?php if (!$isLoggedIn): ?>
                <a href="login.php" class="auth-btn login-btn"><i class="fas fa-sign-in-alt"></i> Login</a>
                <a href="register.php" class="auth-btn register-btn"><i class="fas fa-user-plus"></i> Register</a>
            <?php else: ?>
                <a href="<?= $userRole === 'admin' ? 'admin_dashboard.php' : 'user_dashboard.php' ?>" class="user-badge">
                    <i class="fas fa-user-circle"></i>
                    <span><?= $userName ?></span>
                </a>
            <?php endif; ?>
        </div>
    </nav>

    <!-- Search Form -->
    <div class="search-container fade-in">
        <form id="searchForm" class="search-form" method="POST" action="">
            <div class="search-group">
                <label for="departure"><i class="fas fa-map-marker-alt"></i> Departure</label>
                <input type="text" id="departure" name="departure" class="search-input" 
                       placeholder="Enter departure city" required value="<?= htmlspecialchars($departure) ?>">
            </div>
            
            <i class="fas fa-arrow-right arrow-icon"></i>
            
            <div class="search-group">
                <label for="destination"><i class="fas fa-flag"></i> Destination</label>
                <input type="text" id="destination" name="destination" class="search-input" 
                       placeholder="Enter destination city" required value="<?= htmlspecialchars($destination) ?>">
            </div>
            
            <div class="search-group">
                <label for="travel-date"><i class="fas fa-calendar-alt"></i> Travel Date</label>
                <input type="date" id="travel-date" name="travel-date" class="search-input" 
                       required value="<?= htmlspecialchars($travelDate) ?>">
            </div>
            
            <button type="submit" name="search" class="search-btn">
                <i class="fas fa-search"></i> Search Buses
            </button>
        </form>
    </div>

    <!-- Results Section -->
    <?php if ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
    <div class="results-container fade-in">
        <div class="results-header">
            <h2 class="results-title">Available Buses</h2>
            <p class="search-info">
                <i class="fas fa-route"></i> 
                <?= htmlspecialchars($departure) ?> to <?= htmlspecialchars($destination) ?> 
                on <?= htmlspecialchars(date('F j, Y', strtotime($travelDate))) ?>
            </p>
        </div>
        
        <?php if (empty($buses) && empty($alertMessage)): ?>
            <div class="no-results">
                <i class="fas fa-bus-slash"></i>
                <h3>No buses found for your search criteria</h3>
                <p>Please try a different date or route</p>
            </div>
        <?php else: ?>
            <table class="buses-list">
                <thead>
                    <tr>
                        <th>Operator</th>
                        <th>Departure - Arrival</th>
                        <th>Duration</th>
                        <th>Bus Type</th>
                        <th>Seats Available</th>
                        <th>Fare</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($buses as $bus): 
                        // Determine seat availability status
                        $seatsClass = 'available';
                        $seatsText = $bus['seats_available'] . ' seats';
                        
                        if ($bus['seats_available'] < 10) {
                            $seatsClass = 'limited';
                            $seatsText = 'Limited seats';
                        } elseif ($bus['seats_available'] == 0) {
                            $seatsClass = 'full';
                            $seatsText = 'Full';
                        }
                    ?>
                    <tr>
                        <td>
                            <div class="bus-operator">
                                <img src="https://via.placeholder.com/50?text=<?= urlencode(substr($bus['operator_name'], 0, 2)) ?>" alt="<?= htmlspecialchars($bus['operator_name']) ?>">
                                <div class="bus-details">
                                    <span class="bus-name"><?= htmlspecialchars($bus['operator_name']) ?></span>
                                    <span class="bus-type"><?= htmlspecialchars($bus['bus_type']) ?></span>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="departure-arrival">
                                <span class="departure-time"><?= htmlspecialchars($bus['departure_time']) ?></span>
                                <span class="arrival-time"><?= htmlspecialchars($bus['arrival_time']) ?></span>
                            </div>
                        </td>
                        <td>
                            <div class="duration"><?= htmlspecialchars($bus['duration']) ?></div>
                        </td>
                        <td><?= htmlspecialchars($bus['bus_type']) ?></td>
                        <td class="seats-available <?= $seatsClass ?>"><?= $seatsText ?></td>
                        <td class="fare">Rs. <?= number_format($bus['fare'], 2) ?></td>
                        <td>
                            <?php if ($bus['seats_available'] > 0): ?>
                                <a href="booking.php?bus_id=<?= $bus['bus_id'] ?>" class="book-btn">Book Now</a>
                            <?php else: ?>
                                <button class="book-btn" disabled>Full</button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- Footer -->
    <footer>
        <div class="footer-content">
            <div class="footer-column">
                <h3>About SmartBus</h3>
                <p>Leading bus service provider connecting major cities across Nepal with comfortable and reliable travel options since 2010.</p>
                <div class="social-links">
                    <a href="#"><i class="fab fa-facebook-f"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-youtube"></i></a>
                </div>
            </div>
            
            <div class="footer-column">
                <h3>Quick Links</h3>
                <a href="index.php#home"><i class="fas fa-chevron-right"></i> Home</a>
                <a href="index.php#contact"><i class="fas fa-chevron-right"></i> Contact</a>
                <a href="index.php#faq"><i class="fas fa-chevron-right"></i> FAQ</a>
                <a href="reservation.php"><i class="fas fa-chevron-right"></i> Reservation</a>
                <a href="tour.php"><i class="fas fa-chevron-right"></i> Tour Packages</a>
            </div>
            
            <div class="footer-column">
                <h3>Contact Info</h3>
                <a href="#"><i class="fas fa-map-marker-alt"></i> Kamaladi, Kathmandu, Nepal</a>
                <a href="tel:+97711234567"><i class="fas fa-phone"></i> +977-1-1234567</a>
                <a href="mailto:info@smartbus.com"><i class="fas fa-envelope"></i> info@smartbus.com</a>
                <a href="#"><i class="fas fa-clock"></i> 7:00 AM - 9:00 PM Daily</a>
            </div>
        </div>
        
        <div class="copyright">
            &copy; <?php echo date('Y'); ?> SmartBus Nepal. All rights reserved.
        </div>
    </footer>

    <script>
        // Show alert if present
        function showAlert() {
            const alert = document.querySelector('.alert');
            if (alert) {
                setTimeout(() => {
                    alert.classList.add('show');
                    
                    // Auto-hide after 5 seconds
                    setTimeout(() => {
                        alert.style.opacity = '0';
                    }, 5000);
                }, 300);
            }
        }

        // Initialize page
        document.addEventListener('DOMContentLoaded', function() {
            showAlert();
            
            // Set date input to tomorrow if empty
            const dateInput = document.getElementById('travel-date');
            if (!dateInput.value) {
                const today = new Date();
                const tomorrow = new Date(today);
                tomorrow.setDate(tomorrow.getDate() + 1);
                const formattedDate = tomorrow.toISOString().split('T')[0];
                dateInput.value = formattedDate;
                dateInput.min = formattedDate;
            }
            
            // Initialize animations
            const fadeElements = document.querySelectorAll('.fade-in');
            fadeElements.forEach(el => {
                el.style.opacity = '0';
                el.style.transform = 'translateY(20px)';
            });
            
            // Add scroll event listener for animations
            window.addEventListener('scroll', () => {
                fadeElements.forEach(el => {
                    const elementTop = el.getBoundingClientRect().top;
                    if (elementTop < window.innerHeight - 100) {
                        el.style.opacity = '1';
                        el.style.transform = 'translateY(0)';
                        el.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
                    }
                });
            });
            
            // Trigger initial check for elements in view
            window.dispatchEvent(new Event('scroll'));
        });
    </script>
</body>
</html>