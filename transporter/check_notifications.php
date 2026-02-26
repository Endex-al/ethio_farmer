<?php
/**
 * Check Notifications - Ethio-Farmer System
 * Background script to fetch pending shipments for transporters
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }

require_once '../db/Database.php';

// Set response header to JSON format
header('Content-Type: application/json');

// Access Control: Ensure only transporters can access this script
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'transporter') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized Access']);
    exit();
}

try {
    $database = new Database();
    $db = $database->getConnection();

    /**
     * SQL Logic: Count products that are 'sold_out' (bought by a trader) 
     * but have a transport status of 'pending' (no transporter assigned yet).
     */
    $query = "SELECT COUNT(*) as total FROM products 
              WHERE transport_status = 'pending' 
              AND status = 'sold_out'";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    // Send response back to the dashboard AJAX call
    echo json_encode([
        'status' => 'success',
        'total_count' => (int)$row['total']
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}