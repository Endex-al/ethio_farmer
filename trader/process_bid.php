<?php
/**
 * Process Bid - Handles Accept/Decline actions from the Trader.
 * Updates bid status, product transport status, and notifies the transporter.
 */

if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';

// Authorization Check: Only Traders can process bids
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'trader') {
    die("Unauthorized access.");
}

$database = new Database();
$conn = $database->getConnection();

// Get parameters from the URL
$bid_id = $_GET['id'] ?? null;
$action = $_GET['action'] ?? null;
$trader_id = $_SESSION['user_id'];
$trader_name = $_SESSION['fullname'] ?? "A Trader";

if (!$bid_id || !$action) {
    die("Invalid request parameters.");
}

try {
    $conn->beginTransaction();

    // 1. Fetch bid details, including product and transporter info
    $info_sql = "SELECT b.transporter_id, b.product_id, b.bid_amount, p.crop_name 
                 FROM bids b 
                 JOIN products p ON b.product_id = p.id 
                 WHERE b.id = :bid_id";
    $info_stmt = $conn->prepare($info_sql);
    $info_stmt->execute(['bid_id' => $bid_id]);
    $bid_info = $info_stmt->fetch(PDO::FETCH_ASSOC);

    if (!$bid_info) {
        throw new Exception("Bid not found.");
    }

    $transporter_id = $bid_info['transporter_id'];
    $crop_name = $bid_info['crop_name'];
    $product_id = $bid_info['product_id'];

    if ($action === 'accept') {
        // A. Update the winning bid status to 'accepted'
        $update_sql = "UPDATE bids SET status = 'accepted' WHERE id = :bid_id";
        $conn->prepare($update_sql)->execute(['bid_id' => $bid_id]);

        // B. Decline all other competing bids for this specific product
        $decline_others = "UPDATE bids SET status = 'declined' 
                           WHERE product_id = :pid AND id != :bid_id";
        $conn->prepare($decline_others)->execute(['pid' => $product_id, 'bid_id' => $bid_id]);

        // C. Update Product Status to 'pending'
        // IMPORTANT: We use 'pending' so the transporter can see it in "My Active Trips" 
        // to confirm pickup later. Do NOT set to 'on-route' yet.
        $prod_update = "UPDATE products SET transport_status = 'pending' WHERE id = :pid";
        $conn->prepare($prod_update)->execute(['pid' => $product_id]);

        $notif_msg = "Your bid for $crop_name has been ACCEPTED by $trader_name. Please confirm pickup.";
    } 
    elseif ($action === 'decline') {
        // Update the bid status to 'declined'
        $update_sql = "UPDATE bids SET status = 'declined' WHERE id = :bid_id";
        $conn->prepare($update_sql)->execute(['bid_id' => $bid_id]);

        $notif_msg = "Your transport bid for $crop_name was declined by the trader.";
    }

    // 2. Insert notification message for the transporter
    $msg_sql = "INSERT INTO messages (sender_id, receiver_id, message, is_read, created_at) 
                VALUES (:sid, :rid, :msg, 0, NOW())";
    $msg_stmt = $conn->prepare($msg_sql);
    $msg_stmt->execute([
        'sid' => $trader_id,
        'rid' => $transporter_id,
        'msg' => $notif_msg
    ]);

    $conn->commit();
    
    // Redirect back to the bids list with a success message
    header("Location: view_transport_bids.php?msg=Success");
    exit();

} catch (Exception $e) {
    // Rollback changes if any error occurs
    $conn->rollBack();
    echo "Error: " . $e->getMessage();
}