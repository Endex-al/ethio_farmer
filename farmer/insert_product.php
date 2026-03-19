<?php
session_start();
header('Content-Type: application/json');
require_once '../db/Database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $database = new Database();
    $db = $database->getConnection();

    $farmer_id = $_SESSION['user_id'];
    $crop_name = $_POST['crop_name'];
    $grade     = $_POST['grade'];
    $quantity  = $_POST['quantity'];
    $price     = $_POST['price']; // በ Database 'price_per_qnt' ከሆነ እዚህ ጋር ይቀየራል
    $location  = $_POST['location'];
    $description = $_POST['description'];

    $image_name = "default_crop.jpg";
    if (!empty($_FILES['product_image']['name'])) {
        $image_name = time() . "_" . $_FILES['product_image']['name'];
        move_uploaded_file($_FILES['product_image']['tmp_name'], "../uploads/" . $image_name);
    }

    try {
        $sql = "INSERT INTO products (farmer_id, crop_name, grade, quantity, price_per_qnt, location, description, image, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        $stmt = $db->prepare($sql);
        
        if ($stmt->execute([$farmer_id, $crop_name, $grade, $quantity, $price, $location, $description, $image_name])) {
            echo json_encode(['status' => 'success', 'message' => 'ምርቱ በትክክል ተመዝግቧል!']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'ለመመዝገብ አልተቻለም።']);
        }
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
}