<?php
session_start();
require 'includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$userId = $_SESSION['user_id'];

// Fetch user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Fetch booking history
$bookingHistory = [];
$stmt = $pdo->prepare("SELECT b.booking_id, b.booking_date, b.travel_date, b.total_amount, b.status, 
                        bus.bus_name, r.departure_city, r.destination_city, 
                        GROUP_CONCAT(s.seat_number ORDER BY s.seat_number) AS seats
                       FROM bookings b
                       JOIN buses bus ON b.bus_id = bus.bus_id  
                       JOIN routes r ON bus.route_id = r.route_id
                       JOIN booking_seats bs ON b.booking_id = bs.booking_id
                       JOIN seats s ON bs.seat_id = s.seat_id
                       WHERE b.user_id = ?
                       GROUP BY b.booking_id
                       ORDER BY b.booking_date DESC");
$stmt->execute([$userId]);
$bookingHistory = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle profile update
$errors = [];
$successMessage = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $address = trim($_POST['address'] ?? '');
    
    // Validation
    if (empty($name)) $errors[] = "Full name is required.";
    if (empty($email)) $errors[] = "Email is required.";
    if (empty($phone)) $errors[] = "Phone number is required.";
    if (!empty($password) && $password !== $confirmPassword) $errors[] = "Passwords do not match.";
    if (empty($errors)) {
        $hashedPassword = !empty($password) ? password_hash($password, PASSWORD_DEFAULT) : $user['password_hash'];
        
        $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, phone = ?, password_hash = ?, address = ? WHERE user_id = ?");
        if ($stmt->execute([$name, $email, $phone, $hashedPassword, $address, $userId])) {
            $successMessage = "Profile updated successfully!";
            // Refresh user data
            $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            $errors[] = "Error updating profile.";
        }
    }
}

// Handle bus search
$availableBuses = [];
$showResults = false;
$departure = '';
$destination = '';
$travelDate = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['search_buses'])) {
    $departure = trim($_POST['departure'] ?? '');
    $destination = trim($_POST['destination'] ?? '');
    $travelDate = trim($_POST['travel_date'] ?? '');
    
    if (!empty($departure) && !empty($destination) && !empty($travelDate)) {
        // Convert date to proper format
        $travelDate = date('Y-m-d', strtotime($travelDate));
        
        // Search for buses on this route
    $stmt = $pdo->prepare("
    SELECT 
        b.bus_id, b.bus_name, b.bus_number, 
        TIME_FORMAT(b.departure_time, '%h:%i %p') AS departure_time,
        TIME_FORMAT(b.arrival_time, '%h:%i %p') AS arrival_time,
        r.base_fare AS fare, 
        (r.base_fare * bt.base_price_multiplier) AS discounted_fare, 
        bt.is_sleeper,  # Changed from b.is_sleeper to bt.is_sleeper
        b.status,
        r.departure_city, r.destination_city, 
        r.departure_terminal, r.arrival_terminal,
        bt.type_name, bt.seat_capacity, bt.has_ac, bt.has_wifi, bt.has_toilet,
        op.company_name,
        (SELECT COUNT(*) FROM seats s WHERE s.bus_id = b.bus_id) AS total_seats,
        (SELECT COUNT(*) FROM booking_seats bs 
         JOIN bookings bk ON bs.booking_id = bk.booking_id
         WHERE bk.bus_id = b.bus_id AND bk.travel_date = :travel_date
         AND bs.status = 'booked') AS booked_seats
    FROM buses b
    JOIN routes r ON b.route_id = r.route_id
    JOIN bus_types bt ON b.type_id = bt.type_id
    JOIN operators op ON b.operator_id = op.operator_id
    WHERE 
        (r.departure_city = :departure AND r.destination_city = :destination)
        AND b.status = 'active'
    ORDER BY b.departure_time
");
        $stmt->execute([
            ':travel_date' => $travelDate,
            ':departure' => $departure,
            ':destination' => $destination
        ]);
        
        $availableBuses = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $showResults = true;
        
        // Calculate available seats for each bus
        foreach ($availableBuses as &$bus) {
            $bus['available_seats'] = $bus['seat_capacity'] - $bus['booked_seats'];
        }
        unset($bus); // Break the reference
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OBTS - User Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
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
            min-height: 100vh;
            overflow-x: hidden;
        }
        /* Navigation */
        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.2rem 2rem;
            background: linear-gradient(to right, var(--primary), var(--primary-dark));
            color: white;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.8rem;
            font-weight: 700;
            color: white;
            text-decoration: none;
        }
        .logo i {
            color: var(--accent);
        }
        .user-info {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }
        .user-badge {
            display: flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.15);
            padding: 0.5rem 1rem;
            border-radius: 50px;
            transition: var(--transition);
        }
        .user-badge:hover {
            background: rgba(255, 255, 255, 0.25);
        }
        .user-badge i {
            font-size: 1.2rem;
        }
        /* Main Container */
        .container {
            display: flex;
            margin: 2rem;
            gap: 2rem;
        }
        /* Sidebar */
        .sidebar {
            width: 280px;
            background: white;
            border-radius: 16px;
            box-shadow: var(--card-shadow);
            padding: 1.5rem;
            height: fit-content;
        }
        .sidebar h3 {
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--light);
            color: var(--primary);
            font-size: 1.4rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .sidebar h3 i {
            color: var(--accent);
        }
        .sidebar a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 0.8rem 1rem;
            color: var(--dark);
            text-decoration: none;
            border-radius: 12px;
            transition: var(--transition);
            margin-bottom: 0.5rem;
            font-weight: 500;
        }
        .sidebar a i {
            width: 24px;
            text-align: center;
            color: var(--gray);
        }
        .sidebar a:hover, .sidebar a.active {
            background: var(--primary);
            color: white;
        }
        .sidebar a:hover i, .sidebar a.active i {
            color: white;
        }
        .dropdown {
            position: relative;
        }
        .dropdown-content {
            display: none;
            position: relative;
            background-color: rgba(67, 97, 238, 0.05);
            border-radius: 12px;
            padding: 0.5rem 0;
            margin: 0.5rem 0 1rem 1.5rem;
            animation: fadeIn 0.3s ease-out;
        }
        .dropdown:hover .dropdown-content {
            display: block;
        }
        .dropdown-content a {
            padding: 0.7rem 1rem;
            font-size: 0.95rem;
        }
        /* Main Content */
        .main-content {
            flex: 1;
            background: white;
            border-radius: 16px;
            box-shadow: var(--card-shadow);
            padding: 2rem;
            overflow: hidden;
        }
        .section-title {
            font-size: 1.6rem;
            margin-bottom: 1.5rem;
            color: var(--primary);
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .section-title i {
            background: var(--primary);
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        /* Messages */
        .messages {
            margin-bottom: 1.5rem;
        }
        .alert {
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .alert-success {
            background-color: rgba(74, 222, 128, 0.15);
            border-left: 4px solid var(--success);
            color: #166534;
        }
        .alert-error {
            background-color: rgba(239, 68, 68, 0.15);
            border-left: 4px solid var(--danger);
            color: #b91c1c;
        }
        .alert i {
            font-size: 1.2rem;
        }
        /* Profile Form */
        .profile-form, .booking-history, .search-container, .bus-results, .seat-selection, .payment-section, .ticket-view {
            display: none;
            margin-bottom: 2rem;
        }
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
        }
        .form-group {
            margin-bottom: 1.2rem;
        }
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--dark);
        }
        .form-control {
            width: 100%;
            padding: 0.8rem 1rem;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            font-size: 1rem;
            transition: var(--transition);
        }
        .form-control:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.2);
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background-color: var(--primary);
            color: white;
            border: none;
            padding: 0.8rem 1.8rem;
            border-radius: 12px;
            cursor: pointer;
            transition: var(--transition);
            font-weight: 500;
            font-size: 1rem;
        }
        .btn:hover {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
        }
        .btn i {
            font-size: 1.1rem;
        }
        .btn-secondary {
            background-color: var(--gray);
        }
        .btn-secondary:hover {
            background-color: #7c8a9e;
        }
        .btn-success {
            background-color: var(--success);
        }
        .btn-warning {
            background-color: var(--warning);
        }
        .btn-danger {
            background-color: var(--danger);
        }
        /* Search Container */
        .search-card {
            background: linear-gradient(to right, #f0f7ff, #e6f0ff);
            border-radius: 16px;
            padding: 2rem;
            box-shadow: var(--card-shadow);
        }
        .search-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }
        /* Booking History */
        .booking-table {
            width: 100%;
            border-collapse: collapse;
            margin: 1.5rem 0;
            box-shadow: var(--card-shadow);
            border-radius: 12px;
            overflow: hidden;
        }
        
        .booking-table th, .booking-table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .booking-table th {
            background-color: var(--primary);
            color: white;
            font-weight: 600;
        }
        
        .booking-table tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        
        .booking-table tr:hover {
            background-color: #eef2ff;
        }
        
        .status-badge {
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }
        
        .status-confirmed {
            background-color: rgba(74, 222, 128, 0.2);
            color: #166534;
        }
        
        .status-pending {
            background-color: rgba(249, 158, 11, 0.2);
            color: #92400e;
        }
        
        .status-cancelled {
            background-color: rgba(239, 68, 68, 0.2);
            color: #b91c1c;
        }
        /* Bus Results */
        .bus-card {
            background: white;
            border-radius: 16px;
            box-shadow: var(--card-shadow);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            transition: var(--transition);
            border-left: 4px solid var(--primary);
        }
        
        .bus-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        
        .bus-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .bus-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--dark);
        }
        
        .bus-price {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary);
        }
        
        .bus-details {
            display: grid;
            grid-template-columns: 1fr auto 1fr;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .bus-departure, .bus-arrival {
            text-align: center;
        }
        
        .bus-time {
            font-size: 1.8rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--dark);
        }
        
        .bus-location {
            font-size: 1.1rem;
            color: var(--gray);
        }
        
        .bus-duration {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        
        .bus-duration i {
            font-size: 1.5rem;
            color: var(--gray);
            margin-bottom: 0.5rem;
        }
        
        .bus-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .bus-features {
            display: flex;
            gap: 1rem;
        }
        
        .bus-feature {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--gray);
        }
        
        .bus-seats {
            color: var(--success);
            font-weight: 600;
        }
        /* Bus Results Container */
