<?php
require_once '../language_config.php';
require_once '../db/Database.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }

// 1. Database Connection
$database = new Database();
$conn = $database->getConnection(); 

// Authentication Check
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

$farmer_id = $_SESSION['user_id'];
$fullname = $_SESSION['fullname'];
$lang = $_SESSION['lang'] ?? 'am';

// 2. Fetch Statistics using PDO
try {
    // Revenue calculated as price_per_kg * quantity
    $stats_stmt = $conn->prepare("SELECT COUNT(*) as total, IFNULL(SUM(price_per_kg * quantity), 0) as revenue FROM products WHERE farmer_id = :farmer_id");
    $stats_stmt->execute([':farmer_id' => $farmer_id]);
    $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $stats = ['total' => 0, 'revenue' => 0];
}
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $text[$lang]['my_products'] ?? 'My Products'; ?> | EthioFarmer</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap');
        
        :root {
            --primary: #10b981;
            --primary-dark: #059669;
            --bg-main: #f9fafb;
            --sidebar-width: 280px;
            --text-dark: #1f2937;
            --text-muted: #6b7280;
            --danger: #e11d48;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg-main); display: flex; }

        /* Sidebar Styling */
        .sidebar {
            width: var(--sidebar-width);
            background: #ffffff;
            height: 100vh;
            position: fixed;
            border-right: 1px solid #eee;
            padding: 24px;
            z-index: 100;
        }

        .brand {
            font-size: 22px; font-weight: 800; color: var(--primary);
            margin-bottom: 40px; display: flex; align-items: center; gap: 10px;
        }

        .nav-link {
            display: flex; align-items: center; padding: 14px 18px; color: #666;
            text-decoration: none; border-radius: 12px; margin-bottom: 8px; font-weight: 500; transition: 0.3s;
        }

        .nav-item.active .nav-link { background: rgba(16, 185, 129, 0.1); color: var(--primary); }
        .nav-link:hover { background: #f3f4f6; color: var(--primary); }
        .nav-link i { width: 25px; font-size: 18px; }

        /* Main Content */
        .main-wrapper { margin-left: var(--sidebar-width); flex: 1; padding: 40px; }

        /* Alert Box for Errors (Ordered Product) */
        .alert-box {
            background: #fff1f2; color: var(--danger); padding: 16px; 
            border-radius: 12px; margin-bottom: 25px; border: 1px solid #fda4af; 
            display: flex; align-items: center; gap: 12px; font-weight: 600;
        }

        /* Stats Row */
        .stats-container { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 25px; margin-bottom: 30px; }
        .stat-card { 
            background: white; padding: 25px; border-radius: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.02);
            border-bottom: 4px solid var(--primary); transition: 0.3s;
        }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-card h3 { font-size: 13px; color: var(--text-muted); margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.5px; }
        .stat-card h2 { font-size: 24px; color: var(--text-dark); font-weight: 700; }

        /* Search Bar */
        .search-area { margin-bottom: 30px; position: relative; max-width: 500px; }
        .search-area i { position: absolute; left: 20px; top: 15px; color: var(--text-muted); }
        .search-area input { 
            width: 100%; padding: 14px 14px 14px 50px; border-radius: 15px; 
            border: 1px solid #e5e7eb; outline: none; background: white; transition: 0.3s;
        }
        .search-area input:focus { border-color: var(--primary); box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.1); }

        /* Product Grid */
        .product-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 25px; }
        
        .adv-card { 
            background: white; border-radius: 20px; overflow: hidden; 
            transition: 0.3s; border: 1px solid #f1f5f9; box-shadow: 0 4px 10px rgba(0,0,0,0.02);
        }
        .adv-card:hover { transform: translateY(-8px); box-shadow: 0 12px 25px rgba(0,0,0,0.08); border-color: var(--primary); }

        .image-header { position: relative; height: 180px; background: #f8fafc; display: flex; align-items: center; justify-content: center; }
        .image-header img { width: 100%; height: 100%; object-fit: cover; }
        
        .status-badge { 
            position: absolute; top: 15px; left: 15px; padding: 6px 12px; 
            border-radius: 50px; font-size: 10px; font-weight: 800; text-transform: uppercase;
        }

        .card-body { padding: 20px; }
        .card-body h3 { font-size: 18px; color: var(--text-dark); margin-bottom: 10px; }
        .price-text { font-size: 20px; font-weight: 800; color: var(--primary); margin-bottom: 15px; }
        .price-text small { font-size: 12px; color: var(--text-muted); font-weight: 400; }

        .info-row { font-size: 13px; color: var(--text-muted); margin-bottom: 5px; display: flex; align-items: center; gap: 8px; }

        /* Buttons */
        .card-footer { display: flex; gap: 10px; margin-top: 20px; border-top: 1px solid #f1f5f9; padding-top: 15px; }
        .btn-card { 
            flex: 1; padding: 10px; border: none; border-radius: 10px; font-weight: 600; 
            cursor: pointer; transition: 0.3s; display: flex; align-items: center; justify-content: center; gap: 6px; font-size: 13px;
            text-decoration: none;
        }
        .btn-edit { background: #ecfdf5; color: #059669; }
        .btn-delete { background: #fef2f2; color: #dc2626; }
        .btn-edit:hover { background: var(--primary); color: white; }
        .btn-delete:hover { background: #dc2626; color: white; }

        /* Floating Button */
        .fab-button { 
            position: fixed; bottom: 40px; right: 40px; padding: 16px 28px;
            background: var(--primary); color: white; border-radius: 50px; 
            border: none; font-weight: 700; box-shadow: 0 10px 25px rgba(16, 185, 129, 0.3);
            cursor: pointer; z-index: 999; display: flex; align-items: center; gap: 10px; transition: 0.3s;
        }
        .fab-button:hover { background: var(--primary-dark); transform: scale(1.05); }

        /* Modal Blur */
        .modal { 
            display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; 
            background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); z-index: 1000; align-items: center; justify-content: center;
        }
        .modal-content { 
            background: white; width: 95%; max-width: 600px; border-radius: 24px; padding: 35px; 
            position: relative; animation: slideIn 0.3s ease-out;
        }
        @keyframes slideIn { from { transform: translateY(20px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }

        @media (max-width: 768px) {
            .sidebar { width: 80px; padding: 15px; }
            .brand span, .nav-link span { display: none; }
            .main-wrapper { margin-left: 80px; padding: 20px; }
        }
    </style>
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <main class="main-wrapper">
        <header style="margin-bottom: 30px;">
            <h1>My Products (Inventory)</h1>
            <p style="color: var(--text-muted);">Manage your listed farm products</p>
        </header>

        <?php if (isset($_GET['error']) && $_GET['error'] == 'ordered'): ?>
            <div class="alert-box">
                <i class="fas fa-circle-exclamation"></i>
                <span>This product cannot be deleted because it is already ordered by a customer!</span>
            </div>
        <?php endif; ?>

        <div class="stats-container">
            <div class="stat-card"><h3>Total Products</h3><h2><?php echo $stats['total']; ?></h2></div>
            <div class="stat-card"><h3>Inventory Value</h3><h2><?php echo number_format($stats['revenue']); ?> ETB</h2></div>
            <div class="stat-card"><h3>Unit Metric</h3><h2>KILOGRAM (KG)</h2></div>
        </div>

        <div class="search-area">
            <i class="fa fa-search"></i>
            <input type="text" id="searchInput" onkeyup="liveSearch()" placeholder="Search by crop name or location...">
        </div>

        <div class="product-grid" id="productContainer">
            <?php
            // Fetch Products belonging to the logged-in farmer
            $product_stmt = $conn->prepare("SELECT * FROM products WHERE farmer_id = :farmer_id ORDER BY id DESC");
            $product_stmt->execute([':farmer_id' => $farmer_id]);
            $products = $product_stmt->fetchAll(PDO::FETCH_ASSOC);

            if (count($products) > 0) {
                foreach ($products as $row) {
                    ?>
                    <div class="adv-card">
                        <div class="image-header">
                            <?php 
                            if ($row['quantity'] <= 0) {
                                echo '<span class="status-badge" style="background: #fee2e2; color: #ef4444;">● Sold Out</span>';
                            } elseif ($row['quantity'] < 20) {
                                echo '<span class="status-badge" style="background: #fef3c7; color: #d97706;">● Low Stock</span>';
                            } else {
                                echo '<span class="status-badge" style="background: #ecfdf5; color: #10b981;">● Active</span>';
                            }
                            ?>
                            <img src="../uploads/<?php echo $row['image']; ?>" onerror="this.src='https://via.placeholder.com/400x200?text=No+Image'" alt="Crop">
                        </div>
                        <div class="card-body">
                            <h3><?php echo htmlspecialchars($row['crop_name']); ?></h3>
                            <div class="price-text">
                                <?php echo number_format($row['price_per_kg'], 2); ?> <small>ETB / KG</small>
                            </div>

                            <div class="info-row">
                                <i class="fa-solid fa-scale-balanced"></i> 
                                <strong>Stock:</strong> <?php echo number_format($row['quantity']); ?> Kg Available
                            </div>
                            <div class="info-row">
                                <i class="fa-solid fa-location-dot"></i> 
                                <?php echo htmlspecialchars($row['location']); ?>
                            </div>

                            <div class="card-footer">
                                <a href="edit_product.php?id=<?php echo $row['id']; ?>" class="btn-card btn-edit">
                                    <i class="fa fa-edit"></i> Edit
                                </a>
                                <button class="btn-card btn-delete" onclick="deleteProduct(<?php echo $row['id']; ?>)">
                                    <i class="fa fa-trash"></i> Delete
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php
                }
            } else {
                echo "<div style='grid-column: 1/-1; text-align:center; padding:80px; background:white; border-radius:20px;'>
                        <i class='fa-solid fa-box-open fa-3x' style='color:#ddd; margin-bottom:15px;'></i>
                        <p style='color:#999;'>No products found.</p>
                      </div>";
            }
            ?>
        </div>
    </main>

    <div class="modal" id="productModal">
        <div class="modal-content">
            <span onclick="toggleModal(false)" style="position: absolute; right: 25px; top: 20px; cursor: pointer; font-size: 24px; color: #94a3b8;">&times;</span>
            <h2 style="margin-bottom: 10px; color: var(--text-dark);"><i class="fa-solid fa-plus-circle" style="color:var(--primary)"></i> Post New Crop</h2>
            <p style="color: var(--text-muted); font-size: 14px; margin-bottom: 25px;">Enter crop details in kilograms (KG) to list on market.</p>

            <form id="addProductForm" enctype="multipart/form-data">
                <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 15px; margin-bottom: 15px;">
                    <div>
                        <label style="font-size: 13px; font-weight: 600; display: block; margin-bottom: 5px;">Crop Type</label>
                        <input type="text" name="crop_name" placeholder="e.g. White Teff" required style="width:100%; padding:12px; border-radius:10px; border:1px solid #ddd;">
                    </div>
                    <div>
                        <label style="font-size: 13px; font-weight: 600; display: block; margin-bottom: 5px;">Grade</label>
                        <select name="grade" style="width:100%; padding:12px; border-radius:10px; border:1px solid #ddd;">
                            <option value="Grade A">Grade A</option>
                            <option value="Grade B" selected>Grade B</option>
                            <option value="Grade C">Grade C</option>
                        </select>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                    <div>
                        <label style="font-size: 13px; font-weight: 600; display: block; margin-bottom: 5px;">Quantity (KG)</label>
                        <input type="number" name="quantity" placeholder="e.g. 500" required style="width:100%; padding:12px; border-radius:10px; border:1px solid #ddd;">
                    </div>
                    <div>
                        <label style="font-size: 13px; font-weight: 600; display: block; margin-bottom: 5px;">Price / KG (ETB)</label>
                        <input type="number" step="0.01" name="price" placeholder="e.g. 120" required style="width:100%; padding:12px; border-radius:10px; border:1px solid #ddd;">
                    </div>
                </div>

                <div style="margin-bottom: 15px;">
                    <label style="font-size: 13px; font-weight: 600; display: block; margin-bottom: 5px;">Storage Location</label>
                    <input type="text" name="location" placeholder="e.g. Bahir Dar" required style="width:100%; padding:12px; border-radius:10px; border:1px solid #ddd;">
                </div>

                <div style="margin-bottom: 20px;">
                    <label style="font-size: 13px; font-weight: 600; display: block; margin-bottom: 5px;">Photo</label>
                    <input type="file" name="product_image" accept="image/*" style="font-size: 13px;">
                </div>

                <button type="submit" id="submitBtn" style="background:var(--primary); color:white; padding:15px; border:none; width:100%; border-radius:12px; cursor:pointer; font-size:16px; font-weight:700;">
                    Publish Product
                </button>
            </form>
        </div>
    </div>

    <button class="fab-button" onclick="toggleModal(true)">
        <i class="fa fa-plus-circle"></i> ADD PRODUCT
    </button>

    <script>
        function toggleModal(show) {
            document.getElementById('productModal').style.display = show ? 'flex' : 'none';
        }

        // Handle Add Product via AJAX
        document.getElementById('addProductForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const btn = document.getElementById('submitBtn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';

            fetch('add_product.php?action=save', {
                method: 'POST',
                body: new FormData(this)
            })
            .then(res => res.json())
            .then(data => {
                if(data.status === 'success') {
                    alert('🎉 Product listed successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                    btn.disabled = false;
                    btn.innerHTML = 'Publish Product';
                }
            });
        });

        // Live Search in Product Cards
        function liveSearch() {
            let input = document.getElementById('searchInput').value.toLowerCase();
            let cards = document.getElementsByClassName('adv-card');
            for (let card of cards) {
                let text = card.innerText.toLowerCase();
                card.style.display = text.includes(input) ? "" : "none";
            }
        }

        // Handle Secure Deletion
        function deleteProduct(id) {
            if(confirm('Are you sure you want to delete this product?')) {
                // Redirect to delete_product.php with the product ID
                window.location.href = 'delete_product.php?id=' + id;
            }
        }
    </script>
</body>
</html>