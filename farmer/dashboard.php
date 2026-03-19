<?php
/**
 * dashboard.php - Professional Farmer Dashboard
 * Features: Language Switcher, KG Metrics, Add Product with Description
 */

require_once '../db/Database.php';
require_once '../language_config.php'; 

if (session_status() === PHP_SESSION_NONE) { session_start(); }

$database = new Database();
$conn = $database->getConnection();

// 1. የተጠቃሚውን መግቢያ ማረጋገጥ
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// If no user_id is set, they are not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

// Ensure the user is actually a farmer
if ($_SESSION['role'] !== 'farmer') {
    // If they are a trader trying to see farmer pages, send them to their own dashboard
    header("Location: ../farmer/dashboard.php");
    exit();
}
$user_id = $_SESSION['user_id'];
$fullname = $_SESSION['fullname'];

// 2. ቋንቋውን ከ Session ወይም ከ URL መያዝ
if (isset($_GET['lang'])) {
    $_SESSION['lang'] = $_GET['lang'];
    header("Location: dashboard.php"); // URL ን ለማጽዳት
    exit();
}
$lang = $_SESSION['lang'] ?? 'am'; // ነባሪ አማርኛ

// 3. ዳታዎችን ከዳታቤዝ ማምጣት
try {
    // የንቁ ምርቶች ብዛት
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM products WHERE farmer_id = :uid");
    $stmt->execute([':uid' => $user_id]);
    $total_products = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // ጠቅላላ ክምችት በ KG
    $stmt = $conn->prepare("SELECT SUM(quantity) as total_kg FROM products WHERE farmer_id = :uid");
    $stmt->execute([':uid' => $user_id]);
    $total_kg = $stmt->fetch(PDO::FETCH_ASSOC)['total_kg'] ?? 0;

    // የገበያ ዋጋ ናሙና
    $stmt = $conn->prepare("SELECT crop_name, AVG(price_per_kg) as avg_p FROM products GROUP BY crop_name LIMIT 4");
    $stmt->execute();
    $market_samples = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $total_products = 0; $total_kg = 0; $market_samples = [];
}
?>