.bus-results-container {
    margin-top: 2rem;
}

.bus-results-scrollable {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
    max-height: 600px;
    overflow-y: auto;
    padding-right: 10px;
}

/* Custom scrollbar */
.bus-results-scrollable::-webkit-scrollbar {
    width: 8px;
}

.bus-results-scrollable::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 10px;
}

.bus-results-scrollable::-webkit-scrollbar-thumb {
    background: var(--primary);
    border-radius: 10px;
}

.bus-results-scrollable::-webkit-scrollbar-thumb:hover {
    background: var(--primary-dark);
}

/* Bus Card Enhancements */
.bus-card {
    background: white;
    border-radius: 16px;
    box-shadow: var(--card-shadow);
    padding: 1.5rem;
    transition: var(--transition);
    border-left: 4px solid var(--primary);
    margin-bottom: 1rem;
}

.bus-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.1);
}

.discount-badge {
    font-size: 0.9rem;
    color: var(--success);
    text-decoration: line-through;
    margin-left: 0.5rem;
}

.bus-actions {
    margin-top: 1.5rem;
    text-align: right;
}
        /* Seat Selection */
        .bus-layout {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .driver-area {
            text-align: center;
            margin-bottom: 2rem;
            padding: 1rem;
            background: #e2e8f0;
            border-radius: 8px;
            font-weight: 600;
            color: var(--dark);
        }
        
        .seats-container {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1rem;
        }
        
        .seat-row {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
        }
        
        .seat {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-weight: 600;
            transition: var(--transition);
            position: relative;
            background-color: #e2e8f0;
        }
        
        .seat.available:hover {
            background-color: #c7d2fe;
            transform: scale(1.05);
        }
        
        .seat.selected {
            background-color: var(--success);
            color: white;
        }
        
        .seat.booked {
            background-color: var(--danger);
            color: white;
            cursor: not-allowed;
        }
        
        .seat.premium {
            background-color: #fef3c7;
        }
        
        .seat.premium.selected {
            background-color: var(--warning);
            color: white;
        }
        
        .aisle {
            width: 40px;
            background: transparent;
        }
        
.seat-legend {
    display: flex;
    justify-content: center;
    gap: 20px;
    margin: 20px 0;
}

.legend-item {
    display: flex;
    align-items: center;
    gap: 5px;
}

.legend-color {
    width: 20px;
    height: 20px;
    border-radius: 4px;
}

.legend-available { background: #e2e8f0; }
.legend-selected { background: #48bb78; }
.legend-booked { background: #f56565; }
.legend-premium { background: #f6e05e; }
        
        .legend-available {
            background-color: #e2e8f0;
        }
        
        .legend-selected {
            background-color: var(--success);
        }
        
        .legend-booked {
            background-color: var(--danger);
        }
        
        .legend-premium {
            background-color: #fef3c7;
        }
        
        .selected-seats {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
            margin-bottom: 2rem;
        }
        
        .selected-seats h3 {
            margin-bottom: 1rem;
            color: var(--primary);
        }
        
        .selected-list {
            display: flex;
            flex-wrap: wrap;
            gap: 0.8rem;
            margin-bottom: 1.5rem;
        }
        
        .seat-tag {
            padding: 0.5rem 1rem;
            background: #eef2ff;
            border-radius: 30px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .seat-tag.premium {
            background: #fef3c7;
        }
        
        .total-price {
            font-size: 1.3rem;
            font-weight: 700;
            text-align: right;
            color: var(--primary);
            margin-top: 1rem;
        }
        /* Payment Section */
        .payment-card {
            background: white;
            border-radius: 16px;
            box-shadow: var(--card-shadow);
            padding: 2rem;
        }
        
        .payment-methods {
            display: flex;
            gap: 1rem;
            margin: 1.5rem 0;
        }
        
        .payment-method {
            flex: 1;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            padding: 1.5rem;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
        }
        
        .payment-method:hover {
            border-color: var(--primary);
            background: #f0f4ff;
        }
        
        .payment-method.selected {
            border-color: var(--primary);
            background: #eef2ff;
        }
        
        .payment-method i {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }
        
        .payment-method.khalti i {
            color: #5C2D91;
        }
        
        .payment-method.esewa i {
            color: #54B848;
        }
        
        .payment-form {
            margin: 2rem 0;
        }
        
        .payment-form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
        }
        
        .payment-summary {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 1.5rem;
            margin-top: 1.5rem;
        }
        
        .summary-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.8rem;
        }
        
        .summary-total {
            font-size: 1.2rem;
            font-weight: 700;
            border-top: 1px solid #e2e8f0;
            padding-top: 1rem;
            margin-top: 0.5rem;
        }
        /* Ticket View */
        .ticket-view {
            background: linear-gradient(135deg, #f0f7ff, #e6f0ff);
            border-radius: 16px;
            padding: 2rem;
            margin: 2rem 0;
            box-shadow: var(--card-shadow);
        }
        
        .ticket-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .ticket-details {
            display: grid;
            grid-template-columns: 1fr auto 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }
        
        .ticket-info {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
            margin-top: 2rem;
        }
        
        .ticket-qr {
            text-align: center;
            padding: 1rem;
            background: white;
            border-radius: 12px;
            display: inline-block;
        }
        
        .ticket-qr img {
            width: 150px;
            height: 150px;
            background: #f0f4ff;
            padding: 10px;
            border-radius: 8px;
        }
        /* Footer */
        footer {
            background: linear-gradient(to right, var(--primary), var(--primary-dark));
            color: white;
            text-align: center;
            padding: 2rem 0;
            margin-top: 3rem;
        }
        .footer-content {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 2rem;
            text-align: left;
        }
        .footer-section h4 {
            font-size: 1.3rem;
            margin-bottom: 1.2rem;
            position: relative;
            padding-bottom: 0.5rem;
        }
        .footer-section h4::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 50px;
            height: 3px;
            background: var(--accent);
        }
        .footer-section p, .footer-section a {
            color: rgba(255, 255, 255, 0.85);
            margin-bottom: 0.8rem;
            display: block;
            text-decoration: none;
            transition: var(--transition);
        }
        .footer-section a:hover {
            color: white;
            transform: translateX(5px);
        }
        .footer-bottom {
            padding-top: 2rem;
            text-align: center;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            margin-top: 2rem;
        }
        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            z-index: 2000;
            justify-content: center;
            align-items: center;
        }
        
        .modal-content {
            background: white;
            border-radius: 16px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.2);
            width: 90%;
            max-width: 700px;
            padding: 2rem;
            animation: modalFadeIn 0.4s ease;
            position: relative;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .close-modal {
            position: absolute;
            top: 1rem;
            right: 1rem;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--gray);
            transition: var(--transition);
        }
        
        .close-modal:hover {
            color: var(--danger);
            transform: rotate(90deg);
        }
        
        @keyframes modalFadeIn {
            from { opacity: 0; transform: translateY(-50px); }
            to { opacity: 1; transform: translateY(0); }
        }
        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .fade-in {
            animation: fadeIn 0.5s ease-out;
        }
        /* Responsive Design */
        @media (max-width: 992px) {
            .form-grid, .search-grid, .footer-content, .seats-container, .payment-form-grid {
                grid-template-columns: 1fr;
            }
            
            .container {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
                margin-right: 0;
                margin-bottom: 1.5rem;
            }
            
            .bus-details, .bus-info {
                flex-direction: column;
                gap: 1rem;
            }
            
            .bus-features {
                flex-wrap: wrap;
            }
            
            .payment-methods {
                flex-direction: column;
            }
            
            .ticket-details {
                grid-template-columns: 1fr;
            }
        }
        @media (max-width: 768px) {
            .container {
                margin: 1rem;
            }
            
            .navbar {
                flex-direction: column;
                padding: 1rem;
                gap: 1rem;
            }
            
            .user-info {
                width: 100%;
                justify-content: space-between;
            }
            
            .seats-container {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .ticket-info {
                grid-template-columns: 1fr;
            }
        }
        /* Active state management */
        .active-section {
            display: block !important;
            animation: fadeIn 0.5s ease-out;
        }
/* Bus layout container */
.seats-container {
    display: flex;
    flex-direction: column;
    gap: 15px;
    margin: 20px 0;
    max-width: 400px;
    border: 2px solid black;
    border-radius: 15px;
}

/* Driver area */
.driver-area {
    text-align: center;
    padding: 10px;
    background: #e2e8f0;
    border-radius: 8px;
    margin-bottom: 20px;
    font-weight: bold;
}

/* Seat row */
.seat-row {
    display: flex;
    justify-content: space-between;
    gap: 10px;
}

/* Individual seat */
.seat {
    width: 50px;
    height: 50px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    cursor: pointer;
    transition: all 0.3s ease;
}

/* Aisle space */
.aisle-space {
    width: 60px;
    background: transparent;
}

/* Seat states */
.seat.available {
    background: #e2e8f0;
    color: #2d3748;
}

.seat.available:hover {
    background: #cbd5e0;
    transform: scale(1.05);
}

.seat.selected {
    background: #48bb78;
    color: white;
}

.seat.booked {
    background: #f56565;
    color: white;
    cursor: not-allowed;
}

.seat.premium {
    background: #f6e05e;
}

.seat.premium.selected {
    background: #d69e2e;
    color: white;
}
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar">
        <a href="#" class="logo">
            <i class="fas fa-bus"></i>
            <span>OBTS</span>
        </a>
        <div class="user-info">
            <div class="user-badge">
                <i class="fas fa-user-circle"></i>
                <span>Welcome, <strong><?php echo htmlspecialchars($user['name']); ?></strong></span>
            </div>
            <div class="user-badge">
                <i class="fas fa-building"></i>
                <span>Bus Company: <strong>OBTS</strong></span>
            </div>
        </div>
    </nav>
    <!-- Main Container -->
    <div class="container">
        <!-- Sidebar -->
        <div class="sidebar">
            <h3><i class="fas fa-compass"></i> Navigation</h3>
            <a href="#" onclick="openProfileModal()">
                <i class="fas fa-user"></i> User Profile
            </a>
            <a href="#" class="active" onclick="showSection('searchContainer')">
                <i class="fas fa-ticket-alt"></i> Book a Ticket
            </a>
            <a href="#" onclick="showSection('bookingHistory')">
                <i class="fas fa-history"></i> Booking History
            </a>
            <a href="#">
                <i class="fas fa-map-marked-alt"></i> Tour Packages
            </a>
            <a href="#">
                <i class="fas fa-calendar-check"></i> My Reservations
            </a>
            <div class="dropdown">
                <a href="#">
                    <i class="fas fa-tasks"></i> Manage Tickets
                </a>
                <div class="dropdown-content">
                    <a href="#" onclick="printTicket()"><i class="fas fa-print"></i> Print Ticket</a>
                    <a href="#" onclick="cancelTicket()"><i class="fas fa-times-circle"></i> Cancel Ticket</a>
                    <a href="#" onclick="rescheduleTicket()"><i class="fas fa-calendar-alt"></i> Reschedule Ticket</a>
                    <a href="#" onclick="trackTicket()"><i class="fas fa-map-marker-alt"></i> Track Ticket</a>
                </div>
            </div>
            <a href="#">
                <i class="fas fa-star"></i> Feedback & Ratings
            </a>
            <a href="#">
                <i class="fas fa-headset"></i> Support
            </a>
            <a href="logout.php">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
        <!-- Main Content -->
        <div class="main-content">
            <!-- Messages -->
            <div class="messages">
                <?php if ($successMessage) : ?>
                    <div class="alert alert-success fade-in">
                        <i class="fas fa-check-circle"></i>
                        <span><?php echo $successMessage; ?></span>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($errors)) : ?>
                    <?php foreach ($errors as $error) : ?>
                        <div class="alert alert-error fade-in">
                            <i class="fas fa-exclamation-circle"></i>
                            <span><?php echo $error; ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
<!-- Search Container -->
<div class="search-container active-section" id="searchContainer">
    <h2 class="section-title">
        <i class="fas fa-search"></i>
        <span>Find Your Bus</span>
    </h2>
    <form method="POST" class="search-card">
        <div class="search-grid">
            <div class="form-group">
                <label for="departure">Departure City</label>
                <select class="form-control" id="departure" name="departure" required>
                    <option value="">Select City</option>
                    <?php
                    // Fetch all unique departure cities from routes
                    $stmt = $pdo->query("SELECT DISTINCT departure_city FROM routes ORDER BY departure_city");
                    $cities = $stmt->fetchAll(PDO::FETCH_COLUMN);
                    foreach ($cities as $city) {
                        $selected = (isset($_POST['departure']) && $_POST['departure'] == $city) ? 'selected' : '';
                        echo "<option value=\"" . htmlspecialchars($city) . "\" $selected>" . htmlspecialchars($city) . "</option>";
                    }
                    ?>
                </select>
            </div>
            <div class="form-group">
                <label for="destination">Destination City</label>
                <select class="form-control" id="destination" name="destination" required>
                    <option value="">Select City</option>
                    <?php
                    // Fetch all unique destination cities from routes
                    $stmt = $pdo->query("SELECT DISTINCT destination_city FROM routes ORDER BY destination_city");
                    $cities = $stmt->fetchAll(PDO::FETCH_COLUMN);
                    foreach ($cities as $city) {
                        $selected = (isset($_POST['destination']) && $_POST['destination'] == $city) ? 'selected' : '';
                        echo "<option value=\"" . htmlspecialchars($city) . "\" $selected>" . htmlspecialchars($city) . "</option>";
                    }
                    ?>
                </select>
            </div>
            <div class="form-group">
                <label for="travel_date">Travel Date</label>
                <input type="date" class="form-control" id="travel_date" name="travel_date" 
                       min="<?php echo date('Y-m-d'); ?>" 
                       value="<?php echo isset($_POST['travel_date']) ? htmlspecialchars($_POST['travel_date']) : date('Y-m-d'); ?>" required>
            </div>
        </div>
        <button type="submit" name="search_buses" class="btn">
            <i class="fas fa-search"></i> Search Buses
        </button>
    </form>
    
    <!-- Bus Results - Scrollable Container -->
    <?php if ($showResults): ?>
    <div class="bus-results-container">
        <h3 class="section-title">
            <i class="fas fa-bus"></i>
            <span>Available Buses</span>
        </h3>
        
        <?php if (!empty($availableBuses)): ?>
        <div class="bus-results-scrollable">
            <?php foreach ($availableBuses as $bus): ?>
            <div class="bus-card">
                <div class="bus-header">
                    <div class="bus-title"><?php echo htmlspecialchars($bus['bus_name']); ?></div>
                    <div class="bus-price">
                        Rs. <?php echo number_format($bus['fare'], 2); ?>
                        <?php if ($bus['discounted_fare'] > 0): ?>
                            <span class="discount-badge">Rs. <?php echo number_format($bus['discounted_fare'], 2); ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="bus-details">
                    <div class="bus-departure">
                        <div class="bus-time"><?php echo $bus['departure_time']; ?></div>
                        <div class="bus-location">
                            <?php echo htmlspecialchars($bus['departure_city']); ?>
                            <?php if (!empty($bus['departure_terminal'])): ?>
                                <small>(<?php echo htmlspecialchars($bus['departure_terminal']); ?>)</small>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="bus-duration">
                        <i class="fas fa-arrow-right"></i>
                        <?php
                        $departure = new DateTime($bus['departure_time']);
                        $arrival = new DateTime($bus['arrival_time']);
                        $interval = $departure->diff($arrival);
                        echo $interval->format('%hh %im');
                        ?>
                    </div>
                    
                    <div class="bus-arrival">
                        <div class="bus-time"><?php echo $bus['arrival_time']; ?></div>
                        <div class="bus-location">
                            <?php echo htmlspecialchars($bus['destination_city']); ?>
                            <?php if (!empty($bus['arrival_terminal'])): ?>
                                <small>(<?php echo htmlspecialchars($bus['arrival_terminal']); ?>)</small>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="bus-info">
                    <div class="bus-features">
                        <div class="bus-feature" title="<?php echo $bus['has_ac'] ? 'Has AC' : 'No AC'; ?>">
                            <i class="fas <?php echo $bus['has_ac'] ? 'fa-snowflake' : 'fa-times-circle'; ?>"></i>
                            <span>AC</span>
                        </div>
                        <div class="bus-feature" title="<?php echo $bus['has_wifi'] ? 'Has WiFi' : 'No WiFi'; ?>">
                            <i class="fas <?php echo $bus['has_wifi'] ? 'fa-wifi' : 'fa-times-circle'; ?>"></i>
                            <span>WiFi</span>
                        </div>
                        <div class="bus-feature" title="<?php echo $bus['has_toilet'] ? 'Has Toilet' : 'No Toilet'; ?>">
                            <i class="fas <?php echo $bus['has_toilet'] ? 'fa-toilet' : 'fa-times-circle'; ?>"></i>
                            <span>Toilet</span>
                        </div>
                        <div class="bus-feature" title="<?php echo $bus['is_sleeper'] ? 'Sleeper Bus' : 'Seater Bus'; ?>">
                            <i class="fas <?php echo $bus['is_sleeper'] ? 'fa-bed' : 'fa-chair'; ?>"></i>
                            <span><?php echo $bus['is_sleeper'] ? 'Sleeper' : 'Seater'; ?></span>
                        </div>
                        <div class="bus-feature">
                            <i class="fas fa-bus"></i>
                            <span><?php echo htmlspecialchars($bus['type_name']); ?></span>
                        </div>
                    </div>
                    
                    <div class="bus-seats">
                        <?php echo $bus['available_seats']; ?> seats available
                    </div>
                </div>
                
                <div class="bus-operator">
                    <small>Operated by: <?php echo htmlspecialchars($bus['company_name']); ?></small>
                </div>
                
                <div class="bus-actions">
                    <button class="btn" onclick="selectBus(
                        <?php echo $bus['bus_id']; ?>, 
                        '<?php echo htmlspecialchars($bus['bus_name']); ?>', 
                        <?php echo ($bus['discounted_fare'] > 0 ? $bus['discounted_fare'] : $bus['fare']); ?>,
                        '<?php echo htmlspecialchars($bus['departure_city']); ?>',
                        '<?php echo htmlspecialchars($bus['destination_city']); ?>',
                        '<?php echo $travelDate; ?>'
                    )">
                        <i class="fas fa-chair"></i> Select Seats
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <span>No buses found for the selected route and date.</span>
            </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>
            
            <!-- Booking History -->
            <div class="booking-history" id="bookingHistory">
                <h2 class="section-title">
                    <i class="fas fa-history"></i>
                    <span>Booking History</span>
                </h2>
                
                <?php if (!empty($bookingHistory)) : ?>
                <table class="booking-table">
                    <thead>
                        <tr>
                            <th>Booking ID</th>
                            <th>Route</th>
                            <th>Date</th>
                            <th>Seats</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookingHistory as $booking) : ?>
                        <tr>
                            <td>#<?php echo htmlspecialchars($booking['booking_id']); ?></td>
                            <td><?php echo htmlspecialchars($booking['departure_city']); ?> → <?php echo htmlspecialchars($booking['destination_city']); ?></td>
                            <td><?php echo date('d M Y', strtotime($booking['travel_date'])); ?></td>
                            <td><?php echo htmlspecialchars($booking['seats']); ?></td>
                            <td>Rs. <?php echo number_format($booking['total_amount'], 2); ?></td>
                            <td>
                                <?php 
                                $statusClass = 'status-confirmed';
                                if ($booking['status'] == 'cancelled') $statusClass = 'status-cancelled';
                                if ($booking['status'] == 'pending') $statusClass = 'status-pending';
                                ?>
                                <span class="status-badge <?php echo $statusClass; ?>">
                                    <?php echo ucfirst($booking['status']); ?>
                                </span>
                            </td>
                            <td>
                                <button class="btn btn-secondary" onclick="showTicket(<?php echo $booking['booking_id']; ?>)">
                                    <i class="fas fa-print"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else : ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        <span>You haven't made any bookings yet.</span>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Seat Selection -->
            <div class="seat-selection" id="seatSelection">
                <h2 class="section-title">
                    <i class="fas fa-chair"></i>
                    <span>Select Your Seats</span>
                </h2>
                
                <div class="bus-layout">
                    <div class="driver-area">
                        <i class="fas fa-truck"></i> Driver's Cabin
                    </div>
                    
                    <div class="seats-container" id="seatsContainer">
                        <!-- Seats will be loaded dynamically via JavaScript -->
                    </div>
                    
                    <div class="seat-legend">
                        <div class="legend-item">
                            <div class="legend-color legend-available"></div>
                            <span>Available</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-color legend-selected"></div>
                            <span>Selected</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-color legend-booked"></div>
                            <span>Booked</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-color legend-premium"></div>
                            <span>Premium</span>
                        </div>
                    </div>
                </div>
                
                <div class="selected-seats">
                    <h3>Selected Seats</h3>
                    <div class="selected-list" id="selectedSeatsList">
                        <!-- Selected seats will appear here -->
                    </div>
                    <div class="total-price">
                        Total: <span id="totalPrice">Rs. 0</span>
                    </div>
                </div>
                
                <div style="display: flex; justify-content: space-between; margin-top: 2rem;">
                    <button class="btn btn-secondary" onclick="showSection('searchContainer')">
                        <i class="fas fa-arrow-left"></i> Back to Buses
                    </button>
                    <button class="btn" id="proceedToPaymentBtn" disabled>
                        Proceed to Payment <i class="fas fa-arrow-right"></i>
                    </button>
                </div>
            </div>
            
            <!-- Payment Section -->
            <div class="payment-section" id="paymentSection">
                <h2 class="section-title">
                    <i class="fas fa-credit-card"></i>
                    <span>Complete Your Booking</span>
                </h2>
                
                <div class="payment-card">
                    <h3>Booking Summary</h3>
                    
                    <div class="booking-summary">
                        <div class="summary-item">
                            <span>Route:</span>
                            <span id="summaryRoute">Kathmandu → Pokhara</span>
                        </div>
                        <div class="summary-item">
                            <span>Date:</span>
                            <span id="summaryDate">20 July 2023</span>
                        </div>
                        <div class="summary-item">
                            <span>Bus:</span>
                            <span id="summaryBus">Greenline Deluxe AC</span>
                        </div>
                        <div class="summary-item">
                            <span>Seats:</span>
                            <span id="summarySeats">A3, A4 (Premium)</span>
                        </div>
                        <div class="summary-item">
                            <span>Fare:</span>
                            <span id="summaryFare">Rs. 3,600</span>
                        </div>
                        <div class="summary-item summary-total">
                            <span>Total Amount:</span>
                            <span id="summaryTotal">Rs. 3,600</span>
                        </div>
                    </div>
                    
                    <h3 style="margin: 2rem 0 1rem;">Select Payment Method</h3>
                    
                    <div class="payment-methods">
                        <div class="payment-method khalti selected" onclick="selectPayment('khalti')">
                            <i class="fas fa-wallet"></i>
                            <h4>Khalti</h4>
                            <p>Mobile Wallet Payment</p>
                        </div>
                        <div class="payment-method esewa" onclick="selectPayment('esewa')">
                            <i class="fas fa-mobile-alt"></i>
                            <h4>eSewa</h4>
                            <p>Digital Wallet Payment</p>
                        </div>
                    </div>
                    
                    <div id="khaltiForm" class="payment-form">
                        <div class="form-group">
                            <label>Pay with Khalti</label>
                            <p>Complete payment by scanning the QR code or entering your Khalti ID</p>
                        </div>
                        <div class="form-group" style="text-align: center;">
                            <div class="ticket-qr">
                                <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=khalti:payment:1234567890" alt="Khalti QR Code">
                                <p>Scan to Pay with Khalti</p>
                            </div>
                        </div>
                    </div>
                    
                    <div id="esewaForm" class="payment-form" style="display: none;">
                        <div class="form-group">
                            <label>Pay with eSewa</label>
                            <p>Complete payment by scanning the QR code or entering your eSewa ID</p>
                        </div>
                        <div class="form-group" style="text-align: center;">
                            <div class="ticket-qr">
                                <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=esewa:payment:9876543210" alt="eSewa QR Code">
                                <p>Scan to Pay with eSewa</p>
                            </div>
                        </div>
                    </div>
                    
                    <div style="display: flex; justify-content: space-between; margin-top: 2rem;">
                        <button class="btn btn-secondary" onclick="showSection('seatSelection')">
                            <i class="fas fa-arrow-left"></i> Back to Seats
                        </button>
                        <button class="btn btn-success" onclick="completeBooking()">
                            <i class="fas fa-check-circle"></i> Confirm Payment
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Ticket View -->
            <div class="ticket-view" id="ticketView" style="display: none;">
                <div class="ticket-header">
                    <h2>Your Bus Ticket</h2>
                    <p>Booking ID: <strong id="ticketId">#B-28374</strong></p>
                </div>
                
                <div class="ticket-details">
                    <div>
                        <h3>Departure</h3>
                        <p class="bus-time">07:30 AM</p>
                        <p class="bus-location">Kathmandu</p>
                        <p>20 July 2023</p>
                    </div>
                    
                    <div class="bus-duration">
                        <i class="fas fa-arrow-right fa-2x"></i>
                        <div>7h 30m</div>
                    </div>
                    
                    <div>
                        <h3>Arrival</h3>
                        <p class="bus-time">03:00 PM</p>
                        <p class="bus-location">Pokhara</p>
                        <p>20 July 2023</p>
                    </div>
                </div>
                
                <div class="ticket-info">
                    <div>
                        <h4>Passenger Details</h4>
                        <p><strong>Name:</strong> <?php echo htmlspecialchars($user['name']); ?></p>
                        <p><strong>Seats:</strong> A3, A4 (Premium)</p>
                        <p><strong>Bus:</strong> Greenline Deluxe AC</p>
                        <p><strong>Bus No:</strong> BA 2 KHA 2345</p>
                    </div>
                    
                    <div>
                        <h4>Payment Details</h4>
                        <p><strong>Amount:</strong> Rs. 3,600</p>
                        <p><strong>Payment Method:</strong> Khalti</p>
                        <p><strong>Transaction ID:</strong> TXN-987654321</p>
                        <p><strong>Status:</strong> <span class="status-badge status-confirmed">Confirmed</span></p>
                    </div>
                </div>
                
                <div style="text-align: center; margin-top: 2rem;">
                    <div class="ticket-qr">
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=OBTS-TICKET-B28374" alt="Ticket QR Code">
                        <p>Scan for verification</p>
                    </div>
                </div>
                
                <div style="text-align: center; margin-top: 2rem;">
                    <button class="btn" onclick="printTicket()">
                        <i class="fas fa-print"></i> Print Ticket
                    </button>
                    <button class="btn btn-secondary" onclick="showSection('bookingHistory')">
                        <i class="fas fa-arrow-left"></i> Back to History
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Profile Update Modal -->
    <div class="modal" id="profileModal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeProfileModal()">&times;</span>
            <h2 class="section-title">
                <i class="fas fa-user-edit"></i>
                <span>Update Your Profile</span>
            </h2>
            <form method="POST">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="name">Full Name</label>
                        <input type="text" class="form-control" id="name" name="name" 
                               value="<?php echo htmlspecialchars($user['name']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" class="form-control" id="email" name="email" 
                               value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <input type="text" class="form-control" id="phone" name="phone" 
                               value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="address">Address</label>
                        <input type="text" class="form-control" id="address" name="address" 
                               value="<?php echo htmlspecialchars($user['address'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="password">New Password (Leave blank to keep current)</label>
                        <input type="password" class="form-control" id="password" name="password">
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm Password</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password">
                    </div>
                </div>
                <button type="submit" name="update_profile" class="btn">
                    <i class="fas fa-save"></i> Update Profile
                </button>
            </form>
        </div>
    </div>
    
    <!-- Footer -->
    <footer>
        <div class="footer-content">
            <div class="footer-section">
                <h4>About OBTS</h4>
                <p>OBTS is Nepal's premier bus service provider, offering comfortable and reliable transportation across the country since 2010.</p>
                <p>We prioritize safety, comfort, and punctuality to make your journey memorable.</p>
            </div>
            
            <div class="footer-section">
                <h4>Quick Links</h4>
                <a href="#"><i class="fas fa-chevron-right"></i> Home</a>
                <a href="#"><i class="fas fa-chevron-right"></i> Bus Schedule</a>
                <a href="#"><i class="fas fa-chevron-right"></i> Tour Packages</a>
                <a href="#"><i class="fas fa-chevron-right"></i> Contact Us</a>
            </div>
            
            <div class="footer-section">
                <h4>Contact Information</h4>
                <p><i class="fas fa-map-marker-alt"></i> Bharatpur, Chitwan, Nepal</p>
                <p><i class="fas fa-phone"></i> +977-9865942413</p>
                <p><i class="fas fa-envelope"></i> info@obts.com</p>
                <p><i class="fas fa-clock"></i> 24/7 Customer Support</p>
            </div>
        </div>
        
        <div class="footer-bottom">
            <p>&copy; 2023 OBTS. All rights reserved. | Designed with <i class="fas fa-heart" style="color: var(--accent);"></i> for Nepal</p>
        </div>
    </footer>
    <script>
