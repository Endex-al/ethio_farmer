<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';

$database = new Database();
$conn = $database->getConnection();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'trader') {
    header("Location: ../index.php");
    exit();
}

$trader_id = $_SESSION['user_id'];

try {
    $sql = "SELECT 
                b.id as bid_id, 
                b.bid_amount, 
                b.delivery_date, 
                b.notes as transporter_notes,
                b.status as bid_status,
                u.fullname as t_name, 
                u.phone as t_phone, 
                u.plate_number as t_plate,
                p.crop_name,
                p.location as origin
            FROM bids b
            LEFT JOIN users u ON b.transporter_id = u.id
            LEFT JOIN products p ON b.product_id = p.id
            LEFT JOIN orders o ON p.id = o.product_id
            WHERE o.trader_id = :tid 
              AND o.consumer_id IS NULL        -- trader is buyer only
              AND b.status = 'pending'
            ORDER BY b.id DESC";
            
    $stmt = $conn->prepare($sql);
    $stmt->execute(['tid' => $trader_id]);
    $bids = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transport Bids | Ethio-Farmer</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; background: #f1f5f9; padding: 20px; color: #1e293b; }
        .container { max-width: 1200px; margin: auto; }
        .bid-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(360px, 1fr)); gap: 25px; }
        .bid-card { background: white; border-radius: 15px; padding: 25px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); border-top: 5px solid #f59e0b; transition: 0.3s; }
        .bid-card:hover { transform: translateY(-5px); }
        .crop-title { font-size: 1.3rem; font-weight: 700; color: #0f172a; margin-bottom: 10px; display: flex; justify-content: space-between; }
        .route-box { background: #f8fafc; padding: 12px; border-radius: 10px; margin: 15px 0; border: 1px dashed #cbd5e1; font-size: 0.85rem; line-height: 1.6; }
        .info-row { display: flex; align-items: center; margin: 10px 0; font-size: 0.95rem; color: #475569; }
        .info-row i { width: 25px; color: #64748b; font-size: 1rem; }
        .price-tag { font-size: 1.4rem; font-weight: 800; color: #10b981; margin-top: 15px; }
        .notes-area { background: #fffbeb; padding: 12px; border-radius: 8px; font-style: italic; font-size: 0.85rem; border-left: 4px solid #f59e0b; margin-top: 15px; }
        .actions { display: flex; gap: 12px; margin-top: 25px; }
        .btn { flex: 1; text-align: center; padding: 12px; border-radius: 8px; text-decoration: none; font-weight: 600; transition: 0.2s; }
        .btn-accept { background: #10b981; color: white; }
        .btn-accept:hover { background: #059669; }
        .btn-decline { background: #fee2e2; color: #dc2626; }
        .btn-decline:hover { background: #fecaca; }
        .empty-state { text-align: center; padding: 80px 20px; background: white; border-radius: 20px; }
    </style>
</head>
<body>

<div class="container">
    <h2 style="text-align:center; color:#0f172a; margin-bottom:40px;">Incoming Transport Offers</h2>

    <?php if (!empty($bids)): ?>
        <div class="bid-grid">
            <?php foreach ($bids as $row): ?> 
                <div class="bid-card">
                    <div class="crop-title">
                        <span><i class="fas fa-wheat-awn"></i> <?php echo htmlspecialchars($row['crop_name']); ?></span>
                    </div>

                    <div class="route-box">
                        <i class="fas fa-map-marker-alt" style="color:#ef4444;"></i> <strong>From:</strong> <?php echo htmlspecialchars($row['origin']); ?><br>
                        <i class="fas fa-arrow-down" style="margin-left: 3px; font-size: 0.7rem; color: #94a3b8;"></i><br>
                        <i class="fas fa-truck-ramp-box" style="color:#f59e0b;"></i> <strong>To:</strong> <?php echo htmlspecialchars($row['destination'] ?? 'Your Warehouse'); ?>
                    </div>
                    
                    <div class="info-row"><i class="fas fa-user-circle"></i> <span><strong>Transporter:</strong> <?php echo htmlspecialchars($row['t_name']); ?></span></div>
                    <div class="info-row"><i class="fas fa-id-card"></i> <span><strong>Plate Number:</strong> <?php echo htmlspecialchars($row['t_plate'] ?? 'N/A'); ?></span></div>
                    <div class="info-row"><i class="fas fa-calendar-check"></i> <span><strong>Delivery:</strong> <span style="color:#2563eb; font-weight:700;"><?php echo $row['delivery_date'] ? date('M d, Y', strtotime($row['delivery_date'])) : 'Not specified'; ?></span></span></div>
                    <div class="info-row"><i class="fas fa-phone-alt"></i> <span><strong>Phone:</strong> <?php echo htmlspecialchars($row['t_phone']); ?></span></div>

                    <div class="price-tag">ETB <?php echo number_format($row['bid_amount'], 2); ?></div>

                    <?php if (!empty($row['transporter_notes'])): ?>
                        <div class="notes-area">
                            <strong>Transporter's Note:</strong> "<?php echo htmlspecialchars($row['transporter_notes']); ?>"
                        </div>
                    <?php endif; ?>
                    
                    <div class="actions">
                        <a href="process_bid.php?action=accept&id=<?php echo $row['bid_id']; ?>" class="btn btn-accept" onclick="return confirm('Accept this transport offer?')">
                            <i class="fas fa-check"></i> Accept
                        </a>
                        <a href="process_bid.php?action=decline&id=<?php echo $row['bid_id']; ?>" class="btn btn-decline" onclick="return confirm('Decline this offer?')">
                            <i class="fas fa-times"></i> Decline
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-truck-loading fa-4x" style="color: #e2e8f0; margin-bottom: 20px;"></i>
            <h3 style="color: #64748b;">No Bids Found</h3>
            <p style="color: #94a3b8;">You haven't received any transport bids for your orders yet.</p>
        </div>
    <?php endif; ?>
</div>

</body>
</html>