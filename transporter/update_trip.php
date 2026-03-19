<?php
/**
 * update_trip.php - Backend Status Controller
 * Purpose: Handles the actual database updates when a transporter clicks Pickup or Deliver.
 */

if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';

// 1. Security Check: Only logged-in transporters can execute this
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'transporter') {
    header("Location: ../index.php");
    exit();
}

// 2. Parameter Validation
if (isset($_GET['action']) && isset($_GET['bid_id'])) {
    $database = new Database();
    $conn = $database->getConnection();
    
    $user_id = $_SESSION['user_id'];
    $bid_id = (int)$_GET['bid_id'];
    $action = $_GET['action'];

    try {
        // Start transaction for data integrity
        $conn->beginTransaction();

        if ($action === 'pickup') {
            /** * STEP: PICKUP
             * Change product status to 'on-route'
             */
            $sql = "UPDATE products p 
                    JOIN bids b ON p.id = b.product_id 
                    SET p.transport_status = 'on-route' 
                    WHERE b.id = :bid AND b.transporter_id = :tid";
            $stmt = $conn->prepare($sql);
            $stmt->execute(['bid' => $bid_id, 'tid' => $user_id]);

        } elseif ($action === 'deliver') {
            /** * STEP: DELIVERY
             * 1. Change product status to 'delivered'
             * 2. Mark the bid as 'completed'
             */
            
            // Update product status
            $sql_prod = "UPDATE products p 
                         JOIN bids b ON p.id = b.product_id 
                         SET p.transport_status = 'delivered' 
                         WHERE b.id = :bid AND b.transporter_id = :tid";
            $stmt_prod = $conn->prepare($sql_prod);
            $stmt_prod->execute(['bid' => $bid_id, 'tid' => $user_id]);

            // Update bid status
            $sql_bid = "UPDATE bids SET status = 'completed' WHERE id = :bid AND transporter_id = :tid";
            $stmt_bid = $conn->prepare($sql_bid);
            $stmt_bid->execute(['bid' => $bid_id, 'tid' => $user_id]);
        }

        // Commit all changes
        $conn->commit();
        
        // Success: Redirect back to the active trips page
        header("Location: my_trips.php?status=success");
        exit();

    } catch (Exception $e) {
        // If anything fails, rollback database changes
        $conn->rollBack();
        error_log("Update Error: " . $e->getMessage());
        header("Location: my_trips.php?status=error");
        exit();
    }
} else {
    // If no parameters are sent, just go back
    header("Location: my_trips.php");
    exit();
}