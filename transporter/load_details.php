<?php
/**
 * Load Details - Ethio-Farmer System
 * Allows transporters to view shipment details and submit a bid.
 */
session_start();
require_once '../db/Database.php';

$database = new Database();
$db = $database->getConnection();

// Access Control
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'transporter') {
    header("Location: ../index.php");
    exit();
}

// Get Product ID from URL
if (!isset($_GET['id'])) {
    header("Location: dashboard.php");
    exit();
}

$product_id = $_GET['id'];

// Fetch specific product and farmer details
try {
    $query = "SELECT p.*, u.fullname as farmer_name, u.phone as farmer_phone 
              FROM products p 
              JOIN users u ON p.farmer_id = u.id 
              WHERE p.id = :pid";
    $stmt = $db->prepare($query);
    $stmt->execute(['pid' => $product_id]);
    $load = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$load) {
        die("Shipment not found.");
    }
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Load Details | Ethio-Logistics</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f1f5f9; padding: 40px; }
        .details-container { max-width: 800px; background: white; margin: auto; padding: 30px; border-radius: 15px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); }
        .header { border-bottom: 2px solid #f1f5f9; padding-bottom: 20px; margin-bottom: 20px; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .info-box { background: #f8fafc; padding: 15px; border-radius: 10px; }
        .info-box label { color: #64748b; font-size: 0.8rem; display: block; margin-bottom: 5px; }
        .info-box span { font-weight: bold; color: #1e293b; }
        .bid-section { margin-top: 30px; padding-top: 20px; border-top: 2px solid #f1f5f9; }
        input[type="number"] { width: 100%; padding: 12px; border: 2px solid #e2e8f0; border-radius: 8px; margin-top: 10px; box-sizing: border-box; }
        .btn-submit { background: #0f172a; color: white; border: none; padding: 15px 30px; border-radius: 8px; cursor: pointer; width: 100%; margin-top: 15px; font-weight: bold; }
        .btn-submit:hover { background: #1e293b; }
    </style>
</head>
<body>

<div class="details-container">
    <div class="header">
        <a href="dashboard.php" style="text-decoration: none; color: #64748b;"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
        <h2 style="margin-top: 15px; color: #0f172a;"><i class="fas fa-truck-loading"></i> Shipment Details</h2>
    </div>

    <div class="grid">
        <div class="info-box">
            <label>PRODUCT NAME</label>
            <span><?php echo htmlspecialchars($load['crop_name']); ?></span>
        </div>
        <div class="info-box">
            <label>TOTAL WEIGHT</label>
            <span><?php echo number_format($load['quantity']); ?> KG</span>
        </div>
        <div class="info-box">
            <label>PICKUP LOCATION</label>
            <span><i class="fas fa-map-marker-alt" style="color:#ef4444;"></i> <?php echo htmlspecialchars($load['location']); ?></span>
        </div>
        <div class="info-box">
            <label>FARMER NAME</label>
            <span><?php echo htmlspecialchars($load['farmer_name']); ?></span>
        </div>
    </div>

    <div class="bid-section">
        <h3>Submit Your Delivery Price</h3>
        <form action="submit_bid.php" method="POST">
            <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
            <label for="price">Your Offer (Total ETB for this trip):</label>
            <input type="number" name="bid_amount" placeholder="Enter amount in Birr" required min="1">
            <button type="submit" class="btn-submit">Submit My Bid</button>
        </form>
    </div>
</div>

</body>
</html>