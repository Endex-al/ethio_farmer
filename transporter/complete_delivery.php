<?php
// transporter/complete_delivery.php
session_start();
require_once '../db/Database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bid_id'])) {
    $db = (new Database())->getConnection();
    $bid_id = $_POST['bid_id'];

    try {
        // Update bid status to delivered
        $stmt = $db->prepare("UPDATE bids SET status = 'delivered' WHERE id = ?");
        $stmt->execute([$bid_id]);

        echo "<script>alert('Delivery completed! Check your earnings.'); window.location.href='my_trips.php';</script>";
    } catch (PDOException $e) {
        die("Error: " . $e->getMessage());
    }
}