<?php
/**
 * Advanced Product Details View
 * Features: Clean Layout (No Sidebar), Real-time Calculation, Glassmorphism UI
 * Location: trader/view_details.php
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';

// Access Control
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'trader') {
    header("Location: ../index.php");
    exit();
}

$database = new Database();
$conn = $database->getConnection();

$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch Product with Owner details (Farmer or Trader)
$query = "SELECT p.*, u.fullname as owner_name, u.phone as owner_phone, u.id as owner_id, 
                 u.profile_pic as owner_pic, u.role as owner_role 
          FROM products p 
          JOIN users u ON p.farmer_id = u.id 
          WHERE p.id = :id";
$stmt = $conn->prepare($query);
$stmt->execute(['id' => $product_id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    header("Location: market.php");
    exit();
}

// Image Handling
$img_name = trim($product['image']);
$img_path = "../uploads/" . $img_name;
$display_img = (!empty($img_name) && file_exists($img_path) && preg_match('/\.(jpg|jpeg|png|webp)$/i', $img_name)) ? $img_path : null;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['crop_name']); ?> | EthioFarmer</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;600;800&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary: #10b981;
            --primary-dark: #059669;
            --secondary: #1e293b;
            --text-main: #0f172a;
            --text-muted: #64748b;
            --bg-glass: rgba(255, 255, 255, 0.8);
        }

        body {
            margin: 0;
            padding: 0;
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            min-height: 100vh;
            color: var(--text-main);
        }

        /* Navbar - Simple & Clean for Details Page */
        .nav-header {
            padding: 20px 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: var(--bg-glass);
            backdrop-filter: blur(10px);
            position: sticky;
            top: 0;
            z-index: 100;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }

        .back-btn {
            text-decoration: none;
            color: var(--secondary);
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: 0.3s;
        }
        .back-btn:hover { color: var(--primary); transform: translateX(-5px); }

        .container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .product-grid {
            display: grid;
            grid-template-columns: 1.1fr 0.9fr;
            gap: 40px;
            align-items: start;
        }

        /* Image Section */
        .image-card {
            background: white;
            padding: 15px;
            border-radius: 30px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.05);
            position: sticky;
            top: 100px;
        }

        .main-img-container {
            width: 100%;
            height: 500px;
            border-radius: 20px;
            overflow: hidden;
            background: #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .main-img-container img { width: 100%; height: 100%; object-fit: cover; transition: 0.5s; }
        .main-img-container:hover img { transform: scale(1.05); }

        /* Details Section */
        .details-card {
            background: white;
            padding: 40px;
            border-radius: 30px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.05);
        }

        .stock-badge {
            background: #dcfce7;
            color: #16a34a;
            padding: 6px 16px;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 700;
            display: inline-block;
        }

        .product-name { font-size: 3rem; font-weight: 800; margin: 20px 0 10px 0; letter-spacing: -1px; }
        .location { color: var(--text-muted); display: flex; align-items: center; gap: 8px; font-size: 1.1rem; margin-bottom: 30px; }

        .price-section {
            background: #f8fafc;
            padding: 20px;
            border-radius: 20px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .price-val { font-size: 1.8rem; font-weight: 800; color: var(--primary); }
        .price-val small { font-size: 1rem; color: var(--text-muted); }

        /* Order Form */
        .order-box h3 { margin-top: 0; font-size: 1.2rem; }
        .qty-input-group {
            margin-bottom: 25px;
        }
        .qty-input-group label { display: block; margin-bottom: 10px; font-weight: 600; color: var(--text-muted); }
        .qty-input-group input {
            width: 100%;
            padding: 18px;
            border: 2px solid #e2e8f0;
            border-radius: 15px;
            font-size: 1.2rem;
            font-weight: 700;
            outline: none;
            transition: 0.3s;
        }
        .qty-input-group input:focus { border-color: var(--primary); box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.1); }

        .total-banner {
            background: var(--secondary);
            color: white;
            padding: 20px;
            border-radius: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .total-val { font-size: 1.5rem; font-weight: 800; color: var(--primary); }

        .btn-submit {
            width: 100%;
            background: var(--primary);
            color: white;
            border: none;
            padding: 20px;
            border-radius: 15px;
            font-size: 1.1rem;
            font-weight: 700;
            cursor: pointer;
            transition: 0.3s;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
        }
        .btn-submit:hover { background: var(--primary-dark); transform: translateY(-2px); }

        /* Farmer Profile Block */
        .farmer-info-box {
            margin-top: 40px;
            padding-top: 30px;
            border-top: 1px solid #f1f5f9;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .farmer-img { width: 60px; height: 60px; border-radius: 50%; object-fit: cover; background: #e2e8f0; }
        .farmer-details h4 { margin: 0; font-size: 1.1rem; }
        .farmer-details p { margin: 2px 0 0 0; color: var(--text-muted); font-size: 0.85rem; }
        
        .chat-link {
            margin-left: auto;
            background: #f1f5f9;
            color: var(--secondary);
            width: 45px;
            height: 45px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: 0.3s;
        }
        .chat-link:hover { background: var(--secondary); color: white; }

        @media (max-width: 968px) {
            .product-grid { grid-template-columns: 1fr; }
            .product-name { font-size: 2.2rem; }
            .image-card { position: relative; top: 0; }
        }
    </style>
</head>
<body>

    <nav class="nav-header">
        <a href="market.php" class="back-btn">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Back to Marketplace</span>
        </a>
        <div style="font-weight: 800; font-size: 1.2rem; color: var(--primary);">EthioFarmer</div>
    </nav>

    <div class="container">
        <div class="product-grid">
            
            <div class="image-card">
                <div class="main-img-container">
                    <?php if ($display_img): ?>
                        <img src="<?php echo $display_img; ?>" alt="Crop Image">
                    <?php else: ?>
                        <div style="text-align: center; color: #cbd5e1;">
                            <i class="fa-solid fa-leaf fa-5x"></i>
                            <p>No Image Uploaded</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="details-card">
                <span class="stock-badge">
                    <i class="fa-solid fa-cubes"></i> <?php echo $product['quantity']; ?> KG Available
                </span>
                
                <h1 class="product-name"><?php echo htmlspecialchars($product['crop_name']); ?></h1>
                
                <div class="location">
                    <i class="fa-solid fa-location-dot" style="color: #f43f5e;"></i>
                    <?php echo htmlspecialchars($product['location']); ?>, Ethiopia
                </div>

                <div class="price-section">
                    <span style="font-weight: 600; color: var(--text-muted);">Current Price</span>
                    <span class="price-val">
                        <?php echo number_format($product['price_per_kg'], 2); ?> 
                        <small>ETB / KG</small>
                    </span>
                </div>

                <div class="order-box">
                    <?php 
                    // Check if current user is the owner of this product
                    $is_owner = ($product['owner_id'] == $_SESSION['user_id']);
                    ?>
                    
                    <?php if (!$is_owner): ?>
                    <form id="orderForm">
                        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                        <input type="hidden" id="unitPrice" value="<?php echo $product['price_per_kg']; ?>">
                        <input type="hidden" id="maxStock" value="<?php echo $product['quantity']; ?>">

                        <div class="qty-input-group">
                            <label for="orderQty">Purchase Quantity (KG)</label>
                            <input type="number" id="orderQty" name="quantity" min="1" max="<?php echo $product['quantity']; ?>" placeholder="0" required>
                        </div>

                        <div class="total-banner">
                            <span style="font-weight: 600; opacity: 0.8;">Total Order Value:</span>
                            <span class="total-val" id="totalDisplay">0.00 ETB</span>
                        </div>

                        <button type="submit" class="btn-submit">
                            <i class="fa-solid fa-cart-shopping"></i>
                            Place Your Order
                        </button>
                    </form>
                    <?php else: ?>
                    <div style="background: #f8fafc; padding: 30px; border-radius: 20px; text-align: center;">
                        <i class="fa-solid fa-store" style="font-size: 48px; color: #94a3b8; margin-bottom: 15px;"></i>
                        <h3 style="margin: 0 0 10px 0; color: #0f172a;">This is Your Product</h3>
                        <p style="color: #64748b; margin-bottom: 20px;">
                            You cannot order your own product. This product is available for other traders to purchase.
                        </p>
                        <a href="my_products.php" class="btn-submit" style="background: #3b82f6;">
                            <i class="fa-solid fa-box"></i> Manage Your Products
                        </a>
                    </div>
                    <?php endif; ?>
                </div>

               <div class="farmer-info-box">
    <?php 
        // Determine the profile picture path
        $owner_profile_pic = trim($product['owner_pic']);
        $owner_img_path = "../upload/" . $owner_profile_pic; 

        // If photo exists in folder, show it. If not, show a professional Avatar.
        if (!empty($owner_profile_pic) && file_exists($owner_img_path)) {
            $final_owner_img = $owner_img_path;
        } else {
            $initial = urlencode(substr($product['owner_name'], 0, 1));
            $bg_color = ($product['owner_role'] === 'farmer') ? '10b981' : 'f59e0b';
            $final_owner_img = "https://ui-avatars.com/api/?name=$initial&background=$bg_color&color=fff&size=128";
        }
        
        // Determine role label
        $role_label = ($product['owner_role'] === 'farmer') ? 'Verified Farmer' : 'Verified Trader';
        $role_icon = ($product['owner_role'] === 'farmer') ? 'fa-seedling' : 'fa-store';
    ?>
    
    <div style="position: relative;">
        <img src="<?php echo $final_owner_img; ?>" alt="Owner" class="farmer-img" 
             style="width: 65px; height: 65px; border-radius: 50%; object-fit: cover; border: 3px solid #f1f5f9;">
        <span style="position: absolute; bottom: 5px; right: 0; width: 15px; height: 15px; background: #10b981; border: 2px solid white; border-radius: 50%;" title="Online"></span>
    </div>

    <div class="farmer-details">
        <h4 style="margin: 0; font-size: 1.15rem; color: #1e293b;"><?php echo htmlspecialchars($product['owner_name']); ?></h4>
        <p style="margin: 3px 0 0 0; color: #10b981; font-size: 0.85rem; font-weight: 600;">
            <i class="fa-solid fa-circle-check"></i> <?php echo $role_label; ?>
        </p>
        <p style="margin: 2px 0 0 0; color: #94a3b8; font-size: 0.8rem;">
            <i class="fa-solid fa-phone"></i> <?php echo htmlspecialchars($product['owner_phone']); ?>
        </p>
    </div>

    <a href="messages.php?receiver_id=<?php echo $product['owner_id']; ?>" class="chat-link" title="Message Seller">
        <i class="fa-solid fa-comment-dots" style="font-size: 1.2rem;"></i>
    </a>
</div>

    <script>
        // Real-time calculation logic
        const qtyInput = document.getElementById('orderQty');
        const unitPrice = parseFloat(document.getElementById('unitPrice').value);
        const totalDisplay = document.getElementById('totalDisplay');
        const maxStock = parseInt(document.getElementById('maxStock').value);

        qtyInput.addEventListener('input', () => {
            let val = parseInt(qtyInput.value) || 0;
            
            if (val > maxStock) {
                alert("Only " + maxStock + " KG in stock!");
                qtyInput.value = maxStock;
                val = maxStock;
            }

            const total = val * unitPrice;
            totalDisplay.innerText = total.toLocaleString(undefined, {minimumFractionDigits: 2}) + " ETB";
        });

        // AJAX Order Submission
        document.getElementById('orderForm').onsubmit = function(e) {
            e.preventDefault();
            const btn = this.querySelector('button');
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Processing...';
            btn.disabled = true;

            const formData = new URLSearchParams(new FormData(this));

            fetch('process_order.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    alert("✅ Order Successful! Redirecting to your orders...");
                    window.location.href = "my_orders.php";
                } else {
                    alert("❌ Error: " + data.message);
                    btn.innerHTML = '<i class="fa-solid fa-cart-shopping"></i> Place Your Order';
                    btn.disabled = false;
                }
            })
            .catch(err => {
                alert("Connection Error. Try again.");
                btn.innerHTML = '<i class="fa-solid fa-cart-shopping"></i> Place Your Order';
                btn.disabled = false;
            });
        };
    </script>
</body>
</html>