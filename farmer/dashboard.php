<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../db/Database.php'; 
require_once '../language_config.php';

if (isset($_GET['lang'])) {
    $_SESSION['lang'] = $_GET['lang'];
    header("Location: dashboard.php");
    exit();
}

$database = new Database();
$conn = $database->getConnection(); 

if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

$fullname = $_SESSION['fullname'];
$farmer_id = $_SESSION['user_id'];

try {
    $query = "SELECT COUNT(*) as total_products, IFNULL(SUM(quantity), 0) as total_kg 
              FROM products WHERE farmer_id = :farmer_id";
    $stmt = $conn->prepare($query);
    $stmt->execute([':farmer_id' => $farmer_id]);
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) { 
    $stats = ['total_products' => 0, 'total_kg' => 0]; 
}
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EthioFarmer | Premium Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap');

        :root {
            --primary: #10b981;
            --primary-dark: #059669;
            --bg-main: #f9fafb;
            --sidebar-bg: #ffffff;
            --text-dark: #111827;
            --text-muted: #6b7280;
            --radius: 16px;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            margin: 0;
            background-color: var(--bg-main);
            display: flex;
            color: var(--text-dark);
            letter-spacing: -0.01em;
        }

        /* --- Elegant Sidebar --- */
        .sidebar {
            width: 280px;
            background: var(--sidebar-bg);
            height: 100vh;
            position: fixed;
            display: flex;
            flex-direction: column;
            border-right: 1px solid rgba(0,0,0,0.05);
            padding: 0 20px;
        }

        .brand-section {
            padding: 40px 15px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 20px;
            font-weight: 800;
            color: var(--primary);
        }

        .user-profile-box {
            background: #f3f4f6;
            padding: 15px;
            border-radius: var(--radius);
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 30px;
        }

        .user-profile-box img {
            width: 44px; height: 44px;
            border-radius: 12px;
            object-fit: cover;
        }

        .nav-group { list-style: none; padding: 0; margin: 0; }
        .nav-item { margin-bottom: 4px; }
        .nav-link {
            display: flex; align-items: center; padding: 12px 15px;
            color: var(--text-muted); text-decoration: none; border-radius: 12px;
            font-weight: 500; transition: all 0.2s ease;
        }

        .nav-link i { font-size: 18px; width: 24px; }
        .nav-link:hover, .nav-item.active .nav-link {
            background: rgba(16, 185, 129, 0.08);
            color: var(--primary);
        }

        /* --- Main Content --- */
        .main-wrapper {
            margin-left: 280px;
            flex: 1;
            padding: 0 40px 40px;
        }

        .top-navbar {
            height: 90px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .top-navbar .search-bar {
            background: #fff;
            padding: 10px 20px;
            border-radius: 12px;
            width: 350px;
            display: flex;
            align-items: center;
            gap: 10px;
            border: 1px solid #eee;
        }

        .top-navbar .search-bar input {
            border: none; outline: none; width: 100%; font-family: inherit;
        }

        .navbar-actions { display: flex; align-items: center; gap: 20px; }

        .logout-pill {
            background: #fee2e2;
            color: #dc2626;
            padding: 10px 20px;
            border-radius: 30px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: 0.3s;
        }
        .logout-pill:hover { background: #fca5a5; }

        /* --- Premium Cards --- */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
            margin-top: 20px;
        }

        .glass-card {
            background: white;
            padding: 30px;
            border-radius: 24px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.02);
            border: 1px solid rgba(0,0,0,0.03);
            position: relative;
            overflow: hidden;
        }

        .glass-card h3 { font-size: 14px; color: var(--text-muted); margin: 0; text-transform: uppercase; letter-spacing: 0.5px; }
        .glass-card .num { font-size: 36px; font-weight: 700; display: block; margin-top: 15px; }

        .quick-action-card {
            background: linear-gradient(135deg, var(--primary), #3b82f6);
            color: white;
            padding: 30px;
            border-radius: 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 30px;
        }

        .btn-white {
            background: white; color: var(--primary);
            padding: 12px 25px; border-radius: 12px;
            text-decoration: none; font-weight: 700;
        }

    </style>
</head>
<body>

    <aside class="sidebar">
        <div class="brand-section">
            <i class="fa-solid fa-compass-drafting"></i>
            <span>EthioFarmer</span>
        </div>

        <div class="user-profile-box">
            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($fullname); ?>&background=10b981&color=fff&bold=true" alt="Avatar">
            <div class="info">
                <div style="font-weight:700; font-size:14px;"><?php echo $fullname; ?></div>
                <div style="font-size:12px; color:var(--text-muted);">Verified Merchant</div>
            </div>
        </div>
        
        <nav>
            <ul class="nav-group">
                <li class="nav-item active"><a href="dashboard.php" class="nav-link"><i class="fa-solid fa-house-user"></i> &nbsp; Overview</a></li>
                <li class="nav-item"><a href="market_price.php" class="nav-link"><i class="fa-solid fa-chart-pie"></i> &nbsp; Market Hub</a></li>
                <li class="nav-item"><a href="my_products.php" class="nav-link"><i class="fa-solid fa-boxes-stacked"></i> &nbsp; Inventory</a></li>
                <li class="nav-item"><a href="messages.php" class="nav-link"><i class="fa-solid fa-comment-nodes"></i> &nbsp; Messages</a></li>
                <li class="nav-item"><a href="profile.php" class="nav-link"><i class="fa-solid fa-sliders"></i> &nbsp; Settings</a></li>
            </ul>
        </nav>
    </aside>

    <main class="main-wrapper">
        <header class="top-navbar">
            <div class="search-bar">
                <i class="fa fa-search" style="color:#9ca3af;"></i>
                <input type="text" placeholder="Search orders, crops or analytics...">
            </div>
            
            <div class="navbar-actions">
                <div style="background: #fff; border-radius: 10px; padding: 5px; border: 1px solid #eee;">
                    <a href="?lang=en" style="padding:5px 10px; text-decoration:none; font-weight:700; font-size:12px; color: <?php echo $lang=='en' ? 'var(--primary)' : '#ccc'; ?>">EN</a>
                    <a href="?lang=am" style="padding:5px 10px; text-decoration:none; font-weight:700; font-size:12px; color: <?php echo $lang=='am' ? 'var(--primary)' : '#ccc'; ?>">አማ</a>
                </div>
                <a href="../logout.php" class="logout-pill">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i> Logout
                </a>
            </div>
        </header>

        <div style="margin-top: 20px;">
            <h1 style="font-size: 32px; font-weight: 800; margin: 0;">Welcome back, <?php echo explode(' ', $fullname)[0]; ?>!</h1>
            <p style="color: var(--text-muted);">Monitor your farm performance and market trends in real-time.</p>
        </div>

        <div class="stats-grid">
            <div class="glass-card">
                <h3>Live Listings</h3>
                <span class="num"><?php echo $stats['total_products']; ?></span>
                <div style="margin-top:10px; font-size:12px; color:var(--primary);"><i class="fa fa-arrow-up"></i> 12% increase</div>
            </div>
            <div class="glass-card">
                <h3>Total Inventory</h3>
                <span class="num"><?php echo number_format($stats['total_kg']); ?> <small style="font-size:16px; font-weight:400; color:#999;">KG</small></span>
                <div style="margin-top:10px; font-size:12px; color:var(--text-muted);">Across all locations</div>
            </div>
            <div class="glass-card">
                <h3>Account Security</h3>
                <span class="num" style="color: var(--primary); font-size: 24px; margin-top: 25px;">
                    <i class="fa-solid fa-shield-check"></i> High
                </span>
            </div>
        </div>

        <div class="quick-action-card">
            <div>
                <h2 style="margin:0;">Ready to sell more?</h2>
                <p style="margin:5px 0 0 0; opacity:0.9;">List your new harvest today and reach more buyers.</p>
            </div>
            <a href="my_products.php" class="btn-white">Add New Product</a>
        </div>
    </main>

</body>
</html>