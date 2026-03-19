<?php
/**
 * Trip History & Earnings - Transporter
 * Tracks completed jobs and financial performance.
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';

// Auth Check: Ensure only transporters can access
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'transporter') {
    header("Location: ../index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$transporter_id = $_SESSION['user_id'];

// 1. Calculate Financial Metrics
try {
    // Total lifetime earnings from delivered bids
    $earn_stmt = $db->prepare("SELECT SUM(bid_amount) as total FROM bids WHERE transporter_id = ? AND status = 'delivered'");
    $earn_stmt->execute([$transporter_id]);
    $total_earned = $earn_stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

    // 2. Fetch Completed Trip History
    $sql = "SELECT b.bid_amount, b.delivery_date, p.crop_name, p.location as origin, 
                   u.fullname as trader_name, u.location as destination
            FROM bids b
            JOIN products p ON b.product_id = p.id
            JOIN orders o ON p.id = o.product_id
            JOIN users u ON o.trader_id = u.id
            WHERE b.transporter_id = :tid AND b.status = 'delivered'
            ORDER BY b.delivery_date DESC";
            
    $stmt = $db->prepare($sql);
    $stmt->execute(['tid' => $transporter_id]);
    $history = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("History Error: " . $e->getMessage());
    $history = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Trip History | Ethio-Farmer</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary: #f59e0b; --dark: #1e293b; --bg: #f8fafc; --success: #10b981; }
        body { font-family: 'Inter', sans-serif; background: var(--bg); margin: 0; padding: 20px; }
        .dashboard-stats { display: flex; gap: 20px; margin-bottom: 30px; }
        .stat-box { background: white; padding: 20px; border-radius: 12px; flex: 1; box-shadow: 0 4px 6px rgba(0,0,0,0.05); text-align: center; border-bottom: 4px solid var(--primary); }
        .stat-box i { font-size: 1.5rem; color: var(--primary); margin-bottom: 10px; }
        .table-container { background: white; border-radius: 15px; padding: 20px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 15px; background: #f1f5f9; color: #475569; }
        td { padding: 15px; border-bottom: 1px solid #f1f5f9; }
        .badge { background: #dcfce7; color: #166534; padding: 4px 10px; border-radius: 20px; font-size: 0.8rem; font-weight: bold; }
    </style>
</head>
<body>

    <div class="dashboard-stats">
        <div class="stat-box">
            <i class="fas fa-hand-holding-dollar"></i>
            <h2>ETB <?php echo number_format($total_earned, 2); ?></h2>
            <p>Total Revenue</p>
        </div>
        <div class="stat-box">
            <i class="fas fa-truck-check"></i>
            <h2><?php echo count($history); ?></h2>
            <p>Trips Completed</p>
        </div>
    </div>

    <div class="table-container">
        <h3><i class="fas fa-list-check"></i> Historical Logs</h3>
        <table>
            <thead>
                <tr>
                    <th>Crop</th>
                    <th>Route</th>
                    <th>Trader</th>
                    <th>Date</th>
                    <th>Earned</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($history as $row): ?>
                <tr>
                    <td><b><?php echo htmlspecialchars($row['crop_name']); ?></b></td>
                    <td><?php echo htmlspecialchars($row['origin'] . " to " . $row['destination']); ?></td>
                    <td><?php echo htmlspecialchars($row['trader_name']); ?></td>
                    <td><?php echo date('M d, Y', strtotime($row['delivery_date'])); ?></td>
                    <td style="color: var(--success); font-weight: bold;">ETB <?php echo number_format($row['bid_amount'], 2); ?></td>
                    <td><span class="badge">DELIVERED</span></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

</body>
</html>