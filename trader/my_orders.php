<?php
ob_start(); 
if (session_status() === PHP_SESSION_NONE) { session_start(); }
/**
 * Trader's Order Management Page
 * Features: Order Status Tracking, Professional Table UI, Multilingual
 * Path: trader/my_orders.php
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';

// Access Control
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'trader') {
    header("Location: ../index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$user_id = $_SESSION['user_id'];
$lang = $_SESSION['lang'] ?? 'am';

// Translations
$txt = [
    'en' => [
        'title' => 'My Purchase Orders',
        'subtitle' => 'Track and manage your crop orders',
        'col_crop' => 'Crop & Farmer',
        'col_qty' => 'Quantity',
        'col_total' => 'Total Price',
        'col_status' => 'Status',
        'col_date' => 'Ordered Date',
        'col_action' => 'Action',
        'track' => 'Track',
        'no_orders' => 'No orders found. Start shopping in the market!',
        'back_market' => 'Go to Market'
    ],
    'am' => [
        'title' => 'የእኔ ትዕዛዞች',
        'subtitle' => 'የገዟቸውን ሰብሎች ዝርዝር እና ሁኔታ እዚህ ይከታተሉ',
        'col_crop' => 'ሰብል እና አምራች',
        'col_qty' => 'ብዛት',
        'col_total' => 'ጠቅላላ ዋጋ',
        'col_status' => 'ሁኔታ',
        'col_date' => 'የታዘዘበት ቀን',
        'col_action' => 'ተግባር',
        'track' => 'ተከታተል',
        'no_orders' => 'ምንም ትዕዛዝ አልተገኘም። ወደ ገበያ በመሄድ መግዛት ይችላሉ!',
        'back_market' => 'ወደ ገበያ ሂድ'
    ]
];

// Fetch Orders with Product and Farmer details
try {
    $query = "SELECT o.*, p.crop_name, p.image as product_img, u.fullname as farmer_name 
              FROM orders o 
              JOIN products p ON o.product_id = p.id 
              JOIN users u ON p.farmer_id = u.id 
              WHERE o.trader_id = :uid 
              ORDER BY o.created_at DESC";
    
    $stmt = $db->prepare($query);
    $stmt->execute(['uid' => $user_id]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $orders = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $txt[$lang]['title']; ?> | EthioFarmer</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary: #10b981;
            --secondary: #1e293b;
            --bg-body: #f8fafc;
        }

        body {
            margin: 0;
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--bg-body);
            display: flex;
        }

        .main-content {
            flex: 1;
            margin-left: 260px; /* Aligned with sidebar width */
            padding: 40px;
            box-sizing: border-box;
            margin-top: 70px; /* Space for top header */
        }

        .page-header {
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .page-header h1 { font-size: 1.8rem; font-weight: 800; color: var(--secondary); margin: 0; }
        .page-header p { color: #64748b; margin: 5px 0 0 0; }

        /* Order Card UI */
        .orders-card {
            background: white;
            border-radius: 24px;
            padding: 20px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.02), 0 10px 15px -3px rgba(0,0,0,0.03);
            border: 1px solid #f1f5f9;
        }

        table { width: 100%; border-collapse: collapse; }
        
        th { 
            text-align: left; 
            padding: 18px 15px; 
            color: #94a3b8; 
            font-size: 0.8rem; 
            text-transform: uppercase; 
            letter-spacing: 0.05em;
            border-bottom: 1px solid #f1f5f9;
        }

        td { padding: 20px 15px; border-bottom: 1px solid #f8fafc; vertical-align: middle; }

        /* Product Cell info */
        .product-cell { display: flex; align-items: center; gap: 15px; }
        .product-cell img { width: 50px; height: 50px; border-radius: 12px; object-fit: cover; background: #f1f5f9; }
        .product-info h5 { margin: 0; font-size: 0.95rem; color: var(--secondary); font-weight: 700; }
        .product-info p { margin: 2px 0 0 0; font-size: 0.8rem; color: #94a3b8; }

        /* Status Badges */
        .status-pill {
            padding: 6px 14px;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .status-pending { background: #fff7ed; color: #f97316; }
        .status-completed { background: #f0fdf4; color: #10b981; }
        .status-shipped { background: #eff6ff; color: #3b82f6; }

        /* Track Button Styling */
        .btn-track {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            background: var(--secondary);
            color: white;
            text-decoration: none;
            border-radius: 10px;
            font-size: 0.85rem;
            font-weight: 600;
            transition: 0.3s;
        }
        .btn-track:hover {
            background: var(--primary);
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.2);
            transform: translateY(-1px);
        }

        .price-text { font-weight: 800; color: var(--secondary); }
        .date-text { color: #64748b; font-size: 0.85rem; font-weight: 500; }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 80px 20px;
        }
        .empty-state i { color: #cbd5e1; font-size: 4rem; margin-bottom: 20px; }
        .btn-market {
            display: inline-block;
            margin-top: 20px;
            padding: 12px 25px;
            background: var(--primary);
            color: white;
            text-decoration: none;
            border-radius: 12px;
            font-weight: 700;
            transition: 0.3s;
        }
        .btn-market:hover { transform: translateY(-2px); box-shadow: 0 10px 15px rgba(16, 185, 129, 0.2); }

        @media (max-width: 1024px) {
            .main-content { margin-left: 80px; padding: 20px; }
        }
    </style>
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <main class="main-content">
        <div class="page-header">
            <div>
                <h1><?php echo $txt[$lang]['title']; ?></h1>
                <p><?php echo $txt[$lang]['subtitle']; ?></p>
            </div>
            <div style="font-weight: 700; color: #64748b;">
                <i class="fa-solid fa-receipt"></i> Total: <?php echo count($orders); ?>
            </div>
        </div>

        <div class="orders-card">
            <?php if (count($orders) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th><?php echo $txt[$lang]['col_crop']; ?></th>
                            <th><?php echo $txt[$lang]['col_qty']; ?></th>
                            <th><?php echo $txt[$lang]['col_total']; ?></th>
                            <th><?php echo $txt[$lang]['col_status']; ?></th>
                            <th><?php echo $txt[$lang]['col_date']; ?></th>
                            <th><?php echo $txt[$lang]['col_action']; ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): 
                            $img_path = "../uploads/" . $order['product_img'];
                            $display_img = (!empty($order['product_img']) && file_exists($img_path)) ? $img_path : "https://ui-avatars.com/api/?name=".urlencode($order['crop_name'])."&background=f1f5f9&color=cbd5e1";
                        ?>
                        <tr>
                            <td>
                                <div class="product-cell">
                                    <img src="<?php echo $display_img; ?>" alt="Crop">
                                    <div class="product-info">
                                        <h5><?php echo htmlspecialchars($order['crop_name']); ?></h5>
                                        <p><i class="fa-solid fa-user-leaf"></i> <?php echo htmlspecialchars($order['farmer_name']); ?></p>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span style="font-weight: 600;"><?php echo $order['quantity']; ?> KG</span>
                            </td>
                            <td>
                                <span class="price-text"><?php echo number_format($order['total_price'], 2); ?> ETB</span>
                            </td>
                            <td>
                                <?php 
                                    $status_class = 'status-' . strtolower($order['status']);
                                    $icon = ($order['status'] == 'Pending') ? 'fa-clock' : (($order['status'] == 'Completed') ? 'fa-check-circle' : 'fa-truck');
                                ?>
                                <span class="status-pill <?php echo $status_class; ?>">
                                    <i class="fa-solid <?php echo $icon; ?>"></i>
                                    <?php echo $order['status']; ?>
                                </span>
                            </td>
                            <td>
                                <span class="date-text">
                                    <?php echo date('M d, Y', strtotime($order['created_at'])); ?>
                                </span>
                            </td>
                            <td>
                                <a href="track_shipment.php?id=<?php echo $order['id']; ?>" class="btn-track">
                                    <i class="fa-solid fa-location-crosshairs"></i> <?php echo $txt[$lang]['track']; ?>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fa-solid fa-cart-flatbed"></i>
                    <h2><?php echo ($lang == 'en') ? 'No Orders Yet' : 'ምንም ትዕዛዝ የለም'; ?></h2>
                    <p><?php echo $txt[$lang]['no_orders']; ?></p>
                    <a href="market.php" class="btn-market">
                        <i class="fa-solid fa-store"></i> <?php echo $txt[$lang]['back_market']; ?>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </main>

</body>
</html>