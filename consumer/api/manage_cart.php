<?php
/**
 * Backend Cart Manager
 * Path: consumer/api/manage_cart.php
 */
session_start();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
    $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;
    $action = $_POST['action'] ?? 'add';

    if ($product_id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid product']);
        exit();
    }

    // Initialize cart if not exists
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    if ($action === 'add') {
        // If product already in cart, update quantity
        if (isset($_SESSION['cart'][$product_id])) {
            $_SESSION['cart'][$product_id] += $quantity;
        } else {
            $_SESSION['cart'][$product_id] = $quantity;
        }
        echo json_encode(['status' => 'success', 'totalItems' => array_sum($_SESSION['cart'])]);
    } 
    elseif ($action === 'remove') {
        unset($_SESSION['cart'][$product_id]);
        echo json_encode(['status' => 'success']);
    }
}