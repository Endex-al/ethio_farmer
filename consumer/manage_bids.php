<?php
/**
 * Manage Bids for Consumer
 * Fixed to use 'trader_id' from the orders table.
 */
ob_start();
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';

// 1. Auth Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'consumer') {
    header("Location: ../login.php");
    exit();
}

$database = new Database();
$conn = $database->getConnection();
$user_id = $_SESSION['user_id']; // This is the ID of the logged-in consumer

// 2. Action Handling (Accept/Reject)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $bid_id = $_POST['bid_id'];
    $status = $_POST['action'];
    $prod_id = $_POST['product_id'];

    $stmt = $conn->prepare("UPDATE bids SET status = :status WHERE id = :bid_id");
    $stmt->execute(['status' => $status, 'bid_id' => $bid_id]);

    if ($status === 'accepted') {
        // Auto-reject other bids for this specific product
        $reject_others = $conn->prepare("UPDATE bids SET status = 'rejected' WHERE product_id = :pid AND id != :bid_id AND status = 'pending'");
        $reject_others->execute(['pid' => $prod_id, 'bid_id' => $bid_id]);
    }
}

/**
 * 3. THE FIXED QUERY
 * JOINing bids -> products -> orders
 * Consumer should see only bids for orders where THEY are the buyer.
 * In the schema this is stored in 'orders.consumer_id'.
 */
$query = "SELECT 
    b.id AS bid_id, 
    b.product_id,
    b.transporter_id, 
    b.bid_amount, 
    b.delivery_date,
    b.notes,
    b.status, 
    b.created_at,
    p.crop_name,
    u.fullname AS transporter_name,
    u.phone AS transporter_phone,
    u.profile_pic
FROM bids b
JOIN products p ON b.product_id = p.id
JOIN orders o ON p.id = o.product_id
JOIN users u ON b.transporter_id = u.id
WHERE o.consumer_id = :consumer_id   -- consumer is buyer
ORDER BY b.created_at DESC";

try {
    $stmt = $conn->prepare($query);
    $stmt->execute(['consumer_id' => $user_id]);
    $bids = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage(); // For debugging
    $bids = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Transport Bids</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        /* (Styles remain the same as previous version) */
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f8fafc; padding: 40px; }
        .bid-card { background: white; border-radius: 15px; padding: 20px; margin-bottom: 15px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); display: flex; justify-content: space-between; align-items: center; border-left: 5px solid #10b981; }
        .amount { color: #10b981; font-weight: 800; font-size: 1.2rem; }
        .btn { padding: 8px 16px; border-radius: 8px; border: none; cursor: pointer; font-weight: 600; text-decoration: none; }
        .btn-accept { background: #10b981; color: white; }
        .btn-reject { background: #fee2e2; color: #ef4444; }
        .btn-chat { background: #1e293b; color: white; margin-top: 8px; display: inline-block; }
    </style>
</head>
<body>

    <div style="max-width: 900px; margin: auto;">
        <h2><i class="fa-solid fa-truck-fast"></i> Delivery Offers for Your Orders</h2>
        <p style="color: #64748b;">These are transporters who offered to deliver the products you bought.</p>
        <hr style="border: 0.5px solid #e2e8f0; margin-bottom: 30px;">

        <?php if (count($bids) > 0): ?>
            <?php foreach ($bids as $bid): ?>
                <div class="bid-card">
                    <div style="display: flex; gap: 20px; align-items: center;">
                        <?php $pic = !empty($bid['profile_pic']) ? "../uploads/".$bid['profile_pic'] : "https://ui-avatars.com/api/?name=".urlencode($bid['transporter_name']); ?>
                        <img src="<?php echo $pic; ?>" style="width: 60px; height: 60px; border-radius: 50%; object-fit: cover;">
                        <div>
                            <h4 style="margin: 0;"><?php echo htmlspecialchars($bid['transporter_name']); ?></h4>
                            <p style="margin: 5px 0; font-size: 0.9rem;">Item: <b><?php echo htmlspecialchars($bid['crop_name']); ?></b></p>
                            <small style="color: #64748b;"><i class="fa-solid fa-calendar-day"></i> Delivery: <?php echo $bid['delivery_date']; ?></small>
                        </div>
                    </div>

                    <div style="text-align: right;">
                        <div class="amount"><?php echo number_format($bid['bid_amount'], 2); ?> ETB</div>
                        <div style="margin-top: 10px;">
                            <?php if ($bid['status'] === 'pending'): ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="bid_id" value="<?php echo $bid['id']; ?>">
                                    <input type="hidden" name="product_id" value="<?php echo $bid['product_id']; ?>">
                                    <button type="submit" name="action" value="accepted" class="btn btn-accept">Accept</button>
                                    <button type="submit" name="action" value="rejected" class="btn btn-reject">Decline</button>
                                </form>
                            <?php elseif ($bid['status'] === 'accepted'): ?>
                                <span style="color: #10b981; font-weight: 700;">APPROVED ✅</span><br>
                                <a href="chat.php?receiver_id=<?php echo $bid['transporter_id']; ?>" class="btn btn-chat">
                                    <i class="fa-solid fa-comments"></i> Send Message
                                </a>
                            <?php else: ?>
                                <span style="color: #ef4444; font-weight: 700;">DECLINED</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div style="text-align: center; margin-top: 100px;">
                <i class="fa-solid fa-inbox fa-4x" style="color: #e2e8f0;"></i>
                <p style="color: #94a3b8; font-size: 1.1rem; margin-top: 15px;">No transporter has placed a bid on your orders yet.</p>
                <!-- ምንም transporter በትዕዛዞችዎ ላይ ጨረታ አልተወሰደም። -->
            </div>
        <?php endif; ?>
    </div>

</body>
</html>