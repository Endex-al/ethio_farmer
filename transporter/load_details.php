<?php
/**
 * Advanced Load Details & Professional Bidding Page
 * Layout: Split-view with Map-style route and submission form
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';

$database = new Database();
$conn = $database->getConnection();

// Auth Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'transporter') {
    header("Location: ../index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Validate 'id' is numeric for security
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Error: Invalid load request.");
}
$product_id = (int) $_GET['id'];

// Fetch transporter profile info for header
try {
    $u_stmt = $conn->prepare("SELECT fullname, profile_pic FROM users WHERE id = ?");
    $u_stmt->execute([$user_id]);
    $current_user = $u_stmt->fetch(PDO::FETCH_ASSOC);
    $profile_img = !empty($current_user['profile_pic']) ? '../upload/'.$current_user['profile_pic'] : 'https://ui-avatars.com/api/?name='.urlencode($current_user['fullname']).'&background=0f172a&color=fff';
} catch (PDOException $e) {
    die("System Error: " . $e->getMessage());
}

// Fetch order + product + destination details (supports trader or consumer destination)
try {
    $order = $conn->prepare("
        SELECT
            p.id as product_id,
            p.crop_name,
            p.location as origin,
            o.id as order_id,
            o.quantity as order_qty,
            o.created_at as order_date,
            o.status as order_status,
            u_farmer.fullname as farmer_name,
            u_farmer.phone as farmer_phone,
            u_trader.fullname as trader_name,
            u_trader.location as trader_location,
            u_trader.phone as trader_phone,
            u_consumer.fullname as consumer_name,
            u_consumer.location as consumer_location,
            u_consumer.phone as consumer_phone
        FROM orders o
        JOIN products p ON o.product_id = p.id
        JOIN users u_farmer ON p.farmer_id = u_farmer.id
        LEFT JOIN users u_trader ON o.trader_id = u_trader.id
        LEFT JOIN users u_consumer ON o.consumer_id = u_consumer.id
        WHERE p.id = :pid AND (o.status IS NULL OR o.status != 'delivered')
        ORDER BY o.id DESC
        LIMIT 1
    ");
    $order->execute(['pid' => $product_id]);
    $load = $order->fetch(PDO::FETCH_ASSOC);

    if (!$load) {
        die("Error: Shipment details not found.");
    }
} catch (PDOException $e) {
    die("System Error: " . $e->getMessage());
}

// Destination display logic
if (!empty($load['consumer_name'])) {
    $destination_to = "Consumer";
    $destination_name = $load['consumer_name'];
    $destination_location = $load['consumer_location'] ?? '-';
} elseif (!empty($load['trader_name'])) {
    $destination_to = "Trader";
    $destination_name = $load['trader_name'];
    $destination_location = $load['trader_location'] ?? '-';
} else {
    $destination_to = "Destination";
    $destination_name = "-";
    $destination_location = "-";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Load Details | Ethio-Logistics Professional</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --sidebar-width: 260px;
            --primary: #0f172a;
            --accent: #f59e0b;
            --bg: #f1f5f9;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: var(--bg);
            margin: 0;
            display: flex;
        }

        /* Standard Sidebar & Header */
        .sidebar { width: var(--sidebar-width); height: 100vh; background: var(--primary); position: fixed; color: white; }
        .top-header { 
            position: fixed; top: 0; right: 0; left: var(--sidebar-width); 
            height: 70px; background: white; border-bottom: 1px solid #e2e8f0; 
            display: flex; justify-content: space-between; align-items: center; padding: 0 40px; z-index: 100;
        }

        .main-content { margin-left: var(--sidebar-width); margin-top: 70px; padding: 40px; width: 100%; box-sizing: border-box; }

        /* Layout Grid */
        .details-container {
            display: grid;
            grid-template-columns: 1.5fr 1fr;
            gap: 30px;
            max-width: 1200px;
        }

        .info-card, .bid-card {
            background: white;
            border-radius: 24px;
            padding: 35px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.03);
        }

        .section-title { font-size: 1.2rem; font-weight: 700; color: var(--primary); margin-bottom: 25px; display: flex; align-items: center; gap: 10px; }
        
        /* Logistics Route UI */
        .route-visual { border-left: 2px dashed #cbd5e1; margin: 20px 0 20px 15px; padding-left: 30px; position: relative; }
        .route-point { margin-bottom: 30px; position: relative; }
        .route-point::before {
            content: ''; position: absolute; left: -36px; top: 5px; 
            width: 12px; height: 12px; border-radius: 50%; background: white; border: 3px solid #94a3b8;
        }
        .route-point.end::before { border-color: var(--accent); background: var(--accent); }

        .contact-box {
            background: #f8fafc;
            padding: 15px;
            border-radius: 12px;
            margin-top: 10px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        /* Form Styling */
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-weight: 600; font-size: 0.9rem; color: #475569; margin-bottom: 8px; }
        .form-group input, .form-group textarea {
            width: 100%; padding: 12px 15px; border-radius: 12px; border: 1px solid #e2e8f0; 
            font-family: inherit; font-size: 1rem; box-sizing: border-box;
        }
        .btn-submit {
            width: 100%; background: var(--primary); color: white; padding: 15px; 
            border: none; border-radius: 14px; font-weight: 700; font-size: 1rem; cursor: pointer; transition: 0.3s;
        }
        .btn-submit:hover { background: var(--accent); transform: translateY(-2px); }

        .weight-badge { background: #fff7ed; color: #c2410c; padding: 10px 20px; border-radius: 12px; font-weight: 800; font-size: 1.2rem; }
    </style>
</head>
<body>

    <aside class="sidebar">
        <div style="padding: 25px; font-weight: 800; color: var(--accent); border-bottom: 1px solid rgba(255,255,255,0.05);">ETHIO-TRANS</div>
    </aside>

    <header class="top-header">
        <div style="display: flex; align-items: center; gap: 12px;">
            <img src="<?php echo $profile_img; ?>" style="width: 40px; height: 40px; border-radius: 10px; object-fit: cover;">
            <span style="font-weight: 700;"><?php echo htmlspecialchars($current_user['fullname']); ?></span>
        </div>
        <a href="../logout.php" style="color: #ef4444; text-decoration: none; font-weight: 700;">Logout</a>
    </header>

    <main class="main-content">
        <div class="details-container">
            <div class="info-card">
                <div class="section-title"><i class="fas fa-box-open"></i> Shipment Details</div>
                
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
                    <h1 style="margin: 0; font-size: 2rem; color: var(--primary);"><?php echo htmlspecialchars($load['crop_name']); ?></h1>
                    <div class="weight-badge"><?php echo number_format($load['order_qty']); ?> KG</div>
                </div>

                <div class="route-visual">
                    <div class="route-point">
                        <span style="color: #94a3b8; font-size: 0.75rem; text-transform: uppercase;">Pickup From (Farmer)</span>
                        <div style="font-weight: 700; font-size: 1.1rem;"><?php echo htmlspecialchars($load['origin']); ?></div>
                        <div class="contact-box">
                            <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($load['farmer_name']); ?></span>
                            <a href="tel:<?php echo $load['farmer_phone']; ?>" style="color: var(--primary); font-weight: 700; text-decoration: none;">
                                <i class="fas fa-phone-alt"></i> <?php echo htmlspecialchars($load['farmer_phone']); ?>
                            </a>
                        </div>
                    </div>

                    <div class="route-point end">
                        <span style="color: #94a3b8; font-size: 0.75rem; text-transform: uppercase;">Deliver To (<?php echo htmlspecialchars($destination_to); ?>)</span>
                        <div style="font-weight: 700; font-size: 1.1rem;"><?php echo htmlspecialchars($destination_location); ?></div>
                        <div class="contact-box">
                            <span>
                                <i class="fas fa-location-dot"></i>
                                <?php echo htmlspecialchars($destination_name); ?>
                            </span>
                        </div>
                    </div>
                </div>

                <p style="color: #64748b; font-size: 0.9rem; margin-top: 30px;">
                    <i class="far fa-clock"></i> Order placed on: <?php echo date('F d, Y', strtotime($load['order_date'])); ?>
                </p>
            </div>

            <div class="bid-card">
                <div class="section-title"><i class="fas fa-hand-holding-usd"></i> Your Transport Offer</div>
                <form action="submit_bid.php" method="POST">
                    <input type="hidden" name="product_id" value="<?php echo $load['product_id']; ?>">
                    <input type="hidden" name="order_id" value="<?php echo $load['order_id']; ?>">

                    <div class="form-group">
                        <label>Total Delivery Price (ETB)</label>
                        <input type="number" name="bid_amount" placeholder="Ex: 5500" required min="10">
                    </div>

                    <div class="form-group">
                        <label>Expected Delivery Date</label>
                        <input type="date" name="delivery_date" required min="<?php echo date('Y-m-d'); ?>">
                    </div>

                    <div class="form-group">
                        <label>Vehicle/Notes (Optional)</label>
                        <textarea name="notes" rows="3" placeholder="I have a 5-ton truck..."></textarea>
                    </div>

                    <button type="submit" class="btn-submit">Submit Bid to Trader</button>
                    <p style="text-align: center; color: #94a3b8; font-size: 0.8rem; margin-top: 15px;">
                        The trader will review your offer and notify you.
                    </p>
                </form>
            </div>
        </div>
    </main>
</body>
</html>