<?php
/**
 * market_price.php - የገበያ መረጃ ገጽ
 * logic: በሲስተሙ ውስጥ ያሉ ምርቶችን በመደብ (Category) ከፍሎ አማካይ ዋጋን በኪሎ ያሰላል።
 */
require_once '../db/Database.php';
require_once '../language_config.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }

$database = new Database();
$conn = $database->getConnection();

// ተጠቃሚው መግባቱን ማረጋገጥ
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

// Check if database connection failed
if (!$conn) {
    die('
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Database Error</title>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
        <style>
            body { font-family: Arial, sans-serif; background: #fee2e2; padding: 40px; }
            .error-box { background: white; padding: 40px; border-radius: 10px; max-width: 600px; margin: 0 auto; border-left: 4px solid #ef4444; }
            h1 { color: #991b1b; margin-top: 0; }
            p { color: #7f1d1d; line-height: 1.6; }
            .solution { background: #fef2f2; padding: 15px; border-radius: 8px; margin-top: 20px; }
            .solution h3 { color: #991b1b; margin-top: 0; }
            .solution ol { margin: 10px 0; padding-left: 20px; }
            .solution li { margin: 8px 0; }
        </style>
    </head>
    <body>
        <div class="error-box">
            <h1><i class="fas fa-exclamation-circle"></i> Database Connection Error</h1>
            <p><strong>Error:</strong> Cannot connect to MySQL database.</p>
            <p>The MySQL server is not running or the connection details are incorrect.</p>
            
            <div class="solution">
                <h3>Solution:</h3>
                <ol>
                    <li>Start XAMPP Control Panel</li>
                    <li>Click "Start" button next to "MySQL"</li>
                    <li>Wait for MySQL to start (status should show "Running")</li>
                    <li>Refresh this page</li>
                </ol>
            </div>
            
            <p style="margin-top: 20px; font-size: 12px; color: #92400e;">
                <strong>Note:</strong> If MySQL still won\'t start, check XAMPP logs for errors.
            </p>
        </div>
    </body>
    </html>
    ');
}

$fullname = $_SESSION['fullname'];

try {
    /**
     * ዳታውን ከ market_prices table ላይ ማምጣት
     * ይህ የአድሚን የገበያ ዋጋ መረጃ ነው
     */
    // First, ensure table exists with all columns
    $conn->exec("CREATE TABLE IF NOT EXISTS market_prices (
        id INT AUTO_INCREMENT PRIMARY KEY,
        product_name VARCHAR(100) NOT NULL,
        grade VARCHAR(50),
        location VARCHAR(100) NOT NULL,
        min_price DECIMAL(10,2),
        max_price DECIMAL(10,2),
        description TEXT,
        status ENUM('Updated', 'Pending', 'Expired') DEFAULT 'Updated',
        price_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
    
    // Add missing columns if they don't exist
    $columns = $conn->query("SHOW COLUMNS FROM market_prices")->fetchAll(PDO::FETCH_ASSOC);
    $column_names = array_column($columns, 'Field');
    
    if (!in_array('description', $column_names)) {
        $conn->exec("ALTER TABLE market_prices ADD COLUMN description TEXT AFTER max_price");
    }
    if (!in_array('created_at', $column_names)) {
        $conn->exec("ALTER TABLE market_prices ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP AFTER price_date");
    }
    if (!in_array('updated_at', $column_names)) {
        $conn->exec("ALTER TABLE market_prices ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at");
    }
    
    $query = "SELECT 
                product_name as crop_name, 
                grade,
                location,
                min_price,
                max_price,
                (min_price + max_price) / 2 as avg_price,
                description,
                status,
                price_date
              FROM market_prices 
              WHERE status = 'Updated'
              ORDER BY price_date DESC, product_name ASC";
    
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $market_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $market_data = [];
    error_log("Market price error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Market Hub | EthioFarmer</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #10b981;
            --primary-dark: #059669;
            --secondary: #1e293b;
            --accent: #f59e0b;
            --bg-light: #f8fafc;
            --bg-white: #ffffff;
            --text-dark: #0f172a;
            --text-muted: #64748b;
            --border: #e2e8f0;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg-light); color: var(--text-dark); }

        .farmer-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 30px;
        }

        /* Header */
        .market-header {
            margin-bottom: 40px;
            text-align: center;
        }

        .market-header h1 {
            font-size: 32px;
            font-weight: 800;
            color: var(--secondary);
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
        }

        .market-header p {
            color: var(--text-muted);
            font-size: 16px;
            max-width: 600px;
            margin: 0 auto;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: var(--bg-white);
            padding: 25px;
            border-radius: 20px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            gap: 20px;
            transition: all 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.1);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }

        .stat-info h3 {
            font-size: 14px;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 5px;
        }

        .stat-info p {
            font-size: 28px;
            font-weight: 800;
            color: var(--secondary);
            margin: 0;
        }

        /* Market Table */
        .market-table-container {
            background: var(--bg-white);
            padding: 30px;
            border-radius: 20px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
            margin-bottom: 40px;
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .table-header h2 {
            font-size: 24px;
            color: var(--secondary);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .search-filter {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .search-box {
            position: relative;
        }

        .search-box input {
            padding: 12px 16px 12px 40px;
            border: 1px solid var(--border);
            border-radius: 10px;
            width: 250px;
            font-size: 14px;
        }

        .search-box i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
        }

        .filter-select {
            padding: 12px 16px;
            border: 1px solid var(--border);
            border-radius: 10px;
            background: var(--bg-white);
            color: var(--text-dark);
            font-size: 14px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background: var(--bg-light);
        }

        th {
            padding: 18px 20px;
            text-align: left;
            font-weight: 600;
            color: var(--text-muted);
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1px solid var(--border);
        }

        td {
            padding: 20px;
            border-bottom: 1px solid var(--border);
            vertical-align: middle;
        }

        tbody tr {
            transition: all 0.3s;
        }

        tbody tr:hover {
            background: var(--bg-light);
        }

        /* Product Info */
        .product-cell {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .product-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 20px;
        }

        .product-details h4 {
            font-size: 16px;
            font-weight: 600;
            color: var(--secondary);
            margin-bottom: 4px;
        }

        .product-details span {
            font-size: 13px;
            color: var(--text-muted);
        }

        /* Price Display */
        .price-cell {
            text-align: center;
        }

        .price-value {
            font-size: 20px;
            font-weight: 800;
            color: var(--success);
            display: block;
        }

        .price-unit {
            font-size: 12px;
            color: var(--text-muted);
        }

        .price-range {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .price-min {
            color: var(--text-muted);
            font-size: 14px;
        }

        .price-max {
            color: var(--success);
            font-weight: 600;
            font-size: 16px;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }

        .empty-state i {
            font-size: 64px;
            color: #cbd5e1;
            margin-bottom: 20px;
        }

        .empty-state h3 {
            color: var(--text-muted);
            margin-bottom: 10px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .farmer-container { padding: 20px; }
            .stats-grid { grid-template-columns: 1fr; }
            .table-header { flex-direction: column; align-items: flex-start; gap: 15px; }
            .search-filter { flex-direction: column; width: 100%; }
            .search-box input { width: 100%; }
            th, td { padding: 12px; }
        }
    </style>
</head>
<body>

<div class="farmer-container">
    <div class="market-header">
        <h1><i class="fas fa-chart-line"></i> Market Price Insights</h1>
        <p>Real-time market prices and trends to help you make informed decisions</p>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon" style="background: #d1fae5; color: #065f46;">
                <i class="fas fa-seedling"></i>
            </div>
            <div class="stat-info">
                <h3>Total Products</h3>
                <p><?php echo count($market_data); ?></p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background: #dbeafe; color: #1d4ed8;">
                <i class="fas fa-chart-bar"></i>
            </div>
            <div class="stat-info">
                <h3>Avg Price (ETB/KG)</h3>
                <p>
                    <?php 
                    if (!empty($market_data)) {
                        $total_avg = 0;
                        foreach ($market_data as $data) {
                            $total_avg += $data['avg_price'];
                        }
                        echo number_format($total_avg / count($market_data), 2);
                    } else {
                        echo "0.00";
                    }
                    ?>
                </p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background: #fef3c7; color: #92400e;">
                <i class="fas fa-map-marker-alt"></i>
            </div>
            <div class="stat-info">
                <h3>Locations</h3>
                <p>
                    <?php 
                    if (!empty($market_data)) {
                        $locations = array_unique(array_column($market_data, 'location'));
                        echo count($locations);
                    } else {
                        echo "0";
                    }
                    ?>
                </p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background: #f3e8ff; color: #7c3aed;">
                <i class="fas fa-calendar-alt"></i>
            </div>
            <div class="stat-info">
                <h3>Last Update</h3>
                <p style="font-size: 18px;">
                    <?php 
                    if (!empty($market_data)) {
                        echo date('M d', strtotime($market_data[0]['price_date']));
                    } else {
                        echo "N/A";
                    }
                    ?>
                </p>
            </div>
        </div>
    </div>

    <div class="market-table-container">
        <div class="table-header">
            <h2><i class="fas fa-table"></i> Market Price Details</h2>
            <div class="search-filter">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchInput" placeholder="Search products..." onkeyup="searchTable()">
                </div>
            </div>
        </div>

        <?php if(empty($market_data)): ?>
            <div class="empty-state">
                <i class="fas fa-chart-bar"></i>
                <h3>No market data available</h3>
                <p>Market prices will appear here once products are listed in the system.</p>
            </div>
        <?php else: ?>
            <table id="marketTable">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Price Range (ETB/KG)</th>
                        <th>Location</th>
                        <th>Last Updated</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($market_data as $data): ?>
                    <tr>
                        <td>
                            <div class="product-cell">
                                <div class="product-icon">
                                    <i class="fas fa-seedling"></i>
                                </div>
                                <div class="product-details">
                                    <h4><?php echo htmlspecialchars($data['crop_name']); ?></h4>
                                    <span>Grade: <?php echo htmlspecialchars($data['grade']); ?></span>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="price-range">
                                <span class="price-min"><?php echo number_format($data['min_price'], 2); ?></span>
                                <span style="color: var(--text-muted);">-</span>
                                <span class="price-max"><?php echo number_format($data['max_price'], 2); ?></span>
                            </div>
                            <div style="font-size: 12px; color: var(--text-muted); margin-top: 5px;">
                                Avg: <?php echo number_format($data['avg_price'], 2); ?> ETB/KG
                            </div>
                        </td>
                        <td>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <i class="fas fa-map-marker-alt" style="color: var(--danger);"></i>
                                <?php echo htmlspecialchars($data['location']); ?>
                            </div>
                        </td>
                        <td>
                            <div style="font-weight: 600; color: var(--secondary);"><?php echo date('M d, Y', strtotime($data['price_date'])); ?></div>
                            <div style="font-size: 12px; color: var(--text-muted);"><?php echo date('h:i A', strtotime($data['price_date'])); ?></div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <div style="background: var(--bg-white); padding: 20px; border-radius: 15px; margin-top: 30px; border-left: 4px solid var(--primary);">
        <h3 style="color: var(--secondary); margin-bottom: 10px; display: flex; align-items: center; gap: 10px;">
            <i class="fas fa-info-circle"></i> Information
        </h3>
        <p style="color: var(--text-muted);">
            These market prices are officially published by the administration and are updated regularly. 
            Use this information to make informed decisions about your farming activities.
        </p>
    </div>
</div>

<script>
    function searchTable() {
        const input = document.getElementById('searchInput');
        const filter = input.value.toLowerCase();
        const table = document.getElementById('marketTable');
        const rows = table.getElementsByTagName('tr');
        
        for (let i = 1; i < rows.length; i++) {
            const row = rows[i];
            const cells = row.getElementsByTagName('td');
            let found = false;
            
            for (let j = 0; j < cells.length; j++) {
                if (cells[j].textContent.toLowerCase().includes(filter)) {
                    found = true;
                    break;
                }
            }
            
            row.style.display = found ? '' : 'none';
        }
    }

    // Auto-refresh every 5 minutes
    setInterval(() => {
        location.reload();
    }, 300000);
</script>

</body>
</html>
 