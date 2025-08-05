<?php
require_once __DIR__ . '/../../config.php';
header('Content-Type: application/json');

try {
    $action = $_GET['action'] ?? '';
    $pdo = getPDO();

    switch ($action) {
        case 'get_buses':
            $stmt = $pdo->query("
                SELECT b.*, r.departure_city, r.destination_city, o.company_name 
                FROM buses b
                JOIN routes r ON b.route_id = r.route_id
                JOIN operators o ON b.operator_id = o.operator_id
            ");
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            break;

        case 'get_bus':
            $stmt = $pdo->prepare("SELECT * FROM buses WHERE bus_id = ?");
            $stmt->execute([$_GET['id']]);
            echo json_encode($stmt->fetch(PDO::FETCH_ASSOC));
            break;

        case 'add_bus':
        case 'update_bus':
            $data = $_POST;
            
            if ($action === 'add_bus') {
                $stmt = $pdo->prepare("INSERT INTO buses (bus_number, bus_name, operator_id, route_id, type, capacity, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$data['bus_number'], $data['bus_name'], $data['operator_id'], $data['route_id'], $data['type'], $data['capacity'], $data['status']]);
            } else {
                $stmt = $pdo->prepare("UPDATE buses SET bus_number=?, bus_name=?, operator_id=?, route_id=?, type=?, capacity=?, status=? WHERE bus_id=?");
                $stmt->execute([$data['bus_number'], $data['bus_name'], $data['operator_id'], $data['route_id'], $data['type'], $data['capacity'], $data['status'], $data['bus_id']]);
            }
            echo json_encode(['success' => true]);
            break;

        case 'delete_bus':
            $stmt = $pdo->prepare("DELETE FROM buses WHERE bus_id = ?");
            $stmt->execute([$_GET['id']]);
            echo json_encode(['success' => true]);
            break;

        default:
            http_response_code(400);
            echo json_encode(['error' => 'Invalid action']);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>