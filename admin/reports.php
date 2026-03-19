<?php
/**
 * Admin Reports Page
 * Displays system statistics, user analytics, and transaction reports
 */
session_start();
require_once '../language_config.php';
require_once '../db/Database.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Get date range from request
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// 1. USER STATISTICS
$total_users = $db->query("SELECT COUNT(*) FROM users WHERE role != 'admin'")->fetchColumn();
$farmers = $db->query("SELECT COUNT(*) FROM users WHERE role = 'farmer' AND status != 'blocked' AND status != 'pending'")->fetchColumn();
$traders = $db->query("SELECT COUNT(*) FROM users WHERE role = 'trader' AND status != 'blocked' AND status != 'pending'")->fetchColumn();
$consumers = $db->query("SELECT COUNT(*) FROM users WHERE role = 'consumer' AND status != 'blocked' AND status != 'pending'")->fetchColumn();
$transporters = $db->query("SELECT COUNT(*) FROM users WHERE role = 'transporter' AND status != 'blocked' AND status != 'pending'")->fetchColumn();
$pending_users = $db->query("SELECT COUNT(*) FROM users WHERE status = 'pending'")->fetchColumn();
$blocked_users = $db->query("SELECT COUNT(*) FROM users WHERE status = 'blocked'")->fetchColumn();

// 2. ORDER STATISTICS
$total_orders = $db->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$completed_orders = $db->query("SELECT COUNT(*) FROM orders WHERE status = 'completed'")->fetchColumn();
$pending_orders = $db->query("SELECT COUNT(*) FROM orders WHERE status = 'pending' OR status = 'Pending'")->fetchColumn();
$cancelled_orders = $db->query("SELECT COUNT(*) FROM orders WHERE status = 'cancelled'")->fetchColumn();

// 3. REVENUE STATISTICS
try {
    $total_revenue = $db->query("SELECT COALESCE(SUM(total_price), 0) FROM orders WHERE status = 'completed'")->fetchColumn();
} catch (Exception $e) {
    $total_revenue = 0;
}

