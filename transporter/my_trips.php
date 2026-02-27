<?php
/**
 * My Active Trips - Transporter Subsystem
 * Shows shipments where the bid was accepted and are in progress.
 */
session_start();
require_once '../db/Database.php';

$database = new Database();
$db = $database->getConnection();

// Auth Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'transporter') {
    header("Location: ../index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch Active Trips (Accepted Bids)
try {
    $query = "SELECT b.id as bid_id, b.bid_amount, p.crop_name, p.quantity, p.location, 
                     u.fullname as farmer_name, u.phone as farmer_phone
              FROM bids b
              JOIN products p ON b.product_id = p.id
              JOIN users u ON p.farmer_id = u.id
              WHERE b.transporter_id = :tid AND b.status = 'accepted'";
    
    $stmt = $db->prepare($query);
    $stmt->execute(['tid' => $user_id]);
    $active_trips = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Active Trips | Ethio-Farmer</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary: #f59e0b; --dark: #1e293b; --bg: #f1f5f9; }
        body { font-family: 'Inter', sans-serif; background: var(--bg); margin: 0; display: flex; }
        
        /* Sidebar (Same as Dashboard for consistency) */
        .sidebar { width: 260px; height: 100vh; background: var(--dark); color: white; position: fixed; }
        .sidebar h2 { padding: 20px; color: var(--primary); text-align: center; border-bottom: 1px solid #334155; }
        .nav-links { list-style: none; padding: 0; }
        .nav-links a { text-decoration: none; color: #cbd5e1; display: block; padding: 15px 25px; transition: 0.3s; }
        .nav-links a:hover, .nav-links a.active { background: var(--primary); color: var(--dark); font-weight: bold; }

        .content { margin-left: 260px; width: 100%; padding: 40px; }
        .trip-card { background: white; border-radius: 15px; padding: 20px; margin-bottom: 20px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); display: flex; justify-content: space-between; align-items: center; border-left: 5px solid #3b82f6; }
        .info h3 { margin: 0 0 10px 0; color: #0f172a; }
        .info p { margin: 5px 0; color: #64748b; font-size: 0.9rem; }
        .status-badge { background: #dbeafe; color: #1e40af; padding: 5px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: bold; }
        .btn-deliver { background: #10b981; color: white; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-weight: bold; }
        .btn-deliver:hover { background: #059669; }
    </style>
</head>
<body>

    <nav class="sidebar">
        <h2>ETHIO-FARM</h2>
        <ul class="nav-links">
            <a href="dashboard.php"><li><i class="fas fa-chart-pie"></i> Dashboard</li></a>
            <a href="available_loads.php"><li><i class="fas fa-truck-loading"></i> Available Loads</li></a>
            <a href="my_trips.php" class="active"><li><i class="fas fa-route"></i> My Active Trips</li></a>
            <a href="history.php"><li><i class="fas fa-history"></i> Delivery History</li></a>
            <a href="messages.php?receiver_id=<?php echo $trip['trader_id']; ?>" 
   style="display:inline-block; margin-bottom:10px; padding:8px 12px; background:#3498db; color:white; border-radius:5px; text-decoration:none;">
   <i class="fas fa-envelope"></i> Message Trader
</a>
            <a href="earnings.php"><li><i class="fas fa-wallet"></i> My Earnings</li></a>
        </ul>
    </nav>

    <main class="content">
        <header style="margin-bottom: 30px;">
            <h1><i class="fas fa-road" style="color: #3b82f6;"></i> My Active Trips</h1>
            <p>You have <strong><?php echo count($active_trips); ?></strong> shipments currently in progress.</p>
        </header>

        <?php if ($active_trips): ?>
            <?php foreach ($active_trips as $trip): ?>
                <div class="trip-card">
                    <div class="info">
                        <h3><?php echo htmlspecialchars($trip['crop_name']); ?> (<?php echo $trip['quantity']; ?> KG)</h3>
                        <p><i class="fas fa-map-marker-alt"></i> <strong>Pickup:</strong> <?php echo htmlspecialchars($trip['location']); ?></p>
                        <p><i class="fas fa-user"></i> <strong>Farmer:</strong> <?php echo htmlspecialchars($trip['farmer_name']); ?> | <i class="fas fa-phone"></i> <?php echo htmlspecialchars($trip['farmer_phone']); ?></p>
                        <p><i class="fas fa-money-bill-wave"></i> <strong>Earnings:</strong> <?php echo number_format($trip['bid_amount'], 2); ?> ETB</p>
                    </div>
                    <div style="text-align: right;">
                        <div class="status-badge" style="margin-bottom: 15px;">IN TRANSIT</div>
                        <form action="complete_delivery.php" method="POST">
                            <input type="hidden" name="bid_id" value="<?php echo $trip['bid_id']; ?>">
                            <button type="submit" class="btn-deliver">Mark as Delivered</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div style="text-align: center; padding: 100px; background: white; border-radius: 20px;">
                <i class="fas fa-truck-pickup" style="font-size: 4rem; color: #cbd5e1; margin-bottom: 20px;"></i>
                <h2 style="color: #94a3b8;">No active trips found.</h2>
                <p style="color: #94a3b8;">Go to 'Available Loads' to find and bid on new shipments.</p>
                <a href="dashboard.php" style="color: var(--primary); font-weight: bold; text-decoration: none;">Back to Dashboard</a>
            </div>
        <?php endif; ?>
    </main>

</body>
</html>