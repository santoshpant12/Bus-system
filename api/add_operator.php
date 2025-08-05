<?php
header("Content-Type: application/json");
require_once '../includes/db.php';

// Check if all required fields are present
$required = ['company_name', 'contact_person', 'email', 'phone', 'office_address'];
foreach ($required as $field) {
    if (empty($_POST[$field])) {
        http_response_code(400);
        echo json_encode(['error' => "Missing required field: $field"]);
        exit;
    }
}

try {
    $pdo->beginTransaction();
    
    // First create the user account
    $userSql = "INSERT INTO users (company_name, email, phone, password_hash, role, status) 
                VALUES (?, ?, ?, ?, 'operator', 'active')";
    $password_hash = password_hash('temp_password', PASSWORD_DEFAULT); // Set a temp password
    $userStmt = $pdo->prepare($userSql);
    $userStmt->execute([
        $_POST['company_name'],
        $_POST['email'],
        $_POST['phone'],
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
        $_POST['company_name'],
        $_POST['contact_person'],  // Fixed typo: was 'contact_person' in check but 'contact_person' in execution
        $_POST['phone'],
        $_POST['email'],
        $_POST['office_address'] ?? ''
    ]);
    
    $pdo->commit();
    echo json_encode(['message' => 'Operator added successfully']);
    
} catch (PDOException $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>