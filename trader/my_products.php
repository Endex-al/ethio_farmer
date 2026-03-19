<?php
/**
 * My Products - Trader can view, edit, and delete their posted products
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../db/Database.php';

// Auth check - trader only
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'trader') {
    header("Location: ../index.php");
    exit();
}

// Handle Language Switching BEFORE any output
if (isset($_GET['lang'])) {
    $_SESSION['lang'] = $_GET['lang'];
    $clean_url = strtok($_SERVER['REQUEST_URI'], '?');
    header("Location: $clean_url");
    exit();
}

$user_id = $_SESSION['user_id'];

// DB connection
try {
    $database = new Database();
    $conn = $database->getConnection();
} catch (Exception $e) {
    die("Database connection failed.");
}

// Fetch trader's products
$products = [];
try {
    $stmt = $conn->prepare("
        SELECT id, crop_name as name, grade as category, price_per_kg as price, 
               quantity, image, created_at
        FROM products 
        WHERE farmer_id = :user_id 
        ORDER BY created_at DESC
    ");
    $stmt->execute(['user_id' => $user_id]);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_msg = "Error fetching products: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Products | Trader</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Inter', sans-serif;
            background: #f8fafc;
            margin-left: 260px;
        }
        
        .main-content {
            padding: 100px 40px 40px;
        }
        
        .page-header {
            margin-bottom: 30px;
        }
        
        .page-header h1 {
            font-size: 28px;
            color: #0f172a;
            margin-bottom: 8px;
        }
        
        .page-header p {
            color: #64748b;
            font-size: 14px;
        }
        
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
        }
        
        .product-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .product-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px -1px rgba(0,0,0,0.1);
        }
        
        .product-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            background: #e2e8f0;
        }
        
        .product-info {
            padding: 20px;
        }
        
        .product-name {
            font-size: 18px;
            font-weight: 600;
            color: #0f172a;
            margin-bottom: 8px;
        }
        
        .product-category {
            display: inline-block;
            background: #f1f5f9;
            color: #64748b;
            padding: 4px 12px;
            border-radius: 6px;
            font-size: 12px;
            margin-bottom: 12px;
        }
        
        .product-details {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
        }
        
        .product-price {
            font-size: 20px;
            font-weight: 700;
            color: #10b981;
        }
        
        .product-quantity {
            color: #64748b;
            font-size: 14px;
        }
        
        .product-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn {
            flex: 1;
            padding: 10px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            text-align: center;
            font-size: 14px;
        }
        
        .btn-edit {
            background: #3b82f6;
            color: white;
        }
        
        .btn-edit:hover {
            background: #2563eb;
        }
        
        .btn-delete {
            background: #ef4444;
            color: white;
        }
        
        .btn-delete:hover {
            background: #dc2626;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 16px;
        }
        
        .empty-state i {
            font-size: 64px;
            color: #cbd5e1;
            margin-bottom: 20px;
        }
        
        .empty-state h3 {
            color: #0f172a;
            margin-bottom: 10px;
        }
        
        .empty-state p {
            color: #64748b;
            margin-bottom: 20px;
        }
        
        .btn-primary {
            display: inline-block;
            background: #10b981;
            color: white;
            padding: 12px 24px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
        }
        
        .btn-primary:hover {
            background: #059669;
        }
        
        .status-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-active {
            background: #d1fae5;
            color: #065f46;
        }
        
        .status-sold {
            background: #fee2e2;
            color: #991b1b;
        }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    <div class="page-header">
        <h1><i class="fas fa-box"></i> My Products</h1>
        <p>Manage your posted products</p>
    </div>
    
    <?php if (empty($products)): ?>
        <div class="empty-state">
            <i class="fas fa-box-open"></i>
            <h3>No Products Yet</h3>
            <p>You haven't posted any products. Start by adding your first product!</p>
            <a href="add_product.php" class="btn-primary">
                <i class="fas fa-plus-circle"></i> Add Product
            </a>
        </div>
    <?php else: ?>
        <div class="products-grid">
            <?php foreach ($products as $product): ?>
                <div class="product-card">
                    <?php 
                    $image_path = !empty($product['image']) ? '../uploads/' . $product['image'] : 'https://via.placeholder.com/300x200?text=No+Image';
                    ?>
                    <img src="<?php echo htmlspecialchars($image_path); ?>" alt="Product" class="product-image">
                    
                    <div class="product-info">
                        <h3 class="product-name"><?php echo htmlspecialchars($product['name']); ?></h3>
                        <span class="product-category"><?php echo htmlspecialchars($product['category']); ?></span>
                        
                        <div class="product-details">
                            <span class="product-price"><?php echo number_format($product['price'], 2); ?> ETB</span>
                            <span class="product-quantity">Qty: <?php echo htmlspecialchars($product['quantity']); ?></span>
                        </div>
                        
                        <div class="product-actions">
                            <a href="edit_product.php?id=<?php echo $product['id']; ?>" class="btn btn-edit">
                                <i class="fas fa-edit"></i> Edit
                            </a>
                            <a href="delete_product.php?id=<?php echo $product['id']; ?>" 
                               class="btn btn-delete" 
                               onclick="return confirm('Are you sure you want to delete this product?')">
                                <i class="fas fa-trash"></i> Delete
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

</body>
</html>