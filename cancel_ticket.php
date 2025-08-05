<?php
session_start();
require 'includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] === 'admin') {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $booking_id = intval($_POST['booking_id'] ?? 0);
    $user_id = $_SESSION['user_id'];

    if ($booking_id <= 0) {
        $_SESSION['error'] = "Invalid booking.";
        header("Location: dashboard.php");
        exit();
    }

    // Get booking and route info for this user
    $stmt = $pdo->prepare("
        SELECT b.status, r.departure_time 
        FROM bookings b 
        JOIN routes r ON b.route_id = r.route_id 
        WHERE b.booking_id = ? AND b.user_id = ?");
    $stmt->execute([$booking_id, $user_id]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$booking) {
        $_SESSION['error'] = "Booking not found.";
        header("Location: dashboard.php");
        exit();
    }

    if ($booking['status'] === 'cancelled') {
        $_SESSION['error'] = "This booking has already been cancelled.";
        header("Location: dashboard.php");
        exit();
    }

    $now = new DateTime();
    $departure = new DateTime($booking['departure_time']);
    $diff = $now->diff($departure);
    $hours_left = ($diff->days * 24) + $diff->h + $diff->i / 60;

    $full_fare = 500.00;  // Fixed fare for refund calculation

    if ($hours_left > 24) {
        $refund = $full_fare;
    } elseif ($hours_left > 12) {
        $refund = $full_fare / 2;
    } else {
        $refund = 0;
    }

    // Update booking status and refund amount
    $stmt = $pdo->prepare("UPDATE bookings SET status = 'cancelled', refund_amount = ? WHERE booking_id = ?");
    $stmt->execute([$refund, $booking_id]);

    // Update payment status to refunded
    $stmt = $pdo->prepare("UPDATE payments SET status = 'refunded' WHERE booking_id = ?");
    $stmt->execute([$booking_id]);

    $_SESSION['message'] = "Ticket cancelled. Refund amount: NPR " . number_format($refund, 2);
    header("Location: dashboard.php");
    exit();
} else {
    header("Location: dashboard.php");
    exit();
}
