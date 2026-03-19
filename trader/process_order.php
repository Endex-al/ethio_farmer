<?php
/**
 * Process Order - AJAX Version
 * Handles stock deduction and order recording.
 * FIXED: Role check improved to prevent "Unauthorized Access" errors.
 */
session_start();
require_once '../db/Database.php';

// Set header to JSON so JavaScript can read the response
header('Content-Type: application/json');

// 1. IMPROVED Check Login & Role
// Use trim() to remove spaces and strtolower() to handle 'Trader' vs 'trader'
$user_id = $_SESSION['user_id'] ?? null;
$user_role = isset($_SESSION['role']) ? strtolower(trim($_SESSION['role'])) : '';

if (!$user_id || $user_role !== 'trader') {
    echo json_encode([
        'status' => 'error', 
        'message' => 'Unauthorized Access. Current Role: ' . ($user_role ?: 'None') . '. Please log in as a Trader.'
    ]);
    exit;
}

$database = new Database();
$db = $database->getConnection();

// 2. Process POST Request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Collect and validate inputs
    $product_id = $_POST['product_id'] ?? null;
    $order_qty  = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 0;
    $trader_id  = $_SESSION['user_id'];

    if (!$product_id || $order_qty <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid product ID or quantity.']);
        exit;
    }

    try {
        // Start Transaction to ensure data integrity
        $db->beginTransaction();

        // 3. Verify Product Stock and check if trader is trying to buy their own product
        $check = $db->prepare("SELECT p.quantity, p.price_per_kg, p.farmer_id 
                              FROM products p 
                              WHERE p.id = ? FOR UPDATE");
        $check->execute([$product_id]);
        $product = $check->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            throw new Exception("Product not found.");
        }
        
        // Check if trader is trying to buy their own product
        $owner_check = $db->prepare("SELECT farmer_id FROM products WHERE id = ?");
        $owner_check->execute([$product_id]);
        $owner = $owner_check->fetch(PDO::FETCH_ASSOC);
        
        if ($owner && $owner['farmer_id'] == $trader_id) {
            throw new Exception("You cannot order your own product.");
        }

        if (!$product) {
            throw new Exception("Product not found in the database.");
        }

        if ($product['quantity'] < $order_qty) {
            throw new Exception("Not enough stock available. Available: " . $product['quantity'] . " KG");
        }

        // 4. Calculate Total Price
        $total_price = $product['price_per_kg'] * $order_qty;

        // 5. Update Product Table (Decrease stock)
        $new_qty = $product['quantity'] - $order_qty;
        $product_status = ($new_qty <= 0) ? 'sold_out' : 'active';
        
        // Update stock, product status, and set transport_status for transporters
        $update = $db->prepare("UPDATE products SET 
                                quantity = ?, 
                                status = ?, 
                                transport_status = 'pending' 
                                WHERE id = ?");
        $update->execute([$new_qty, $product_status, $product_id]);

        // 6. Insert Order into 'orders' table
        $sql = "INSERT INTO orders (trader_id, product_id, quantity, total_price, status) 
                VALUES (?, ?, ?, ?, 'Pending')";
        $stmt = $db->prepare($sql);
        $stmt->execute([$trader_id, $product_id, $order_qty, $total_price]);

        // 7. Commit changes to Database
        $db->commit();
        
        // 8. Return Success to JavaScript
        echo json_encode(['status' => 'success']);

    } catch (Exception $e) {
        // If anything fails, undo all database changes
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid Request Method.']);
}
?>