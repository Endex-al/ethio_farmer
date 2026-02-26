<?php
// trader/send_msg.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $db = new Database();
    $conn = $db->getConnection();
    
    $sender_id = $_SESSION['user_id'];
    $receiver_id = $_POST['receiver_id'];
    $message = $_POST['message'];

    $sql = "INSERT INTO messages (sender_id, receiver_id, message, is_read) 
            VALUES (:sid, :rid, :msg, 0)";
    $stmt = $conn->prepare($sql);
    
    if ($stmt->execute(['sid' => $sender_id, 'rid' => $receiver_id, 'msg' => $message])) {
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error']);
    }
}