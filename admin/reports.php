<?php
require_once '../language_config.php';
require_once '../db/Database.php';

$database = new Database();
$db = $database->getConnection();

// ማጣሪያ (Filter Logic)
$from_date = isset($_GET['from']) ? $_GET['from'] : date('Y-m-01');
$to_date = isset($_GET['to']) ? $_GET['to'] : date('Y-m-d');

try {
    // 1. የግብይት ጠቅላላ መረጃ (Transaction Summary)
    $trans_query = "SELECT SUM(amount) as total_sales, COUNT(id) as total_orders FROM transactions 
                    WHERE transaction_date BETWEEN :f AND :t";
    $t_stmt = $db->prepare($trans_query);
    $t_stmt->execute([':f' => $from_date, ':t' => $to_date]);
    $summary = $t_stmt->fetch(PDO::FETCH_ASSOC);

    // 2. የተጠቃሚዎች እድገት (User Growth)
    $user_query = "SELECT role, COUNT(id) as count FROM users 
                   WHERE created_at BETWEEN :f AND :t GROUP BY role";
    $u_stmt = $db->prepare($user_query);
    $u_stmt->execute([':f' => $from_date, ':t' => $to_date]);
    $user_stats = $u_stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    // ሰንጠረዡ ከሌለ ለጊዜው ዜሮ እንዲያሳይ ያደርገዋል
    $summary = ['total_sales' => 0, 'total_orders' => 0];
    $user_stats = [];
    $error_msg = "ማሳሰቢያ፡ የግብይት መረጃ ሰንጠረዥ (transactions table) አልተገኘም።";
}
?>

<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <title>Analytical Reports - Admin</title>
    <link rel="stylesheet" href="../css/admin_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .report-card { background: white; padding: 20px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .filter-section { background: #f9f9f9; padding: 20px; border-radius: 8px; margin-bottom: 20px; border-left: 5px solid #27ae60; }
    </style>
</head>
<body>

<div class="main-content" style="margin-left: 0; padding: 25px;">
    
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
        <h2><i class="fas fa-chart-pie"></i> Analytical Reports (ጥልቅ የሪፖርት ትንተና)</h2>
        <button onclick="window.print()" class="logout-btn" style="background: #34495e;"><i class="fas fa-print"></i> Print Report</button>
    </div>

    <?php if(isset($error_msg)): ?>
        <div style="background: #fff3cd; color: #856404; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
            <i class="fas fa-exclamation-triangle"></i> <?php echo $error_msg; ?>
        </div>
    <?php endif; ?>

    <div class="filter-section">
        <form method="GET" style="display: flex; gap: 20px; align-items: flex-end;">
            <div>
                <label>ከቀን (From)</label><br>
                <input type="date" name="from" value="<?php echo $from_date; ?>" style="padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
            </div>
            <div>
                <label>እስከ ቀን (To)</label><br>
                <input type="date" name="to" value="<?php echo $to_date; ?>" style="padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
            </div>
            <button type="submit" class="verify-btn">ሪፖርት አውጣ (Generate)</button>
        </form>
    </div>

    <div class="stats-grid">
        <div class="report-card">
            <h4 style="color: #666;">ጠቅላላ የግብይት መጠን (Sales)</h4>
            <h2 style="color: #27ae60;"><?php echo number_format($summary['total_sales'], 2); ?> ETB</h2>
        </div>
        <div class="report-card">
            <h4 style="color: #666;">የተከናወኑ ግብይቶች (Orders)</h4>
            <h2 style="color: #2980b9;"><?php echo $summary['total_orders']; ?></h2>
        </div>
        <div class="report-card">
            <h4 style="color: #666;">አዳዲስ ተጠቃሚዎች</h4>
            <h2 style="color: #f39c12;"><?php echo count($user_stats); ?></h2>
        </div>
    </div>

    <div style="display: grid; grid-template-columns: 1.5fr 1fr; gap: 20px;">
        <div class="report-card">
            <h3>የሽያጭ አዝማሚያ (Sales Trend)</h3>
            <canvas id="salesTrendChart" height="150"></canvas>
        </div>
        <div class="report-card">
            <h3>የተጠቃሚዎች ስብጥር (User Roles)</h3>
            <canvas id="userRoleChart"></canvas>
        </div>
    </div>

</div>

<script>
// 1. User Roles Chart (Doughnut)
const roleCtx = document.getElementById('userRoleChart').getContext('2d');
new Chart(roleCtx, {
    type: 'doughnut',
    data: {
        labels: [<?php foreach($user_stats as $us) echo "'".ucfirst($us['role'])."',"; ?>],
        datasets: [{
            data: [<?php foreach($user_stats as $us) echo $us['count'].","; ?>],
            backgroundColor: ['#27ae60', '#3498db', '#f1c40f', '#e74c3c']
        }]
    }
});

// 2. Sales Trend Chart (Line) - Sample Data
const trendCtx = document.getElementById('salesTrendChart').getContext('2d');
new Chart(trendCtx, {
    type: 'line',
    data: {
        labels: ['ሳምንት 1', 'ሳምንት 2', 'ሳምንት 3', 'ሳምንት 4'],
        datasets: [{
            label: 'Sales (ETB)',
            data: [5000, 15000, 8000, 22000],
            borderColor: '#27ae60',
            fill: true,
            backgroundColor: 'rgba(39, 174, 96, 0.1)',
            tension: 0.4
        }]
    }
});
</script>

</body>
</html>