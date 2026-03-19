<?php
/**
 * Delete Product - Trader can delete their posted product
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

$user_id = $_SESSION['user_id'];
$product_id = $_GET['id'] ?? 0;

if (!$product_id) {
    header("Location: my_products.php?error=invalid");
    exit();
}

// DB connection
try {
    $database = new Database();
    $conn = $database->getConnection();
} catch (Exception $e) {
    die("Database connection failed.");
}

// Delete product
try {
    // First, get the image filename to delete it
    $stmt = $conn->prepare("SELECT image FROM products WHERE id = :id AND farmer_id = :user_id");
    $stmt->execute(['id' => $product_id, 'user_id' => $user_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$product) {
        header("Location: my_products.php?error=notfound");
        exit();
    }
    
    // Delete related orders first (if any)
    $stmt = $conn->prepare("DELETE FROM orders WHERE product_id = :id");
    $stmt->execute(['id' => $product_id]);
    
    // Delete related bids (if any)
    $stmt = $conn->prepare("DELETE FROM bids WHERE product_id = :id");
    $stmt->execute(['id' => $product_id]);
    
    // Now delete the product from database
    $stmt = $conn->prepare("DELETE FROM products WHERE id = :id AND farmer_id = :user_id");
    $result = $stmt->execute(['id' => $product_id, 'user_id' => $user_id]);
    
    if (!$result) {
        header("Location: my_products.php?error=delete_failed");
        exit();
    }
    
    // Delete the image file if exists
    if (!empty($product['image']) && $product['image'] !== 'default_crop.jpg') {
        $image_path = "../uploads/" . $product['image'];
        if (file_exists($image_path)) {
            @unlink($image_path);
        }
    }
    
    header("Location: my_products.php?success=deleted");
    exit();
    
} catch (PDOException $e) {
    // Log the error for debugging
    error_log("Delete error: " . $e->getMessage());
    header("Location: my_products.php?error=delete_failed&msg=" . urlencode($e->getMessage()));
    exit();
}
?>