// Current booking state
let currentBooking = {
    busId: '',
    busName: '',
    basePrice: 0,
    selectedSeats: [],
    totalPrice: 0,
    departure: '',
    destination: '',
    date: ''
};

// Function to show selected section
function showSection(sectionId) {
    // Hide all sections
    document.querySelectorAll('.profile-form, .search-container, .booking-history, .bus-results, .seat-selection, .payment-section, .ticket-view').forEach(section => {
        section.style.display = 'none';
    });
    
    // Show selected section
    const section = document.getElementById(sectionId);
    if (section) {
        section.style.display = 'block';
    }
    
    // Update active link
    document.querySelectorAll('.sidebar a').forEach(link => {
        link.classList.remove('active');
    });
    
    // Set today as default travel date
    if (sectionId === 'searchContainer') {
        const today = new Date().toISOString().split('T')[0];
        const dateInput = document.getElementById('travel_date');
        if (dateInput) {
            dateInput.value = today;
        }
    }
    
    // Reset payment forms
    if (sectionId === 'paymentSection') {
        const khaltiForm = document.getElementById('khaltiForm');
        const esewaForm = document.getElementById('esewaForm');
        if (khaltiForm && esewaForm) {
            khaltiForm.style.display = 'block';
            esewaForm.style.display = 'none';
        }
    }
}

