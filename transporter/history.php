<?php
/**
 * Delivery History - Ethio-Farmer System
 * Shows completed shipments for the logged-in transporter.
 */
session_start();
require_once '../db/Database.php';

$database = new Database();
$db = $database->getConnection();

// Auth Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'transporter') {
    header("Location: ../index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch Delivered History
try {
    $query = "SELECT b.bid_amount, b.created_at as completion_date, 
                     p.crop_name, p.quantity, p.location, 
                     u.fullname as farmer_name
              FROM bids b
              JOIN products p ON b.product_id = p.id
              JOIN users u ON p.farmer_id = u.id
              WHERE b.transporter_id = :tid AND b.status = 'delivered'
              ORDER BY b.created_at DESC";
    
    $stmt = $db->prepare($query);
    $stmt->execute(['tid' => $user_id]);
    $history = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Delivery History | Ethio-Farmer</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary: #f59e0b; --dark: #1e293b; --bg: #f8fafc; --success: #10b981; }
        body { font-family: 'Inter', sans-serif; background: var(--bg); margin: 0; display: flex; }
        
        .sidebar { width: 260px; height: 100vh; background: var(--dark); color: white; position: fixed; }
        .sidebar h2 { padding: 20px; color: var(--primary); text-align: center; border-bottom: 1px solid #334155; }
        .nav-links { list-style: none; padding: 0; }
        .nav-links a { text-decoration: none; color: #cbd5e1; display: block; padding: 15px 25px; transition: 0.3s; }
        .nav-links a:hover, .nav-links a.active { background: var(--primary); color: var(--dark); font-weight: bold; }

        .content { margin-left: 260px; width: 100%; padding: 40px; }
        .history-table { width: 100%; background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.05); border-collapse: collapse; }
        .history-table th { background: #f1f5f9; padding: 15px; text-align: left; color: #64748b; font-size: 0.85rem; text-transform: uppercase; }
        .history-table td { padding: 15px; border-bottom: 1px solid #f1f5f9; color: #334155; }
        .status-pill { background: #d1fae5; color: #065f46; padding: 4px 10px; border-radius: 12px; font-size: 0.75rem; font-weight: bold; }
    </style>
</head>
<body>

    <nav class="sidebar">
        <h2>ETHIO-FARM</h2>
        <ul class="nav-links">
            <a href="dashboard.php"><li><i class="fas fa-chart-pie"></i> Dashboard</li></a>
            <a href="available_loads.php"><li><i class="fas fa-truck-loading"></i> Available Loads</li></a>
            <a href="my_trips.php"><li><i class="fas fa-route"></i> My Active Trips</li></a>
            <a href="history.php" class="active"><li><i class="fas fa-history"></i> Delivery History</li></a>
            <a href="earnings.php"><li><i class="fas fa-wallet"></i> My Earnings</li></a>
        </ul>
    </nav>

    <main class="content">
        <header style="margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h1><i class="fas fa-check-circle" style="color: var(--success);"></i> Delivery History</h1>
                <p>Review all your past completed shipments.</p>
            </div>
            <button onclick="window.print()" style="padding: 10px 20px; border-radius: 8px; border: 1px solid #cbd5e1; cursor: pointer; background: white;">
                <i class="fas fa-print"></i> Print Report
            </button>
        </header>

        <?php if ($history): ?>
            <table class="history-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Product</th>
                        <th>Farmer</th>
                        <th>Location</th>
                        <th>Weight</th>
                        <th>Earnings (ETB)</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($history as $row): ?>
                    <tr>
                        <td><?php echo date('M d, Y', strtotime($row['completion_date'])); ?></td>
                        <td><strong><?php echo htmlspecialchars($row['crop_name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($row['farmer_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['location']); ?></td>
                        <td><?php echo number_format($row['quantity']); ?> KG</td>
                        <td style="font-weight: bold;">+<?php echo number_format($row['bid_amount'], 2); ?></td>
                        <td><span class="status-pill">COMPLETED</span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div style="text-align: center; padding: 100px; background: white; border-radius: 20px;">
                <i class="fas fa-folder-open" style="font-size: 4rem; color: #cbd5e1; margin-bottom: 20px;"></i>
                <h2 style="color: #94a3b8;">No history found.</h2>
                <p style="color: #94a3b8;">Once you complete a trip, it will appear here.</p>
            </div>
        <?php endif; ?>
    </main>

</body>
</html>