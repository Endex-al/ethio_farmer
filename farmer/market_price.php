<?php
require_once '../db/Database.php';
session_start();

$database = new Database();
$conn = $database->getConnection();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

// ከ products table ላይ አማካይ ዋጋን እና መረጃዎችን ማምጣት
try {
    $query = "SELECT 
                crop_name, 
                AVG(price_per_qnt) as avg_price, 
                SUM(quantity) as total_qty,
                COUNT(id) as total_listings,
                MIN(price_per_qnt) as min_price,
                MAX(price_per_qnt) as max_price
              FROM products 
              GROUP BY crop_name 
              ORDER BY avg_price DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $market_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $market_data = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Market Insights | Ethio-Farmer</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #27ae60;
            --dark: #2c3e50;
            --bg: #f4f7f6;
        }
        body { font-family: 'Segoe UI', sans-serif; background: var(--bg); margin: 0; padding: 20px; }
        
        .header-section {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            margin-bottom: 30px;
            border-bottom: 4px solid var(--primary);
        }

        .market-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 20px;
        }

        .market-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            position: relative;
            box-shadow: 0 4px 6px rgba(0,0,0,0.02);
            transition: 0.3s;
        }

        .market-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1); }

        .crop-title {
            font-size: 22px;
            color: var(--dark);
            font-weight: bold;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
        }

        .price-display {
            background: #f0fff4;
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 20px;
        }

        .avg-amt { font-size: 32px; font-weight: 800; color: var(--primary); }
        .currency { font-size: 16px; color: #666; }

        .stats-row {
            display: flex;
            justify-content: space-between;
            border-top: 1px solid #eee;
            padding-top: 15px;
            margin-top: 10px;
        }

        .stat-item { text-align: center; }
        .stat-val { display: block; font-weight: bold; color: var(--dark); }
        .stat-label { font-size: 11px; color: #999; text-transform: uppercase; }

        .badge-live {
            position: absolute;
            top: 15px;
            right: 15px;
            background: #e8f5e9;
            color: #2e7d32;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
        }
    </style>
</head>
<body>

<div class="header-section">
    <h1 style="margin:0; color: var(--dark);"><i class="fas fa-chart-pie" style="color:var(--primary)"></i> የገበያ ትንተና (Market Analysis)</h1>
    <p style="color:#7f8c8d;">በአሁኑ ሰዓት በሲስተሙ ውስጥ ካሉ ምርቶች የተሰላ አማካይ ዋጋ</p>
</div>

<div class="market-grid">
    <?php if (count($market_data) > 0): ?>
        <?php foreach ($market_data as $data): ?>
            <div class="market-card">
                <span class="badge-live"><i class="fas fa-broadcast-tower"></i> LIVE DATA</span>
                
                <div class="crop-title">
                    <i class="fas fa-seedling" style="color:var(--primary)"></i>
                    <?php echo htmlspecialchars($data['crop_name']); ?>
                </div>
<div class="price-display">
    <span class="stat-label">አማካይ የኪሎ ዋጋ (Avg Price per KG)</span><br>
    <span class="avg-amt"><?php echo number_format($data['avg_price'], 2); ?></span>
    <span class="currency">ETB / ኪሎ (Kg)</span>
</div>

<div class="stats-row">
    <div class="stat-item">
        <span class="stat-val"><?php echo number_format($data['total_qty']); ?> Kg</span>
        <span class="stat-label">ጠቅላላ ክምችት</span>
    </div>
    <div class="stat-item">
        <span class="stat-val"><?php echo number_format($data['min_price'], 2); ?></span>
        <span class="stat-label">ዝቅተኛ የኪሎ ዋጋ</span>
    </div>
</div>

                <div style="margin-top: 15px; font-size: 12px; color: #bdc3c7; text-align: center;">
                    <i class="fas fa-info-circle"></i> የተገኘው ከ <?php echo $data['total_listings']; ?> የተለያዩ ማስታወቂያዎች ነው።
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div style="grid-column: 1/-1; text-align:center; padding:100px; background:white; border-radius:15px;">
            <i class="fas fa-folder-open fa-4x" style="color:#ddd; margin-bottom:20px;"></i>
            <h3>ምንም መረጃ አልተገኘም</h3>
            <p>በመጀመሪያ በ 'My Products' ገጽ ላይ ምርቶችን ያስገቡ።</p>
        </div>
    <?php endif; ?>
</div>

</body>
</html>