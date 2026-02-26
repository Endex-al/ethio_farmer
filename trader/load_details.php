<?php
/**
 * Advanced Load Details & Bidding - Ethio-Farmer System
 * Focus: Logistics Efficiency
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';

$database = new Database();
$db = $database->getConnection();

// Access Control
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'transporter') {
    header("Location: ../index.php");
    exit();
}

$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch Detailed Load Info
try {
    $query = "SELECT p.*, u.fullname as farmer_name, u.phone as farmer_phone 
              FROM products p 
              JOIN users u ON p.farmer_id = u.id 
              WHERE p.id = :pid LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->execute(['pid' => $product_id]);
    $load = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$load) { echo "<script>alert('ጭነቱ አልተገኘም'); window.location='dashboard.php';</script>"; exit(); }
} catch (PDOException $e) { die("Error: " . $e->getMessage()); }
?>
<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Load Details | Ethio-Logistics</title>
    <link rel="stylesheet" href="../css/transporter_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .detail-wrapper { max-width: 1100px; margin: 30px auto; padding: 0 20px; }
        .grid-layout { display: grid; grid-template-columns: 1.8fr 1.2fr; gap: 25px; }
        
        /* Left Side: Shipment Info */
        .shipment-card { background: white; border-radius: 20px; padding: 30px; box-shadow: 0 4px 20px rgba(0,0,0,0.05); }
        .status-pill { background: #fef3c7; color: #92400e; padding: 6px 15px; border-radius: 50px; font-size: 0.8rem; font-weight: bold; }
        
        .route-visual { position: relative; padding-left: 30px; margin: 30px 0; }
        .route-visual::before { content: ''; position: absolute; left: 7px; top: 10px; bottom: 10px; width: 2px; background: #cbd5e1; border-style: dashed; }
        .point { position: relative; margin-bottom: 30px; }
        .point::after { content: ''; position: absolute; left: -28px; top: 5px; width: 12px; height: 12px; border-radius: 50%; background: #0f172a; border: 3px solid #fff; box-shadow: 0 0 0 2px #0f172a; }
        .point.destination::after { background: #f59e0b; box-shadow: 0 0 0 2px #f59e0b; }

        /* Right Side: Action Panel */
        .bid-card { background: #0f172a; color: white; border-radius: 20px; padding: 30px; position: sticky; top: 20px; }
        .bid-card h3 { color: #f59e0b; margin-top: 0; }
        .input-group { margin-bottom: 20px; }
        .input-group label { display: block; margin-bottom: 8px; font-size: 0.85rem; opacity: 0.8; }
        .input-group input, .input-group textarea { width: 100%; padding: 12px; border-radius: 10px; border: 1px solid #334155; background: #1e293b; color: white; box-sizing: border-box; }
        .btn-submit-bid { width: 100%; background: #f59e0b; color: #000; border: none; padding: 15px; border-radius: 12px; font-weight: 800; cursor: pointer; transition: 0.3s; }
        .btn-submit-bid:hover { transform: scale(1.02); background: #fff; }
    </style>
</head>
<body style="background: #f1f5f9; font-family: 'Inter', sans-serif;">

<div class="detail-wrapper">
    <header style="margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center;">
        <a href="dashboard.php" style="text-decoration: none; color: #64748b; font-weight: 600;">
            <i class="fas fa-chevron-left"></i> ተመለስ
        </a>
        <span class="status-pill">ክፍት ጭነት (Open Load)</span>
    </header>

    <div class="grid-layout">
        <div class="shipment-card">
            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                <div>
                    <h1 style="margin:0; font-size: 1.8rem;"><?php echo htmlspecialchars($load['crop_name']); ?></h1>
                    <p style="color: #64748b;">Load ID: #LOG-<?php echo $product_id; ?></p>
                </div>
                <div style="text-align: right;">
                    <span style="font-size: 1.5rem; font-weight: 800; color: #10b981;"><?php echo number_format($load['quantity']); ?> </span>
                    <small>ኪሎ ግራም</small>
                </div>
            </div>

            <div class="route-visual">
                <div class="point">
                    <small style="color: #64748b; display: block;">መነሻ (Pick-up)</small>
                    <strong><?php echo htmlspecialchars($load['location']); ?></strong>
                </div>
                <div class="point destination">
                    <small style="color: #64748b; display: block;">መድረሻ (Destination)</small>
                    <strong>አዲስ አበባ (Addis Ababa)</strong>
                </div>
            </div>

            <div style="background: #f8fafc; border-radius: 15px; padding: 20px; display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                <div>
                    <small style="color: #64748b;">ባለቤት</small>
                    <div style="font-weight: 600;"><?php echo htmlspecialchars($load['farmer_name']); ?></div>
                </div>
                <div>
                    <small style="color: #64748b;">የተመዘገበበት ቀን</small>
                    <div style="font-weight: 600;"><?php echo date('M d, Y', strtotime($load['created_at'])); ?></div>
                </div>
            </div>
            
            <div style="margin-top: 25px;">
                <h3>ተጨማሪ መረጃ</h3>
                <p style="color: #475569; line-height: 1.6;">ይህ ጭነት በጥንቃቄ መጓጓዝ ያለበት ሲሆን፣ ከመጫኑ በፊት ከአርሶ አደሩ ጋር በስልክ መገናኘት ይቻላል።</p>
            </div>
        </div>

        <div class="bid-card">
            <h3>ዋጋዎን ያቅርቡ</h3>
            <p style="font-size: 0.9rem; margin-bottom: 25px;">ለአርሶ አደሩ ተወዳዳሪ የሆነ ዋጋ በማቅረብ ጭነቱን ያሸንፉ።</p>
            
            

            <form action="process_bid.php" method="POST">
                <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
                
                <div class="input-group">
                    <label>የማጓጓዣ ዋጋ (ብር)</label>
                    <input type="number" name="bid_amount" placeholder="0.00" required>
                </div>

                <div class="input-group">
                    <label>መነሻ ቀን</label>
                    <input type="date" name="pickup_date" required>
                </div>

                <div class="input-group">
                    <label>ለአርሶ አደሩ መልዕክት</label>
                    <textarea name="notes" rows="4" placeholder="ለምሳሌ፡ መኪናው ዝግጁ ነው..."></textarea>
                </div>

                <button type="submit" class="btn-submit-bid">አቅርብ (Submit Offer)</button>
            </form>
            
            <p style="text-align: center; font-size: 0.8rem; margin-top: 15px; opacity: 0.6;">
                <i class="fas fa-shield-alt"></i> ዋጋዎ በቀጥታ ለአርሶ አደሩ ይላካል።
            </p>
        </div>
    </div>
</div>

<script src="../js/transporter_script.js"></script>
</body>
</html>