<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | EthioFarmer</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap');
        
        :root {
            --primary: #10b981;
            --primary-dark: #059669;
            --bg-main: #f9fafb;
            --sidebar-width: 280px;
            --text-dark: #1f2937;
            --text-muted: #6b7280;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg-main); display: flex; }

        /* Sidebar */
        .sidebar {
            width: var(--sidebar-width); background: #ffffff; height: 100vh;
            position: fixed; border-right: 1px solid #eee; padding: 24px;
            display: flex; flex-direction: column; z-index: 100;
        }
        /* በዳሽቦርዱ style tag ውስጥ ጨምረው */
@media (max-width: 992px) {
    .sidebar-profile { display: none !important; } /* ስክሪኑ ሲጠበብ ፕሮፋይሉን ደብቀው */
}

        .brand { font-size: 22px; font-weight: 800; color: var(--primary); margin-bottom: 40px; display: flex; align-items: center; gap: 10px; }
        .nav-link { display: flex; align-items: center; padding: 14px 18px; color: #666; text-decoration: none; border-radius: 12px; margin-bottom: 8px; font-weight: 500; transition: 0.3s; }
        .nav-item.active .nav-link { background: rgba(16, 185, 129, 0.1); color: var(--primary); }
        .nav-link:hover { background: #f3f4f6; color: var(--primary); }
        .nav-link i { width: 25px; font-size: 18px; }

        /* Top Bar */
        .top-bar { display: flex; justify-content: flex-end; align-items: center; gap: 20px; margin-bottom: 30px; }
        .lang-switch a { text-decoration: none; color: var(--text-muted); font-size: 14px; font-weight: 700; padding: 6px 12px; border-radius: 8px; border: 1px solid #ddd; }
        .lang-switch a.active { background: var(--primary); color: white; border-color: var(--primary); }
        .logout-btn { color: #ef4444; text-decoration: none; font-weight: 600; display: flex; align-items: center; gap: 8px; }

        /* Main Content */
        .main-wrapper { margin-left: var(--sidebar-width); flex: 1; padding: 40px; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 25px; margin-bottom: 40px; }
        .stat-card { background: white; padding: 25px; border-radius: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.02); display: flex; align-items: center; gap: 20px; }
        .stat-icon { width: 55px; height: 55px; border-radius: 14px; background: rgba(16, 185, 129, 0.1); color: var(--primary); display: flex; align-items: center; justify-content: center; font-size: 22px; }

        .btn-primary { background: var(--primary); color: white; padding: 14px 24px; border-radius: 12px; font-weight: 700; border: none; cursor: pointer; transition: 0.3s; }
        .btn-primary:hover { background: var(--primary-dark); transform: translateY(-2px); }

        /* Modal */
        .modal { display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.7); backdrop-filter: blur(5px); z-index: 1000; align-items: center; justify-content: center; }
        .modal-content { background: white; width: 95%; max-width: 600px; padding: 35px; border-radius: 24px; position: relative; animation: slideIn 0.3s ease; }
        @keyframes slideIn { from { transform: translateY(30px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }

        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px; }
        .form-group label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; color: var(--text-dark); }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 12px; border: 1px solid #e5e7eb; border-radius: 10px; outline: none; font-family: inherit; }

        @media (max-width: 992px) {
            .sidebar { width: 80px; padding: 15px; }
            .brand span, .nav-link span { display: none; }
            .main-wrapper { margin-left: 80px; padding: 20px; }
        }
    </style>
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <main class="main-wrapper">
        <div class="top-bar">
            <div class="lang-switch">
                <a href="dashboard.php?lang=en" class="<?php echo ($lang == 'en') ? 'active' : ''; ?>">EN</a>
                <a href="dashboard.php?lang=am" class="<?php echo ($lang == 'am') ? 'active' : ''; ?>">አማ</a>
            </div>
            <a href="../logout.php" class="logout-btn"><i class="fa-solid fa-power-off"></i> <?php echo $text[$lang]['logout']; ?></a>
        </div>

        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px;">
            <div>
                <h1><?php echo ($lang == 'am') ? 'ሰላም፣ ' : 'Welcome, '; ?><?php echo htmlspecialchars($fullname); ?>! 👋</h1>
                <p style="color: var(--text-muted);"><?php echo ($lang == 'am') ? 'የእርሻ ስራዎን መረጃ እዚህ ይከታተሉ።' : 'Monitor your farm business performance here.'; ?></p>
            </div>
            <button onclick="toggleModal(true)" class="btn-primary"><i class="fa fa-plus"></i> <?php echo $text[$lang]['post_btn']; ?></button>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon"><i class="fa-solid fa-boxes-packing"></i></div>
                <div class="stat-info"><h3><?php echo $total_products; ?></h3><p><?php echo ($lang == 'am') ? 'ንቁ ማስታወቂያዎች' : 'Active Ads'; ?></p></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fa-solid fa-scale-balanced"></i></div>
                <div class="stat-info"><h3><?php echo number_format($total_kg); ?> <small style="font-size:12px">KG</small></h3><p><?php echo ($lang == 'am') ? 'ጠቅላላ ክምችት' : 'Total Stock'; ?></p></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fa-solid fa-chart-line"></i></div>
                <div class="stat-info"><h3>Active</h3><p><?php echo ($lang == 'am') ? 'የገበያ ሁኔታ' : 'Market Status'; ?></p></div>
            </div>
        </div>

        <div style="background: white; padding: 30px; border-radius: 24px; box-shadow: 0 4px 15px rgba(0,0,0,0.02);">
            <h2 style="font-size: 18px; margin-bottom: 20px;"><?php echo ($lang == 'am') ? 'ወቅታዊ የገበያ ዋጋ (በኪሎ)' : 'Current Market Trends (per KG)'; ?></h2>
            <?php foreach ($market_samples as $m): ?>
            <div style="display: flex; justify-content: space-between; padding: 15px 0; border-bottom: 1px solid #f1f5f9;">
                <span style="font-weight: 500;"><?php echo htmlspecialchars($m['crop_name']); ?></span>
                <span style="font-weight: 700; color: var(--primary);"><?php echo number_format($m['avg_p'], 2); ?> ETB</span>
            </div>
            <?php endforeach; ?>
            <a href="market_price.php" style="display: block; text-align: center; margin-top: 20px; font-size: 13px; color: var(--primary); text-decoration: none; font-weight: 600;"><?php echo ($lang == 'am') ? 'ሁሉንም ይመልከቱ →' : 'View All →'; ?></a>
        </div>
    </main>

    <div class="modal" id="addProductModal">
        <div class="modal-content">
            <span onclick="toggleModal(false)" style="position: absolute; right: 25px; top: 20px; cursor: pointer; font-size: 24px; color: #94a3b8;">&times;</span>
            <h2 style="margin-bottom: 10px;"><i class="fa-solid fa-circle-plus" style="color:var(--primary)"></i> <?php echo $text[$lang]['post_btn']; ?></h2>
            
            <form id="dashAddProductForm">
                <div class="form-row">
                    <div class="form-group" style="grid-column: span 1.5;">
                        <label><?php echo ($lang == 'am') ? 'የሰብል አይነት' : 'Crop Name'; ?></label>
                        <input type="text" name="crop_name" placeholder="e.g. White Teff" required>
                    </div>
                    <div class="form-group">
                        <label><?php echo ($lang == 'am') ? 'ጥራት' : 'Grade'; ?></label>
                        <select name="grade">
                            <option value="Grade A">Grade A</option>
                            <option value="Grade B" selected>Grade B</option>
                            <option value="Grade C">Grade C</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label><?php echo ($lang == 'am') ? 'መጠን (በኪሎ)' : 'Quantity (KG)'; ?></label>
                        <input type="number" name="quantity" placeholder="e.g. 500" required>
                    </div>
                    <div class="form-group">
                        <label><?php echo ($lang == 'am') ? 'ዋጋ (በኪሎ)' : 'Price per KG'; ?></label>
                        <input type="number" step="0.01" name="price" placeholder="e.g. 110" required>
                    </div>
                </div>

                <div class="form-group" style="margin-bottom:15px;">
                    <label><?php echo ($lang == 'am') ? 'ቦታ' : 'Location'; ?></label>
                    <input type="text" name="location" placeholder="e.g. Bahir Dar" required>
                </div>

                <div class="form-group" style="margin-bottom:15px;">
                    <label><?php echo $text[$lang]['desc_label']; ?></label>
                    <textarea name="description" rows="3" placeholder="..."></textarea>
                </div>

                <div class="form-group" style="margin-bottom:20px;">
                    <label><?php echo ($lang == 'am') ? 'ፎቶ' : 'Photo'; ?></label>
                    <input type="file" name="product_image" accept="image/*">
                </div>

                <button type="submit" id="submitBtn" class="btn-primary" style="width: 100%;"><?php echo ($lang == 'am') ? 'መዝግብ' : 'Publish Product'; ?></button>
            </form>
        </div>
    </div>

    <script>
        function toggleModal(show) { document.getElementById('addProductModal').style.display = show ? 'flex' : 'none'; }

        document.getElementById('dashAddProductForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const btn = document.getElementById('submitBtn');
            btn.disabled = true;
            btn.innerHTML = '...';

            fetch('add_product.php?action=save', {
                method: 'POST',
                body: new FormData(this)
            })
            .then(res => res.json())
            .then(data => {
                if(data.status === 'success') {
                    alert('Success!');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                    btn.disabled = false;
                }
            });
        });
    </script>
</body>
</html>