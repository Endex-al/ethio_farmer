<?php
/**
 * Trader's Sales Orders - Shows orders from consumers who bought trader's products
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';

// Access Control
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'trader') {
    header("Location: ../index.php");
    exit();
}

$database = new Database();
$conn = $database->getConnection();
$trader_id = $_SESSION['user_id'];
$lang = $_SESSION['lang'] ?? 'am';

// Translations
$txt = [
    'en' => [
        'title' => 'My Sales Orders',
        'subtitle' => 'Orders from consumers who bought your products',
        'col_id' => 'Order ID',
        'col_product' => 'Product Info',
        'col_buyer' => 'Buyer (Consumer)',
        'col_qty' => 'Quantity',
        'col_total' => 'Total Revenue',
        'col_status' => 'Delivery Status',
        'finding' => 'Finding Transport',
        'in_progress' => 'In Transit',
        'delivered' => 'Delivered',
        'no_orders' => 'No sales orders yet.'
    ],
    'am' => [
        'title' => 'የእኔ ሽያጭ ትዕዛዞች',
        'subtitle' => 'ምርቶችዎን ገዛው ደንበኞች ከሚያቀርቡት ትዕዛዞች',
        'col_id' => 'ትዕዛዝ ID',
        'col_product' => 'ምርት መረጃ',
        'col_buyer' => 'ገዢ (ደንበኛ)',
        'col_qty' => 'ብዛት',
        'col_total' => 'ጠቅላላ ገቢ',
        'col_status' => 'ማድረሻ ሁኔታ',
        'finding' => 'ትራንስፖርት ይፈልጋል',
        'in_progress' => 'በመንገድ ላይ',
        'delivered' => 'ደርሷል',
        'no_orders' => 'ምንም ሽያጭ ትዕዛዝ የለም።'
    ]
];

// Mark orders as read
try {
    $update_notify = "UPDATE orders o 
                      JOIN products p ON o.product_id = p.id 
                      SET o.is_read = 1 
                      WHERE p.trader_id = :tid AND o.is_read = 0";
    
    $notif_stmt = $conn->prepare($update_notify);
    $notif_stmt->execute(['tid' => $trader_id]);
} catch (PDOException $e) {
    // Fail silently
}

// Fetch orders where trader is the seller (product owner) and buyer_type is 'consumer'
try {
    $sql = "SELECT o.*, p.crop_name, u.fullname as consumer_name, u.phone as consumer_phone,
                   b.status as bid_status, t.fullname as transporter_name
            FROM orders o 
            JOIN products p ON o.product_id = p.id 
            JOIN users u ON o.buyer_id = u.id 
            LEFT JOIN bids b ON o.product_id = b.product_id AND b.status IN ('accepted', 'completed')
            LEFT JOIN users t ON b.transporter_id = t.id
            WHERE p.trader_id = :tid AND o.buyer_type = 'consumer'
            ORDER BY o.created_at DESC";
            
    $stmt = $conn->prepare($sql);
    $stmt->execute(['tid' => $trader_id]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $orders = [];
    $error = $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $txt[$lang]['title']; ?> | EthioFarmer</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root {
            --primary: #10b981;
            --dark: #0f172a;
        }
        body { 
            font-family: 'Segoe UI', Tahoma, sans-serif; 
            background: #f1f5f9; 
            padding: 30px; 
            margin: 0;
        }
        .container { 
            max-width: 1200px; 
            margin: 0 auto; 
            background: white; 
            padding: 30px; 
            border-radius: 15px; 
            box-shadow: 0 4px 6px rgba(0,0,0,0.05); 
        }
        
        .header { 
            margin-bottom: 30px; 
        }
        h1 { 
            color: var(--dark); 
            font-size: 28px; 
            margin: 0; 
        }
        .subtitle { 
            color: #94a3b8; 
            font-size: 14px; 
            margin-top: 5px;
        }
        
        table { 
            width: 100%; 
            border-collapse: collapse; 
        }
        th { 
            text-align: left; 
            padding: 15px; 
            background: #f8fafc; 
            color: #64748b; 
            font-weight: 600; 
            border-bottom: 2px solid #e2e8f0; 
            font-size: 13px;
            text-transform: uppercase;
        }
        td { 
            padding: 15px; 
            border-bottom: 1px solid #f1f5f9; 
            color: #334155; 
        }
        
        .status-badge { 
            padding: 6px 14px; 
            border-radius: 50px; 
            font-size: 12px; 
            font-weight: bold; 
            display: inline-flex; 
            align-items: center; 
            gap: 5px; 
        }
        
        .status-finding { 
            background: #fef3c7; 
            color: #92400e; 
            border: 1px solid #fcd34d; 
        }
        .status-inprogress { 
            background: #dbeafe; 
            color: #1e40af; 
            border: 1px solid #93c5fd; 
        }
        .status-delivered { 
            background: #dcfce7; 
            color: #166534; 
            border: 1px solid #86efac; 
        }

        .product-info { 
            font-weight: 600; 
            color: var(--dark);
        }
        .product-info small { 
            display: block;
            color: #64748b; 
            font-size: 12px; 
            margin-top: 3px;
        }
        
        .consumer-info { 
            font-weight: 600;
        }
        .consumer-info small { 
            display: block;
            color: #64748b; 
            font-size: 12px; 
            margin-top: 3px;
        }

        .empty-state { 
            text-align: center; 
            padding: 80px 20px; 
            color: #94a3b8; 
        }
        .empty-state i { 
            font-size: 60px; 
            color: #cbd5e1; 
            margin-bottom: 20px;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1><i class="fa-solid fa-bag-shopping"></i> <?php echo $txt[$lang]['title']; ?></h1>
        <p class="subtitle"><?php echo $txt[$lang]['subtitle']; ?></p>
    </div>

    <table>
        <thead>
            <tr>
                <th><?php echo $txt[$lang]['col_id']; ?></th>
                <th><?php echo $txt[$lang]['col_product']; ?></th>
                <th><?php echo $txt[$lang]['col_buyer']; ?></th>
                <th><?php echo $txt[$lang]['col_qty']; ?></th>
                <th><?php echo $txt[$lang]['col_total']; ?></th>
                <th><?php echo $txt[$lang]['col_status']; ?></th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($orders)): ?>
                <?php foreach ($orders as $order): ?>
                    <?php 
                        $raw_status = strtolower(trim($order['status']));
                        if ($raw_status === 'pending' || $raw_status === 'finding transport') {
                            $status_class = 'status-finding';
                            $status_text = $txt[$lang]['finding'];
                            $status_icon = 'fa-magnifying-glass';
                        } elseif ($raw_status === 'in progress' || $raw_status === 'in_progress') {
                            $status_class = 'status-inprogress';
                            $status_text = $txt[$lang]['in_progress'];
                            $status_icon = 'fa-truck-ramp-box';
                        } elseif ($raw_status === 'delivered') {
                            $status_class = 'status-delivered';
                            $status_text = $txt[$lang]['delivered'];
                            $status_icon = 'fa-house-circle-check';
                        } else {
                            $status_class = 'status-finding';
                            $status_text = ucfirst($order['status']);
                            $status_icon = 'fa-clock';
                        }
                    ?>
                    <tr>
                        <td>#<?php echo $order['id']; ?></td>
                        <td>
                            <div class="product-info">
                                <?php echo htmlspecialchars($order['crop_name']); ?>
                                <small><?php echo $order['quantity']; ?> KG</small>
                            </div>
                        </td>
                        <td>
                            <div class="consumer-info">
                                <?php echo htmlspecialchars($order['consumer_name']); ?>
                                <small><i class="fa-solid fa-phone"></i> <?php echo $order['consumer_phone']; ?></small>
                            </div>
                        </td>
                        <td><?php echo $order['quantity']; ?> KG</td>
                        <td style="font-weight: bold; color: var(--dark);">
                            <?php echo number_format($order['total_price'], 2); ?> ETB
                        </td>
                        <td>
                            <span class="status-badge <?php echo $status_class; ?>">
                                <i class="fa-solid <?php echo $status_icon; ?>"></i> 
                                <?php echo $status_text; ?>
                            </span>
                            <?php if (!empty($order['transporter_name'])): ?>
                                <div style="font-size: 11px; color: #64748b; margin-top: 5px;">
                                    <i class="fa-solid fa-truck"></i> <?php echo htmlspecialchars($order['transporter_name']); ?>
                                </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" class="empty-state">
                        <i class="fa-solid fa-box-open"></i>
                        <p><?php echo $txt[$lang]['no_orders']; ?></p>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

</body>
</html>
