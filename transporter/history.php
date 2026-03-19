<?php
/**
 * Advanced Delivery History & Earnings Report - Transporter
 * This version is designed without a sidebar for a full-width professional view.
 */

if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';

// Auth Check: Only transporters can view their history
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'transporter') {
    header("Location: ../index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$transporter_id = $_SESSION['user_id'];

try {
    // 1. ANALYTICS: Fetch total earnings, trip count, and average
    $stats_query = "SELECT 
                        COUNT(id) as total_trips, 
                        SUM(bid_amount) as total_revenue,
                        AVG(bid_amount) as avg_income
                    FROM bids 
                    WHERE transporter_id = :tid AND status = 'delivered'";
    
    $stats_stmt = $db->prepare($stats_query);
    $stats_stmt->execute(['tid' => $transporter_id]);
    $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

    // 2. DATA RETRIEVAL: Fetch all completed deliveries with related info
    $history_sql = "SELECT 
                        b.bid_amount, 
                        b.delivery_date, 
                        p.crop_name, 
                        p.location as origin, 
                        u.fullname as trader_name, 
                        u.location as destination
                    FROM bids b
                    JOIN products p ON b.product_id = p.id
                    JOIN orders o ON p.id = o.product_id
                    JOIN users u ON o.trader_id = u.id
                    WHERE b.transporter_id = :tid AND b.status = 'delivered'
                    ORDER BY b.delivery_date DESC";

    $stmt = $db->prepare($history_sql);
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Earnings Report | Ethio-Trans</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #0f172a; /* Logistic Blue */
            --gold: #f59e0b;    /* Accent Gold */
            --success: #10b981; /* Success Green */
            --bg: #f8fafc;
        }

        body {
            font-family: 'Inter', system-ui, sans-serif;
            background-color: var(--bg);
            margin: 0;
            padding: 40px;
            color: #1e293b;
        }

        .container {
            max-width: 1100px;
            margin: 0 auto;
        }

        /* Top Navigation/Header */
        .header-nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
        }

        .btn-back {
            text-decoration: none;
            color: var(--primary);
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: 0.3s;
        }

        .btn-back:hover { color: var(--gold); }

        /* Statistics Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .card {
            background: white;
            padding: 30px;
            border-radius: 20px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.03);
            text-align: center;
            border-bottom: 4px solid #e2e8f0;
        }

        .card.highlight { border-bottom-color: var(--gold); }

        .card i { font-size: 2rem; color: var(--gold); margin-bottom: 15px; }
        .card h2 { margin: 10px 0; font-size: 1.8rem; }
        .card p { color: #64748b; font-weight: 500; margin: 0; }

        /* History Table */
        .table-section {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.03);
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            text-align: left;
            padding: 15px;
            background: #f1f5f9;
            color: #475569;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        td {
            padding: 18px 15px;
            border-bottom: 1px solid #f1f5f9;
        }

        .crop-badge {
            background: #fff7ed;
            color: #9a3412;
            padding: 4px 10px;
            border-radius: 6px;
            font-weight: 600;
        }

        .route-info { font-size: 0.9rem; color: #64748b; }
        .amount { color: var(--success); font-weight: 700; }
        
        .status-pill {
            background: #dcfce7;
            color: #166534;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 800;
        }

        /* Print Button */
        .btn-print {
            background: var(--primary);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
        }

        @media print {
            .btn-back, .btn-print { display: none; }
            body { padding: 0; }
            .card { box-shadow: none; border: 1px solid #eee; }
        }
    </style>
</head>
<body>

    <div class="container">
        <div class="header-nav">
            <a href="dashboard.php" class="btn-back">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
            <button class="btn-print" onclick="window.print()">
                <i class="fas fa-print"></i> Download Report
            </a>
        </div>

        <div style="margin-bottom: 30px;">
            <h1 style="margin:0;">Delivery History</h1>
            <p style="color:#64748b;">Comprehensive log of your completed transport services.</p>
        </div>

        <div class="stats-grid">
            <div class="card highlight">
                <i class="fas fa-coins"></i>
                <h2>ETB <?php echo number_format($stats['total_revenue'] ?? 0, 2); ?></h2>
                <p>Total Lifetime Earnings</p>
            </div>
            <div class="card">
                <i class="fas fa-truck-loading"></i>
                <h2><?php echo $stats['total_trips'] ?? 0; ?></h2>
                <p>Deliveries Completed</p>
            </div>
            <div class="card">
                <i class="fas fa-chart-bar"></i>
                <h2>ETB <?php echo number_format($stats['avg_income'] ?? 0, 0); ?></h2>
                <p>Average Earnings/Trip</p>
            </div>
        </div>

        <div class="table-section">
            <div class="table-header">
                <h3>Detailed Job Logs</h3>
            </div>

            <?php if (count($history) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Crop & Date</th>
                            <th>Route (Origin ➔ Destination)</th>
                            <th>Trader</th>
                            <th>Payment</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($history as $trip): ?>
                        <tr>
                            <td>
                                <span class="crop-badge"><?php echo htmlspecialchars($trip['crop_name']); ?></span><br>
                                <small style="color:#94a3b8"><?php echo date('M d, Y', strtotime($trip['delivery_date'])); ?></small>
                            </td>
                            <td class="route-info">
                                <strong>From:</strong> <?php echo htmlspecialchars($trip['origin']); ?><br>
                                <strong>To:</strong> <?php echo htmlspecialchars($trip['destination']); ?>
                            </td>
                            <td><?php echo htmlspecialchars($trip['trader_name']); ?></td>
                            <td class="amount">ETB <?php echo number_format($trip['bid_amount'], 2); ?></td>
                            <td><span class="status-pill">COMPLETED</span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div style="text-align:center; padding: 40px; color:#94a3b8;">
                    <i class="fas fa-history" style="font-size:3rem; margin-bottom:15px;"></i>
                    <p>No completed deliveries found in your history yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

</body>
</html>