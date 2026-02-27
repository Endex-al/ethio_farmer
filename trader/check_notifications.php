<?php
/**
 * Background script to check for new transport bids.
 * This is called via AJAX from the dashboard to show the red notification badge.
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';

// Set response to JSON
header('Content-Type: application/json');

// Check if trader is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit();
}

$user_id = $_SESSION['user_id'];

try {
    $database = new Database();
    $db = $database->getConnection();

    /**
     * SQL: Count only 'pending' bids for products that belong to 
     * the orders made by the current logged-in trader.
     */
    $query = "SELECT COUNT(*) as total FROM bids b
              JOIN orders o ON b.product_id = o.product_id
              WHERE o.trader_id = :tid AND b.status = 'pending'";
    
    $stmt = $db->prepare($query);
    $stmt->execute(['tid' => $user_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        'status' => 'success',
        'total_count' => (int)$row['total']
    ]);

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error']);
}
?>