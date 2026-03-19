<?php
/**
 * Advanced Multi-language Consumer Dashboard with Delivery Notifications
 * Path: consumer/dashboard.php
 */
ob_start();
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';

// 1. Language Handling
if (isset($_GET['lang'])) {
    $_SESSION['lang'] = $_GET['lang'];
}
$lang = $_SESSION['lang'] ?? 'en';

// Full Translation Dictionary
$words = [
    'en' => [
        'market' => 'Marketplace',
        'my_orders' => 'My Orders',
        'delivery_bids' => 'Delivery Offers', // New
        'my_basket' => 'My Basket',
        'messages' => 'Messages',
        'settings' => 'Settings',
        'logout' => 'Logout',
        'search_placeholder' => 'Search for crops, vegetables, fruits...',
        'available_crops' => 'Available Products',
        'view_details' => 'View Details',
        'seller' => 'Seller',
        'unit' => 'ETB/KG',
        'stock' => 'KG left',
        'welcome' => 'Welcome back',
        'profile' => 'Profile',
        'account_type' => 'Consumer Account',
        'confirm_logout' => 'Are you sure you want to exit?',
        'no_results' => 'No products found matching your search.'
    ],
    'am' => [
        'market' => 'የገበያ ቦታ',
        'my_orders' => 'ትዕዛዞቼ',
        'delivery_bids' => 'የትራንስፖርት ጥያቄዎች', // New
        'my_basket' => 'ቅርጫቴ',
        'messages' => 'መልዕክቶች',
        'settings' => 'ቅንብሮች',
        'logout' => 'ውጣ',
        'search_placeholder' => 'ምርቶችን እዚህ ይፈልጉ...',
        'available_crops' => 'የሚሸጡ ምርቶች',
        'view_details' => 'ዝርዝር ይመልከቱ',
        'seller' => 'ሻጭ',
        'unit' => 'ብር በኪሎ',
        'stock' => 'ኪሎ ቀሪ',
        'welcome' => 'እንኳን ደህና መጡ',
        'profile' => 'ፕሮፋይል',
        'account_type' => 'የደንበኛ አካውንት',
        'confirm_logout' => 'በእርግጥ መውጣት ይፈልጋሉ?',
        'no_results' => 'ምንም የተገኘ ምርት የለም።'
    ]
];

// 2. Auth Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'consumer') {
    header("Location: ../index.php");
    exit();
}

$database = new Database();
$conn = $database->getConnection();
$user_id = $_SESSION['user_id'];

// 3. Fetch User Details
$user_stmt = $conn->prepare("SELECT fullname, profile_pic, email FROM users WHERE id = :id");
$user_stmt->execute(['id' => $user_id]);
$user = $user_stmt->fetch(PDO::FETCH_ASSOC);

// 4. Notification Logic: Count Pending Transport Bids
// This checks the 'bids' table only for offers linked to THIS consumer's orders
try {
    $notif_sql = "SELECT COUNT(*) 
                  FROM bids b
                  JOIN products p ON b.product_id = p.id
                  JOIN orders o ON p.id = o.product_id
                  WHERE b.status = 'pending' AND o.consumer_id = :cid";
    $notif_stmt = $conn->prepare($notif_sql);
    $notif_stmt->execute(['cid' => $user_id]);
    $pending_bids_count = (int)$notif_stmt->fetchColumn();
} catch (PDOException $e) {
    $pending_bids_count = 0;
}

// 5. Product Fetching with Search & Filters
$search = $_GET['search'] ?? '';
$cat_filter = $_GET['category'] ?? 'All';

$query = "SELECT p.*, u.fullname as seller_name, u.role as seller_role 
          FROM products p 
          JOIN users u ON p.farmer_id = u.id 
          WHERE p.quantity > 0";

if (!empty($search)) {
    $query .= " AND (p.crop_name LIKE :search OR p.description LIKE :search OR p.location LIKE :search)";
}
if ($cat_filter !== 'All') {
    $query .= " AND p.category = :category";
}

$query .= " ORDER BY p.id DESC";
$stmt = $conn->prepare($query);

$params = [];
if (!empty($search)) $params['search'] = "%$search%";
if ($cat_filter !== 'All') $params['category'] = $cat_filter;

$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 6. Cart Count
$cart_count = isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0;
?>

