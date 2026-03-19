<?php
/**
 * Advanced Professional Transporter Dashboard
 * Layout: Top-Header Navigation with Integrated Sidebar
 */

if (session_status() === PHP_SESSION_NONE) { 
    session_start(); 
}

require_once '../db/Database.php';

// 1. Connection & Auth
try {
    $database = new Database();
    $conn = $database->getConnection();
} catch (Exception $e) {
    die("Database failure.");
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'transporter') {
    header("Location: ../index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// 2. Fetch User Data
try {
    $user_stmt = $conn->prepare("SELECT fullname, profile_pic FROM users WHERE id = ?");
    $user_stmt->execute([$user_id]);
    $user = $user_stmt->fetch(PDO::FETCH_ASSOC);
    
    $profile_img = !empty($user['profile_pic']) ? '../upload/'.$user['profile_pic'] : 'https://ui-avatars.com/api/?name='.urlencode($user['fullname']).'&background=0f172a&color=fff';
} catch (PDOException $e) { $user = ['fullname' => 'Transporter']; }

// 3. Stats Engine
try {
    $pending = $conn->query("SELECT COUNT(*) FROM products WHERE transport_status = 'pending'")->fetchColumn();
    
    $active_stmt = $conn->prepare("SELECT COUNT(*) FROM bids WHERE transporter_id = ? AND status = 'accepted'");
    $active_stmt->execute([$user_id]);
    $active = $active_stmt->fetchColumn();

    $done_stmt = $conn->prepare("SELECT COUNT(*) FROM bids WHERE transporter_id = ? AND status = 'delivered'");
    $done_stmt->execute([$user_id]);
    $completed = $done_stmt->fetchColumn();
} catch (PDOException $e) { $pending = $active = $completed = 0; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transporter Dashboard | Ethio-Farmer</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --sidebar-width: 260px;
            --top-height: 70px;
            --primary: #0f172a;
            --accent: #f59e0b;
            --bg: #f8fafc;
        }

        body {
            font-family: 'Inter', sans-serif;
            margin: 0;
            background-color: var(--bg);
            display: flex;
        }

        /* --- Sidebar --- */
        .sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            background: var(--primary);
            color: white;
            position: fixed;
            left: 0;
            top: 0;
            display: flex;
            flex-direction: column;
            z-index: 1000;
        }

        .sidebar-brand {
            padding: 25px;
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--accent);
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }

        .nav-links {
            list-style: none;
            padding: 20px 0;
            margin: 0;
            flex-grow: 1;
        }

        .nav-links li a {
            padding: 15px 25px;
            display: flex;
            align-items: center;
            gap: 15px;
            color: #94a3b8;
            text-decoration: none;
            transition: all 0.3s;
        }

        .nav-links li.active a, .nav-links li a:hover {
            background: rgba(255,255,255,0.05);
            color: white;
            border-left: 4px solid var(--accent);
        }

        /* --- Top Header --- */
        .top-header {
            position: fixed;
            top: 0;
            right: 0;
            left: var(--sidebar-width);
            height: var(--top-height);
            background: white;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 30px;
            z-index: 999;
        }

        .user-profile-top {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .user-profile-top img {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            object-fit: cover;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .lang-select {
            border: 1px solid #e2e8f0;
            padding: 5px 10px;
            border-radius: 6px;
            font-size: 0.9rem;
            outline: none;
        }

        .logout-btn {
            color: #ef4444;
            text-decoration: none;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9rem;
        }

        /* --- Main Content --- */
        .main-wrapper {
            margin-left: var(--sidebar-width);
            margin-top: var(--top-height);
            width: 100%;
            padding: 40px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 16px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .stat-info h3 { margin: 0; color: #64748b; font-size: 0.9rem; text-transform: uppercase; }
        .stat-info p { margin: 5px 0 0; font-size: 1.8rem; font-weight: 700; color: var(--primary); }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
        }
    </style>
</head>
<body>

    <aside class="sidebar">
        <div class="sidebar-brand">
            <i class="fas fa-truck-moving"></i> ETHIO-TRANS
        </div>
        <ul class="nav-links">
            <li class="active"><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
            <li><a href="available_loads.php"><i class="fas fa-box"></i> Available Loads</a></li>
            <li><a href="my_trips.php"><i class="fas fa-route"></i> Active Trips</a></li>
            <li><a href="history.php"><i class="fas fa-history"></i> History</a></li>
            <li><a href="earnings.php"><i class="fas fa-wallet"></i> Earnings</a></li>
<li class="<?php echo (basename($_SERVER['PHP_SELF']) == 'messages.php') ? 'active' : ''; ?>">
            <a href="messages.php" style="position: relative;">
                <i class="fas fa-envelope"></i> <span>Messages</span>
                <?php
                // Optional: Fetch unread message count
                $unread_stmt = $conn->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0");
                $unread_stmt->execute([$_SESSION['user_id']]);
                $unread_count = $unread_stmt->fetchColumn();
                
                if ($unread_count > 0): ?>
                    <span class="msg-badge"><?php echo $unread_count; ?></span>
                <?php endif; ?>
            </a>
        </li>
            <li><a href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
        </ul>
    </aside>

    <header class="top-header">
        <div class="user-profile-top">
            <img src="<?php echo $profile_img; ?>" alt="User">
            <div>
                <span style="display: block; font-weight: 600; font-size: 0.95rem;"><?php echo htmlspecialchars($user['fullname']); ?></span>
                <span style="font-size: 0.8rem; color: #64748b;">Transporter Level 1</span>
            </div>
        </div>

        <div class="header-actions">
            <select class="lang-select">
                <option value="en">English</option>
                <option value="am">አማርኛ</option>
            </select>
            <a href="../logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </header>

    <main class="main-wrapper">
        <div style="margin-bottom: 30px;">
            <h2 style="margin: 0; color: var(--primary);">Fleet Overview</h2>
            <p style="color: #64748b;">Welcome back! Here's what's happening today.</p>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Available Marketplace</h3>
                    <p id="stat-pending"><?php echo $pending; ?></p>
                </div>
                <div class="stat-icon" style="background: #fff7ed; color: #f59e0b;">
                    <i class="fas fa-search-dollar"></i>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-info">
                    <h3>On-Route Shipments</h3>
                    <p><?php echo $active; ?></p>
                </div>
                <div class="stat-icon" style="background: #eff6ff; color: #3b82f6;">
                    <i class="fas fa-shipping-fast"></i>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-info">
                    <h3>Successful Deliveries</h3>
                    <p><?php echo $completed; ?></p>
                </div>
                <div class="stat-icon" style="background: #ecfdf5; color: #10b981;">
                    <i class="fas fa-check-circle"></i>
                </div>
            </div>
        </div>

        <div style="margin-top: 40px; background: white; padding: 100px; border-radius: 20px; border: 2px dashed #e2e8f0; text-align: center;">
            <i class="fas fa-chart-line" style="font-size: 3rem; color: #cbd5e1; margin-bottom: 20px;"></i>
            <h3 style="color: #94a3b8;">Detailed Analytics Coming Soon</h3>
        </div>
    </main>

    <script>
        // Real-time notification check (matches your existing logic)
        setInterval(async () => {
            try {
                const res = await fetch('check_notifications.php');
                const data = await res.json();
                if(data.status === 'success') {
                    document.getElementById('stat-pending').innerText = data.total_count;
                }
            } catch (e) {}
        }, 30000);
    </script>
</body>
</html>