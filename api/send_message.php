<?php
session_start();
require '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Not authenticated']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'POST method required']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['receiver_id']) || !isset($input['message']) || empty(trim($input['message']))) {
    echo json_encode(['error' => 'Receiver ID and message are required']);
    exit();
}

try {
    $pdo = getDBConnection();
    $sender_id = $_SESSION['user_id'];
    $receiver_id = $input['receiver_id'];
    $message = trim($input['message']);
    
    // Insert message
    $stmt = $pdo->prepare("INSERT INTO chat_messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
    $stmt->execute([$sender_id, $receiver_id, $message]);
    
    // Get the inserted message with sender info
    $message_id = $pdo->lastInsertId();
    $stmt = $pdo->prepare("
        SELECT m.*, u.full_name as sender_name, u.user_type as sender_type
        FROM chat_messages m
        JOIN users u ON m.sender_id = u.id
        WHERE m.id = ?
    ");
    $stmt->execute([$message_id]);
    $new_message = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'message' => $new_message
    ]);
    
} catch (PDOException $e) {
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
