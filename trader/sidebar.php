<?php
/**
 * Sidebar & Top Header component for Trader Dashboard
 * Features: Multi-language support and Top-right Logout/Language controls
 * Path: trader/sidebar.php
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Handle Language Switching logic via URL BEFORE any output
if (isset($_GET['lang'])) {
    $_SESSION['lang'] = $_GET['lang'];
    // Redirect to same page to clear GET parameter
    $clean_url = strtok($_SERVER['REQUEST_URI'], '?');
    header("Location: $clean_url");
    exit();
}

require_once '../db/Database.php';

$database = new Database();
$conn = $database->getConnection();

$user_id = $_SESSION['user_id'] ?? 0;
$lang = $_SESSION['lang'] ?? 'am';

// Translation logic for menu items
$menu = [
    'en' => [
        'brand' => 'EthioFarmer',
        'dash' => 'Dashboard',
        'market' => 'Marketplace',
        'my_orders' => 'My Orders',
        'sales_orders' => 'Sales Orders',
        'add_product' => 'Post Product',
        'trans' => 'Transport',
        'msg' => 'Messages',
        'profile' => 'Profile',
        'logout' => 'Logout'
    ],
    'am' => [
        'brand' => 'ኢትዮ-ገበሬ',
        'dash' => 'ዳሽቦርድ',
        'market' => 'ገበያ',
        'my_orders' => 'ግዢ ትዕዛዞች',
        'sales_orders' => 'ሽያጭ ትዕዛዞች',
        'add_product' => 'ምርት መመዝገቢያ',
        'trans' => 'ትራንስፖርት',
        'msg' => 'መልዕክቶች',
        'profile' => 'ፕሮፋይል',
        'logout' => 'ውጣ'
    ]
];
$current_page = basename($_SERVER['PHP_SELF']);

// Fetch user data for the sidebar profile section
$stmt = $conn->prepare("SELECT fullname, profile_pic FROM users WHERE id = :id");
$stmt->execute([':id' => $user_id]);
$sidebar_user = $stmt->fetch(PDO::FETCH_ASSOC);

$display_name = $sidebar_user ? explode(' ', $sidebar_user['fullname'])[0] : "Trader";

// Handle profile picture path
$profile_img = (!empty($sidebar_user['profile_pic'])) 
                ? "../uploads/profile_pics/" . $sidebar_user['profile_pic'] 
                : "https://ui-avatars.com/api/?name=".urlencode($display_name)."&background=10b981&color=fff";
?>

<style>
    :root {
        --primary: #10b981;
        --sidebar-width: 260px;
        --top-height: 70px;
    }

    /* Fixed Top Header Styling */
    .top-header {
        position: fixed;
        top: 0;
        right: 0;
        left: var(--sidebar-width);
        height: var(--top-height);
        background: #ffffff;
        display: flex;
        align-items: center;
        justify-content: flex-end; /* Align to the right corner */
        padding: 0 40px;
        border-bottom: 1px solid #f1f5f9;
        z-index: 1000;
        box-shadow: 0 2px 4px rgba(0,0,0,0.02);
    }

    .header-controls {
        display: flex;
        align-items: center;
        gap: 20px;
    }

    /* Language Switcher Styling */
    .lang-switcher {
        display: flex;
        background: #f1f5f9;
        padding: 4px;
        border-radius: 10px;
    }

    .lang-switcher a {
        padding: 6px 12px;
        text-decoration: none;
        font-size: 13px;
        font-weight: 700;
        color: #64748b;
        border-radius: 8px;
        transition: 0.3s;
    }

    .lang-switcher a.active {
        background: white;
        color: var(--primary);
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }

    /* Top Logout Button */
    .top-logout {
        color: #ef4444;
        text-decoration: none;
        font-weight: 700;
        font-size: 14px;
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 8px 15px;
        border-radius: 10px;
        background: #fef2f2;
        transition: 0.3s;
    }

    .top-logout:hover {
        background: #ef4444;
        color: #ffffff;
    }

    /* Sidebar Styling */
    .sidebar {
        width: var(--sidebar-width);
        background: #ffffff;
        height: 100vh;
        position: fixed; 
        left: 0;
        top: 0;
        padding: 25px 15px;
        border-right: 1px solid #f1f5f9;
        display: flex;
        flex-direction: column;
        z-index: 9999; 
        box-shadow: 4px 0 10px rgba(0,0,0,0.02);
    }

    .brand {
        font-size: 22px;
        font-weight: 800;
        color: var(--primary);
        margin-bottom: 30px;
        display: flex;
        align-items: center;
        gap: 12px;
        padding-left: 10px;
    }

    .sidebar-profile {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 15px;
        background: #f8fafc;
        border-radius: 16px;
        margin-bottom: 30px;
        border: 1px solid #f1f5f9;
    }

    .sidebar-profile img {
        width: 45px;
        height: 45px;
        border-radius: 12px;
        object-fit: cover;
    }

    .nav-list {
        display: flex;
        flex-direction: column;
        gap: 8px;
        list-style: none;
        padding: 0;
        flex: 1;
        overflow-y: auto;
        max-height: calc(100vh - 250px);
    }

    .nav-item {
        text-decoration: none;
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 14px 18px;
        border-radius: 12px;
        color: #64748b;
        font-weight: 600;
        transition: all 0.3s ease;
    }

    .nav-item:hover, .nav-item.active {
        background: rgba(16, 185, 129, 0.08);
        color: var(--primary);
    }

    /* Padding for main pages to avoid being hidden by top-header */
    body {
        padding-top: var(--top-height);
    }

    @media (max-width: 992px) {
        .sidebar { width: 80px; }
        .top-header { left: 80px; }
        .sidebar-profile, .nav-item span, .brand span { display: none; }
    }
