<?php
/**
 * View Orders - Farmer Dashboard
 * Logic: Displays order status based on the transport lifecycle.
 * Features: Automatic notification clearing (is_read = 1) on page load.
 * Statuses: Finding Transport -> In Progress -> Delivered
 */
session_start();
require_once '../db/Database.php';

// 1. SECURITY CHECK
// Ensure only logged-in Farmers can view this page
if (!isset($_SESSION['user_id']) || strtolower(trim($_SESSION['role'])) !== 'farmer') {
    header("Location: ../login.php");
    exit();
}

// 2. DATABASE CONNECTION
$database = new Database();
$conn = $database->getConnection();
$farmer_id = $_SESSION['user_id'];
$lang = $_SESSION['lang'] ?? 'am';

// 3. NOTIFICATION CLEARING LOGIC
// When the farmer opens this page, mark all their unread orders as "read"
try {
    $update_notify = "UPDATE orders o 
                      JOIN products p ON o.product_id = p.id 
                      SET o.is_read = 1 
                      WHERE p.farmer_id = :fid AND o.is_read = 0";
    
    $notif_stmt = $conn->prepare($update_notify);
    $notif_stmt->execute(['fid' => $farmer_id]);
    // Now the "2" notification in your sidebar/dashboard will disappear on next refresh
} catch (PDOException $e) {
    // Fail silently or log error if is_read column doesn't exist yet
}

// 4. FETCH DATA FOR THE TABLE
// We join orders with products to filter by this specific farmer's ID
// Shows orders from both consumers and traders who bought this farmer's products
try {
    $sql = "SELECT o.*, p.crop_name, u.fullname as buyer_name, u.phone as buyer_phone, o.buyer_type
            FROM orders o 
            JOIN products p ON o.product_id = p.id 
            JOIN users u ON o.buyer_id = u.id 
            WHERE p.farmer_id = :fid 
            ORDER BY o.created_at DESC";
            
    $stmt = $conn->prepare($sql);
    $stmt->execute(['fid' => $farmer_id]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $orders = [];
    $error_msg = "Database Error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Farmer Sales Tracking</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root {
            --finding: #f59e0b; /* Orange */
            --progress: #3b82f6; /* Blue */
            --delivered: #10b981; /* Green */
        }
        body { font-family: 'Segoe UI', Tahoma, sans-serif; background: #f1f5f9; padding: 30px; }
        .container { max-width: 1100px; margin: 0 auto; background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        h1 { color: #1e293b; font-size: 24px; margin: 0; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { text-align: left; padding: 15px; background: #f8fafc; color: #64748b; font-weight: 600; border-bottom: 2px solid #e2e8f0; }
        td { padding: 15px; border-bottom: 1px solid #f1f5f9; color: #334155; }
        
        /* Status Badge Logic */
        .status-badge { padding: 6px 14px; border-radius: 50px; font-size: 12px; font-weight: bold; display: inline-flex; align-items: center; gap: 5px; }
        
        .status-finding { background: #fef3c7; color: #92400e; border: 1px solid #fcd34d; }
        .status-inprogress { background: #dbeafe; color: #1e40af; border: 1px solid #93c5fd; }
        .status-delivered { background: #dcfce7; color: #166534; border: 1px solid #86efac; }

        .trader-info small { color: #64748b; font-size: 12px; }
        .empty-state { text-align: center; padding: 50px; color: #94a3b8; }
        .btn-back { text-decoration: none; color: #3b82f6; font-weight: 600; font-size: 14px; }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1><i class="fa-solid fa-wheat-awn"></i> My Crop Sales</h1>
        <a href="dashboard.php" class="btn-back"><i class="fa-solid fa-arrow-left"></i> Back to Dashboard</a>
    </div>

    <table>
        <thead>
            <tr>
                <th>Order ID</th>
                <th>Product Info</th>
                <th>Buyer (Trader)</th>
                <th>Total Revenue</th>
                <th>Delivery Tracking</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($orders)): ?>
                <?php foreach ($orders as $order): ?>
                    <?php 
                        // Clean status for logic comparison
                        $raw_status = strtolower(trim($order['status'])); 
                    ?>
                    <tr>
                        <td>#<?php echo $order['id']; ?></td>
                        <td>
                            <strong><?php echo htmlspecialchars($order['crop_name']); ?></strong><br>
                            <small><?php echo $order['quantity']; ?> KG</small>
                        </td>
                        <td class="trader-info">
                            <?php echo htmlspecialchars($order['buyer_name']); ?><br>
                            <small><i class="fa-solid fa-phone"></i> <?php echo $order['buyer_phone']; ?></small><br>
                            <small style="color: #10b981; font-weight: 600;">
                                <?php echo ucfirst($order['buyer_type']); ?>
                            </small>
                        </td>
                        <td style="font-weight: bold; color: #0f172a;">
                            <?php echo number_format($order['total_price'], 2); ?> ETB
                        </td>
                        <td>
                            <?php 
                            /**
                             * Dynamic Status Display:
                             * 1. pending -> Finding Transport
                             * 2. in_progress -> In Progress (Picked up from farmer)
                             * 3. delivered -> Delivered (Reached trader)
                             */
                            if ($raw_status === 'pending' || $raw_status === 'finding transport') {
                                echo '<span class="status-badge status-finding"><i class="fa-solid fa-magnifying-glass"></i> Finding Transport</span>';
                            } elseif ($raw_status === 'in progress' || $raw_status === 'in_progress') {
                                echo '<span class="status-badge status-inprogress"><i class="fa-solid fa-truck-ramp-box"></i> In Progress</span>';
                            } elseif ($raw_status === 'delivered') {
                                echo '<span class="status-badge status-delivered"><i class="fa-solid fa-house-circle-check"></i> Delivered</span>';
                            } else {
                                echo '<span class="status-badge">' . ucfirst($order['status']) . '</span>';
                            }
                            ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" class="empty-state">
                        <i class="fa-solid fa-box-open" style="font-size: 40px; margin-bottom: 10px;"></i><br>
                        No sales records found yet.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

</body>
</html>