<?php
/**
 * Consumer Order History & Tracking
 * Location: consumer/my_orders.php
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'consumer') {
    header("Location: ../index.php");
    exit();
}

$db = (new Database())->getConnection();
$user_id = $_SESSION['user_id'];

// Fetch orders with product details and seller names
try {
    $sql = "SELECT o.*, p.crop_name, p.image, u.fullname as seller_name, u.role as seller_role 
            FROM orders o
            JOIN products p ON o.product_id = p.id
            JOIN users u ON p.farmer_id = u.id
            WHERE o.trader_id = ? 
            ORDER BY o.created_at DESC";
            
    $stmt = $db->prepare($sql);
    $stmt->execute([$user_id]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $orders = [];
    $error = $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Orders | Ethio-Farm</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #10b981;
            --warning: #f59e0b;
            --info: #3b82f6;
            --success: #22c55e;
            --danger: #ef4444;
            --dark: #0f172a;
        }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f8fafc; margin: 0; display: flex; }
        
        /* Sidebar matches your dashboard */
        .sidebar { width: 260px; height: 100vh; background: var(--dark); position: fixed; padding: 2rem 1.5rem; color: white; }
        .nav-link { color: #94a3b8; text-decoration: none; display: flex; align-items: center; gap: 12px; padding: 12px; border-radius: 10px; margin-bottom: 8px; font-weight: 600; }
        .nav-link.active { background: var(--primary); color: white; }

        .main-content { margin-left: 260px; width: calc(100% - 260px); padding: 40px; }
        
        .order-card { background: white; border-radius: 20px; padding: 20px; margin-bottom: 20px; display: grid; grid-template-columns: 80px 1fr 150px 150px; align-items: center; gap: 20px; box-shadow: 0 4px 6px rgba(0,0,0,0.02); border: 1px solid #f1f5f9; }
        
        .status-badge { padding: 6px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 700; text-align: center; text-transform: uppercase; }
        .status-pending { background: #fff7ed; color: var(--warning); }
        .status-processing { background: #eff6ff; color: var(--info); }
        .status-completed { background: #f0fdf4; color: var(--success); }
        .status-cancelled { background: #fef2f2; color: var(--danger); }

        .crop-img { width: 80px; height: 80px; border-radius: 12px; object-fit: cover; }
        .order-info h4 { margin: 0 0 5px 0; font-size: 1.1rem; }
        .order-info p { margin: 0; color: #64748b; font-size: 0.85rem; }
    </style>
</head>
<body>

    <aside class="sidebar">
        <div style="font-size: 1.5rem; font-weight: 800; color: var(--primary); margin-bottom: 3rem;"><i class="fas fa-leaf"></i> ETHIO-FARM</div>
        <a href="consumer_dashboard.php" class="nav-link"><i class="fas fa-th-large"></i> Dashboard</a>
        <a href="product_catalog.php" class="nav-link"><i class="fas fa-store"></i> Browse Market</a>
        <a href="my_orders.php" class="nav-link active"><i class="fas fa-box"></i> My Orders</a>
        <a href="cart.php" class="nav-link"><i class="fas fa-shopping-cart"></i> My Basket</a>
    </aside>

    <main class="main-content">
        <header style="margin-bottom: 30px;">
            <h1 style="font-weight: 800;">Order Tracking</h1>
            <p style="color: #64748b;">Monitor the status of your farm purchases.</p>
        </header>

        <?php if (isset($_GET['success'])): ?>
            <div style="background: #f0fdf4; color: #166534; padding: 15px; border-radius: 12px; margin-bottom: 25px; border: 1px solid #bbf7d0;">
                <i class="fas fa-check-circle"></i> Order placed successfully! The seller has been notified.
            </div>
        <?php endif; ?>

        <div class="orders-list">
            <?php if (!empty($orders)): ?>
                <?php foreach($orders as $order): ?>
                <div class="order-card">
                    <img src="../uploads/<?php echo $order['image']; ?>" class="crop-img" onerror="this.src='../assets/img/default_crop.jpg'">
                    
                    <div class="order-info">
                        <h4><?php echo htmlspecialchars($order['crop_name']); ?></h4>
                        <p><i class="fas fa-user"></i> Seller: <?php echo htmlspecialchars($order['seller_name']); ?> (<?php echo ucfirst($order['seller_role']); ?>)</p>
                        <p><i class="fas fa-calendar"></i> Date: <?php echo date('M d, Y', strtotime($order['created_at'])); ?></p>
                    </div>

                    <div style="text-align: right;">
                        <div style="font-weight: 800; color: var(--dark);"><?php echo number_format($order['total_price'], 2); ?> ETB</div>
                        <p style="font-size: 0.75rem; color: #94a3b8; margin: 0;"><?php echo $order['quantity']; ?> kg ordered</p>
                    </div>

                    <div class="status-badge status-<?php echo strtolower($order['status']); ?>">
                        <?php echo $order['status']; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="text-align: center; padding: 80px; background: white; border-radius: 24px;">
                    <i class="fas fa-clipboard-list" style="font-size: 4rem; color: #cbd5e1; margin-bottom: 20px;"></i>
                    <h3>No orders yet</h3>
                    <p style="color: #94a3b8;">Items you purchase will appear here.</p>
                    <a href="product_catalog.php" style="color: var(--primary); font-weight: 700; text-decoration: none;">Go to Marketplace</a>
                </div>
            <?php endif; ?>
        </div>
    </main>

</body>
</html>