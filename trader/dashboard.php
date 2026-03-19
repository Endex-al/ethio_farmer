<?php
/**
 * Trader Dashboard | Ethio-Farmer
 * - Shows key stats (orders, transport, deliveries)
 * - Uses top-header + sidebar layout
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../db/Database.php';

// 1. Auth check – trader only
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'trader') {
    header("Location: ../index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// 2. DB connection
try {
    $database = new Database();
    $conn     = $database->getConnection();
} catch (Exception $e) {
    die("Database connection failed.");
}

// 3. Fetch trader profile
try {
    $user_stmt = $conn->prepare("SELECT fullname, profile_pic FROM users WHERE id = ?");
    $user_stmt->execute([$user_id]);
    $user = $user_stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        $user = ['fullname' => 'Trader User', 'profile_pic' => null];
    }

    $profile_img = !empty($user['profile_pic'])
        ? '../upload/' . $user['profile_pic']
        : 'https://ui-avatars.com/api/?name=' . urlencode($user['fullname']) . '&background=0f172a&color=fff';
} catch (PDOException $e) {
    $user = ['fullname' => 'Trader User', 'profile_pic' => null];
    $profile_img = 'https://ui-avatars.com/api/?name=Trader&background=0f172a&color=fff';
}

// 4. Stats – marketplace, active shipments, delivered
$market_pending = 0;
$active_ship    = 0;
$delivered_ship = 0;

try {
    // (A) Products waiting for transport (sold to this trader, not yet delivered)
    $sql_market = "
        SELECT COUNT(*) 
        FROM products p
        JOIN orders o ON p.id = o.product_id
        WHERE o.trader_id = :tid
          AND (o.status IS NULL OR o.status NOT IN ('delivered','cancelled'))
          AND (p.transport_status IS NULL OR p.transport_status = 'pending')
    ";
    $stmtM = $conn->prepare($sql_market);
    $stmtM->execute(['tid' => $user_id]);
    $market_pending = (int)$stmtM->fetchColumn();

    // (B) Active shipments for this trader (bids accepted but not delivered)
    $sql_active = "
        SELECT COUNT(*) 
        FROM bids b
        JOIN orders o ON b.product_id = o.product_id
        WHERE o.trader_id = :tid
          AND o.consumer_id IS NULL
          AND b.status = 'accepted'
    ";
    $stmtA = $conn->prepare($sql_active);
    $stmtA->execute(['tid' => $user_id]);
    $active_ship = (int)$stmtA->fetchColumn();

    // (C) Delivered shipments for this trader
    $sql_delivered = "
        SELECT COUNT(*) 
        FROM bids b
        JOIN orders o ON b.product_id = o.product_id
        WHERE o.trader_id = :tid
          AND o.consumer_id IS NULL
          AND b.status = 'delivered'
    ";
    $stmtD = $conn->prepare($sql_delivered);
    $stmtD->execute(['tid' => $user_id]);
    $delivered_ship = (int)$stmtD->fetchColumn();

} catch (PDOException $e) {
    $market_pending = $active_ship = $delivered_ship = 0;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Trader Dashboard | Ethio-Farmer</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --sidebar-width: 260px;
            --top-height: 70px;
            --primary: #0f172a;
            --accent: #f59e0b;
            --bg: #f8fafc;
        }

        body {
            font-family: 'Inter', sans-serif;
            margin: 0;
            background-color: var(--bg);
            display: flex;
        }

        /* Sidebar */
        .sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            background: var(--primary);
            color: white;
            position: fixed;
            left: 0;
            top: 0;
            display: flex;
            flex-direction: column;
            z-index: 1000;
        }
        .sidebar-brand {
            padding: 25px;
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--accent);
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }
        .nav-links {
            list-style: none;
            padding: 20px 0;
            margin: 0;
            flex-grow: 1;
        }
        .nav-links li a {
            padding: 15px 25px;
            display: flex;
            align-items: center;
            gap: 15px;
            color: #94a3b8;
            text-decoration: none;
            transition: all 0.3s;
        }
        .nav-links li.active a,
        .nav-links li a:hover {
            background: rgba(255,255,255,0.05);
            color: white;
            border-left: 4px solid var(--accent);
        }

        /* Top header */
        .top-header {
            position: fixed;
            top: 0;
            right: 0;
            left: var(--sidebar-width);
            height: var(--top-height);
            background: white;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 30px;
            z-index: 999;
        }
        .user-profile-top {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .user-profile-top img {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            object-fit: cover;
        }
        .header-actions {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        .logout-btn {
            color: #ef4444;
            text-decoration: none;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9rem;
        }

        /* Main */
        .main-wrapper {
            margin-left: var(--sidebar-width);
            margin-top: var(--top-height);
            width: 100%;
            padding: 40px;
            box-sizing: border-box;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 25px;
        }
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 16px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .stat-info h3 {
            margin: 0;
            color: #64748b;
            font-size: 0.9rem;
            text-transform: uppercase;
        }
        .stat-info p {
            margin: 5px 0 0;
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--primary);
        }
        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
        }
        
        /* Post Products Button */
        .post-products-btn {
            display: inline-block;
            background: var(--accent);
            color: white;
            padding: 15px 30px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s;
            box-shadow: 0 4px 6px -1px rgba(245, 158, 11, 0.3);
        }
        .post-products-btn:hover {
            background: #d97706;
            transform: translateY(-2px);
            box-shadow: 0 6px 12px -1px rgba(245, 158, 11, 0.4);
        }
        .post-products-btn i {
            margin-right: 8px;
        }
    </style>