// Initialize the dashboard
document.addEventListener('DOMContentLoaded', function() {
    showSection('searchContainer');
    
    // Initialize date picker with min date as today
    const dateInput = document.getElementById('travel_date');
    if (dateInput) {
        dateInput.min = new Date().toISOString().split('T')[0];
    }
});

function selectBus(busId, busName, basePrice, departure, destination, date) {
    currentBooking = {
        busId,
        busName,
        basePrice,
        selectedSeats: [],
        totalPrice: 0,
        departure,
        destination,
        date
    };
    
    // Fetch seat layout 
    fetchSeatLayout(busId);
    
    showSection('seatSelection');
    showNotification('Please select your preferred seats', 'info');
}

function fetchSeatLayout(busId) {
    const seatsContainer = document.getElementById('seatsContainer');
    if (!seatsContainer) return;
    
    seatsContainer.innerHTML = '';
    
    // Create driver area
    const driverArea = document.createElement('div');
    driverArea.className = 'driver-area';
    driverArea.innerHTML = '<i class="fas fa-truck"></i> Driver\'s Cabin';
    seatsContainer.appendChild(driverArea);
    
    // Fetch seat data from server (mock data for example)
    // In a real app, you would fetch this from your database
    const seatData = [
        { number: 'A1', type: 'regular', booked: false },
        { number: 'A2', type: 'regular', booked: false },
        { number: 'A3', type: 'premium', booked: false },
        { number: 'A4', type: 'premium', booked: false },
        { number: 'B1', type: 'regular', booked: true },
        { number: 'B2', type: 'regular', booked: false },
        { number: 'B3', type: 'regular', booked: false },
        { number: 'B4', type: 'regular', booked: false },
        // Add more seats as needed
    ];
    
    // Group seats into rows of 4 (2 on left, space, 2 on right)
    const seatRows = [];
    for (let i = 0; i < seatData.length; i += 4) {
        seatRows.push(seatData.slice(i, i + 4));
    }
    
    // Create seat layout
    seatRows.forEach(row => {
        const rowDiv = document.createElement('div');
        rowDiv.className = 'seat-row';
        
        // Left side seats (first 2 in array)
        const leftSeat1 = createSeatElement(row[0]);
        const leftSeat2 = createSeatElement(row[1]);
        
        // Space between
        const spaceDiv = document.createElement('div');
        spaceDiv.className = 'aisle-space';
        
        // Right side seats (next 2 in array)
        const rightSeat1 = row[2] ? createSeatElement(row[2]) : null;
        const rightSeat2 = row[3] ? createSeatElement(row[3]) : null;
        
        // Append elements to row
        rowDiv.appendChild(leftSeat1);
        rowDiv.appendChild(leftSeat2);
        rowDiv.appendChild(spaceDiv);
        if (rightSeat1) rowDiv.appendChild(rightSeat1);
        if (rightSeat2) rowDiv.appendChild(rightSeat2);
        
        seatsContainer.appendChild(rowDiv);
    });
    
    // Add seat selection event listeners
    document.querySelectorAll('.seat.available').forEach(seat => {
        seat.addEventListener('click', function() {
            this.classList.toggle('selected');
            updateSelectedSeats();
        });
    });
}

