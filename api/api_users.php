<?php
// api_handler.php
header('Content-Type: application/json');
ob_start();

try {
    require_once __DIR__.'/includes/db.php';
    
    // Authentication check
    session_start();
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
        throw new Exception('Unauthorized access');
    }

    if (!isset($_GET['action'])) {
        throw new Exception('No action specified');
    }

    $response = [];
    $draw = isset($_GET['draw']) ? (int)$_GET['draw'] : 1;
    
    switch ($_GET['action']) {
        case 'get_users':
            $stmt = $pdo->query("SELECT COUNT(*) FROM users");
            $totalRecords = $stmt->fetchColumn();
            
            $query = "SELECT * FROM users";
            $recordsFiltered = $totalRecords;
            
            // Search functionality
            if (!empty($_GET['search']['value'])) {
                $search = $_GET['search']['value'];
                $query .= " WHERE name LIKE :search OR email LIKE :search";
                $params = ['search' => "%$search%"];
                $stmt = $pdo->prepare(str_replace('*', 'COUNT(*)', $query));
                $stmt->execute($params);
                $recordsFiltered = $stmt->fetchColumn();
            }
            
            // Pagination
            $query .= " LIMIT :start, :length";
            $params = $params ?? [];
            $params['start'] = (int)$_GET['start'];
            $params['length'] = (int)$_GET['length'];
            
            $stmt = $pdo->prepare($query);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
            }
            $stmt->execute();
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $response = [
                'draw' => $draw,
                'recordsTotal' => $totalRecords,
                'recordsFiltered' => $recordsFiltered,
                'data' => $data
            ];
            break;
            
        // Add similar cases for other tables
        case 'get_buses':
            // Similar structure as get_users
            break;
            
        default:
            throw new Exception('Invalid action');
    }
    
    ob_end_clean();
    echo json_encode($response);
    exit();

} catch (PDOException $e) {
    ob_end_clean();
    http_response_code(500);
    echo json_encode(['error' => 'Database error']);
    exit();
} catch (Exception $e) {
    ob_end_clean();
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
    exit();
}