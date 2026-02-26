<?php
/**
 * insert_product.php: Processes the new crop post
 */
session_start();
header('Content-Type: application/json');
require_once '../db/Database.php';

$database = new Database();
$db = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $farmer_id = $_SESSION['user_id'];
    $crop_name = $_POST['crop_name'];
    $quantity  = $_POST['quantity'];
    $price     = $_POST['price'];

    // Handle Image Upload
    $image_name = "no_image.png";
    if (!empty($_FILES['product_image']['name'])) {
        $image_name = time() . "_" . $_FILES['product_image']['name'];
        move_uploaded_file($_FILES['product_image']['tmp_name'], "../uploads/" . $image_name);
    }

    try {
        // Insert query
        $sql = "INSERT INTO products (farmer_id, crop_name, quantity, price, image, created_at) 
                VALUES (?, ?, ?, ?, ?, NOW())";
        $stmt = $db->prepare($sql);
        
        if ($stmt->execute([$farmer_id, $crop_name, $quantity, $price, $image_name])) {
            echo json_encode(['status' => 'success', 'message' => 'Product posted successfully!']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to save to database.']);
        }
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
}