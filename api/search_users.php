<?php
session_start();
require '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Not authenticated']);
    exit();
}

if (!isset($_GET['query']) || empty(trim($_GET['query']))) {
    echo json_encode([]);
    exit();
}

try {
    $pdo = getDBConnection();
    $query = '%' . trim($_GET['query']) . '%';
    $user_type = $_SESSION['user_type'];
    $current_user_id = $_SESSION['user_id'];
    
    // Unrestricted search - all users can search all other users
    $stmt = $pdo->prepare("
        SELECT id, full_name, user_type, email, profile_picture 
        FROM users 
        WHERE is_active = 1 
        AND id != ? 
        AND (full_name LIKE ? OR email LIKE ?)
        ORDER BY full_name
        LIMIT 20
    ");
    $stmt->execute([$current_user_id, $query, $query]);
    
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($users);
    
} catch (PDOException $e) {
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
