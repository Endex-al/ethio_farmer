<?php
/**
 * Advanced Checkout Page
 * Handles order finalization and database insertion
 */
if (session_status() === PHP_SESSION_NONE) { 
    session_start(); 
}

require_once '../db/Database.php';

// Check if user is logged in and has items in cart
if (!isset($_SESSION['user_id']) || empty($_SESSION['cart'])) {
    header("Location: product_catalog.php");
    exit();
}

$db = (new Database())->getConnection();
$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Fetch Cart Details with farmer info
$placeholders = implode(',', array_fill(0, count($_SESSION['cart']), '?'));
$stmt = $db->prepare("SELECT p.id, p.crop_name, p.price_per_kg, p.farmer_id, u.fullname as farmer_name 
                      FROM products p 
                      JOIN users u ON p.farmer_id = u.id 
                      WHERE p.id IN ($placeholders)");
$stmt->execute(array_keys($_SESSION['cart']));
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

$grand_total = 0;
foreach ($items as $item) {
    $grand_total += $item['price_per_kg'] * $_SESSION['cart'][$item['id']];
}

// Process Order Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = isset($_POST['full_name']) ? trim($_POST['full_name']) : '';
    $delivery_address = isset($_POST['delivery_address']) ? trim($_POST['delivery_address']) : '';

    // Validate inputs
    if (empty($full_name) || empty($delivery_address)) {
        $error = "Please fill in all required fields.";
    } else {
        try {
            $db->beginTransaction();

            foreach ($items as $item) {
                $qty = $_SESSION['cart'][$item['id']];
                $subtotal = $item['price_per_kg'] * $qty;
                
                // Insert into orders table
                // buyer_id = consumer_id, buyer_type = 'consumer'
                $insert = $db->prepare("INSERT INTO orders (buyer_id, buyer_type, product_id, quantity, total_price, status, created_at) 
                                       VALUES (?, ?, ?, ?, ?, 'Pending', NOW())");
                $insert->execute([$user_id, 'consumer', $item['id'], $qty, $subtotal]);

                // Reduce stock in products table
                $updateStock = $db->prepare("UPDATE products SET quantity = quantity - ? WHERE id = ?");
                $updateStock->execute([$qty, $item['id']]);
            }

            $db->commit();
            unset($_SESSION['cart']);
            header("Location: my_orders.php?success=1");
            exit();

        } catch (Exception $e) {
            $db->rollBack();
            $error = "Order failed: " . $e->getMessage();
        }
    }
}

// Get user info if available
$user_name = isset($_SESSION['full_name']) ? htmlspecialchars($_SESSION['full_name']) : '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secure Checkout | Ethio-Farm</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Plus Jakarta Sans', sans-serif; 
            background: #f8fafc; 
            padding: 40px 20px;
            margin: 0;
            display: flex;
        }
        .checkout-container { 
            max-width: 1000px; 
            margin: 0 auto; 
            display: grid; 
            grid-template-columns: 1fr 350px; 
            gap: 30px;
            margin-left: 280px;
            width: calc(100% - 280px);
        }
        .card { 
            background: white; 
            padding: 30px; 
            border-radius: 20px; 
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }
        h2 { 
            margin-top: 0; 
            margin-bottom: 20px;
            font-weight: 800; 
            color: #0f172a; 
            font-size: 1.5rem;
        }
        h3 { 
            margin-top: 0; 
            margin-bottom: 15px;
            font-weight: 700;
            color: #0f172a;
        }
        .form-group { 
            margin-bottom: 20px; 
        }
        label { 
            display: block; 
            margin-bottom: 8px; 
            font-weight: 600; 
            color: #64748b;
            font-size: 0.95rem;
        }
        input, textarea { 
            width: 100%; 
            padding: 12px; 
            border: 1px solid #e2e8f0; 
            border-radius: 10px; 
            font-family: inherit;
            font-size: 1rem;
        }
        input:focus, textarea:focus {
            outline: none;
            border-color: #10b981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
        }
        textarea {
            resize: vertical;
            min-height: 80px;
        }
        .error-message {
            background: #fee2e2;
            color: #991b1b;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #dc2626;
        }
        .success-message {
            background: #dcfce7;
            color: #166534;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #16a34a;
        }
        .order-summary-item { 
            display: flex; 
            justify-content: space-between; 
            margin-bottom: 12px; 
            font-size: 0.95rem;
            padding-bottom: 12px;
            border-bottom: 1px solid #f1f5f9;
        }
        .order-summary-item:last-of-type {
            border-bottom: none;
        }
        .farmer-info {
            font-size: 0.85rem;
            color: #64748b;
            margin-top: 4px;
        }
        .order-total {
            margin-top: 20px; 
            padding-top: 20px; 
            border-top: 2px solid #f1f5f9; 
            display: flex; 
            justify-content: space-between; 
            font-weight: 800; 
            font-size: 1.2rem;
        }
        .order-total span:last-child {
            color: #10b981;
        }
        .terms {
            font-size: 0.75rem; 
            color: #94a3b8; 
            margin: 20px 0;
        }
        .btn-confirm { 
            background: #10b981; 
            color: white; 
            border: none; 
            width: 100%; 
            padding: 15px; 
            border-radius: 12px; 
            font-size: 1rem; 
            font-weight: 700; 
            cursor: pointer; 
            transition: 0.3s;
        }
        .btn-confirm:hover { 
            background: #059669; 
        }
        .btn-confirm:active {
            transform: scale(0.98);
        }
        hr {
            border: 0; 
            border-top: 1px solid #f1f5f9; 
            margin-bottom: 20px;
        }
        @media (max-width: 768px) {
            .checkout-container {
                grid-template-columns: 1fr;
            }
            body {
                padding: 20px;
            }
            .card {
                padding: 20px;
            }
        }
    </style>
