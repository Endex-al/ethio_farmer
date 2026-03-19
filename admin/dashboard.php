<?php
require_once '../language_config.php';
require_once '../db/Database.php';

$database = new Database();
$db = $database->getConnection();

// --- 1. የቁጥር ማጠቃለያ (Summary Stats) ---
$farmers_count       = $db->query("SELECT COUNT(*) FROM users WHERE role = 'farmer'")->fetchColumn();
$traders_count       = $db->query("SELECT COUNT(*) FROM users WHERE role = 'trader'")->fetchColumn();
$transporters_count  = $db->query("SELECT COUNT(*) FROM users WHERE role = 'transporter'")->fetchColumn();
$consumers_count     = $db->query("SELECT COUNT(*) FROM users WHERE role = 'consumer'")->fetchColumn();
$total_users         = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();

$pending_verifications = $db->query("SELECT COUNT(*) FROM users WHERE status = 'pending'")->fetchColumn();
$active_orders        = $db->query("SELECT COUNT(*) FROM transactions WHERE status = 'pending'")->fetchColumn();

// --- 2. የቅርብ ጊዜ እንቅስቃሴዎች (Recent Activities) ---
// ከተጠቃሚዎች እና ግብይቶች የተጣመሩ እውነተኛ እንቅስቃሴዎች
$activities = $db->query("
    (SELECT CONCAT(fullname, ' (', role, ')') as msg, 'New User Registered' as type, created_at as time 
     FROM users ORDER BY created_at DESC LIMIT 3)
    UNION
    (SELECT CONCAT(product_name, ' - ', amount, ' ETB') as msg, 'New Transaction' as type, transaction_date as time 
     FROM transactions ORDER BY transaction_date DESC LIMIT 3)
    ORDER BY time DESC LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

// --- 3. ለግራፍ የሚሆን የዋጋ አዝማሚያ (Price Trends - Weekly, All Crops) ---
// ያለፉት 6 ሳምንታት ላይ በየሳምንቱ እና በምርት የተከፋፈለ አማካይ ዋጋ
$price_stmt = $db->prepare("
    SELECT 
        product_name,
        YEARWEEK(price_date, 1) AS yw,
        CONCAT('Week ', WEEK(price_date, 1)) AS week_label,
        AVG((min_price + max_price) / 2) AS avg_price
    FROM market_prices
    WHERE price_date >= DATE_SUB(CURDATE(), INTERVAL 6 WEEK)
    GROUP BY product_name, yw, week_label
    ORDER BY yw ASC
");
$price_stmt->execute();
$price_rows = $price_stmt->fetchAll(PDO::FETCH_ASSOC);

$week_labels = [];
$datasets = [];

foreach ($price_rows as $row) {
    $week = $row['week_label'];
    $product = $row['product_name'];
    $avg = (float)$row['avg_price'];

    if (!in_array($week, $week_labels, true)) {
        $week_labels[] = $week;
    }

    if (!isset($datasets[$product])) {
        $datasets[$product] = [
            'label' => $product,
            'data' => [],
        ];
    }

    // በኋላ ለማስቀመጥ ሳምንታዊ እሴቶችን በዝርዝር መቆጣጠር
    $datasets[$product]['raw'][$week] = round($avg, 2);
}

// የdata ክፍል እንዲሁ በሳምንታት ተደርድሮ ማስቀመጥ
foreach ($datasets as $product => &$dataset) {
    $series = [];
    foreach ($week_labels as $week) {
        $series[] = isset($dataset['raw'][$week]) ? $dataset['raw'][$week] : null;
    }
    $dataset['data'] = $series;
    unset($dataset['raw']);
}
unset($dataset);

$price_chart_data = [
    'labels' => $week_labels,
    'datasets' => array_values($datasets),
];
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
        :root {
            --p-green: #27ae60;
            --p-green-soft: #e8f5e9;
            --d-blue: #1f2937;
            --danger: #e74c3c;
            --warning: #f39c12;
            --bg-page: #f4f7f6;
            --card-radius: 14px;
        }

        body {
            background: radial-gradient(circle at top left, #ecfdf5, #f4f7f6);
            font-family: 'Segoe UI', sans-serif;
            color: var(--d-blue);
        }

        .main-content-clean {
            margin-left: 0;
            padding: 28px 32px 40px;
            max-width: 1200px;
            margin-right: auto;
            margin-left: auto;
        }

        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }

        .dashboard-title {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .dashboard-title h2 {
            font-size: 24px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--d-blue);
        }

        .dashboard-title small {
            font-size: 13px;
            color: #6b7280;
        }

        .dashboard-meta {
            background: #ffffff;
            padding: 8px 16px;
            border-radius: 999px;
            font-size: 13px;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.08);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .dashboard-meta span {
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 18px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: #ffffff;
            padding: 16px 18px;
            border-radius: var(--card-radius);
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.05);
            border: 1px solid #e5e7eb;
            position: relative;
            overflow: hidden;
        }

        .stat-label {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: .05em;
            color: #6b7280;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .stat-value {
            font-size: 26px;
            font-weight: 700;
            margin-top: 8px;
            color: var(--d-blue);
        }

        .stat-pill {
            position: absolute;
            top: 14px;
            right: 14px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 600;
        }

        .stat-pill-green {
            background: #dcfce7;
            color: #166534;
        }

        .stat-pill-orange {
            background: #fef3c7;
            color: #92400e;
        }

        .stat-pill-red {
            background: #fee2e2;
            color: #b91c1c;
        }

        .stat-icon {
            width: 28px;
            height: 28px;
            border-radius: 999px;
            background: var(--p-green-soft);
            color: var(--p-green);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
        }

        .dashboard-main {
            display: grid;
            grid-template-columns: minmax(0, 2fr) minmax(0, 1.2fr);
            gap: 20px;
        }

        .card {
            background: #ffffff;
            padding: 22px 22px 20px;
            border-radius: var(--card-radius);
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.05);
            border: 1px solid #e5e7eb;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .card-title {
            font-size: 15px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .card-sub {
            font-size: 12px;
            color: #9ca3af;
        }

        .activity-item {
            display: flex;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #f3f4f6;
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--p-green-soft);
            color: var(--p-green);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 12px;
        }

        .activity-meta {
            font-size: 12px;
            color: #9ca3af;
        }

        .alert-banner {
            background: #fef2f2;
            border-left: 5px solid var(--danger);
            padding: 13px 16px;
            border-radius: 10px;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        @media (max-width: 900px) {
            .dashboard-main {
                grid-template-columns: 1fr;
            }

            .main-content-clean {
                padding: 20px;
            }
        }
    </style>
</head>
<body>

<div class="main-content-clean">
    
    <?php if($pending_verifications > 0): ?>
    <div class="alert-banner">
        <i class="fas fa-exclamation-triangle" style="color: var(--danger); font-size: 18px;"></i>
        <div>
            <strong style="color: #b91c1c; font-size: 14px;">አስቸኳይ ማሳወቂያ!</strong>
            <p style="margin: 0; font-size: 13px; color: #7f1d1d;">ያልጸደቁ <?php echo $pending_verifications; ?> ተጠቃሚዎች ውሳኔዎን እየጠበቁ ነው።</p>
        </div>
    </div>
    <?php endif; ?>

    <div class="dashboard-header">
        <div class="dashboard-title">
            <h2>
                <i class="fas fa-th-large"></i>
                ሲስተም ዳሽቦርድ (System Overview)
            </h2>
            <small>የገበሬዎች፣ ነጋዴዎች እና ግብይቶች አጠቃላይ እይታ</small>
        </div>
        <div class="dashboard-meta">
            <span>
                <i class="far fa-calendar-alt"></i>
                ዛሬ፡ <?php echo date('M d, Y'); ?>
            </span>
            <span>
                <i class="fas fa-users"></i>
                <?php echo number_format($total_users); ?> total users
            </span>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-label">
                <span class="stat-icon"><i class="fas fa-users"></i></span>
                ጠቅላላ ተጠቃሚዎች (All Users)
            </div>
            <div class="stat-value"><?php echo number_format($total_users); ?></div>
            <div class="stat-pill stat-pill-green">System wide</div>
        </div>

        <div class="stat-card">
            <div class="stat-label">
                <span class="stat-icon"><i class="fas fa-tractor"></i></span>
                ገበሬዎች (Farmers)
            </div>
            <div class="stat-value"><?php echo number_format($farmers_count); ?></div>
            <div class="stat-pill stat-pill-green">Producers</div>
        </div>

        <div class="stat-card">
            <div class="stat-label">
                <span class="stat-icon"><i class="fas fa-store"></i></span>
                ነጋዴዎች (Traders)
            </div>
            <div class="stat-value"><?php echo number_format($traders_count); ?></div>
            <div class="stat-pill stat-pill-green">Market side</div>
        </div>

        <div class="stat-card">
            <div class="stat-label">
                <span class="stat-icon"><i class="fas fa-truck"></i></span>
                አጓጓዦች (Transporters)
            </div>
            <div class="stat-value"><?php echo number_format($transporters_count); ?></div>
            <div class="stat-pill stat-pill-green">Logistics</div>
        </div>

        <div class="stat-card">
            <div class="stat-label">
                <span class="stat-icon"><i class="fas fa-hourglass-half"></i></span>
                ማረጋገጫ የሚጠብቁ (Pending Verifications)
            </div>
            <div class="stat-value" style="color: var(--danger);">
                <?php echo number_format($pending_verifications); ?>
            </div>
            <div class="stat-pill stat-pill-orange">Review required</div>
        </div>

        <div class="stat-card">
            <div class="stat-label">
                <span class="stat-icon"><i class="fas fa-sync-alt"></i></span>
                ንቁ ግብይቶች (Active Orders)
            </div>
            <div class="stat-value"><?php echo number_format($active_orders); ?></div>
            <div class="stat-pill stat-pill-green">In progress</div>
        </div>
    </div>

    <div class="dashboard-main">
        <div class="card">
            <div class="card-header">
                <div>
                    <div class="card-title">
                        <i class="fas fa-chart-line" style="color: var(--p-green);"></i>
                        የዋጋ አዝማሚያ (Market Price Trends)
                    </div>
                    <div class="card-sub">ባለፉት 6 ሳምንታት ላይ የምርቶች አማካይ የገበያ ዋጋ (በየሳምንቱ)</div>
                </div>
            </div>
            <canvas id="trendChart" height="120"></canvas>
        </div>

        <div class="card">
            <div class="card-header">
                <div>
                    <div class="card-title">
                        <i class="fas fa-history"></i>
                        የቅርብ ጊዜ እንቅስቃሴዎች
                    </div>
                    <div class="card-sub">ከተጠቃሚዎች እና ግብይቶች የተጣመሩ እንቅስቃሴዎች</div>
                </div>
            </div>
            <div style="margin-top: 8px;">
                <?php foreach($activities as $act): ?>
                <div class="activity-item">
                    <div class="activity-icon"><i class="fas fa-bolt"></i></div>
                    <div>
                        <p style="margin: 0; font-size: 14px;"><strong><?php echo $act['msg']; ?></strong></p>
                        <div class="activity-meta">
                            <?php echo $act['type']; ?> • <?php echo date('M d, Y h:i A', strtotime($act['time'])); ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <button style="width: 100%; margin-top: 12px; background: #f9fafb; border: 1px solid #e5e7eb; padding: 9px 10px; border-radius: 999px; cursor: pointer; font-size: 13px;">
                ሁሉንም አሳይ
            </button>
        </div>
    </div>
</div>

<script>
// --- Chart.js Configuration (Weekly, multi-crop) ---
const priceChartData = <?php echo json_encode($price_chart_data); ?>;

if (priceChartData.labels && priceChartData.labels.length > 0) {
    const ctx = document.getElementById('trendChart').getContext('2d');

    const palette = [
        '#16a34a',
        '#2563eb',
        '#f97316',
        '#a855f7',
        '#059669',
        '#dc2626'
    ];

    const datasets = (priceChartData.datasets || []).map((ds, index) => {
        const color = palette[index % palette.length];
        return {
            label: ds.label,
            data: ds.data,
            borderColor: color,
            backgroundColor: color + '33',
            fill: true,
            tension: 0.35,
            pointRadius: 4,
            pointBackgroundColor: color
        };
    });

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: priceChartData.labels,
            datasets: datasets
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: true, position: 'bottom' }
            },
            scales: {
                y: {
                    beginAtZero: false,
                    grid: { color: '#f0f0f0' },
                    title: {
                        display: true,
                        text: 'አማካይ ዋጋ (ETB)'
                    }
                },
                x: {
                    grid: { display: false }
                }
            }
        }
    });
}
</script>

</body>
</html>