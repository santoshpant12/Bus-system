<?php 
// error_reporting(E_ALL);
// ini_set('display_errors', 1);
// header('Content-Type: application/json');

session_start();
require_once 'includes/db.php';

// Enhanced authentication check
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Check if user is admin
$stmt = $pdo->prepare("SELECT role FROM users WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || $user['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Get admin details
$stmt = $pdo->prepare("SELECT user_id, name, email, phone, created_at FROM users WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

// Count data for dashboard
try {
    $counts = [
        'users' => $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
        'buses' => $pdo->query("SELECT COUNT(*) FROM buses WHERE status = 'active'")->fetchColumn(),
        'routes' => $pdo->query("SELECT COUNT(*) FROM routes")->fetchColumn(),
        'bookings' => $pdo->query("SELECT COUNT(*) FROM bookings WHERE DATE(booking_date) = CURDATE()")->fetchColumn(),
        'payments' => $pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'completed' AND DATE(payment_date) = CURDATE()")->fetchColumn(),
        'operators' => $pdo->query("SELECT COUNT(*) FROM operators")->fetchColumn(),
        'revenue_today' => $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'completed' AND DATE(payment_date) = CURDATE()")->fetchColumn(),
        'revenue_month' => $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'completed' AND MONTH(payment_date) = MONTH(CURRENT_DATE())")->fetchColumn()
    ];
} catch (PDOException $e) {
    $counts = [
        'users' => 0,
        'buses' => 0,
        'routes' => 0,
        'bookings' => 0,
        'payments' => 0,
        'operators' => 0,
        'revenue_today' => 0,
        'revenue_month' => 0
    ];
}

// Handle AJAX requests
if (isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    $allowedActions = [
        // User Management
        'get_users', 'get_user', 'add_user', 'update_user', 'delete_user',
        // Bus Management
        'get_buses', 'get_bus', 'add_bus', 'update_bus', 'delete_bus',
        // Route Management
        'get_routes', 'get_route', 'add_route', 'update_route', 'delete_route',
        // Operator Management
        'get_operators', 'get_operator', 'add_operator', 'update_operator', 'delete_operator',
        // Booking Management
        'get_bookings', 'get_booking', 'cancel_booking',
        // Payment Monitoring
        'get_payments', 'get_payment', 'refund_payment',
        // Reports
        'get_booking_reports', 'get_revenue_stats', 'get_report_charts',
        // System Settings
        'get_settings', 'update_settings',
        // Payment Gateway Settings
        'get_gateway_settings', 'update_gateway_settings',
        // Audit Logs
        'get_audit_logs', 'clear_audit_logs',
        // Dashboard Data
        'get_dashboard_data'
    ];
    
    if (!in_array($_GET['action'], $allowedActions)) {
        echo json_encode(['error' => 'Invalid action']);
        exit();
    }
    
    try {
        switch ($_GET['action']) {
            // User Management
            case 'get_users':
                $stmt = $pdo->query("SELECT * FROM users");
                echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
                break;
                
            case 'get_user':
                $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
                $stmt->execute([$_GET['id']]);
                echo json_encode($stmt->fetch(PDO::FETCH_ASSOC));
                break;
                
            case 'add_user':
                $data = json_decode(file_get_contents('php://input'), true);
                $password = password_hash($data['password'], PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password, role, status) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$data['name'], $data['email'], $data['phone'], $password, $data['role'], $data['status']]);
                echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
                break;
                
            case 'update_user':
                $data = json_decode(file_get_contents('php://input'), true);
                if (isset($data['password'])) {
                    $password = password_hash($data['password'], PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE users SET name=?, email=?, phone=?, password=?, role=?, status=? WHERE user_id=?");
                    $stmt->execute([$data['name'], $data['email'], $data['phone'], $password, $data['role'], $data['status'], $data['user_id']]);
                } else {
                    $stmt = $pdo->prepare("UPDATE users SET name=?, email=?, phone=?, role=?, status=? WHERE user_id=?");
                    $stmt->execute([$data['name'], $data['email'], $data['phone'], $data['role'], $data['status'], $data['user_id']]);
                }
                echo json_encode(['success' => true]);
                break;
                
            case 'delete_user':
                $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = ?");
                $stmt->execute([$_GET['id']]);
                echo json_encode(['success' => true]);
                break;
                
            // Bus Management
            function extract_type_name(array $data): string {
    if (!empty($data['bus_type'])) {
        return trim($data['bus_type']);
    } elseif (!empty($data['type'])) {
        return trim($data['type']);
    }
    return '';
}

case 'get_bus_types':
    $stmt = $pdo->query("SELECT type_id, bus_type AS type, seat_capacity FROM bus_types");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    break;


case 'get_buses':
    $stmt = $pdo->query("SELECT b.*, o.company_name, 
                        CONCAT(r.departure_city, ' → ', r.destination_city) AS route,
                        bt.bus_type AS type, bt.seat_capacity AS capacity
                        FROM buses b
                        LEFT JOIN operators o ON b.operator_id = o.operator_id
                        LEFT JOIN routes r ON b.route_id = r.route_id
                        LEFT JOIN bus_types bt ON b.type_id = bt.type_id");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    break;

// get_bus
case 'get_buses':
    $stmt = $pdo->query("SELECT b.*, o.company_name, 
                        CONCAT(r.departure_city, ' → ', r.destination_city) AS route,
                        bt.bus_type AS type, bt.seat_capacity AS capacity
                        FROM buses b
                        LEFT JOIN operators o ON b.operator_id = o.operator_id
                        LEFT JOIN routes r ON b.route_id = r.route_id
                        LEFT JOIN bus_types bt ON b.type_id = bt.type_id");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    break;

// Add new bus
case 'add_bus':
    $data = json_decode(file_get_contents('php://input'), true);
    
    // Validate required fields
    $required = ['bus_number', 'bus_name', 'operator_id', 'route_id', 'type_id', 'status'];
    foreach ($required as $field) {
        if (!isset($data[$field]) || empty($data[$field])) {
            echo json_encode(['success' => false, 'error' => "Missing required field: $field"]);
            exit;
        }
    }

    try {
        $pdo->beginTransaction();

        // Verify the bus type exists
        $stmt = $pdo->prepare("SELECT type_id FROM bus_types WHERE type_id = ?");
        $stmt->execute([$data['type_id']]);
        $busType = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$busType) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'error' => "Invalid bus type specified. Please select a valid bus type."]);
            exit;
        }

        // Insert the bus
        $stmt = $pdo->prepare("INSERT INTO buses 
            (bus_number, bus_name, operator_id, route_id, type_id, status)
            VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            trim($data['bus_number']),
            trim($data['bus_name']),
            $data['operator_id'],
            $data['route_id'],
            $data['type_id'],
            trim($data['status'])
        ]);

        $newId = $pdo->lastInsertId();
        $pdo->commit();

        echo json_encode(['success' => true, 'id' => $newId]);
    } catch (PDOException $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
    }
    break;

function extract_type_name($data) {
    if (!empty($data['bus_type'])) {
        return trim($data['bus_type']);
    } elseif (!empty($data['type'])) {
        return trim($data['type']);
    } else {
        return '';
    }
}

// Update bus
case 'update_bus':
    $data = json_decode(file_get_contents('php://input'), true);

    // Validate required fields
    $required = ['bus_id', 'bus_number', 'bus_name', 'operator_id', 'route_id', 'type_id', 'status'];
    foreach ($required as $field) {
        if (!isset($data[$field])) {
            echo json_encode(['success' => false, 'error' => "Missing required field: $field"]);
            exit;
        }
    }

    try {
        $pdo->beginTransaction();

        // Get bus type details
        $stmt = $pdo->prepare("SELECT seat_capacity FROM bus_types WHERE type_id = ?");
        $stmt->execute([$data['type_id']]);
        $busType = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$busType) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'error' => 'Invalid bus type specified']);
            exit;
        }

        // Update the bus
        $stmt = $pdo->prepare("UPDATE buses SET 
            bus_number = ?, 
            bus_name = ?, 
            operator_id = ?, 
            route_id = ?, 
            type_id = ?,
            status = ?
            WHERE bus_id = ?");
        $stmt->execute([
            trim($data['bus_number']),
            trim($data['bus_name']),
            $data['operator_id'],
            $data['route_id'],
            $data['type_id'],
            trim($data['status']),
            $data['bus_id']
        ]);

        $pdo->commit();
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
    }
    break;

// Delete bus
case 'delete_bus':
    $stmt = $pdo->prepare("DELETE FROM buses WHERE bus_id = ?");
    $stmt->execute([$_GET['id']]);
    echo json_encode(['success' => $stmt->rowCount() > 0]);
    break;

// Get available bus types
case 'get_bus_types':
    $stmt = $pdo->query("SELECT type_id, bus_type AS type, seat_capacity FROM bus_types");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    break;
                
            // Route Management
            case 'get_routes':
                $stmt = $pdo->query("SELECT * FROM routes");
                echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
                break;
                
            case 'get_route':
                $stmt = $pdo->prepare("SELECT * FROM routes WHERE route_id = ?");
                $stmt->execute([$_GET['id']]);
                echo json_encode($stmt->fetch(PDO::FETCH_ASSOC));
                break;
                
            case 'add_route':
                $data = json_decode(file_get_contents('php://input'), true);
                $stmt = $pdo->prepare("INSERT INTO routes (departure_city, destination_city, distance, duration, base_fare, status) 
                                      VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $data['departure_city'], 
                    $data['destination_city'], 
                    $data['distance'], 
                    $data['duration'], 
                    $data['base_fare'], 
                    $data['status']
                ]);
                echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
                break;
                
            case 'update_route':
                $data = json_decode(file_get_contents('php://input'), true);
                $stmt = $pdo->prepare("UPDATE routes SET departure_city=?, destination_city=?, distance=?, duration=?, base_fare=?, status=? WHERE route_id=?");
                $stmt->execute([
                    $data['departure_city'], 
                    $data['destination_city'], 
                    $data['distance'], 
                    $data['duration'], 
                    $data['base_fare'], 
                    $data['status'],
                    $data['route_id']
                ]);
                echo json_encode(['success' => true]);
                break;
                
            case 'delete_route':
                $stmt = $pdo->prepare("DELETE FROM routes WHERE route_id = ?");
                $stmt->execute([$_GET['id']]);
                echo json_encode(['success' => true]);
                break;
                
            // Operator Management
            case 'get_operators':
                $stmt = $pdo->query("SELECT * FROM operators");
                echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
                break;
                
            case 'get_operator':
                $stmt = $pdo->prepare("SELECT * FROM operators WHERE operator_id = ?");
                $stmt->execute([$_GET['id']]);
                echo json_encode($stmt->fetch(PDO::FETCH_ASSOC));
                break;
                
           // In your AJAX case for adding an operator:
