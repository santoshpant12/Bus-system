<?php
require 'includes/db.php';

$postData = json_decode(file_get_contents('php://input'), true);

$token = $postData['token'] ?? '';
$amount = $postData['amount'] ?? 0;
$route_id = $postData['route_id'] ?? 0;
$seat_no = $postData['seat_no'] ?? 0;

if (!$token || !$amount) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid request']);
    exit();
}

$secret_key = 'YOUR_KHALTI_SECRET_KEY';

$ch = curl_init();

curl_setopt($ch, CURLOPT_URL, "https://khalti.com/api/v2/payment/verify/");
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
    "token" => $token,
    "amount" => $amount
]));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Authorization: Key $secret_key",
    "Content-Type: application/json"
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$response = curl_exec($ch);
curl_close($ch);

$data = json_decode($response, true);

if (isset($data['idx'])) {
    // Payment verified successfully
    // Find latest pending payment record for user and update status completed

    session_start();
    $user_id = $_SESSION['user_id'] ?? 0;

    if (!$user_id) {
        echo json_encode(['error' => 'User session expired']);
        exit();
    }

    // Find user's pending payment for given route and seat_no (simplified)
    $stmt = $pdo->prepare("SELECT b.booking_id FROM bookings b
        JOIN payments p ON b.booking_id = p.booking_id
        WHERE b.user_id = ? AND b.route_id = ? AND b.seat_no = ? AND p.status = 'pending' ORDER BY b.booking_time DESC LIMIT 1");
    $stmt->execute([$user_id, $route_id, $seat_no]);
    $booking_id = $stmt->fetchColumn();

    if (!$booking_id) {
        echo json_encode(['error' => 'Booking not found']);
        exit();
    }

    $stmt = $pdo->prepare("UPDATE payments SET status = 'completed' WHERE booking_id = ?");
    $stmt->execute([$booking_id]);

    echo json_encode(['success' => true]);
} else {
    http_response_code(400);
    echo json_encode(['error' => 'Verification failed']);
}
