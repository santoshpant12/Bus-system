<?php
require 'includes/db.php';

$amt = $_GET['amt'] ?? '';
$pid = $_GET['pid'] ?? '';
$rid = $_GET['refId'] ?? '';
$merchant_code = 'YOUR_ESEWA_MERCHANT_ID';

if (!$amt || !$pid || !$rid) {
    die('Invalid response from eSewa.');
}

$curl = curl_init();
curl_setopt_array($curl, [
    CURLOPT_URL => "https://esewa.com.np/epay/transrec",
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query([
        'amt' => $amt,
        'scd' => $merchant_code,
        'pid' => $pid,
        'rid' => $rid
    ]),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYHOST => 2,
    CURLOPT_SSL_VERIFYPEER => 1,
]);

$response = curl_exec($curl);
curl_close($curl);

if (strpos($response, "Success") !== false) {
    // Update payment to completed
    $stmt = $pdo->prepare("UPDATE payments SET status = 'completed' WHERE booking_id = ?");
    $stmt->execute([$pid]);

    header("Location: dashboard.php?message=Payment+Successful");
} else {
    // Update payment to failed
    $stmt = $pdo->prepare("UPDATE payments SET status = 'failed' WHERE booking_id = ?");
    $stmt->execute([$pid]);

    header("Location: dashboard.php?error=Payment+Verification+Failed");
}
exit();
