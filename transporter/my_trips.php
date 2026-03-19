<?php
/**
 * My Active Trips - Transporter Subsystem
 * Logic: Updated to be more flexible with status naming conventions.
 */

if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';

// 1. Auth Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'transporter') {
    header("Location: ../index.php");
    exit();
}

$database = new Database();
$conn = $database->getConnection();
$transporter_id = $_SESSION['user_id'];

// 2. Fetch Active Trips
try {
    // We use LOWER() to make the status comparison case-insensitive
    $sql = "SELECT b.id as bid_id, b.bid_amount, b.delivery_date, b.status as bid_status,
               p.id as product_id, p.crop_name, p.location as origin, LOWER(p.transport_status) as transport_status,
               u_trader.fullname as trader_name, u_trader.location as destination
        FROM bids b
        JOIN products p ON b.product_id = p.id
        JOIN orders o ON p.id = o.product_id
        JOIN users u_trader ON o.trader_id = u_trader.id
        WHERE b.transporter_id = :tid 
        AND b.status = 'accepted' 
        AND (p.transport_status IS NULL OR p.transport_status != 'delivered')
        ORDER BY b.created_at DESC";
            
    $stmt = $conn->prepare($sql);
    $stmt->execute(['tid' => $transporter_id]);
    $trips = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Database Error: " . $e->getMessage());
    $trips = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Active Trips | Ethio-Farmer</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary: #f59e0b; --success: #10b981; --blue: #3b82f6; --dark: #1e293b; --bg: #f8fafc; }
        body { font-family: 'Segoe UI', Tahoma, sans-serif; background: var(--bg); margin: 0; padding: 20px; }
        .container { max-width: 1000px; margin: 0 auto; }
        
        .header-section { margin-bottom: 30px; border-bottom: 2px solid #e2e8f0; padding-bottom: 10px; }
        .trip-card {
            background: white; border-radius: 16px; padding: 25px; margin-bottom: 20px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
            display: grid; grid-template-columns: 1.5fr 1fr 1fr; align-items: center; gap: 20px;
            border-left: 6px solid var(--primary);
        }

        .location-step { display: flex; align-items: flex-start; gap: 10px; margin-bottom: 8px; }
        .location-step i { color: var(--primary); width: 20px; margin-top: 4px; }
        .location-label { font-size: 0.75rem; color: #64748b; text-transform: uppercase; display: block; }
        .location-name { font-weight: 600; color: var(--dark); }

        .trip-stats { text-align: center; }
        .status-badge {
            display: inline-block; padding: 6px 14px; border-radius: 20px; font-size: 0.75rem;
            font-weight: 700; text-transform: uppercase; margin-top: 8px;
        }
        .bg-waiting { background: #fef3c7; color: #92400e; }
        .bg-route { background: #dbeafe; color: #1e40af; }

        .btn {
            padding: 12px 20px; border-radius: 12px; text-decoration: none; font-weight: 700;
            display: inline-flex; align-items: center; gap: 10px; transition: 0.3s; border: none; cursor: pointer;
        }
        .btn-pickup { background: var(--blue); color: white; }
        .btn-deliver { background: var(--success); color: white; }
        .btn:hover { transform: translateY(-2px); opacity: 0.9; }

        @media (max-width: 850px) { .trip-card { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<div class="container">
    <div class="header-section">
        <a href="dashboard.php" style="text-decoration:none; color:var(--blue); font-weight:600;"><i class="fas fa-arrow-left"></i> Dashboard</a>
        <h2><i class="fas fa-truck-fast"></i> My Active Trips</h2>
    </div>

    <?php if(isset($_GET['status']) && $_GET['status'] == 'success'): ?>
        <div style="background: #dcfce7; color: #166534; padding: 15px; border-radius: 10px; margin-bottom: 20px;">
            <i class="fas fa-check-circle"></i> Update successful!
        </div>
    <?php endif; ?>

    <?php if (!empty($trips)): ?>
        <?php foreach ($trips as $t): 
            // Normalize status for comparison
            $current_status = strtolower(trim($t['transport_status']));
            $isOnRoute = ($current_status === 'on-route' || $current_status === 'on route');
        ?>
            <div class="trip-card">
                <div class="route-info">
                    <div class="location-step">
                        <i class="fas fa-warehouse"></i>
                        <div>
                            <span class="location-label">Pickup (Farmer)</span>
                            <span class="location-name"><?php echo htmlspecialchars($t['origin']); ?></span>
                        </div>
                    </div>
                    <div class="location-step">
                        <i class="fas fa-location-dot"></i>
                        <div>
                            <span class="location-label">Destination (Trader: <?php echo htmlspecialchars($t['trader_name']); ?>)</span>
                            <span class="location-name"><?php echo htmlspecialchars($t['destination']); ?></span>
                        </div>
                    </div>
                </div>

                <div class="trip-stats">
                    <div style="font-size: 1.3rem; font-weight: 800;"><?php echo number_format($t['bid_amount'], 2); ?> ETB</div>
                    <div class="status-badge <?php echo $isOnRoute ? 'bg-route' : 'bg-waiting'; ?>">
                        <i class="fas <?php echo $isOnRoute ? 'fa-truck-fast' : 'fa-clock'; ?>"></i>
                        <?php echo $isOnRoute ? 'On Route' : 'Awaiting Pickup'; ?>
                    </div>
                </div>

                <div class="actions" style="text-align: right;">
                    <?php if (!$isOnRoute): ?>
                        <a href="update_trip.php?action=pickup&bid_id=<?php echo $t['bid_id']; ?>" 
                           class="btn btn-pickup" onclick="return confirm('Confirm Pickup?')">
                           <i class="fas fa-box"></i> Confirm Pickup
                        </a>
                    <?php else: ?>
                        <a href="update_trip.php?action=deliver&bid_id=<?php echo $t['bid_id']; ?>" 
                           class="btn btn-deliver" onclick="return confirm('Confirm Delivery?')">
                           <i class="fas fa-check-double"></i> Complete Delivery
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div style="text-align: center; padding: 50px;">
            <i class="fas fa-box-open" style="font-size: 4rem; color: #cbd5e1;"></i>
            <p style="color: #94a3b8; margin-top: 15px;">No active trips at the moment.</p>
        </div>
    <?php endif; ?>
</div>

</body>
</html>