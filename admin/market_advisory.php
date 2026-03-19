<?php
require_once '../language_config.php';
require_once '../db/Database.php';

$database = new Database();
$db = $database->getConnection();

// 1. Create market_prices table if it doesn't exist
try {
    // Create table
    $db->exec("CREATE TABLE IF NOT EXISTS market_prices (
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
    $columns = $db->query("SHOW COLUMNS FROM market_prices")->fetchAll(PDO::FETCH_ASSOC);
    $column_names = array_column($columns, 'Field');
    
    if (!in_array('description', $column_names)) {
        $db->exec("ALTER TABLE market_prices ADD COLUMN description TEXT AFTER max_price");
    }
    if (!in_array('created_at', $column_names)) {
        $db->exec("ALTER TABLE market_prices ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP AFTER price_date");
    }
    if (!in_array('updated_at', $column_names)) {
        $db->exec("ALTER TABLE market_prices ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at");
    }
    
    // Ensure status enum has all three values
    $db->exec("ALTER TABLE market_prices MODIFY COLUMN status ENUM('Updated', 'Pending', 'Expired') DEFAULT 'Updated'");
} catch (Exception $e) {
    // Table already exists or columns already added
}

// 2. Handle Delete
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $delete_stmt = $db->prepare("DELETE FROM market_prices WHERE id = ?");
    if ($delete_stmt->execute([$id])) {
        $success_msg = "Market price deleted successfully!";
        header("Location: market_advisory.php");
        exit();
    }
}

// 3. Handle Edit - Load data for editing
$edit_data = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $edit_stmt = $db->prepare("SELECT * FROM market_prices WHERE id = ?");
    $edit_stmt->execute([$id]);
    $edit_data = $edit_stmt->fetch(PDO::FETCH_ASSOC);
}

// 4. Handle Update (Edit Form Submission)
if (isset($_POST['update_price'])) {
    $product = trim($_POST['product_name']);
    $grade = trim($_POST['grade']);
    $location = trim($_POST['location']);
    $min = $_POST['min_price'];
    $max = $_POST['max_price'];
    $status = $_POST['status'] ?? 'Updated';

    if (isset($_POST['edit_id']) && !empty($_POST['edit_id'])) {
        // Update existing price
        $edit_id = intval($_POST['edit_id']);
        $update_sql = "UPDATE market_prices SET product_name = ?, grade = ?, location = ?, min_price = ?, max_price = ?, status = ? WHERE id = ?";
        $stmt = $db->prepare($update_sql);
        if ($stmt->execute([$product, $grade, $location, $min, $max, $status, $edit_id])) {
            $success_msg = "Market price for $product has been updated!";
            unset($_POST['edit_id']);
            unset($edit_data);
        }
    } else {
        // Insert new price
        $expire_stmt = $db->prepare("UPDATE market_prices SET status = 'Expired' WHERE product_name = ? AND location = ?");
        $expire_stmt->execute([$product, $location]);

        $insert_sql = "INSERT INTO market_prices (product_name, grade, location, min_price, max_price, status) 
                       VALUES (?, ?, ?, ?, ?, 'Updated')";
        $stmt = $db->prepare($insert_sql);
        
        if($stmt->execute([$product, $grade, $location, $min, $max])) {
            $success_msg = "Market price for $product has been added and broadcasted!";
        }
    }
}