case 'add_operator':
    $data = json_decode(file_get_contents('php://input'), true);
    
    // Validate required fields
    $required = ['company_name', 'contact_person', 'email', 'phone', 'address'];
    foreach ($required as $field) {
        if (empty($data[$field])) {
            echo json_encode(['error' => "Missing required field: $field"]);
            exit;
        }
    }

    try {
        $pdo->beginTransaction();
        
        // First create the user account
        $userSql = "INSERT INTO users (name, email, phone, password_hash, role, status) 
                    VALUES (?, ?, ?, ?, 'operator', 'active')";
        $password_hash = password_hash('temp_password', PASSWORD_DEFAULT);
        $userStmt = $pdo->prepare($userSql);
        $userStmt->execute([
            $data['company_name'], // Using company_name as the user's name
            $data['email'],
            $data['phone'],
            $password_hash
        ]);
        $user_id = $pdo->lastInsertId();
        
        // Then create the operator record
        $operatorSql = "INSERT INTO operators 
                       (user_id, company_name, contact_person, contact_phone, contact_email, office_address, status) 
                       VALUES (?, ?, ?, ?, ?, ?, 'active')";
        $operatorStmt = $pdo->prepare($operatorSql);
        $operatorStmt->execute([
            $user_id,
            $data['company_name'],
            $data['contact_person'],
            $data['phone'],
            $data['email'],
            $data['address']
        ]);
        
        $pdo->commit();
        echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
    break;
                
            case 'update_operator':
                $data = json_decode(file_get_contents('php://input'), true);
                $stmt = $pdo->prepare("UPDATE operators SET company_name=?, contact_person=?, contact_email=?, contact_phone=?, office_address=?, status=? WHERE operator_id=?");
                $stmt->execute([
                    $data['company_name'], 
                    $data['contact_person'], 
                    $data['email'], 
                    $data['phone'], 
                    $data['address'], 
                    $data['status'],
                    $data['operator_id']
                ]);
                echo json_encode(['success' => true]);
                break;
                
            case 'delete_operator':
                $stmt = $pdo->prepare("DELETE FROM operators WHERE operator_id = ?");
                $stmt->execute([$_GET['id']]);
                echo json_encode(['success' => true]);
                break;
                
            // Booking Management
            case 'get_bookings':
                $status = isset($_GET['status']) ? $_GET['status'] : 'all';
                $query = "SELECT b.*, u.name as user_name, bs.bus_name, 
                         CONCAT(r.departure_city, ' to ', r.destination_city) as route
                         FROM bookings b
                         JOIN users u ON b.user_id = u.user_id
                         JOIN buses bs ON b.bus_id = bs.bus_id
                         JOIN routes r ON bs.route_id = r.route_id";
                
                if ($status !== 'all') {
                    $query .= " WHERE b.status = ?";
                    $stmt = $pdo->prepare($query);
                    $stmt->execute([$status]);
                } else {
                    $stmt = $pdo->query($query);
                }
                echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
                break;
                
            case 'get_booking':
                $stmt = $pdo->prepare("SELECT b.*, u.name as user_name, bs.bus_name, 
                                     CONCAT(r.departure_city, ' to ', r.destination_city) as route
                                     FROM bookings b
                                     JOIN users u ON b.user_id = u.user_id
                                     JOIN buses bs ON b.bus_id = bs.bus_id
                                     JOIN routes r ON bs.route_id = r.route_id
                                     WHERE b.booking_id = ?");
                $stmt->execute([$_GET['id']]);
                echo json_encode($stmt->fetch(PDO::FETCH_ASSOC));
                break;
                
            case 'cancel_booking':
                $stmt = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE booking_id = ?");
                $stmt->execute([$_GET['id']]);
                echo json_encode(['success' => true]);
                break;
                
            // Payment Monitoring
            case 'get_payments':
                $status = isset($_GET['status']) ? $_GET['status'] : 'all';
                $query = "SELECT p.*, b.booking_reference, u.name as user_name 
                         FROM payments p
                         JOIN bookings b ON p.booking_id = b.booking_id
                         JOIN users u ON b.user_id = u.user_id";
                
                if ($status !== 'all') {
                    $query .= " WHERE p.status = ?";
                    $stmt = $pdo->prepare($query);
                    $stmt->execute([$status]);
                } else {
                    $stmt = $pdo->query($query);
                }
                echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
                break;
                
            case 'get_payment':
                $stmt = $pdo->prepare("SELECT p.*, b.booking_reference, u.name as user_name 
                                      FROM payments p
                                      JOIN bookings b ON p.booking_id = b.booking_id
                                      JOIN users u ON b.user_id = u.user_id
                                      WHERE p.payment_id = ?");
                $stmt->execute([$_GET['id']]);
                echo json_encode($stmt->fetch(PDO::FETCH_ASSOC));
                break;
                
            case 'refund_payment':
                // Get payment details first
                $stmt = $pdo->prepare("SELECT * FROM payments WHERE payment_id = ?");
                $stmt->execute([$_GET['id']]);
                $payment = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$payment) {
                    echo json_encode(['error' => 'Payment not found']);
                    break;
                }
                
                // Process refund based on payment method
                $refundSuccess = false;
                $refundMessage = '';
                
                if ($payment['payment_method'] === 'esewa') {
                    // Process eSewa refund
                    $refundSuccess = processEsewaRefund($payment['transaction_id'], $payment['amount']);
                    $refundMessage = $refundSuccess ? 'eSewa refund processed successfully' : 'Failed to process eSewa refund';
                } 
                elseif ($payment['payment_method'] === 'khalti') {
                    // Process Khalti refund
                    $refundSuccess = processKhaltiRefund($payment['transaction_id'], $payment['amount']);
                    $refundMessage = $refundSuccess ? 'Khalti refund processed successfully' : 'Failed to process Khalti refund';
                }
                else {
                    // For other methods, just mark as refunded in our system
                    $refundSuccess = true;
                    $refundMessage = 'Refund marked in system';
                }
                
                if ($refundSuccess) {
                    $stmt = $pdo->prepare("UPDATE payments SET status = 'refunded', refund_date = NOW() WHERE payment_id = ?");
                    $stmt->execute([$_GET['id']]);
                    echo json_encode(['success' => true, 'message' => $refundMessage]);
                } else {
                    echo json_encode(['error' => $refundMessage]);
                }
                break;
                
            // Reports
            case 'get_booking_reports':
                $start = $_GET['start'] ?? date('Y-m-01');
                $end = $_GET['end'] ?? date('Y-m-d');
                
                $stmt = $pdo->prepare("SELECT DATE(booking_date) as booking_date, 
                                      COUNT(*) as total_bookings,
                                      SUM(total_amount) as total_revenue,
                                      AVG(total_amount) as avg_booking_value
                                      FROM bookings
                                      WHERE DATE(booking_date) BETWEEN ? AND ?
                                      GROUP BY DATE(booking_date)
                                      ORDER BY booking_date DESC");
                $stmt->execute([$start, $end]);
                echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
                break;
                
            case 'get_revenue_stats':
                $start = $_GET['start'] ?? date('Y-m-01');
                $end = $_GET['end'] ?? date('Y-m-d');
                
                $stmt = $pdo->prepare("SELECT COUNT(*) as total_bookings,
                                      COALESCE(SUM(total_amount), 0) as total_revenue,
                                      COALESCE(AVG(total_amount), 0) as avg_booking_value
                                      FROM bookings
                                      WHERE DATE(booking_date) BETWEEN ? AND ?");
                $stmt->execute([$start, $end]);
                $stats = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // Calculate completion rate
                $stmt = $pdo->prepare("SELECT 
                                      (SELECT COUNT(*) FROM bookings b
                                       JOIN payments p ON b.booking_id = p.booking_id
                                       WHERE p.status = 'completed' AND DATE(b.booking_date) BETWEEN ? AND ?) /
                                      (SELECT COUNT(*) FROM bookings WHERE DATE(booking_date) BETWEEN ? AND ?) * 100 as completion_rate");
                $stmt->execute([$start, $end, $start, $end]);
                $completion = $stmt->fetch(PDO::FETCH_ASSOC);
                
                echo json_encode(array_merge($stats, $completion));
                break;
                
            case 'get_report_charts':
                $start = $_GET['start'] ?? date('Y-m-01');
                $end = $_GET['end'] ?? date('Y-m-d');
                
                // Booking trends data (grouped by week)
                $stmt = $pdo->prepare("SELECT 
                    WEEK(booking_date) as week_num,
                    SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
                    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled
                    FROM bookings
                    WHERE DATE(booking_date) BETWEEN ? AND ?
                    GROUP BY WEEK(booking_date)
                    ORDER BY WEEK(booking_date)");
                $stmt->execute([$start, $end]);
                $bookingTrends = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Payment method distribution
                $stmt = $pdo->prepare("SELECT 
                    payment_method,
                    COUNT(*) as count
                    FROM payments
                    WHERE DATE(payment_date) BETWEEN ? AND ?
                    GROUP BY payment_method");
                $stmt->execute([$start, $end]);
                $paymentMethods = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode([
                    'bookingTrends' => [
                        'labels' => array_map(function($item) { return 'Week ' . $item['week_num']; }, $bookingTrends),
                        'confirmed' => array_column($bookingTrends, 'confirmed'),
                        'cancelled' => array_column($bookingTrends, 'cancelled')
                    ],
                    'paymentMethods' => array_column($paymentMethods, 'count')
                ]);
                break;
                
            // System Settings
            case 'get_settings':
                $stmt = $pdo->query("SELECT * FROM system_settings LIMIT 1");
                echo json_encode($stmt->fetch(PDO::FETCH_ASSOC) ?: []);
                break;
                
            case 'update_settings':
                $data = json_decode(file_get_contents('php://input'), true);
                $settings = $pdo->query("SELECT * FROM system_settings LIMIT 1")->fetch();
                
                if ($settings) {
                    $stmt = $pdo->prepare("UPDATE system_settings SET 
                                         system_name=?, timezone=?, date_format=?, items_per_page=?,
                                         currency=?, payment_methods=?, enable_discounts=?
                                         WHERE id=?");
                    $stmt->execute([
                        $data['system_name'],
                        $data['timezone'],
                        $data['date_format'],
                        $data['items_per_page'],
                        $data['currency'],
                        json_encode($data['payment_methods']),
                        $data['enable_discounts'] ? 1 : 0,
                        $settings['id']
                    ]);
                } else {
                    $stmt = $pdo->prepare("INSERT INTO system_settings 
                                         (system_name, timezone, date_format, items_per_page, currency, payment_methods, enable_discounts)
                                         VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([
                        $data['system_name'],
                        $data['timezone'],
                        $data['date_format'],
                        $data['items_per_page'],
                        $data['currency'],
                        json_encode($data['payment_methods']),
                        $data['enable_discounts'] ? 1 : 0
                    ]);
                }
                echo json_encode(['success' => true]);
                break;
                
            // Payment Gateway Settings
            case 'get_gateway_settings':
                $stmt = $pdo->query("SELECT * FROM payment_gateway_settings");
                $gateways = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Format as key-value pairs
                $result = [];
                foreach ($gateways as $gateway) {
                   $result[$gateway['gateway_name']] = json_decode($gateway['settings'], true);
                }
                echo json_encode($result);
                break;
                
            case 'update_gateway_settings':
                $data = json_decode(file_get_contents('php://input'), true);
                
                foreach ($data as $gatewayName => $settings) {
                    $existing = $pdo->prepare("SELECT * FROM payment_gateway_settings WHERE gateway_name = ?");
                    $existing->execute([$gatewayName]);
                    
                    if ($existing->fetch()) {
                        $stmt = $pdo->prepare("UPDATE payment_gateway_settings SET settings = ? WHERE gateway_name = ?");
                        $stmt->execute([json_encode($settings), $gatewayName]);
                    } else {
                        $stmt = $pdo->prepare("INSERT INTO payment_gateway_settings (gateway_name, settings) VALUES (?, ?)");
                        $stmt->execute([$gatewayName, json_encode($settings)]);
                    }
                }
                echo json_encode(['success' => true]);
                break;
                
            // Audit Logs
            case 'get_audit_logs':
                $action = isset($_GET['action_type']) ? $_GET['action_type'] : 'all';
                $query = "SELECT a.*, u.name as user_name FROM audit_logs a LEFT JOIN users u ON a.user_id = u.user_id";
                
                if ($action !== 'all') {
                    $query .= " WHERE a.action = ?";
                    $stmt = $pdo->prepare($query);
                    $stmt->execute([$action]);
                } else {
                    $stmt = $pdo->query($query);
                }
                echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
                break;
                
            case 'clear_audit_logs':
                $pdo->query("TRUNCATE TABLE audit_logs");
                echo json_encode(['success' => true]);
                break;
                
            // Dashboard Data
            case 'get_dashboard_data':
                // Get recent bookings
                $recentBookings = $pdo->query("
                    SELECT b.booking_id, b.booking_reference, u.name as user_name, bs.bus_name, 
                    CONCAT(r.departure_city, ' to ', r.destination_city) as route,
                    b.booking_date, b.total_amount, b.status
                    FROM bookings b
                    JOIN users u ON b.user_id = u.user_id
                    JOIN buses bs ON b.bus_id = bs.bus_id
                    JOIN routes r ON bs.route_id = r.route_id
                    ORDER BY b.booking_date DESC
                    LIMIT 5
                ")->fetchAll(PDO::FETCH_ASSOC);
                
                // Get chart data (simplified for example)
                $chartData = [
                    'bookings' => [120, 190, 170, 220, 250, 300],
                    'revenue' => [30000, 25000, 18000, 32000]
                ];
                
                echo json_encode([
                    'counts' => $counts,
                    'recentBookings' => $recentBookings,
                    'chartData' => $chartData
                ]);
                break;
                
            default:
                echo json_encode(['error' => 'Action not implemented']);
        }
        
        // Log the action
        if ($_GET['action'] !== 'get_audit_logs') {
            $action = $_GET['action'];
            $entity = explode('_', $action)[1] ?? 'system';
            $details = "Performed action: $action";
            
            $stmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action, entity, details, ip_address) 
                                 VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([
                $_SESSION['user_id'],
                $action,
                $entity,
                $details,
                $_SERVER['REMOTE_ADDR']
            ]);
        }
    } catch (PDOException $e) {
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    } catch (Exception $e) {
        echo json_encode(['error' => 'Error: ' . $e->getMessage()]);
    }
    exit();
}

// Helper function to process eSewa refund
function processEsewaRefund($transactionId, $amount) {
    // In a real implementation, you would call eSewa's refund API
    // This is a simplified version for demonstration
    
    // eSewa API credentials from database
    $stmt = $pdo->prepare("SELECT settings FROM payment_gateway_settings WHERE gateway_name = 'esewa'");
    $stmt->execute();
    $settings = json_decode($stmt->fetchColumn(), true);
    
    if (!$settings || !$settings['enabled']) {
        return false;
    }
    
    $apiUrl = $settings['sandbox'] ? 'https://uat.esewa.com.np' : 'https://esewa.com.np';
    $apiUrl .= '/api/v1/refund';
    
    $data = [
        'transaction_id' => $transactionId,
        'amount' => $amount,
        'merchant_id' => $settings['merchant_id'],
        'secret_key' => $settings['secret_key']
    ];
    
    // In a real implementation, you would make an HTTP request to eSewa
    // For this example, we'll simulate a successful response
    // $response = makeHttpRequest($apiUrl, 'POST', $data);
    // return isset($response['status']) && $response['status'] === 'success';
    
    return true; // Simulating success for demo
}

// Helper function to process Khalti refund
function processKhaltiRefund($transactionId, $amount) {
    // In a real implementation, you would call Khalti's refund API
    // This is a simplified version for demonstration
    
    // Khalti API credentials from database
    $stmt = $pdo->prepare("SELECT settings FROM payment_gateway_settings WHERE gateway_name = 'khalti'");
    $stmt->execute();
    $settings = json_decode($stmt->fetchColumn(), true);
    
    if (!$settings || !$settings['enabled']) {
        return false;
    }
    
    $apiUrl = $settings['sandbox'] ? 'https://a.khalti.com/api/v2' : 'https://khalti.com/api/v2';
    $apiUrl .= '/epayment/transaction/refund/';
    
    $data = [
        'pidx' => $transactionId,
        'amount' => $amount * 100, // Khalti uses paisa
        'public_key' => $settings['public_key'],
        'secret_key' => $settings['secret_key']
    ];
    
    // In a real implementation, you would make an HTTP request to Khalti
    // For this example, we'll simulate a successful response
    // $response = makeHttpRequest($apiUrl, 'POST', $data);
    // return isset($response['status']) && $response['status'] === 'Completed';
    
    return true; // Simulating success for demo
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NOBTS Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <!-- <link href="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.css" rel="stylesheet"> -->
    <style>
        :root {
            --primary: #4361ee;
            --primary-light: #4cc9f0;
            --secondary: #3f37c9;
            --success: #2ecc71;
            --danger: #e74c3c;
            --warning: #f39c12;
            --info: #3498db;
            --dark: #2c3e50;
            --light: #ecf0f1;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
            overflow-x: hidden;
            color: var(--dark);
        }
        
        /* Sidebar */
        .sidebar {
            width: 260px;
            min-height: 100vh;
            background: linear-gradient(180deg, var(--primary) 0%, var(--secondary) 100%);
            position: fixed;
            z-index: 100;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            overflow-y: auto;
        }
        
        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .sidebar-header h3 {
            color: white;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .sidebar-menu {
            list-style: none;
            padding: 15px 0;
        }
        
        .sidebar-menu li a {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
            font-size: 15px;
            gap: 12px;
        }
        
        .sidebar-menu li a:hover, 
        .sidebar-menu li a.active {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            border-left: 3px solid white;
        }
        
        .sidebar-menu li a i {
            font-size: 18px;
            width: 24px;
            text-align: center;
        }
        
        /* Main Content */
        .main-content {
            margin-left: 260px;
            min-height: 100vh;
            background-color: #f8f9fa;
            transition: all 0.3s ease;
        }
        
        /* Navbar */
        .navbar {
            background: white;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            padding: 15px 20px;
            position: sticky;
            top: 0;
            z-index: 99;
        }
        
        .navbar .toggle-sidebar {
            background: none;
            border: none;
            color: var(--primary);
            font-size: 1.4rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            transition: all 0.3s;
        }
        
        .navbar .toggle-sidebar:hover {
            background-color: var(--light);
        }
        
        .user-dropdown .dropdown-toggle {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: var(--dark);
        }
        
        .user-dropdown .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--primary);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 16px;
        }
        
        /* Content Sections */
        .content-section {
            padding: 30px;
            display: none;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .section-header h2 {
            font-weight: 700;
            color: var(--dark);
            margin: 0;
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s, box-shadow 0.3s;
            border-left: 4px solid var(--primary);
            display: flex;
            flex-direction: column;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 15px rgba(0, 0, 0, 0.08);
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 15px;
            font-size: 24px;
        }
        
        .stat-content h3 {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 5px;
            color: var(--dark);
        }
        
        .stat-content p {
            color: #6c757d;
            margin: 0;
            font-size: 14px;
        }
        
        .stat-action {
            margin-top: 15px;
            font-size: 14px;
            font-weight: 500;
            color: var(--primary);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .stat-action:hover {
            text-decoration: underline;
        }
        
        /* Charts */
        .chart-container {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
            height: 350px;
        }
        
        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .chart-header h5 {
            font-weight: 600;
            color: var(--dark);
            margin: 0;
        }
        
        /* Tables */
        .data-table {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            padding: 20px;
        }
        
        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .table-actions {
            display: flex;
            gap: 10px;
        }
        
        .action-btn {
            display: flex;
            align-items: center;
            gap: 5px;
            padding: 8px 15px;
            font-size: 14px;
            border-radius: 6px;
        }
        
        /* Badges */
        .badge {
            padding: 6px 10px;
            border-radius: 20px;
            font-weight: 500;
            font-size: 12px;
        }
        
        .badge-primary {
            background-color: var(--primary);
        }
        
        .badge-success {
            background-color: var(--success);
        }
        
        .badge-warning {
            background-color: var(--warning);
        }
        
        .badge-danger {
            background-color: var(--danger);
        }
        
        .badge-info {
            background-color: var(--info);
        }
        
        /* Buttons */
        .btn {
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 500;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .btn-primary {
            background-color: var(--primary);
            border-color: var(--primary);
        }
        
        .btn-primary:hover {
            background-color: #3a56d4;
            border-color: #3a56d4;
        }
        
        .btn-outline-primary {
            color: var(--primary);
            border-color: var(--primary);
        }
        
        .btn-outline-primary:hover {
            background-color: var(--primary);
            color: white;
        }
        
        /* Modal styles */
        .modal-header {
            background: linear-gradient(90deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
        }
        
        .modal-title {
            font-weight: 600;
        }
        
        /* Form styles */
        .form-label {
            font-weight: 500;
        }
        
        /* Responsive */
        @media (max-width: 992px) {
            .sidebar {
                margin-left: -260px;
            }
            
            .sidebar.active {
                margin-left: 0;
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .main-content.expanded {
                margin-left: 260px;
            }
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .content-section {
                padding: 20px 15px;
            }
        }
        
        /* Show dashboard by default */
        #dashboardContent {
            display: block;
        }
        
        /* Toast notification */
        .toast {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 9999;
        }
        
        /* Operator Management */
        .operator-card {
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            transition: all 0.3s;
            border: 1px solid #e9ecef;
        }
        
        .operator-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 15px rgba(0, 0, 0, 0.1);
        }
        
        .operator-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            padding: 15px;
        }
        
        .operator-body {
            padding: 15px;
            background: white;
        }
        
        .operator-footer {
            padding: 10px 15px;
            background: #f8f9fa;
            border-top: 1px solid #e9ecef;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
<div class="sidebar">
    <div class="sidebar-header">
        <h3><i class="fas fa-bus"></i> NOBTS Admin</h3>
    </div>
    <ul class="sidebar-menu">
        <li><a href="#" class="active" data-section="dashboardContent"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
        <li><a href="#" data-section="usersContent"><i class="fas fa-users"></i> User Management</a></li>
        <li><a href="#" data-section="busesContent"><i class="fas fa-bus"></i> Bus Management</a></li>
        <li><a href="#" data-section="routesContent"><i class="fas fa-route"></i> Route Management</a></li>
        <li><a href="#" data-section="operatorsContent"><i class="fas fa-building"></i> Operator Management</a></li>
        <li><a href="#" data-section="bookingsContent"><i class="fas fa-ticket-alt"></i> Booking Management</a></li>
        <li><a href="#" data-section="paymentsContent"><i class="fas fa-credit-card"></i> Payment Monitoring</a></li>
        <li><a href="#" data-section="reportsContent"><i class="fas fa-chart-bar"></i> Reports & Analytics</a></li>
        <li><a href="#" data-section="settingsContent"><i class="fas fa-cog"></i> System Settings</a></li>
        <li><a href="#" data-section="gatewayContent"><i class="fas fa-money-bill-wave"></i> Payment Gateways</a></li>
        <li><a href="#" data-section="auditContent"><i class="fas fa-clipboard-list"></i> Audit Logs</a></li>
    </ul>
</div>

<!-- Main Content -->
<div class="main-content">
    <!-- Navbar -->
    <nav class="navbar navbar-expand">
        <div class="container-fluid">
            <button class="toggle-sidebar">
                <i class="fas fa-bars"></i>
            </button>
            <div class="ms-auto d-flex align-items-center">
                <div class="dropdown user-dropdown">
                    <a href="#" class="dropdown-toggle" data-bs-toggle="dropdown">
                        <div class="user-avatar"><?= strtoupper(substr($admin['name'], 0, 1)) ?></div>
                        <span><?= htmlspecialchars($admin['name']) ?></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="#"><i class="fas fa-user me-2"></i> Profile</a></li>
                        <li><a class="dropdown-item" href="#"><i class="fas fa-cog me-2"></i> Settings</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <!-- Dashboard Content -->
    <div id="dashboardContent" class="content-section">
        <div class="section-header">
            <h2><i class="fas fa-tachometer-alt me-2"></i> Dashboard Overview</h2>
            <div>
                <button class="btn btn-outline-primary btn-sm"><i class="fas fa-sync-alt me-1"></i> Refresh</button>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $counts['users'] ?></h3>
                    <p>Total Users</p>
                </div>
                <a href="#" class="stat-action" data-section="usersContent">
                    View All <i class="fas fa-arrow-right"></i>
                </a>
            </div>

            <div class="stat-card">
                <div class="stat-icon bg-success bg-opacity-10 text-success">
                    <i class="fas fa-bus"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $counts['buses'] ?></h3>
                    <p>Active Buses</p>
                </div>
                <a href="#" class="stat-action" data-section="busesContent">
                    View All <i class="fas fa-arrow-right"></i>
                </a>
            </div>

            <div class="stat-card">
                <div class="stat-icon bg-info bg-opacity-10 text-info">
                    <i class="fas fa-route"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $counts['routes'] ?></h3>
                    <p>Bus Routes</p>
                </div>
                <a href="#" class="stat-action" data-section="routesContent">
                    View All <i class="fas fa-arrow-right"></i>
                </a>
            </div>

            <div class="stat-card">
                <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                    <i class="fas fa-ticket-alt"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $counts['bookings'] ?></h3>
                    <p>Today's Bookings</p>
                </div>
                <a href="#" class="stat-action" data-section="bookingsContent">
                    View All <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>

        <div class="row">
            <div class="col-md-8">
                <div class="chart-container">
                    <div class="chart-header">
                        <h5>Bookings & Revenue Overview</h5>
                        <div class="btn-group">
                            <button class="btn btn-sm btn-outline-secondary active">Weekly</button>
                            <button class="btn btn-sm btn-outline-secondary">Monthly</button>
                            <button class="btn btn-sm btn-outline-secondary">Yearly</button>
                        </div>
                    </div>
                    <canvas id="bookingsChart"></canvas>
                </div>
            </div>
            <div class="col-md-4">
                <div class="chart-container">
                    <div class="chart-header">
                        <h5>Revenue Breakdown</h5>
                    </div>
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>
        </div>

        <div class="data-table">
            <div class="table-header">
                <h5>Recent Bookings</h5>
                <a href="#" class="btn btn-sm btn-primary" data-section="bookingsContent">
                    <i class="fas fa-eye me-1"></i> View All
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover" id="recentBookingsTable">
                    <thead>
                        <tr>
                            <th>Booking ID</th>
                            <th>User</th>
                            <th>Route</th>
                            <th>Bus</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Filled by JavaScript -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- User Management Content -->
    <div id="usersContent" class="content-section">
        <div class="section-header">
            <h2><i class="fas fa-users me-2"></i> User Management</h2>
            <button class="btn btn-primary" id="addUserBtn">
                <i class="fas fa-plus me-1"></i> Add User
            </button>
        </div>

        <div class="data-table">
            <div class="table-header">
                <div class="table-actions">
                    <select class="form-select form-select-sm" id="userFilter">
                        <option value="all">All Users</option>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="admin">Admins</option>
                        <option value="customer">Customers</option>
                    </select>
                    <button class="btn btn-sm btn-outline-secondary" id="refreshUsers">
                        <i class="fas fa-sync-alt"></i>
                    </button>
                </div>
                <div class="input-group" style="width: 250px;">
                    <input type="text" class="form-control form-control-sm" placeholder="Search users..." id="userSearch">
                    <button class="btn btn-sm btn-outline-secondary" type="button">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover" id="usersTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Filled by JavaScript -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Bus Management Content -->
    <div id="busesContent" class="content-section">
        <div class="section-header">
            <h2><i class="fas fa-bus me-2"></i> Bus Management</h2>
            <button class="btn btn-primary" id="addBusBtn">
                <i class="fas fa-plus me-1"></i> Add Bus
            </button>
        </div>

        <div class="data-table">
            <div class="table-header">
                <div class="table-actions">
                    <select class="form-select form-select-sm" id="busFilter">
                        <option value="all">All Buses</option>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                    <button class="btn btn-sm btn-outline-secondary" id="refreshBuses">
                        <i class="fas fa-sync-alt"></i>
                    </button>
                </div>
                <div class="input-group" style="width: 250px;">
                    <input type="text" class="form-control form-control-sm" placeholder="Search buses..." id="busSearch">
                    <button class="btn btn-sm btn-outline-secondary" type="button">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover" id="busesTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Bus Number</th>
                            <th>Bus Name</th>
                            <th>Operator</th>
                            <th>Route</th>
                            <th>Capacity</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Filled by JavaScript -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Route Management Content -->
    <div id="routesContent" class="content-section">
        <div class="section-header">
            <h2><i class="fas fa-route me-2"></i> Route Management</h2>
            <button class="btn btn-primary" id="addRouteBtn">
                <i class="fas fa-plus me-1"></i> Add Route
            </button>
        </div>

        <div class="data-table">
            <div class="table-header">
                <div class="table-actions">
                    <select class="form-select form-select-sm" id="routeFilter">
                        <option value="all">All Routes</option>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                    <button class="btn btn-sm btn-outline-secondary" id="refreshRoutes">
                        <i class="fas fa-sync-alt"></i>
                    </button>
                </div>
                <div class="input-group" style="width: 250px;">
                    <input type="text" class="form-control form-control-sm" placeholder="Search routes..." id="routeSearch">
                    <button class="btn btn-sm btn-outline-secondary" type="button">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover" id="routesTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Departure</th>
                            <th>Destination</th>
                            <th>Distance (km)</th>
                            <th>Duration</th>
                            <th>Base Fare</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Filled by JavaScript -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Operator Management Content -->
    <div id="operatorsContent" class="content-section">
        <div class="section-header">
            <h2><i class="fas fa-building me-2"></i> Operator Management</h2>
            <button class="btn btn-primary" id="addOperatorBtn">
                <i class="fas fa-plus me-1"></i> Add Operator
            </button>
        </div>

        <div class="row">
            <div class="col-md-12">
                <div class="data-table">
                    <div class="table-header">
                        <div class="table-actions">
                            <select class="form-select form-select-sm" id="operatorFilter">
                                <option value="all">All Operators</option>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                            <button class="btn btn-sm btn-outline-secondary" id="refreshOperators">
                                <i class="fas fa-sync-alt"></i>
                            </button>
                        </div>
                        <div class="input-group" style="width: 250px;">
                            <input type="text" class="form-control form-control-sm" placeholder="Search operators..." id="operatorSearch">
                            <button class="btn btn-sm btn-outline-secondary" type="button">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover" id="operatorsTable">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Company</th>
                                    <th>Contact Person</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Filled by JavaScript -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Booking Management Content -->
    <div id="bookingsContent" class="content-section">
        <div class="section-header">
            <h2><i class="fas fa-ticket-alt me-2"></i> Booking Management</h2>
            <div class="btn-group">
                <button class="btn btn-outline-primary btn-sm" id="exportBookings">
                    <i class="fas fa-file-export me-1"></i> Export
                </button>
                <button class="btn btn-outline-secondary btn-sm" id="refreshBookings">
                    <i class="fas fa-sync-alt me-1"></i> Refresh
                </button>
            </div>
        </div>

        <div class="data-table">
            <div class="table-header">
                <div class="table-actions">
                    <select class="form-select form-select-sm" id="bookingFilter">
                        <option value="all">All Bookings</option>
                        <option value="confirmed">Confirmed</option>
                        <option value="cancelled">Cancelled</option>
                        <option value="pending">Pending</option>
                    </select>
                    <div class="input-group ms-2" style="width: 250px;">
                        <input type="date" class="form-control form-control-sm" id="bookingDateFilter">
                        <button class="btn btn-sm btn-outline-secondary" type="button" id="clearDateFilter">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
                <div class="input-group" style="width: 250px;">
                    <input type="text" class="form-control form-control-sm" placeholder="Search bookings..." id="bookingSearch">
                    <button class="btn btn-sm btn-outline-secondary" type="button">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover" id="bookingsTable">
                    <thead>
                        <tr>
                            <th>Booking ID</th>
                            <th>Reference</th>
                            <th>User</th>
                            <th>Bus</th>
                            <th>Routes</th>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Filled by JavaScript -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Payment Monitoring Content -->
    <div id="paymentsContent" class="content-section">
        <div class="section-header">
            <h2><i class="fas fa-credit-card me-2"></i> Payment Monitoring</h2>
            <div class="btn-group">
                <button class="btn btn-outline-primary btn-sm" id="exportPayments">
                    <i class="fas fa-file-export me-1"></i> Export
                </button>
                <button class="btn btn-outline-secondary btn-sm" id="refreshPayments">
                    <i class="fas fa-sync-alt me-1"></i> Refresh
                </button>
            </div>
        </div>

        <div class="data-table">
            <div class="table-header">
                <div class="table-actions">
                    <select class="form-select form-select-sm" id="paymentFilter">
                        <option value="all">All Payments</option>
                        <option value="completed">Completed</option>
                        <option value="pending">Pending</option>
                        <option value="failed">Failed</option>
                        <option value="refunded">Refunded</option>
                    </select>
                    <div class="input-group ms-2" style="width: 250px;">
                        <input type="date" class="form-control form-control-sm" id="paymentDateFilter">
                        <button class="btn btn-sm btn-outline-secondary" type="button" id="clearPaymentDateFilter">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
                <div class="input-group" style="width: 250px;">
                    <input type="text" class="form-control form-control-sm" placeholder="Search payments..." id="paymentSearch">
                    <button class="btn btn-sm btn-outline-secondary" type="button">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover" id="paymentsTable">
                    <thead>
                        <tr>
                            <th>Payment ID</th>
                            <th>Booking Ref</th>
                            <th>User</th>
                            <th>Amount</th>
                            <th>Method</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Filled by JavaScript -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Reports & Analytics Content -->
    <div id="reportsContent" class="content-section">
        <div class="section-header">
            <h2><i class="fas fa-chart-bar me-2"></i> Reports & Analytics</h2>
            <div class="btn-group">
                <button class="btn btn-outline-primary btn-sm" id="exportReport">
                    <i class="fas fa-file-export me-1"></i> Export
                </button>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="card-title mb-0">Date Range</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <label class="form-label">Start Date</label>
                                <input type="date" class="form-control" id="reportStartDate">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">End Date</label>
                                <input type="date" class="form-control" id="reportEndDate">
                            </div>
                        </div>
                        <div class="mt-3">
                            <button class="btn btn-primary btn-sm" id="generateReport">
                                <i class="fas fa-chart-line me-1"></i> Generate Report
                            </button>
                            <button class="btn btn-outline-secondary btn-sm ms-2" id="resetReport">
                                <i class="fas fa-redo me-1"></i> Reset
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header bg-white">
                        <h5 class="card-title mb-0">Quick Stats</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-6">
                                <div class="mb-3">
                                    <h6 class="text-muted mb-1">Total Bookings</h6>
                                    <h4 id="totalBookingsStat">0</h4>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="mb-3">
                                    <h6 class="text-muted mb-1">Total Revenue</h6>
                                    <h4 id="totalRevenueStat">₨0.00</h4>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="mb-3">
                                    <h6 class="text-muted mb-1">Avg. Booking Value</h6>
                                    <h4 id="avgBookingStat">₨0.00</h4>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="mb-3">
                                    <h6 class="text-muted mb-1">Completion Rate</h6>
                                    <h4 id="completionRateStat">0%</h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-8">
                <div class="chart-container">
                    <div class="chart-header">
                        <h5>Booking Trends</h5>
                    </div>
                    <canvas id="reportBookingChart"></canvas>
                </div>
            </div>
            <div class="col-md-4">
                <div class="chart-container">
                    <div class="chart-header">
                        <h5>Payment Methods</h5>
                    </div>
                    <canvas id="reportPaymentChart"></canvas>
                </div>
            </div>
        </div>

        <div class="data-table mt-4">
            <div class="table-header">
                <h5>Detailed Booking Report</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover" id="reportTable">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Bookings</th>
                            <th>Revenue</th>
                            <th>Avg. Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Filled by JavaScript -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- System Settings Content -->
    <div id="settingsContent" class="content-section">
        <div class="section-header">
            <h2><i class="fas fa-cog me-2"></i> System Settings</h2>
        </div>

        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="card-title mb-0">General Settings</h5>
                    </div>
                    <div class="card-body">
                        <form id="systemSettingsForm">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">System Name</label>
                                    <input type="text" class="form-control" name="system_name" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Timezone</label>
                                    <select class="form-select" name="timezone" required>
                                        <option value="Asia/Kathmandu">Asia/Kathmandu (GMT+5:45)</option>
                                        <option value="UTC">UTC</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Date Format</label>
                                    <select class="form-select" name="date_format" required>
                                        <option value="Y-m-d">YYYY-MM-DD</option>
                                        <option value="d/m/Y">DD/MM/YYYY</option>
                                        <option value="m/d/Y">MM/DD/YYYY</option>
                                        <option value="Y/m/d">YYYY/MM/DD</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Items Per Page</label>
                                    <select class="form-select" name="items_per_page" required>
                                        <option value="10">10</option>
                                        <option value="25">25</option>
                                        <option value="50">50</option>
                                        <option value="100">100</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Currency</label>
                                    <select class="form-select" name="currency" required>
                                        <option value="NPR">Nepalese Rupee (₨)</option>
                                        <option value="USD">US Dollar ($)</option>
                                        <option value="INR">Indian Rupee (₹)</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Enable Discounts</label>
                                    <div class="form-check form-switch mt-2">
                                        <input class="form-check-input" type="checkbox" name="enable_discounts" id="enableDiscounts">
                                        <label class="form-check-label" for="enableDiscounts">Allow discount codes</label>
                                    </div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Payment Methods</label>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="payment_methods[]" value="esewa" id="pmEsewa">
                                    <label class="form-check-label" for="pmEsewa">eSewa</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="payment_methods[]" value="khalti" id="pmKhalti">
                                    <label class="form-check-label" for="pmKhalti">Khalti</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="payment_methods[]" value="cash" id="pmCash">
                                    <label class="form-check-label" for="pmCash">Cash Payment</label>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-1"></i> Save Settings
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="card-title mb-0">System Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <h6 class="text-muted mb-1">PHP Version</h6>
                            <p><?= phpversion() ?></p>
                        </div>
                        <div class="mb-3">
                            <h6 class="text-muted mb-1">Database</h6>
                            <p>MySQL <?= $pdo->query('SELECT VERSION()')->fetchColumn() ?></p>
                        </div>
                        <div class="mb-3">
                            <h6 class="text-muted mb-1">Server</h6>
                            <p><?= $_SERVER['SERVER_SOFTWARE'] ?></p>
                        </div>
                        <div class="mb-3">
                            <h6 class="text-muted mb-1">Last Updated</h6>
                            <p><?= date('Y-m-d H:i:s') ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Payment Gateway Settings Content -->
    <div id="gatewayContent" class="content-section">
        <div class="section-header">
            <h2><i class="fas fa-money-bill-wave me-2"></i> Payment Gateway Settings</h2>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="card-title mb-0">eSewa Settings</h5>
                    </div>
                    <div class="card-body">
                        <form id="esewaSettingsForm">
                            <div class="mb-3">
                                <label class="form-label">Enable eSewa</label>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="enabled" id="esewaEnabled">
                                    <label class="form-check-label" for="esewaEnabled">Enable eSewa payments</label>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Environment</label>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="sandbox" id="esewaSandbox" value="1" checked>
                                    <label class="form-check-label" for="esewaSandbox">Sandbox (Testing)</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="sandbox" id="esewaLive" value="0">
                                    <label class="form-check-label" for="esewaLive">Live (Production)</label>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Merchant ID</label>
                                <input type="text" class="form-control" name="merchant_id" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Secret Key</label>
                                <input type="password" class="form-control" name="secret_key" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Service Code</label>
                                <input type="text" class="form-control" name="service_code">
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-1"></i> Save Settings
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="card-title mb-0">Khalti Settings</h5>
                    </div>
                    <div class="card-body">
                        <form id="khaltiSettingsForm">
                            <div class="mb-3">
                                <label class="form-label">Enable Khalti</label>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="enabled" id="khaltiEnabled">
                                    <label class="form-check-label" for="khaltiEnabled">Enable Khalti payments</label>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Environment</label>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="sandbox" id="khaltiSandbox" value="1" checked>
                                    <label class="form-check-label" for="khaltiSandbox">Sandbox (Testing)</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="sandbox" id="khaltiLive" value="0">
                                    <label class="form-check-label" for="khaltiLive">Live (Production)</label>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Public Key</label>
                                <input type="text" class="form-control" name="public_key" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Secret Key</label>
                                <input type="password" class="form-control" name="secret_key" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Merchant ID</label>
                                <input type="text" class="form-control" name="merchant_id">
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-1"></i> Save Settings
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Audit Logs Content -->
    <div id="auditContent" class="content-section">
        <div class="section-header">
            <h2><i class="fas fa-clipboard-list me-2"></i> Audit Logs</h2>
            <div class="btn-group">
                <button class="btn btn-outline-danger btn-sm" id="clearAuditLogs">
                    <i class="fas fa-trash me-1"></i> Clear Logs
                </button>
                <button class="btn btn-outline-secondary btn-sm" id="refreshAuditLogs">
                    <i class="fas fa-sync-alt me-1"></i> Refresh
                </button>
            </div>
        </div>

        <div class="data-table">
            <div class="table-header">
                <div class="table-actions">
                    <select class="form-select form-select-sm" id="auditFilter">
                        <option value="all">All Actions</option>
                        <option value="create">Created</option>
                        <option value="update">Updated</option>
                        <option value="delete">Deleted</option>
                        <option value="login">Login</option>
                        <option value="logout">Logout</option>
                    </select>
                    <div class="input-group ms-2" style="width: 250px;">
                        <input type="date" class="form-control form-control-sm" id="auditDateFilter">
                        <button class="btn btn-sm btn-outline-secondary" type="button" id="clearAuditDateFilter">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
                <div class="input-group" style="width: 250px;">
                    <input type="text" class="form-control form-control-sm" placeholder="Search logs..." id="auditSearch">
                    <button class="btn btn-sm btn-outline-secondary" type="button">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover" id="auditTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Action</th>
                            <th>Entity</th>
                            <th>Details</th>
                            <th>IP Address</th>
                            <th>Timestamp</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Filled by JavaScript -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="addUserForm">
                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input type="text" class="form-control" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email Address</label>
                        <input type="email" class="form-control" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Phone Number</label>
                        <input type="tel" class="form-control" name="phone" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" class="form-control" name="password" required minlength="6">
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Role</label>
                            <select class="form-select" name="role" required>
                                <option value="customer">Customer</option>
                                <option value="admin">Admin</option>
                                <option value="operator">Operator</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status" required>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div class="d-flex justify-content-end">
                        <button type="button" class="btn btn-outline-secondary me-2" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="editUserForm">
                    <input type="hidden" name="user_id">
                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input type="text" class="form-control" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email Address</label>
                        <input type="email" class="form-control" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Phone Number</label>
                        <input type="tel" class="form-control" name="phone" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">New Password (leave blank to keep current)</label>
                        <input type="password" class="form-control" name="password" minlength="6">
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Role</label>
                            <select class="form-select" name="role" required>
                                <option value="customer">Customer</option>
                                <option value="admin">Admin</option>
                                <option value="operator">Operator</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status" required>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div class="d-flex justify-content-end">
                        <button type="button" class="btn btn-outline-secondary me-2" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Add Bus Modal -->
<div class="modal fade" id="addBusModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Bus</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="addBusForm">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Bus Number</label>
                            <input type="text" class="form-control" name="bus_number" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Bus Name</label>
                            <input type="text" class="form-control" name="bus_name" required>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Operator</label>
                            <select class="form-select" name="operator_id" required>
                                <!-- Filled by JavaScript -->
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Route</label>
                            <select class="form-select" name="route_id" required>
                                <!-- Filled by JavaScript -->
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Capacity</label>
                            <input type="number" class="form-control" name="capacity" min="10" max="100" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Bus Type</label>
                            <select class="form-select" name="type_id" required>
                                <option value="standard">Standard</option>
                                <option value="luxury">Luxury</option>
                                <option value="sleeper">Sleeper</option>
                                <option value="executive">Executive</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                            <option value="maintenance">Maintenance</option>
                        </select>
                    </div>
                    <div class="d-flex justify-content-end">
                        <button type="button" class="btn btn-outline-secondary me-2" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Bus</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Edit Bus Modal -->
<div class="modal fade" id="editBusModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Bus</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="editBusForm">
                    <input type="hidden" name="bus_id">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Bus Number</label>
                            <input type="text" class="form-control" name="bus_number" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Bus Name</label>
                            <input type="text" class="form-control" name="bus_name" required>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Operator</label>
                            <select class="form-select" name="operator_id" required>
                                <!-- Filled by JavaScript -->
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Route</label>
                            <select class="form-select" name="route_id" required>
                                <!-- Filled by JavaScript -->
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Capacity</label>
                            <input type="number" class="form-control" name="capacity" min="10" max="100" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Bus Type</label>
                            <select class="form-select" name="type" required>
                                <option value="standard">Standard</option>
                                <option value="luxury">Luxury</option>
                                <option value="sleeper">Sleeper</option>
                                <option value="executive">Executive</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                            <option value="maintenance">Maintenance</option>
                        </select>
                    </div>
                    <div class="d-flex justify-content-end">
                        <button type="button" class="btn btn-outline-secondary me-2" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Bus</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Add Route Modal -->
<div class="modal fade" id="addRouteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Route</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="addRouteForm">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Departure City</label>
                            <input type="text" class="form-control" name="departure_city" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Destination City</label>
                            <input type="text" class="form-control" name="destination_city" required>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Distance (km)</label>
                            <input type="number" class="form-control" name="distance" min="1" step="0.1" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Duration (hours)</label>
                            <input type="number" class="form-control" name="duration" min="0.5" max="24" step="0.5" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Base Fare (₨)</label>
                        <input type="number" class="form-control" name="base_fare" min="100" step="50" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    <div class="d-flex justify-content-end">
                        <button type="button" class="btn btn-outline-secondary me-2" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Route</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Edit Route Modal -->
<div class="modal fade" id="editRouteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Route</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="editRouteForm">
                    <input type="hidden" name="route_id">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Departure City</label>
                            <input type="text" class="form-control" name="departure_city" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Destination City</label>
                            <input type="text" class="form-control" name="destination_city" required>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Distance (km)</label>
                            <input type="number" class="form-control" name="distance" min="1" step="0.1" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Duration (hours)</label>
                            <input type="number" class="form-control" name="duration" min="0.5" max="24" step="0.5" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Base Fare (₨)</label>
                        <input type="number" class="form-control" name="base_fare" min="100" step="50" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    <div class="d-flex justify-content-end">
                        <button type="button" class="btn btn-outline-secondary me-2" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Route</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Add Operator Modal -->
<div class="modal fade" id="addOperatorModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Operator</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="addOperatorForm">
                    <div class="mb-3">
                        <label class="form-label">Company Name</label>
                        <input type="text" class="form-control" name="company_name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Contact Person</label>
                        <input type="text" class="form-control" name="contact_person" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email Address</label>
                        <input type="email" class="form-control" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Phone Number</label>
                        <input type="tel" class="form-control" name="phone" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Address</label>
                        <textarea class="form-control" name="address" rows="3" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    <div class="d-flex justify-content-end">
                        <button type="button" class="btn btn-outline-secondary me-2" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Operator</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Edit Operator Modal -->
<div class="modal fade" id="editOperatorModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Operator</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="editOperatorForm">
                    <input type="hidden" name="operator_id">
                    <div class="mb-3">
                        <label class="form-label">Company Name</label>
                        <input type="text" class="form-control" name="company_name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Contact Person</label>
                        <input type="text" class="form-control" name="contact_person" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email Address</label>
                        <input type="email" class="form-control" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Phone Number</label>
                        <input type="tel" class="form-control" name="phone" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Address</label>
                        <textarea class="form-control" name="address" rows="3" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    <div class="d-flex justify-content-end">
                        <button type="button" class="btn btn-outline-secondary me-2" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Operator</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- View Booking Modal -->
<div class="modal fade" id="viewBookingModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Booking Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row mb-4">
                    <div class="col-md-6">
                        <h6>Booking Information</h6>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <tbody>
                                    <tr>
                                        <th>Booking ID</th>
                                        <td id="bookingId"></td>
                                    </tr>
                                    <tr>
                                        <th>Reference</th>
                                        <td id="bookingRef"></td>
                                    </tr>
                                    <tr>
                                        <th>Status</th>
                                        <td><span class="badge" id="bookingStatus"></span></td>
                                    </tr>
                                    <tr>
                                        <th>Booking Date</th>
                                        <td id="bookingDate"></td>
                                    </tr>
                                    <tr>
                                        <th>Travel Date</th>
                                        <td id="travelDate"></td>
                                    </tr>
                                    <tr>
                                        <th>Total Amount</th>
                                        <td id="bookingAmount"></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <h6>Passenger Information</h6>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <tbody>
                                    <tr>
                                        <th>Passenger Name</th>
                                        <td id="passengerName"></td>
                                    </tr>
                                    <tr>
                                        <th>Phone Number</th>
                                        <td id="passengerPhone"></td>
                                    </tr>
                                    <tr>
                                        <th>Email</th>
                                        <td id="passengerEmail"></td>
                                    </tr>
                                    <tr>
                                        <th>Seats</th>
                                        <td id="passengerSeats"></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <h6>Trip Information</h6>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <tbody>
                                    <tr>
                                        <th>Bus</th>
                                        <td id="tripBus"></td>
                                    </tr>
                                    <tr>
                                        <th>Route</th>
                                        <td id="tripRoute"></td>
                                    </tr>
                                    <tr>
                                        <th>Departure Time</th>
                                        <td id="departureTime"></td>
                                    </tr>
                                    <tr>
                                        <th>Arrival Time</th>
                                        <td id="arrivalTime"></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <h6>Payment Information</h6>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <tbody>
                                    <tr>
                                        <th>Payment Status</th>
                                        <td><span class="badge" id="paymentStatus"></span></td>
                                    </tr>
                                    <tr>
                                        <th>Payment Method</th>
                                        <td id="paymentMethod"></td>
                                    </tr>
                                    <tr>
                                        <th>Payment Date</th>
                                        <td id="paymentDate"></td>
                                    </tr>
                                    <tr>
                                        <th>Transaction ID</th>
                                        <td id="transactionId"></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-danger" id="cancelBookingBtn">
                    <i class="fas fa-times me-1"></i> Cancel Booking
                </button>
                <button type="button" class="btn btn-primary" id="printTicketBtn">
                    <i class="fas fa-print me-1"></i> Print Ticket
                </button>
            </div>
        </div>
    </div>
</div>

<!-- View Payment Modal -->
<div class="modal fade" id="viewPaymentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Payment Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <tbody>
                            <tr>
                                <th>Payment ID</th>
                                <td id="paymentId"></td>
                            </tr>
                            <tr>
                                <th>Booking Reference</th>
                                <td id="paymentBookingRef"></td>
                            </tr>
                            <tr>
                                <th>Status</th>
                                <td><span class="badge" id="paymentModalStatus"></span></td>
                            </tr>
                            <tr>
                                <th>Amount</th>
                                <td id="paymentModalAmount"></td>
                            </tr>
                            <tr>
                                <th>Method</th>
                                <td id="paymentModalMethod"></td>
                            </tr>
                            <tr>
                                <th>Transaction ID</th>
                                <td id="paymentModalTransactionId"></td>
                            </tr>
                            <tr>
                                <th>Payment Date</th>
                                <td id="paymentModalDate"></td>
                            </tr>
                            <tr>
                                <th>Customer</th>
                                <td id="paymentModalCustomer"></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-danger" id="refundPaymentBtn">
                    <i class="fas fa-undo me-1"></i> Process Refund
                </button>
            </div>
        </div>
    </div>
</div>

<!-- View Audit Log Modal -->
<div class="modal fade" id="viewAuditModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Audit Log Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <tbody>
                            <tr>
                                <th>Log ID</th>
                                <td id="auditId"></td>
                            </tr>
                            <tr>
                                <th>User</th>
                                <td id="auditUser"></td>
                            </tr>
                            <tr>
                                <th>Action</th>
                                <td id="auditAction"></td>
                            </tr>
                            <tr>
                                <th>Entity</th>
                                <td id="auditEntity"></td>
                            </tr>
                            <tr>
                                <th>Details</th>
                                <td id="auditDetails"></td>
                            </tr>
                            <tr>
                                <th>IP Address</th>
                                <td id="auditIp"></td>
                            </tr>
                            <tr>
                                <th>Timestamp</th>
                                <td id="auditTimestamp"></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Toast Notification -->
<div class="toast align-items-center text-white bg-success" role="alert" aria-live="assertive" aria-atomic="true" id="successToast">
    <div class="d-flex">
        <div class="toast-body">
            <i class="fas fa-check-circle me-2"></i>
            <span id="toastMessage">Operation completed successfully</span>
        </div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
    </div>
</div>

<div class="toast align-items-center text-white bg-danger" role="alert" aria-live="assertive" aria-atomic="true" id="errorToast">
    <div class="d-flex">
        <div class="toast-body">
            <i class="fas fa-exclamation-circle me-2"></i>
                       <span id="errorToastMessage">An error occurred</span>
        </div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
    </div>
</div>

<!-- JavaScript Libraries -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
// Global variables
let bookingsChart, revenueChart, reportBookingChart, reportPaymentChart;
let currentSection = 'dashboardContent';

// Initialize the admin panel
$(document).ready(function() {
    // Initialize sidebar toggle
    $('.toggle-sidebar').click(function() {
        $('.sidebar').toggleClass('active');
        $('.main-content').toggleClass('expanded');
    });

    // Initialize section switching
    $('[data-section]').click(function(e) {
        e.preventDefault();
        const section = $(this).data('section');
        switchSection(section);
    });

    // Initialize DataTables
    initDataTables();

    // Load dashboard data
    loadDashboardData();

    // Initialize charts
    initCharts();

    // Load initial data for current section
    loadSectionData(currentSection);

    // Initialize modals
    initModals();

    // Initialize forms
    initForms();

    // Initialize buttons
    initButtons();
});

// Switch between sections
function switchSection(section) {
    // Hide all sections
    $('.content-section').hide();
    
    // Show selected section
    $(`#${section}`).show();
    
    // Update active menu item
    $('.sidebar-menu li a').removeClass('active');
    $(`.sidebar-menu li a[data-section="${section}"]`).addClass('active');
    
    // Update current section
    currentSection = section;
    
    // Load data for the section
    loadSectionData(section);
}

// Initialize DataTables
function initDataTables() {
    // Users table
    $('#usersTable').DataTable({
        responsive: true,
        serverSide: true,
        ajax: {
            url: '?action=get_users',
            type: 'GET',
            dataSrc: ''
        },
        columns: [
            { data: 'user_id' },
            { data: 'name' },
            { data: 'email' },
            { data: 'phone' },
            { data: 'role' },
            { 
                data: 'status',
                render: function(data) {
                    const badgeClass = data === 'active' ? 'badge-success' : 'badge-danger';
                    return `<span class="badge ${badgeClass}">${data}</span>`;
                }
            },
            { data: 'created_at' },
            {
                data: 'user_id',
                render: function(data) {
                    return `
                        <div class="btn-group btn-group-sm">
                            <button class="btn btn-outline-primary edit-user" data-id="${data}">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-outline-danger delete-user" data-id="${data}">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    `;
                },
                orderable: false
            }
        ]
    });

    // Buses table
// Buses table
$('#busesTable').DataTable({
    responsive: true,
    serverSide: true,
    ajax: {
        url: '?action=get_buses',
        type: 'GET',
        dataSrc: ''
    },
    columns: [
        { data: 'bus_id' },
        { data: 'bus_number' },
        { data: 'bus_name' },
        { data: 'company_name' },
        { data: 'route' },
        { data: 'capacity' },  // Changed from 'seat_capacity' to 'capacity'
        { data: 'type' },      // Changed from 'type_name' to 'type'
        { 
            data: 'status',
            render: function(data) {
                let badgeClass = 'badge-secondary';
                if (data === 'active') badgeClass = 'badge-success';
                else if (data === 'inactive') badgeClass = 'badge-danger';
                else if (data === 'maintenance') badgeClass = 'badge-warning';
                return `<span class="badge ${badgeClass}">${data}</span>`;
            }
        },
        {
            data: 'bus_id',
            render: function(data) {
                return `
                    <div class="btn-group btn-group-sm">
                        <button class="btn btn-outline-primary edit-bus" data-id="${data}">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-outline-danger delete-bus" data-id="${data}">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                `;
            },
            orderable: false
        }
    ]
});

    // Routes table
    $('#routesTable').DataTable({
        responsive: true,
        serverSide: true,
        ajax: {
            url: '?action=get_routes',
            type: 'GET',
            dataSrc: ''
        },
        columns: [
            { data: 'route_id' },
            { data: 'departure_city' },
            { data: 'destination_city' },
            { data: 'distance' },
            { data: 'duration' },
            { 
                data: 'base_fare',
                render: function(data) {
                    return `₨${parseFloat(data).toFixed(2)}`;
                }
            },
            { 
                data: 'status',
                render: function(data) {
                    const badgeClass = data === 'active' ? 'badge-success' : 'badge-danger';
                    return `<span class="badge ${badgeClass}">${data}</span>`;
                }
            },
            {
                data: 'route_id',
                render: function(data) {
                    return `
                        <div class="btn-group btn-group-sm">
                            <button class="btn btn-outline-primary edit-route" data-id="${data}">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-outline-danger delete-route" data-id="${data}">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    `;
                },
                orderable: false
            }
        ]
    });

    // Operators table
    $('#operatorsTable').DataTable({
        responsive: true,
        serverSide: true,
        ajax: {
            url: '?action=get_operators',
            type: 'GET',
            dataSrc: ''
        },
        columns: [
            { data: 'operator_id' },
            { data: 'company_name' },
            { data: 'contact_person' },
            { data: 'contact_email' },
            { data: 'contact_phone' },
            { 
                data: 'status',
                render: function(data) {
                    const badgeClass = data === 'active' ? 'badge-success' : 'badge-danger';
                    return `<span class="badge ${badgeClass}">${data}</span>`;
                }
            },
            {
                data: 'operator_id',
                render: function(data) {
                    return `
                        <div class="btn-group btn-group-sm">
                            <button class="btn btn-outline-primary edit-operator" data-id="${data}">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-outline-danger delete-operator" data-id="${data}">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    `;
                },
                orderable: false
            }
        ]
    });

    // Bookings table
    $('#bookingsTable').DataTable({
        responsive: true,
        serverSide: true,
        ajax: {
            url: '?action=get_bookings',
            type: 'GET',
            dataSrc: ''
        },
        columns: [
            { data: 'booking_id' },
            { data: 'booking_reference' },
            { data: 'user_name' },
            { data: 'bus_name' },
            { data: 'route' },
            { data: 'travel_date' },
            { 
                data: 'total_amount',
                render: function(data) {
                    return `₨${parseFloat(data).toFixed(2)}`;
                }
            },
            { 
                data: 'status',
                render: function(data) {
                    let badgeClass = 'badge-secondary';
                    if (data === 'confirmed') badgeClass = 'badge-success';
                    else if (data === 'cancelled') badgeClass = 'badge-danger';
                    else if (data === 'pending') badgeClass = 'badge-warning';
                    return `<span class="badge ${badgeClass}">${data}</span>`;
                }
            },
            {
                data: 'booking_id',
                render: function(data, type, row) {
                    let buttons = `
                        <div class="btn-group btn-group-sm">
                            <button class="btn btn-outline-primary view-booking" data-id="${data}">
                                <i class="fas fa-eye"></i>
                            </button>
                    `;
                    
                    if (row.status === 'confirmed' || row.status === 'pending') {
                        buttons += `
                            <button class="btn btn-outline-danger cancel-booking" data-id="${data}">
                                <i class="fas fa-times"></i>
                            </button>
                        `;
                    }
                    
                    buttons += `</div>`;
                    return buttons;
                },
                orderable: false
            }
        ]
    });

    // Payments table
    $('#paymentsTable').DataTable({
        responsive: true,
        serverSide: true,
        ajax: {
            url: '?action=get_payments',
            type: 'GET',
            dataSrc: ''
        },
        columns: [
            { data: 'payment_id' },
            { data: 'booking_reference' },
            { data: 'user_name' },
            { 
                data: 'amount',
                render: function(data) {
                    return `₨${parseFloat(data).toFixed(2)}`;
                }
            },
            { data: 'payment_method' },
            { data: 'payment_date' },
            { 
                data: 'status',
                render: function(data) {
                    let badgeClass = 'badge-secondary';
                    if (data === 'completed') badgeClass = 'badge-success';
                    else if (data === 'failed') badgeClass = 'badge-danger';
                    else if (data === 'pending') badgeClass = 'badge-warning';
                    else if (data === 'refunded') badgeClass = 'badge-info';
                    return `<span class="badge ${badgeClass}">${data}</span>`;
                }
            },
            {
                data: 'payment_id',
                render: function(data, type, row) {
                    let buttons = `
                        <div class="btn-group btn-group-sm">
                            <button class="btn btn-outline-primary view-payment" data-id="${data}">
                                <i class="fas fa-eye"></i>
                            </button>
                    `;
                    
                    if (row.status === 'completed') {
                        buttons += `
                            <button class="btn btn-outline-info refund-payment" data-id="${data}">
                                <i class="fas fa-undo"></i>
                            </button>
                        `;
                    }
                    
                    buttons += `</div>`;
                    return buttons;
                },
                orderable: false
            }
        ]
    });

    // Report table
    $('#reportTable').DataTable({
        responsive: true,
        serverSide: false,
        ordering: false,
        searching: false,
        paging: false,
        info: false,
        columns: [
            { data: 'booking_date' },
            { data: 'total_bookings' },
            { 
                data: 'total_revenue',
                render: function(data) {
                    return `₨${parseFloat(data).toFixed(2)}`;
                }
            },
            { 
                data: 'avg_booking_value',
                render: function(data) {
                    return `₨${parseFloat(data).toFixed(2)}`;
                }
            }
        ]
    });

    // Audit logs table
    $('#auditTable').DataTable({
        responsive: true,
        serverSide: true,
        ajax: {
            url: '?action=get_audit_logs',
            type: 'GET',
            dataSrc: ''
        },
        columns: [
            { data: 'log_id' },
            { data: 'user_name' },
            { data: 'action' },
            { data: 'entity' },
            { data: 'details' },
            { data: 'ip_address' },
            { data: 'timestamp' }
        ]
    });

    // Recent bookings table
    $('#recentBookingsTable').DataTable({
        responsive: true,
        serverSide: false,
        ordering: false,
        searching: false,
        paging: false,
        info: false,
        columns: [
            { data: 'booking_id' },
            { data: 'user_name' },
            { data: 'route' },
            { data: 'bus_name' },
            { 
                data: 'total_amount',
                render: function(data) {
                    return `₨${parseFloat(data).toFixed(2)}`;
                }
            },
            { 
                data: 'status',
                render: function(data) {
                    let badgeClass = 'badge-secondary';
                    if (data === 'confirmed') badgeClass = 'badge-success';
                    else if (data === 'cancelled') badgeClass = 'badge-danger';
                    else if (data === 'pending') badgeClass = 'badge-warning';
                    return `<span class="badge ${badgeClass}">${data}</span>`;
                }
            },
            { data: 'booking_date' }
        ]
    });
}

// Initialize charts
function initCharts() {
    // Dashboard bookings chart
    const bookingsCtx = document.getElementById('bookingsChart').getContext('2d');
    bookingsChart = new Chart(bookingsCtx, {
        type: 'line',
        data: {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul'],
            datasets: [
                {
                    label: 'Bookings',
                    data: [120, 190, 170, 220, 250, 300, 270],
                    borderColor: '#4361ee',
                    backgroundColor: 'rgba(67, 97, 238, 0.1)',
                    tension: 0.4,
                    fill: true
                },
                {
                    label: 'Revenue (₨)',
                    data: [30000, 25000, 18000, 32000, 40000, 45000, 38000],
                    borderColor: '#4cc9f0',
                    backgroundColor: 'rgba(76, 201, 240, 0.1)',
                    tension: 0.4,
                    fill: true,
                    yAxisID: 'y1'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            let label = context.dataset.label || '';
                            if (label) {
                                label += ': ';
                            }
                            if (context.datasetIndex === 1) {
                                label += '₨' + context.raw.toLocaleString();
                            } else {
                                label += context.raw;
                            }
                            return label;
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Number of Bookings'
                    }
                },
                y1: {
                    beginAtZero: true,
                    position: 'right',
                    grid: {
                        drawOnChartArea: false,
                    },
                    title: {
                        display: true,
                        text: 'Revenue (₨)'
                    },
                    ticks: {
                        callback: function(value) {
                            return '₨' + value.toLocaleString();
                        }
                    }
                }
            }
        }
    });

    // Dashboard revenue chart
    const revenueCtx = document.getElementById('revenueChart').getContext('2d');
    revenueChart = new Chart(revenueCtx, {
        type: 'doughnut',
        data: {
            labels: ['eSewa', 'Khalti', 'Cash'],
            datasets: [{
                data: [30000, 45000, 15000],
                backgroundColor: [
                    '#4361ee',
                    '#4cc9f0',
                    '#3f37c9'
                ],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const label = context.label || '';
                            const value = context.raw || 0;
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const percentage = Math.round((value / total) * 100);
                            return `${label}: ₨${value.toLocaleString()} (${percentage}%)`;
                        }
                    }
                }
            }
        }
    });

    // Report booking trends chart
    const reportBookingCtx = document.getElementById('reportBookingChart').getContext('2d');
    reportBookingChart = new Chart(reportBookingCtx, {
        type: 'bar',
        data: {
            labels: ['Week 1', 'Week 2', 'Week 3', 'Week 4'],
            datasets: [
                {
                    label: 'Confirmed',
                    data: [45, 60, 55, 70],
                    backgroundColor: '#2ecc71'
                },
                {
                    label: 'Cancelled',
                    data: [5, 10, 8, 3],
                    backgroundColor: '#e74c3c'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Number of Bookings'
                    }
                }
            }
        }
    });

    // Report payment methods chart
    const reportPaymentCtx = document.getElementById('reportPaymentChart').getContext('2d');
    reportPaymentChart = new Chart(reportPaymentCtx, {
        type: 'pie',
        data: {
            labels: ['eSewa', 'Khalti', 'Cash'],
            datasets: [{
                data: [35, 50, 15],
                backgroundColor: [
                    '#4361ee',
                    '#4cc9f0',
                    '#3f37c9'
                ],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const label = context.label || '';
                            const value = context.raw || 0;
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const percentage = Math.round((value / total) * 100);
                            return `${label}: ${percentage}%`;
                        }
                    }
                }
            }
        }
    });
}

// Load section data
function loadSectionData(section) {
    switch (section) {
        case 'dashboardContent':
            loadDashboardData();
            break;
        case 'usersContent':
            $('#usersTable').DataTable().ajax.reload();
            break;
        case 'busesContent':
            $('#busesTable').DataTable().ajax.reload();
            break;
        case 'routesContent':
            $('#routesTable').DataTable().ajax.reload();
            break;
        case 'operatorsContent':
            $('#operatorsTable').DataTable().ajax.reload();
            break;
        case 'bookingsContent':
            $('#bookingsTable').DataTable().ajax.reload();
            break;
        case 'paymentsContent':
            $('#paymentsTable').DataTable().ajax.reload();
            break;
        case 'reportsContent':
            loadReportData();
            break;
        case 'settingsContent':
            loadSystemSettings();
            break;
        case 'gatewayContent':
            loadGatewaySettings();
            break;
        case 'auditContent':
            $('#auditTable').DataTable().ajax.reload();
            break;
    }
}

// Load dashboard data
function loadDashboardData() {
    $.get('?action=get_dashboard_data', function(response) {
        // Update counts
        $('#recentBookingsTable').DataTable().clear().rows.add(response.recentBookings).draw();
        
        // Update charts with real data
        bookingsChart.data.labels = response.chartData.labels || ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul'];
        bookingsChart.data.datasets[0].data = response.chartData.bookings || [120, 190, 170, 220, 250, 300, 270];
        bookingsChart.data.datasets[1].data = response.chartData.revenue || [30000, 25000, 18000, 32000, 40000, 45000, 38000];
        bookingsChart.update();
        
        revenueChart.data.datasets[0].data = response.chartData.paymentMethods || [30000, 45000, 15000];
        revenueChart.update();
    }).fail(function() {
        showErrorToast('Failed to load dashboard data');
    });
}

// Load report data
function loadReportData() {
    const startDate = $('#reportStartDate').val() || new Date().toISOString().split('T')[0];
    const endDate = $('#reportEndDate').val() || new Date().toISOString().split('T')[0];
    
    $.get('?action=get_booking_reports', { start: startDate, end: endDate }, function(reportData) {
        $('#reportTable').DataTable().clear().rows.add(reportData).draw();
    }).fail(function() {
        showErrorToast('Failed to load report data');
    });
    
    $.get('?action=get_revenue_stats', { start: startDate, end: endDate }, function(stats) {
        $('#totalBookingsStat').text(stats.total_bookings);
        $('#totalRevenueStat').text('₨' + parseFloat(stats.total_revenue).toFixed(2));
        $('#avgBookingStat').text('₨' + parseFloat(stats.avg_booking_value).toFixed(2));
        $('#completionRateStat').text(parseFloat(stats.completion_rate).toFixed(1) + '%');
    }).fail(function() {
        showErrorToast('Failed to load revenue stats');
    });
    
    $.get('?action=get_report_charts', { start: startDate, end: endDate }, function(chartData) {
        reportBookingChart.data.labels = chartData.bookingTrends.labels;
        reportBookingChart.data.datasets[0].data = chartData.bookingTrends.confirmed;
        reportBookingChart.data.datasets[1].data = chartData.bookingTrends.cancelled;
        reportBookingChart.update();
        
        reportPaymentChart.data.datasets[0].data = chartData.paymentMethods;
        reportPaymentChart.update();
    }).fail(function() {
        showErrorToast('Failed to load chart data');
    });
}

// Load system settings
function loadSystemSettings() {
    $.get('?action=get_settings', function(settings) {
        if (settings) {
            $('#systemSettingsForm input[name="system_name"]').val(settings.system_name);
            $('#systemSettingsForm select[name="timezone"]').val(settings.timezone);
            $('#systemSettingsForm select[name="date_format"]').val(settings.date_format);
            $('#systemSettingsForm select[name="items_per_page"]').val(settings.items_per_page);
            $('#systemSettingsForm select[name="currency"]').val(settings.currency);
            $('#systemSettingsForm input[name="enable_discounts"]').prop('checked', settings.enable_discounts == 1);
            
            // Set payment methods
            const paymentMethods = JSON.parse(settings.payment_methods || '[]');
            $('#systemSettingsForm input[name="payment_methods[]"]').prop('checked', false);
            paymentMethods.forEach(method => {
                $(`#systemSettingsForm input[name="payment_methods[]"][value="${method}"]`).prop('checked', true);
            });
        }
    }).fail(function() {
        showErrorToast('Failed to load system settings');
    });
}

// Load gateway settings
function loadGatewaySettings() {
    $.get('?action=get_gateway_settings', function(gateways) {
        if (gateways.esewa) {
            $('#esewaSettingsForm input[name="enabled"]').prop('checked', gateways.esewa.enabled);
            $('#esewaSettingsForm input[name="sandbox"][value="' + (gateways.esewa.sandbox ? '1' : '0') + '"]').prop('checked', true);
            $('#esewaSettingsForm input[name="merchant_id"]').val(gateways.esewa.merchant_id);
            $('#esewaSettingsForm input[name="secret_key"]').val(gateways.esewa.secret_key);
            $('#esewaSettingsForm input[name="service_code"]').val(gateways.esewa.service_code);
        }
        
        if (gateways.khalti) {
            $('#khaltiSettingsForm input[name="enabled"]').prop('checked', gateways.khalti.enabled);
            $('#khaltiSettingsForm input[name="sandbox"][value="' + (gateways.khalti.sandbox ? '1' : '0') + '"]').prop('checked', true);
            $('#khaltiSettingsForm input[name="public_key"]').val(gateways.khalti.public_key);
            $('#khaltiSettingsForm input[name="secret_key"]').val(gateways.khalti.secret_key);
            $('#khaltiSettingsForm input[name="merchant_id"]').val(gateways.khalti.merchant_id);
        }
    }).fail(function() {
        showErrorToast('Failed to load gateway settings');
    });
}

// Initialize modals
function initModals() {
    // User modals
    $('#addUserBtn').click(function() {
        $('#addUserModal').modal('show');
    });
    
    $(document).on('click', '.edit-user', function() {
        const userId = $(this).data('id');
        $.get('?action=get_user', { id: userId }, function(user) {
            if (user) {
                $('#editUserForm input[name="user_id"]').val(user.user_id);
                $('#editUserForm input[name="name"]').val(user.name);
                $('#editUserForm input[name="email"]').val(user.email);
                $('#editUserForm input[name="phone"]').val(user.phone);
                $('#editUserForm select[name="role"]').val(user.role);
                $('#editUserForm select[name="status"]').val(user.status);
                $('#editUserModal').modal('show');
            }
        }).fail(function() {
            showErrorToast('Failed to load user data');
        });
    });
    
    $(document).on('click', '.delete-user', function() {
        const userId = $(this).data('id');
        Swal.fire({
            title: 'Are you sure?',
            text: "You won't be able to revert this!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#4361ee',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.get('?action=delete_user', { id: userId }, function() {
                    $('#usersTable').DataTable().ajax.reload();
                    showSuccessToast('User deleted successfully');
                }).fail(function() {
                    showErrorToast('Failed to delete user');
                });
            }
        });
    });
    
    // Bus modals
    $('#addBusBtn').click(function() {
        // Load operators and routes for dropdowns
        $.get('?action=get_operators', function(operators) {
            const operatorSelect = $('#addBusForm select[name="operator_id"]');
            operatorSelect.empty();
            operators.forEach(operator => {
                operatorSelect.append(`<option value="${operator.operator_id}">${operator.company_name}</option>`);
            });
        });
        
        $.get('?action=get_routes', function(routes) {
            const routeSelect = $('#addBusForm select[name="route_id"]');
            routeSelect.empty();
            routes.forEach(route => {
                routeSelect.append(`<option value="${route.route_id}">${route.departure_city} to ${route.destination_city}</option>`);
            });
        });
        
        $('#addBusModal').modal('show');
    });
    
    $(document).on('click', '.edit-bus', function() {
        const busId = $(this).data('id');
        
        // Load operators and routes for dropdowns
        $.get('?action=get_operators', function(operators) {
            const operatorSelect = $('#editBusForm select[name="operator_id"]');
            operatorSelect.empty();
            operators.forEach(operator => {
                operatorSelect.append(`<option value="${operator.operator_id}">${operator.company_name}</option>`);
            });
            
            // Now load bus data
            $.get('?action=get_bus', { id: busId }, function(bus) {
                if (bus) {
                    $('#editBusForm input[name="bus_id"]').val(bus.bus_id);
                    $('#editBusForm input[name="bus_number"]').val(bus.bus_number);
                    $('#editBusForm input[name="bus_name"]').val(bus.bus_name);
                    $('#editBusForm select[name="operator_id"]').val(bus.operator_id);
                    $('#editBusForm select[name="route_id"]').val(bus.route_id);
                    $('#editBusForm input[name="capacity"]').val(bus.capacity);
                    $('#editBusForm select[name="type_id"]').val(bus.type);
                    $('#editBusForm select[name="status"]').val(bus.status);
                    
                    // Load routes after setting operator
                    $.get('?action=get_routes', function(routes) {
                        const routeSelect = $('#editBusForm select[name="route_id"]');
                        routeSelect.empty();
                        routes.forEach(route => {
                            routeSelect.append(`<option value="${route.route_id}">${route.departure_city} to ${route.destination_city}</option>`);
                        });
                        routeSelect.val(bus.route_id);
                        
                        $('#editBusModal').modal('show');
                    });
                }
            }).fail(function() {
                showErrorToast('Failed to load bus data');
            });
        }).fail(function() {
            showErrorToast('Failed to load operators');
        });
    });
    
    $(document).on('click', '.delete-bus', function() {
        const busId = $(this).data('id');
        Swal.fire({
            title: 'Are you sure?',
            text: "You won't be able to revert this!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#4361ee',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.get('?action=delete_bus', { id: busId }, function() {
                    $('#busesTable').DataTable().ajax.reload();
                    showSuccessToast('Bus deleted successfully');
                }).fail(function() {
                    showErrorToast('Failed to delete bus');
                });
            }
        });
    });
    
    // Route modals
    $('#addRouteBtn').click(function() {
        $('#addRouteModal').modal('show');
    });
    
    $(document).on('click', '.edit-route', function() {
        const routeId = $(this).data('id');
        $.get('?action=get_route', { id: routeId }, function(route) {
            if (route) {
                $('#editRouteForm input[name="route_id"]').val(route.route_id);
                $('#editRouteForm input[name="departure_city"]').val(route.departure_city);
                $('#editRouteForm input[name="destination_city"]').val(route.destination_city);
                $('#editRouteForm input[name="distance"]').val(route.distance);
                $('#editRouteForm input[name="duration"]').val(route.duration);
                $('#editRouteForm input[name="base_fare"]').val(route.base_fare);
                $('#editRouteForm select[name="status"]').val(route.status);
                $('#editRouteModal').modal('show');
            }
        }).fail(function() {
            showErrorToast('Failed to load route data');
        });
    });
    
    $(document).on('click', '.delete-route', function() {
        const routeId = $(this).data('id');
        Swal.fire({
            title: 'Are you sure?',
            text: "You won't be able to revert this!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#4361ee',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.get('?action=delete_route', { id: routeId }, function() {
                    $('#routesTable').DataTable().ajax.reload();
                    showSuccessToast('Route deleted successfully');
                }).fail(function() {
                    showErrorToast('Failed to delete route');
                });
            }
        });
    });
    
    // Operator modals
    $('#addOperatorBtn').click(function() {
        $('#addOperatorModal').modal('show');
    });
    
    $(document).on('click', '.edit-operator', function() {
        const operatorId = $(this).data('id');
        $.get('?action=get_operator', { id: operatorId }, function(operator) {
            if (operator) {
                $('#editOperatorForm input[name="operator_id"]').val(operator.operator_id);
                $('#editOperatorForm input[name="company_name"]').val(operator.company_name);
                $('#editOperatorForm input[name="contact_person"]').val(operator.contact_person);
                $('#editOperatorForm input[name="email"]').val(operator.email);
                $('#editOperatorForm input[name="phone"]').val(operator.phone);
                $('#editOperatorForm textarea[name="address"]').val(operator.address);
                $('#editOperatorForm select[name="status"]').val(operator.status);
                $('#editOperatorModal').modal('show');
            }
        }).fail(function() {
            showErrorToast('Failed to load operator data');
        });
    });
    
    $(document).on('click', '.delete-operator', function() {
        const operatorId = $(this).data('id');
        Swal.fire({
            title: 'Are you sure?',
            text: "You won't be able to revert this!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#4361ee',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.get('?action=delete_operator', { id: operatorId }, function() {
                    $('#operatorsTable').DataTable().ajax.reload();
                    showSuccessToast('Operator deleted successfully');
                }).fail(function() {
                    showErrorToast('Failed to delete operator');
                });
            }
        });
    });
    
    // Booking modals
    $(document).on('click', '.view-booking', function() {
        const bookingId = $(this).data('id');
        $.get('?action=get_booking', { id: bookingId }, function(booking) {
            if (booking) {
                $('#bookingId').text(booking.booking_id);
                $('#bookingRef').text(booking.booking_reference);
                $('#bookingStatus').text(booking.status).removeClass().addClass('badge ' + 
                    (booking.status === 'confirmed' ? 'badge-success' : 
                     booking.status === 'cancelled' ? 'badge-danger' : 'badge-warning'));
                $('#bookingDate').text(booking.booking_date);
                $('#travelDate').text(booking.travel_date);
                $('#bookingAmount').text('₨' + parseFloat(booking.total_amount).toFixed(2));
                
                $('#passengerName').text(booking.user_name);
                $('#passengerPhone').text(booking.phone || 'N/A');
                $('#passengerEmail').text(booking.email || 'N/A');
                $('#passengerSeats').text(booking.seats || 'N/A');
                
                $('#tripBus').text(booking.bus_name);
                $('#tripRoute').text(booking.route);
                $('#departureTime').text(booking.departure_time || 'N/A');
                $('#arrivalTime').text(booking.arrival_time || 'N/A');
                
                $('#paymentStatus').text(booking.payment_status || 'N/A').removeClass().addClass('badge ' + 
                    (booking.payment_status === 'completed' ? 'badge-success' : 
                     booking.payment_status === 'failed' ? 'badge-danger' : 
                     booking.payment_status === 'pending' ? 'badge-warning' : 'badge-secondary'));
                $('#paymentMethod').text(booking.payment_method || 'N/A');
                $('#paymentDate').text(booking.payment_date || 'N/A');
                $('#transactionId').text(booking.transaction_id || 'N/A');
                
                $('#cancelBookingBtn').toggle(booking.status === 'confirmed' || booking.status === 'pending');
                $('#cancelBookingBtn').data('id', booking.booking_id);
                
                $('#viewBookingModal').modal('show');
            }
        }).fail(function() {
            showErrorToast('Failed to load booking data');
        });
    });
    
    $(document).on('click', '.cancel-booking', function() {
        const bookingId = $(this).data('id');
        Swal.fire({
            title: 'Are you sure?',
            text: "This will cancel the booking and may issue a refund if payment was made!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#4361ee',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, cancel it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.get('?action=cancel_booking', { id: bookingId }, function() {
                    $('#bookingsTable').DataTable().ajax.reload();
                    showSuccessToast('Booking cancelled successfully');
                }).fail(function() {
                    showErrorToast('Failed to cancel booking');
                });
            }
        });
    });
    
    $('#cancelBookingBtn').click(function() {
        const bookingId = $(this).data('id');
        Swal.fire({
            title: 'Are you sure?',
            text: "This will cancel the booking and may issue a refund if payment was made!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#4361ee',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, cancel it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.get('?action=cancel_booking', { id: bookingId }, function() {
                    $('#bookingsTable').DataTable().ajax.reload();
                    $('#viewBookingModal').modal('hide');
                    showSuccessToast('Booking cancelled successfully');
                }).fail(function() {
                    showErrorToast('Failed to cancel booking');
                });
            }
        });
    });
    
    $('#printTicketBtn').click(function() {
        // In a real implementation, this would generate a printable ticket
        Swal.fire({
            title: 'Print Ticket',
            text: 'This would open a printable ticket in a new window',
            icon: 'info',
            confirmButtonColor: '#4361ee'
        });
    });
    
    // Payment modals
    $(document).on('click', '.view-payment', function() {
        const paymentId = $(this).data('id');
        $.get('?action=get_payment', { id: paymentId }, function(payment) {
            if (payment) {
                $('#paymentId').text(payment.payment_id);
                $('#paymentBookingRef').text(payment.booking_reference);
                $('#paymentModalStatus').text(payment.status).removeClass().addClass('badge ' + 
                    (payment.status === 'completed' ? 'badge-success' : 
                     payment.status === 'failed' ? 'badge-danger' : 
                     payment.status === 'pending' ? 'badge-warning' : 'badge-info'));
                $('#paymentModalAmount').text('₨' + parseFloat(payment.amount).toFixed(2));
                $('#paymentModalMethod').text(payment.payment_method);
                $('#paymentModalTransactionId').text(payment.transaction_id);
                $('#paymentModalDate').text(payment.payment_date);
                $('#paymentModalCustomer').text(payment.user_name);
                
                $('#refundPaymentBtn').toggle(payment.status === 'completed');
                $('#refundPaymentBtn').data('id', payment.payment_id);
                
                $('#viewPaymentModal').modal('show');
            }
        }).fail(function() {
            showErrorToast('Failed to load payment data');
        });
    });
    
    $(document).on('click', '.refund-payment', function() {
        const paymentId = $(this).data('id');
        Swal.fire({
            title: 'Process Refund',
            text: "Are you sure you want to refund this payment?",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#4361ee',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, refund it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.get('?action=refund_payment', { id: paymentId }, function(response) {
                    if (response.success) {
                        $('#paymentsTable').DataTable().ajax.reload();
                        showSuccessToast(response.message || 'Refund processed successfully');
                    } else {
                        showErrorToast(response.error || 'Failed to process refund');
                    }
                }).fail(function() {
                    showErrorToast('Failed to process refund');
                });
            }
        });
    });
    
    $('#refundPaymentBtn').click(function() {
        const paymentId = $(this).data('id');
        Swal.fire({
            title: 'Process Refund',
            text: "Are you sure you want to refund this payment?",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#4361ee',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, refund it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.get('?action=refund_payment', { id: paymentId }, function(response) {
                    if (response.success) {
                        $('#paymentsTable').DataTable().ajax.reload();
                        $('#viewPaymentModal').modal('hide');
                        showSuccessToast(response.message || 'Refund processed successfully');
                    } else {
                        showErrorToast(response.error || 'Failed to process refund');
                    }
                }).fail(function() {
                    showErrorToast('Failed to process refund');
                });
            }
        });
    });
    
    // Audit log modal
    $(document).on('click', '.view-audit', function() {
        const logId = $(this).data('id');
        $.get('?action=get_audit_log', { id: logId }, function(log) {
            if (log) {
                $('#auditId').text(log.log_id);
                $('#auditUser').text(log.user_name || 'System');
                $('#auditAction').text(log.action);
                $('#auditEntity').text(log.entity);
                $('#auditDetails').text(log.details);
                $('#auditIp').text(log.ip_address);
                $('#auditTimestamp').text(log.timestamp);
                
                $('#viewAuditModal').modal('show');
            }
        }).fail(function() {
            showErrorToast('Failed to load audit log');
        });
    });
}

