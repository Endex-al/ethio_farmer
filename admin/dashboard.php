<?php
require_once '../language_config.php';
require_once '../db/Database.php';

$database = new Database();
$db = $database->getConnection();

// --- 1. የቁጥር ማጠቃለያ (Summary Stats) ---
$farmers_count = $db->query("SELECT COUNT(*) FROM users WHERE role = 'farmer'")->fetchColumn();
$traders_count = $db->query("SELECT COUNT(*) FROM users WHERE role = 'trader'")->fetchColumn();
$transporters_count = $db->query("SELECT COUNT(*) FROM users WHERE role = 'transporter'")->fetchColumn();

$pending_verifications = $db->query("SELECT COUNT(*) FROM users WHERE status = 'pending'")->fetchColumn();
$active_orders = $db->query("SELECT COUNT(*) FROM transactions WHERE status = 'pending'")->fetchColumn();

// --- 2. የቅርብ ጊዜ እንቅስቃሴዎች (Recent Activities) ---
// ከሁለቱም ሰንጠረዦች (Users & Transactions) የቀረቡ እንቅስቃሴዎችን ማዋሃድ
$activities = $db->query("
    (SELECT fullname as msg, 'New User Registered' as type, created_at as time FROM users ORDER BY created_at DESC LIMIT 3)
    UNION
    (SELECT product_name as msg, 'New Transaction' as type, transaction_date as time FROM transactions ORDER BY transaction_date DESC LIMIT 3)
    ORDER BY time DESC LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

// --- 3. ለግራፍ የሚሆን የዋጋ አዝማሚያ (Price Trends - Sample Data) ---
// ማሳሰቢያ፡ እውነተኛ ዳታ ከሌለህ ለቪቫ እንዲሆንህ እነዚህን ቁጥሮች ተጠቀም
$months = ["Jan", "Feb", "Mar", "Apr", "May", "Jun"];
$teff_prices = [11000, 11500, 12200, 12000, 13500, 14000];
?>
<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <title>Admin Intelligence Dashboard - EthioFarmer</title>
    <link rel="stylesheet" href="../css/admin_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root { --p-green: #27ae60; --d-blue: #2c3e50; --danger: #e74c3c; --warning: #f39c12; }
        body { background: #f4f7f6; font-family: 'Segoe UI', sans-serif; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: #fff; padding: 20px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); border-bottom: 4px solid var(--p-green); }
        .stat-card h3 { font-size: 28px; margin: 10px 0; color: var(--d-blue); }
        .stat-card.alert { border-bottom-color: var(--danger); }
        
        .dashboard-main { display: grid; grid-template-columns: 2fr 1fr; gap: 20px; }
        .card { background: #fff; padding: 25px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        
        .activity-item { display: flex; align-items: center; padding: 12px 0; border-bottom: 1px solid #eee; }
        .activity-icon { width: 40px; height: 40px; border-radius: 50%; background: #e8f5e9; color: var(--p-green); 
                         display: flex; align-items: center; justify-content: center; margin-right: 15px; }
        .alert-banner { background: #fdf2f2; border-left: 5px solid var(--danger); padding: 15px; border-radius: 8px; margin-bottom: 20px; display: flex; align-items: center; }
    </style>
</head>
<body>

<div class="main-content" style="margin-left: 0; padding: 30px;">
    
    <?php if($pending_verifications > 0): ?>
    <div class="alert-banner">
        <i class="fas fa-exclamation-triangle" style="color: var(--danger); margin-right: 15px; font-size: 20px;"></i>
        <div>
            <strong style="color: #c81e1e;">አስቸኳይ ማሳወቂያ!</strong>
            <p style="margin: 0; font-size: 14px; color: #771d1d;">ያልጸደቁ <?php echo $pending_verifications; ?> ተጠቃሚዎች ውሳኔዎን እየጠበቁ ነው።</p>
        </div>
    </div>
    <?php endif; ?>

    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
        <h2><i class="fas fa-th-large"></i> ሲስተም ዳሽቦርድ (System Overview)</h2>
        <span style="background: #fff; padding: 8px 15px; border-radius: 20px; font-size: 14px; box-shadow: 0 2px 5px rgba(0,0,0,0.1);">
            <i class="far fa-calendar-alt"></i> ዛሬ፡ <?php echo date('M d, Y'); ?>
        </span>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <small><i class="fas fa-users"></i> ጠቅላላ ገበሬዎች</small>
            <h3><?php echo number_format($farmers_count); ?></h3>
        </div>
        <div class="stat-card">
            <small><i class="fas fa-store"></i> ጠቅላላ ነጋዴዎች</small>
            <h3><?php echo number_format($traders_count); ?></h3>
        </div>
        <div class="stat-card alert">
            <small><i class="fas fa-hourglass-half"></i> ማረጋገጫ የሚጠብቁ</small>
            <h3 style="color: var(--danger);"><?php echo $pending_verifications; ?></h3>
        </div>
        <div class="stat-card">
            <small><i class="fas fa-sync"></i> ንቁ ግብይቶች (Orders)</small>
            <h3><?php echo $active_orders; ?></h3>
        </div>
    </div>

    <div class="dashboard-main">
        <div class="card">
            <h3><i class="fas fa-chart-line" style="color: var(--p-green);"></i> የዋጋ አዝማሚያ (Market Price Trends)</h3>
            <p style="font-size: 13px; color: #888; margin-bottom: 20px;">ባለፉት 6 ወራት የነጭ ጤፍ አማካይ የገበያ ዋጋ።</p>
            <canvas id="trendChart" height="120"></canvas>
        </div>

        <div class="card">
            <h3><i class="fas fa-history"></i> የቅርብ ጊዜ እንቅስቃሴዎች</h3>
            <div style="margin-top: 15px;">
                <?php foreach($activities as $act): ?>
                <div class="activity-item">
                    <div class="activity-icon"><i class="fas fa-bolt"></i></div>
                    <div>
                        <p style="margin: 0; font-size: 14px;"><strong><?php echo $act['msg']; ?></strong></p>
                        <small style="color: #999;"><?php echo $act['type']; ?> • <?php echo date('h:i A', strtotime($act['time'])); ?></small>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <button style="width: 100%; margin-top: 15px; background: none; border: 1px solid #ddd; padding: 10px; border-radius: 8px; cursor: pointer;">ሁሉንም አሳይ</button>
        </div>
    </div>
</div>

<script>
// --- Chart.js Configuration ---
const ctx = document.getElementById('trendChart').getContext('2d');
new Chart(ctx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode($months); ?>,
        datasets: [{
            label: 'የጤፍ ዋጋ (ETB)',
            data: <?php echo json_encode($teff_prices); ?>,
            borderColor: '#27ae60',
            backgroundColor: 'rgba(39, 174, 96, 0.1)',
            fill: true,
            tension: 0.4,
            pointRadius: 5,
            pointBackgroundColor: '#27ae60'
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: false, grid: { color: '#f0f0f0' } }, x: { grid: { display: false } } }
    }
});
</script>

</body>
</html>