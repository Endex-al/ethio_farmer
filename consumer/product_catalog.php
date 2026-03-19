<?php
/**
 * Professional Product Catalog
 * Fixes: Fixed Image Scaling, Origin Badges, and Search Functionality
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'consumer') {
    header("Location: ../index.php");
    exit();
}

$db = (new Database())->getConnection();

try {
    // Fetch products with Seller info and Role
    $sql = "SELECT p.*, u.fullname as s_name, u.role as s_role, u.location as s_location 
            FROM products p 
            JOIN users u ON p.farmer_id = u.id 
            WHERE p.status = 'active' AND p.quantity > 0 
            ORDER BY p.id DESC";
    $products = $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { $products = []; }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Marketplace | Ethio-Farm</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #10b981;
            --dark: #0f172a;
            --bg: #f8fafc;
            --sidebar-width: 260px;
        }

        body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg); margin: 0; display: flex; }

        /* Sidebar Styling */
        .sidebar { width: var(--sidebar-width); height: 100vh; background: var(--dark); position: fixed; padding: 2rem 1.5rem; color: white; }
        .nav-link { color: #94a3b8; text-decoration: none; display: flex; align-items: center; gap: 12px; padding: 12px; border-radius: 10px; margin-bottom: 8px; font-weight: 600; }
        .nav-link.active { background: var(--primary); color: white; }

        /* Main Content */
        .main-content { margin-left: var(--sidebar-width); width: calc(100% - var(--sidebar-width)); padding: 40px; }

        /* Search Header */
        .catalog-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; }
        .search-container { background: white; padding: 12px 20px; border-radius: 15px; display: flex; align-items: center; box-shadow: 0 2px 10px rgba(0,0,0,0.05); width: 400px; }
        .search-container input { border: none; outline: none; margin-left: 10px; width: 100%; font-size: 0.95rem; }

        /* Product Grid */
        .product-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 25px; }
        
        .product-card { 
            background: white; border-radius: 20px; overflow: hidden; 
            box-shadow: 0 4px 20px rgba(0,0,0,0.05); border: 1px solid #f1f5f9;
            transition: 0.3s ease;
        }
        .product-card:hover { transform: translateY(-5px); }

        /* Image Box - FIXED RATIO */
        .img-container { width: 100%; height: 200px; position: relative; overflow: hidden; background: #f1f5f9; }
        .img-container img { width: 100%; height: 100%; object-fit: cover; }

        /* Origin Badges */
        .badge { position: absolute; top: 12px; left: 12px; padding: 5px 12px; border-radius: 30px; font-size: 0.7rem; font-weight: 800; color: white; text-transform: uppercase; }
        .badge.farmer { background: var(--primary); }
        .badge.trader { background: #3b82f6; }

        .card-body { padding: 20px; }
        .crop-name { font-size: 1.2rem; font-weight: 800; margin: 0; color: var(--dark); }
        .location { font-size: 0.8rem; color: #64748b; margin: 5px 0 15px 0; display: flex; align-items: center; gap: 5px; }

        .price-section { display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #f1f5f9; padding-top: 15px; }
        .price-text { font-size: 1.3rem; font-weight: 800; color: var(--primary); }
        .price-text span { font-size: 0.7rem; color: #94a3b8; }

        .btn-cart { background: var(--dark); color: white; border: none; width: 45px; height: 45px; border-radius: 12px; cursor: pointer; transition: 0.3s; }
        .btn-cart:hover { background: var(--primary); }

        /* Notification */
        #cart-toast { position: fixed; bottom: 20px; right: 20px; background: var(--dark); color: white; padding: 15px 25px; border-radius: 12px; display: none; z-index: 1000; animation: slideUp 0.3s; }
        @keyframes slideUp { from { transform: translateY(100%); } to { transform: translateY(0); } }
    </style>
</head>
<body>

    <aside class="sidebar">
        <div style="font-size: 1.5rem; font-weight: 800; color: var(--primary); margin-bottom: 3rem;"><i class="fas fa-leaf"></i> ETHIO-FARM</div>
        <a href="consumer_dashboard.php" class="nav-link"><i class="fas fa-th-large"></i> Dashboard</a>
        <a href="product_catalog.php" class="nav-link active"><i class="fas fa-store"></i> Browse Market</a>
        <a href="my_orders.php" class="nav-link"><i class="fas fa-box"></i> My Orders</a>
        <a href="cart.php" class="nav-link"><i class="fas fa-shopping-cart"></i> My Basket</a>
        <a href="../logout.php" class="nav-link" style="margin-top: auto; color: #ef4444;"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </aside>

    <main class="main-content">
        <header class="catalog-header">
            <div>
                <h1 style="margin:0; font-weight:800;">Marketplace</h1>
                <p style="color: #64748b;">Browse fresh crops directly from the source.</p>
            </div>
            <div class="search-container">
                <i class="fas fa-search" style="color: #cbd5e1;"></i>
                <input type="text" id="searchInput" placeholder="Search by crop or farmer name..." onkeyup="filterProducts()">
            </div>
        </header>

        <div class="product-grid" id="productGrid">
            <?php foreach($products as $p): ?>
            <div class="product-card">
                <div class="img-container">
                    <img src="../uploads/<?php echo $p['image'] ?: 'default_crop.jpg'; ?>" onerror="this.src='../assets/img/default_crop.jpg'">
                    <span class="badge <?php echo $p['s_role']; ?>">
                        <i class="fas <?php echo ($p['s_role'] == 'farmer') ? 'fa-tractor' : 'fa-store'; ?>"></i>
                        <?php echo $p['s_role']; ?>
                    </span>
                </div>
                
                <div class="card-body">
                    <div style="font-size: 0.7rem; font-weight: 800; color: var(--primary); text-transform: uppercase;"><?php echo $p['grade']; ?></div>
                    <h3 class="crop-name"><?php echo $p['crop_name']; ?></h3>
                    <div class="location"><i class="fas fa-map-marker-alt"></i> <?php echo $p['s_location'] ?: 'Not Specified'; ?></div>
                    <div style="font-size: 0.85rem; margin-bottom: 15px;"><i class="fas fa-user-circle"></i> Sold by: <strong><?php echo $p['s_name']; ?></strong></div>

                    <div class="price-section">
                        <div class="price-text"><?php echo number_format($p['price_per_kg'], 2); ?> <span>ETB/kg</span></div>
                        <button class="btn-cart" onclick="addToBasket(<?php echo $p['id']; ?>, '<?php echo addslashes($p['crop_name']); ?>')">
                            <i class="fas fa-cart-plus"></i>
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </main>

    <div id="cart-toast"></div>

    <script>
        // Live Search Function
        function filterProducts() {
            let input = document.getElementById('searchInput').value.toLowerCase();
            let cards = document.getElementsByClassName('product-card');
            
            for (let card of cards) {
                let name = card.querySelector('.crop-name').innerText.toLowerCase();
                let seller = card.innerText.toLowerCase();
                if (name.includes(input) || seller.includes(input)) {
                    card.style.display = "";
                } else {
                    card.style.display = "none";
                }
            }
        }

        // AJAX Add to Cart
        function addToBasket(id, name) {
            fetch('cart_handler.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `product_id=${id}&action=add`
            }).then(() => {
                const toast = document.getElementById('cart-toast');
                toast.innerHTML = `<i class="fas fa-check-circle"></i> ${name} added to your basket!`;
                toast.style.display = 'block';
                setTimeout(() => { toast.style.display = 'none'; }, 3000);
            });
        }
    </script>
</body>
</html>