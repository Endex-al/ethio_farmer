<?php
/**
 * Process Order Action - Final Debugged Version
 */
session_start();
require_once '../db/Database.php';

// 1. Session and Role Validation
$user_role = strtolower($_SESSION['role'] ?? '');
if (!isset($_SESSION['user_id']) || $user_role !== 'farmer') {
    die("Unauthorized Access: Farmer session required.");
}

if (isset($_GET['id']) && isset($_GET['action'])) {
    $order_id = (int)$_GET['id'];
    // Ensure the action starts with a Capital letter (Accepted/Cancelled)
    $action = ucfirst(strtolower($_GET['action'])); 
    $farmer_id = $_SESSION['user_id'];

    $database = new Database();
    $db = $database->getConnection();

    try {
        // 2. Ownership Check
        $verify_sql = "SELECT o.id, o.product_id, o.quantity 
                       FROM orders o 
                       JOIN products p ON o.product_id = p.id 
                       WHERE o.id = :oid AND p.farmer_id = :fid";
        
        $verify_stmt = $db->prepare($verify_sql);
        $verify_stmt->execute(['oid' => $order_id, 'fid' => $farmer_id]);
        $order_data = $verify_stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order_data) {
            die("Error: This order does not belong to your products.");
        }

        $db->beginTransaction();

        // 3. The Update Query
        // We use $action which is now "Accepted" or "Cancelled"
        $update_sql = "UPDATE orders SET status = :status WHERE id = :oid";
        $update_stmt = $db->prepare($update_sql);
        $result = $update_stmt->execute([
            'status' => $action, 
            'oid'    => $order_id
        ]);

        // 4. Stock Logic for Cancellation
        if ($action === 'Cancelled') {
            $restore_sql = "UPDATE products SET quantity = quantity + :qty WHERE id = :pid";
            $restore_stmt = $db->prepare($restore_sql);
            $restore_stmt->execute([
                'qty' => $order_data['quantity'],
                'pid' => $order_data['product_id']
            ]);
        }

        $db->commit();

        // 5. Success Redirect
        header("Location: view_orders.php?msg=updated&new_status=" . $action);
        exit();

    } catch (PDOException $e) {
        if ($db->inTransaction()) { $db->rollBack(); }
        die("Database Error: " . $e->getMessage());
    }
} else {
    header("Location: view_orders.php");
    exit();
}