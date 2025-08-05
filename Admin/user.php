<?php
require_once __DIR__ . '../../Includes/db.php';
header('Content-Type: application/json');

try {
    $action = $_GET['action'] ?? '';
    $pdo = getPDO();

    switch ($action) {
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
        case 'update_user':
            $data = $_POST;
            if (isset($data['password'])) {
                $data['password'] = password_hash($data['password'], PASSWORD_BCRYPT);
            }
            
            if ($action === 'add_user') {
                $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, role, status, password) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$data['name'], $data['email'], $data['phone'], $data['role'], $data['status'], $data['password']]);
            } else {
                $sql = "UPDATE users SET name=?, email=?, phone=?, role=?, status=?";
                $params = [$data['name'], $data['email'], $data['phone'], $data['role'], $data['status']];
                
                if (!empty($data['password'])) {
                    $sql .= ", password=?";
                    $params[] = $data['password'];
                }
                
                $sql .= " WHERE user_id=?";
                $params[] = $data['user_id'];
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
            }
            echo json_encode(['success' => true]);
            break;

        case 'delete_user':
            $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = ?");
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