// 5. Fetch all prices
$prices = $db->query("SELECT * FROM market_prices ORDER BY price_date DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <title>Market Advisory - EthioFarmer</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #10b981;
            --primary-dark: #059669;
            --secondary: #1e293b;
            --accent: #f59e0b;
            --danger: #ef4444;
            --success: #10b981;
            --warning: #f59e0b;
            --bg-light: #f8fafc;
            --bg-white: #ffffff;
            --text-dark: #0f172a;
            --text-muted: #64748b;
            --border: #e2e8f0;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg-light); color: var(--text-dark); }

        .admin-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 30px;
        }

        /* Header */
        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--border);
        }

        .header-left h1 {
            font-size: 28px;
            font-weight: 800;
            color: var(--secondary);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .header-left p {
            color: var(--text-muted);
            margin-top: 5px;
        }

        .header-actions {
            display: flex;
            gap: 15px;
        }

        .btn {
            padding: 12px 24px;
            border-radius: 12px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
            font-size: 14px;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(16, 185, 129, 0.3);
        }

        .btn-secondary {
            background: var(--bg-white);
            color: var(--secondary);
            border: 1px solid var(--border);
        }

        .btn-secondary:hover {
            background: var(--bg-light);
            border-color: var(--primary);
        }

        .btn-danger {
            background: var(--danger);
            color: white;
        }

        .btn-danger:hover {
            background: #dc2626;
            transform: translateY(-2px);
        }

        /* Alert Messages */
        .alert {
            padding: 16px 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border-left: 4px solid var(--success);
        }

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border-left: 4px solid var(--danger);
        }

        /* Form Card */
        .form-card {
            background: var(--bg-white);
            padding: 30px;
            border-radius: 20px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }

        .form-card h3 {
            font-size: 20px;
            margin-bottom: 20px;
            color: var(--secondary);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-group label {
            font-size: 13px;
            font-weight: 600;
            color: var(--text-muted);
        }

        .form-group input, .form-group select, .form-group textarea {
            padding: 12px 16px;
            border: 1px solid var(--border);
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s;
            background: var(--bg-white);
        }

        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
        }

        /* Table */
        .table-container {
            background: var(--bg-white);
            padding: 30px;
            border-radius: 20px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
            overflow-x: auto;
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .table-header h3 {
            font-size: 20px;
            color: var(--secondary);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background: var(--bg-light);
        }

        th {
            padding: 16px 20px;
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

        /* Status Badges */
        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-active {
            background: #d1fae5;
            color: #065f46;
        }

        .status-expired {
            background: #fee2e2;
            color: #991b1b;
        }

        .status-pending {
            background: #fef3c7;
            color: #92400e;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 8px;
        }

        .btn-icon {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: all 0.3s;
        }

        .btn-edit {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .btn-edit:hover {
            background: #1d4ed8;
            color: white;
        }

        .btn-delete {
            background: #fee2e2;
            color: #dc2626;
        }

        .btn-delete:hover {
            background: #dc2626;
            color: white;
        }

        /* Price Display */
        .price-display {
            font-weight: 700;
            color: var(--success);
        }

        .price-range {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .price-min {
            color: var(--text-muted);
        }

        .price-max {
            color: var(--success);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }

        .empty-state i {
            font-size: 48px;
            color: #cbd5e1;
            margin-bottom: 20px;
        }

        .empty-state h4 {
            color: var(--text-muted);
            margin-bottom: 10px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .admin-container { padding: 20px; }
            .admin-header { flex-direction: column; align-items: flex-start; gap: 15px; }
            .form-grid { grid-template-columns: 1fr; }
            .table-header { flex-direction: column; align-items: flex-start; gap: 15px; }
            th, td { padding: 12px; }
        }
    </style>
</head>
<body>

<div class="admin-container">
    <div class="admin-header">
        <div class="header-left">
            <h1><i class="fas fa-chart-line"></i> Market Price Management</h1>
            <p>Manage and broadcast market prices to all users</p>
        </div>
        <div class="header-actions">
            <a href="admin_dashboard.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
            <button onclick="exportToExcel()" class="btn btn-primary">
                <i class="fas fa-file-export"></i> Export Data
            </button>
        </div>
    </div>

    <?php if(isset($success_msg)): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo $success_msg; ?>
        </div>
    <?php endif; ?>

    <?php if(isset($error_msg)): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i> <?php echo $error_msg; ?>
        </div>
    <?php endif; ?>

    <div class="form-card">
        <h3><i class="fas fa-plus-circle"></i> <?php echo isset($edit_data) ? 'Edit Market Price' : 'Add/Update Market Price'; ?></h3>
        <p style="color: var(--text-muted); margin-bottom: 25px;"><?php echo isset($edit_data) ? 'Update the market price details below.' : 'Add new market prices or update existing ones. These prices will be visible to all farmers.'; ?></p>
        
        <form method="POST" id="priceForm">
            <?php if(isset($edit_data)): ?>
                <input type="hidden" name="edit_id" value="<?php echo $edit_data['id']; ?>">
            <?php endif; ?>
            
            <div class="form-grid">
                <div class="form-group">
                    <label>Product Name</label>
                    <input type="text" name="product_name" placeholder="e.g. White Teff" value="<?php echo isset($edit_data) ? htmlspecialchars($edit_data['product_name']) : ''; ?>" required>
                </div>
                <div class="form-group">
                    <label>Grade</label>
                    <select name="grade" required>
                        <option value="">Select Grade</option>
                        <option value="Grade A" <?php echo (isset($edit_data) && $edit_data['grade'] === 'Grade A') ? 'selected' : ''; ?>>Grade A</option>
                        <option value="Grade B" <?php echo (isset($edit_data) && $edit_data['grade'] === 'Grade B') ? 'selected' : ''; ?>>Grade B</option>
                        <option value="Grade C" <?php echo (isset($edit_data) && $edit_data['grade'] === 'Grade C') ? 'selected' : ''; ?>>Grade C</option>
                        <option value="Organic" <?php echo (isset($edit_data) && $edit_data['grade'] === 'Organic') ? 'selected' : ''; ?>>Organic</option>
                        <option value="Premium" <?php echo (isset($edit_data) && $edit_data['grade'] === 'Premium') ? 'selected' : ''; ?>>Premium</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Location</label>
                    <input type="text" name="location" placeholder="e.g. Bahir Dar" value="<?php echo isset($edit_data) ? htmlspecialchars($edit_data['location']) : ''; ?>" required>
                </div>
                <div class="form-group">
                    <label>Min Price (ETB per KG)</label>
                    <input type="number" name="min_price" step="0.01" placeholder="0.00" value="<?php echo isset($edit_data) ? $edit_data['min_price'] : ''; ?>" required>
                </div>
                <div class="form-group">
                    <label>Max Price (ETB per KG)</label>
                    <input type="number" name="max_price" step="0.01" placeholder="0.00" value="<?php echo isset($edit_data) ? $edit_data['max_price'] : ''; ?>" required>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" required>
                        <option value="Updated" <?php echo (isset($edit_data) && $edit_data['status'] === 'Updated') ? 'selected' : ''; ?>>Updated</option>
                        <option value="Pending" <?php echo (isset($edit_data) && $edit_data['status'] === 'Pending') ? 'selected' : ''; ?>>Pending</option>
                        <option value="Expired" <?php echo (isset($edit_data) && $edit_data['status'] === 'Expired') ? 'selected' : ''; ?>>Expired</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Description (Optional)</label>
                <textarea name="description" rows="3" placeholder="Additional information about this price update..."><?php echo isset($edit_data) ? htmlspecialchars($edit_data['description']) : ''; ?></textarea>
            </div>
            <div style="display: flex; gap: 15px; margin-top: 20px;">
                <button type="submit" name="update_price" class="btn btn-primary">
                    <i class="fas fa-save"></i> <?php echo isset($edit_data) ? 'Update Price' : 'Save Price'; ?>
                </button>
                <button type="button" onclick="clearForm()" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Clear Form
                </button>
                <?php if(isset($edit_data)): ?>
                    <a href="market_advisory.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Cancel Edit
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="table-container">
        <div class="table-header">
            <h3><i class="fas fa-list"></i> Market Prices</h3>
            <div style="display: flex; gap: 10px; align-items: center;">
                <span style="color: var(--text-muted); font-size: 14px;">Total: <?php echo count($prices); ?> records</span>
                <select id="filterStatus" onchange="filterTable()" style="padding: 8px 12px; border-radius: 8px; border: 1px solid var(--border);">
                    <option value="">All Status</option>
                    <option value="Updated">Updated</option>
                    <option value="Pending">Pending</option>
                    <option value="Expired">Expired</option>
                </select>
            </div>
        </div>

        <?php if(empty($prices)): ?>
            <div class="empty-state">
                <i class="fas fa-chart-bar"></i>
                <h4>No market prices found</h4>
                <p>Add your first market price using the form above.</p>
            </div>
        <?php else: ?>
            <table id="pricesTable">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Location</th>
                        <th>Price Range (ETB/KG)</th>
                        <th>Status</th>
                        <th>Last Updated</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($prices as $p): ?>
                    <tr data-status="<?php echo $p['status']; ?>">
                        <td>
                            <div style="font-weight: 600; color: var(--secondary);"><?php echo htmlspecialchars($p['product_name']); ?></div>
                            <div style="font-size: 12px; color: var(--text-muted);"><?php echo htmlspecialchars($p['grade']); ?></div>
                        </td>
                        <td>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <i class="fas fa-map-marker-alt" style="color: var(--danger);"></i>
                                <?php echo htmlspecialchars($p['location']); ?>
                            </div>
                        </td>
                        <td>
                            <div class="price-range">
                                <span class="price-min"><?php echo number_format($p['min_price'], 2); ?></span>
                                <span style="color: var(--text-muted);">-</span>
                                <span class="price-max"><?php echo number_format($p['max_price'], 2); ?></span>
                            </div>
                        </td>
                        <td>
                            <span class="status-badge status-<?php echo strtolower($p['status']); ?>">
                                <?php echo $p['status']; ?>
                            </span>
                        </td>
                        <td>
                            <div style="font-size: 14px; color: var(--secondary);"><?php echo date('M d, Y', strtotime($p['price_date'])); ?></div>
                            <div style="font-size: 12px; color: var(--text-muted);"><?php echo date('h:i A', strtotime($p['price_date'])); ?></div>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <a href="market_advisory.php?action=edit&id=<?php echo $p['id']; ?>" class="btn-icon btn-edit" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="market_advisory.php?action=delete&id=<?php echo $p['id']; ?>" 
                                   class="btn-icon btn-delete" 
                                   title="Delete"
                                   onclick="return confirm('Are you sure you want to delete this price?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<script>
    function clearForm() {
        document.getElementById('priceForm').reset();
    }

    function filterTable() {
        const filter = document.getElementById('filterStatus').value;
        const rows = document.querySelectorAll('#pricesTable tbody tr');
        
        rows.forEach(row => {
            if (!filter || row.getAttribute('data-status') === filter) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }

    function exportToExcel() {
        alert('Export feature would be implemented here. Data would be exported to Excel format.');
        // In a real implementation, this would trigger a server-side export
    }

    // Auto-update preview
    document.querySelectorAll('#priceForm input, #priceForm select').forEach(element => {
        element.addEventListener('input', updatePreview);
    });

    function updatePreview() {
        const product = document.querySelector('input[name="product_name"]').value || 'Product';
        const location = document.querySelector('input[name="location"]').value || 'Location';
        const min = document.querySelector('input[name="min_price"]').value || '0';
        const max = document.querySelector('input[name="max_price"]').value || '0';
        
        const preview = document.getElementById('preview-text');
        if (preview) {
            preview.innerHTML = `Today's <b>${product}</b> price in <b>${location}</b> market is <b>${min} - ${max}</b> ETB per KG.`;
        }
    }
</script>

</body>
</html>