// Initialize forms
function initForms() {
    // Add user form
    $('#addUserForm').submit(function(e) {
        e.preventDefault();
        const formData = $(this).serializeArray();
        const data = {};
        formData.forEach(item => {
            data[item.name] = item.value;
        });
        
        $.ajax({
            url: '?action=add_user',
            type: 'POST',
            contentType: 'application/json',
            data: JSON.stringify(data),
            success: function(response) {
                if (response.success) {
                    $('#addUserModal').modal('hide');
                    $('#usersTable').DataTable().ajax.reload();
                    showSuccessToast('User added successfully');
                    $('#addUserForm')[0].reset();
                }
            },
            error: function() {
                showErrorToast('Failed to add user');
            }
        });
    });
    
    // Edit user form
    $('#editUserForm').submit(function(e) {
        e.preventDefault();
        const formData = $(this).serializeArray();
        const data = {};
        formData.forEach(item => {
            data[item.name] = item.value;
        });
        
        $.ajax({
            url: '?action=update_user',
            type: 'POST',
            contentType: 'application/json',
            data: JSON.stringify(data),
            success: function(response) {
                if (response.success) {
                    $('#editUserModal').modal('hide');
                    $('#usersTable').DataTable().ajax.reload();
                    showSuccessToast('User updated successfully');
                }
            },
            error: function() {
                showErrorToast('Failed to update user');
            }
        });
    });
    

// Add bus form
$('#addBusForm').submit(function(e) {
    e.preventDefault();
    const formData = {
        bus_number: $('#addBusForm input[name="bus_number"]').val(),
        bus_name: $('#addBusForm input[name="bus_name"]').val(),
        operator_id: $('#addBusForm select[name="operator_id"]').val(),
        route_id: $('#addBusForm select[name="route_id"]').val(),
        type_id: $('#addBusForm select[name="type_id"]').val(), // Make sure this matches a type_id from bus_types
        status: $('#addBusForm select[name="status"]').val()
    };
    
    $.ajax({
        url: '?action=add_bus',
        type: 'POST',
        contentType: 'application/json',
        data: JSON.stringify(formData),
        success: function(response) {
            if (response.success) {
                $('#addBusModal').modal('hide');
                $('#busesTable').DataTable().ajax.reload();
                showSuccessToast('Bus added successfully');
                $('#addBusForm')[0].reset();
            } else {
                showErrorToast(response.error || 'Failed to add bus');
            }
        },
        error: function(xhr) {
            showErrorToast(xhr.responseJSON?.error || 'Failed to add bus');
        }
    });
});
    
    // Edit bus form
    $('#editBusForm').submit(function(e) {
        e.preventDefault();
        const formData = $(this).serializeArray();
        const data = {};
        formData.forEach(item => {
            data[item.name] = item.value;
        });
        
        $.ajax({
            url: '?action=update_bus',
            type: 'POST',
            contentType: 'application/json',
            data: JSON.stringify(data),
            success: function(response) {
                if (response.success) {
                    $('#editBusModal').modal('hide');
                    $('#busesTable').DataTable().ajax.reload();
                    showSuccessToast('Bus updated successfully');
                }
            },
            error: function() {
                showErrorToast('Failed to update bus');
            }
        });
    });
    
    // Add route form
    $('#addRouteForm').submit(function(e) {
        e.preventDefault();
        const formData = $(this).serializeArray();
        const data = {};
        formData.forEach(item => {
            data[item.name] = item.value;
        });
        
        $.ajax({
            url: '?action=add_route',
            type: 'POST',
            contentType: 'application/json',
            data: JSON.stringify(data),
            success: function(response) {
                if (response.success) {
                    $('#addRouteModal').modal('hide');
                    $('#routesTable').DataTable().ajax.reload();
                    showSuccessToast('Route added successfully');
                    $('#addRouteForm')[0].reset();
                }
            },
            error: function() {
                showErrorToast('Failed to add route');
            }
        });
    });
    
    // Edit route form
    $('#editRouteForm').submit(function(e) {
        e.preventDefault();
        const formData = $(this).serializeArray();
        const data = {};
        formData.forEach(item => {
            data[item.name] = item.value;
        });
        
        $.ajax({
            url: '?action=update_route',
            type: 'POST',
            contentType: 'application/json',
            data: JSON.stringify(data),
            success: function(response) {
                if (response.success) {
                    $('#editRouteModal').modal('hide');
                    $('#routesTable').DataTable().ajax.reload();
                    showSuccessToast('Route updated successfully');
                }
            },
            error: function() {
                showErrorToast('Failed to update route');
            }
        });
    });
    
    // Add operator form
$('#addOperatorForm').submit(function(e) {
    e.preventDefault();
    
    const formData = {
        company_name: $('#addOperatorForm input[name="company_name"]').val(),
        // license_number: $('#addOperatorForm input[name="license_number"]').val(),
        contact_person: $('#addOperatorForm input[name="contact_person"]').val(),
        phone: $('#addOperatorForm input[name="phone"]').val(),
        email: $('#addOperatorForm input[name="email"]').val(),
        address: $('#addOperatorForm textarea[name="address"]').val()
    };
    
    $.ajax({
        url: '?action=add_operator',
        type: 'POST',
        contentType: 'application/json',
        data: JSON.stringify(formData),
        success: function(response) {
            if (response.success) {
                $('#operatorsTable').DataTable().ajax.reload();
                $('#addOperatorModal').modal('hide');
                showSuccessToast('Operator added successfully');
            } else {
                showErrorToast(response.error);
            }
        },
        error: function(xhr) {
            showErrorToast(xhr.responseJSON?.error || 'Failed to add operator');
        }
    });
});
    // Edit operator form
    $('#editOperatorForm').submit(function(e) {
        e.preventDefault();
        const formData = $(this).serializeArray();
        const data = {};
        formData.forEach(item => {
            data[item.name] = item.value;
        });
        
        $.ajax({
            url: '?action=update_operator',
            type: 'POST',
            contentType: 'application/json',
            data: JSON.stringify(data),
            success: function(response) {
                if (response.success) {
                    $('#editOperatorModal').modal('hide');
                    $('#operatorsTable').DataTable().ajax.reload();
                    showSuccessToast('Operator updated successfully');
                }
            },
            error: function() {
                showErrorToast('Failed to update operator');
            }
        });
    });
    
    // System settings form
    $('#systemSettingsForm').submit(function(e) {
        e.preventDefault();
        const formData = $(this).serializeArray();
        const data = {};
        formData.forEach(item => {
            if (item.name === 'payment_methods[]') {
                if (!data.payment_methods) data.payment_methods = [];
                data.payment_methods.push(item.value);
            } else {
                data[item.name] = item.value;
            }
        });
        
        $.ajax({
            url: '?action=update_settings',
            type: 'POST',
            contentType: 'application/json',
            data: JSON.stringify(data),
            success: function(response) {
                if (response.success) {
                    showSuccessToast('System settings updated successfully');
                }
            },
            error: function() {
                showErrorToast('Failed to update system settings');
            }
        });
    });
    
    // eSewa settings form
    $('#esewaSettingsForm').submit(function(e) {
        e.preventDefault();
        const formData = $(this).serializeArray();
        const data = {};
        formData.forEach(item => {
            data[item.name] = item.value;
        });
        
        $.ajax({
            url: '?action=update_gateway_settings',
            type: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({ esewa: data }),
            success: function(response) {
                if (response.success) {
                    showSuccessToast('eSewa settings updated successfully');
                }
            },
            error: function() {
                showErrorToast('Failed to update eSewa settings');
            }
        });
    });
    
    // Khalti settings form
    $('#khaltiSettingsForm').submit(function(e) {
        e.preventDefault();
        const formData = $(this).serializeArray();
        const data = {};
        formData.forEach(item => {
            data[item.name] = item.value;
        });
        
        $.ajax({
            url: '?action=update_gateway_settings',
            type: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({ khalti: data }),
            success: function(response) {
                if (response.success) {
                    showSuccessToast('Khalti settings updated successfully');
                }
            },
            error: function() {
                showErrorToast('Failed to update Khalti settings');
            }
        });
    });
}

