<?php
/**
 * My Earnings - Transporter Subsystem
 * Shows financial summary and detailed income reports.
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

try {
    // 1. Calculate Total Lifetime Earnings
    $total_stmt = $db->prepare("SELECT SUM(bid_amount) FROM bids WHERE transporter_id = ? AND status = 'delivered'");
    $total_stmt->execute([$user_id]);
    $total_earned = $total_stmt->fetchColumn() ?: 0;

    // 2. Count Completed Deliveries
    $count_stmt = $db->prepare("SELECT COUNT(*) FROM bids WHERE transporter_id = ? AND status = 'delivered'");
    $count_stmt->execute([$user_id]);
    $total_deliveries = $count_stmt->fetchColumn();

    // 3. Fetch Monthly Earnings (Optional but advanced)
    $monthly_stmt = $db->prepare("SELECT SUM(bid_amount) FROM bids WHERE transporter_id = ? AND status = 'delivered' AND MONTH(created_at) = MONTH(CURRENT_DATE())");
    $monthly_stmt->execute([$user_id]);
    $this_month = $monthly_stmt->fetchColumn() ?: 0;

    // 4. Fetch Detailed Income List
    $list_stmt = $db->prepare("SELECT b.bid_amount, b.created_at, p.crop_name 
                               FROM bids b 
                               JOIN products p ON b.product_id = p.id 
                               WHERE b.transporter_id = ? AND b.status = 'delivered' 
                               ORDER BY b.created_at DESC");
    $list_stmt->execute([$user_id]);
    $earnings_list = $list_stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Earnings | Ethio-Farmer</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary: #f59e0b; --dark: #1e293b; --bg: #f8fafc; --green: #10b981; }
        body { font-family: 'Inter', sans-serif; background: var(--bg); margin: 0; display: flex; }
        
        /* Sidebar Consistency */
        .sidebar { width: 260px; height: 100vh; background: var(--dark); color: white; position: fixed; }
        .sidebar h2 { padding: 20px; color: var(--primary); text-align: center; border-bottom: 1px solid #334155; }
        .nav-links { list-style: none; padding: 0; }
        .nav-links a { text-decoration: none; color: #cbd5e1; display: block; padding: 15px 25px; }
        .nav-links a.active { background: var(--primary); color: var(--dark); font-weight: bold; }

        .content { margin-left: 260px; width: 100%; padding: 40px; }
        
        /* Stats Cards */
        .stats-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 40px; }
        .stat-card { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        .stat-card h3 { margin: 0; color: #64748b; font-size: 0.9rem; }
        .stat-card .value { font-size: 2rem; font-weight: bold; color: var(--dark); margin-top: 10px; }
        .stat-card .value span { font-size: 1rem; color: #94a3b8; }

        /* Income List */
        .income-list { background: white; border-radius: 15px; padding: 20px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        .income-item { display: flex; justify-content: space-between; padding: 15px; border-bottom: 1px solid #f1f5f9; }
        .income-item:last-child { border-bottom: none; }
        .income-info strong { display: block; color: #1e293b; }
        .income-info small { color: #94a3b8; }
        .income-amount { color: var(--green); font-weight: bold; font-size: 1.1rem; }
    </style>
</head>
<body>

    <nav class="sidebar">
        <h2>ETHIO-FARM</h2>
        <ul class="nav-links">
            <a href="dashboard.php"><li><i class="fas fa-chart-pie"></i> Dashboard</li></a>
            <a href="available_loads.php"><li><i class="fas fa-truck-loading"></i> Available Loads</li></a>
            <a href="my_trips.php"><li><i class="fas fa-route"></i> My Active Trips</li></a>
            <a href="history.php"><li><i class="fas fa-history"></i> Delivery History</li></a>
            <a href="earnings.php" class="active"><li><i class="fas fa-wallet"></i> My Earnings</li></a>
        </ul>
    </nav>

    <main class="content">
        <header style="margin-bottom: 30px;">
            <h1><i class="fas fa-wallet" style="color: var(--primary);"></i> Financial Overview</h1>
            <p>Track your income and delivery performance.</p>
        </header>

        <div class="stats-row">
            <div class="stat-card">
                <h3>TOTAL EARNED</h3>
                <div class="value"><?php echo number_format($total_earned, 2); ?> <span>ETB</span></div>
            </div>
            <div class="stat-card">
                <h3>THIS MONTH</h3>
                <div class="value"><?php echo number_format($this_month, 2); ?> <span>ETB</span></div>
            </div>
            <div class="stat-card">
                <h3>COMPLETED TRIPS</h3>
                <div class="value"><?php echo $total_deliveries; ?></div>
            </div>
        </div>

        <div class="income-list">
            <h2 style="margin-bottom: 20px; font-size: 1.2rem;">Income Breakdown</h2>
            <?php if ($earnings_list): ?>
                <?php foreach ($earnings_list as $item): ?>
                    <div class="income-item">
                        <div class="income-info">
                            <strong><?php echo htmlspecialchars($item['crop_name']); ?> Delivery</strong>
                            <small><?php echo date('M d, Y', strtotime($item['created_at'])); ?></small>
                        </div>
                        <div class="income-amount">
                            + <?php echo number_format($item['bid_amount'], 2); ?> ETB
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="text-align: center; color: #94a3b8; padding: 20px;">No earnings recorded yet.</p>
            <?php endif; ?>
        </div>
    </main>

</body>
</html>