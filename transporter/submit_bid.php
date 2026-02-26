<?php
/**
 * Submit Bid - Transporter Price Submission
 */
session_start();
require_once '../db/Database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $database = new Database();
    $db = $database->getConnection();

    $product_id = $_POST['product_id'];
    $bid_amount = $_POST['bid_amount'];
    $transporter_id = $_SESSION['user_id'];

    try {
        // Insert bid into the database
        $sql = "INSERT INTO bids (product_id, transporter_id, bid_amount, status) 
                VALUES (:pid, :tid, :amount, 'pending')";
        $stmt = $db->prepare($sql);
        
        if ($stmt->execute([
            'pid' => $product_id,
            'tid' => $transporter_id,
            'amount' => $bid_amount
        ])) {
            echo "<script>alert('Bid submitted successfully!'); window.location.href='dashboard.php';</script>";
        }
    } catch (PDOException $e) {
        die("Error: " . $e->getMessage());
    }
}