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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartBus - Book Your Journey</title>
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

        /* Hero Section */
        .hero {
            height: 85vh;
            background: linear-gradient(rgba(30, 64, 175, 0.85), rgba(30, 64, 175, 0.85)), 
                        url('https://images.unsplash.com/photo-1502652023201-37f2463e5b2d?ixlib=rb-1.2.1&auto=format&fit=crop&w=1350&q=80') no-repeat center center/cover;
            color: white;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            padding: 0 1rem;
            position: relative;
            overflow: hidden;
        }

        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url('https://www.transparenttextures.com/patterns/diagmonds-light.png');
            opacity: 0.1;
            pointer-events: none;
        }

        .hero h1 {
            font-size: 3.5rem;
            margin-bottom: 1.5rem;
            text-shadow: 2px 2px 8px rgba(0, 0, 0, 0.3);
            position: relative;
            z-index: 1;
        }

        .hero p {
            font-size: 1.3rem;
            max-width: 700px;
            margin-bottom: 2rem;
            position: relative;
            z-index: 1;
        }

        /* Search Form */
        .search-container {
            max-width: 900px;
            width: 100%;
            margin-top: 2rem;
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

        /* Features Section */
        .features {
            padding: 5rem 2rem;
            max-width: 1200px;
            margin: 0 auto;
        }

        .section-title {
            text-align: center;
            margin-bottom: 2rem;
            color: var(--primary);
            font-size: 2.3rem;
            position: relative;
            display: inline-block;
            left: 50%;
            transform: translateX(-50%);
        }

        .section-title::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 4px;
            background: var(--accent);
            border-radius: 2px;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2.5rem;
            margin-top: 3rem;
        }

        .feature-card {
            background-color: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: var(--card-shadow);
            transition: var(--transition);
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
        }

        .feature-card i {
            font-size: 3rem;
            color: var(--primary);
            margin-bottom: 1.5rem;
            background: linear-gradient(to right, var(--primary), var(--accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .feature-card h3 {
            font-size: 1.5rem;
            margin-bottom: 1rem;
            color: var(--dark);
        }

        .feature-card p {
            color: var(--gray);
            margin-bottom: 1.5rem;
            line-height: 1.6;
        }

        /* Contact Form */
        .contact-container {
            max-width: 800px;
            margin: 5rem auto;
            padding: 3rem;
            background-color: white;
            border-radius: 15px;
            box-shadow: var(--card-shadow);
        }

        .contact-form {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.8rem;
        }

        .contact-form .form-group {
            margin-bottom: 1.5rem;
        }

        .contact-form label {
            display: block;
            margin-bottom: 0.8rem;
            font-weight: 500;
            color: var(--dark);
        }

        .contact-form input,
        .contact-form textarea {
            width: 100%;
            padding: 0.9rem;
            border: 1px solid #ddd;
            border-radius: 10px;
            font-size: 1rem;
            background: #f8f9fa;
            transition: var(--transition);
        }

        .contact-form input:focus,
        .contact-form textarea:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.2);
        }

        .contact-form textarea {
            min-height: 180px;
        }

        .full-width {
            grid-column: 1 / -1;
        }

        .submit-btn {
            background: linear-gradient(to right, var(--primary), var(--primary-dark));
            color: white;
            border: none;
            padding: 1.1rem 2.2rem;
            border-radius: 10px;
            cursor: pointer;
            font-size: 1.05rem;
            font-weight: 600;
            transition: var(--transition);
            box-shadow: 0 4px 15px rgba(67, 97, 238, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .submit-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(67, 97, 238, 0.4);
        }

        /* FAQ Section */
        .faq-container {
            max-width: 800px;
            margin: 5rem auto;
            padding: 3rem;
            background-color: white;
            border-radius: 15px;
            box-shadow: var(--card-shadow);
        }

        .faq-item {
            margin-bottom: 1.8rem;
            border-bottom: 1px solid #eee;
            padding-bottom: 1.5rem;
            transition: var(--transition);
        }

        .faq-item:hover {
            border-color: var(--primary);
        }

        .faq-question {
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--dark);
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 1.2rem;
            transition: var(--transition);
        }

        .faq-question:hover {
            color: var(--primary);
        }

        .faq-question::after {
            content: '\f078';
            font-family: 'Font Awesome 5 Free';
            font-weight: 900;
            transition: var(--transition);
        }

        .faq-question.active::after {
            transform: rotate(180deg);
            color: var(--primary);
        }

        .faq-answer {
            display: none;
            padding-top: 1rem;
            color: var(--gray);
            line-height: 1.7;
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
            
            .contact-form {
                grid-template-columns: 1fr;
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

            .hero {
                height: auto;
                padding: 5rem 1rem;
            }

            .hero h1 {
                font-size: 2.5rem;
            }

            .search-container {
                padding: 1.8rem;
            }
            
            .features {
                padding: 3rem 1.5rem;
            }
            
            .contact-container, .faq-container {
                padding: 2rem;
                margin: 3rem auto;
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
            <span>OBTS</span>
        </a>
        
        <div class="nav-links">
            <a href="#home" onclick="scrollToSection('home')"><i class="fas fa-home"></i> Home</a>
            <a href="#contact" onclick="scrollToSection('contact')"><i class="fas fa-envelope"></i> Contact</a>
            <a href="#faq" onclick="scrollToSection('faq')"><i class="fas fa-question-circle"></i> FAQ</a>
            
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
                <a href="login.php?show=register" class="auth-btn register-btn"><i class="fas fa-user-plus"></i> Register</a>
            <?php else: ?>
                <a href="<?= $userRole === 'admin' ? 'admin_dashboard.php' : 'user_dashboard.php' ?>" class="user-badge">
                    <i class="fas fa-user-circle"></i>
                    <span><?= $userName ?></span>
                </a>
            <?php endif; ?>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero" id="home">
        <h1>Discover Your Perfect Journey</h1>
        <p>Experience comfortable and affordable bus travel across Nepal with our easy booking system and premium services</p>
        
        <div class="search-container fade-in">
            <form id="searchForm" class="search-form" action="bus_results.php">
                <div class="search-group">
                    <label for="departure"><i class="fas fa-map-marker-alt"></i> Departure</label>
                    <input type="text" id="departure" class="search-input" placeholder="Enter departure city" required>
                </div>
                
                <i class="fas fa-arrow-right arrow-icon"></i>
                
                <div class="search-group">
                    <label for="destination"><i class="fas fa-flag"></i> Destination</label>
                    <input type="text" id="destination" class="search-input" placeholder="Enter destination city" required>
                </div>
                
                <div class="search-group">
                    <label for="travel-date"><i class="fas fa-calendar-alt"></i> Travel Date</label>
                    <input type="date" id="travel-date" class="search-input" required>
                </div>
                
                <button type="submit" class="search-btn">
                    <i class="fas fa-search"></i> Search Buses
                </button>
            </form>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features">
        <h2 class="section-title fade-in">Our Premium Services</h2>
        
        <div class="features-grid">
            <div class="feature-card fade-in">
                <i class="fas fa-bus"></i>
                <h3>Bus Reservation</h3>
                <p>Book seats on comfortable buses with various amenities for your journey.</p>
            </div>
            
            <div class="feature-card fade-in">
                <i class="fas fa-map-marked-alt"></i>
                <h3>Tour Packages</h3>
                <p>Explore exciting travel packages to popular destinations across Nepal with guided tours and activities.</p>
            </div>
            
            <div class="feature-card fade-in">
                <i class="fas fa-ticket-alt"></i>
                <h3>Online Tickets</h3>
                <p>Convenient e-tickets delivered directly to your mobile device. No printing needed!</p>
            </div>
            
            <div class="feature-card fade-in">
                <i class="fas fa-shield-alt"></i>
                <h3>Safe Travel</h3>
                <p>Your safety is our priority with well-maintained buses, trained drivers, and 24/7 support.</p>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <div class="contact-container fade-in" id="contact">
        <h2 class="section-title">Contact Us</h2>
        <form class="contact-form" id="contactForm" onsubmit="submitContactForm(event)">
            <div class="form-group">
                <label for="name">Full Name</label>
                <input type="text" id="name" required>
            </div>
            
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" required>
            </div>
            
            <div class="form-group">
                <label for="phone">Phone Number</label>
                <input type="tel" id="phone" required>
            </div>
            
            <div class="form-group full-width">
                <label for="message">Your Message</label>
                <textarea id="message" placeholder="Share your feedback or ask a question..." required></textarea>
            </div>
            
            <div class="full-width">
                <button type="submit" class="submit-btn">
                    <i class="fas fa-paper-plane"></i> Send Message
                </button>
            </div>
        </form>
    </div>

    <!-- FAQ Section -->
    <div class="faq-container fade-in" id="faq">
        <h2 class="section-title">Frequently Asked Questions</h2>
        
        <div class="faq-item">
            <div class="faq-question" onclick="toggleFAQ(this)">How do I book a bus ticket?</div>
            <div class="faq-answer">
                <p>You can easily book a ticket by using our search form above. Just enter your departure, destination, and travel date to see available buses, login or register. Select your preferred bus, choose seats, make payment, and receive your e-ticket instantly.</p>
            </div>
        </div>
        
        <div class="faq-item">
            <div class="faq-question" onclick="toggleFAQ(this)">Can I cancel my ticket?</div>
            <div class="faq-answer">
                <p>Yes, tickets can be canceled through the "Manage Tickets" section with applicable refund policies. Cancellation charges may apply depending on how close to departure time you cancel. Tickets canceled more than 24 hours before departure receive a full refund.</p>
            </div>
        </div>
        
        <div class="faq-item">
            <div class="faq-question" onclick="toggleFAQ(this)">What payment methods do you accept?</div>
            <div class="faq-answer">
                <p>We accept , mobile banking (eSewa, Khalti), and cash payments at our authorized agents. Select your preferred payment method at checkout.</p>
            </div>
        </div>
        
        <div class="faq-item">
            <div class="faq-question" onclick="toggleFAQ(this)">How can I track my ticket?</div>
            <div class="faq-answer">
                <p>You can track your ticket in real-time through the "Track Ticket" feature in the Manage Tickets section. You'll need your ticket reference number to track your ticket. Our system provides live updates about your tickets.</p>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer>
        <div class="footer-content">
            <div class="footer-column">
                <h3>About SmartBus</h3>
                <p>Leading bus service provider connecting major cities across Nepal with comfortable and reliable travel options for various tour, reservation and ticketing.</p>
                <div class="social-links">
                    <a href="#"><i class="fab fa-facebook-f"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-youtube"></i></a>
                </div>
            </div>
            
            <div class="footer-column">
                <h3>Quick Links</h3>
                <a href="#home" onclick="scrollToSection('home')"><i class="fas fa-chevron-right"></i> Home</a>
                <a href="#contact" onclick="scrollToSection('contact')"><i class="fas fa-chevron-right"></i> Contact</a>
                <a href="#faq" onclick="scrollToSection('faq')"><i class="fas fa-chevron-right"></i> FAQ</a>
                <a href="reservation.php"><i class="fas fa-chevron-right"></i> Reservation</a>
                <a href="tour.php"><i class="fas fa-chevron-right"></i> Tour Packages</a>
            </div>
            
            <div class="footer-column">
                <h3>Contact Info</h3>
                <a href="#"><i class="fas fa-map-marker-alt"></i> Bharatpur,Chitwan, Nepal</a>
                <a href="tel:+97711234567"><i class="fas fa-phone"></i> +977-9865942713</a>
                <a href="mailto:info@smartbus.com"><i class="fas fa-envelope"></i> info@obts.com</a>
                <a href="#"><i class="fas fa-clock"></i> 7:00 AM - 9:00 PM Daily</a>
            </div>
        </div>
        
        <div class="copyright">
            &copy; <?php echo date('Y'); ?> OBTS. All rights reserved.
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

        // Smooth scrolling to sections
        function scrollToSection(sectionId) {
            const section = document.getElementById(sectionId);
            if (section) {
                window.scrollTo({
                    top: section.offsetTop - 80,
                    behavior: 'smooth'
                });
            }
        }

        // Toggle FAQ answers
        function toggleFAQ(element) {
            element.classList.toggle('active');
            const answer = element.nextElementSibling;
            answer.style.display = answer.style.display === 'block' ? 'none' : 'block';
        }

        // Form submission handlers
        function searchBuses(event) {
            event.preventDefault();
            const departure = document.getElementById('departure').value;
            const destination = document.getElementById('destination').value;
            const date = document.getElementById('travel-date').value;
            
            if (departure && destination && date) {
                // In a real app, this would redirect to search results
                showNotification(`Searching buses from ${departure} to ${destination} on ${date}`, 'success');
            } else {
                showNotification('Please fill in all fields', 'error');
            }
        }

        function submitContactForm(event) {
            event.preventDefault();
            showNotification('Thank you for your message! We will contact you soon.', 'success');
            document.getElementById('contactForm').reset();
        }
        
        function showNotification(message, type) {
            const notification = document.createElement('div');
            notification.className = `alert ${type} show`;
            notification.innerHTML = `
                <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'}"></i>
                ${message}
                <span class="alert-close" onclick="this.parentElement.style.opacity='0'">&times;</span>
            `;
            
            document.body.appendChild(notification);
            
            // Auto-remove after 5 seconds
            setTimeout(() => {
                notification.style.opacity = '0';
                setTimeout(() => {
                    notification.remove();
                }, 300);
            }, 5000);
        }

        // Initialize page
        document.addEventListener('DOMContentLoaded', function() {
            showAlert();
            
            // Set date input to tomorrow
            const today = new Date();
            const tomorrow = new Date(today);
            tomorrow.setDate(tomorrow.getDate() + 1);
            const formattedDate = tomorrow.toISOString().split('T')[0];
            const dateInput = document.getElementById('travel-date');
            dateInput.value = formattedDate;
            dateInput.min = formattedDate;
            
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