<?php
/**
 * delete_product.php - Handles secure product deletion with dependency checking
 */
require_once '../db/Database.php';
session_start();

// 1. Authentication Check: Ensure the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

if (isset($_GET['id'])) {
    $database = new Database();
    $db = $database->getConnection();
    
    $product_id = $_GET['id'];
    $farmer_id = $_SESSION['user_id'];

    try {
        /**
         * 2. Dependency Check:
         * Before deleting, check if this product exists in the 'orders' table.
         * This prevents the "Integrity constraint violation" (Fatal Error).
         */
        $check_query = "SELECT COUNT(*) FROM orders WHERE product_id = :pid";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->execute([':pid' => $product_id]);
        $is_ordered = $check_stmt->fetchColumn();

        if ($is_ordered > 0) {
            /** * If the product is linked to an order, do not delete it.
             * Redirect back with a specific error flag.
             */
            header("Location: my_products.php?error=ordered");
            exit();
        }

        /**
         * 3. Execution:
         * If no orders exist, delete the product. 
         * Ensure the product actually belongs to the logged-in farmer (security check).
         */
        $delete_query = "DELETE FROM products WHERE id = :id AND farmer_id = :fid";
        $delete_stmt = $db->prepare($delete_query);
        $result = $delete_stmt->execute([
            ':id' => $product_id, 
            ':fid' => $farmer_id
        ]);

        if ($result) {
            // Successfully deleted
            header("Location: my_products.php?msg=deleted");
        } else {
            // Failed for unknown reason
            header("Location: my_products.php?msg=error");
        }

    } catch (PDOException $e) {
        // Catch any database errors and redirect safely
        header("Location: my_products.php?msg=fail");
    }
} else {
    // Redirect if no ID was provided in the URL
    header("Location: my_products.php");
}
?>