</head>
<body>

<aside class="sidebar">
    <div class="sidebar-brand">
        <i class="fas fa-store"></i> ETHIO-TRADER
    </div>
    <ul class="nav-links">
        <li class="active"><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
        <li><a href="add_product.php"><i class="fas fa-plus-circle"></i> Add Product</a></li>
        <li><a href="my_products.php"><i class="fas fa-box"></i> My Products</a></li>
    </ul>
</aside>

<header class="top-header">
    <div class="user-profile-top">
        <img src="<?php echo $profile_img; ?>" alt="User">
        <div>
            <span style="display:block;font-weight:600;font-size:0.95rem;">
                <?php echo htmlspecialchars($user['fullname']); ?>
            </span>
            <span style="font-size:0.8rem;color:#64748b;">Trader Account</span>
        </div>
    </div>

    <div class="header-actions">
        <a href="../logout.php" class="logout-btn">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</header>

<main class="main-wrapper">
    <div style="margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center;">
        <div>
            <h2 style="margin:0;color:var(--primary);">Welcome, <?php echo htmlspecialchars($user['fullname']); ?>!</h2>
            <p style="color:#64748b;margin:5px 0 0;">Trader Dashboard - Manage your business activities</p>
        </div>
        <a href="add_product.php" class="post-products-btn">
            <i class="fas fa-plus-circle"></i> Post Products
        </a>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-info">
                <h3>Products Posted</h3>
                <p><?php 
                    try {
                        $stmt = $conn->prepare("SELECT COUNT(*) FROM products WHERE farmer_id = ?");
                        $stmt->execute([$user_id]);
                        echo $stmt->fetchColumn();
                    } catch (Exception $e) {
                        echo "0";
                    }
                ?></p>
                <small style="color:#94a3b8;font-size:12px;">Your listed products</small>
            </div>
            <div class="stat-icon" style="background:#fff7ed;color:#f59e0b;">
                <i class="fas fa-box"></i>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-info">
                <h3>Active Orders</h3>
                <p><?php 
                    try {
                        $stmt = $conn->prepare("SELECT COUNT(*) FROM orders WHERE trader_id = ? AND status = 'Pending'");
                        $stmt->execute([$user_id]);
                        echo $stmt->fetchColumn();
                    } catch (Exception $e) {
                        echo "0";
                    }
                ?></p>
                <small style="color:#94a3b8;font-size:12px;">Orders to process</small>
            </div>
            <div class="stat-icon" style="background:#eff6ff;color:#3b82f6;">
                <i class="fas fa-shopping-cart"></i>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-info">
                <h3>Total Revenue</h3>
                <p><?php 
                    try {
                        $stmt = $conn->prepare("SELECT SUM(total_price) FROM orders WHERE trader_id = ? AND status = 'Completed'");
                        $stmt->execute([$user_id]);
                        $revenue = $stmt->fetchColumn();
                        echo $revenue ? number_format($revenue, 0) . " ETB" : "0 ETB";
                    } catch (Exception $e) {
                        echo "0 ETB";
                    }
                ?></p>
                <small style="color:#94a3b8;font-size:12px;">From completed orders</small>
            </div>
            <div class="stat-icon" style="background:#ecfdf5;color:#10b981;">
                <i class="fas fa-money-bill-wave"></i>
            </div>
        </div>
    </div>

    <div style="margin-top: 40px; display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
        <div style="background: white; padding: 25px; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
            <h3 style="margin: 0 0 15px 0; color: #0f172a; font-size: 18px;">
                <i class="fas fa-bolt" style="color: #f59e0b;"></i> Quick Actions
            </h3>
            <div style="display: flex; flex-direction: column; gap: 12px;">
                <a href="market.php" style="display: flex; align-items: center; gap: 12px; padding: 12px; background: #f8fafc; border-radius: 10px; text-decoration: none; color: #0f172a; transition: all 0.3s;">
                    <i class="fas fa-store" style="color: #3b82f6;"></i>
                    <span>Browse Marketplace</span>
                </a>
                <a href="my_products.php" style="display: flex; align-items: center; gap: 12px; padding: 12px; background: #f8fafc; border-radius: 10px; text-decoration: none; color: #0f172a; transition: all 0.3s;">
                    <i class="fas fa-box" style="color: #10b981;"></i>
                    <span>Manage My Products</span>
                </a>
                <a href="my_orders.php" style="display: flex; align-items: center; gap: 12px; padding: 12px; background: #f8fafc; border-radius: 10px; text-decoration: none; color: #0f172a; transition: all 0.3s;">
                    <i class="fas fa-shopping-cart" style="color: #8b5cf6;"></i>
                    <span>View My Orders</span>
                </a>
            </div>
        </div>

        <div style="background: white; padding: 25px; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
            <h3 style="margin: 0 0 15px 0; color: #0f172a; font-size: 18px;">
                <i class="fas fa-chart-line" style="color: #10b981;"></i> Recent Activity
            </h3>
            <div style="display: flex; flex-direction: column; gap: 12px;">
                <?php
                try {
                    $stmt = $conn->prepare("
                        SELECT o.*, p.crop_name 
                        FROM orders o 
                        JOIN products p ON o.product_id = p.id 
                        WHERE o.trader_id = ? 
                        ORDER BY o.created_at DESC 
                        LIMIT 3
                    ");
                    $stmt->execute([$user_id]);
                    $recent_orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    if (empty($recent_orders)) {
                        echo '<p style="color: #94a3b8; font-style: italic; text-align: center; padding: 20px;">No recent orders</p>';
                    } else {
                        foreach ($recent_orders as $order) {
                            echo '<div style="display: flex; justify-content: space-between; align-items: center; padding: 10px 0; border-bottom: 1px solid #f1f5f9;">';
                            echo '<div>';
                            echo '<span style="font-weight: 600; color: #0f172a;">' . htmlspecialchars($order['crop_name']) . '</span><br>';
                            echo '<small style="color: #94a3b8;">' . number_format($order['quantity'], 0) . ' KG • ' . number_format($order['total_price'], 0) . ' ETB</small>';
                            echo '</div>';
                            echo '<span style="background: #f1f5f9; color: #64748b; padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: 600;">' . htmlspecialchars($order['status']) . '</span>';
                            echo '</div>';
                        }
                    }
                } catch (Exception $e) {
                    echo '<p style="color: #ef4444;">Error loading activity</p>';
                }
                ?>
            </div>
        </div>
    </div>
</main>

</body>
</html>