<?php
/**
 * Submit Bid - Transporter Price Submission
 * This script handles the submission of a transport bid and 
 * automatically notifies the trader who purchased the product.
 */
session_start();
require_once '../db/Database.php';

// Check if request is POST and user is logged in
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $database = new Database();
    $db = $database->getConnection();

    // Get data from the hidden form fields and user session
    $product_id = $_POST['product_id'];
    $bid_amount = $_POST['bid_amount'];
    $transporter_id = $_SESSION['user_id'];

    try {
        // 1. Insert the bid record into the 'bids' table
        $sql = "INSERT INTO bids (product_id, transporter_id, bid_amount, status) 
                VALUES (:pid, :tid, :amount, 'pending')";
        $stmt = $db->prepare($sql);
        
        if ($stmt->execute([
            'pid' => $product_id,
            'tid' => $transporter_id,
            'amount' => $bid_amount
        ])) {
            
            // --- Notification Logic: Notify the Trader ---
            
            // Find the trader who placed the order for this specific product
            $find_trader = $db->prepare("SELECT trader_id FROM orders WHERE product_id = :pid LIMIT 1");
            $find_trader->execute(['pid' => $product_id]);
            $order_data = $find_trader->fetch(PDO::FETCH_ASSOC);

            if ($order_data) {
                $trader_id = $order_data['trader_id'];
                $msg_text = "Hello, I have submitted a transport bid for the product you purchased. Please review it on your dashboard.";
                
                // Insert a notification message into the 'messages' table for the trader
                $notif_sql = "INSERT INTO messages (sender_id, receiver_id, message, is_read, created_at) 
                             VALUES (:sid, :rid, :msg, 0, NOW())";
                $notif_stmt = $db->prepare($notif_sql);
                $notif_stmt->execute([
                    'sid' => $transporter_id,
                    'rid' => $trader_id,
                    'msg' => $msg_text
                ]);
            }
            
            // --- End of Notification Logic ---

            // Success feedback and redirection
            echo "<script>
                    alert('Bid submitted successfully! The trader has been notified.'); 
                    window.location.href='dashboard.php';
                  </script>";
        }
    } catch (PDOException $e) {
        // Error handling
        die("Error: " . $e->getMessage());
    }
} else {
    // If accessed directly without POST data
    header("Location: dashboard.php");
    exit();
}
?>