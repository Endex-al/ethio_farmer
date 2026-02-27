<?php
/**
 * Handle Bid Acceptance - Trader Action
 * This script updates the bid status and finalizes the transporter selection.
 */
session_start();
require_once '../db/Database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bid_id'])) {
    $database = new Database();
    $db = $database->getConnection();
    $bid_id = $_POST['bid_id'];

    try {
        // Start transaction to ensure data integrity
        $db->beginTransaction();

        // 1. Get the product_id for this specific bid
        $get_prod = $db->prepare("SELECT product_id FROM bids WHERE id = ?");
        $get_prod->execute([$bid_id]);
        $bid_info = $get_prod->fetch(PDO::FETCH_ASSOC);

        if ($bid_info) {
            $product_id = $bid_info['product_id'];

            // 2. Mark the selected bid as 'accepted'
            $update_bid = $db->prepare("UPDATE bids SET status = 'accepted' WHERE id = ?");
            $update_bid->execute([$bid_id]);

            // 3. Reject all other pending bids for the same product
            $reject_others = $db->prepare("UPDATE bids SET status = 'rejected' WHERE product_id = ? AND id != ?");
            $reject_others->execute([$product_id, $bid_id]);

            // 4. Update the product's transport status to 'in_transit'
            $update_prod = $db->prepare("UPDATE products SET transport_status = 'in_transit' WHERE id = ?");
            $update_prod->execute([$product_id]);

            $db->commit();
            
            echo "<script>
                    alert('You have accepted the transport offer! The transporter will be notified.');
                    window.location.href='view_transport_bids.php';
                  </script>";
        } else {
            throw new Exception("Bid not found.");
        }

    } catch (Exception $e) {
        $db->rollBack();
        die("Error processing request: " . $e->getMessage());
    }
} else {
    header("Location: dashboard.php");
    exit();
}
?>