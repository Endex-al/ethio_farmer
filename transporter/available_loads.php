<?php
/**
 * Professional Logistics Marketplace - Available Loads
 * Updated Logic: Fetches precise order weight and order timestamp.
 */

if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';

// 1. Authentication and Authorization
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'transporter') {
    header("Location: ../index.php");
    exit();
}

$database = new Database();
$conn = $database->getConnection();
$user_id = $_SESSION['user_id'];

// 2. Fetch Profile Info for Header
try {
    $u_stmt = $conn->prepare("SELECT fullname, profile_pic FROM users WHERE id = ?");
    $u_stmt->execute([$user_id]);
    $user = $u_stmt->fetch(PDO::FETCH_ASSOC);
    $profile_img = !empty($user['profile_pic']) ? '../upload/'.$user['profile_pic'] : 'https://ui-avatars.com/api/?name='.urlencode($user['fullname']).'&background=0f172a&color=fff';
} catch (PDOException $e) {
    $user = ['fullname' => 'Transporter', 'profile_pic' => null];
    $profile_img = 'https://ui-avatars.com/api/?name=Transporter&background=0f172a&color=fff';
}

// 3. Fetch Loads with correct buyer (Trader or Consumer) and order weight/date
try {
    // Join with 'orders' to get ordered quantity and buyer (trader or consumer).
    // For each product, show only the latest non-delivered order as an available load.
    $sql = "SELECT 
                p.id as product_id, 
                p.crop_name, 
                p.location as origin, 
                o.quantity as ordered_weight, 
                o.created_at as order_date,
                o.status as order_status,
                u_trader.fullname  as trader_name,
                u_trader.location  as trader_location,
                u_consumer.fullname as consumer_name,
                u_consumer.location as consumer_location
            FROM products p
            JOIN orders o ON p.id = o.product_id
            LEFT JOIN users u_trader ON o.trader_id = u_trader.id
            LEFT JOIN users u_consumer ON o.consumer_id = u_consumer.id
            WHERE (p.transport_status IS NULL OR p.transport_status = 'pending' OR p.transport_status = '')
              AND (o.status IS NULL OR o.status != 'delivered')
              AND o.id = (
                    SELECT MAX(o2.id)
                    FROM orders o2
                    WHERE o2.product_id = p.id
                      AND (o2.status IS NULL OR o2.status != 'delivered')
                )
            ORDER BY o.created_at DESC";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $loads = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $loads = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Available Loads Marketplace | Ethio-Logistics</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --sidebar-width: 260px;
            --top-height: 75px;
            --primary: #0f172a;
            --accent: #f59e0b;
            --bg: #f8fafc;
            --glass: rgba(255, 255, 255, 0.95);
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            margin: 0;
            background: var(--bg);
            display: flex;
        }

        /* --- Sidebar --- */
        .sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            background: var(--primary);
            position: fixed;
            left: 0;
            top: 0;
            z-index: 1000;
            color: white;
        }

        .sidebar-logo {
            padding: 25px;
            font-size: 1.3rem;
            font-weight: 800;
            color: var(--accent);
            border-bottom: 1px solid rgba(255,255,255,0.05);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .nav-links { list-style: none; padding: 20px 0; margin: 0; }
        .nav-links a {
            padding: 16px 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            color: #94a3b8;
            text-decoration: none;
            transition: 0.3s;
            font-weight: 500;
        }
        .nav-links li.active a, .nav-links a:hover {
            background: rgba(255,255,255,0.05);
            color: white;
            border-left: 4px solid var(--accent);
        }

        /* --- Top Header (Requested Layout) --- */
        .top-header {
            position: fixed;
            top: 0;
            right: 0;
            left: var(--sidebar-width);
            height: var(--top-height);
            background: var(--glass);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 40px;
            z-index: 999;
        }

        .profile-section {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .profile-section img {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            object-fit: cover;
            border: 2px solid #e2e8f0;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 25px;
        }

        .lang-dropdown {
            border: 1px solid #e2e8f0;
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
        }

        .logout-link {
            color: #ef4444;
            text-decoration: none;
            font-weight: 700;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* --- Main Content --- */
        .main-content {
            margin-left: var(--sidebar-width);
            margin-top: var(--top-height);
            width: calc(100% - var(--sidebar-width));
            padding: 40px;
            box-sizing: border-box;
        }

        .loads-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 30px;
        }

        .load-card {
            background: white;
            border-radius: 24px;
            padding: 30px;
            border: 1px solid #f1f5f9;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.02);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .load-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 25px -5px rgba(0,0,0,0.05);
            border-color: var(--accent);
        }

        .card-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .order-date {
            font-size: 0.75rem;
            color: #94a3b8;
            background: #f8fafc;
            padding: 4px 10px;
            border-radius: 6px;
        }

        .crop-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--primary);
            margin: 0 0 20px 0;
        }

        .route-info {
            padding-left: 20px;
            border-left: 2px dashed #e2e8f0;
            position: relative;
            margin-left: 10px;
        }

        .route-step { margin-bottom: 20px; position: relative; }
        .route-step::before {
            content: '';
            position: absolute;
            left: -26px;
            top: 5px;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: white;
            border: 2px solid #cbd5e1;
        }
        .route-step.dest::before { border-color: var(--accent); background: var(--accent); }

        .label { display: block; font-size: 0.7rem; color: #64748b; text-transform: uppercase; font-weight: 700; }
        .value { font-size: 0.95rem; font-weight: 600; color: var(--primary); }

        .card-footer {
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #f1f5f9;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .weight-pill {
            background: #fff7ed;
            color: #c2410c;
            padding: 8px 15px;
            border-radius: 12px;
            font-weight: 800;
            font-size: 1rem;
        }

        .btn-action {
            background: var(--primary);
            color: white;
            padding: 12px 25px;
            border-radius: 14px;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.9rem;
            transition: 0.3s;
        }

        .btn-action:hover { background: var(--accent); color: white; }

    </style>
</head>
<body>

    <aside class="sidebar">
        <div class="sidebar-logo">
            <i class="fas fa-truck-fast"></i> ETHIO-TRANS
        </div>
        <ul class="nav-links">
            <li><a href="dashboard.php"><i class="fas fa-grid-2"></i> Dashboard</a></li>
            <li class="active"><a href="available_loads.php"><i class="fas fa-box-open"></i> Available Loads</a></li>
            <li><a href="my_trips.php"><i class="fas fa-map-location-dot"></i> Active Trips</a></li>
            <li><a href="history.php"><i class="fas fa-clock-rotate-left"></i> History</a></li>
            <li><a href="earnings.php"><i class="fas fa-coins"></i> My Earnings</a></li>
            <li><a href="settings.php"><i class="fas fa-user-gear"></i> Settings</a></li>
        </ul>
    </aside>

    <header class="top-header">
        <div class="profile-section">
            <img src="<?php echo $profile_img; ?>" alt="Profile">
            <div>
                <span style="display: block; font-weight: 700; font-size: 0.9rem;"><?php echo htmlspecialchars($user['fullname']); ?></span>
                <span style="font-size: 0.75rem; color: #64748b;">Verified Transporter</span>
            </div>
        </div>

        <div class="header-right">
            <select class="lang-dropdown">
                <option value="en">English (US)</option>
                <option value="am">አማርኛ (ET)</option>
            </select>
            <a href="../logout.php" class="logout-link">
                <i class="fas fa-power-off"></i> Logout
            </a>
        </div>
    </header>

    <main class="main-content">
        <div style="margin-bottom: 40px;">
            <h1 style="margin: 0; color: var(--primary); font-size: 1.8rem;">Available Load Requests</h1>
            <p style="color: #64748b;">Review recent orders from traders and submit your transport offers.</p>
        </div>

        <?php if (!empty($loads)): ?>
            <div class="loads-grid">
                <?php foreach ($loads as $l): ?>
                    <div class="load-card">
                        <div class="card-meta">
                            <span class="order-date">
                                <i class="far fa-calendar-alt"></i> Ordered: 
                                <?php echo date('M d, Y', strtotime($l['order_date'])); ?>
                            </span>
                            <i class="fas fa-ellipsis-h" style="color: #cbd5e1;"></i>
                        </div>

                        <h3 class="crop-title"><?php echo htmlspecialchars($l['crop_name']); ?></h3>
                        
                        <div class="route-info">
                            <div class="route-step">
                                <span class="label">Pickup Location (Farmer)</span>
                                <span class="value"><?php echo htmlspecialchars($l['origin']); ?></span>
                            </div>
                            <div class="route-step dest">
                                <?php
                                    // Decide who is the destination for this load:
                                    // If there is a consumer, the delivery is to the consumer; otherwise to the trader.
                                    $dest_label = 'Trader';
                                    $dest_name = $l['trader_name'] ?? '';
                                    $dest_location = $l['trader_location'] ?? '';
                                    if (!empty($l['consumer_name'])) {
                                        $dest_label = 'Consumer';
                                        $dest_name = $l['consumer_name'];
                                        $dest_location = $l['consumer_location'] ?? '';
                                    }
                                ?>
                                <span class="label">Delivery Destination (<?php echo $dest_label; ?>: <?php echo htmlspecialchars($dest_name); ?>)</span>
                                <span class="value"><?php echo htmlspecialchars($dest_location); ?></span>
                            </div>
                        </div>

                        <div class="card-footer">
                            <div>
                                <span class="label">Order Weight</span>
                                <div class="weight-pill"><?php echo number_format($l['ordered_weight']); ?> KG</div>
                            </div>
                            <a href="load_details.php?id=<?php echo $l['product_id']; ?>" class="btn-action">
                                View & Bid <i class="fas fa-chevron-right" style="font-size: 0.7rem; margin-left: 8px;"></i>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div style="text-align: center; padding: 100px; background: white; border-radius: 30px; border: 2px dashed #e2e8f0;">
                <img src="https://cdn-icons-png.flaticon.com/512/4076/4076432.png" style="width: 80px; opacity: 0.3; margin-bottom: 20px;">
                <h2 style="color: #94a3b8;">No new load requests found</h2>
                <p style="color: #cbd5e1;">All shipments are currently assigned. Check back soon!</p>
            </div>
        <?php endif; ?>
    </main>

</body>
</html>