function createSeatElement(seat) {
    if (!seat) return document.createElement('div'); // Empty div if no seat
    
    const seatElement = document.createElement('div');
    seatElement.className = `seat ${seat.booked ? 'booked' : 'available'} ${seat.type === 'premium' ? 'premium' : ''}`;
    
    if (!seat.booked) {
        seatElement.dataset.seat = seat.number;
    }
    
    seatElement.textContent = seat.number;
    return seatElement;
}
        
function updateSelectedSeats() {
    const selectedSeats = document.querySelectorAll('.seat.selected');
    const selectedSeatsList = document.getElementById('selectedSeatsList');
    if (!selectedSeatsList) return;
    
    selectedSeatsList.innerHTML = '';
    currentBooking.selectedSeats = [];
    currentBooking.totalPrice = 0;
    
    selectedSeats.forEach(seat => {
        const seatNum = seat.dataset.seat;
        if (!seatNum) return;
        
        const isPremium = seat.classList.contains('premium');
        const price = isPremium ? currentBooking.basePrice + 600 : currentBooking.basePrice;
        
        currentBooking.totalPrice += price;
        currentBooking.selectedSeats.push({
            number: seatNum,
            price: price,
            premium: isPremium
        });
        
        const seatTag = document.createElement('div');
        seatTag.className = `seat-tag ${isPremium ? 'premium' : ''}`;
        seatTag.innerHTML = `
            ${seatNum} 
            <span>Rs. ${price}</span>
            <i class="fas fa-times" onclick="deselectSeat('${seatNum}')"></i>
        `;
        
        selectedSeatsList.appendChild(seatTag);
    });
    
    const totalPriceElement = document.getElementById('totalPrice');
    if (totalPriceElement) {
        totalPriceElement.textContent = `Rs. ${currentBooking.totalPrice}`;
    }
    
    // Enable/disable proceed button
    const proceedBtn = document.getElementById('proceedToPaymentBtn');
    if (proceedBtn) {
        proceedBtn.disabled = currentBooking.selectedSeats.length === 0;
        if (currentBooking.selectedSeats.length > 0) {
            proceedBtn.onclick = function() {
                preparePaymentSummary();
                showSection('paymentSection');
            };
        }
    }
}
        
