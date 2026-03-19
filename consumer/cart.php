<?php
/**
 * Consumer Shopping Cart View
 * Path: consumer/cart.php
 */
ob_start();
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';

$database = new Database();
$conn = $database->getConnection();

$cart_items = $_SESSION['cart'] ?? [];
$products = [];
$grand_total = 0;

if (!empty($cart_items)) {
    $ids = implode(',', array_keys($cart_items));
    $sql = "SELECT id, crop_name, price_per_kg, image FROM products WHERE id IN ($ids)";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Basket | EthioFarmer</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root { --primary: #10b981; --dark: #1e293b; }
        body { font-family: 'Inter', sans-serif; background: #f8fafc; margin: 0; padding: 40px; }
        .cart-container { max-width: 900px; margin: 0 auto; background: white; padding: 30px; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); }
        .cart-item { display: flex; align-items: center; padding: 20px 0; border-bottom: 1px solid #f1f5f9; }
        .item-img { width: 80px; height: 80px; border-radius: 12px; object-fit: cover; margin-right: 20px; }
        .item-info { flex: 1; }
        .price-col { font-weight: 800; color: var(--primary); width: 120px; text-align: right; }
        .remove-btn { color: #ef4444; cursor: pointer; margin-left: 20px; }
        .checkout-footer { margin-top: 30px; display: flex; justify-content: space-between; align-items: center; }
        .btn-pay { background: var(--primary); color: white; padding: 15px 40px; border-radius: 12px; text-decoration: none; font-weight: 700; }
    </style>
</head>
<body>

<div class="cart-container">
    <h2><i class="fa-solid fa-basket-shopping"></i> Your Shopping Basket</h2>
    
    <?php if (empty($products)): ?>
        <div style="text-align: center; padding: 50px;">
            <i class="fa-solid fa-cart-ghost fa-4x" style="color: #e2e8f0;"></i>
            <p style="color: #94a3b8;">Your basket is empty.</p>
            <a href="dashboard.php" style="color: var(--primary);">Go Shopping</a>
        </div>
    <?php else: ?>
        <?php foreach ($products as $p): 
            $qty = $cart_items[$p['id']];
            $subtotal = $p['price_per_kg'] * $qty;
            $grand_total += $subtotal;
        ?>
        <div class="cart-item">
            <img src="../uploads/<?php echo $p['image']; ?>" class="item-img">
            <div class="item-info">
                <h4 style="margin:0;"><?php echo $p['crop_name']; ?></h4>
                <small style="color: #94a3b8;">Quantity: <?php echo $qty; ?> KG</small>
            </div>
            <div class="price-col"><?php echo number_format($subtotal, 2); ?> ETB</div>
            <i class="fa-solid fa-trash remove-btn" onclick="removeFromCart(<?php echo $p['id']; ?>)"></i>
        </div>
        <?php endforeach; ?>

        <div class="checkout-footer">
            <div>
                <span style="color: #64748b;">Grand Total:</span>
                <h2 style="margin:0; color: var(--dark);"><?php echo number_format($grand_total, 2); ?> ETB</h2>
            </div>
            <a href="checkout.php" class="btn-pay">Proceed to Checkout</a>
        </div>
    <?php endif; ?>
</div>

<script>
    function removeFromCart(id) {
        if(confirm('Remove this item?')) {
            fetch('api/manage_cart.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=remove&product_id=${id}`
            }).then(() => location.reload());
        }
    }
</script>
</body>
</html>