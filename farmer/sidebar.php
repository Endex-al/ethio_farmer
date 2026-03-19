<?php
/**
 * Sidebar for Farmer - Ethio-Farmer System
 * Added: Profile Identity Section in Top Left
 */

if (session_status() === PHP_SESSION_NONE) { session_start(); }

require_once '../db/Database.php';
$database = new Database();
$conn = $database->getConnection();

$user_id = $_SESSION['user_id'] ?? 0;
$lang = $_SESSION['lang'] ?? 'am'; 

// 1. Fetch User Data for Sidebar Identity
$stmt = $conn->prepare("SELECT fullname, email, profile_pic FROM users WHERE id = :id");
$stmt->execute([':id' => $user_id]);
$sidebar_user = $stmt->fetch(PDO::FETCH_ASSOC);

$display_name = $sidebar_user ? explode(' ', $sidebar_user['fullname'])[0] : "Farmer";
$profile_img = (!empty($sidebar_user['profile_pic']) && $sidebar_user['profile_pic'] !== 'default_avatar.png') 
               ? "../uploads/profile_pics/" . $sidebar_user['profile_pic'] 
               : "https://ui-avatars.com/api/?name=".urlencode($sidebar_user['fullname'])."&background=10b981&color=fff&size=100&bold=true";

// 2. Language Handling
if (!isset($text)) {
    $text = [
        'am' => [
            'home' => 'መነሻ',
            'market_price' => 'የገበያ ዋጋ',
            'my_products' => 'የእኔ ምርቶች',
            'messages' => 'መልዕክቶች',
            'profile' => 'ፕሮፋይል'
        ],
        'en' => [
            'home' => 'Home',
            'market_price' => 'Market Price',
            'my_products' => 'My Products',
            'messages' => 'Messages',
            'profile' => 'Profile'
        ]
    ];
}

// 3. Fetch Notification Count
$new_orders_count = 0;
$current_page = basename($_SERVER['PHP_SELF']);

if ($user_id > 0) {
    try {
        if ($current_page !== 'view_orders.php') {
            $notif_query = "SELECT COUNT(*) FROM orders o 
                            JOIN products p ON o.product_id = p.id 
                            WHERE p.farmer_id = :fid AND o.is_read = 0";
            $notif_stmt = $conn->prepare($notif_query);
            $notif_stmt->execute(['fid' => $user_id]);
            $new_orders_count = (int)$notif_stmt->fetchColumn();
        }
    } catch (Exception $e) { $new_orders_count = 0; }
}
?>

<style>
    /* Profile Section Styles */
    .sidebar-profile {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px 15px;
        background: #f8fafc;
        border-radius: 16px;
        margin-bottom: 25px;
        border: 1px solid #f1f5f9;
    }
    .sidebar-profile img {
        width: 45px;
        height: 45px;
        border-radius: 12px;
        object-fit: cover;
    }
    .profile-info-text h4 {
        margin: 0;
        font-size: 14px;
        color: #1e293b;
        font-weight: 700;
    }
    .profile-info-text p {
        margin: 0;
        font-size: 11px;
        color: #64748b;
    }
</style>

<aside class="sidebar">
    <div class="brand">
        <i class="fa-solid fa-leaf"></i> <span>EthioFarmer</span>
    </div>

    <div class="sidebar-profile">
        <img src="<?php echo $profile_img; ?>" alt="User">
        <div class="profile-info-text">
            <h4><?php echo htmlspecialchars($display_name); ?></h4>
            <p><?php echo ($lang == 'am') ? 'አምራች ገበሬ' : 'Farmer'; ?></p>
        </div>
    </div>

    <nav>
        <div class="nav-item <?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>">
            <a href="dashboard.php" class="nav-link">
                <i class="fa-solid fa-house"></i> 
                <span><?php echo $text[$lang]['home']; ?></span>
            </a>
        </div>

        <div class="nav-item <?php echo ($current_page == 'market_price.php') ? 'active' : ''; ?>">
            <a href="market_price.php" class="nav-link">
                <i class="fa-solid fa-chart-pie"></i> 
                <span><?php echo $text[$lang]['market_price']; ?></span>
            </a>
        </div>

        <div class="nav-item <?php echo ($current_page == 'my_products.php') ? 'active' : ''; ?>">
            <a href="my_products.php" class="nav-link">
                <i class="fa-solid fa-boxes-stacked"></i> 
                <span><?php echo $text[$lang]['my_products']; ?></span>
            </a>
        </div>

        <div class="nav-item <?php echo ($current_page == 'view_orders.php') ? 'active' : ''; ?>">
            <a href="view_orders.php" class="nav-link" style="display: flex; align-items: center; justify-content: space-between; width: 100%;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <i class="fa-solid fa-cart-shopping"></i> 
                    <span><?php echo ($lang == 'am') ? 'ትዕዛዞች' : 'Orders'; ?></span>
                </div>
                <?php if ($new_orders_count > 0): ?>
                    <span class="badge" style="background: #ef4444; color: white; border-radius: 50%; padding: 2px 8px; font-size: 0.7rem; font-weight: bold; min-width: 20px; text-align: center;">
                        <?php echo $new_orders_count; ?>
                    </span>
                <?php endif; ?>
            </a>
        </div>

        <div class="nav-item <?php echo ($current_page == 'messages.php') ? 'active' : ''; ?>">
            <a href="messages.php" class="nav-link">
                <i class="fa-solid fa-comment"></i> 
                <span><?php echo $text[$lang]['messages']; ?></span>
            </a>
        </div>

        <div class="nav-item <?php echo ($current_page == 'profile.php') ? 'active' : ''; ?>">
            <a href="profile.php" class="nav-link">
                <i class="fa-solid fa-gear"></i> 
                <span><?php echo $text[$lang]['profile']; ?></span>
            </a>
        </div>
    </nav>
</aside>