function deselectSeat(seatNum) {
    const seat = document.querySelector(`.seat[data-seat="${seatNum}"]`);
    if (seat) {
        seat.classList.remove('selected');
        updateSelectedSeats();
    }
}
        
function preparePaymentSummary() {
    const seatNumbers = currentBooking.selectedSeats.map(seat => 
        seat.number + (seat.premium ? ' (Premium)' : '')
    ).join(', ');
    
    const summaryRoute = document.getElementById('summaryRoute');
    const summaryDate = document.getElementById('summaryDate');
    const summaryBus = document.getElementById('summaryBus');
    const summarySeats = document.getElementById('summarySeats');
    const summaryFare = document.getElementById('summaryFare');
    const summaryTotal = document.getElementById('summaryTotal');
    
    if (summaryRoute) summaryRoute.textContent = `${currentBooking.departure} → ${currentBooking.destination}`;
    if (summaryDate) summaryDate.textContent = currentBooking.date;
    if (summaryBus) summaryBus.textContent = currentBooking.busName;
    if (summarySeats) summarySeats.textContent = seatNumbers;
    if (summaryFare) summaryFare.textContent = `Rs. ${currentBooking.totalPrice}`;
    if (summaryTotal) summaryTotal.textContent = `Rs. ${currentBooking.totalPrice}`;
}
        