<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EthioFarmer | <?php echo $words[$lang]['market']; ?></title>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary: #10b981;
            --primary-dark: #059669;
            --secondary: #1e293b;
            --accent: #f59e0b;
            --bg-light: #f8fafc;
            --white: #ffffff;
            --sidebar-width: 280px;
            --transition: all 0.3s ease;
        }

        body {
            margin: 0;
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--bg-light);
            color: var(--secondary);
            display: flex;
        }

        /* --- SIDEBAR STYLING --- */
        .sidebar {
            width: var(--sidebar-width);
            background: var(--secondary);
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            color: var(--white);
            display: flex;
            flex-direction: column;
            z-index: 1000;
        }

        .sidebar-profile {
            padding: 30px 20px;
            text-align: center;
            background: rgba(0,0,0,0.2);
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }

        .sidebar-profile img {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--primary);
            margin-bottom: 15px;
        }

        .sidebar-profile h3 { margin: 0; font-size: 1.1rem; font-weight: 700; }
        .sidebar-profile p { margin: 5px 0 0; font-size: 0.8rem; color: #94a3b8; }

        .sidebar-nav { flex: 1; padding: 20px; overflow-y: auto; max-height: calc(100vh - 200px); }

        .nav-link {
            display: flex;
            align-items: center;
            justify-content: space-between; /* To allow badge placement */
            padding: 14px 18px;
            color: #94a3b8;
            text-decoration: none;
            border-radius: 12px;
            margin-bottom: 8px;
            font-weight: 600;
            transition: var(--transition);
        }

        .nav-link:hover, .nav-link.active {
            background: var(--primary);
            color: white;
        }

        .nav-link-content { display: flex; align-items: center; gap: 15px; }

        /* Notification Badge */
        .notif-badge {
            background: #ef4444;
            color: white;
            font-size: 0.7rem;
            padding: 2px 7px;
            border-radius: 50%;
            font-weight: 800;
            box-shadow: 0 2px 5px rgba(239, 68, 68, 0.4);
        }

        /* --- MAIN CONTENT STYLING --- */
        .main-content {
            margin-left: var(--sidebar-width);
            width: calc(100% - var(--sidebar-width));
            padding: 0;
        }

        .top-header {
            background: var(--white);
            padding: 15px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 900;
            box-shadow: 0 2px 10px rgba(0,0,0,0.02);
        }

        .header-left h1 { margin: 0; font-size: 1.4rem; font-weight: 800; }
        .header-right { display: flex; align-items: center; gap: 20px; }

        .lang-toggle { display: flex; background: #f1f5f9; padding: 4px; border-radius: 10px; }
        .lang-btn { padding: 6px 12px; border-radius: 8px; text-decoration: none; font-size: 0.8rem; font-weight: 700; color: var(--secondary); }
        .lang-btn.active { background: var(--white); box-shadow: 0 2px 5px rgba(0,0,0,0.1); }

        .cart-badge { position: relative; font-size: 1.3rem; color: var(--secondary); text-decoration: none; }
        .cart-badge span { position: absolute; top: -8px; right: -10px; background: #ef4444; color: white; font-size: 0.7rem; padding: 2px 6px; border-radius: 50%; border: 2px solid white; }

        .container { padding: 40px; }
        .search-section { background: var(--white); padding: 30px; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.03); margin-bottom: 40px; }
        .search-form { display: flex; gap: 15px; }
        .search-form input { flex: 1; padding: 15px 20px; border: 1px solid #e2e8f0; border-radius: 12px; outline: none; font-size: 1rem; }
        .search-form button { background: var(--primary); color: white; border: none; padding: 0 30px; border-radius: 12px; font-weight: 700; cursor: pointer; }

        /* Product Cards */
        .product-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 30px; }
        .product-card { background: var(--white); border-radius: 25px; overflow: hidden; border: 1px solid #e2e8f0; transition: var(--transition); }
        .product-card:hover { transform: translateY(-10px); box-shadow: 0 20px 40px rgba(0,0,0,0.08); }
        .card-img-wrapper { position: relative; }
        .product-img { width: 100%; height: 220px; object-fit: cover; }
        .price-badge { position: absolute; bottom: 15px; right: 15px; background: var(--white); padding: 8px 15px; border-radius: 12px; font-weight: 800; color: var(--primary); box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .card-content { padding: 25px; }
        .card-content h3 { margin: 0 0 10px 0; font-size: 1.25rem; }
        .meta-info { display: flex; align-items: center; gap: 10px; font-size: 0.85rem; color: #94a3b8; margin-bottom: 15px; }
        .stock-indicator { padding: 5px 10px; border-radius: 8px; font-size: 0.75rem; font-weight: 700; background: #ecfdf5; color: var(--primary); display: inline-block; margin-bottom: 20px; }
        .low-stock { background: #fef2f2; color: #ef4444; }
        .view-btn { display: block; text-align: center; background: var(--secondary); color: white; text-decoration: none; padding: 14px; border-radius: 15px; font-weight: 700; transition: var(--transition); }
        .view-btn:hover { background: var(--primary); }

        .logout-section { margin-top: auto; padding: 20px; border-top: 1px solid rgba(255,255,255,0.05); }
        .logout-link { display: flex; align-items: center; gap: 15px; color: #ef4444; text-decoration: none; padding: 14px 18px; font-weight: 700; border-radius: 12px; }
        .logout-link:hover { background: rgba(239, 68, 68, 0.1); }
    </style>
</head>
<body>

    <aside class="sidebar">
        <div class="sidebar-profile">
            <?php 
                $profile_img = !empty($user['profile_pic']) ? "../uploads/".$user['profile_pic'] : "https://ui-avatars.com/api/?name=".urlencode($user['fullname'])."&background=10b981&color=fff";
            ?>
            <img src="<?php echo $profile_img; ?>" alt="User">
            <h3><?php echo htmlspecialchars($user['fullname']); ?></h3>
            <p><?php echo $words[$lang]['account_type']; ?></p>
        </div>

        <nav class="sidebar-nav">
            <a href="dashboard.php" class="nav-link active">
                <div class="nav-link-content">
                    <i class="fa-solid fa-house-chimney"></i> <?php echo $words[$lang]['market']; ?>
                </div>
            </a>
            
            <a href="cart.php" class="nav-link">
                <div class="nav-link-content">
                    <i class="fa-solid fa-basket-shopping"></i> <?php echo $words[$lang]['my_basket']; ?>
                </div>
            </a>

            <a href="manage_bids.php" class="nav-link">
                <div class="nav-link-content">
                    <i class="fa-solid fa-truck-fast"></i> <?php echo $words[$lang]['delivery_bids']; ?>
                </div>
                <?php if($pending_bids_count > 0): ?>
                    <span class="notif-badge"><?php echo $pending_bids_count; ?></span>
                <?php endif; ?>
            </a>

            <a href="my_orders.php" class="nav-link">
                <div class="nav-link-content">
                    <i class="fa-solid fa-bag-shopping"></i> <?php echo $words[$lang]['my_orders']; ?>
                </div>
            </a>

            <a href="chat.php" class="nav-link">
                <div class="nav-link-content">
                    <i class="fa-solid fa-comment-dots"></i> <?php echo $words[$lang]['messages']; ?>
                </div>
            </a>

            <a href="settings.php" class="nav-link">
                <div class="nav-link-content">
                    <i class="fa-solid fa-gear"></i> <?php echo $words[$lang]['settings']; ?>
                </div>
            </a>
        </nav>

         <div class="logout-section">
            <a href="../logout.php" class="logout-link" onclick="return confirm('<?php echo $words[$lang]['confirm_logout']; ?>')">
                <i class="fa-solid fa-arrow-right-from-bracket"></i> <?php echo $words[$lang]['logout']; ?>
            </a>
        </div>
    </aside>

    <main class="main-content">
        <header class="top-header">
            <div class="header-left">
                <h1>EthioFarmer <span style="color: var(--primary);">.</span></h1>
            </div>

            <div class="header-right">
                <div class="lang-toggle">
                    <a href="?lang=en" class="lang-btn <?php echo $lang == 'en' ? 'active' : ''; ?>">EN</a>
                    <a href="?lang=am" class="lang-btn <?php echo $lang == 'am' ? 'active' : ''; ?>">አማ</a>
                </div>

                <a href="cart.php" class="cart-badge">
                    <i class="fa-solid fa-cart-shopping"></i>
                    <?php if($cart_count > 0): ?>
                        <span><?php echo $cart_count; ?></span>
                    <?php endif; ?>
                </a>
            </div>
        </header>

        <div class="container">
            <section class="search-section">
                <form action="" method="GET" class="search-form">
                    <input type="text" name="search" placeholder="<?php echo $words[$lang]['search_placeholder']; ?>" value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </button>
                </form>
            </section>

            <h2 style="margin-bottom: 30px; font-weight: 800;"><?php echo $words[$lang]['available_crops']; ?></h2>

            <div class="product-grid">
                <?php if (count($products) > 0): ?>
                    <?php foreach ($products as $p): ?>
                        <div class="product-card">
                            <div class="card-img-wrapper">
                                <?php 
                                    $img = !empty($p['image']) ? "../uploads/".$p['image'] : "../assets/img/default_crop.jpg";
                                ?>
                                <img src="<?php echo $img; ?>" class="product-img" onerror="this.src='../assets/img/default_crop.jpg'">
                                <div class="price-badge">
                                    <?php echo number_format($p['price_per_kg'], 2); ?> ETB
                                </div>
                            </div>
                            
                            <div class="card-content">
                                <h3><?php echo htmlspecialchars($p['crop_name']); ?></h3>
                                
                                <div class="meta-info">
                                    <i class="fa-solid fa-user-tie"></i> 
                                    <span><?php echo $words[$lang]['seller']; ?>: <b><?php echo htmlspecialchars($p['seller_name']); ?></b></span>
                                </div>

                                <div class="meta-info">
                                    <i class="fa-solid fa-location-dot"></i> 
                                    <span><?php echo htmlspecialchars($p['location']); ?></span>
                                </div>

                                <div class="stock-indicator <?php echo ($p['quantity'] < 10) ? 'low-stock' : ''; ?>">
                                    <i class="fa-solid fa-cubes-stacked"></i> 
                                    <?php echo $p['quantity']; ?> <?php echo $words[$lang]['stock']; ?>
                                </div>

                                <a href="view_product.php?id=<?php echo $p['id']; ?>" class="view-btn">
                                    <?php echo $words[$lang]['view_details']; ?>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="grid-column: 1/-1; text-align: center; padding: 100px;">
                        <i class="fa-solid fa-box-open fa-5x" style="color: #cbd5e1; margin-bottom: 20px;"></i>
                        <p style="color: #94a3b8; font-size: 1.2rem;"><?php echo $words[$lang]['no_results']; ?></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

</body>
</html>