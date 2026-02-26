<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

require_once '../db/Database.php';

// 1. Database Connection
$database = new Database();
$conn = $database->getConnection();

// 2. Auth Check: Only for Transporters
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'transporter') {
    header("Location: ../index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// 3. Fetch Advanced Profile Data
try {
    $user_query = "SELECT fullname, profile_pic, email FROM users WHERE id = :uid";
    $user_stmt = $conn->prepare($user_query);
    $user_stmt->execute(['uid' => $user_id]);
    $current_user = $user_stmt->fetch(PDO::FETCH_ASSOC);
    
    $profile_img = !empty($current_user['profile_pic']) 
        ? '../upload/' . $current_user['profile_pic'] 
        : 'https://ui-avatars.com/api/?name=' . urlencode($current_user['fullname']) . '&background=f59e0b&color=fff';
} catch (PDOException $e) {
    error_log($e->getMessage());
}

// 4. Advanced Analytics (Real-time Counts)
try {
    // New Load Requests from Traders
    $avail_stmt = $conn->query("SELECT COUNT(*) FROM products WHERE transport_status = 'pending' AND status = 'sold_out'");
    $available_loads = $avail_stmt->fetchColumn();

    // Active Jobs (Accepted Bids)
    $active_stmt = $conn->prepare("SELECT COUNT(*) FROM bids WHERE transporter_id = ? AND status = 'accepted'");
    $active_stmt->execute([$user_id]);
    $active_trips = $active_stmt->fetchColumn();

    // Total Earnings Calculation
    $earn_stmt = $conn->prepare("SELECT SUM(bid_amount) FROM bids WHERE transporter_id = ? AND status = 'delivered'");
    $earn_stmt->execute([$user_id]);
    $total_earnings = $earn_stmt->fetchColumn() ?: 0;
} catch (Exception $e) {
    $available_loads = $active_trips = $total_earnings = 0;
}

// 5. Fetch Pending Shipments (Latest Orders)
try {
    $loads_sql = "SELECT p.*, u.fullname as farmer_name 
                  FROM products p 
                  JOIN users u ON p.farmer_id = u.id 
                  WHERE p.transport_status = 'pending' 
                  AND p.status = 'sold_out'
                  ORDER BY p.created_at DESC";
    $loads_stmt = $conn->prepare($loads_sql);
    $loads_stmt->execute();
    $loads = $loads_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $loads = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transporter Dashboard | Ethio-Farmer</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary: #f59e0b; --dark: #0f172a; --sidebar: #1e293b; --bg: #f8fafc; --white: #ffffff; }
        body { background: var(--bg); font-family: 'Inter', sans-serif; margin: 0; display: flex; }
        
        /* Sidebar Styling */
        .sidebar { width: 280px; height: 100vh; background: var(--sidebar); color: white; position: fixed; transition: 0.3s; z-index: 1000; }
        .sidebar-header { padding: 30px 20px; text-align: center; border-bottom: 1px solid #334155; }
        .sidebar-header h2 { color: var(--primary); font-size: 1.5rem; margin: 0; }
        
        .profile-section { padding: 25px 20px; border-bottom: 1px solid #334155; text-align: center; }
        .profile-section img { width: 80px; height: 80px; border-radius: 50%; border: 3px solid var(--primary); margin-bottom: 10px; object-fit: cover; }
        .profile-section h4 { margin: 5px 0; font-size: 1rem; color: white; }
        .profile-section p { font-size: 0.8rem; color: #94a3b8; margin: 0; }

        .nav-links { list-style: none; padding: 20px; margin: 0; }
        /* Link styling for sidebar items */
        .nav-links a { text-decoration: none; color: inherit; display: block; width: 100%; }
        .nav-links li { padding: 15px; border-radius: 10px; margin-bottom: 8px; cursor: pointer; transition: 0.3s; display: flex; align-items: center; gap: 12px; color: #cbd5e1; }
        .nav-links li:hover, .nav-links li.active { background: var(--primary); color: var(--dark); font-weight: 600; }
        .nav-links li:hover i { color: var(--dark); }

        /* Main Content */
        .main-content { margin-left: 280px; width: calc(100% - 280px); padding: 40px; box-sizing: border-box; }
        
        /* Top Header */
        .header-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; }
        .welcome-msg h1 { font-size: 1.8rem; color: var(--dark); margin: 0; }
        .actions { display: flex; align-items: center; gap: 20px; }

        .notif-btn { position: relative; background: white; padding: 12px; border-radius: 12px; box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1); cursor: pointer; border: none; }
        .badge { position: absolute; top: -5px; right: -5px; background: #ef4444; color: white; border-radius: 50%; padding: 3px 7px; font-size: 0.7rem; font-weight: bold; border: 2px solid white; }

        .logout-btn { background: #fee2e2; color: #dc2626; padding: 12px 20px; border-radius: 12px; text-decoration: none; font-weight: 600; transition: 0.3s; display: flex; align-items: center; gap: 8px; }
        .logout-btn:hover { background: #fecaca; }

        /* Stats Grid */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 25px; margin-bottom: 40px; }
        .card { background: var(--white); padding: 30px; border-radius: 20px; box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.05); display: flex; align-items: center; gap: 20px; }
        .icon-box { width: 60px; height: 60px; border-radius: 15px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; }
        
        /* Tables */
        .table-container { background: var(--white); padding: 30px; border-radius: 24px; box-shadow: 0 10px 15px -3px rgb(0 0 0 / 0.05); }
        .table-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 15px; color: #64748b; font-size: 0.85rem; text-transform: uppercase; border-bottom: 2px solid #f1f5f9; }
        td { padding: 20px 15px; border-bottom: 1px solid #f1f5f9; color: #334155; }
        
        /* Action Button */
        .bid-btn { background: var(--dark); color: white; border: none; padding: 10px 20px; border-radius: 10px; cursor: pointer; transition: 0.3s; font-weight: 500; text-decoration: none; display: inline-block; }
        .bid-btn:hover { background: var(--primary); color: var(--dark); }

        /* Toast Popup */
        #toast { visibility: hidden; min-width: 300px; background-color: var(--dark); color: #fff; text-align: center; border-radius: 15px; padding: 20px; position: fixed; z-index: 2000; right: 30px; bottom: 30px; box-shadow: 0 10px 25px rgba(0,0,0,0.2); border-left: 6px solid var(--primary); }
        #toast.show { visibility: visible; animation: slideIn 0.5s; }
        @keyframes slideIn { from {right: -300px; opacity: 0;} to {right: 30px; opacity: 1;} }
    </style>
</head>
<body>

    <nav class="sidebar">
        <div class="sidebar-header">
            <h2><i class="fas fa-leaf"></i> ETHIO-FARM</h2>
        </div>
        <div class="profile-section">
            <img src="<?php echo $profile_img; ?>" alt="Profile">
            <h4><?php echo htmlspecialchars($current_user['fullname']); ?></h4>
            <p>Logistics Provider</p>
        </div>
        <ul class="nav-links">
            <a href="dashboard.php"><li class="active"><i class="fas fa-chart-pie"></i> Dashboard</li></a>
            <a href="load_details.php"><li><i class="fas fa-truck-loading"></i> Available Loads</li></a>
            <a href="my_trips.php"><li><i class="fas fa-route"></i> My Active Trips</li></a>
            <a href="history.php"><li><i class="fas fa-history"></i> Delivery History</li></a>
            <a href="earnings.php"><li><i class="fas fa-wallet"></i> My Earnings</li></a>
            <a href="settings.php"><li><i class="fas fa-cog"></i> Settings</li></a>
        </ul>
    </nav>

    <main class="main-content">
        <header class="header-top">
            <div class="welcome-msg">
                <h1>Welcome Back, <?php echo htmlspecialchars(explode(' ', $current_user['fullname'])[0]); ?>!</h1>
                <p style="color: #64748b; margin: 5px 0;">Here is what's happening with your deliveries today.</p>
            </div>
            <div class="actions">
                <button class="notif-btn" id="notif-bell" onclick="location.reload()">
                    <i class="fas fa-bell" style="font-size: 1.3rem; color: #475569;"></i>
                    <span class="badge" id="notif-count" style="display: <?php echo $available_loads > 0 ? 'block' : 'none'; ?>">
                        <?php echo $available_loads; ?>
                    </span>
                </button>
                <a href="../logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </header>

        <section class="stats-grid">
            <div class="card">
                <div class="icon-box" style="background: #fff7ed; color: #f59e0b;"><i class="fas fa-box-open"></i></div>
                <div><h3 id="stat-pending"><?php echo $available_loads; ?></h3><p>Open Requests</p></div>
            </div>
            <div class="card">
                <div class="icon-box" style="background: #eff6ff; color: #3b82f6;"><i class="fas fa-shipping-fast"></i></div>
                <div><h3><?php echo $active_trips; ?></h3><p>Active Shipments</p></div>
            </div>
            <div class="card">
                <div class="icon-box" style="background: #ecfdf5; color: #10b981;"><i class="fas fa-check-double"></i></div>
                <div><h3>ETB <?php echo number_format($total_earnings, 2); ?></h3><p>Total Revenue</p></div>
            </div>
        </section>

        <section class="table-container">
            <div class="table-header">
                <h2 style="font-size: 1.25rem; color: var(--dark);"><i class="fas fa-clock-rotate-left"></i> New Orders from Traders</h2>
                <button onclick="location.reload()" style="background:none; border:none; color:var(--primary); cursor:pointer; font-weight: 600;"><i class="fas fa-sync"></i> Refresh List</button>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Product Details</th>
                        <th>Farmer / Origin</th>
                        <th>Quantity</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody id="loads-body">
                    <?php if ($loads): foreach ($loads as $l): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($l['crop_name']); ?></strong><br><small style="color:#94a3b8;">Ref: #EF-<?php echo $l['id']; ?></small></td>
                        <td><?php echo htmlspecialchars($l['farmer_name']); ?><br><i class="fas fa-location-dot" style="font-size: 0.8rem; color:#ef4444;"></i> <?php echo htmlspecialchars($l['location']); ?></td>
                        <td><span style="background:#f1f5f9; padding:5px 12px; border-radius:20px; font-weight:600;"><?php echo number_format($l['quantity']); ?> KG</span></td>
                        <td><span style="color:#10b981; font-weight:600;"><i class="fas fa-check-circle"></i> Ready</span></td>
                        <td>
                            <a href="load_details.php?id=<?php echo $l['id']; ?>" class="bid-btn">Place Bid</a>
                        </td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr><td colspan="5" style="text-align:center; padding:50px; color:#94a3b8;">No transport requests at the moment.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>
    </main>

    <div id="toast"><i class="fas fa-bell"></i> <span id="toast-msg"></span></div>

    <script>
        let currentCount = <?php echo (int)$available_loads; ?>;

        function checkForNewLoads() {
            fetch('check_notifications.php')
                .then(res => res.json())
                .then(data => {
                    const badge = document.getElementById('notif-count');
                    const statPending = document.getElementById('stat-pending');

                    if (data.total_count > currentCount) {
                        showToast("A new trader order requires transport! Check the list.");
                        badge.innerText = data.total_count;
                        badge.style.display = 'block';
                        statPending.innerText = data.total_count;
                        currentCount = data.total_count;
                    } else if (data.total_count == 0) {
                        badge.style.display = 'none';
                        statPending.innerText = "0";
                        currentCount = 0;
                    }
                })
                .catch(err => console.error("Notification Fetch Error:", err));
        }

        function showToast(message) {
            const toast = document.getElementById("toast");
            document.getElementById("toast-msg").innerText = message;
            toast.className = "show";
            setTimeout(() => { toast.className = toast.className.replace("show", ""); }, 5000);
        }

        // Auto-check every 30 seconds
        setInterval(checkForNewLoads, 30000);
    </script>
</body>
</html>