</style>

<header class="top-header">
    <div class="header-controls">
        <div class="lang-switcher">
            <a href="?lang=am" class="<?php echo ($lang == 'am') ? 'active' : ''; ?>">አማርኛ</a>
            <a href="?lang=en" class="<?php echo ($lang == 'en') ? 'active' : ''; ?>">EN</a>
        </div>
        
        <a href="../logout.php" class="top-logout">
            <i class="fa-solid fa-right-from-bracket"></i>
            <span><?php echo $menu[$lang]['logout']; ?></span>
        </a>
    </div>
</header>

<aside class="sidebar">
    <div class="brand">
        <i class="fa-solid fa-leaf"></i> <span><?php echo $menu[$lang]['brand']; ?></span>
    </div>

    <div class="sidebar-profile">
        <img src="<?php echo $profile_img; ?>" alt="User">
        <div class="profile-info-text" style="overflow:hidden;">
            <h4 style="margin:0; font-size:14px;"><?php echo htmlspecialchars($display_name); ?></h4>
            <p style="margin:0; font-size:11px; color:#64748b;">Trader (ነጋዴ)</p>
        </div>
    </div>

    <nav class="nav-list">
        <a href="dashboard.php" class="nav-item <?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>">
            <i class="fa-solid fa-house"></i> <span><?php echo $menu[$lang]['dash']; ?></span>
        </a>
        <a href="market.php" class="nav-item <?php echo ($current_page == 'market.php' || $current_page == 'view_details.php') ? 'active' : ''; ?>">
            <i class="fa-solid fa-shop"></i> <span><?php echo $menu[$lang]['market']; ?></span>
        </a>
        <a href="add_product.php" class="nav-item <?php echo ($current_page == 'add_product.php') ? 'active' : ''; ?>">
            <i class="fa-solid fa-plus-circle"></i> <span><?php echo $menu[$lang]['add_product']; ?></span>
        </a>
        <a href="my_orders.php" class="nav-item <?php echo ($current_page == 'my_orders.php') ? 'active' : ''; ?>">
            <i class="fa-solid fa-cart-shopping"></i> <span><?php echo $menu[$lang]['my_orders']; ?></span>
        </a>
        <a href="view_orders.php" class="nav-item <?php echo ($current_page == 'view_orders.php') ? 'active' : ''; ?>">
            <i class="fa-solid fa-bag-shopping"></i> <span><?php echo $menu[$lang]['sales_orders']; ?></span>
        </a>
        <a href="view_transport_bids.php" class="nav-item <?php echo ($current_page == 'view_transport_bids.php') ? 'active' : ''; ?>">
            <i class="fa-solid fa-truck"></i> <span><?php echo $menu[$lang]['trans']; ?></span>
        </a>
        <a href="messages.php" class="nav-item <?php echo ($current_page == 'messages.php') ? 'active' : ''; ?>">
            <i class="fa-solid fa-comment"></i> <span><?php echo $menu[$lang]['msg']; ?></span>
        </a>
        <a href="profile.php" class="nav-item <?php echo ($current_page == 'profile.php') ? 'active' : ''; ?>">
            <i class="fa-solid fa-user"></i> <span><?php echo $menu[$lang]['profile']; ?></span>
        </a>
    </nav>
</aside>