// Initialize buttons
function initButtons() {
    // Refresh buttons
    $('#refreshUsers').click(function() {
        $('#usersTable').DataTable().ajax.reload();
        showSuccessToast('Users refreshed');
    });
    
    $('#refreshBuses').click(function() {
        $('#busesTable').DataTable().ajax.reload();
        showSuccessToast('Buses refreshed');
    });
    
    $('#refreshRoutes').click(function() {
        $('#routesTable').DataTable().ajax.reload();
        showSuccessToast('Routes refreshed');
    });
    
    $('#refreshOperators').click(function() {
        $('#operatorsTable').DataTable().ajax.reload();
        showSuccessToast('Operators refreshed');
    });
    
    $('#refreshBookings').click(function() {
        $('#bookingsTable').DataTable().ajax.reload();
        showSuccessToast('Bookings refreshed');
    });
    
    $('#refreshPayments').click(function() {
        $('#paymentsTable').DataTable().ajax.reload();
        showSuccessToast('Payments refreshed');
    });
    
    $('#refreshAuditLogs').click(function() {
        $('#auditTable').DataTable().ajax.reload();
        showSuccessToast('Audit logs refreshed');
    });
    
    // Clear audit logs
    $('#clearAuditLogs').click(function() {
        Swal.fire({
            title: 'Are you sure?',
            text: "This will permanently delete all audit logs!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#4361ee',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, clear them!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.get('?action=clear_audit_logs', function() {
                    $('#auditTable').DataTable().ajax.reload();
                    showSuccessToast('Audit logs cleared successfully');
                }).fail(function() {
                    showErrorToast('Failed to clear audit logs');
                });
            }
        });
    });
    
    // Report buttons
    $('#generateReport').click(function() {
        loadReportData();
    });
    
    $('#resetReport').click(function() {
        $('#reportStartDate').val('');
        $('#reportEndDate').val('');
        loadReportData();
    });
    
    // Export buttons
    $('#exportBookings').click(function() {
        Swal.fire({
            title: 'Export Bookings',
            text: 'This would export the current bookings to a CSV file',
            icon: 'info',
            confirmButtonColor: '#4361ee'
        });
    });
    
    $('#exportPayments').click(function() {
        Swal.fire({
            title: 'Export Payments',
            text: 'This would export the current payments to a CSV file',
            icon: 'info',
            confirmButtonColor: '#4361ee'
        });
    });
    
    $('#exportReport').click(function() {
        Swal.fire({
            title: 'Export Report',
            text: 'This would export the current report to a PDF file',
            icon: 'info',
            confirmButtonColor: '#4361ee'
        });
    });
}

// Show success toast
function showSuccessToast(message) {
    $('#toastMessage').text(message || 'Operation completed successfully');
    const toast = new bootstrap.Toast(document.getElementById('successToast'));
    toast.show();
}

// Show error toast
function showErrorToast(message) {
    $('#errorToastMessage').text(message || 'An error occurred');
    const toast = new bootstrap.Toast(document.getElementById('errorToast'));
    toast.show();
}
</script>
</body>
</html>