</head>
<body>

    <?php include 'consumer_sidebar.php'; ?>

    <div class="checkout-container">
        <form id="checkoutForm" method="POST">
            <div class="card">
                <?php if (!empty($error)): ?>
                    <div class="error-message">
                        <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <h2><i class="fas fa-shipping-fast"></i> Delivery Details</h2>
                
                <div class="form-group">
                    <label for="full_name">Full Name *</label>
                    <input type="text" id="full_name" name="full_name" value="<?php echo $user_name; ?>" required>
                </div>

                <div class="form-group">
                    <label for="delivery_address">Delivery Address (Specific Location/Woreda) *</label>
                    <textarea id="delivery_address" name="delivery_address" placeholder="Enter your detailed address..." required></textarea>
                </div>
            </div>
        </form>

        <div class="order-sidebar">
            <div class="card">
                <h3><i class="fas fa-receipt"></i> Order Summary</h3>
                <hr>
                
                <?php foreach($items as $item): ?>
                    <div class="order-summary-item">
                        <div>
                            <div><?php echo htmlspecialchars($item['crop_name']); ?> (x<?php echo intval($_SESSION['cart'][$item['id']]); ?>kg)</div>
                            <div class="farmer-info"><i class="fas fa-user-tie"></i> From: <?php echo htmlspecialchars($item['farmer_name']); ?></div>
                        </div>
                        <span><?php echo number_format($item['price_per_kg'] * $_SESSION['cart'][$item['id']], 2); ?> ETB</span>
                    </div>
                <?php endforeach; ?>

                <div class="order-total">
                    <span>Total</span>
                    <span><?php echo number_format($grand_total, 2); ?> ETB</span>
                </div>

                <p class="terms">By confirming, you agree to Ethio-Farm's terms of service.</p>
                
                <button type="submit" form="checkoutForm" class="btn-confirm">
                    <i class="fas fa-check-circle"></i> Place Order Now
                </button>
            </div>
        </div>
    </div>

</body>
</html>
