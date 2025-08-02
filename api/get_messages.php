<?php
session_start();
require '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Not authenticated']);
    exit();
}

if (!isset($_GET['contact_id'])) {
    echo json_encode(['error' => 'Contact ID required']);
    exit();
}

try {
    $pdo = getDBConnection();
    $current_user_id = $_SESSION['user_id'];
    $contact_id = $_GET['contact_id'];
    
    // Get messages between current user and contact
    $stmt = $pdo->prepare("
        SELECT m.*, u.full_name as sender_name, u.user_type as sender_type, u.profile_picture as sender_profile_picture
        FROM chat_messages m
        JOIN users u ON m.sender_id = u.id
        WHERE (m.sender_id = ? AND m.receiver_id = ?) 
           OR (m.sender_id = ? AND m.receiver_id = ?)
        ORDER BY m.created_at ASC
    ");
    $stmt->execute([$current_user_id, $contact_id, $contact_id, $current_user_id]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get contact info including profile picture
    $stmt = $pdo->prepare("SELECT full_name, user_type, profile_picture FROM users WHERE id = ?");
    $stmt->execute([$contact_id]);
    $contact = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'messages' => $messages,
        'contact' => $contact,
        'current_user_id' => $current_user_id
    ]);
    
} catch (PDOException $e) {
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
