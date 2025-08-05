<?php
session_start();
require 'includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] === 'admin') {
    header('Location: login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['payment_gateway'])) {
    $user_id = $_SESSION['user_id'];
    $route_id = intval($_POST['route_id']);
    $seat_no = intval($_POST['seat_no']);
    $gateway = $_POST['payment_gateway'];

    if ($route_id <= 0 || $seat_no <= 0) {
        $_SESSION['error'] = 'Invalid route or seat.';
        header('Location: dashboard.php');
        exit();
    }

    // Check seat availability
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE route_id = ? AND seat_no = ? AND status = 'booked'");
    $stmt->execute([$route_id, $seat_no]);
    if ($stmt->fetchColumn() > 0) {
        $_SESSION['error'] = 'Seat already booked.';
        header('Location: dashboard.php');
        exit();
    }

    // Insert booking as pending payment
    $stmt = $pdo->prepare("INSERT INTO bookings (user_id, route_id, seat_no, booking_time, status) VALUES (?, ?, ?, NOW(), 'booked')");
    $stmt->execute([$user_id, $route_id, $seat_no]);
    $booking_id = $pdo->lastInsertId();

    // Insert payment status pending
    $fare_amount = 500.00;  // Fixed fare for example

    $stmt = $pdo->prepare("INSERT INTO payments (booking_id, method, status, amount) VALUES (?, ?, 'pending', ?)");
    $stmt->execute([$booking_id, $gateway, $fare_amount]);

    if ($gateway === 'esewa') {
        // Redirect to eSewa payment URL
        $merchant_code = 'YOUR_ESEWA_MERCHANT_ID';
        $su_url = 'https://yourdomain.com/esewa_success.php';
        $fu_url = 'https://yourdomain.com/esewa_fail.php';

        $url = "https://esewa.com.np/epay/main?";
        $url .= http_build_query([
            'amt' => $fare_amount,
            'scd' => $merchant_code,
            'pid' => $booking_id,
            'su' => $su_url,
            'fu' => $fu_url
        ]);

        header("Location: $url");
        exit();
    } else {
        // For Khalti payment, payment is handled in frontend, so redirect back with success message for client to do payment
        $_SESSION['message'] = "Proceed with Khalti payment via widget.";
        header('Location: dashboard.php');
        exit();
    }
} else {
    header('Location: dashboard.php');
    exit();
}
