<?php
/**
 * Shipment Tracking Page for Traders
 * Shows status for all orders including Pending.
 * Path: trader/track_shipment.php
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';

$database = new Database();
$db = $database->getConnection();

$order_id = $_GET['id'] ?? 0;
$lang = $_SESSION['lang'] ?? 'am';

// Fetch order and shipment info (using LEFT JOIN to avoid errors if driver not assigned)
try {
    $query = "SELECT o.*, p.crop_name, u.fullname as driver_name, u.phone as driver_phone,
              s.pickup_location, s.delivery_location, 
              COALESCE(s.status, 'Pending') as shipment_status
              FROM orders o
              JOIN products p ON o.product_id = p.id
              LEFT JOIN shipments s ON o.id = s.order_id
              LEFT JOIN transport_bids tb ON o.id = tb.order_id AND tb.status = 'Accepted'
              LEFT JOIN users u ON tb.driver_id = u.id
              WHERE o.id = :oid";

    $stmt = $db->prepare($query);
    $stmt->execute(['oid' => $order_id]);
    $shipment = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Database Error: Please ensure 'shipments' and 'transport_bids' tables are created.";
    exit();
}

if (!$shipment) { echo "Shipment details not found."; exit(); }

// Stages setup
$stages = ['Pending', 'Picked Up', 'On the Way', 'Arrived', 'Delivered'];
$current_status = $shipment['shipment_status'];
$current_stage_index = array_search($current_status, $stages);
if ($current_stage_index === false) $current_stage_index = 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Track Shipment | EthioFarmer</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        :root { --primary: #10b981; --secondary: #1e293b; --bg: #f8fafc; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg); margin: 0; display: flex; }
        .main-content { flex: 1; margin-left: 260px; padding: 40px; }
        
        .track-container { background: white; padding: 40px; border-radius: 24px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); }
        
        /* Stepper Logic */
        .stepper { display: flex; justify-content: space-between; position: relative; margin-bottom: 50px; padding: 0 20px; }
        .stepper::before { content: ''; position: absolute; top: 25px; left: 0; width: 100%; height: 4px; background: #e2e8f0; z-index: 1; }
        .step-progress { position: absolute; top: 25px; left: 0; height: 4px; background: var(--primary); z-index: 2; transition: 0.5s; width: <?php echo ($current_stage_index / (count($stages)-1)) * 100; ?>%; }
        
        .step { position: relative; z-index: 3; text-align: center; }
        .step-icon { width: 50px; height: 50px; background: white; border: 4px solid #e2e8f0; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 10px; }
        .step.active .step-icon { border-color: var(--primary); color: var(--primary); transform: scale(1.1); }
        .step.completed .step-icon { background: var(--primary); border-color: var(--primary); color: white; }
        .step-label { font-size: 11px; font-weight: 700; color: #64748b; }
        
        .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-top: 30px; }
        .detail-card { background: #f8fafc; padding: 25px; border-radius: 20px; border: 1px solid #f1f5f9; }
        .status-msg { padding: 15px; border-radius: 12px; background: #fff7ed; color: #c2410c; font-weight: 600; margin-bottom: 20px; text-align: center; }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <h2 style="font-weight: 800; color: var(--secondary);">
            <i class="fa-solid fa-route" style="color: var(--primary);"></i> 
            <?php echo ($lang == 'am') ? 'የትዕዛዝ መከታተያ' : 'Shipment Tracking'; ?> #<?php echo $order_id; ?>
        </h2>

        <div class="track-container">
            <?php if($current_status == 'Pending'): ?>
                <div class="status-msg">
                    <i class="fa-solid fa-clock"></i> <?php echo ($lang == 'am') ? 'ትዕዛዙ ገና አልተጫነም (Pending)። አሽከርካሪ ሲመደብ እዚህ መከታተል ይችላሉ።' : 'Order is currently Pending. Tracking will start once a driver is assigned.'; ?>
                </div>
            <?php endif; ?>

            <div class="stepper">
                <div class="step-progress"></div>
                <?php foreach ($stages as $index => $stage): 
                    $class = ($index < $current_stage_index) ? 'completed' : (($index == $current_stage_index) ? 'active' : '');
                ?>
                <div class="step <?php echo $class; ?>">
                    <div class="step-icon">
                        <i class="fa-solid <?php 
                            echo $stage == 'Pending' ? 'fa-hourglass' : 
                                ($stage == 'Picked Up' ? 'fa-box' : 
                                ($stage == 'On the Way' ? 'fa-truck-fast' : 
                                ($stage == 'Arrived' ? 'fa-location-dot' : 'fa-house-circle-check'))); 
                        ?>"></i>
                    </div>
                    <div class="step-label"><?php echo $stage; ?></div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="info-grid">
                <div class="detail-card">
                    <h4 style="margin-top:0;"><i class="fa-solid fa-box-open"></i> Item Details</h4>
                    <p><strong>Crop Name:</strong> <?php echo htmlspecialchars($shipment['crop_name']); ?></p>
                    <p><strong>Quantity:</strong> <?php echo $shipment['quantity']; ?> KG</p>
                    <p><strong>Total Price:</strong> <?php echo number_format($shipment['total_price'], 2); ?> ETB</p>
                </div>

                <div class="detail-card">
                    <h4 style="margin-top:0;"><i class="fa-solid fa-truck"></i> Transport Info</h4>
                    <p><strong>Driver:</strong> <?php echo $shipment['driver_name'] ?: 'Searching for driver...'; ?></p>
                    <p><strong>Driver Phone:</strong> <?php echo $shipment['driver_phone'] ?: 'N/A'; ?></p>
                    <p><strong>Status:</strong> <span style="color: var(--primary); font-weight: 700;"><?php echo $current_status; ?></span></p>
                </div>
            </div>
            
            <a href="my_orders.php" style="display:inline-block; margin-top:20px; text-decoration:none; color: var(--primary); font-weight:700;">
                <i class="fa-solid fa-arrow-left"></i> Back to My Orders
            </a>
        </div>
    </div>
</body>
</html>