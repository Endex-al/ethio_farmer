<?php
/**
 * View and Accept Transport Bids
 * Path: trader/view_transport_bids.php
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';

if (!isset($_SESSION['user_id'])) { header("Location: ../index.php"); exit(); }

$database = new Database();
$conn = $database->getConnection();
$user_id = $_SESSION['user_id'];

// Fetch all bids for this trader's orders
$sql = "SELECT b.id as bid_id, b.bid_amount, b.status as bid_status, 
               p.crop_name, p.location, u.fullname as transporter_name, u.phone as transporter_phone
        FROM bids b
        JOIN products p ON b.product_id = p.id
        JOIN orders o ON p.id = o.product_id
        JOIN users u ON b.transporter_id = u.id
        WHERE o.trader_id = :tid
        ORDER BY b.id DESC";

$stmt = $conn->prepare($sql);
$stmt->execute(['tid' => $user_id]);
$bids = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <title>Transport Bids | Ethio-Farmer</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f4f7f6; padding: 20px; }
        .container { max-width: 900px; margin: auto; }
        .bid-card { background: white; padding: 20px; border-radius: 12px; margin-bottom: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); display: flex; justify-content: space-between; align-items: center; }
        .bid-info h3 { margin: 0; color: #2d3436; }
        .price { font-size: 1.2rem; color: #27ae60; font-weight: bold; }
        .btn-accept { background: #27ae60; color: white; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer; }
        .status-badge { padding: 5px 10px; border-radius: 4px; font-size: 0.8rem; }
        .pending { background: #ffeaa7; color: #d63031; }
        .accepted { background: #55efc4; color: #00b894; }
    </style>
</head>
<body>
    <div class="container">
        <h2><i class="fas fa-truck"></i> Transport Delivery Offers</h2>
        <a href="dashboard.php" style="text-decoration:none; color:#636e72;"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
        <br><br>

        <?php if ($bids): ?>
            <?php foreach ($bids as $bid): ?>
                <div class="bid-card">
                    <div class="bid-info">
                        <h3><?php echo htmlspecialchars($bid['crop_name']); ?></h3>
                        <p><i class="fas fa-user"></i> Transporter: <?php echo htmlspecialchars($bid['transporter_name']); ?></p>
                        <p><i class="fas fa-phone"></i> Contact: <?php echo htmlspecialchars($bid['transporter_phone']); ?></p>
                        <p><i class="fas fa-map-marker-alt"></i> Pickup: <?php echo htmlspecialchars($bid['location']); ?></p>
                    </div>
                    <div style="text-align: right;">
                        <div class="price"><?php echo number_format($bid['bid_amount'], 2); ?> ETB</div>
                        <br>
                        <?php if ($bid['bid_status'] == 'pending'): ?>
                            <form action="handle_bid.php" method="POST">
                                <input type="hidden" name="bid_id" value="<?php echo $bid['bid_id']; ?>">
                                <button type="submit" name="action" value="accept" class="btn-accept">Accept Offer</button>
                            </form>
                        <?php else: ?>
                            <span class="status-badge accepted">Accepted</span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p>No transport offers found yet.</p>
        <?php endif; ?>
    </div>
</body>
</html>