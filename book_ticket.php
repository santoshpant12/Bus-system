<?php
session_start();
require 'includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] === 'admin') {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $route_id = intval($_POST['route_id'] ?? 0);
    $seat_no = intval($_POST['seat_no'] ?? 0);
    $payment_method = $_POST['payment_method'] ?? '';

    if ($route_id <= 0 || $seat_no <= 0 || !in_array($payment_method, ['eSewa', 'Khalti'])) {
        $_SESSION['error'] = "Please select a valid route, seat number, and payment method.";
        header("Location: dashboard.php");
        exit();
    }

    // Check if seat is already booked on this route and not cancelled
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE route_id = ? AND seat_no = ? AND status = 'booked'");
    $stmt->execute([$route_id, $seat_no]);
    $count = $stmt->fetchColumn();

    if ($count > 0) {
        $_SESSION['error'] = "The seat number $seat_no is already booked for the selected route.";
        header("Location: dashboard.php");
        exit();
    }

    // Insert booking
    $stmt = $pdo->prepare("INSERT INTO bookings (user_id, route_id, seat_no, booking_time) VALUES (?, ?, ?, NOW())");
    $stmt->execute([$user_id, $route_id, $seat_no]);
    $booking_id = $pdo->lastInsertId();

    // Payment amount - fixed fare for example
    $fare_amount = 500.00;

    // Insert payment record with completed status for simulation
    $stmt = $pdo->prepare("INSERT INTO payments (booking_id, method, status, amount) VALUES (?, ?, 'completed', ?)");
    $stmt->execute([$booking_id, $payment_method, $fare_amount]);

    $_SESSION['message'] = "Ticket booked successfully! Your seat number is $seat_no.";
    header("Location: dashboard.php");
    exit();
} else {
    // Invalid request
    header("Location: dashboard.php");
    exit();
}
