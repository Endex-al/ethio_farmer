<?php
/**
 * Product Detail View for Consumers
 * Path: consumer/view_product.php
 */
ob_start();
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';

// Access Control: Ensure only consumers can view this
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'consumer') {
    header("Location: ../login.php");
    exit();
}

$database = new Database();
$conn = $database->getConnection();

// Get product ID from URL
$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch product details along with seller information
$query = "SELECT p.*, u.fullname as seller_name, u.role as seller_role, u.profile_pic as seller_pic 
          FROM products p 
          JOIN users u ON p.farmer_id = u.id 
          WHERE p.id = :id";

$stmt = $conn->prepare($query);
$stmt->execute(['id' => $product_id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

// Redirect if product doesn't exist
if (!$product) {
    header("Location: dashboard.php");
    exit();
}

// Set image path (fallback to default if missing)
$display_img = (!empty($product['image']) && file_exists("../uploads/" . $product['image'])) 
               ? "../uploads/" . $product['image'] 
               : "../assets/img/default_crop.jpg";

// Get current cart count for the header
$cart_count = isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($product['crop_name']); ?> | Detail</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">
    
    <style>
        :root { --primary: #10b981; --dark: #1e293b; --bg: #f8fafc; }
        body { margin: 0; font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg); display: flex; }
        
        .main-container { margin-left: 280px; width: calc(100% - 280px); padding: 40px; }
        
        .product-card-lg { 
            background: white; 
            border-radius: 30px; 
            display: grid; 
            grid-template-columns: 1fr 1fr; 
            overflow: hidden; 
            box-shadow: 0 20px 40px rgba(0,0,0,0.05);
        }

        .image-section { padding: 20px; }
        .image-section img { width: 100%; height: 500px; object-fit: cover; border-radius: 20px; }

        .info-section { padding: 40px; display: flex; flex-direction: column; gap: 20px; }
        
        .badge { background: #dcfce7; color: #16a34a; padding: 5px 15px; border-radius: 50px; font-weight: 700; font-size: 0.8rem; width: fit-content; }
        
        .price-tag { font-size: 2.5rem; font-weight: 800; color: var(--primary); }
        
        .qty-input-group { display: flex; align-items: center; gap: 15px; margin: 20px 0; }
        .qty-btn { background: #f1f5f9; border: none; width: 40px; height: 40px; border-radius: 10px; cursor: pointer; font-weight: 800; }
        
        .action-btns { display: flex; gap: 15px; margin-top: 20px; }
        .btn-add { flex: 2; background: var(--primary); color: white; border: none; padding: 18px; border-radius: 15px; font-weight: 700; cursor: pointer; transition: 0.3s; }
        .btn-chat { flex: 1; background: var(--dark); color: white; border: none; padding: 18px; border-radius: 15px; font-weight: 700; cursor: pointer; text-align: center; text-decoration: none; }
        
        .btn-add:hover { transform: translateY(-3px); box-shadow: 0 10px 20px rgba(16, 185, 129, 0.2); }

        .seller-info { margin-top: 30px; padding-top: 20px; border-top: 1px solid #f1f5f9; display: flex; align-items: center; gap: 15px; }
        .seller-info img { width: 50px; height: 50px; border-radius: 50%; object-fit: cover; }
    </style>
</head>
<body>

    <?php include 'consumer_sidebar.php'; ?>

    <div class="main-container">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
            <a href="dashboard.php" style="text-decoration: none; color: var(--dark); font-weight: 600;">
                <i class="fa-solid fa-arrow-left"></i> Back to Market
            </a>
            <div style="position: relative;">
                <a href="cart.php" style="font-size: 1.5rem; color: var(--dark);">
                    <i class="fa-solid fa-cart-shopping"></i>
                    <span id="cart-count" style="position: absolute; top:-10px; right:-10px; background:red; color:white; border-radius:50%; padding:2px 7px; font-size:12px;">
                        <?php echo $cart_count; ?>
                    </span>
                </a>
            </div>
        </div>

        <div class="product-card-lg">
            <div class="image-section">
                <img src="<?php echo $display_img; ?>" alt="Crop Image">
            </div>

            <div class="info-section">
                <span class="badge"><?php echo strtoupper($product['category'] ?? 'Organic'); ?></span>
                <h1 style="margin: 10px 0; font-size: 3rem;"><?php echo htmlspecialchars($product['crop_name']); ?></h1>
                
                <div style="color: #64748b; font-weight: 600;">
                    <i class="fa-solid fa-location-dot" style="color: #ef4444;"></i> 
                    <?php echo htmlspecialchars($product['location']); ?>
                </div>

                <p style="color: #64748b; line-height: 1.6;">
                    <?php echo nl2br(htmlspecialchars($product['description'] ?: 'No description provided. High quality fresh produce directly from the farm.')); ?>
                </p>

                <div class="price-tag">
                    <?php echo number_format($product['price_per_kg'], 2); ?> <small style="font-size: 1rem; color: #94a3b8;">ETB/KG</small>
                </div>

                <div class="qty-input-group">
                    <span style="font-weight: 700;">Quantity:</span>
                    <button class="qty-btn" onclick="changeQty(-1)">-</button>
                    <input type="number" id="purchaseQty" value="1" min="1" max="<?php echo $product['quantity']; ?>" 
                           style="width: 60px; text-align: center; border: 1px solid #e2e8f0; border-radius: 8px; padding: 8px; font-weight: 800;">
                    <button class="qty-btn" onclick="changeQty(1)">+</button>
                    <span style="color: #94a3b8; font-size: 0.9rem;">(<?php echo $product['quantity']; ?>kg available)</span>
                </div>

                <div class="action-btns">
                    <button class="btn-add" onclick="addToCart()">
                        <i class="fa-solid fa-basket-shopping"></i> Add to Basket
                    </button>
                    
                    <a href="chat.php?receiver_id=<?php echo $product['farmer_id']; ?>" class="btn-chat">
                        <i class="fa-solid fa-message"></i> Chat
                    </a>
                </div>

                <div class="seller-info">
                    <?php 
                        $s_pic = !empty($product['seller_pic']) ? "../uploads/".$product['seller_pic'] : "https://ui-avatars.com/api/?name=".urlencode($product['seller_name']);
                    ?>
                    <img src="<?php echo $s_pic; ?>" alt="Seller">
                    <div>
                        <div style="font-size: 0.8rem; color: #94a3b8;">Sold by:</div>
                        <div style="font-weight: 700;"><?php echo htmlspecialchars($product['seller_name']); ?> (<?php echo ucfirst($product['seller_role']); ?>)</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Adjust quantity number
        function changeQty(amt) {
            const input = document.getElementById('purchaseQty');
            let val = parseInt(input.value) + amt;
            if(val >= 1 && val <= <?php echo $product['quantity']; ?>) {
                input.value = val;
            }
        }

        // Send data to cart processor
        function addToCart() {
            const qty = document.getElementById('purchaseQty').value;
            const pid = <?php echo $product_id; ?>;
            
            fetch('api/manage_cart.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=add&product_id=${pid}&quantity=${qty}`
            })
            .then(res => res.json())
            .then(data => {
                if(data.status === 'success') {
                    // Update the number in the header immediately
                    document.getElementById('cart-count').innerText = data.totalItems;
                    alert("✅ Product added to your basket!");
                } else {
                    alert("❌ Error: " + data.message);
                }
            })
            .catch(err => alert("Connection error. Check your API folder."));
        }
    </script>
</body>
</html>