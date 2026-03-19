<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $db = (new Database())->getConnection();
    $sender_id = $_SESSION['user_id'];
    $receiver_id = (int)$_POST['receiver_id'];
    $message = trim($_POST['message']);

    if (!empty($message)) {
        $stmt = $db->prepare("INSERT INTO messages (sender_id, receiver_id, message, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->execute([$sender_id, $receiver_id, $message]);
    }
    
    header("Location: chat.php?receiver_id=" . $receiver_id);
    exit();
}