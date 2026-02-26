<?php
/**
 * My Orders Page - Trader View
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'trader') {
    header("Location: ../index.php");
    exit();
}

$database = new Database();
$conn = $database->getConnection();
$user_id = $_SESSION['user_id'];

// Fetch orders with product and farmer details
try {
    $sql = "SELECT o.*, p.crop_name, p.image, u.fullname as farmer_name 
            FROM orders o 
            JOIN products p ON o.product_id = p.id 
            JOIN users u ON p.farmer_id = u.id 
            WHERE o.trader_id = :uid 
            ORDER BY o.created_at DESC";
    $stmt = $conn->prepare($sql);
    $stmt->execute(['uid' => $user_id]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $orders = [];
    error_log("Order Fetch Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <title>የእኔ ትዕዛዞች - My Orders</title>
    <link rel="stylesheet" href="../css/trader_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .orders-table-container { background: white; padding: 20px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); margin-top: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #eee; }
        th { background-color: #f8f9fa; color: #333; }
        .status-badge { padding: 5px 12px; border-radius: 20px; font-size: 0.85rem; font-weight: bold; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-completed { background: #d4edda; color: #155724; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        .prod-img { width: 50px; height: 50px; border-radius: 8px; object-fit: cover; }
    </style>
</head>
<body style="background: #f4f7f6;">

    <header class="navbar">
        <div class="logo-section" onclick="window.location.href='dashboard.php'" style="cursor:pointer;">
            <i class="fas fa-arrow-left"></i> <span class="brand-name">ተመለስ</span>
        </div>
        <h3>የእኔ ትዕዛዞች</h3>
    </header>

    <div class="main-container" style="padding: 20px;">
        <div class="orders-table-container">
            <h2>ያዘዟቸው ምርቶች ዝርዝር</h2>
            <?php if (count($orders) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ምርት</th>
                            <th>ገበሬ</th>
                            <th>መጠን (ኪሎ)</th>
                            <th>ጠቅላላ ዋጋ</th>
                            <th>ሁኔታ (Status)</th>
                            <th>ቀን</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $o): ?>
                        <tr>
                            <td style="display:flex; align-items:center; gap:10px;">
                                <img src="<?php echo !empty($o['image']) ? '../uploads/'.$o['image'] : 'https://via.placeholder.com/50'; ?>" class="prod-img">
                                <strong><?php echo htmlspecialchars($o['crop_name']); ?></strong>
                            </td>
                            <td><?php echo htmlspecialchars($o['farmer_name']); ?></td>
                            <td><?php echo $o['quantity']; ?> ኪሎ</td>
                            <td><strong><?php echo number_format($o['total_price'], 2); ?> ብር</strong></td>
                            <td>
                                <span class="status-badge status-<?php echo strtolower($o['status']); ?>">
                                    <?php echo $o['status']; ?>
                                </span>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($o['created_at'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div style="text-align:center; padding: 50px; color: #888;">
                    <i class="fas fa-box-open" style="font-size: 4rem; display:block; margin-bottom:15px;"></i>
                    ምንም ትዕዛዝ አልተገኘም።
                </div>
            <?php endif; ?>
        </div>
    </div>

</body>
</html>