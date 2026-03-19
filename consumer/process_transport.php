<?php
/**
 * Logic: When Consumer accepts a transporter.
 * 1. Mark bid as accepted.
 * 2. Link transporter to the order.
 * 3. Notify the transporter.
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';

$db = (new Database())->getConnection();
$action = $_GET['action'];
$bid_id = $_GET['bid_id'];
$order_id = $_GET['order_id'];
$consumer_id = $_SESSION['user_id'];

if ($action == 'accept') {
    $db->beginTransaction();

    // 1. Get transporter_id from this bid
    $stmt = $db->prepare("SELECT transporter_id, bid_amount FROM bids WHERE id = ?");
    $stmt->execute([$bid_id]);
    $bid_info = $stmt->fetch();
    $t_id = $bid_info['transporter_id'];

    // 2. Assign this transporter to the order
    $upd = $db->prepare("UPDATE orders SET transporter_id = ?, status = 'shipping' WHERE id = ?");
    $upd->execute([$t_id, $order_id]);

    // 3. Update bid status
    $db->prepare("UPDATE bids SET status = 'accepted' WHERE id = ?")->execute([$bid_id]);
    
    // 4. Send Message to Transporter
    $msg = "A consumer has accepted your transport bid! Check your active trips.";
    $notif = $db->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
    $notif->execute([$consumer_id, $t_id, $msg]);

    $db->commit();
    header("Location: my_orders.php?success=transport_assigned");
}