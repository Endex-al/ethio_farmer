<?php
require_once '../language_config.php';
require_once '../db/Database.php';

$database = new Database();
$db = $database->getConnection();

// 1. የገበያ ዋጋን የመመዝገብ ተግባር (Update/Insert Logic)
if (isset($_POST['update_price'])) {
    $product = trim($_POST['product_name']);
    $grade = trim($_POST['grade']);
    $location = trim($_POST['location']);
    $min = $_POST['min_price'];
    $max = $_POST['max_price'];

    // የድሮዎቹን የዚህ ምርት ዋጋዎች 'Expired' ማድረግ
    $expire_stmt = $db->prepare("UPDATE market_prices SET status = 'Expired' WHERE product_name = :p AND location = :l");
    $expire_stmt->execute([':p' => $product, ':l' => $location]);

    // አዲሱን ዋጋ ማስገባት
    $insert_sql = "INSERT INTO market_prices (product_name, grade, location, min_price, max_price, status) 
                   VALUES (:prod, :grad, :loc, :min, :max, 'Updated')";
    $stmt = $db->prepare($insert_sql);
    
    if($stmt->execute([':prod' => $product, ':grad' => $grade, ':loc' => $location, ':min' => $min, ':max' => $max])) {
        $success_msg = "Market price for $product has been updated and broadcasted!";
    }
}

// 2. መረጃዎችን ከዳታቤዝ ማምጣት
$prices = $db->query("SELECT * FROM market_prices ORDER BY price_date DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <title>Market Advisory - EthioFarmer</title>
    <link rel="stylesheet" href="../css/admin_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .input-card { background: #fff; padding: 25px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); margin-bottom: 30px; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: bold; color: #333; }
        .form-group input { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; }
        .status-updated { background: #e8f5e9; color: #2e7d32; padding: 4px 10px; border-radius: 20px; font-size: 12px; }
        .status-expired { background: #ffebee; color: #c62828; padding: 4px 10px; border-radius: 20px; font-size: 12px; }
        .notification-box { background: #e3f2fd; border-left: 5px solid #2196f3; padding: 15px; margin-top: 20px; border-radius: 4px; }
    </style>
</head>
<body>

<div class="main-content" style="margin-left: 0; padding: 30px;">
    <div class="header-area" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h2><i class="fas fa-chart-line" style="color: #27ae60;"></i> Market Price Management</h2>
        <a href="admin_dashboard.php" class="reject-btn" style="text-decoration: none; padding: 10px 20px;">Back to Dashboard</a>
    </div>

    <?php if(isset($success_msg)): ?>
        <div style="background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
            <i class="fas fa-check-circle"></i> <?php echo $success_msg; ?>
        </div>
    <?php endif; ?>

    <div class="input-card">
        <h3><i class="fas fa-plus-circle"></i> Add/Update Market Price</h3>
        <p style="color: #666; font-size: 14px; margin-bottom: 20px;">አስተዳዳሪው እዚህ ጋር የሚሞላው ዋጋ በቀጥታ ለሁሉም ተጠቃሚዎች ይታያል።</p>
        
        <form method="POST">
            <div class="form-grid">
                <div class="form-group">
                    <label>የምርት ዓይነት (Product Type)</label>
                    <input type="text" name="product_name" placeholder="ለምሳሌ፡ ነጭ ጤፍ" required>
                </div>
                <div class="form-group">
                    <label>ጥራት (Grade)</label>
                    <input type="text" name="grade" placeholder="ለምሳሌ፡ 1ኛ ደረጃ" required>
                </div>
                <div class="form-group">
                    <label>መገኛ ገበያ (Location)</label>
                    <input type="text" name="location" placeholder="ለምሳሌ፡ ባህር ዳር" required>
                </div>
                <div class="form-group">
                    <label>ዝቅተኛ ዋጋ (Min Price / ኩንታል)</label>
                    <input type="number" name="min_price" placeholder="0.00" required>
                </div>
                <div class="form-group">
                    <label>ከፍተኛ ዋጋ (Max Price / ኩንታል)</label>
                    <input type="number" name="max_price" placeholder="0.00" required>
                </div>
            </div>
            <button type="submit" name="update_price" class="verify-btn" style="margin-top: 20px; width: 200px; height: 45px;">
                <i class="fas fa-sync-alt"></i> Update & Broadcast
            </button>
        </form>
    </div>

    <div class="table-container" style="background: #fff; padding: 20px; border-radius: 12px;">
        <h3><i class="fas fa-list"></i> Recent Market Prices</h3>
        <table style="width: 100%; border-collapse: collapse; margin-top: 15px;">
            <thead>
                <tr style="background: #f8f9fa; text-align: left;">
                    <th style="padding: 12px;">ምርት</th>
                    <th>ገበያ</th>
                    <th>ዋጋ (Min - Max)</th>
                    <th>ሁኔታ (Status)</th>
                    <th>ቀን (Last Update)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($prices as $p): ?>
                <tr style="border-bottom: 1px solid #eee;">
                    <td style="padding: 12px;">
                        <strong><?php echo htmlspecialchars($p['product_name']); ?></strong>
                        <br><small style="color: #888;"><?php echo htmlspecialchars($p['grade']); ?></small>
                    </td>
                    <td><i class="fas fa-map-marker-alt" style="color: #e74c3c;"></i> <?php echo htmlspecialchars($p['location']); ?></td>
                    <td>
                        <span style="color: #27ae60; font-weight: bold;"><?php echo number_format($p['min_price']); ?></span> - 
                        <span style="color: #27ae60; font-weight: bold;"><?php echo number_format($p['max_price']); ?></span> ETB
                    </td>
                    <td>
                        <span class="<?php echo $p['status'] == 'Updated' ? 'status-updated' : 'status-expired'; ?>">
                            <?php echo $p['status']; ?>
                        </span>
                    </td>
                    <td><?php echo date('M d, Y', strtotime($p['price_date'])); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="notification-box">
        <h4><i class="fas fa-bell"></i> Farmer Notification Preview:</h4>
        <p id="preview-text" style="font-style: italic; color: #444;">
            "የዛሬ የ<b>ነጭ ጤፍ</b> ዋጋ በ<b>ባህር ዳር</b> ገበያ <b>12,500 - 13,000</b> ብር ደርሷል።"
        </p>
    </div>
</div>

</body>
</html>