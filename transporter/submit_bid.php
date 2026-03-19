<?php
/**
 * Professional Bid Submission Logic
 * 1. Checks for duplicate bids to prevent multiple entries.
 * 2. Uses the order_id to find the correct Trader and Consumer.
 * 3. Sends a single notification to the Trader and a single notification to the Consumer.
 * 4. Ensures the bid and notifications are committed as a single transaction.
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $database = new Database();
    $db = $database->getConnection();

    // 1. Collect form data
    $product_id     = $_POST['product_id'];
    $order_id       = $_POST['order_id'];
    $bid_amount     = $_POST['bid_amount'];
    $delivery_date  = $_POST['delivery_date'];
    $notes          = $_POST['notes'] ?? '';
    $transporter_id = $_SESSION['user_id'];

    try {
        $db->beginTransaction();

        // 2. DUPLICATE CHECK: see if this transporter already has an active bid for this product
        // Ignore bids that are already fully delivered so a new order can receive a fresh bid.
        $check = $db->prepare("SELECT id FROM bids WHERE product_id = ? AND transporter_id = ? AND status IN ('pending','accepted')");
        $check->execute([$product_id, $transporter_id]);
        $existing_bid_id = $check->fetchColumn();

        // 3. Resolve the Trader and Consumer for this order
        $order_stmt = $db->prepare("SELECT trader_id, consumer_id FROM orders WHERE id = ?");
        $order_stmt->execute([$order_id]);
        $order_row = $order_stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order_row) {
            throw new Exception("Linked order not found for this bid.");
        }

        $trader_id   = $order_row['trader_id'] ?? null;
        $consumer_id = $order_row['consumer_id'] ?? null;

        if ($existing_bid_id) {
            // 4A. Existing bid: just update the amount/date/notes, do NOT create new notifications
            $update_sql = "UPDATE bids 
                           SET bid_amount = :amount,
                               delivery_date = :ddate,
                               notes = :notes,
                               status = 'pending'
                           WHERE id = :id";
            $update_stmt = $db->prepare($update_sql);
            $update_stmt->execute([
                'amount' => $bid_amount,
                'ddate'  => $delivery_date,
                'notes'  => $notes,
                'id'     => $existing_bid_id
            ]);

            $db->commit();

            echo "<script>
                    alert('Your bid for this load has been updated successfully.'); 
                    window.location.href='available_loads.php';
                  </script>";
            exit();
        }

        // 4B. No existing bid: create new bid
        $sql = "INSERT INTO bids (product_id, transporter_id, bid_amount, delivery_date, notes, status, created_at) 
                VALUES (:pid, :tid, :amount, :ddate, :notes, 'pending', NOW())";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([
            'pid'    => $product_id,
            'tid'    => $transporter_id,
            'amount' => $bid_amount,
            'ddate'  => $delivery_date,
            'notes'  => $notes
        ]);

        // 5. Fetch transporter display name once for notifications
        $u_stmt = $db->prepare("SELECT fullname FROM users WHERE id = ?");
        $u_stmt->execute([$transporter_id]);
        $t_name = $u_stmt->fetchColumn();

        // 6. Prepare common notification insert
        $notif_sql = "INSERT INTO messages (sender_id, receiver_id, message, is_read, created_at) 
                      VALUES (:sid, :rid, :msg, 0, NOW())";
        $notif_stmt = $db->prepare($notif_sql);

        // Decide who is the actual buyer for this order:
        // - If there is a consumer_id, the end-consumer is the buyer -> notify ONLY the consumer.
        // - Otherwise, the trader placed the order -> notify ONLY the trader.
        if (!empty($consumer_id)) {
            $consumer_msg = "New transport bid from $t_name on your purchase order #$order_id. Offer: $bid_amount ETB. Expected delivery: $delivery_date.";
            $notif_stmt->execute([
                'sid' => $transporter_id,
                'rid' => $consumer_id,
                'msg' => $consumer_msg
            ]);
        } elseif (!empty($trader_id)) {
            $trader_msg = "New transport bid from $t_name on your order #$order_id. Offer: $bid_amount ETB. Expected delivery: $delivery_date.";
            $notif_stmt->execute([
                'sid' => $transporter_id,
                'rid' => $trader_id,
                'msg' => $trader_msg
            ]);
        }

        $db->commit();
        
        // Success feedback for first‑time bid
        $alert_to = !empty($consumer_id) ? 'Consumer' : 'Trader';
        echo "<script>
                alert('Bid successfully submitted to the $alert_to!'); 
                window.location.href='available_loads.php';
              </script>";
        exit();

    } catch (Exception $e) {
        $db->rollBack();
        echo "<script>
                alert('Error: " . addslashes($e->getMessage()) . "'); 
                window.history.back();
              </script>";
        exit();
    }
} else {
    header("Location: available_loads.php");
    exit();
}