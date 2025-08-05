<?php
require_once '../Includes/db.php';

header('Content-Type: application/json');

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'Booking ID not provided']);
    exit();
}

$bookingId = $_GET['id'];

try {
    // Get booking details
    $stmt = $pdo->prepare("
        SELECT 
            b.*,
            u.name as user_name,
            u.email as user_email,
            bus.bus_number,
            bus.bus_name,
            bus.departure_time,
            r.departure_city,
            r.destination_city,
            p.amount as paid_amount,
            p.status as payment_status
        FROM bookings b
        JOIN users u ON b.user_id = u.user_id
        JOIN buses bus ON b.bus_id = bus.bus_id
        JOIN routes r ON bus.route_id = r.route_id
        LEFT JOIN payments p ON b.booking_id = p.booking_id
        WHERE b.booking_id = ?
    ");
    $stmt->execute([$bookingId]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$booking) {
        echo json_encode(['success' => false, 'message' => 'Booking not found']);
        exit();
    }

    // Get booked seats
    $stmt = $pdo->prepare("
        SELECT bs.*, s.seat_number, s.seat_type, s.deck
        FROM booking_seats bs
        JOIN seats s ON bs.seat_id = s.seat_id
        WHERE bs.booking_id = ?
    ");
    $stmt->execute([$bookingId]);
    $seats = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $booking['seats'] = $seats;

    echo json_encode(['success' => true, 'data' => $booking]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}