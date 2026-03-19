<?php
/**
 * Pickup Details & Farmer Contact Coordination
 * This page allows the transporter to see where to pick up the load,
 * call the farmer, and start the journey.
 */

if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';

// 1. Session & Security Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'transporter') {
    header("Location: ../index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$database = new Database();
$db = $database->getConnection();

// 2. Validate bid_id from URL
if (!isset($_GET['bid_id']) || empty($_GET['bid_id'])) {
    echo "<div style='text-align:center; padding:50px; font-family:sans-serif;'>
            <i class='fa fa-exclamation-triangle' style='font-size:48px; color:#f59e0b;'></i>
            <h2>No Trip Selected</h2>
            <p>Please access this page via your messages or active trips dashboard.</p>
            <a href='messages.php' style='color:#0f172a; font-weight:bold;'>Go to Messages</a>
          </div>";
    exit();
}

$bid_id = (int)$_GET['bid_id'];

// 3. Fetch Trip, Product, and Farmer details
$sql = "SELECT b.id as bid_id, b.status as bid_status, b.bid_amount,
               p.crop_name, p.quantity, p.location as pickup_loc, p.description,
               u.id as farmer_id, u.fullname as farmer_name, u.phone as farmer_phone
        FROM bids b
        JOIN products p ON b.product_id = p.id
        JOIN users u ON p.farmer_id = u.id
        WHERE b.id = :bid AND b.transporter_id = :tid";

$stmt = $db->prepare($sql);
$stmt->execute(['bid' => $bid_id, 'tid' => $user_id]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);

// If no data found or bid doesn't belong to this transporter
if (!$data) {
    echo "<div style='text-align:center; padding:50px;'><h2>Access Denied or Trip Not Found</h2><a href='dashboard.php'>Back</a></div>";
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pickup Coordination | Ethio-Trans</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root { --primary: #0f172a; --accent: #10b981; --warning: #f59e0b; }
        body { font-family: 'Inter', sans-serif; background: #f1f5f9; margin: 0; padding: 20px; color: #1e293b; }
        .container { max-width: 600px; margin: 0 auto; }
        
        .card { background: white; border-radius: 24px; overflow: hidden; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1); }
        .header { background: var(--primary); padding: 40px 20px; text-align: center; color: white; }
        
        .farmer-info { text-align: center; padding: 20px; margin-top: -50px; }
        .farmer-img { width: 90px; height: 90px; border-radius: 50%; border: 5px solid white; background: #e2e8f0; }
        
        .details-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; padding: 20px; }
        .info-box { background: #f8fafc; padding: 15px; border-radius: 15px; border: 1px solid #e2e8f0; }
        .label { display: block; font-size: 11px; color: #94a3b8; text-transform: uppercase; font-weight: 800; margin-bottom: 5px; }
        .value { font-weight: 700; color: var(--primary); }

        .action-area { padding: 20px; display: flex; flex-direction: column; gap: 12px; }
        .btn { padding: 18px; border-radius: 15px; text-decoration: none; font-weight: 700; text-align: center; display: flex; align-items: center; justify-content: center; gap: 10px; border: none; cursor: pointer; transition: 0.3s; }
        
        .btn-call { background: var(--accent); color: white; }
        .btn-chat { background: #3b82f6; color: white; }
        .btn-confirm { background: var(--primary); color: white; margin-top: 10px; font-size: 1.1rem; }
        .btn-confirm:disabled { background: #cbd5e1; cursor: not-allowed; }

        .status-tag { display: inline-block; padding: 5px 15px; border-radius: 20px; font-size: 12px; font-weight: 700; margin-bottom: 10px; }
        .status-accepted { background: #dcfce7; color: #15803d; }
        .status-on_route { background: #fef9c3; color: #854d0e; }
    </style>
</head>
<body>

<div class="container">
    <a href="messages.php?user=<?php echo $data['farmer_id']; ?>" style="text-decoration:none; color:#64748b; font-size:14px;">
        <i class="fa fa-arrow-left"></i> Back to Chat
    </a>

    <div class="card" style="margin-top:20px;">
        <div class="header">
            <div class="status-tag <?php echo 'status-'.$data['bid_status']; ?>">
                Status: <?php echo strtoupper(str_replace('_', ' ', $data['bid_status'])); ?>
            </div>
            <h2 style="margin:0;">Ready for Pickup</h2>
        </div>

        <div class="farmer-info">
            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($data['farmer_name']); ?>&background=random" class="farmer-img">
            <h3 style="margin: 10px 0;"><?php echo htmlspecialchars($data['farmer_name']); ?></h3>
            <p style="color: #64748b; margin: 0;"><i class="fa fa-map-marker-alt"></i> <?php echo htmlspecialchars($data['pickup_loc']); ?></p>
        </div>

        <div class="details-grid">
            <div class="info-box">
                <span class="label">Product</span>
                <span class="value"><?php echo htmlspecialchars($data['crop_name']); ?></span>
            </div>
            <div class="info-box">
                <span class="label">Quantity</span>
                <span class="value"><?php echo htmlspecialchars($data['quantity']); ?></span>
            </div>
            <div class="info-box" style="grid-column: span 2;">
                <span class="label">Farmer's Instructions</span>
                <span class="value" style="font-weight: 400;"><?php echo htmlspecialchars($data['description'] ?: 'No specific instructions provided.'); ?></span>
            </div>
        </div>

        <div class="action-area">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                <a href="tel:<?php echo $data['farmer_phone']; ?>" class="btn btn-call">
                    <i class="fa fa-phone"></i> Call Farmer
                </a>
                
                <a href="messages.php?user=<?php echo $data['farmer_id']; ?>" class="btn btn-chat">
                    <i class="fa fa-comment-dots"></i> Message
                </a>
            </div>

            <?php if($data['bid_status'] == 'accepted'): ?>
                <a href="my_trips.php?action=pickup&bid_id=<?php echo $data['bid_id']; ?>" 
                   class="btn btn-confirm" 
                   onclick="return confirm('Have you loaded the products? This will notify the trader that you are ON THE WAY.')">
                    <i class="fa fa-truck-loading"></i> CONFIRM PICKUP
                </a>
            <?php else: ?>
                <button class="btn btn-confirm" disabled>
                    <i class="fa fa-check-circle"></i> ALREADY ON ROUTE
                </button>
            <?php endif; ?>
        </div>
    </div>

    <p style="text-align:center; color:#94a3b8; font-size:12px; margin-top:20px;">
        Trip ID: #ETH-<?php echo $data['bid_id']; ?> | Payment: <?php echo number_format($data['bid_amount']); ?> ETB
    </p>
</div>

</body>
</html>