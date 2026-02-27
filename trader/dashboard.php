<?php
/**
 * Trader Dashboard - Ethio-Farmer System
 * UPGRADED: High-End Professional Home Section
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// 1. Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../db/Database.php';

$database = new Database();
$conn = $database->getConnection();

// 2. Access Control
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'trader') {
    header("Location: ../index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$unread_count = 0;
try {
    // SQL query to count pending transport bids for products ordered by this trader
    $bid_count_sql = "SELECT COUNT(*) as total_bids 
                      FROM bids b
                      JOIN products p ON b.product_id = p.id
                      JOIN orders o ON p.id = o.product_id
                      WHERE o.trader_id = :trader_id AND b.status = 'pending'";
    
    $bid_stmt = $conn->prepare($bid_count_sql);
    $bid_stmt->execute(['trader_id' => $user_id]);
    $bid_data = $bid_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Store the count in a variable
    $new_bids_count = $bid_data['total_bids']; 
} catch (PDOException $e) {
    $new_bids_count = 0; // Default to 0 on error
}

// 3. Fetch Fresh User Data
try {
    $user_query = "SELECT fullname, profile_pic FROM users WHERE id = :uid";
    $user_stmt = $conn->prepare($user_query);
    $user_stmt->execute(['uid' => $user_id]);
    $current_user = $user_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$current_user) { session_destroy(); header("Location: ../index.php"); exit(); }
    
    $profile_img = !empty($current_user['profile_pic']) 
        ? '../upload/' . $current_user['profile_pic'] 
        : 'https://ui-avatars.com/api/?name=' . urlencode($current_user['fullname']) . '&background=27ae60&color=fff';

} catch (PDOException $e) {
    error_log("User Data Fetch Error: " . $e->getMessage());
}

// 4. Safe Unread Messages Count
try {
    $unread_sql = "SELECT COUNT(*) FROM messages WHERE receiver_id = :uid AND is_read = 0";
    $unread_stmt = $conn->prepare($unread_sql);
    $unread_stmt->execute(['uid' => $user_id]);
    $unread_count = (int)$unread_stmt->fetchColumn();
} catch (PDOException $e) {
    error_log("Notification Error: " . $e->getMessage());
}

// 5. Fetch Stats & Recent Activity for the PRO Home
try {
    // Basic stats
    $stats_stmt = $conn->prepare("SELECT COUNT(*) as total_orders, IFNULL(SUM(total_price), 0) as total_spent FROM orders WHERE trader_id = ?");
    $stats_stmt->execute([$user_id]);
    $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

    // Fetch Last 5 Orders for the Home Table
    $recent_stmt = $conn->prepare("SELECT o.*, p.crop_name FROM orders o JOIN products p ON o.product_id = p.id WHERE o.trader_id = ? ORDER BY o.created_at DESC LIMIT 5");
    $recent_stmt->execute([$user_id]);
    $recent_orders = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $stats = ['total_orders' => 0, 'total_spent' => 0];
    $recent_orders = [];
}

// 6. Fetch Products
try {
    $sql = "SELECT p.*, u.fullname as farmer_name 
            FROM products p 
            JOIN users u ON p.farmer_id = u.id 
            ORDER BY p.created_at DESC";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Database Error: " . $e->getMessage());
    $products = [];
}
?>
<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ገበያ - Marketplace Hub</title>
    <link rel="stylesheet" href="../css/trader_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .badge { background: #e74c3c; color: white; border-radius: 50%; padding: 2px 7px; font-size: 0.7rem; margin-left: 8px; font-weight: bold; box-shadow: 0 2px 4px rgba(0,0,0,0.2); }
        .sidebar nav ul li { cursor: pointer; display: flex; align-items: center; transition: 0.3s; padding: 12px; }
        .sidebar nav ul li.active { background: #27ae60; color: white; border-radius: 8px; }
        .profile-pic { width: 80px; height: 80px; border-radius: 50%; object-fit: cover; border: 3px solid #27ae60; margin-bottom: 10px; }
        .hidden { display: none !important; }

        /* --- PROFESSIONAL HOME SECTION STYLING --- */
        .home-banner { 
            background: linear-gradient(135deg, #1e293b 0%, #334155 100%); 
            color: white; padding: 40px; border-radius: 20px; margin-bottom: 30px; 
            position: relative; overflow: hidden; box-shadow: 0 10px 25px rgba(0,0,0,0.15); 
        }
        .home-banner h1 { font-size: 2.2rem; margin: 0; position: relative; z-index: 2; font-weight: 700; }
        .home-banner p { opacity: 0.9; font-size: 1.1rem; margin-top: 10px; position: relative; z-index: 2; }
        .home-banner .banner-icon { 
            position: absolute; right: -30px; bottom: -30px; font-size: 12rem; 
            opacity: 0.1; transform: rotate(-15deg); 
        }

        .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 30px; }
        .stat-card-advanced { 
            background: white; padding: 25px; border-radius: 18px; 
            display: flex; align-items: center; gap: 20px; 
            box-shadow: 0 5px 15px rgba(0,0,0,0.05); border: 1px solid #f0f0f0; 
            transition: all 0.3s ease;
        }
        .stat-card-advanced:hover { transform: translateY(-5px); box-shadow: 0 8px 25px rgba(0,0,0,0.1); }
        .stat-card-advanced i { font-size: 2rem; width: 60px; height: 60px; display: flex; align-items: center; justify-content: center; border-radius: 14px; }
        
        .c-blue { background: #eef2ff; color: #4338ca; }
        .c-green { background: #f0fdf4; color: #15803d; }
        .c-orange { background: #fff7ed; color: #c2410c; }

        .activity-section { background: white; padding: 25px; border-radius: 20px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .activity-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .activity-table { width: 100%; border-collapse: collapse; }
        .activity-table th { text-align: left; color: #94a3b8; font-size: 0.85rem; padding: 12px; border-bottom: 2px solid #f8fafc; }
        .activity-table td { padding: 16px 12px; border-bottom: 1px solid #f8fafc; font-size: 0.95rem; }
        .status-badge { padding: 6px 12px; border-radius: 30px; font-size: 0.8rem; font-weight: 600; background: #f1f5f9; color: #475569; }
    </style>
</head>
<body>

    <header class="navbar">
        <div class="logo-section">
            <i class="fas fa-bars" id="sidebarToggle" style="cursor:pointer;"></i>
            <span class="brand-name">ገበያ</span>
        </div>
        <div class="nav-actions">
            <div class="lang-switch" onclick="toggleLanguage()" style="cursor:pointer; background: #27ae60; color: #fff; padding: 10px 18px; border-radius: 30px; display: flex; align-items: center; gap: 10px; border: 2px solid #ffffff;">
                <i class="fas fa-globe"></i>
                <span id="langStatus">አማርኛ</span>
            </div>
            <a href="../logout.php" class="logout" style="text-decoration:none; color:inherit; margin-left: 15px;">
                <i class="fas fa-sign-out-alt"></i> ውጣ
            </a>
        </div>
    </header>

    <div class="main-container">
        <aside class="sidebar" id="sidebar">
            <div class="user-info">
                <img src="<?php echo $profile_img; ?>" alt="Profile" class="profile-pic">
                <h3><?php echo htmlspecialchars($current_user['fullname']); ?></h3>
                <p>Verified Trader</p>
            </div>
            <nav>
                <ul>
                    <li id="nav-home" class="active" onclick="showSection('home')"><i class="fas fa-th-large"></i> መነሻ</li>
                    <li id="nav-market" onclick="showSection('market')"><i class="fas fa-shopping-bag"></i> ምርቶች</li>
                    <li onclick="window.location.href='my_orders.php'"><i class="fas fa-file-invoice"></i> የእኔ ትዕዛዞች</li>
                    <li onclick="window.location.href='profile.php'"><i class="fas fa-cog"></i> ፕሮፋይል</li>
                    <li onclick="window.location.href='messages.php'">
                        <i class="fas fa-comment-dots"></i> መልዕክቶች
                        <?php if ($unread_count > 0): ?>
                            <span class="badge"><?php echo $unread_count; ?></span>
                        <?php endif; ?>
                    </li>
                    <a href="view_transport_bids.php" class="nav-item">
    <i class="fas fa-truck"></i> Transport Bids
    <?php if ($new_bids_count > 0): ?>
        <span style="background: #ff4757; color: white; border-radius: 50%; padding: 2px 8px; font-size: 12px; margin-left: 5px; font-weight: bold;">
            <?php echo $new_bids_count; ?>
        </span>
    <?php endif; ?>
</a>
                </ul>
            </nav>
        </aside>

        <main class="content">
            <div id="section-home">
                <div class="home-banner">
                    <i class="fas fa-chart-line banner-icon"></i>
                    <h1>እንኳን ደህና መጡ፣ <?php echo explode(' ', $current_user['fullname'])[0]; ?>! 👋</h1>
                    <p>የዛሬው የገበያ ሁኔታ እና የንግድ እንቅስቃሴዎ እዚህ ይገኛል።</p>
                </div>

                <div class="stats-grid">
                    <div class="stat-card-advanced">
                        <i class="fas fa-shopping-cart c-blue"></i>
                        <div>
                            <h2 style="margin:0;"><?php echo $stats['total_orders']; ?></h2>
                            <p style="margin:0; color:#64748b;">ጠቅላላ ትዕዛዞች</p>
                        </div>
                    </div>
                    <div class="stat-card-advanced">
                        <i class="fas fa-wallet c-green"></i>
                        <div>
                            <h2 style="margin:0;"><?php echo number_format($stats['total_spent'], 2); ?></h2>
                            <p style="margin:0; color:#64748b;">ጠቅላላ ወጪ (ብር)</p>
                        </div>
                    </div>
                    <div class="stat-card-advanced">
                        <i class="fas fa-shield-alt c-orange"></i>
                        <div>
                            <h2 style="margin:0;">Active</h2>
                            <p style="margin:0; color:#64748b;">የአካውንት ሁኔታ</p>
                        </div>
                    </div>
                </div>
                <div class="glass-card">
    <h3>Transport Offers</h3>
    <span class="num" style="color: <?php echo ($new_bids_count > 0) ? '#f59e0b' : '#64748b'; ?>;">
        <?php echo $new_bids_count; ?>
    </span>
    <div style="margin-top:10px; font-size:12px; color:var(--text-muted);">
        <i class="fa fa-info-circle"></i> 
        <?php echo ($new_bids_count > 0) ? "You have $new_bids_count new delivery offers." : "No new transport bids."; ?>
    </div>
</div>

                <div class="activity-section">
                    <div class="activity-header">
                        <h3 style="margin:0; color:#1e293b;">የቅርብ ጊዜ እንቅስቃሴዎች</h3>
                        <button onclick="showSection('market')" style="background:#27ae60; color:white; border:none; padding:8px 18px; border-radius:8px; cursor:pointer;">አዲስ ምርት ይግዙ</button>
                    </div>
                    
                    <?php if (count($recent_orders) > 0): ?>
                    <table class="activity-table">
                        <thead>
                            <tr>
                                <th>የምርት ስም</th>
                                <th>ቀን</th>
                                <th>ዋጋ</th>
                                <th>ሁኔታ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_orders as $ro): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($ro['crop_name']); ?></strong></td>
                                <td><?php echo date('M d, Y', strtotime($ro['created_at'])); ?></td>
                                <td><?php echo number_format($ro['total_price'], 2); ?> ብር</td>
                                <td><span class="status-badge"><?php echo $ro['status']; ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                        <div style="text-align:center; padding:40px; color:#94a3b8;">
                            <i class="fas fa-box-open" style="font-size:3rem; margin-bottom:10px;"></i>
                            <p>ምንም የቅርብ ጊዜ እንቅስቃሴ የለም።</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div id="section-market" class="hidden">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
                    <h2 style="margin:0;">የገበያ ቦታ (Marketplace)</h2>
                    <input type="text" id="productSearch" placeholder="ምርቶችን ይፈልጉ (Search crops)..." style="padding:12px; border-radius:10px; border:1px solid #ddd; width:300px;">
                </div>

                <div class="product-grid" id="productGrid">
                    <?php if (count($products) > 0): ?>
                        <?php foreach ($products as $p): 
                            $price_per_kg = $p['price_per_qnt'] ?? 0; 
                        ?>
                        <div class="product-card" data-name="<?php echo strtolower($p['crop_name']); ?>">
                            <img src="<?php echo !empty($p['image']) ? '../uploads/'.$p['image'] : 'https://via.placeholder.com/200?text=Harvest'; ?>" alt="Product">
                            <div class="card-details">
                                <div class="tags"><span><?php echo htmlspecialchars($p['category'] ?? 'ምርት'); ?></span></div>
                                <h4><?php echo htmlspecialchars($p['crop_name']); ?></h4>
                                <p class="location"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($p['location'] ?? 'ኢትዮጵያ'); ?></p>
                                <p class="stock-info"><i class="fas fa-weight-hanging"></i> ያለው መጠን: <strong><?php echo $p['quantity']; ?> ኪሎ</strong></p>
                                <div class="price-row">
                                    <span class="price"><?php echo number_format($price_per_kg, 2); ?> ብር</span>
                                    <span class="unit">በኪሎ</span>
                                </div>
                                <p class="farmer">ገበሬ: <strong><?php echo htmlspecialchars($p['farmer_name']); ?></strong></p>
                                <div class="card-actions">
                                    <button class="order-btn" onclick="placeOrder(<?php echo $p['id']; ?>, '<?php echo addslashes($p['crop_name']); ?>', <?php echo $price_per_kg; ?>)">ትዕዛዝ</button>
                                    <button class="msg-btn" onclick="openChat(<?php echo $p['farmer_id']; ?>)"><i class="far fa-comment"></i></button>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="grid-column: 1/-1; text-align: center; padding: 50px; color: #888;">ምንም የሚሸጥ ምርት አልተገኘም።</p>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <div id="orderModal" style="display:none; position:fixed; z-index:1000; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.6); backdrop-filter: blur(3px);">
        <div style="background:#fff; margin:10% auto; padding:25px; width:90%; max-width:400px; border-radius:15px; text-align:center;">
            <h3 id="modalItemName">ምርት</h3>
            <input type="number" id="orderQuantity" placeholder="መጠን (በኪሎ)" style="width:100%; padding:10px; margin:15px 0; border:1px solid #ddd; border-radius:5px;">
            <div style="margin-bottom: 15px;">ጠቅላላ ዋጋ: <span id="totalPriceDisplay" style="font-weight:bold; color:#27ae60;">0.00</span> ብር</div>
            <input type="hidden" id="modalItemId"><input type="hidden" id="modalItemPrice">
            <div style="display:flex; gap:10px;">
                <button onclick="submitOrder()" style="background:#27ae60; color:#fff; border:none; padding:10px; border-radius:5px; flex:1; cursor:pointer;">አረጋግጥ</button>
                <button onclick="closeModal()" style="background:#eee; color:#333; border:none; padding:10px; border-radius:5px; flex:1; cursor:pointer;">ተው</button>
            </div>
        </div>
    </div>

    <script>
        let currentBidCount = 0;

    function checkTraderNotifications() {
        fetch('check_notifications.php')
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    const badge = document.getElementById('bid-notif-badge'); // በሳይድባር ላይ ያለው የ span ID
                    if (data.total_count > 0) {
                        badge.innerText = data.total_count;
                        badge.style.display = 'inline-block';
                        
                        // አዲስ ቢድ ከመጣ ብቻ ድምፅ ወይም አምፖል እንዲበራ ማድረግ ትችላለህ
                        if (data.total_count > currentBidCount) {
                            console.log("New transport bid received!");
                        }
                        currentBidCount = data.total_count;
                    } else {
                        badge.style.display = 'none';
                    }
                }
            })
            .catch(err => console.error("Error checking notifications:", err));
    }

    // በየ 30 ሴኮንዱ ቼክ እንዲያደርግ
    setInterval(checkTraderNotifications, 30000);
    // ገጹ እንደተከፈተ ወዲያው ቼክ እንዲያደርግ
    checkTraderNotifications();
        function showSection(sectionName) {
            document.getElementById('section-home').classList.toggle('hidden', sectionName !== 'home');
            document.getElementById('section-market').classList.toggle('hidden', sectionName !== 'market');
            document.getElementById('nav-home').classList.toggle('active', sectionName === 'home');
            document.getElementById('nav-market').classList.toggle('active', sectionName === 'market');
        }
    </script>
    <script src="../js/trader_script.js"></script>
</body>
</html>