function selectPayment(method) {
    document.querySelectorAll('.payment-method').forEach(paymentMethod => {
        paymentMethod.classList.remove('selected');
    });
    
    const selectedMethod = document.querySelector(`.payment-method.${method}`);
    if (selectedMethod) {
        selectedMethod.classList.add('selected');
    }
    
    const khaltiForm = document.getElementById('khaltiForm');
    const esewaForm = document.getElementById('esewaForm');
    
    if (khaltiForm && esewaForm) {
        khaltiForm.style.display = method === 'khalti' ? 'block' : 'none';
        esewaForm.style.display = method === 'esewa' ? 'block' : 'none';
    }
}
        
function completeBooking() {
    // Generate random booking ID
    const bookingId = 'B-' + Math.floor(10000 + Math.random() * 90000);
    
    showNotification(`Booking completed successfully! Your e-ticket (#${bookingId}) has been sent to your email.`, 'success');
    
    // Simulate saving to database
    setTimeout(() => {
        showTicket(bookingId);
    }, 2000);
}
        
function showTicket(bookingId) {
    const ticketIdElement = document.getElementById('ticketId');
    if (ticketIdElement) {
        ticketIdElement.textContent = `#${bookingId}`;
    }
    showSection('ticketView');
}
        
function printTicket() {
    window.print();
    showNotification('Ticket sent to printer', 'success');
}
        
function cancelTicket() {
    showNotification('Ticket cancellation requested. Refund will be processed within 3-5 business days.', 'warning');
}
        
function rescheduleTicket() {
    showNotification('Please select a new travel date for rescheduling', 'info');
}
        
function trackTicket() {
    showNotification('Your ticket is currently on route. Estimated arrival time is 3:45 PM.', 'info');
}
        
function openProfileModal() {
    const modal = document.getElementById('profileModal');
    if (modal) {
        modal.style.display = 'flex';
    }
}
        
function closeProfileModal() {
    const modal = document.getElementById('profileModal');
    if (modal) {
        modal.style.display = 'none';
    }
}
        
function showNotification(message, type) {
    const messagesContainer = document.querySelector('.messages');
    if (!messagesContainer) return;
    
    const notification = document.createElement('div');
    notification.className = `alert alert-${type} fade-in`;
    notification.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
        <span>${message}</span>
    `;
    
    messagesContainer.prepend(notification);
    
    setTimeout(() => {
        notification.style.opacity = '0';
        setTimeout(() => {
            notification.remove();
        }, 300);
    }, 3000);
}
</script>
</body>
</html>