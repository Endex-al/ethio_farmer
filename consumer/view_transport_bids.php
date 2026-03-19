<?php
/**
 * Consumer Transport Bids View
 * Fetches offers from the 'bids' table based on the consumer's orders.
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';

// 1. Check Authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'consumer') {
    header("Location: ../index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$consumer_id = $_SESSION['user_id'];

try {
    /**
     * 2. The SQL Query
     * Note: Make sure your 'orders' table has 'consumer_id' or 'user_id'.
     * I'm using 'o.consumer_id' based on the logic, change if your column name is different.
     */
    $sql = "SELECT 
                b.id as bid_id, 
                b.bid_amount, 
                b.delivery_date, 
                b.notes as t_notes,
                b.status as bid_status,
                u.fullname as driver_name, 
                u.phone as driver_phone,
                p.crop_name,
                o.id as order_id
            FROM bids b
            JOIN products p ON b.product_id = p.id
            JOIN orders o ON p.id = o.product_id
            JOIN users u ON b.transporter_id = u.id
            WHERE o.consumer_id = :cid 
            AND b.status = 'pending'
            ORDER BY b.created_at DESC";

    $stmt = $db->prepare($sql);
    $stmt->execute(['cid' => $consumer_id]);
    $bids = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Transport Bids | Consumer</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: sans-serif; background: #f4f7f6; padding: 20px; }
        .container { max-width: 1000px; margin: auto; }
        .bid-card { background: white; padding: 20px; border-radius: 10px; margin-bottom: 15px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); border-left: 5px solid #2563eb; }
        .price { font-size: 1.5rem; color: #10b981; font-weight: bold; }
        .btn-accept { background: #10b981; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block; }
        .empty-state { text-align: center; padding: 50px; color: #64748b; }
    </style>
</head>
<body>

<div class="container">
    <h2><i class="fas fa-truck"></i> Incoming Transport Offers</h2>

    <?php if (!empty($bids)): ?>
        <?php foreach ($bids as $row): ?>
            <div class="bid-card">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <h3 style="margin: 0;"><?php echo htmlspecialchars($row['crop_name']); ?></h3>
                        <p><i class="fas fa-user"></i> Driver: <?php echo htmlspecialchars($row['driver_name']); ?></p>
                        <p><i class="fas fa-phone"></i> Contact: <?php echo htmlspecialchars($row['driver_phone']); ?></p>
                        <p><i class="fas fa-calendar"></i> Delivery: <?php echo $row['delivery_date'] ? date('M d, Y', strtotime($row['delivery_date'])) : 'Not set'; ?></p>
                    </div>
                    <div style="text-align: right;">
                        <div class="price"><?php echo number_format($row['bid_amount'], 2); ?> ETB</div>
                        <br>
                        <a href="process_transport.php?action=accept&bid_id=<?php echo $row['bid_id']; ?>&order_id=<?php echo $row['order_id']; ?>" 
                           class="btn-accept" 
                           onclick="return confirm('Accept this driver?')">
                           Accept Offer
                        </a>
                    </div>
                </div>
                <?php if (!empty($row['t_notes'])): ?>
                    <div style="margin-top: 10px; padding: 10px; background: #fefce8; border-radius: 5px; font-style: italic;">
                        "<?php echo htmlspecialchars($row['t_notes']); ?>"
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-inbox fa-3x"></i>
            <p>No transport bids found for your orders.</p>
        </div>
    <?php endif; ?>
</div>

</body>
</html>