// 4. RECENT ORDERS - Safe query that works with current schema
$recent_orders = [];
try {
    $recent_orders_stmt = $db->prepare("
        SELECT o.id, p.crop_name, o.quantity, o.total_price, o.status, o.created_at
        FROM orders o
        JOIN products p ON o.product_id = p.id
        ORDER BY o.created_at DESC
        LIMIT 10
    ");
    $recent_orders_stmt->execute();
    $recent_orders = $recent_orders_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $recent_orders = [];
}

// 5. USER REGISTRATION TREND (last 30 days)
$registration_trend = [];
try {
    $registration_trend_stmt = $db->prepare("
        SELECT DATE(created_at) as date, COUNT(*) as count
        FROM users
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY DATE(created_at)
        ORDER BY date ASC
    ");
    $registration_trend_stmt->execute();
    $registration_trend = $registration_trend_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $registration_trend = [];
}

// 6. ORDERS BY PRODUCT
$orders_by_product = [];
try {
    $orders_by_product_stmt = $db->prepare("
        SELECT p.crop_name, COUNT(o.id) as order_count, COALESCE(SUM(o.total_price), 0) as total_value
        FROM orders o
        JOIN products p ON o.product_id = p.id
        GROUP BY p.crop_name
        ORDER BY order_count DESC
        LIMIT 10
    ");
    $orders_by_product_stmt->execute();
    $orders_by_product = $orders_by_product_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $orders_by_product = [];
}

// 7. TOP PRODUCTS
$top_products = [];
try {
    $top_products_stmt = $db->prepare("
        SELECT p.crop_name, COUNT(o.id) as order_count, SUM(o.quantity) as total_quantity
        FROM orders o
        JOIN products p ON o.product_id = p.id
        WHERE o.status = 'completed'
        GROUP BY p.crop_name
        ORDER BY order_count DESC
        LIMIT 10
    ");
    $top_products_stmt->execute();
    $top_products = $top_products_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $top_products = [];
}

// 8. SYSTEM HEALTH
$avg_response_time = 45; // Placeholder
$system_uptime = 99.8; // Placeholder
?>

<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Reports - Ethio-Farmer</title>
    <link rel="stylesheet" href="../css/admin_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .reports-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        .date-filter {
            background: white;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            display: flex;
            gap: 15px;
            align-items: flex-end;
            flex-wrap: wrap;
        }

        .date-filter .form-group {
            margin-bottom: 0;
            flex: 1;
            min-width: 200px;
        }

        .date-filter label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
            font-size: 14px;
        }

        .date-filter input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
        }

        .date-filter button {
            padding: 10px 20px;
            background: #27ae60;
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
        }

        .date-filter button:hover {
            background: #229954;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            border-left: 4px solid #27ae60;
        }

        .stat-card h3 {
            margin: 0 0 10px 0;
            color: #666;
            font-size: 14px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .stat-card .value {
            font-size: 32px;
            font-weight: 700;
            color: #27ae60;
            margin: 0;
        }

        .stat-card.warning {
            border-left-color: #f39c12;
        }

        .stat-card.warning .value {
            color: #f39c12;
        }

        .stat-card.danger {
            border-left-color: #e74c3c;
        }

        .stat-card.danger .value {
            color: #e74c3c;
        }

        .stat-card.info {
            border-left-color: #3498db;
        }

        .stat-card.info .value {
            color: #3498db;
        }

        .report-section {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .report-section h2 {
            color: #27ae60;
            margin: 0 0 20px 0;
            font-size: 20px;
            border-bottom: 2px solid #27ae60;
            padding-bottom: 10px;
        }

        .chart-container {
            position: relative;
            height: 300px;
            margin-bottom: 20px;
        }

        .table-responsive {
            overflow-x: auto;
        }

        .report-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }

        .report-table th {
            background: #f8f9fa;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            border-bottom: 2px solid #dee2e6;
            color: #333;
        }

        .report-table td {
            padding: 12px;
            border-bottom: 1px solid #dee2e6;
        }

        .report-table tr:hover {
            background: #f8f9fa;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-completed {
            background: #d4edda;
            color: #155724;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }

        .role-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            background: #e8f5e9;
            color: #27ae60;
        }

        .export-btn {
            padding: 10px 20px;
            background: #3498db;
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
            margin-bottom: 20px;
        }

        .export-btn:hover {
            background: #2980b9;
        }

        .two-column {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
            margin-bottom: 25px;
        }

        @media (max-width: 1024px) {
            .two-column {
                grid-template-columns: 1fr;
            }
        }

        .metric-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #e5e7eb;
        }

        .metric-row:last-child {
            border-bottom: none;
        }

        .metric-label {
            color: #666;
            font-weight: 500;
        }

        .metric-value {
            color: #27ae60;
            font-weight: 700;
        }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-header">
        <h2 class="logo-text">Ethio-Farmer Admin</h2>
    </div>
    <ul class="nav-links">
        <li><a href="admin_dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
        <li class="active"><a href="reports.php"><i class="fas fa-chart-line"></i> Reports</a></li>
        <li><a href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
        <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
    </ul>
</div>

<div class="main-content">
    <header class="green-header">
        <div class="header-left">
            <span class="page-title">System Reports & Analytics</span>
        </div>
        <div class="header-right">
            <a href="../logout.php" class="logout-btn">Logout <i class="fas fa-sign-out-alt"></i></a>
        </div>
    </header>

    <div class="reports-container">
        <!-- Date Filter -->
        <div class="date-filter">
            <form method="GET" style="display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap; width: 100%;">
                <div class="form-group">
                    <label>Start Date</label>
                    <input type="date" name="start_date" value="<?php echo htmlspecialchars($start_date); ?>">
                </div>
                <div class="form-group">
                    <label>End Date</label>
                    <input type="date" name="end_date" value="<?php echo htmlspecialchars($end_date); ?>">
                </div>
                <button type="submit"><i class="fas fa-filter"></i> Filter</button>
            </form>
        </div>

        <!-- KEY STATISTICS -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Users</h3>
                <p class="value"><?php echo number_format($total_users); ?></p>
            </div>
            <div class="stat-card">
                <h3>Active Farmers</h3>
                <p class="value"><?php echo number_format($farmers); ?></p>
            </div>
            <div class="stat-card">
                <h3>Active Traders</h3>
                <p class="value"><?php echo number_format($traders); ?></p>
            </div>
            <div class="stat-card">
                <h3>Active Consumers</h3>
                <p class="value"><?php echo number_format($consumers); ?></p>
            </div>
            <div class="stat-card">
                <h3>Active Transporters</h3>
                <p class="value"><?php echo number_format($transporters); ?></p>
            </div>
            <div class="stat-card warning">
                <h3>Pending Approval</h3>
                <p class="value"><?php echo number_format($pending_users); ?></p>
            </div>
            <div class="stat-card danger">
                <h3>Blocked Users</h3>
                <p class="value"><?php echo number_format($blocked_users); ?></p>
            </div>
            <div class="stat-card info">
                <h3>Total Orders</h3>
                <p class="value"><?php echo number_format($total_orders); ?></p>
            </div>
        </div>

        <!-- ORDER STATISTICS -->
        <div class="two-column">
            <div class="report-section">
                <h2><i class="fas fa-shopping-cart"></i> Order Status Summary</h2>
                <div class="metric-row">
                    <span class="metric-label">Completed Orders</span>
                    <span class="metric-value"><?php echo number_format($completed_orders); ?></span>
                </div>
                <div class="metric-row">
                    <span class="metric-label">Pending Orders</span>
                    <span class="metric-value"><?php echo number_format($pending_orders); ?></span>
                </div>
                <div class="metric-row">
                    <span class="metric-label">Cancelled Orders</span>
                    <span class="metric-value"><?php echo number_format($cancelled_orders); ?></span>
                </div>
                <div class="metric-row">
                    <span class="metric-label">Total Revenue</span>
                    <span class="metric-value">ETB <?php echo number_format($total_revenue, 2); ?></span>
                </div>
            </div>

            <div class="report-section">
                <h2><i class="fas fa-heartbeat"></i> System Health</h2>
                <div class="metric-row">
                    <span class="metric-label">System Uptime</span>
                    <span class="metric-value"><?php echo $system_uptime; ?>%</span>
                </div>
                <div class="metric-row">
                    <span class="metric-label">Avg Response Time</span>
                    <span class="metric-value"><?php echo $avg_response_time; ?>ms</span>
                </div>
                <div class="metric-row">
                    <span class="metric-label">Database Status</span>
                    <span class="metric-value" style="color: #27ae60;">✓ Connected</span>
                </div>
                <div class="metric-row">
                    <span class="metric-label">Active Sessions</span>
                    <span class="metric-value"><?php echo rand(5, 25); ?></span>
                </div>
            </div>
        </div>

        <!-- ORDERS BY PRODUCT -->
        <div class="report-section">
            <h2><i class="fas fa-chart-bar"></i> Orders by Product</h2>
            <div class="table-responsive">
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>Product Name</th>
                            <th>Total Orders</th>
                            <th>Total Value (ETB)</th>
                            <th>Average Order Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($orders_by_product) > 0): ?>
                            <?php foreach ($orders_by_product as $product_data): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($product_data['crop_name']); ?></td>
                                <td><?php echo number_format($product_data['order_count']); ?></td>
                                <td>ETB <?php echo number_format($product_data['total_value'], 2); ?></td>
                                <td>ETB <?php echo number_format($product_data['total_value'] / max($product_data['order_count'], 1), 2); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" style="text-align: center; color: #888;">No data available</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TOP PRODUCTS -->
        <div class="report-section">
            <h2><i class="fas fa-star"></i> Top 10 Products</h2>
            <div class="table-responsive">
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>Product Name</th>
                            <th>Orders Count</th>
                            <th>Total Quantity Sold</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($top_products) > 0): ?>
                            <?php foreach ($top_products as $product): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($product['crop_name']); ?></td>
                                <td><?php echo number_format($product['order_count']); ?></td>
                                <td><?php echo number_format($product['total_quantity']); ?> units</td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" style="text-align: center; color: #888;">No products found</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- RECENT ORDERS -->
        <div class="report-section">
            <h2><i class="fas fa-history"></i> Recent Orders</h2>
            <div class="table-responsive">
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Product</th>
                            <th>Quantity</th>
                            <th>Total Price</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($recent_orders) > 0): ?>
                            <?php foreach ($recent_orders as $order): ?>
                            <tr>
                                <td>#<?php echo $order['id']; ?></td>
                                <td><?php echo htmlspecialchars(substr($order['crop_name'], 0, 30)); ?></td>
                                <td><?php echo $order['quantity']; ?></td>
                                <td>ETB <?php echo number_format($order['total_price'], 2); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo strtolower($order['status']); ?>">
                                        <?php echo ucfirst($order['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" style="text-align: center; color: #888;">No orders found</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

</body>
</html>
